<?php

namespace Tests\Feature;

use App\Models\User;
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
                'gdrive_folder_id' => 'sample-folder-id',
            ])
            ->assertForbidden();

        $this->assertDatabaseMissing('archive_years', ['year' => '2027']);
    }

    public function test_user_with_direct_archive_year_permission_can_create_archive_years(): void
    {
        $permission = Permission::firstOrCreate([
            'name' => 'manage_archive_years',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->assignRole(Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']));
        $user->givePermissionTo($permission);

        $this->actingAs($user)
            ->post(route('arsip.store'), [
                'year' => '2027',
                'title' => 'Sample Archive Year',
                'gdrive_folder_id' => 'sample-folder-id',
            ])
            ->assertSessionHasNoErrors();

        $this->assertDatabaseHas('archive_years', [
            'year' => '2027',
            'title' => 'Sample Archive Year',
            'gdrive_folder_id' => 'sample-folder-id',
        ]);
    }
}
