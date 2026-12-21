<?php

namespace Tests\Feature;

use App\Models\ArchiveYear;
use App\Models\User;
use App\Services\GoogleDriveService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class ArchiveYearAuthorizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_role_without_a_direct_permission_cannot_create_archive_years(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']));

        $this->actingAs($admin)
            ->post(route('arsip.store'), [
                'year' => '2027',
                'title' => 'Sample Archive Year',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('archive_years', ['year' => '2027']);
    }

    public function test_user_with_direct_archive_year_permission_can_create_archive_years(): void
    {
        config(['services.google_drive.root_folder_id' => 'sample-root-folder-id']);

        $permission = Permission::firstOrCreate([
            'name' => 'manage_archive_years',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']));
        $user->givePermissionTo($permission);

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('hasCredentials')->once()->andReturn(true);
        $driveService->shouldReceive('getOrCreateFolderPath')
            ->once()
            ->with('sample-root-folder-id', ['2027'])
            ->andReturn('sample-year-folder-id');

        $this->actingAs($user)
            ->post(route('arsip.store'), [
                'year' => '2027',
                'title' => 'Sample Archive Year',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('archive_years', [
            'year' => '2027',
            'title' => 'Sample Archive Year',
            'gdrive_folder_id' => 'sample-year-folder-id',
            'is_active' => true,
        ]);
    }

    public function test_archive_year_status_changes_keep_the_archive_year_record(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'manage_archive_years',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);
        $archiveYear = ArchiveYear::query()->create([
            'year' => '2027',
            'title' => 'Sample Archive Year',
            'gdrive_folder_id' => 'sample-year-folder-id',
            'is_active' => true,
        ]);
        $this->mock(GoogleDriveService::class);

        $this->actingAs($user)
            ->put(route('arsip.status', $archiveYear), ['is_active' => false])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('archive_years', [
            'id' => $archiveYear->id,
            'year' => '2027',
            'is_active' => false,
        ]);

        $this->actingAs($user)
            ->put(route('arsip.status', $archiveYear), ['is_active' => true])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('archive_years', [
            'id' => $archiveYear->id,
            'year' => '2027',
            'is_active' => true,
        ]);
    }

    public function test_inactive_archive_year_is_not_visible_to_regular_users(): void
    {
        $archiveYear = ArchiveYear::query()->create([
            'year' => '2027',
            'title' => 'Sample Archive Year',
            'gdrive_folder_id' => 'sample-year-folder-id',
            'is_active' => false,
        ]);
        $this->mock(GoogleDriveService::class);

        $this->actingAs(User::factory()->create())
            ->get(route('arsip.year', $archiveYear->year))
            ->assertInertia(fn ($page) => $page
                ->component('Dashboard/Arsip/NotFound'));
    }

    public function test_user_without_archive_year_permission_cannot_change_archive_year_status(): void
    {
        $archiveYear = ArchiveYear::query()->create([
            'year' => '2027',
            'title' => 'Sample Archive Year',
            'gdrive_folder_id' => 'sample-year-folder-id',
            'is_active' => true,
        ]);
        $this->mock(GoogleDriveService::class);

        $this->actingAs(User::factory()->create())
            ->put(route('arsip.status', $archiveYear), ['is_active' => false])
            ->assertForbidden();

        $this->assertDatabaseHas('archive_years', [
            'id' => $archiveYear->id,
            'is_active' => true,
        ]);
    }

    public function test_archive_year_creation_returns_503_when_google_drive_is_not_configured(): void
    {
        config(['services.google_drive.root_folder_id' => null]);

        $permission = Permission::firstOrCreate([
            'name' => 'manage_archive_years',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('hasCredentials')->once()->andReturn(true);
        $driveService->shouldNotReceive('getOrCreateFolderPath');

        $this->actingAs($user)
            ->post(route('arsip.store'), [
                'year' => '2027',
                'title' => 'Sample Archive Year',
            ])
            ->assertServiceUnavailable();

        $this->assertDatabaseMissing('archive_years', ['year' => '2027']);
    }

    public function test_changing_archive_year_renames_its_drive_folder(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'manage_archive_years',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);
        $archiveYear = ArchiveYear::query()->create([
            'year' => '2027',
            'title' => 'Sample Archive Year',
            'gdrive_folder_id' => 'sample-year-folder-id',
        ]);

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldReceive('hasCredentials')->once()->andReturn(true);
        $driveService->shouldReceive('renameFile')->once()->with('sample-year-folder-id', '2028');

        $this->actingAs($user)
            ->put(route('arsip.update', $archiveYear), [
                'year' => '2028',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('archive_years', [
            'id' => $archiveYear->id,
            'year' => '2028',
            'gdrive_folder_id' => 'sample-year-folder-id',
        ]);
    }

    public function test_duplicate_archive_year_is_rejected_before_renaming_its_drive_folder(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'manage_archive_years',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);
        $archiveYear = ArchiveYear::query()->create([
            'year' => '2027',
            'title' => 'Sample Archive Year',
            'gdrive_folder_id' => 'sample-year-folder-id',
        ]);
        ArchiveYear::query()->create([
            'year' => '2028',
            'title' => 'Another Sample Archive Year',
            'gdrive_folder_id' => 'another-year-folder-id',
        ]);

        $driveService = $this->mock(GoogleDriveService::class);
        $driveService->shouldNotReceive('hasCredentials');
        $driveService->shouldNotReceive('renameFile');

        $this->actingAs($user)
            ->put(route('arsip.update', $archiveYear), [
                'year' => '2028',
            ])
            ->assertSessionHasErrors('year');

        $this->assertDatabaseHas('archive_years', [
            'id' => $archiveYear->id,
            'year' => '2027',
        ]);
    }
}
