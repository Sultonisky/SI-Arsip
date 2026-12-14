<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditRequestMetadata;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Inertia\Inertia;
use Inertia\Response;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    private const ROLE_NAMES = ['Super Admin', 'Admin', 'User'];

    public function __construct(private AuditRequestMetadata $requestMetadata) {}

    public function index(Request $request): Response
    {
        $actor = $request->user();
        $actorCanManageUsers = $actor->can('manage_users');
        $actorCanManageUserStatus = $actor->can('manage_user_status');
        abort_unless($actorCanManageUsers || $actorCanManageUserStatus, 403);

        $actorIsSuperAdmin = $actor->hasRole('Super Admin');
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'role' => ['nullable', 'string', Rule::exists('roles', 'name')->where('guard_name', 'web')],
            'page' => ['sometimes', 'integer', 'min:1', 'max:1000000'],
        ]);
        $search = trim($filters['search'] ?? '');
        $role = $filters['role'] ?? '';

        $users = User::query()
            ->with(['roles:id,name', 'permissions:id,name'])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereLike('name', "%{$search}%")
                        ->orWhereLike('email', "%{$search}%");
                });
            })
            ->when($role !== '', function (Builder $query) use ($role): void {
                $query->whereHas('roles', fn (Builder $roleQuery) => $roleQuery->where('name', $role));
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(10)
            ->withQueryString()
            ->through(function (User $user) use (
                $actor,
                $actorCanManageUserStatus,
                $actorCanManageUsers,
                $actorIsSuperAdmin
            ): array {
                $roles = $user->roles->pluck('name');
                $permissions = $user->permissions->pluck('name');
                $isPrivilegedUser = $roles->contains('Super Admin')
                    || $permissions->contains('manage_users')
                    || $permissions->contains('manage_user_status');

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'nrp_nip' => $user->nrp_nip,
                    'rank_grade' => $user->rank_grade,
                    'position_title' => $user->position_title,
                    'subbagian' => $user->subbagian,
                    'is_active' => $user->is_active,
                    'roles' => $roles,
                    'permission_count' => $permissions->count(),
                    'permissions' => $actorCanManageUsers ? $permissions : [],
                    'can_edit' => $actorCanManageUsers && ($actorIsSuperAdmin || ! $isPrivilegedUser),
                    'can_manage_status' => $actorCanManageUserStatus
                        && ! $actor->is($user)
                        && ($actorIsSuperAdmin || ! $isPrivilegedUser),
                    'created_at' => $user->created_at->format('d M Y'),
                ];
            });
        $totalCount = User::query()->count();

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->when(
                ! $actorIsSuperAdmin,
                fn (Builder $query) => $query->whereNotIn('name', ['manage_users', 'manage_user_status'])
            )
            ->orderBy('name')
            ->pluck('name');

        return Inertia::render('Dashboard/Users/Index', [
            'users' => $users,
            'totalCount' => $totalCount,
            'roles' => Role::query()
                ->where('guard_name', 'web')
                ->whereIn('name', self::ROLE_NAMES)
                ->orderBy('name')
                ->pluck('name'),
            'permissions' => $permissions,
            'filters' => [
                'search' => $search,
                'role' => $role,
            ],
        ]);
    }

    public function permissions(Request $request): Response
    {
        $actor = $request->user();
        abort_unless($actor->can('manage_users'), 403);

        $filters = $request->validate([
            'user_id' => ['nullable', 'integer', Rule::exists('users', 'id')],
        ]);
        $actorIsSuperAdmin = $actor->hasRole('Super Admin');
        $usersQuery = User::query()
            ->select(['id', 'name', 'email'])
            ->orderBy('name')
            ->orderBy('id');

        if (! $actorIsSuperAdmin) {
            $usersQuery
                ->where('id', '!=', $actor->id)
                ->whereDoesntHave('roles', fn (Builder $query) => $query->where('name', 'Super Admin'))
                ->whereDoesntHave(
                    'permissions',
                    fn (Builder $query) => $query->whereIn('name', ['manage_users', 'manage_user_status'])
                );
        }

        $users = $usersQuery->get();
        $selectedUser = null;

        if (isset($filters['user_id'])) {
            abort_unless($users->contains('id', (int) $filters['user_id']), 403);

            $user = User::query()
                ->with(['roles:id,name', 'permissions:id,name'])
                ->findOrFail($filters['user_id']);

            $selectedUser = [
                'id' => $user->id,
                'name' => $user->name,
                'email' => $user->email,
                'isSuperAdmin' => $user->roles->contains('name', 'Super Admin'),
                'permissions' => $user->permissions->pluck('name')->values(),
            ];
        }

        return Inertia::render('Dashboard/Permissions/Index', [
            'users' => $users,
            'permissions' => Permission::query()
                ->where('guard_name', 'web')
                ->orderBy('name')
                ->pluck('name'),
            'selectedUser' => $selectedUser,
            'canAssignManageUsers' => $actorIsSuperAdmin,
            'canAssignManageUserStatus' => $actorIsSuperAdmin,
        ]);
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manage_users'), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => [
                'required',
                'string',
                'lowercase',
                'email',
                'max:255',
                Rule::unique(User::class)->ignore($user->id),
            ],
            'nrp_nip' => [
                'present',
                'nullable',
                'string',
                'max:255',
                Rule::unique(User::class, 'nrp_nip')->ignore($user->id),
            ],
            'rank_grade' => ['present', 'nullable', 'string', 'max:255'],
            'position_title' => ['present', 'nullable', 'string', 'max:255'],
            'subbagian' => ['present', 'nullable', 'string', 'max:255'],
            'password' => ['nullable', 'string', 'max:255', Password::defaults(), 'confirmed'],
            'role' => ['required', 'string', Rule::in(self::ROLE_NAMES)],
            'permissions' => ['present', 'array'],
            'permissions.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ]);

        $this->authorizeAccessUpdate($actor, $user, $validated['role'], $validated['permissions']);

        $user->update([
            'name' => $validated['name'],
            'email' => $validated['email'],
            'nrp_nip' => $validated['nrp_nip'],
            'rank_grade' => $validated['rank_grade'],
            'position_title' => $validated['position_title'],
            'subbagian' => $validated['subbagian'],
        ]);
        if (filled($validated['password'] ?? null)) {
            $user->update([
                'password' => Hash::make($validated['password']),
            ]);
        }
        $user->syncRoles([$validated['role']]);
        $user->syncPermissions($validated['permissions']);
        $this->recordAccessChange($request, $actor, $user, 'user.access_updated', ['role', 'permissions']);

        return Inertia::flash('toast', [
            'message' => 'Informasi dan akses pengguna berhasil diperbarui.',
            'severity' => 'success',
        ])->back();
    }

    public function updateStatus(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manage_user_status'), 403);

        $validated = $request->validate([
            'is_active' => ['required', 'boolean'],
        ]);

        abort_if($actor->is($user), 403);

        if (! $actor->hasRole('Super Admin')) {
            abort_if(
                $user->hasRole('Super Admin')
                    || $user->hasDirectPermission('manage_users')
                    || $user->hasDirectPermission('manage_user_status'),
                403
            );
        }

        $user->update(['is_active' => $validated['is_active']]);

        return Inertia::flash('toast', [
            'message' => $validated['is_active']
                ? 'Akun pengguna berhasil diaktifkan.'
                : 'Akun pengguna berhasil dinonaktifkan.',
            'severity' => 'success',
        ])->back();
    }

    public function updateAccess(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manage_users'), 403);

        $validated = $request->validate([
            'role' => ['required', 'string', Rule::in(self::ROLE_NAMES)],
            'permissions' => ['present', 'array'],
            'permissions.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ]);

        $this->authorizeAccessUpdate($actor, $user, $validated['role'], $validated['permissions']);

        $user->syncRoles([$validated['role']]);
        $user->syncPermissions($validated['permissions']);
        $this->recordAccessChange($request, $actor, $user, 'user.access_updated', ['role', 'permissions']);

        return Inertia::flash('toast', [
            'message' => 'Akses pengguna berhasil diperbarui.',
            'severity' => 'success',
        ])->back();
    }

    public function updatePermissions(Request $request, User $user): RedirectResponse
    {
        $actor = $request->user();
        abort_unless($actor->can('manage_users'), 403);

        $validated = $request->validate([
            'permissions' => ['present', 'array'],
            'permissions.*' => [
                'required',
                'string',
                'distinct',
                Rule::exists('permissions', 'name')->where('guard_name', 'web'),
            ],
        ]);

        abort_if($user->hasRole('Super Admin'), 403);

        if (! $actor->hasRole('Super Admin')) {
            abort_if(
                $actor->is($user)
                    || $user->hasRole('Super Admin')
                    || $user->hasDirectPermission('manage_users')
                    || $user->hasDirectPermission('manage_user_status')
                    || in_array('manage_users', $validated['permissions'], true)
                    || in_array('manage_user_status', $validated['permissions'], true),
                403
            );
        }

        $user->syncPermissions($validated['permissions']);
        $this->recordAccessChange($request, $actor, $user, 'user.permissions_updated', ['permissions']);

        Inertia::flash('toast', [
            'message' => 'Permission pengguna berhasil diperbarui.',
            'severity' => 'success',
        ]);

        return redirect()->route('permissions.index', ['user_id' => $user->id]);
    }

    /**
     * @param  array<int, string>  $changedFields
     */
    private function recordAccessChange(
        Request $request,
        User $actor,
        User $target,
        string $action,
        array $changedFields
    ): void {
        AuditLog::query()->create([
            'user_id' => $actor->getKey(),
            'actor_name' => $actor->name,
            'action' => $action,
            'method' => 'MODEL',
            'status_code' => 200,
            'subject_type' => 'user',
            'subject_id' => (string) $target->getKey(),
            'changed_fields' => $changedFields,
            'created_at' => now(),
            ...$this->requestMetadata->fromRequest($request),
        ]);
    }

    /**
     * @param  array<int, string>  $permissions
     */
    private function authorizeAccessUpdate(User $actor, User $target, string $role, array $permissions): void
    {
        if ($actor->hasRole('Super Admin')) {
            return;
        }

        abort_if(
            $actor->is($target)
                || $target->hasRole('Super Admin')
                || $target->hasDirectPermission('manage_users')
                || $target->hasDirectPermission('manage_user_status')
                || $role === 'Super Admin'
                || in_array('manage_users', $permissions, true)
                || in_array('manage_user_status', $permissions, true),
            403
        );
    }
}
