<?php

namespace Tests\Feature;

use App\Models\ArchiveYear;
use App\Models\PendingUpload;
use App\Models\User;
use App\Services\GoogleDriveService;
use Database\Seeders\RolesAndPermissionsSeeder;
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
        $this->grantUploadStatusPermissions($admin, ['pending']);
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
                ->where('pendingUploads.data.0.original_filename', 'sample-report.pdf')
                ->where('pendingCount', 12)
                ->where('statusCounts.pending', 12)
                ->where('statusCounts.all', 12)
                ->where('availableStatuses', ['pending'])
                ->where('canReview', false)
                ->where('canUpload', true)
                ->where('filters.year', '2026')
                ->where('filters.type', 'masuk')
                ->where('filters.classification', 'biasa')
                ->where('filters.status', 'pending'));
    }

    public function test_upload_index_filters_and_displays_review_history(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'upload-dokumen', 'guard_name' => 'web']));
        $this->grantUploadStatusPermissions($admin, ['pending', 'approved', 'rejected']);
        $uploader = User::factory()->create();
        $reviewer = User::factory()->create(['name' => 'Sample Reviewer']);

        $this->createPendingUpload($uploader, [
            'title' => 'Approved report',
            'status' => 'approved',
            'approved_by' => $reviewer->id,
        ]);
        $this->createPendingUpload($uploader, [
            'title' => 'Rejected report',
            'status' => 'rejected',
            'rejected_by' => $reviewer->id,
        ]);
        $this->createPendingUpload($uploader, ['title' => 'Pending report']);

        $this->actingAs($admin)
            ->get(route('upload.index', ['status' => 'approved']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'approved')
                ->where('pendingUploads.total', 1)
                ->where('pendingUploads.data.0.status', 'approved')
                ->where('pendingUploads.data.0.reviewer_name', 'Sample Reviewer')
                ->where('statusCounts.approved', 1)
                ->where('availableStatuses', ['pending', 'approved', 'rejected']));

        $this->actingAs($admin)
            ->get(route('upload.index', ['status' => 'rejected']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'rejected')
                ->where('pendingUploads.total', 1)
                ->where('pendingUploads.data.0.status', 'rejected')
                ->where('pendingUploads.data.0.reviewer_name', 'Sample Reviewer'));

        $this->actingAs($admin)
            ->get(route('upload.index', ['status' => 'all']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('filters.status', 'all')
                ->where('pendingUploads.total', 3)
                ->where('statusCounts.all', 3));
    }

    public function test_upload_index_only_exposes_statuses_granted_to_the_user(): void
    {
        $viewer = User::factory()->create();
        $this->grantUploadStatusPermissions($viewer, ['pending']);
        $uploader = User::factory()->create();
        $this->createPendingUpload($uploader, ['title' => 'Waiting report']);
        $this->createPendingUpload($uploader, [
            'title' => 'Approved report',
            'status' => 'approved',
        ]);
        $this->createPendingUpload($uploader, [
            'title' => 'Rejected report',
            'status' => 'rejected',
        ]);

        $this->actingAs($viewer)
            ->get(route('upload.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('availableStatuses', ['pending'])
                ->where('pendingUploads.total', 1)
                ->where('pendingUploads.data.0.title', 'Waiting report')
                ->where('statusCounts.all', 1));

        $this->actingAs($viewer)
            ->get(route('upload.index', ['status' => 'approved']))
            ->assertForbidden();

        $this->actingAs($viewer)
            ->get(route('upload.index', ['status' => 'all']))
            ->assertForbidden();

        $approvedViewer = User::factory()->create();
        $this->grantUploadStatusPermissions($approvedViewer, ['approved']);

        $this->actingAs($approvedViewer)
            ->get(route('upload.index'))
            ->assertInertia(fn (Assert $page) => $page
                ->where('availableStatuses', ['approved'])
                ->where('filters.status', 'approved')
                ->where('pendingUploads.total', 1)
                ->where('pendingUploads.data.0.title', 'Approved report')
                ->where('pendingCount', 0));
    }

    public function test_existing_upload_permissions_are_mapped_to_status_visibility(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $uploader = User::factory()->create();
        $uploader->givePermissionTo(Permission::findByName('upload-dokumen', 'web'));
        $archiveCreator = User::factory()->create();
        $archiveCreator->givePermissionTo(Permission::findByName('create_archive', 'web'));
        $reviewer = User::factory()->create();
        $reviewer->givePermissionTo(Permission::findByName('approve_archive', 'web'));

        $migration = require database_path('migrations/2026_12_21_084919_add_upload_status_view_permissions.php');
        $migration->up();

        $this->assertTrue($uploader->fresh()->hasDirectPermission('view_upload_pending'));
        $this->assertFalse($uploader->fresh()->hasDirectPermission('view_upload_approved'));
        $this->assertTrue($archiveCreator->fresh()->hasDirectPermission('view_upload_pending'));
        $this->assertTrue($reviewer->fresh()->hasDirectPermission('view_upload_pending'));
        $this->assertTrue($reviewer->fresh()->hasDirectPermission('view_upload_approved'));
        $this->assertTrue($reviewer->fresh()->hasDirectPermission('view_upload_rejected'));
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

    public function test_rejection_records_the_reviewing_user(): void
    {
        Storage::fake('local');
        $admin = User::factory()->create();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'approve_archive', 'guard_name' => 'web']));
        $upload = $this->createPendingUpload(User::factory()->create());
        Storage::disk('local')->put('uploads/pending/sample-report.pdf', '%PDF-1.4 sample');

        $this->actingAs($admin)
            ->from(route('upload.index'))
            ->post(route('upload.reject', $upload))
            ->assertRedirect(route('upload.index'));

        $this->assertDatabaseHas('pending_uploads', [
            'id' => $upload->id,
            'status' => 'rejected',
            'rejected_by' => $admin->id,
        ]);
        Storage::disk('local')->assertMissing('uploads/pending/sample-report.pdf');
    }

    public function test_review_actions_are_limited_to_pending_uploads(): void
    {
        $admin = User::factory()->create();
        $admin->givePermissionTo(Permission::firstOrCreate(['name' => 'approve_archive', 'guard_name' => 'web']));
        $approvedUpload = $this->createPendingUpload(User::factory()->create(), [
            'status' => 'approved',
            'approved_by' => $admin->id,
        ]);
        $rejectedUpload = $this->createPendingUpload(User::factory()->create(), [
            'status' => 'rejected',
            'rejected_by' => $admin->id,
        ]);

        $this->actingAs($admin)
            ->post(route('upload.approve', $approvedUpload))
            ->assertForbidden();

        $this->actingAs($admin)
            ->post(route('upload.reject', $rejectedUpload))
            ->assertForbidden();

        $this->assertDatabaseHas('pending_uploads', [
            'id' => $approvedUpload->id,
            'status' => 'approved',
        ]);
        $this->assertDatabaseHas('pending_uploads', [
            'id' => $rejectedUpload->id,
            'status' => 'rejected',
        ]);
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

    /**
     * @param  array<int, string>  $statuses
     */
    private function grantUploadStatusPermissions(User $user, array $statuses): void
    {
        foreach ($statuses as $status) {
            $user->givePermissionTo(Permission::firstOrCreate([
                'name' => "view_upload_{$status}",
                'guard_name' => 'web',
            ]));
        }
    }
}
