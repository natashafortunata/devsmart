<?php

namespace App\Http\Controllers\Master;

use App\Enums\AuditAction;
use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Support\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class AuditLogController extends Controller
{
    public function index(Request $request): Response
    {
        $filters = $this->filters($request);

        return Inertia::render('Master/Audit', [
            'logs' => $this->query($filters, $request)->with('user.roleDefinition')->paginate(50)->withQueryString()->through(fn (AuditLog $log) => [
                'id' => $log->id,
                'description' => $log->description ?? '-',
                'adminOnly' => (bool) $log->admin_only,
                'subject' => $log->subjectLabel(),
                'request' => $log->url ? $log->method.' '.$log->url : null,
                'username' => $log->username ?? 'Sistem',
                'user' => $log->user ? $log->user->name.' · '.$log->user->roleLabel() : null,
                'action' => ['label' => $log->action->label(), 'classes' => $log->action->badgeClass()],
                'oldValues' => AuditLog::valueLines($log->old_values),
                'newValues' => AuditLog::valueLines($log->new_values),
                'ip' => $log->ip_address ?? '-',
                'time' => tanggal($log->created_at),
            ]),
            'filters' => array_map(fn ($value) => (string) $value, $filters),
            'period' => $this->periodLabel($filters),
            'actions' => collect(AuditAction::cases())->map(fn (AuditAction $action) => ['value' => $action->value, 'label' => $action->label()])->all(),
            'today' => today()->toDateString(),
            'exportUrl' => route('master.audit.export', ['from' => $filters['from'] ?? '', 'to' => $filters['to'] ?? ''] + $request->except(['from', 'to', 'page'])),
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

        $suffix = match (true) {
            $filters['from'] !== null && $filters['to'] !== null && $filters['from'] !== $filters['to'] => str_replace('-', '', $filters['from']).'-'.str_replace('-', '', $filters['to']),
            $filters['from'] !== null => str_replace('-', '', $filters['from']).($filters['to'] === null ? '-dst' : ''),
            $filters['to'] !== null => 'sd-'.str_replace('-', '', $filters['to']),
            default => 'semua',
        };

        return response()->download($path, "log-audit-{$suffix}.xlsx", [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * Rentang tanggal kejadian (format Tanggal : ... s/d ...): bawaan hari ini. Hanya "mulai dari" berarti sejak tanggal itu, hanya "sampai dengan"
     * berarti hingga tanggal itu, dan keduanya dikosongkan berarti semua tanggal.
     *
     * @return array{from: ?string, to: ?string, username: ?string, description: ?string, action: ?string}
     */
    private function filters(Request $request): array
    {
        $data = $request->validate([
            'from' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'to' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'username' => ['nullable', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:255'],
            'action' => ['nullable', 'in:'.implode(',', array_column(AuditAction::cases(), 'value'))],
        ], [
            'from.date_format' => 'Tanggal mulai tidak valid.',
            'to.date_format' => 'Tanggal sampai dengan tidak valid.',
            'from.before_or_equal' => 'Tanggal mulai tidak boleh melewati hari ini.',
            'to.before_or_equal' => 'Tanggal sampai dengan tidak boleh melewati hari ini.',
        ]);

        // Tanggal "s/d" yang lebih awal dari tanggal mulai ditukar otomatis.
        if (isset($data['from'], $data['to']) && $data['to'] < $data['from']) {
            [$data['from'], $data['to']] = [$data['to'], $data['from']];
        }

        $dateChosen = $request->has('from') || $request->has('to');

        return [
            'from' => $dateChosen ? ($data['from'] ?? null) : today()->toDateString(),
            'to' => $dateChosen ? ($data['to'] ?? null) : null,
            'username' => $data['username'] ?? null,
            'description' => $data['description'] ?? null,
            'action' => $data['action'] ?? null,
        ];
    }

    /**
     * Keterangan periode untuk ringkasan daftar, mis. "10-12-2026 s/d 12-12-2026" atau "semua tanggal".
     *
     * @param  array{from: ?string, to: ?string}  $filters
     */
    private function periodLabel(array $filters): string
    {
        $from = $filters['from'] ? tanggal($filters['from'], false) : null;
        $to = $filters['to'] ? tanggal($filters['to'], false) : null;

        return match (true) {
            $from !== null && $to !== null => $from === $to ? $from : $from.' s/d '.$to,
            $from !== null => 'mulai '.$from,
            $to !== null => 'sampai '.$to,
            default => 'semua tanggal',
        };
    }

    /**
     * @param  array{from: ?string, to: ?string, username: ?string, description: ?string, action: ?string}  $filters
     * @return Builder<AuditLog>
     */
    private function query(array $filters, Request $request): Builder
    {
        return AuditLog::query()
            // Log perubahan kata sandi hanya untuk Administrator.
            ->when(! $request->user()->isAdmin(), fn (Builder $query) => $query->where('admin_only', false))
            ->when($filters['from'], fn (Builder $query, string $from) => $query->where('created_at', '>=', $from.' 00:00:00'))
            ->when($filters['to'], fn (Builder $query, string $to) => $query->where('created_at', '<=', $to.' 23:59:59'))
            ->when($filters['username'], fn (Builder $query, string $username) => $query->whereRaw('lower(username) like ?', ['%'.mb_strtolower($username).'%']))
            ->when($filters['description'], fn (Builder $query, string $description) => $query->whereRaw('lower(description) like ?', ['%'.mb_strtolower($description).'%']))
            ->when($filters['action'], fn (Builder $query, string $action) => $query->where('action', $action))
            ->orderByDesc('created_at')
            ->orderByDesc('id');
    }
}
