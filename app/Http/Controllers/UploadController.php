<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreUploadRequest;
use App\Models\ArchiveYear;
use App\Models\PendingUpload;
use App\Services\GoogleDriveService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Inertia\Inertia;
use Inertia\Response;

class UploadController extends Controller
{
    public function __construct(
        protected GoogleDriveService $driveService
    ) {}

    public function index(Request $request): Response
    {
        abort_unless(
            $request->user()->can('upload-dokumen')
                || $request->user()->can('approve_archive')
                || $request->user()->can('manage-arsip'),
            403
        );

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'digits:4'],
            'type' => ['nullable', 'in:masuk,keluar'],
            'classification' => ['nullable', 'in:biasa,terbatas,rahasia'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
        ]);
        $search = trim($filters['search'] ?? '');
        $year = $filters['year'] ?? '';
        $type = $filters['type'] ?? '';
        $classification = $filters['classification'] ?? '';

        $pendingUploads = PendingUpload::query()
            ->pending()
            ->select([
                'id',
                'title',
                'year',
                'type',
                'classification',
                'description',
                'original_filename',
                'uploaded_by',
                'created_at',
            ])
            ->with('uploader:id,name')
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
                'description' => $upload->description,
                'original_filename' => $upload->original_filename,
                'uploader_name' => $upload->uploader->name ?? 'Unknown',
                'created_at' => $upload->created_at->format('d M Y H:i'),
            ]);

        $archiveYears = ArchiveYear::orderBy('year', 'desc')->get(['id', 'year', 'title', 'gdrive_folder_id']);
        $uploadYears = PendingUpload::query()
            ->pending()
            ->select('year')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year');
        $pendingCount = PendingUpload::pending()->count();

        return Inertia::render('Dashboard/Upload/Index', [
            'pendingUploads' => $pendingUploads,
            'archiveYears' => $archiveYears,
            'uploadYears' => $uploadYears,
            'pendingCount' => $pendingCount,
            'filters' => [
                'search' => $search,
                'year' => $year,
                'type' => $type,
                'classification' => $classification,
            ],
        ]);
    }

    public function create(Request $request): Response
    {
        abort_unless(
            $request->user()->can('create_archive') || $request->user()->can('upload-dokumen'),
            403
        );

        $archiveYears = ArchiveYear::orderBy('year', 'desc')->get(['id', 'year', 'title']);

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

        return redirect()->route('upload.index');
    }

    public function approve(Request $request, PendingUpload $upload): RedirectResponse
    {
        abort_unless(
            $request->user()->can('approve_archive') || $request->user()->can('manage-arsip'),
            403
        );

        $request->validate([
            'gdrive_folder_id' => 'required|string',
        ]);

        try {
            $localFilePath = storage_path('app/private/uploads/pending/'.$upload->stored_filename);

            // Wait, storage path might be app/uploads/pending or app/private/uploads/pending depending on Laravel version (11). Let's use Storage::disk('local')->path()
            $localFilePath = Storage::disk('local')->path('uploads/pending/'.$upload->stored_filename);

            if (! file_exists($localFilePath)) {
                return Inertia::flash('toast', [
                    'message' => 'File fisik tidak ditemukan di server.',
                    'severity' => 'error',
                ])->back();
            }

            $mimeType = mime_content_type($localFilePath) ?: 'application/octet-stream';

            // Find or create subfolders: type -> classification
            $typeLabel = $upload->type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar';

            // 1. Get/create type folder (Surat Masuk / Surat Keluar)
            $typeFolderId = $this->driveService->getOrCreateSubfolder($request->gdrive_folder_id, $typeLabel);

            // 2. Get/create classification folder (Biasa / Terbatas / Rahasia)
            $classificationLabel = $upload->classification->label();
            $classificationFolderId = $this->driveService->getOrCreateSubfolder($typeFolderId, ucfirst(strtolower($classificationLabel)));

            // 3. Upload file to classification folder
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

            // Clean up local file
            Storage::disk('local')->delete('uploads/pending/'.$upload->stored_filename);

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

        $upload->update([
            'status' => 'rejected',
        ]);

        Storage::disk('local')->delete('uploads/pending/'.$upload->stored_filename);

        return Inertia::flash('toast', [
            'message' => 'Dokumen berhasil di-reject dan dihapus dari server.',
            'severity' => 'success',
        ])->back();
    }
}
