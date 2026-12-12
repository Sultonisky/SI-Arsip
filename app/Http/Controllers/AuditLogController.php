<?php

namespace App\Http\Controllers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;
use Symfony\Component\HttpFoundation\StreamedResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->validatedFilters($request);
        $search = trim($filters['search'] ?? '');

        $logs = $this->filteredLogs($filters)
            ->paginate(10)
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
            'actionOptions' => AuditLog::query()
                ->distinct()
                ->orderBy('action')
                ->pluck('action'),
            'filters' => [
                'search' => $search,
                'action' => $filters['action'] ?? '',
                'status' => $filters['status'] ?? '',
                'source' => $filters['source'] ?? '',
            ],
        ]);
    }

    public function export(Request $request): StreamedResponse
    {
        $filters = $this->validatedFilters($request);
        $logs = $this->filteredLogs($filters);
        $requestId = $request->attributes->get('audit_request_id');

        if (is_string($requestId)) {
            $logs->where(function (Builder $query) use ($requestId): void {
                $query->whereNull('request_id')
                    ->orWhere('request_id', '!=', $requestId);
            });
        }

        $total = (clone $logs)->count();
        $filename = 'audit-logs-'.now()->format('Ymd-His').'.xlsx';

        return response()->streamDownload(function () use ($logs, $total): void {
            $spreadsheet = new Spreadsheet;
            $worksheet = $spreadsheet->getActiveSheet();
            $worksheet->setTitle('Audit Logs');
            $worksheet->fromArray([
                'No.',
                'ID Log',
                'Waktu',
                'Pengguna',
                'ID Pengguna',
                'Aktivitas',
                'Metode',
                'Sumber',
                'Status HTTP',
                'Data Terkait',
                'Kolom Berubah',
                'Alamat IP',
                'Browser',
                'Versi Browser',
                'Platform',
                'Versi Platform',
                'Jenis Perangkat',
                'Host Perujuk',
                'ID Request',
                'User Agent',
            ], null, 'A1');

            $worksheet->getStyle('A1:T1')->applyFromArray([
                'font' => [
                    'bold' => true,
                    'color' => ['rgb' => 'FFFFFF'],
                ],
                'fill' => [
                    'fillType' => 'solid',
                    'startColor' => ['rgb' => '5C0200'],
                ],
                'alignment' => [
                    'vertical' => 'center',
                ],
            ]);
            $worksheet->getRowDimension(1)->setRowHeight(26);

            $row = 2;
            $index = 0;

            foreach ($logs->cursor() as $log) {
                $worksheet->setCellValue("A{$row}", $total - $index);
                $worksheet->setCellValue("B{$row}", $log->id);
                $worksheet->setCellValue("E{$row}", $log->user_id);
                $worksheet->setCellValue("I{$row}", $log->status_code);

                $textValues = [
                    'C' => $log->created_at?->format('Y-m-d H:i:s') ?? '',
                    'D' => $log->actor_name ?? 'Tamu',
                    'F' => $log->action,
                    'G' => $log->method,
                    'H' => $log->method === 'MODEL' ? 'Perubahan data' : 'Request web',
                    'J' => $log->subject_type
                        ? "{$log->subject_type} #{$log->subject_id}"
                        : '',
                    'K' => implode(', ', $log->changed_fields ?? []),
                    'L' => $log->ip_address ?? '',
                    'M' => $log->browser ?? '',
                    'N' => $log->browser_version ?? '',
                    'O' => $log->platform ?? '',
                    'P' => $log->platform_version ?? '',
                    'Q' => $log->device_type ?? '',
                    'R' => $log->referrer_host ?? '',
                    'S' => $log->request_id ?? '',
                    'T' => $log->user_agent ?? '',
                ];

                foreach ($textValues as $column => $value) {
                    $worksheet->setCellValueExplicit(
                        "{$column}{$row}",
                        $value,
                        DataType::TYPE_STRING
                    );
                }

                $row++;
                $index++;
            }

            $lastRow = max($row - 1, 1);
            $worksheet->freezePane('A2');
            $worksheet->setAutoFilter("A1:T{$lastRow}");

            foreach ([
                'A' => 8,
                'B' => 12,
                'C' => 21,
                'D' => 24,
                'E' => 13,
                'F' => 30,
                'G' => 14,
                'H' => 18,
                'I' => 13,
                'J' => 28,
                'K' => 26,
                'L' => 18,
                'M' => 20,
                'N' => 16,
                'O' => 18,
                'P' => 16,
                'Q' => 18,
                'R' => 24,
                'S' => 38,
                'T' => 60,
            ] as $column => $width) {
                $worksheet->getColumnDimension($column)->setWidth($width);
            }

            (new Xlsx($spreadsheet))->save('php://output');
            $spreadsheet->disconnectWorksheets();
        }, $filename, [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'Cache-Control' => 'private, no-store',
        ]);
    }

    /**
     * @return array{search?: string|null, action?: string|null, status?: string|null, source?: string|null}
     */
    private function validatedFilters(Request $request): array
    {
        return $request->validate([
            'search' => ['nullable', 'string', 'max:100'],
            'action' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', 'in:success,failed'],
            'source' => ['nullable', 'in:request,model'],
        ]);
    }

    /**
     * @param  array{search?: string|null, action?: string|null, status?: string|null, source?: string|null}  $filters
     */
    private function filteredLogs(array $filters): Builder
    {
        $search = trim($filters['search'] ?? '');

        return AuditLog::query()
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
            ->when(
                ($filters['action'] ?? '') !== '',
                fn (Builder $query) => $query->where('action', $filters['action'])
            )
            ->when(
                ($filters['status'] ?? '') === 'success',
                fn (Builder $query) => $query->where('status_code', '<', 400)
            )
            ->when(
                ($filters['status'] ?? '') === 'failed',
                fn (Builder $query) => $query->where('status_code', '>=', 400)
            )
            ->when(
                ($filters['source'] ?? '') === 'model',
                fn (Builder $query) => $query->where('method', 'MODEL')
            )
            ->when(
                ($filters['source'] ?? '') === 'request',
                fn (Builder $query) => $query->where('method', '!=', 'MODEL')
            )
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
