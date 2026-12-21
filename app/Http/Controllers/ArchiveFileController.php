<?php

namespace App\Http\Controllers;

use App\Enums\DocumentClassification;
use App\Models\ArchiveFileStatus;
use App\Models\ArchiveYear;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Cache;
use Inertia\Inertia;
use Symfony\Component\HttpKernel\Exception\HttpException;

class ArchiveFileController extends Controller
{
    protected GoogleDriveService $driveService;

    public function __construct(GoogleDriveService $driveService)
    {
        $this->driveService = $driveService;
    }

    public function classificationSelection(Request $request, string $year, string $type)
    {
        $archiveYear = ArchiveYear::where('year', $year)->first();

        if (! $archiveYear || (! $archiveYear->is_active && ! $this->canManageArchive($request))) {
            return Inertia::render('Dashboard/Arsip/NotFound', [
                'message' => "Direktori arsip untuk tahun {$year} belum tersedia di dalam sistem.",
            ]);
        }

        $type = strtolower($type);
        if (! in_array($type, ['masuk', 'keluar'])) {
            return Inertia::render('Dashboard/Arsip/NotFound', [
                'message' => 'Kategori arsip yang Anda minta tidak valid (Pilih Surat Masuk atau Surat Keluar).',
            ]);
        }

        $user = $request->user();
        $userCanViewRahasia = $user->can('manage-arsip') || $user->can('view-rahasia');
        $userCanViewTerbatas = $userCanViewRahasia || $user->can('view-terbatas');

        return Inertia::render('Dashboard/Arsip/Year', [
            'archiveYear' => $archiveYear,
            'type' => $type,
            'typeLabel' => $type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar',
            'userCanViewRahasia' => $userCanViewRahasia,
            'userCanViewTerbatas' => $userCanViewTerbatas,
        ]);
    }

    protected function authorizeFileAccess(
        Request $request,
        string $fileId,
        ?string $expectedParentFolderId = null
    ): string {
        $metadata = $this->driveService->getFileMetadata($fileId);
        $parents = $metadata->getParents();

        if ($expectedParentFolderId !== null) {
            abort_unless(in_array($expectedParentFolderId, $parents ?? [], true), 404);
        }

        if (empty($parents)) {
            $classification = 'rahasia';
        } else {
            $parentName = $this->driveService->getFolderName($parents[0]);
            $classification = strtolower($parentName ?? 'rahasia');
        }

        $user = $request->user();
        $userCanViewRahasia = $user->can('manage-arsip') || $user->can('view-rahasia');

        if (! in_array($classification, ['biasa', 'terbatas', 'rahasia'], true)) {
            abort(403, 'Akses ditolak. Berkas tidak berada dalam direktori klasifikasi arsip yang valid.');
        }

        if ($classification === 'terbatas' && ! $userCanViewRahasia && ! $user->can('view-terbatas')) {
            abort(403, 'Akses ditolak. Anda tidak memiliki izin untuk mengakses dokumen klasifikasi Terbatas.');
        }

        if ($classification === 'rahasia' && ! $userCanViewRahasia) {
            abort(403, 'Akses ditolak. Dokumen Rahasia hanya dapat diakses oleh Admin.');
        }

        return $classification;
    }

    public function index(Request $request, string $year, string $type, string $classification)
    {
        $archiveYear = ArchiveYear::where('year', $year)->first();

        if (! $archiveYear || (! $archiveYear->is_active && ! $this->canManageArchive($request))) {
            return Inertia::render('Dashboard/Arsip/NotFound', [
                'message' => "Direktori arsip untuk tahun {$year} belum tersedia di dalam sistem.",
            ]);
        }

        $type = strtolower($type);
        if (! in_array($type, ['masuk', 'keluar'])) {
            return Inertia::render('Dashboard/Arsip/NotFound', [
                'message' => 'Kategori arsip yang Anda minta tidak valid (Pilih Surat Masuk atau Surat Keluar).',
            ]);
        }

        $classification = strtolower($classification);
        $enumClass = DocumentClassification::tryFrom($classification);
        if (! $enumClass) {
            return Inertia::render('Dashboard/Arsip/NotFound', [
                'message' => 'Klasifikasi dokumen tidak valid.',
            ]);
        }

        // Access Control
        $user = $request->user();
        $canManageArchiveFiles = $this->canManageArchiveFiles($request);
        $userCanViewRahasia = $user->can('manage-arsip') || $user->can('view-rahasia');

        if ($classification === 'terbatas' && ! $userCanViewRahasia && ! $user->can('view-terbatas')) {
            Inertia::flash('toast', [
                'message' => 'Akses ditolak. Anda tidak memiliki izin untuk melihat dokumen klasifikasi Terbatas.',
                'severity' => 'error',
            ]);

            return redirect()->route('arsip.year', ['year' => $year]);
        }

        if ($classification === 'rahasia' && ! $userCanViewRahasia) {
            Inertia::flash('toast', [
                'message' => 'Akses ditolak. Dokumen Rahasia hanya dapat diakses oleh Admin.',
                'severity' => 'error',
            ]);

            return redirect()->route('arsip.year', ['year' => $year]);
        }

        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'file_type' => ['nullable', 'in:all,pdf,other'],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
        ]);
        $search = trim($filters['search'] ?? '');
        $fileType = $filters['file_type'] ?? 'all';

        $typeLabel = $type === 'masuk' ? 'Surat Masuk' : 'Surat Keluar';
        $classificationLabel = $enumClass->label();

        $files = [];
        $error_message = null;

        if ($this->driveService->hasCredentials()) {
            try {
                $cacheKey = "gdrive_files_v2_{$archiveYear->id}_{$typeLabel}_{$classification}";

                $result = Cache::get($cacheKey);

                if (! is_array($result)) {
                    $result = (function () use ($archiveYear, $typeLabel, $classificationLabel, $year): array {

                        // 1. Find type folder (Surat Masuk / Surat Keluar)
                        $yearFolderId = $archiveYear->gdrive_folder_id;

                        if (str_starts_with($yearFolderId, 'dummy_folder_id_')) {
                            $yearFolderId = $this->driveService->resolveArchiveYearFolder($archiveYear);
                        }

                        $typeFolderId = $this->driveService->getSubfolderIdByName($yearFolderId, $typeLabel);

                        if (! $typeFolderId) {
                            return [
                                'files' => [],
                                'error' => "Folder '{$typeLabel}' tidak ditemukan di dalam Google Drive T.A. {$year}.",
                            ];
                        }

                        // 2. Find classification folder (Biasa / Terbatas / Rahasia)
                        $classFolderId = $this->driveService->getSubfolderIdByName($typeFolderId, ucfirst(strtolower($classificationLabel)));

                        if ($classFolderId) {
                            return [
                                'files' => array_map(
                                    fn (mixed $file): array => [
                                        'id' => data_get($file, 'id'),
                                        'name' => data_get($file, 'name'),
                                        'mimeType' => data_get($file, 'mimeType'),
                                        'size' => data_get($file, 'size'),
                                        'createdTime' => data_get($file, 'createdTime'),
                                        'modifiedTime' => data_get($file, 'modifiedTime'),
                                        'webViewLink' => data_get($file, 'webViewLink'),
                                    ],
                                    array_values($this->driveService->getFilesInFolder($classFolderId)),
                                ),
                                'error' => null,
                            ];
                        } else {
                            return [
                                'files' => [],
                                'error' => "Folder klasifikasi '{$classificationLabel}' tidak ditemukan di dalam '{$typeLabel}'.",
                            ];
                        }
                    })();

                    if (($result['error'] ?? null) === null) {
                        Cache::put($cacheKey, $result, 300);
                    }
                }

                $files = $result['files'];
                $error_message = $result['error'];
            } catch (\Exception $e) {
                $error_message = 'Gagal mengambil data dari Google Drive. Error: '.$e->getMessage();
            }
        } else {
            $files = [
                [
                    'id' => 'dummy-1',
                    'name' => "{$typeLabel} - {$classificationLabel} - 001.pdf",
                    'mimeType' => 'application/pdf',
                    'size' => 1024500,
                    'createdTime' => now()->subDays(2)->toIso8601String(),
                    'webViewLink' => '#',
                ],
            ];
        }

        $fileIds = collect($files)
            ->map(fn (mixed $file): mixed => data_get($file, 'id'))
            ->filter(fn (mixed $fileId): bool => is_string($fileId) && $fileId !== '')
            ->all();
        $fileStatuses = ArchiveFileStatus::query()
            ->whereIn('google_drive_file_id', $fileIds)
            ->pluck('is_active', 'google_drive_file_id');
        $files = collect($files)
            ->map(function (mixed $file) use ($fileStatuses): array {
                $fileId = data_get($file, 'id');
                $file['is_active'] = (bool) $fileStatuses->get($fileId, true);

                return $file;
            });

        if (! $canManageArchiveFiles) {
            $files = $files->where('is_active', true);
        }

        $files = $files->all();

        $filteredFiles = collect($files)
            ->filter(function (mixed $file) use ($search, $fileType): bool {
                $name = (string) data_get($file, 'name', '');
                $mimeType = (string) data_get($file, 'mimeType', '');

                if ($search !== '' && mb_stripos($name, $search, 0, 'UTF-8') === false) {
                    return false;
                }

                return match ($fileType) {
                    'pdf' => $mimeType === 'application/pdf',
                    'other' => $mimeType !== 'application/pdf',
                    default => true,
                };
            })
            ->values();

        $perPage = 10;
        $total = $filteredFiles->count();
        $lastPage = max((int) ceil($total / $perPage), 1);
        $currentPage = min($filters['page'] ?? 1, $lastPage);
        $paginator = new LengthAwarePaginator(
            $filteredFiles->forPage($currentPage, $perPage)->values(),
            $total,
            $perPage,
            $currentPage,
            ['path' => $request->url()]
        );
        $paginator->appends($request->except('page'));
        $files = $paginator->getCollection()
            ->map(fn (mixed $file): array => [
                'id' => data_get($file, 'id'),
                'name' => data_get($file, 'name'),
                'mimeType' => data_get($file, 'mimeType'),
                'size' => data_get($file, 'size'),
                'createdTime' => data_get($file, 'createdTime'),
                'webViewLink' => data_get($file, 'webViewLink'),
                'is_active' => data_get($file, 'is_active', true),
            ])
            ->all();

        return Inertia::render('Dashboard/Arsip/Show', [
            'archiveYear' => $archiveYear,
            'type' => $type,
            'typeLabel' => $typeLabel,
            'classification' => [
                'value' => $enumClass->value,
                'label' => $enumClass->label(),
                'color' => $enumClass->color(),
            ],
            'userCanUpload' => $user->can('upload-dokumen') || $user->can('create_archive'),
            'userCanManageArchiveFiles' => $canManageArchiveFiles,
            'userCanEditArchiveFiles' => $user->can('edit_archive') || $user->can('manage-arsip'),
            'files' => $files,
            'pagination' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem(),
                'to' => $paginator->lastItem(),
                'previous_page_url' => $paginator->previousPageUrl(),
                'next_page_url' => $paginator->nextPageUrl(),
            ],
            'filters' => [
                'search' => $search,
                'file_type' => $fileType,
            ],
            'errorMessage' => $error_message,
        ]);
    }

    public function update(Request $request, string $id)
    {
        abort_unless(
            $request->user()->can('edit_archive') || $request->user()->can('manage-arsip'),
            403,
            'Akses ditolak. Anda tidak memiliki izin untuk mengubah nama arsip.'
        );

        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'year' => 'required|string',
            'type' => 'required|string|in:masuk,keluar',
            'classification' => 'required|string|in:biasa,terbatas,rahasia',
        ]);

        $this->authorizeFileLocation(
            $request,
            $id,
            $validated['year'],
            $validated['type'],
            $validated['classification']
        );

        try {
            $this->driveService->renameFile($id, $validated['name']);
            $this->clearCacheForFolder(
                $validated['year'],
                $validated['type'],
                $validated['classification']
            );

            return Inertia::flash('toast', [
                'message' => 'Nama arsip berhasil diubah.',
                'severity' => 'success',
            ])->back();
        } catch (\Exception $e) {
            return Inertia::flash('toast', [
                'message' => 'Gagal mengubah nama arsip: '.$e->getMessage(),
                'severity' => 'error',
            ])->back();
        }
    }

    public function updateStatus(Request $request, string $id)
    {
        abort_unless($this->canManageArchiveFiles($request), 403);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
            'year' => 'required|string',
            'type' => 'required|string|in:masuk,keluar',
            'classification' => 'required|string|in:biasa,terbatas,rahasia',
        ]);

        $this->authorizeFileLocation(
            $request,
            $id,
            $validated['year'],
            $validated['type'],
            $validated['classification']
        );

        ArchiveFileStatus::query()->updateOrCreate(
            ['google_drive_file_id' => $id],
            ['is_active' => $validated['is_active']]
        );

        return Inertia::flash('toast', [
            'message' => $validated['is_active']
                ? 'Arsip berhasil diaktifkan.'
                : 'Arsip berhasil dinonaktifkan.',
            'severity' => 'success',
        ])->back();
    }

    private function authorizeFileLocation(
        Request $request,
        string $fileId,
        string $year,
        string $type,
        string $classification
    ): string {
        $archiveYear = ArchiveYear::query()->where('year', $year)->firstOrFail();

        abort_unless($archiveYear->is_active || $this->canManageArchive($request), 404);

        $yearFolderId = $archiveYear->gdrive_folder_id;

        if (str_starts_with($yearFolderId, 'dummy_folder_id_')) {
            $yearFolderId = $this->driveService->resolveArchiveYearFolder($archiveYear);
        }

        $typeLabel = strtolower($type) === 'masuk' ? 'Surat Masuk' : 'Surat Keluar';
        $typeFolderId = $this->driveService->getSubfolderIdByName($yearFolderId, $typeLabel);
        abort_if($typeFolderId === null, 404);

        $classificationLabel = DocumentClassification::tryFrom($classification)?->label();
        abort_if($classificationLabel === null, 404);

        $classificationFolderId = $this->driveService->getSubfolderIdByName(
            $typeFolderId,
            ucfirst(strtolower($classificationLabel))
        );
        abort_if($classificationFolderId === null, 404);

        return $this->authorizeFileAccess($request, $fileId, $classificationFolderId);
    }

    private function canManageArchive(Request $request): bool
    {
        return $this->canManageArchiveYears($request)
            || $this->canManageArchiveFiles($request);
    }

    private function canManageArchiveYears(Request $request): bool
    {
        return $request->user()->can('manage_archive_years')
            || $request->user()->can('manage-arsip');
    }

    private function canManageArchiveFiles(Request $request): bool
    {
        return $request->user()->can('manage_archive_status')
            || $request->user()->can('manage-arsip');
    }

    protected function clearCacheForFolder($year, $type, $classification)
    {
        $archiveYear = ArchiveYear::where('year', $year)->first();
        if ($archiveYear) {
            $typeLabel = strtolower($type) === 'masuk' ? 'Surat Masuk' : 'Surat Keluar';
            Cache::forget("gdrive_files_{$archiveYear->id}_{$typeLabel}_{$classification}");
            Cache::forget("gdrive_files_v2_{$archiveYear->id}_{$typeLabel}_{$classification}");

            $yearFolderId = $archiveYear->gdrive_folder_id;

            if (str_starts_with($yearFolderId, 'dummy_folder_id_')) {
                $yearFolderId = $this->driveService->resolveArchiveYearFolder($archiveYear);
            }

            $typeFolderId = $this->driveService->getSubfolderIdByName($yearFolderId, $typeLabel);
            if ($typeFolderId) {
                $classLabel = DocumentClassification::tryFrom($classification)?->label() ?? ucfirst($classification);
                $classFolderId = $this->driveService->getSubfolderIdByName($typeFolderId, ucfirst(strtolower($classLabel)));
                if ($classFolderId) {
                    $this->driveService->clearFolderCache($classFolderId);
                }
            }
        }
    }

    public function stream(
        Request $request,
        string $id,
        string $year,
        string $type,
        string $classification
    ) {
        try {
            if (! $this->driveService->hasCredentials()) {
                abort(404, 'Credentials not found.');
            }

            $this->authorizeFileLocation($request, $id, $year, $type, $classification);

            $fileStatus = ArchiveFileStatus::query()
                ->where('google_drive_file_id', $id)
                ->first();
            abort_if(
                $fileStatus !== null && ! $fileStatus->is_active && ! $this->canManageArchiveFiles($request),
                404
            );

            $metadata = $this->driveService->getFileMetadata($id);
            $content = $this->driveService->getFileContent($id);

            $safeInlineMimes = [
                'application/pdf',
                'image/jpeg',
                'image/png',
                'image/webp',
            ];

            $mimeType = $metadata->mimeType ?: 'application/octet-stream';
            $disposition = in_array(strtolower($mimeType), $safeInlineMimes, true) ? 'inline' : 'attachment';

            $cleanName = str_replace(['"', "\r", "\n", '/', '\\'], '', basename($metadata->name));
            $encodedName = rawurlencode($cleanName);

            $response = response($content, 200)
                ->header('Content-Type', $mimeType)
                ->header('Content-Disposition', "{$disposition}; filename=\"{$cleanName}\"; filename*=UTF-8''{$encodedName}")
                ->header('X-Content-Type-Options', 'nosniff');

            if ($disposition === 'inline') {
                $response->header('Content-Security-Policy', "default-src 'none'; sandbox");
            }

            return $response;
        } catch (HttpException $e) {
            throw $e;
        } catch (\Exception $e) {
            abort(404, 'File not found or access denied.');
        }
    }
}
