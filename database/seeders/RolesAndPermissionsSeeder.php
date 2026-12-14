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
            'manage_settings',
            'manage_archive_years',
            'manage_gdrive_folders',
            'view_all_archives',
            'view_subbag_archives',
            'create_archive',
            'edit_archive',
            'delete_archive',
            'approve_archive',
            'download_archive',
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
