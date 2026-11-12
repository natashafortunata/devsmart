<x-layouts.app title="Master Peranan" subtitle="Jabatan wewenang untuk Master Pinjaman, Sewa, dan LTV, serta peran yang boleh mengubah master deviasi">
    <div class="grid gap-6 xl:grid-cols-5">
        {{-- Master Jabatan --}}
        <div class="card overflow-hidden xl:col-span-3" x-data="{ adding: false }">
            <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                <div>
                    <h2 class="font-semibold text-slate-900">Jabatan wewenang</h2>
                    <p class="text-xs text-slate-500">Urutan 0 = batas normal (Kepala Cabang). Approval berjenjang mulai Area Manager sampai jabatan tertinggi; Direktur PT otomatis ikut bila sampai Direktur Utama.</p>
                </div>
                <button class="btn btn-primary btn-sm" @click="adding = !adding">+ Jabatan</button>
            </div>

            <form x-show="adding" x-cloak method="POST" action="{{ route('master.roles.positions.store') }}" class="space-y-3 border-b border-slate-100 bg-slate-50 p-5">
                @csrf
                @include('master.partials.position-fields', ['position' => null])
                <div class="flex gap-2"><button class="btn btn-primary btn-sm">Simpan</button><button type="button" class="btn btn-secondary btn-sm" @click="adding = false">Batal</button></div>
            </form>

            <div class="divide-y divide-slate-100">
                @foreach ($positions as $position)
                    <div class="px-5 py-4" x-data="{ edit: false }">
                        <div x-show="!edit" class="flex items-start justify-between gap-4">
                            <div class="flex items-start gap-3">
                                <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-sm font-bold {{ $position->isNormal() ? 'bg-emerald-100 text-emerald-700' : 'bg-brand-100 text-brand-700' }}">{{ $position->rank }}</span>
                                <div>
                                    <p class="font-semibold {{ $position->is_active ? '' : 'text-slate-400 line-through' }}">{{ $position->name }}</p>
                                    <p class="text-xs text-slate-500">
                                        {{ $position->isNormal() ? 'Batas normal, tanpa approval' : 'Penyetuju: '.$position->roleEnums()->map->label()->implode(' & ') }}
                                        · dipakai {{ $usage[$position->code] ?? 0 }} baris master
                                    </p>
                                </div>
                            </div>
                            <div class="flex gap-1">
                                <button class="rounded-lg px-2 py-1 text-xs font-semibold text-brand-600 hover:bg-brand-50" @click="edit = true">Ubah</button>
                                @if (($usage[$position->code] ?? 0) === 0)
                                    <form method="POST" action="{{ route('master.roles.positions.destroy', $position) }}" onsubmit="return confirm('Hapus jabatan ini?')">@csrf @method('DELETE')<button class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button></form>
                                @endif
                            </div>
                        </div>
                        <form x-show="edit" x-cloak method="POST" action="{{ route('master.roles.positions.update', $position) }}" class="space-y-3">
                            @csrf @method('PUT')
                            @include('master.partials.position-fields', ['position' => $position])
                            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($position->is_active) class="rounded border-slate-300"> Aktif (dapat dipilih di master deviasi)</label>
                            <div class="flex gap-2"><button class="btn btn-primary btn-sm">Simpan</button><button type="button" class="btn btn-secondary btn-sm" @click="edit = false">Batal</button></div>
                        </form>
                    </div>
                @endforeach
            </div>
        </div>

        {{-- Hak akses --}}
        <form method="POST" action="{{ route('master.roles.permissions') }}" class="card overflow-hidden xl:col-span-2">
            @csrf
            <div class="border-b border-slate-100 px-5 py-4">
                <h2 class="font-semibold text-slate-900">Hak akses ubah master deviasi</h2>
                <p class="text-xs text-slate-500">Admin selalu dapat mengubah semua master. Centang peran lain yang juga boleh mengubah.</p>
            </div>
            <div class="overflow-x-auto">
                <table class="table-base">
                    <thead><tr><th>Peran</th>@foreach ($masters as $label)<th class="text-center">{{ str_replace('Master ', '', $label) }}</th>@endforeach</tr></thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="bg-slate-50/60">
                            <td class="font-medium">Admin</td>
                            @foreach ($masters as $key => $label)<td class="text-center"><input type="checkbox" checked disabled class="rounded border-slate-300"></td>@endforeach
                        </tr>
                        @foreach ($roles as $role)
                            <tr>
                                <td>{{ $role->label() }}</td>
                                @foreach ($masters as $key => $label)
                                    <td class="text-center"><input type="checkbox" name="permissions[{{ $key }}][]" value="{{ $role->value }}" @checked(($permissions[$key] ?? collect())->contains($role->value)) class="rounded border-slate-300 text-brand-600"></td>
                                @endforeach
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="border-t border-slate-100 bg-slate-50 px-5 py-3 text-right"><button class="btn btn-primary btn-sm">Simpan hak akses</button></div>
        </form>
    </div>
</x-layouts.app>
