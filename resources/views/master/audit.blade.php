<x-layouts.app title="Log audit" subtitle="Seluruh aktivitas user: membuka menu (VIEW), menambah (CREATE), mengubah (UPDATE), menghapus (DELETE), serta masuk dan keluar aplikasi">
    {{-- Filter disusun menurun: label di kiri, isian di kanan (di ponsel label di atas isian). --}}
    <form method="GET" action="{{ route('master.audit.index') }}" class="card p-5">
        <h2 class="text-sm font-semibold text-slate-800">Filter</h2>
        <div class="mt-4 max-w-3xl space-y-4">
            <div class="grid grid-cols-1 gap-1 sm:grid-cols-[11rem_minmax(0,1fr)] sm:items-start sm:gap-4">
                <span class="form-label sm:mb-0 sm:pt-2.5">Tanggal</span>
                <div>
                    <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                        <input type="date" name="from" value="{{ $filters['from'] ?? '' }}" aria-label="Tanggal mulai" class="form-input sm:w-48">
                        <span class="text-sm text-slate-500">s/d</span>
                        <input type="date" name="to" value="{{ $filters['to'] ?? '' }}" aria-label="Tanggal sampai dengan" class="form-input sm:w-48">
                    </div>
                    @error('from')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    @error('to')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    <p class="mt-1 text-xs text-slate-500">Isi tanggal mulai saja untuk melihat sejak tanggal itu. Kosongkan keduanya untuk melihat semua tanggal.</p>
                </div>
            </div>
            <label class="grid grid-cols-1 gap-1 sm:grid-cols-[11rem_minmax(0,1fr)] sm:items-center sm:gap-4">
                <span class="form-label sm:mb-0">Username</span>
                <input name="username" value="{{ $filters['username'] ?? '' }}" placeholder="Cari username" class="form-input">
            </label>
            <label class="grid grid-cols-1 gap-1 sm:grid-cols-[11rem_minmax(0,1fr)] sm:items-center sm:gap-4">
                <span class="form-label sm:mb-0">Deskripsi aktivitas</span>
                <input name="description" value="{{ $filters['description'] ?? '' }}" placeholder="Mis. Pengajuan, Master Cabang" class="form-input">
            </label>
            <label class="grid grid-cols-1 gap-1 sm:grid-cols-[11rem_minmax(0,1fr)] sm:items-center sm:gap-4">
                <span class="form-label sm:mb-0">Aksi</span>
                <select name="action" class="form-input">
                    <option value="">Semua aksi</option>
                    @foreach ($actions as $action)
                        <option value="{{ $action->value }}" @selected(($filters['action'] ?? '') === $action->value)>{{ $action->label() }}</option>
                    @endforeach
                </select>
            </label>
            <div class="flex flex-wrap items-center gap-2 sm:pl-[calc(11rem+1rem)]">
                <button class="btn btn-primary">Cari</button>
                <a href="{{ route('master.audit.index') }}" class="btn btn-secondary">Hari ini</a>
                <a href="{{ route('master.audit.index', ['from' => '', 'to' => '']) }}" class="btn btn-secondary">Semua tanggal</a>
            </div>
        </div>
    </form>

    <div class="card mt-4 overflow-hidden">
        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 px-5 py-4">
            <div>
                <h2 class="text-sm font-semibold text-slate-800">Daftar log aktivitas user</h2>
                <p class="text-xs text-slate-500">
                    {{ number_format($logs->total(), 0, ',', '.') }} aktivitas
                    · {{ $period }}
                    @if ($filters['username']) · username "{{ $filters['username'] }}" @endif
                </p>
            </div>
            <a href="{{ route('master.audit.export', ['from' => $filters['from'] ?? '', 'to' => $filters['to'] ?? ''] + request()->except(['from', 'to', 'page'])) }}" class="btn btn-secondary btn-sm">Unduh Excel</a>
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
                            @if ($log->user)<p class="text-xs text-slate-500">{{ $log->user->name }} · {{ $log->user->roleLabel() }}</p>@endif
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
