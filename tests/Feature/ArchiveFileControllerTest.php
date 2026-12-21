<?php

namespace Tests\Feature;

use App\Models\ArchiveFileStatus;
use App\Models\ArchiveYear;
use App\Models\User;
use App\Services\GoogleDriveService;
use Google\Service\Drive\DriveFile;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Cache;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class ArchiveFileControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_cached_ordinary_archive_listing_keeps_file_details_on_later_requests(): void
    {
        $user = User::factory()->create();
        $archiveYear = ArchiveYear::query()->create([
            'year' => 2026,
            'title' => 'Arsip 2026',
            'gdrive_folder_id' => 'test-folder-2026',
            'is_active' => true,
        ]);

        $driveFile = new DriveFile;
        $driveFile->setId('sample-drive-file-id');
        $driveFile->setName('arsip-biasa.png');
        $driveFile->setMimeType('image/png');
        $driveFile->setSize('2048');
        $driveFile->setCreatedTime('2026-12-21T08:00:00.000Z');

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('hasCredentials')->twice()->andReturn(true);
        $driveService->shouldReceive('getSubfolderIdByName')
            ->twice()
            ->andReturn('type-folder', 'classification-folder');
        $driveService->shouldReceive('getFilesInFolder')
            ->once()
            ->with('classification-folder')
            ->andReturn([$driveFile]);

        Cache::forget("gdrive_files_v2_{$archiveYear->id}_Surat Masuk_biasa");

        $url = route('arsip.show', [
            'year' => $archiveYear->year,
            'type' => 'masuk',
            'classification' => 'biasa',
        ]);

        $this->actingAs($user)->get($url)->assertInertia(fn (Assert $page) => $page
            ->has('files', 1)
            ->where('files.0.name', 'arsip-biasa.png'));

        $this->actingAs($user)->get($url)->assertInertia(fn (Assert $page) => $page
            ->has('files', 1)
            ->where('files.0.id', 'sample-drive-file-id')
            ->where('files.0.name', 'arsip-biasa.png'));
    }

    public function test_regular_user_cannot_view_a_secret_archive_table(): void
    {
        Permission::create(['name' => 'manage-arsip', 'guard_name' => 'web']);
        Permission::create(['name' => 'view-rahasia', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $archiveYear = ArchiveYear::query()->create([
            'year' => 2026,
            'title' => 'Arsip 2026',
            'gdrive_folder_id' => 'test-folder-2026',
            'is_active' => true,
        ]);
        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldNotReceive('hasCredentials');

        $this->actingAs($user)
            ->get(route('arsip.show', [
                'year' => $archiveYear->year,
                'type' => 'masuk',
                'classification' => 'rahasia',
            ]))
            ->assertRedirect(route('arsip.year', ['year' => $archiveYear->year]))
            ->assertInertiaFlash('toast.message', 'Akses ditolak. Dokumen Rahasia hanya dapat diakses oleh Admin.')
            ->assertInertiaFlash('toast.severity', 'error');
    }

    public function test_archive_file_table_search_filter_and_pagination_are_server_side(): void
    {
        Permission::create(['name' => 'manage-arsip', 'guard_name' => 'web']);
        Permission::create(['name' => 'view-rahasia', 'guard_name' => 'web']);

        $user = User::factory()->create();
        $archiveYear = ArchiveYear::query()->create([
            'year' => 2026,
            'title' => 'Arsip 2026',
            'gdrive_folder_id' => 'test-folder-2026',
            'is_active' => true,
        ]);

        $files = [];
        for ($index = 1; $index <= 11; $index++) {
            $files[] = [
                'id' => "pdf-file-{$index}",
                'name' => "Memo {$index}.pdf",
                'mimeType' => 'application/pdf',
                'size' => '1024',
                'createdTime' => '2026-10-01T10:00:00.000Z',
                'webViewLink' => '#',
            ];
        }
        $files[] = [
            'id' => 'word-file',
            'name' => 'Memo Word.docx',
            'mimeType' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'size' => '1024',
            'createdTime' => '2026-10-01T10:00:00.000Z',
            'webViewLink' => '#',
        ];

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('hasCredentials')->once()->andReturn(true);
        $driveService->shouldReceive('getSubfolderIdByName')
            ->twice()
            ->andReturn('type-folder', 'classification-folder');
        $driveService->shouldReceive('getFilesInFolder')
            ->once()
            ->with('classification-folder')
            ->andReturn($files);

        Cache::forget("gdrive_files_v2_{$archiveYear->id}_Surat Masuk_biasa");

        $this->actingAs($user)
            ->get(route('arsip.show', [
                'year' => $archiveYear->year,
                'type' => 'masuk',
                'classification' => 'biasa',
                'search' => 'Memo',
                'file_type' => 'pdf',
                'page' => 2,
            ]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Arsip/Show')
                ->has('files', 1)
                ->where('files.0.id', 'pdf-file-11')
                ->where('pagination.total', 11)
                ->where('pagination.current_page', 2)
                ->where('filters.search', 'Memo')
                ->where('filters.file_type', 'pdf'));
    }

    public function test_inactive_archive_files_are_hidden_from_regular_users_but_visible_to_managers(): void
    {
        $managerPermission = Permission::firstOrCreate([
            'name' => 'manage_archive_status',
            'guard_name' => 'web',
        ]);
        $regularUser = User::factory()->create();
        $manager = User::factory()->create();
        $manager->givePermissionTo($managerPermission);
        $archiveYear = ArchiveYear::query()->create([
            'year' => 2026,
            'title' => 'Arsip 2026',
            'gdrive_folder_id' => 'test-folder-2026',
            'is_active' => true,
        ]);
        ArchiveFileStatus::query()->create([
            'google_drive_file_id' => 'inactive-file-id',
            'is_active' => false,
        ]);

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('hasCredentials')->twice()->andReturn(true);
        $driveService->shouldReceive('getSubfolderIdByName')
            ->twice()
            ->andReturn('type-folder', 'classification-folder');
        $driveService->shouldReceive('getFilesInFolder')
            ->once()
            ->with('classification-folder')
            ->andReturn([
                [
                    'id' => 'active-file-id',
                    'name' => 'Active.pdf',
                    'mimeType' => 'application/pdf',
                    'size' => '1024',
                    'createdTime' => '2026-10-01T10:00:00.000Z',
                ],
                [
                    'id' => 'inactive-file-id',
                    'name' => 'Inactive.pdf',
                    'mimeType' => 'application/pdf',
                    'size' => '1024',
                    'createdTime' => '2026-10-01T10:00:00.000Z',
                ],
            ]);

        Cache::forget("gdrive_files_v2_{$archiveYear->id}_Surat Masuk_biasa");

        $url = route('arsip.show', [
            'year' => $archiveYear->year,
            'type' => 'masuk',
            'classification' => 'biasa',
        ]);

        $this->actingAs($regularUser)
            ->get($url)
            ->assertInertia(fn (Assert $page) => $page
                ->has('files', 1)
                ->where('files.0.id', 'active-file-id')
                ->where('files.0.is_active', true));

        $this->actingAs($manager)
            ->get($url)
            ->assertInertia(fn (Assert $page) => $page
                ->has('files', 2)
                ->where('files.1.id', 'inactive-file-id')
                ->where('files.1.is_active', false));
    }

    public function test_archive_file_status_can_be_changed_without_removing_the_drive_file(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'manage_archive_status',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);
        $archiveYear = ArchiveYear::query()->create([
            'year' => 2026,
            'title' => 'Arsip 2026',
            'gdrive_folder_id' => 'test-folder-2026',
            'is_active' => true,
        ]);

        $metadata = new DriveFile;
        $metadata->setId('drive-file-id');
        $metadata->setParents(['classification-folder']);

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('getSubfolderIdByName')
            ->times(4)
            ->andReturn(
                'type-folder',
                'classification-folder',
                'type-folder',
                'classification-folder'
            );
        $driveService->shouldReceive('getFileMetadata')
            ->twice()
            ->with('drive-file-id')
            ->andReturn($metadata, $metadata);
        $driveService->shouldReceive('getFolderName')
            ->twice()
            ->with('classification-folder')
            ->andReturn('Biasa');

        $this->actingAs($user)
            ->put(route('arsip.file.status', 'drive-file-id'), [
                'is_active' => false,
                'year' => (string) $archiveYear->year,
                'type' => 'masuk',
                'classification' => 'biasa',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('archive_file_statuses', [
            'google_drive_file_id' => 'drive-file-id',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->put(route('arsip.file.status', 'drive-file-id'), [
                'is_active' => true,
                'year' => (string) $archiveYear->year,
                'type' => 'masuk',
                'classification' => 'biasa',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('archive_file_statuses', [
            'google_drive_file_id' => 'drive-file-id',
            'is_active' => true,
        ]);
    }

    public function test_inactive_archive_file_cannot_be_streamed_by_regular_users(): void
    {
        $user = User::factory()->create();
        $archiveYear = ArchiveYear::query()->create([
            'year' => 2026,
            'title' => 'Arsip 2026',
            'gdrive_folder_id' => 'test-folder-2026',
            'is_active' => true,
        ]);
        ArchiveFileStatus::query()->create([
            'google_drive_file_id' => 'inactive-file-id',
            'is_active' => false,
        ]);
        $metadata = new DriveFile;
        $metadata->setParents(['classification-folder']);

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('hasCredentials')->once()->andReturn(true);
        $driveService->shouldReceive('getSubfolderIdByName')
            ->twice()
            ->andReturn('type-folder', 'classification-folder');
        $driveService->shouldReceive('getFileMetadata')
            ->once()
            ->with('inactive-file-id')
            ->andReturn($metadata);
        $driveService->shouldReceive('getFolderName')
            ->once()
            ->with('classification-folder')
            ->andReturn('Biasa');
        $driveService->shouldNotReceive('getFileContent');

        $this->actingAs($user)
            ->get(route('arsip.file.stream', [
                'id' => 'inactive-file-id',
                'year' => $archiveYear->year,
                'type' => 'masuk',
                'classification' => 'biasa',
            ]))
            ->assertNotFound();
    }
}
