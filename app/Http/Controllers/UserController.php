<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use App\Models\User;
use App\Services\AuditRequestMetadata;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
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
        abort_unless($request->user()->can('manage_users'), 403);

        $actorIsSuperAdmin = $request->user()->hasRole('Super Admin');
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
            ->through(function (User $user) use ($actorIsSuperAdmin): array {
                $roles = $user->roles->pluck('name');
                $permissions = $user->permissions->pluck('name');

                return [
                    'id' => $user->id,
                    'name' => $user->name,
                    'email' => $user->email,
                    'roles' => $roles,
                    'permissions' => $permissions,
                    'can_edit_access' => $actorIsSuperAdmin
                        || (! $roles->contains('Super Admin') && ! $permissions->contains('manage_users')),
                    'created_at' => $user->created_at->format('d M Y'),
                ];
            });

        $permissions = Permission::query()
            ->where('guard_name', 'web')
            ->when(
                ! $request->user()->hasRole('Super Admin'),
                fn (Builder $query) => $query->where('name', '!=', 'manage_users')
            )
            ->orderBy('name')
            ->pluck('name');

        return Inertia::render('Dashboard/Users/Index', [
            'users' => $users,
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
                ->whereDoesntHave('permissions', fn (Builder $query) => $query->where('name', 'manage_users'));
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
        ]);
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

        if (! $actor->hasRole('Super Admin')) {
            abort_if(
                $actor->is($user)
                    || $user->hasRole('Super Admin')
                    || $user->hasDirectPermission('manage_users')
                    || $validated['role'] === 'Super Admin'
                    || in_array('manage_users', $validated['permissions'], true),
                403
            );
        }

        $user->syncRoles([$validated['role']]);
        $user->syncPermissions($validated['permissions']);
        $this->recordAccessChange($request, $actor, $user, 'user.access_updated', ['role', 'permissions']);

        return back()->with('success', 'Akses pengguna berhasil diperbarui.');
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
                    || in_array('manage_users', $validated['permissions'], true),
                403
            );
        }

        $user->syncPermissions($validated['permissions']);
        $this->recordAccessChange($request, $actor, $user, 'user.permissions_updated', ['permissions']);

        return redirect()
            ->route('permissions.index', ['user_id' => $user->id])
            ->with('success', 'Permission pengguna berhasil diperbarui.');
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
}
