@php
    $fields = function ($user = null) use ($roles, $companies, $areas, $branches) {
        return compact('user', 'roles', 'companies', 'areas', 'branches');
    };
@endphp
<x-layouts.app title="Pengguna" subtitle="Akun, peran, dan cakupan data. Pejabat alternatif hanya menerima pengajuan lewat delegasi.">
    <x-read-only-notice menu="pengguna" />
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" x-data="{ open: false }">
        <form method="GET" class="flex flex-1 gap-2">
            <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau username" class="form-input max-w-xs">
            <select name="role" class="form-input max-w-xs" onchange="this.form.submit()">
                <option value="">Semua peran</option>
                @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected(request('role') === $value)>{{ $label }}</option>@endforeach
            </select>
        </form>
        @can('menu', ['pengguna', 'edit'])
        <button class="btn btn-primary" @click="open = true">+ Tambah pengguna</button>
        @endcan
        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                <h3 class="text-lg font-semibold">Tambah pengguna</h3>
                @can('menu', ['pengguna', 'edit'])
                <form method="POST" action="{{ route('master.users.store') }}" class="mt-4">
                    @csrf
                    @include('master.partials.user-fields', $fields())
                    <div class="mt-5 flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
                </form>
                @endcan
            </div>
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Nama</th><th>Peran / jabatan</th><th>Cakupan</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @foreach ($users as $user)
                    <tr x-data="{ open: false }">
                        <td><p class="font-semibold">{{ $user->name }}</p><p class="text-xs text-slate-500">{{ $user->username }} · {{ $user->email }}</p></td>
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
                        </td>
                        <td class="text-right whitespace-nowrap">
                            @if ($user->isLocked())
                                @can('menu', ['pengguna', 'edit'])
                                <form method="POST" action="{{ route('master.users.unlock', $user) }}" class="inline">@csrf<button class="btn btn-warning btn-sm">Buka kunci</button></form>
                                @endcan
                            @endif
                            @can('menu', ['pengguna', 'edit'])
                            <button class="btn btn-secondary btn-sm" @click="open = true">Ubah</button>
                            @endcan
                            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 text-left whitespace-normal">
                                <div class="max-h-[90vh] w-full max-w-2xl overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                                    <h3 class="text-lg font-semibold">Ubah {{ $user->name }}</h3>
                                    <form method="POST" action="{{ route('master.users.update', $user) }}" class="mt-4">
                                        @csrf @method('PUT')
                                        @include('master.partials.user-fields', $fields($user))
                                        <label class="mt-4 flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($user->is_active) class="rounded border-slate-300"> Akun aktif</label>
                                        <div class="mt-5 flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
                                    </form>
                                </div>
                            </div>
                        </td>
                    </tr>
                @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $users->links() }}</div>
</x-layouts.app>
