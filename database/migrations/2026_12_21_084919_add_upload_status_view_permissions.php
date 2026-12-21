<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const PERMISSIONS = [
        'view_upload_pending',
        'view_upload_approved',
        'view_upload_rejected',
    ];

    private const LEGACY_PERMISSION_MAPPING = [
        'upload-dokumen' => ['view_upload_pending'],
        'create_archive' => ['view_upload_pending'],
        'approve_archive' => self::PERMISSIONS,
        'manage-arsip' => self::PERMISSIONS,
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $permissionsTable = $tableNames['permissions'];
        $assignmentsTable = $tableNames['model_has_permissions'];
        $permissionPivot = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $modelKey = $columnNames['model_morph_key'];
        $guardName = 'web';

        foreach (self::PERMISSIONS as $permission) {
            DB::table($permissionsTable)->insertOrIgnore([
                'name' => $permission,
                'guard_name' => $guardName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }

        $newPermissionIds = DB::table($permissionsTable)
            ->whereIn('name', self::PERMISSIONS)
            ->where('guard_name', $guardName)
            ->pluck('id', 'name');
        $legacyPermissionIds = DB::table($permissionsTable)
            ->whereIn('name', array_keys(self::LEGACY_PERMISSION_MAPPING))
            ->where('guard_name', $guardName)
            ->pluck('id', 'name');

        $legacyAssignments = DB::table($assignmentsTable)
            ->where('model_type', 'App\\Models\\User')
            ->whereIn($permissionPivot, $legacyPermissionIds->values())
            ->get([$modelKey, $permissionPivot]);

        foreach ($legacyAssignments as $assignment) {
            $legacyPermission = $legacyPermissionIds->search($assignment->{$permissionPivot});

            foreach (self::LEGACY_PERMISSION_MAPPING[$legacyPermission] ?? [] as $permission) {
                DB::table($assignmentsTable)->insertOrIgnore([
                    $permissionPivot => $newPermissionIds->get($permission),
                    'model_type' => 'App\\Models\\User',
                    $modelKey => $assignment->{$modelKey},
                ]);
            }
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $permissionsTable = $tableNames['permissions'];
        $assignmentsTable = $tableNames['model_has_permissions'];
        $roleAssignmentsTable = $tableNames['role_has_permissions'];
        $permissionPivot = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $guardName = 'web';

        $permissionIds = DB::table($permissionsTable)
            ->whereIn('name', self::PERMISSIONS)
            ->where('guard_name', $guardName)
            ->pluck('id');

        DB::table($assignmentsTable)->whereIn($permissionPivot, $permissionIds)->delete();
        DB::table($roleAssignmentsTable)->whereIn($permissionPivot, $permissionIds)->delete();
        DB::table($permissionsTable)
            ->whereIn('name', self::PERMISSIONS)
            ->where('guard_name', $guardName)
            ->delete();

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
