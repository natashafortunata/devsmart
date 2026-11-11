<x-layouts.app title="Log audit" subtitle="Riwayat perubahan master deviasi: siapa, kapan, nilai lama dan baru">
    <div class="card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Waktu</th><th>User</th><th>Data</th><th>Aksi</th><th>Nilai lama</th><th>Nilai baru</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($logs as $log)
                    <tr>
                        <td class="text-xs whitespace-nowrap">{{ tanggal($log->created_at) }}</td>
                        <td>{{ $log->user?->name ?? 'Sistem' }}</td>
                        <td class="whitespace-nowrap">{{ $log->subject_type }} #{{ $log->subject_id }}</td>
                        <td>{{ ucfirst($log->action) }}</td>
                        <td class="max-w-xs font-mono text-[11px] break-all text-slate-500">{{ $log->old_values ? json_encode(collect($log->old_values)->except(['created_at', 'updated_at']), JSON_UNESCAPED_UNICODE) : '-' }}</td>
                        <td class="max-w-xs font-mono text-[11px] break-all text-slate-700">{{ $log->new_values ? json_encode(collect($log->new_values)->except(['created_at', 'updated_at']), JSON_UNESCAPED_UNICODE) : '-' }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500">Belum ada perubahan master.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $logs->links() }}</div>
</x-layouts.app>
