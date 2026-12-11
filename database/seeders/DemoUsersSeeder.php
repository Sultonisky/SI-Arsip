<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use RuntimeException;
use Spatie\Permission\PermissionRegistrar;

class DemoUsersSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Demo users cannot be seeded in production.');
        }

        $password = config('seeding.demo_password');

        if (! is_string($password) || strlen($password) < 12) {
            throw new RuntimeException('Set SEED_DEMO_PASSWORD to a value of at least 12 characters.');
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        $users = [
            [
                'name' => 'Sample Super Admin',
                'email' => 'sample.super-admin@example.test',
                'role' => 'Super Admin',
                'permissions' => [],
            ],
            [
                'name' => 'Sample Admin',
                'email' => 'sample.admin@example.test',
                'role' => 'Admin',
                'permissions' => ['manage_users', 'view_audit_logs', 'upload-dokumen', 'manage-arsip'],
            ],
            [
                'name' => 'Sample User',
                'email' => 'sample.user@example.test',
                'role' => 'User',
                'permissions' => ['view-terbatas'],
            ],
        ];

        foreach ($users as $attributes) {
            $user = User::updateOrCreate(
                ['email' => $attributes['email']],
                [
                    'name' => $attributes['name'],
                    'password' => $password,
                    'email_verified_at' => now(),
                ]
            );

            $user->syncRoles([$attributes['role']]);
            $user->syncPermissions($attributes['permissions']);
        }
    }
}
