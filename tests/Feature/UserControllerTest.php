<?php

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\User;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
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
                ->where('totalCount', 12)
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

    public function test_user_update_persists_profile_role_and_permissions_without_changing_status(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $this->grantUserManagement($admin);
        $target = User::factory()->create([
            'name' => 'Initial Edit Target',
            'nrp_nip' => '1234567890',
        ]);
        $originalEmail = $target->email;
        $originalPasswordHash = $target->password;
        $target->assignRole(Role::findByName('User', 'web'));

        $this->actingAs($admin)
            ->get(route('users.index', ['search' => 'Initial Edit Target']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.data.0.nrp_nip', '1234567890')
                ->where('users.data.0.rank_grade', $target->rank_grade)
                ->where('users.data.0.position_title', $target->position_title)
                ->where('users.data.0.subbagian', $target->subbagian)
                ->where('users.data.0.is_active', true));

        $this->actingAs($admin)
            ->put(route('users.update', $target), [
                'name' => 'Updated Archive Operator',
                'email' => $originalEmail,
                'nrp_nip' => '9876543211',
                'rank_grade' => 'Pembina IV/a',
                'position_title' => 'Kepala Subbagian',
                'subbagian' => 'ARSIP',
                'password' => '',
                'password_confirmation' => '',
                'is_active' => false,
                'role' => 'Admin',
                'permissions' => ['manage-arsip'],
            ])
            ->assertSessionHasNoErrors();

        $target->refresh();
        $this->assertSame('Updated Archive Operator', $target->name);
        $this->assertSame($originalEmail, $target->email);
        $this->assertSame('9876543211', $target->nrp_nip);
        $this->assertSame('Pembina IV/a', $target->rank_grade);
        $this->assertSame('Kepala Subbagian', $target->position_title);
        $this->assertSame('ARSIP', $target->subbagian);
        $this->assertSame($originalPasswordHash, $target->password);
        $this->assertTrue($target->is_active);
        $this->assertTrue($target->hasRole('Admin'));
        $this->assertTrue($target->hasDirectPermission('manage-arsip'));

        $profileLog = AuditLog::query()
            ->where('action', 'user.updated')
            ->where('subject_id', (string) $target->id)
            ->firstOrFail();
        $this->assertSame([
            'name',
            'nrp_nip',
            'rank_grade',
            'position_title',
            'subbagian',
        ], $profileLog->changed_fields);

        $accessLog = AuditLog::query()
            ->where('action', 'user.access_updated')
            ->where('subject_id', (string) $target->id)
            ->firstOrFail();
        $this->assertSame(['role', 'permissions'], $accessLog->changed_fields);
    }

    public function test_user_password_update_requires_confirmation_and_hashes_the_new_password(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $this->grantUserManagement($admin);
        $target = User::factory()->create();
        $originalPasswordHash = $target->password;
        $profileData = [
            'name' => $target->name,
            'email' => $target->email,
            'nrp_nip' => $target->nrp_nip,
            'rank_grade' => $target->rank_grade,
            'position_title' => $target->position_title,
            'subbagian' => $target->subbagian,
            'role' => 'User',
            'permissions' => [],
        ];

        $this->actingAs($admin)
            ->put(route('users.update', $target), [
                ...$profileData,
                'password' => 'TestNewPassword123!',
                'password_confirmation' => 'WrongPassword123!',
            ])
            ->assertSessionHasErrors('password');

        $this->assertSame($originalPasswordHash, $target->fresh()->password);

        $this->actingAs($admin)
            ->put(route('users.update', $target), [
                ...$profileData,
                'password' => 'TestNewPassword123!',
                'password_confirmation' => 'TestNewPassword123!',
            ])
            ->assertSessionHasNoErrors();

        $target->refresh();
        $this->assertNotSame($originalPasswordHash, $target->password);
        $this->assertTrue(Hash::check('TestNewPassword123!', $target->password));
    }

    public function test_status_permission_can_open_user_management_and_toggle_other_accounts(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $statusManager = User::factory()->create();
        $statusManager->givePermissionTo(Permission::findByName('manage_user_status', 'web'));
        $target = User::factory()->create(['name' => 'Status Target']);
        $target->assignRole(Role::findByName('User', 'web'));
        $target->givePermissionTo(Permission::findByName('upload-dokumen', 'web'));

        $this->actingAs($statusManager)
            ->get(route('users.index', ['search' => 'Status Target']))
            ->assertInertia(fn (Assert $page) => $page
                ->where('users.data.0.can_edit', false)
                ->where('users.data.0.can_manage_status', true)
                ->where('users.data.0.permission_count', 1)
                ->where('users.data.0.permissions', []));

        $this->actingAs($statusManager)
            ->put(route('users.update-status', $target), ['is_active' => false])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Akun pengguna berhasil dinonaktifkan.')
            ->assertInertiaFlash('toast.severity', 'success');

        $this->assertFalse($target->fresh()->is_active);

        $this->actingAs($statusManager)
            ->put(route('users.update-status', $target), ['is_active' => true])
            ->assertSessionHasNoErrors()
            ->assertInertiaFlash('toast.message', 'Akun pengguna berhasil diaktifkan.')
            ->assertInertiaFlash('toast.severity', 'success');

        $this->assertTrue($target->fresh()->is_active);

        $statusLogs = AuditLog::query()
            ->where('action', 'user.updated')
            ->where('subject_id', (string) $target->id)
            ->orderBy('id')
            ->get();
        $this->assertCount(2, $statusLogs);
        $this->assertSame(['is_active'], $statusLogs[0]->changed_fields);
        $this->assertSame(['is_active'], $statusLogs[1]->changed_fields);
    }

    public function test_status_changes_require_the_dedicated_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $this->grantUserManagement($admin);
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('users.update-status', $target), ['is_active' => false])
            ->assertForbidden();

        $this->assertTrue($target->fresh()->is_active);
    }

    public function test_status_manager_cannot_change_own_or_privileged_account_status(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $statusManager = User::factory()->create();
        $statusManager->givePermissionTo(Permission::findByName('manage_user_status', 'web'));
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(Role::findByName('Super Admin', 'web'));
        $userManager = User::factory()->create();
        $userManager->givePermissionTo(Permission::findByName('manage_users', 'web'));

        $this->actingAs($statusManager)
            ->put(route('users.update-status', $statusManager), ['is_active' => false])
            ->assertForbidden();

        $this->actingAs($statusManager)
            ->put(route('users.update-status', $superAdmin), ['is_active' => false])
            ->assertForbidden();

        $this->actingAs($statusManager)
            ->put(route('users.update-status', $userManager), ['is_active' => false])
            ->assertForbidden();

        $this->assertTrue($statusManager->fresh()->is_active);
        $this->assertTrue($superAdmin->fresh()->is_active);
        $this->assertTrue($userManager->fresh()->is_active);
    }

    public function test_user_update_rejects_an_email_assigned_to_another_user(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $this->grantUserManagement($admin);
        $target = User::factory()->create(['name' => 'Original Name']);
        $existingUser = User::factory()->create(['email' => 'existing@example.test']);
        $target->assignRole(Role::findByName('User', 'web'));
        $auditLogCount = AuditLog::query()->count();

        $this->actingAs($admin)
            ->put(route('users.update', $target), [
                'name' => 'Changed Name',
                'email' => $existingUser->email,
                'nrp_nip' => $target->nrp_nip,
                'rank_grade' => $target->rank_grade,
                'position_title' => $target->position_title,
                'subbagian' => $target->subbagian,
                'role' => 'User',
                'permissions' => [],
            ])
            ->assertSessionHasErrors('email');

        $this->assertSame('Original Name', $target->fresh()->name);
        $this->assertSame($auditLogCount, AuditLog::query()->count());
    }

    public function test_user_update_prevents_an_admin_from_granting_manage_users(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $this->grantUserManagement($admin);
        $target = User::factory()->create();
        $target->assignRole(Role::findByName('User', 'web'));

        $this->actingAs($admin)
            ->put(route('users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'nrp_nip' => $target->nrp_nip,
                'rank_grade' => $target->rank_grade,
                'position_title' => $target->position_title,
                'subbagian' => $target->subbagian,
                'role' => 'User',
                'permissions' => ['manage_users'],
            ])
            ->assertForbidden();

        $this->assertFalse($target->fresh()->hasDirectPermission('manage_users'));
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
                ->has('permissions', 15)
                ->where('selectedUser.id', $target->id)
                ->where('selectedUser.permissions', ['upload-dokumen'])
                ->where('canAssignManageUsers', true)
                ->where('canAssignManageUserStatus', true));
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

    public function test_non_super_admin_cannot_grant_manage_user_status_through_management_endpoints(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create();
        $this->grantUserManagement($admin);
        $target = User::factory()->create();

        $this->actingAs($admin)
            ->put(route('users.update', $target), [
                'name' => $target->name,
                'email' => $target->email,
                'nrp_nip' => $target->nrp_nip,
                'rank_grade' => $target->rank_grade,
                'position_title' => $target->position_title,
                'subbagian' => $target->subbagian,
                'role' => 'User',
                'permissions' => ['manage_user_status'],
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('users.update-access', $target), [
                'role' => 'User',
                'permissions' => ['manage_user_status'],
            ])
            ->assertForbidden();

        $this->actingAs($admin)
            ->put(route('permissions.update', $target), [
                'permissions' => ['manage_user_status'],
            ])
            ->assertForbidden();

        $this->assertFalse($target->fresh()->hasDirectPermission('manage_user_status'));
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
