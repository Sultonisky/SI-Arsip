<?php

namespace App\Http\Middleware;

use App\Models\PendingUpload;
use Illuminate\Http\Request;
use Inertia\Middleware;

class HandleInertiaRequests extends Middleware
{
    /**
     * The root template that is loaded on the first page visit.
     *
     * @var string
     */
    protected $rootView = 'app';

    /**
     * Determine the current asset version.
     */
    public function version(Request $request): ?string
    {
        return parent::version($request);
    }

    /**
     * Define the props that are shared by default.
     *
     * @return array<string, mixed>
     */
    public function share(Request $request): array
    {
        $user = $request->user();
        $canUpload = $user ? (
            $user->can('create_archive')
            || $user->can('upload-dokumen')
        ) : false;
        $canManageUsers = $user?->can('manage_users') ?? false;
        $canManageUserStatus = $user?->can('manage_user_status') ?? false;
        $canViewAuditLogs = $user?->can('view_audit_logs') ?? false;
        $canViewUploadPending = $user?->can('view_upload_pending') ?? false;
        $canViewUploadStatuses = $canViewUploadPending
            || ($user?->can('view_upload_approved') ?? false)
            || ($user?->can('view_upload_rejected') ?? false);

        return [
            ...parent::share($request),
            'auth' => [
                'user' => $user ? array_merge($user->toArray(), [
                    'roles' => $user->getRoleNames(),
                    'permissions' => $user->getDirectPermissions()->pluck('name'),
                    'subbagian' => $user->subbagian,
                    'rank_grade' => $user->rank_grade,
                    'position_title' => $user->position_title,
                    'nrp_nip' => $user->nrp_nip,
                    'is_active' => (bool) $user->is_active,
                    'canUpload' => $canUpload,
                    'canManageUsers' => $canManageUsers,
                    'canManageUserStatus' => $canManageUserStatus,
                    'canViewAuditLogs' => $canViewAuditLogs,
                    'canViewUploadPending' => $canViewUploadPending,
                    'canViewUploadStatuses' => $canViewUploadStatuses,
                ]) : null,
            ],
            'pendingUploadsCount' => $canViewUploadPending ? PendingUpload::pending()->count() : 0,
        ];
    }
}
