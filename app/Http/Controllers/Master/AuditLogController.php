<?php

namespace App\Http\Controllers\Master;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): View
    {
        $filters = $this->filters($request);

        return view('master.audit', [
            'logs' => $this->query($filters, $request)->with('user.roleDefinition')->paginate(50)->withQueryString(),
            'filters' => $filters,
            'actions' => AuditAction::cases(),
        ]);
    }

    public function export(Request $request): BinaryFileResponse
    {
        $filters = $this->filters($request);
        $path = tempnam(sys_get_temp_dir(), 'audit').'.xlsx';
        $number = 0;

        $rows = (function () use ($filters, $request, &$number) {
            foreach ($this->query($filters, $request)->with('user.roleDefinition')->lazy(1000) as $log) {
                yield [
                    ++$number,
                    $log->created_at->format('d-m-Y H:i:s'),
                    $log->username ?? '',
                    $log->user?->name ?? ($log->username ? '' : 'Sistem'),
                    $log->user?->roleLabel() ?? '',
                    $log->description ?? '',
                    $log->action->label(),
                    $log->subjectLabel() ?? '',
                    implode("\n", AuditLog::valueLines($log->old_values)),
                    implode("\n", AuditLog::valueLines($log->new_values)),
                    $log->ip_address ?? '',
                    trim(($log->method ?? '').' '.($log->url ?? '')),
                ];
            }
        })();

        XlsxWriter::write(
            $path,
            'Log Audit',
            ['No', 'Tanggal dan Waktu', 'Username', 'Nama User', 'Peran', 'Deskripsi Aktivitas', 'Aksi', 'Data', 'Data Lama', 'Data Baru', 'Alamat IP', 'URL'],
            $rows,
            [6, 20, 22, 26, 24, 50, 10, 24, 45, 45, 16, 40],
        );

        $suffix = $filters['date'] ? str_replace('-', '', $filters['date']) : 'semua';

        return response()->download($path, "log-audit-{$suffix}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Tanggal kejadian bawaan hari ini; dikosongkan berarti semua tanggal.
     *
     * @return array{date: ?string, username: ?string, description: ?string, action: ?string}
     */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'date' => ['nullable', 'date_format:Y-m-d'],
            'username' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'action' => ['nullable', 'in:'.implode(',', array_column(AuditAction::cases(), 'value'))],
        ]);

        return [
            'date' => $request->has('date') ? ($data['date'] ?? null) : today()->toDateString(),
            'username' => $data['username'] ?? null,
            'description' => $data['description'] ?? null,
            'action' => $data['action'] ?? null,
        ];
    }

    /**
     * @param  array{date: ?string, username: ?string, description: ?string, action: ?string}  $filters
     * @return Builder<AuditLog>
     */
    private function query(array $filters, Request $request): Builder
    {
        return AuditLog::query()
            // Log perubahan kata sandi hanya untuk Administrator.
            ->when(! $request->user()->isAdmin(), fn (Builder $query) => $query->where('admin_only', false))
            ->when($filters['date'], fn (Builder $query, string $date) => $query->whereBetween('created_at', [$date.' 00:00:00', $date.' 23:59:59']))
            ->when($filters['username'], fn (Builder $query, string $username) => $query->whereRaw('lower(username) like ?', ['%'.mb_strtolower($username).'%']))
            ->when($filters['description'], fn (Builder $query, string $description) => $query->whereRaw('lower(description) like ?', ['%'.mb_strtolower($description).'%']))
            ->when($filters['action'], fn (Builder $query, string $action) => $query->where('action', $action))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
