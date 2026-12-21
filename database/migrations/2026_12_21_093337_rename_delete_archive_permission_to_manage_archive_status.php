<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $this->renamePermission('delete_archive', 'manage_archive_status');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $this->renamePermission('manage_archive_status', 'delete_archive');
    }

    private function renamePermission(string $from, string $to): void
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $permissionsTable = $tableNames['permissions'];
        $permissionPivot = $columnNames['permission_pivot_key'] ?? 'permission_id';

        $source = DB::table($permissionsTable)
            ->where('name', $from)
            ->where('guard_name', 'web')
            ->first();

        if ($source === null) {
            DB::table($permissionsTable)->insertOrIgnore([
                'name' => $to,
                'guard_name' => 'web',
                'created_at' => now(),
                'updated_at' => now(),
            ]);
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            return;
        }

        $target = DB::table($permissionsTable)
            ->where('name', $to)
            ->where('guard_name', 'web')
            ->first();

        if ($target === null) {
            DB::table($permissionsTable)
                ->where('id', $source->id)
                ->update([
                    'name' => $to,
                    'updated_at' => now(),
                ]);
        } else {
            foreach ([$tableNames['model_has_permissions'], $tableNames['role_has_permissions']] as $assignmentTable) {
                foreach (DB::table($assignmentTable)->where($permissionPivot, $source->id)->get() as $assignment) {
                    $replacement = (array) $assignment;
                    $replacement[$permissionPivot] = $target->id;
                    DB::table($assignmentTable)->insertOrIgnore($replacement);
                }

                DB::table($assignmentTable)->where($permissionPivot, $source->id)->delete();
            }

            DB::table($permissionsTable)->where('id', $source->id)->delete();
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
