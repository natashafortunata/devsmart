<x-layouts.app title="Log audit" subtitle="Seluruh aktivitas user: membuka menu (READ), menambah (CREATE), mengubah (UPDATE), menghapus (DELETE), serta masuk dan keluar aplikasi">
    <form method="GET" action="{{ route('master.audit.index') }}" class="card p-5">
        <h2 class="text-sm font-semibold text-slate-800">Filter</h2>
        <div class="mt-4 grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
            <label class="block">
                <span class="form-label">Tanggal kejadian</span>
                <input type="date" name="date" value="{{ $filters['date'] ?? '' }}" class="form-input mt-1">
            </label>
            <label class="block">
                <span class="form-label">Username</span>
                <input name="username" value="{{ $filters['username'] ?? '' }}" placeholder="Cari username" class="form-input mt-1">
            </label>
            <label class="block">
                <span class="form-label">Deskripsi aktivitas</span>
                <input name="description" value="{{ $filters['description'] ?? '' }}" placeholder="Mis. Pengajuan, Master Cabang" class="form-input mt-1">
            </label>
            <label class="block">
                <span class="form-label">Aksi</span>
                <select name="action" class="form-input mt-1">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action->value }}" @selected(($filters['action'] ?? '') === $action->value)>{{ $action->label() }}</option>
                    @endforeach
                </select>
            </label>
        </div>
        <div class="mt-4 flex flex-wrap items-center gap-2">
            <button class="btn btn-primary">Cari</button>
            <a href="{{ route('master.audit.index') }}" class="btn btn-secondary">Hari ini</a>
            <a href="{{ route('master.audit.index', ['date' => '']) }}" class="btn btn-secondary">Semua tanggal</a>
            <p class="text-xs text-slate-500 sm:ml-2">Kosongkan tanggal kejadian untuk melihat semua tanggal.</p>
        </div>
    </form>

    <div class="card mt-4 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Daftar log aktivitas user</h2>
                <p class="text-xs text-slate-500">
                    {{ number_format($logs->total(), 0, ',', '.') }} aktivitas
                    · {{ $filters['date'] ? tanggal($filters['date'], false) : 'semua tanggal' }}
                    @if ($filters['username']) · username "{{ $filters['username'] }}" @endif
                </p>
            </div>
            <a href="{{ route('master.audit.export', request()->query() + ['date' => $filters['date'] ?? '']) }}" class="btn btn-secondary btn-sm">Unduh Excel</a>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Deskripsi aktivitas</th><th>User</th><th>Aksi</th><th>Data lama</th><th>Data baru</th><th>Alamat IP</th><th>Tanggal dan waktu</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr class="align-top">
                        <td class="min-w-56">
                            {{ $log->description ?? '-' }}
                            @if ($log->admin_only)<span class="badge ml-1 bg-rose-50 text-rose-700 ring-rose-200">Khusus Administrator</span>@endif
                            @if ($log->subjectLabel())<p class="text-xs text-slate-500">Data: {{ $log->subjectLabel() }}</p>@endif
                            @if ($log->url)<p class="font-mono text-[11px] text-slate-400">{{ $log->method }} {{ $log->url }}</p>@endif
                        </td>
                        <td class="whitespace-nowrap">
                            <span class="font-medium">{{ $log->username ?? 'Sistem' }}</span>
                            @if ($log->user)<p class="text-xs text-slate-500">{{ $log->user->name }} · {{ $log->user->role->label() }}</p>@endif
                        </td>
                        <td><span class="badge {{ $log->action->badgeClass() }}">{{ $log->action->label() }}</span></td>
                        @foreach ([$log->old_values, $log->new_values] as $values)
                            <td class="max-w-xs min-w-52 font-mono text-[11px] break-words text-slate-600">
                                @forelse (\App\Models\AuditLog::valueLines($values) as $line)
                                    <div>{{ $line }}</div>
                                @empty
                                    <span class="text-slate-400">-</span>
                                @endforelse
                            </td>
                        @endforeach
                        <td class="font-mono text-xs whitespace-nowrap">{{ $log->ip_address ?? '-' }}</td>
                        <td class="text-xs whitespace-nowrap">{{ tanggal($log->created_at) }}</td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-sm text-slate-500">Tidak ada aktivitas yang cocok dengan filter.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.app>
