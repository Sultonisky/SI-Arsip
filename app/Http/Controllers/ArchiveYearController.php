<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreArchiveYearRequest;
use App\Http\Requests\UpdateArchiveYearRequest;
use App\Models\ArchiveYear;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Inertia\Inertia;

class ArchiveYearController extends Controller
{
    public function __construct(
        protected GoogleDriveService $driveService
    ) {}

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request)
    {
        $user = $request->user();
        $canManageArsip = $user->can('manage_archive_years') || $user->can('manage-arsip');
        $canViewInactiveArchives = $canManageArsip || $user->can('manage_archive_status');
        $archiveYearsQuery = ArchiveYear::query()
            ->select(['id', 'year', 'title', 'description', 'is_active', 'created_at', 'updated_at'])
            ->orderByDesc('year');

        if (! $canViewInactiveArchives) {
            $archiveYearsQuery->where('is_active', true);
        }

        return Inertia::render('Dashboard/Arsip/Index', [
            'archiveYears' => $archiveYearsQuery->get(),
            'canManageArsip' => $canManageArsip,
            'googleDriveConnected' => $this->driveService->hasCredentials(),
        ]);
    }

    /**
     * Show the form for creating a new resource.
     */
    public function create()
    {
        //
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(StoreArchiveYearRequest $request)
    {
        $data = $request->validated();
        $rootFolderId = $this->normalizeRootFolderId(config('services.google_drive.root_folder_id'));

        abort_unless(
            $this->driveService->hasCredentials() && $rootFolderId !== null,
            503,
            'Google Drive belum dikonfigurasi untuk penyimpanan arsip.'
        );

        $data['gdrive_folder_id'] = $this->driveService->getOrCreateFolderPath($rootFolderId, [$data['year']]);

        ArchiveYear::create([
            ...$data,
            'is_active' => true,
        ]);

        return Inertia::flash('toast', [
            'message' => 'Tahun anggaran berhasil ditambahkan.',
            'severity' => 'success',
        ])->back();
    }

    /**
     * Display the specified resource.
     */
    public function show(Request $request, string $year)
    {
        $archiveYear = ArchiveYear::where('year', $year)->first();

        if (! $archiveYear || (! $archiveYear->is_active && ! $this->canViewInactiveArchives($request))) {
            return Inertia::render('Dashboard/Arsip/NotFound', [
                'message' => "Direktori arsip untuk tahun {$year} belum tersedia di dalam sistem.",
            ]);
        }

        return Inertia::render('Dashboard/Arsip/Year', [
            'archiveYear' => $archiveYear,
        ]);
    }

    /**
     * Show the form for editing the specified resource.
     */
    public function edit(ArchiveYear $archiveYear)
    {
        //
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(UpdateArchiveYearRequest $request, ArchiveYear $archiveYear)
    {
        $data = $request->validated();

        if (isset($data['year']) && $data['year'] !== (string) $archiveYear->year) {
            abort_unless(
                $this->driveService->hasCredentials(),
                503,
                'Google Drive belum dikonfigurasi untuk penyimpanan arsip.'
            );

            $folderId = $archiveYear->gdrive_folder_id;

            if (str_starts_with($folderId, 'dummy_folder_id_')) {
                $folderId = $this->driveService->resolveArchiveYearFolder($archiveYear);
            }

            $this->driveService->renameFile($folderId, $data['year']);
        }

        $archiveYear->update($data);

        return Inertia::flash('toast', [
            'message' => 'Tahun anggaran berhasil diperbarui.',
            'severity' => 'success',
        ])->back();
    }

    public function updateStatus(Request $request, ArchiveYear $archiveYear)
    {
        abort_unless($this->canManageArsip($request), 403);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        $archiveYear->update($validated);

        return Inertia::flash('toast', [
            'message' => $archiveYear->is_active
                ? 'Tahun anggaran berhasil diaktifkan.'
                : 'Tahun anggaran berhasil dinonaktifkan.',
            'severity' => 'success',
        ])->back();
    }

    private function canManageArsip(Request $request): bool
    {
        return $request->user()->can('manage_archive_years')
            || $request->user()->can('manage-arsip');
    }

    private function canViewInactiveArchives(Request $request): bool
    {
        return $this->canManageArsip($request)
            || $request->user()->can('manage_archive_status');
    }

    private function normalizeRootFolderId(mixed $rootFolderId): ?string
    {
        if (! is_string($rootFolderId)) {
            return null;
        }

        $rootFolderId = trim($rootFolderId);

        if ($rootFolderId === '') {
            return null;
        }

        if (preg_match('/\/folders\/([a-zA-Z0-9_-]+)/', $rootFolderId, $matches) === 1) {
            return $matches[1];
        }

        if (preg_match('/[?&]id=([a-zA-Z0-9_-]+)/', $rootFolderId, $matches) === 1) {
            return $matches[1];
        }

        return $rootFolderId;
    }
}
