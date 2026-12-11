<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class UserControllerTest extends TestCase
{
    use RefreshDatabase;

    public function test_user_table_search_role_filter_and_pagination_apply_together(): void
    {
        $admin = User::factory()->create(['name' => 'Table Administrator']);
        $this->grantUserManagement($admin);

        for ($index = 1; $index <= 11; $index++) {
            $user = User::factory()->create([
                'name' => "Searchable Person {$index}",
                'email' => "searchable-{$index}@example.test",
            ]);
            $user->assignRole(Role::firstOrCreate(['name' => 'User', 'guard_name' => 'web']));
        }

        $this->actingAs($admin)
            ->get(route('users.index', [
                'search' => 'Searchable',
                'role' => 'User',
                'page' => 2,
            ]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Users/Index')
                ->where('users.total', 11)
                ->where('users.current_page', 2)
                ->has('users.data', 1)
                ->where('users.data.0.roles.0', 'User')
                ->where('filters.search', 'Searchable')
                ->where('filters.role', 'User'));
    }

    public function test_user_search_does_not_turn_sql_like_input_into_a_broad_match(): void
    {
        $admin = User::factory()->create(['name' => 'Table Administrator']);
        $this->grantUserManagement($admin);
        User::factory()->create(['name' => 'Regular User']);

        $this->actingAs($admin)
            ->get(route('users.index', ['search' => "' OR 1=1 --"]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.total', 0)
                ->has('users.data', 0));
    }

    public function test_user_table_rejects_an_unknown_role_filter(): void
    {
        $admin = User::factory()->create();
        $this->grantUserManagement($admin);

        $this->actingAs($admin)
            ->get(route('users.index', ['role' => 'not-a-real-role']))
            ->assertSessionHasErrors('role');
    }

    public function test_user_management_requires_a_direct_permission(): void
    {
        $admin = User::factory()->create();
        $admin->assignRole(Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']));

        $this->actingAs($admin)
            ->get(route('users.index'))
            ->assertForbidden();
    }

    public function test_access_update_persists_a_single_role_and_direct_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $this->grantUserManagement($admin);
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('users.update-access', $target), [
                'role' => 'Admin',
                'permissions' => ['upload-dokumen'],
            ])
            ->assertSessionHasNoErrors();

        $target->refresh();
        $this->assertTrue($target->hasRole('Admin'));
        $this->assertTrue($target->hasDirectPermission('upload-dokumen'));
        $this->assertFalse($target->hasPermissionTo('manage-arsip'));

        $auditLog = AuditLog::query()->where('action', 'user.access_updated')->firstOrFail();
        $this->assertSame($target->id, (int) $auditLog->subject_id);
        $this->assertSame(['role', 'permissions'], $auditLog->changed_fields);
    }

    public function test_permission_catalog_is_fixed_and_displays_the_selected_users_direct_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::findByName('Super Admin', 'web'));
        $target = User::factory()->create();
        $target->assignRole(Role::findByName('User', 'web'));
        $target->givePermissionTo(Permission::findByName('upload-dokumen', 'web'));

        $this->actingAs($superAdmin)
            ->get(route('permissions.index', ['user_id' => $target->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Permissions/Index')
                ->has('permissions', 16)
                ->where('selectedUser.id', $target->id)
                ->where('selectedUser.permissions', ['upload-dokumen'])
                ->where('canAssignManageUsers', true));
    }

    public function test_permission_update_changes_direct_permissions_without_changing_the_users_role(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::findByName('Super Admin', 'web'));
        $target = User::factory()->create();
        $target->assignRole(Role::findByName('User', 'web'));
        $target->givePermissionTo(Permission::findByName('upload-dokumen', 'web'));

        $this->actingAs($superAdmin)
            ->put(route('permissions.update', $target), [
                'permissions' => ['manage-arsip'],
            ])
            ->assertRedirect(route('permissions.index', ['user_id' => $target->id]));

        $target->refresh();
        $this->assertTrue($target->hasRole('User'));
        $this->assertTrue($target->hasDirectPermission('manage-arsip'));
        $this->assertFalse($target->hasDirectPermission('upload-dokumen'));

        $auditLog = AuditLog::query()->where('action', 'user.permissions_updated')->firstOrFail();
        $this->assertSame($target->id, (int) $auditLog->subject_id);
        $this->assertSame(['permissions'], $auditLog->changed_fields);
    }

    public function test_non_super_admin_cannot_grant_manage_users_through_permission_management(): void
    {
        $admin = User::factory()->create();
        $this->grantUserManagement($admin);
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('permissions.update', $target), [
                'permissions' => ['manage_users'],
            ])
            ->assertForbidden();

        $this->assertFalse($target->fresh()->hasDirectPermission('manage_users'));
    }

    public function test_super_admin_permissions_are_shown_as_bypassed_and_cannot_be_updated_directly(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $actor = User::factory()->create();
        $actor->assignRole(Role::findByName('Super Admin', 'web'));
        $target = User::factory()->create();
        $target->assignRole(Role::findByName('Super Admin', 'web'));

        $this->actingAs($actor)
            ->get(route('permissions.index', ['user_id' => $target->id]))
            ->assertInertia(fn (Assert $page) => $page
                ->where('selectedUser.isSuperAdmin', true)
                ->has('selectedUser.permissions', 0));

        $this->actingAs($actor)
            ->put(route('permissions.update', $target), [
                'permissions' => ['manage-arsip'],
            ])
            ->assertForbidden();

        $this->assertFalse($target->fresh()->hasDirectPermission('manage-arsip'));
    }

    public function test_permission_management_requires_manage_users_permission(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)
            ->get(route('permissions.index'))
            ->assertForbidden();
    }

    public function test_admin_cannot_assign_super_admin_role_or_manage_users_permission(): void
    {
        $admin = User::factory()->create();
        $this->grantUserManagement($admin);
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('users.update-access', $target), [
                'role' => 'Super Admin',
                'permissions' => [],
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('users.update-access', $target), [
                'role' => 'User',
                'permissions' => ['manage_users'],
            ])
            ->assertForbidden();

        $this->assertFalse($target->fresh()->hasRole('Super Admin'));
        $this->assertFalse($target->fresh()->hasDirectPermission('manage_users'));
    }

    private function grantUserManagement(User $user): void
    {
        $user->assignRole(Role::firstOrCreate(['name' => 'Admin', 'guard_name' => 'web']));
        $user->givePermissionTo(Permission::firstOrCreate(['name' => 'manage_users', 'guard_name' => 'web']));
    }
}
