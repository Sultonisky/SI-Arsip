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
        $archiveYears = ArchiveYear::query()
            ->select(['id', 'year', 'title', 'description', 'is_active', 'created_at', 'updated_at'])
            ->orderByDesc('year')
            ->get();
        $user = $request->user();

        return Inertia::render('Dashboard/Arsip/Index', [
            'archiveYears' => $archiveYears,
            'canManageArsip' => $user->can('manage_archive_years') || $user->can('manage-arsip'),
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

        ArchiveYear::create($data);

        return Inertia::flash('toast', [
            'message' => 'Tahun anggaran berhasil ditambahkan.',
            'severity' => 'success',
        ])->back();
    }

    /**
     * Display the specified resource.
     */
    public function show(string $year)
    {
        $archiveYear = ArchiveYear::where('year', $year)->first();

        if (! $archiveYear) {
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

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Request $request, $id)
    {
        $user = $request->user();
        if (! $user->can('manage_archive_years') && ! $user->can('manage-arsip')) {
            abort(403);
        }

        $archiveYear = ArchiveYear::findOrFail($id);
        $archiveYear->delete();

        return Inertia::flash('toast', [
            'message' => 'Tahun anggaran berhasil dihapus.',
            'severity' => 'success',
        ])->back();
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
