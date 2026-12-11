<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
        ]);
        $search = trim($filters['search'] ?? '');

        $logs = AuditLog::query()
            ->select([
                'id',
                'user_id',
                'actor_name',
                'action',
                'method',
                'status_code',
                'subject_type',
                'subject_id',
                'changed_fields',
                'request_id',
                'ip_address',
                'user_agent',
                'browser',
                'browser_version',
                'platform',
                'platform_version',
                'device_type',
                'referrer_host',
                'created_at',
            ])
            ->when($search !== '', function (Builder $query) use ($search): void {
                $query->where(function (Builder $query) use ($search): void {
                    $query->whereLike('actor_name', "%{$search}%")
                        ->orWhereLike('action', "%{$search}%")
                        ->orWhereLike('subject_type', "%{$search}%")
                        ->orWhereLike('subject_id', "%{$search}%");
                });
            })
            ->orderByDesc('created_at')
            ->orderByDesc('id')
            ->paginate(20)
            ->withQueryString();

        $logs->through(function (AuditLog $log, int $index) use ($logs): array {
            return [
                'number' => $logs->total() - ($logs->firstItem() ?? 1) - $index + 1,
                'id' => $log->id,
                'user_id' => $log->user_id,
                'actor_name' => $log->actor_name,
                'action' => $log->action,
                'method' => $log->method,
                'status_code' => $log->status_code,
                'subject_type' => $log->subject_type,
                'subject_id' => $log->subject_id,
                'changed_fields' => $log->changed_fields,
                'request_id' => $log->request_id,
                'ip_address' => $log->ip_address,
                'user_agent' => $log->user_agent,
                'browser' => $log->browser,
                'browser_version' => $log->browser_version,
                'platform' => $log->platform,
                'platform_version' => $log->platform_version,
                'device_type' => $log->device_type,
                'referrer_host' => $log->referrer_host,
                'created_at' => $log->created_at->format('d M Y H:i:s'),
            ];
        });

        return Inertia::render('Dashboard/AuditLogs/Index', [
            'logs' => $logs,
            'totalCount' => AuditLog::query()->count(),
            'filters' => [
                'search' => $search,
            ],
        ]);
    }
}
