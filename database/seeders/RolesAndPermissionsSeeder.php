<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolesAndPermissionsSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        $permissions = [
            'manage_users',
            'manage_user_status',
            'view_audit_logs',
            'manage_archive_years',
            'create_archive',
            'edit_archive',
            'manage_archive_status',
            'approve_archive',
            'view_upload_pending',
            'view_upload_approved',
            'view_upload_rejected',
            'view-terbatas',
            'view-rahasia',
            'upload-dokumen',
            'manage-arsip',
        ];

        foreach ($permissions as $permission) {
            Permission::firstOrCreate([
                'name' => $permission,
                'guard_name' => 'web',
            ]);
        }

        foreach (['Super Admin', 'Admin', 'User'] as $roleName) {
            Role::firstOrCreate([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
}
