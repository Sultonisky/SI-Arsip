<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUploadRequest;
use App\Models\ArchiveYear;
use App\Models\PendingUpload;
use App\Models\User;
use App\Services\GoogleDriveService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UploadController extends Controller
{
    private const STATUS_VIEW_PERMISSIONS = [
        'pending' => 'view_upload_pending',
        'approved' => 'view_upload_approved',
        'rejected' => 'view_upload_rejected',
    ];

    public function __construct(
        protected GoogleDriveService $driveService
    ) {}

    public function index(Request $request): Response
    {
        $viewableStatuses = $this->viewableStatuses($request->user());
        abort_unless($viewableStatuses !== [], 403);

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'digits:4'],
            'type' => ['nullable', 'in:masuk,keluar'],
            'classification' => ['nullable', 'in:biasa,terbatas,rahasia'],
            'status' => ['sometimes', 'in:pending,approved,rejected,all'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
        ]);
        $search = trim($filters['search'] ?? '');
        $year = $filters['year'] ?? '';
        $type = $filters['type'] ?? '';
        $classification = $filters['classification'] ?? '';
        $status = $filters['status']
            ?? (in_array('pending', $viewableStatuses, true) ? 'pending' : $viewableStatuses[0]);
        $canViewAllStatuses = count($viewableStatuses) === count(self::STATUS_VIEW_PERMISSIONS);

        abort_unless(
            $status === 'all'
                ? $canViewAllStatuses
                : in_array($status, $viewableStatuses, true),
            403
        );

        $pendingUploads = PendingUpload::query()
            ->when(
                $status === 'all',
                fn (Builder $query) => $query->whereIn('status', $viewableStatuses),
                fn (Builder $query) => $query->where('status', $status)
            )
            ->select([
                'id',
                'title',
                'year',
                'type',
                'classification',
                'original_filename',
                'uploaded_by',
                'approved_by',
                'rejected_by',
                'status',
                'updated_at',
                'created_at',
            ])
            ->with([
                'uploader:id,name',
                'approver:id,name',
                'rejector:id,name',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereLike('title', "%{$search}%")
                        ->orWhereLike('original_filename', "%{$search}%")
                        ->orWhereHas('uploader', fn (Builder $uploaderQuery) => $uploaderQuery->whereLike('name', "%{$search}%"));
                });
            })
            ->when($year !== '', fn (Builder $query) => $query->where('year', $year))
            ->when($type !== '', fn (Builder $query) => $query->where('type', $type))
            ->when($classification !== '', fn (Builder $query) => $query->where('classification', $classification))
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(fn (PendingUpload $upload): array => [
                'id' => $upload->id,
                'title' => $upload->title,
                'year' => $upload->year,
                'type' => $upload->type,
                'classification' => [
                    'value' => $upload->classification->value,
                    'label' => $upload->classification->label(),
                    'color' => $upload->classification->color(),
                ],
                'status' => $upload->status,
                'original_filename' => $upload->original_filename,
                'uploader_name' => $upload->uploader->name ?? 'Unknown',
                'reviewer_name' => match ($upload->status) {
                    'approved' => $upload->approver?->name,
                    'rejected' => $upload->rejector?->name,
                    default => null,
                },
                'decision_at' => $upload->status === 'pending'
                    ? null
                    : $upload->updated_at->format('d M Y H:i'),
                'created_at' => $upload->created_at->format('d M Y H:i'),
            ]);

        $uploadYears = PendingUpload::query()
            ->whereIn('status', $viewableStatuses)
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');
        $groupedStatusCounts = PendingUpload::query()
            ->whereIn('status', $viewableStatuses)
            ->select('status')
            ->selectRaw('COUNT(*) as total_count')
            ->groupBy('status')
            ->pluck('total_count', 'status');
        $statusCounts = collect($viewableStatuses)
            ->mapWithKeys(fn (string $viewableStatus): array => [
                $viewableStatus => (int) ($groupedStatusCounts->get($viewableStatus) ?? 0),
            ])
            ->all();
        $statusCounts['all'] = (int) $groupedStatusCounts->sum();
        $pendingCount = (int) ($statusCounts['pending'] ?? 0);

        return Inertia::render('Dashboard/Upload/Index', [
            'pendingUploads' => $pendingUploads,
            'uploadYears' => $uploadYears,
            'pendingCount' => $pendingCount,
            'availableStatuses' => $viewableStatuses,
            'statusCounts' => $statusCounts,
            'canReview' => $request->user()->can('approve_archive')
                || $request->user()->can('manage-arsip'),
            'canUpload' => $request->user()->can('create_archive')
                || $request->user()->can('upload-dokumen'),
            'filters' => [
                'search' => $search,
                'year' => $year,
                'type' => $type,
                'classification' => $classification,
                'status' => $status,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless(
            $request->user()->can('create_archive') || $request->user()->can('upload-dokumen'),
            403
        );

        $archiveYears = ArchiveYear::query()
            ->where('is_active', true)
            ->orderByDesc('year')
            ->get(['id', 'year', 'title']);

        return Inertia::render('Dashboard/Upload/Create', [
            'archiveYears' => $archiveYears,
        ]);
    }

    public function store(StoreUploadRequest $request): RedirectResponse
    {
        $file = $request->file('file');

        $originalFilename = $file->getClientOriginalName();
        $storedFilename = now()->timestamp.'_'.Str::uuid().'.'.$file->getClientOriginalExtension();

        // Save to local storage temporarily
        $path = $file->storeAs('uploads/pending', $storedFilename, 'local');

        PendingUpload::create([
            'title' => $request->title,
            'description' => $request->description,
            'year' => $request->year,
            'type' => $request->type,
            'classification' => $request->classification,
            'original_filename' => $originalFilename,
            'stored_filename' => $storedFilename,
            'status' => 'pending',
            'uploaded_by' => $request->user()->id,
        ]);

        Inertia::flash('toast', [
            'message' => 'Dokumen berhasil diupload dan menunggu persetujuan.',
            'severity' => 'success',
        ]);

        return redirect()->route(
            $request->user()->can('view_upload_pending') ? 'upload.index' : 'upload.create'
        );
    }

    public function approve(Request $request, PendingUpload $upload): RedirectResponse
    {
        abort_unless(
            $request->user()->can('approve_archive') || $request->user()->can('manage-arsip'),
            403
        );
        abort_unless($upload->status === 'pending', 403);

        try {
            $archiveYear = ArchiveYear::query()->where('year', $upload->year)->firstOrFail();

            if (! $archiveYear->is_active) {
                return Inertia::flash('toast', [
                    'message' => 'Tahun anggaran tujuan sedang nonaktif. Aktifkan tahun tersebut sebelum menyetujui pengajuan.',
                    'severity' => 'error',
                ])->back();
            }

            $pendingPath = 'uploads/pending/'.$upload->stored_filename;
            $localFilePath = Storage::disk('local')->path($pendingPath);

            if (! Storage::disk('local')->exists($pendingPath)) {
                return Inertia::flash('toast', [
                    'message' => 'File fisik tidak ditemukan di server.',
                    'severity' => 'error',
                ])->back();
            }

            $mimeType = mime_content_type($localFilePath) ?: 'application/octet-stream';

            // Find or create subfolders: type -> classification
            $typeLabel = $upload->type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar';
            $classificationLabel = $upload->classification->label();
            $yearFolderId = $archiveYear->gdrive_folder_id;

            if (str_starts_with($yearFolderId, 'dummy_folder_id_')) {
                $yearFolderId = $this->driveService->resolveArchiveYearFolder($archiveYear);
            }

            $classificationFolderId = $this->driveService->getOrCreateFolderPath(
                $yearFolderId,
                [$typeLabel, ucfirst(strtolower($classificationLabel))]
            );

            $gdriveFileId = $this->driveService->uploadFileToDrive(
                $classificationFolderId,
                $localFilePath,
                $upload->original_filename,
                $mimeType
            );

            // Update database
            $upload->update([
                'status' => 'approved',
                'gdrive_file_id' => $gdriveFileId,
                'approved_by' => $request->user()->id,
            ]);

            // Clean up cache for the classification folder
            $this->driveService->clearFolderCache($classificationFolderId);
            Cache::forget("gdrive_files_{$archiveYear->id}_{$typeLabel}_{$upload->classification->value}");
            Cache::forget("gdrive_files_v2_{$archiveYear->id}_{$typeLabel}_{$upload->classification->value}");

            return Inertia::flash('toast', [
                'message' => 'Dokumen berhasil di-approve dan diupload ke Google Drive.',
                'severity' => 'success',
            ])->back();

        } catch (\Exception $e) {
            return Inertia::flash('toast', [
                'message' => 'Gagal upload ke Google Drive: '.$e->getMessage(),
                'severity' => 'error',
            ])->back();
        }
    }

    public function reject(Request $request, PendingUpload $upload): RedirectResponse
    {
        abort_unless(
            $request->user()->can('approve_archive') || $request->user()->can('manage-arsip'),
            403
        );
        abort_unless($upload->status === 'pending', 403);

        $upload->update([
            'status' => 'rejected',
            'rejected_by' => $request->user()->id,
        ]);

        return Inertia::flash('toast', [
            'message' => 'Dokumen berhasil ditolak dan berkas tetap tersimpan.',
            'severity' => 'success',
        ])->back();
    }

    /**
     * @return array<int, string>
     */
    private function viewableStatuses(User $user): array
    {
        return array_keys(array_filter(
            self::STATUS_VIEW_PERMISSIONS,
            fn (string $permission): bool => $user->can($permission)
        ));
    }
}
