<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    private const ROLE_NAMES = ['Super Admin', 'Admin', 'User'];

    private const LEGACY_USER_MANAGEMENT_PERMISSIONS = [
        'manage-roles',
        'manage_roles',
        'manage-permissions',
        'manage_permissions',
    ];

    /**
     * Run the migrations.
     */
    public function up(): void
    {
        $tableNames = config('permission.table_names');
        $columnNames = config('permission.column_names');
        $rolePivot = $columnNames['role_pivot_key'] ?? 'role_id';
        $permissionPivot = $columnNames['permission_pivot_key'] ?? 'permission_id';
        $modelKey = $columnNames['model_morph_key'];
        $guardName = 'web';

        $roleIds = [];

        foreach (self::ROLE_NAMES as $roleName) {
            $role = DB::table($tableNames['roles'])
                ->where('name', $roleName)
                ->where('guard_name', $guardName)
                ->first();

            if ($role === null) {
                $roleId = DB::table($tableNames['roles'])->insertGetId([
                    'name' => $roleName,
                    'guard_name' => $guardName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $roleId = $role->id;
            }

            $roleIds[$roleName] = $roleId;
        }

        $manageUsersPermission = DB::table($tableNames['permissions'])
            ->where('name', 'manage_users')
            ->where('guard_name', $guardName)
            ->first();

        if ($manageUsersPermission === null) {
            $manageUsersPermissionId = DB::table($tableNames['permissions'])->insertGetId([
                'name' => 'manage_users',
                'guard_name' => $guardName,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } else {
            $manageUsersPermissionId = $manageUsersPermission->id;
        }

        $permissionIds = DB::table($tableNames['permissions'])
            ->where('guard_name', $guardName)
            ->pluck('name', 'id');
        $permissionIdMap = $permissionIds->mapWithKeys(
            fn (string $name, int $id): array => [$id => $id]
        )->all();
        $legacyPermissionIds = [];

        foreach (self::LEGACY_USER_MANAGEMENT_PERMISSIONS as $legacyPermission) {
            $legacyPermissionId = $permissionIds->search($legacyPermission, true);

            if ($legacyPermissionId !== false) {
                $permissionIdMap[$legacyPermissionId] = $manageUsersPermissionId;
                $legacyPermissionIds[] = $legacyPermissionId;

                $directAssignments = DB::table($tableNames['model_has_permissions'])
                    ->where($permissionPivot, $legacyPermissionId)
                    ->get();

                foreach ($directAssignments as $assignment) {
                    DB::table($tableNames['model_has_permissions'])->insertOrIgnore([
                        $permissionPivot => $manageUsersPermissionId,
                        'model_type' => $assignment->model_type,
                        $modelKey => $assignment->{$modelKey},
                    ]);
                }

            }
        }

        $roleAssignments = DB::table($tableNames['model_has_roles'].' as assignments')
            ->join($tableNames['roles'].' as assigned_roles', 'assigned_roles.id', '=', 'assignments.'.$rolePivot)
            ->where('assigned_roles.guard_name', $guardName)
            ->select([
                'assignments.'.$rolePivot.' as role_id',
                'assignments.model_type',
                'assignments.'.$modelKey.' as model_id',
                'assigned_roles.name as role_name',
            ])
            ->get();

        $assignmentsByModel = [];

        foreach ($roleAssignments as $assignment) {
            $key = $assignment->model_type.':'.$assignment->model_id;
            $assignmentsByModel[$key]['model_type'] = $assignment->model_type;
            $assignmentsByModel[$key]['model_id'] = $assignment->model_id;
            $assignmentsByModel[$key]['roles'][] = $assignment;
        }

        $newAssignments = [];

        foreach ($assignmentsByModel as $assignment) {
            $targetRole = 'User';

            foreach ($assignment['roles'] as $role) {
                $mappedRole = match (strtolower(str_replace('_', ' ', $role->role_name))) {
                    'super admin' => 'Super Admin',
                    'admin', 'developer' => 'Admin',
                    default => 'User',
                };

                if (array_search($mappedRole, self::ROLE_NAMES, true) < array_search($targetRole, self::ROLE_NAMES, true)) {
                    $targetRole = $mappedRole;
                }
            }

            $newAssignments[] = [
                $rolePivot => $roleIds[$targetRole],
                'model_type' => $assignment['model_type'],
                $modelKey => $assignment['model_id'],
            ];

            if ($targetRole === 'Super Admin') {
                continue;
            }

            foreach ($assignment['roles'] as $role) {
                $rolePermissions = DB::table($tableNames['role_has_permissions'])
                    ->where($rolePivot, $role->role_id)
                    ->pluck($permissionPivot);

                foreach ($rolePermissions as $permissionId) {
                    $directPermissionId = $permissionIdMap[$permissionId] ?? $permissionId;

                    DB::table($tableNames['model_has_permissions'])->insertOrIgnore([
                        $permissionPivot => $directPermissionId,
                        'model_type' => $assignment['model_type'],
                        $modelKey => $assignment['model_id'],
                    ]);
                }
            }
        }

        if ($legacyPermissionIds !== []) {
            DB::table($tableNames['permissions'])->whereIn('id', $legacyPermissionIds)->delete();
        }

        DB::table($tableNames['model_has_roles'])
            ->whereIn($rolePivot, DB::table($tableNames['roles'])->where('guard_name', $guardName)->select('id'))
            ->delete();

        DB::table($tableNames['role_has_permissions'])
            ->whereIn($rolePivot, DB::table($tableNames['roles'])->where('guard_name', $guardName)->select('id'))
            ->delete();

        DB::table($tableNames['roles'])
            ->where('guard_name', $guardName)
            ->whereNotIn('name', self::ROLE_NAMES)
            ->delete();

        $assignedUserIds = [];

        foreach ($newAssignments as $assignment) {
            DB::table($tableNames['model_has_roles'])->insertOrIgnore($assignment);

            if ($assignment['model_type'] === 'App\\Models\\User') {
                $assignedUserIds[$assignment[$modelKey]] = true;
            }
        }

        foreach (DB::table('users')->select('id')->get() as $user) {
            if (isset($assignedUserIds[$user->id])) {
                continue;
            }

            DB::table($tableNames['model_has_roles'])->insertOrIgnore([
                $rolePivot => $roleIds['User'],
                'model_type' => 'App\\Models\\User',
                $modelKey => $user->id,
            ]);
        }

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        $tableNames = config('permission.table_names');
        $rolePivot = config('permission.column_names.role_pivot_key') ?? 'role_id';
        $permissionPivot = config('permission.column_names.permission_pivot_key') ?? 'permission_id';
        $modelKey = config('permission.column_names.model_morph_key');
        $guardName = 'web';

        foreach (self::LEGACY_USER_MANAGEMENT_PERMISSIONS as $legacyPermission) {
            $permission = DB::table($tableNames['permissions'])
                ->where('name', $legacyPermission)
                ->where('guard_name', $guardName)
                ->first();

            if ($permission === null) {
                $permissionId = DB::table($tableNames['permissions'])->insertGetId([
                    'name' => $legacyPermission,
                    'guard_name' => $guardName,
                    'created_at' => now(),
                    'updated_at' => now(),
                ]);
            } else {
                $permissionId = $permission->id;
            }

            $manageUsersPermission = DB::table($tableNames['permissions'])
                ->where('name', 'manage_users')
                ->where('guard_name', $guardName)
                ->first();

            if ($manageUsersPermission !== null) {
                foreach (DB::table($tableNames['model_has_permissions'])
                    ->where($permissionPivot, $manageUsersPermission->id)
                    ->get() as $assignment) {
                    DB::table($tableNames['model_has_permissions'])->insertOrIgnore([
                        $permissionPivot => $permissionId,
                        'model_type' => $assignment->model_type,
                        $modelKey => $assignment->{$modelKey},
                    ]);
                }
            }
        }

        DB::table($tableNames['roles'])
            ->where('guard_name', $guardName)
            ->where('name', 'Super Admin')
            ->update(['name' => 'super_admin']);
        DB::table($tableNames['roles'])
            ->where('guard_name', $guardName)
            ->where('name', 'User')
            ->update(['name' => 'Viewer']);

        app(PermissionRegistrar::class)->forgetCachedPermissions();
    }
};
