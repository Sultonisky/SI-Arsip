<?php

namespace Tests\Feature;

use App\Models\User;
use Database\Seeders\DemoUsersSeeder;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Inertia\Testing\AssertableInertia as Assert;
use RuntimeException;
use Tests\TestCase;

class BagdatinRbacTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeders_create_three_roles_and_assign_permissions_directly_to_users(): void
    {
        $this->seedDemoUsers();

        $this->assertDatabaseCount('roles', 3);
        $this->assertDatabaseHas('roles', ['name' => 'Super Admin', 'guard_name' => 'web']);
        $this->assertDatabaseHas('roles', ['name' => 'Admin', 'guard_name' => 'web']);
        $this->assertDatabaseHas('roles', ['name' => 'User', 'guard_name' => 'web']);
        $this->assertDatabaseCount('role_has_permissions', 0);

        $superAdmin = User::where('email', 'sample.super-admin@example.test')->firstOrFail();
        $admin = User::where('email', 'sample.admin@example.test')->firstOrFail();
        $user = User::where('email', 'sample.user@example.test')->firstOrFail();

        $this->assertTrue($superAdmin->hasRole('Super Admin'));
        $this->assertTrue($superAdmin->can('unlisted.ability'));
        $this->assertTrue($admin->hasRole('Admin'));
        $this->assertTrue($admin->hasDirectPermission('manage_users'));
        $this->assertTrue($user->hasRole('User'));
        $this->assertTrue($user->hasDirectPermission('view-terbatas'));
        $this->assertFalse($user->can('upload-dokumen'));
    }

    public function test_users_with_the_same_role_can_have_different_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $firstUser = User::factory()->create();
        $firstUser->assignRole('User');
        $firstUser->givePermissionTo('upload-dokumen');

        $secondUser = User::factory()->create();
        $secondUser->assignRole('User');

        $this->assertTrue($firstUser->can('upload-dokumen'));
        $this->assertFalse($secondUser->can('upload-dokumen'));
    }

    public function test_super_admin_can_open_upload_page_without_a_direct_permission(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $superAdmin = User::factory()->create();
        $superAdmin->assignRole('Super Admin');

        $this->actingAs($superAdmin)
            ->get(route('upload.create'))
            ->assertOk();
    }

    public function test_demo_user_can_log_in_using_email(): void
    {
        $this->seedDemoUsers();

        $response = $this->post('/login', [
            'email' => 'sample.super-admin@example.test',
            'password' => 'sample-test-password',
        ]);

        $this->assertAuthenticated();
        $response->assertRedirect('/dashboard');
    }

    public function test_demo_users_seeder_refuses_to_run_in_production(): void
    {
        $this->app->detectEnvironment(fn (): string => 'production');

        $this->expectException(RuntimeException::class);

        (new DemoUsersSeeder)->run();
    }

    public function test_user_can_log_in_using_a_fictional_personnel_identifier(): void
    {
        $user = User::factory()->create([
            'email' => 'sample.identifier@example.test',
            'nrp_nip' => 'TST-USER-001',
            'password' => 'sample-test-password',
        ]);

        $response = $this->post('/login', [
            'email' => 'TST-USER-001',
            'password' => 'sample-test-password',
        ]);

        $this->assertAuthenticatedAs($user);
        $response->assertRedirect('/dashboard');
    }

    public function test_inactive_demo_user_cannot_log_in(): void
    {
        $user = User::factory()->create([
            'email' => 'sample.inactive@example.test',
            'is_active' => false,
        ]);

        $response = $this->post('/login', [
            'email' => $user->email,
            'password' => 'password',
        ]);

        $this->assertGuest();
        $response->assertSessionHasErrors('email');
    }

    public function test_handle_inertia_requests_shares_user_access_data(): void
    {
        $this->seedDemoUsers();
        $superAdmin = User::where('email', 'sample.super-admin@example.test')->firstOrFail();

        $this->actingAs($superAdmin)
            ->get('/dashboard')
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->component('Dashboard/Index')
                ->has('auth.user', fn (Assert $user) => $user
                    ->where('email', 'sample.super-admin@example.test')
                    ->where('is_active', true)
                    ->where('canUpload', true)
                    ->where('canViewUploadPending', true)
                    ->where('canViewUploadStatuses', true)
                    ->where('canManageUsers', true)
                    ->where('permissions', [])
                    ->where('roles.0', 'Super Admin')
                    ->etc()
                )
            );
    }

    private function seedDemoUsers(): void
    {
        config(['seeding.demo_password' => 'sample-test-password']);

        $this->seed([
            RolesAndPermissionsSeeder::class,
            DemoUsersSeeder::class,
        ]);
    }
}
