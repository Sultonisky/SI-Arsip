<?php

namespace Tests\Feature;

use App\Models\ArchiveYear;
use App\Models\PendingUpload;
use App\Models\User;
use App\Services\GoogleDriveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UploadControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_pending_upload_table_filters_and_paginates_only_pending_records(): void
    {
        $admin = User::factory()->create(['name' => 'Table Administrator']);
        $admin->assignRole(Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']));
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'upload-dokumen', 'guard_name' => 'web']));
        $uploader = User::factory()->create(['name' => 'Sample Uploader']);

        for ($index = 1; $index <= 11; $index++) {
            $this->createPendingUpload($uploader, [
                'title' => "Report {$index}",
                'year' => '2026',
                'type' => 'masuk',
                'classification' => 'biasa',
                'description' => $index === 1 ? 'Rincian untuk laporan pertama.' : null,
            ]);
        }

        $this->createPendingUpload($uploader, [
            'title' => 'Report from another year',
            'year' => '2025',
            'type' => 'keluar',
            'classification' => 'rahasia',
        ]);
        $this->createPendingUpload($uploader, [
            'title' => 'Approved report',
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
            'status' => 'approved',
        ]);

        $this->actingAs($admin)
            ->get(route('upload.index', [
                'search' => 'Report',
                'year' => '2026',
                'type' => 'masuk',
                'classification' => 'biasa',
                'page' => 2,
            ]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Upload/Index')
                ->where('pendingUploads.total', 11)
                ->where('pendingUploads.current_page', 2)
                ->has('pendingUploads.data', 1)
                ->where('pendingUploads.data.0.title', 'Report 1')
                ->where('pendingUploads.data.0.description', 'Rincian untuk laporan pertama.')
                ->where('pendingCount', 12)
                ->where('filters.year', '2026')
                ->where('filters.type', 'masuk')
                ->where('filters.classification', 'biasa'));
    }

    public function test_approval_stores_archive_in_year_type_and_classification_folders(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'approve_archive', 'guard_name' => 'web']));
        $uploader = User::factory()->create();
        $archiveYear = ArchiveYear::query()->create([
            'year' => '2026',
            'title' => 'Sample Archive Year',
            'gdrive_folder_id' => 'sample-year-folder-id',
        ]);
        $upload = $this->createPendingUpload($uploader, [
            'stored_filename' => 'sample-report.pdf',
            'original_filename' => 'sample-report.pdf',
        ]);
        Storage::disk('local')->put('uploads/pending/sample-report.pdf', '%PDF-1.4 sample');

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('getOrCreateFolderPath')
            ->once()
            ->with($archiveYear->gdrive_folder_id, ['Surat Masuk', 'Biasa'])
            ->andReturn('sample-classification-folder-id');
        $driveService->shouldReceive('uploadFileToDrive')
            ->once()
            ->withArgs(fn (string $folderId, string $filePath, string $fileName, string $mimeType): bool => $folderId === 'sample-classification-folder-id'
                && file_exists($filePath)
                && $fileName === 'sample-report.pdf'
                && $mimeType === 'application/pdf'
            )
            ->andReturn('sample-drive-file-id');
        $driveService->shouldReceive('clearFolderCache')->once()->with('sample-classification-folder-id');

        $this->actingAs($admin)
            ->from(route('upload.index'))
            ->post(route('upload.approve', $upload))
            ->assertRedirect(route('upload.index'));

        $this->assertDatabaseHas('pending_uploads', [
            'id' => $upload->id,
            'status' => 'approved',
            'gdrive_file_id' => 'sample-drive-file-id',
            'approved_by' => $admin->id,
        ]);
        Storage::disk('local')->assertMissing('uploads/pending/sample-report.pdf');
    }

    public function test_failed_drive_upload_keeps_pending_record_and_staged_file(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'approve_archive', 'guard_name' => 'web']));
        $uploader = User::factory()->create();
        ArchiveYear::query()->create([
            'year' => '2026',
            'title' => 'Sample Archive Year',
            'gdrive_folder_id' => 'sample-year-folder-id',
        ]);
        $upload = $this->createPendingUpload($uploader, [
            'stored_filename' => 'sample-report.pdf',
            'original_filename' => 'sample-report.pdf',
        ]);
        Storage::disk('local')->put('uploads/pending/sample-report.pdf', '%PDF-1.4 sample');

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('getOrCreateFolderPath')
            ->once()
            ->andReturn('sample-classification-folder-id');
        $driveService->shouldReceive('uploadFileToDrive')
            ->once()
            ->andThrow(new \RuntimeException('Drive unavailable'));
        $driveService->shouldNotReceive('clearFolderCache');

        $this->actingAs($admin)
            ->from(route('upload.index'))
            ->post(route('upload.approve', $upload))
            ->assertRedirect(route('upload.index'));

        $this->assertDatabaseHas('pending_uploads', [
            'id' => $upload->id,
            'status' => 'pending',
            'gdrive_file_id' => null,
        ]);
        Storage::disk('local')->assertExists('uploads/pending/sample-report.pdf');
    }

    private function createPendingUpload(User $uploader, array $attributes = []): PendingUpload
    {
        return PendingUpload::query()->create(array_merge([
            'title' => 'Sample report',
            'description' => null,
            'year' => '2026',
            'type' => 'masuk',
            'classification' => 'biasa',
            'original_filename' => 'sample-report.pdf',
            'stored_filename' => 'sample-report.pdf',
            'status' => 'pending',
            'uploaded_by' => $uploader->id,
        ], $attributes));
    }
}
