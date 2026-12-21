<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesAndPermissionsMigrationTest extends TestCase
{
    use RefreshDatabase;

    public function test_delete_archive_permission_is_renamed_and_keeps_its_assignments(): void
    {
        Permission::query()->where('name', 'manage_archive_status')->delete();

        $permission = Permission::firstOrCreate([
            'name' => 'delete_archive',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);
        $role = Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $migration = require database_path('migrations/2026_12_21_093337_rename_delete_archive_permission_to_manage_archive_status.php');
        $migration->up();

        $this->assertDatabaseMissing('permissions', [
            'name' => 'delete_archive',
            'guard_name' => 'web',
        ]);
        $this->assertDatabaseHas('permissions', [
            'id' => $permission->id,
            'name' => 'manage_archive_status',
            'guard_name' => 'web',
        ]);
        $this->assertDatabaseHas('model_has_permissions', [
            'permission_id' => $permission->id,
            'model_id' => $user->id,
        ]);
        $this->assertDatabaseHas('role_has_permissions', [
            'permission_id' => $permission->id,
            'role_id' => $role->id,
        ]);
        $this->assertTrue($user->fresh()->hasPermissionTo('manage_archive_status'));
    }

    public function test_unused_permission_records_and_grants_are_removed(): void
    {
        $permission = Permission::create([
            'name' => 'manage_settings',
            'guard_name' => 'web',
        ]);
        $user = User::factory()->create();
        $user->givePermissionTo($permission);
        $role = Role::create(['name' => 'Temporary Role', 'guard_name' => 'web']);
        $role->givePermissionTo($permission);

        $migration = require database_path('migrations/2026_12_21_085850_remove_unused_archive_permissions.php');
        $migration->up();

        $this->assertDatabaseMissing('permissions', [
            'name' => 'manage_settings',
            'guard_name' => 'web',
        ]);
        $this->assertDatabaseMissing('model_has_permissions', [
            'permission_id' => $permission->id,
            'model_id' => $user->id,
        ]);
        $this->assertDatabaseMissing('role_has_permissions', [
            'permission_id' => $permission->id,
            'role_id' => $role->id,
        ]);
    }

    public function test_legacy_roles_and_grants_are_converted_to_canonical_roles_and_direct_permissions(): void
    {
        $uploadPermission = Permission::firstOrCreate([
            'name' => 'upload-dokumen',
            'guard_name' => 'web',
        ]);
        $restrictedPermission = Permission::firstOrCreate([
            'name' => 'view-terbatas',
            'guard_name' => 'web',
        ]);
        $legacyUserManagementPermission = Permission::firstOrCreate([
            'name' => 'manage-roles',
            'guard_name' => 'web',
        ]);

        $developerRole = Role::create(['name' => 'Developer', 'guard_name' => 'web']);
        $developerRole->givePermissionTo([$uploadPermission, $legacyUserManagementPermission]);
        $developer = User::factory()->create();
        $developer->assignRole($developerRole);

        $staffRole = Role::create(['name' => 'Analis Data', 'guard_name' => 'web']);
        $staffRole->givePermissionTo($restrictedPermission);
        $staff = User::factory()->create();
        $staff->assignRole($staffRole);

        $legacySuperAdminRole = Role::create(['name' => 'super_admin', 'guard_name' => 'web']);
        $legacySuperAdminRole->givePermissionTo($restrictedPermission);
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole($legacySuperAdminRole);

        $migration = require database_path('migrations/2026_12_11_081253_refactor_roles_and_user_permissions.php');
        $migration->up();

        $developer->refresh();
        $staff->refresh();
        $superAdmin->refresh();

        $this->assertTrue($developer->hasRole('Admin'));
        $this->assertTrue($developer->hasDirectPermission('upload-dokumen'));
        $this->assertTrue($developer->hasDirectPermission('manage_users'));
        $this->assertTrue($staff->hasRole('User'));
        $this->assertTrue($staff->hasDirectPermission('view-terbatas'));
        $this->assertTrue($superAdmin->hasRole('Super Admin'));
        $this->assertFalse($superAdmin->hasDirectPermission('view-terbatas'));
        $this->assertTrue($superAdmin->can('unlisted.ability'));
        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseCount('role_has_permissions', 0);
    }
}
