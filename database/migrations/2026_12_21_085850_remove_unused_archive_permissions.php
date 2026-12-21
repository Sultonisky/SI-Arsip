<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const UNUSED_PERMISSIONS = [
        'manage_settings',
        'manage_gdrive_folders',
        'view_all_archives',
        'view_subbag_archives',
        'download_archive',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        DB::table(config('permission.table_names.permissions'))
            ->where('guard_name', 'web')
            ->whereIn('name', self::UNUSED_PERMISSIONS)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        foreach (self::UNUSED_PERMISSIONS as $permission) {
            DB::table(config('permission.table_names.permissions'))
                ->insertOrIgnore([
                    'name' => $permission,
                    'guard_name' => 'web',
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
