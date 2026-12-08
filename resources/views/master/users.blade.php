<x-layouts.app title="Pengguna" subtitle="Akun, peran, dan cakupan data. Pejabat alternatif hanya menerima pengajuan lewat delegasi.">
    <x-read-only-notice menu="pengguna" />
    <div x-data="lazyModal">
        <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
            <form method="GET" class="flex flex-1 gap-2">
                <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau username" class="form-input max-w-xs">
                <select name="role" class="form-input max-w-xs" onchange="this.form.submit()">
                    <option value="">Semua peran</option>
                    @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>@endforeach
                </select>
            </form>
            @can('menu', ['pengguna', 'edit'])
                <button class="btn btn-primary" @click="show(@js(route('master.users.create')), 'Tambah pengguna')">+ Tambah pengguna</button>
            @endcan
        </div>

        <div class="card mt-4 overflow-hidden">
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th>Nama</th><th>Peran / jabatan</th><th>Cakupan</th><th>Status</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @foreach ($users as $user)
                        <tr>
                            <td><p class="font-semibold">{{ $user->name }}</p><p class="text-xs text-slate-500">{{ $user->username }}</p></td>
                            <td>
                                {{ $user->role->label() }}<p class="text-xs text-slate-500">{{ $user->position }}{{ $user->is_alternate ? ' · pejabat alternatif' : '' }}</p>
                                @if ($user->secondary_role)
                                    <p class="mt-1 text-xs"><span class="badge bg-brand-50 text-brand-700 ring-brand-200">+ {{ $user->secondaryPositionLabel() }}</span> <span class="text-slate-500">alternatif {{ $user->secondary_role->label() }}</span></p>
                                @endif
                            </td>
                            <td class="text-xs">{{ $user->company?->code ?? 'Holding' }}{{ $user->area ? ' · '.$user->area->name : '' }}{{ $user->branch ? ' · '.$user->branch->name : '' }}</td>
                            <td>
                                @if ($user->isLocked())
                                    <span class="badge bg-rose-50 text-rose-700 ring-rose-300">Terkunci</span>
                                @elseif (! $user->is_active)
                                    <span class="badge bg-slate-100 text-slate-500 ring-slate-300">Nonaktif</span>
                                @else
                                    <span class="badge bg-emerald-50 text-emerald-700 ring-emerald-300">Aktif</span>
                                @endif
                                <p class="mt-1 text-xs {{ $user->hasStoredSignature() ? 'text-slate-500' : 'text-amber-700' }}">{{ $user->hasStoredSignature() ? 'TTD tersimpan' : 'Belum ada TTD' }}</p>
                            </td>
                            <td class="text-right whitespace-nowrap">
                                @can('menu', ['pengguna', 'edit'])
                                    @if ($user->isLocked())
                                        <form method="POST" action="{{ route('master.users.unlock', $user) }}" class="inline">@csrf<button class="btn btn-warning btn-sm">Buka kunci</button></form>
                                    @endif
                                    <button class="btn btn-secondary btn-sm" @click="show(@js(route('master.users.edit', $user)), @js('Ubah '.$user->name))">Ubah</button>
                                @endcan
                            </td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
        </div>
        <div class="mt-4">{{ $users->links() }}</div>

        <x-lazy-modal />
    </div>
</x-layouts.app>
