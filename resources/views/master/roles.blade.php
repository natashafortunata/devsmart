<x-layouts.app title="Master Peranan" subtitle="Jabatan wewenang, hak akses menu per peran, dan ringkasan akses">
<div x-data="{ tab: new URLSearchParams(location.search).get('tab') || 'jabatan' }" class="space-y-5">
    <div class="flex gap-1 rounded-2xl bg-white p-1 shadow-sm ring-1 ring-slate-200">
        @foreach (['jabatan' => 'Jabatan wewenang', 'akses' => 'Hak akses menu', 'ringkasan' => 'Ringkasan per peran'] as $key => $label)
            <button type="button" @click="tab = '{{ $key }}'; history.replaceState(null, '', '?tab={{ $key }}')" :class="tab === '{{ $key }}' ? 'bg-brand-600 text-white shadow' : 'text-slate-600 hover:bg-slate-50'" class="flex-1 rounded-xl px-3 py-2 text-sm font-semibold">{{ $label }}</button>
        @endforeach
    </div>

    <div x-show="tab === 'jabatan'">
        <div class="card overflow-hidden" x-data="{ adding: false }">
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
                    @if ($position->rank === 1 && ($positions->get($loop->index + 1)?->rank ?? 99) !== 1)
                        <div class="flex items-start gap-3 bg-gold-50/60 px-5 py-4">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl bg-gold-100 text-gold-600" title="Otomatis">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 15v2m-6 4h12a2 2 0 0 0 2-2v-6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v6a2 2 0 0 0 2 2Zm10-10V7a4 4 0 0 0-8 0v4h8Z"/></svg>
                            </span>
                            <div>
                                <p class="font-semibold">Direktur PT <span class="ml-1 rounded-full bg-gold-100 px-2 py-0.5 text-[10px] font-semibold uppercase tracking-wide text-gold-600">Otomatis</span></p>
                                @php [$digitalDirectors, $wetDirectors] = $directorCompanies; @endphp
                                <p class="text-xs text-slate-600">Menyetujui setelah Area Manager hanya jika rute sampai level Direktur Utama, oleh Direktur perusahaan pengajuan. Tidak perlu dibuat sebagai jabatan dan tidak dipilih di master deviasi.</p>
                                <div class="mt-2 flex flex-wrap gap-x-4 gap-y-1 text-xs">
                                    @if ($digitalDirectors->isNotEmpty())
                                        <p class="text-emerald-700"><span class="font-semibold">Akun SMART &amp; tanda tangan digital:</span> {{ $digitalDirectors->pluck('code')->implode(', ') }}</p>
                                        @php $withoutAccount = $digitalDirectors->where('directors_count', 0); @endphp
                                        @if ($withoutAccount->isNotEmpty())
                                            <p class="w-full font-medium text-rose-600">Belum ada akun Direktur PT: {{ $withoutAccount->pluck('code')->implode(', ') }}. Buat di menu Pengguna agar pengajuan yang sampai Direktur Utama tidak tertahan.</p>
                                        @endif
                                    @endif
                                    @if ($wetDirectors->isNotEmpty())
                                        <p class="text-amber-700"><span class="font-semibold">Tanpa akses SMART, tanda tangan basah di lembar 1:</span> {{ $wetDirectors->pluck('code')->implode(', ') }}</p>
                                    @else
                                        <p class="text-slate-500">Semua Direktur PT memakai akun SMART; tidak ada tanda tangan basah.</p>
                                    @endif
                                </div>
                                <p class="mt-1 text-[11px] text-slate-400">Diatur per perusahaan di Master Perusahaan.</p>
                            </div>
                        </div>
                    @endif
                @endforeach
            </div>
        </div>

    </div>

    {{-- Hak akses menu --}}
    <form x-show="tab === 'akses'" x-cloak method="POST" action="{{ route('master.roles.permissions') }}" class="card overflow-hidden">
        @csrf @method('PUT')
        <div class="flex flex-col gap-2 border-b border-slate-100 px-5 py-4 md:flex-row md:items-center md:justify-between">
            <div>
                <h2 class="font-semibold text-slate-900">Hak akses menu per peran</h2>
                <p class="text-xs text-slate-500">Mengatur menu yang dapat dilihat dan diubah. Transaksi (membuat, mengajukan, menyetujui, tanda tangan) tetap mengikuti peran. Sel bergembok adalah akses minimum untuk transaksi peran tersebut. Admin selalu memiliki semua akses.</p>
            </div>
            <button class="btn btn-primary btn-sm shrink-0">Simpan hak akses</button>
        </div>
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead>
                    <tr>
                        <th class="sticky left-0 z-10 bg-slate-50">Peran</th>
                        @foreach ($menus as $menuKey => $menu)
                            <th class="text-center whitespace-nowrap"><span class="block text-[10px] font-normal normal-case text-slate-400">{{ $menu['group'] }}</span>{{ $menu['label'] }}</th>
                        @endforeach
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    <tr class="bg-slate-50/60">
                        <td class="sticky left-0 z-10 bg-slate-50 font-semibold whitespace-nowrap">Admin</td>
                        @foreach ($menus as $menu)<td class="text-center text-xs font-semibold text-emerald-700">{{ in_array('edit', $menu['levels'], true) ? 'Ubah' : 'Lihat' }}</td>@endforeach
                    </tr>
                    @foreach ($roles as $role)
                        <tr>
                            <td class="sticky left-0 z-10 bg-white font-medium whitespace-nowrap">{{ $role->label() }}</td>
                            @foreach ($menus as $menuKey => $menu)
                                @php
                                    $current = $access[$role->value][$menuKey];
                                    $minimum = $required[$role->value][$menuKey] ?? 'none';
                                @endphp
                                <td class="px-2 text-center">
                                    <select name="access[{{ $role->value }}][{{ $menuKey }}]"
                                            class="rounded-lg border px-1.5 py-1 text-xs {{ $current === 'edit' ? 'border-emerald-300 bg-emerald-50 text-emerald-800' : ($current === 'view' ? 'border-brand-200 bg-brand-50 text-brand-800' : 'border-slate-200 text-slate-400') }}"
                                            title="{{ $minimum !== 'none' ? 'Minimal '.\App\Support\MenuCatalog::levelLabel($minimum).' untuk transaksi peran ini' : '' }}">
                                        @if ($minimum === 'none')<option value="none" @selected($current === 'none')>Tidak ada</option>@endif
                                        <option value="view" @selected($current === 'view')>Lihat{{ $minimum === 'view' ? ' 🔒' : '' }}</option>
                                        @if (in_array('edit', $menu['levels'], true))<option value="edit" @selected($current === 'edit')>Ubah</option>@endif
                                    </select>
                                </td>
                            @endforeach
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </form>

    {{-- Ringkasan per peran --}}
    <div x-show="tab === 'ringkasan'" x-cloak class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($roles as $role)
            @php $grouped = collect($menus)->map(fn ($menu, $key) => $menu + ['access' => $access[$role->value][$key]])->reject(fn ($menu) => $menu['access'] === 'none'); @endphp
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold">{{ $role->label() }}</h3>
                    <span class="text-xs text-slate-500">{{ $grouped->count() }} menu</span>
                </div>
                <p class="mt-1 text-xs text-slate-500">
                    {{ $role->isBranchUser() ? 'Membuat draf/pengajuan cabangnya.' : ($role->isApprover() ? 'Menyetujui sesuai rute approval.' : 'Tidak melakukan transaksi.') }}
                    {{ $role->seesAllBranches() ? 'Data seluruh perusahaan dan cabang.' : 'Data sesuai cakupan cabang/area/perusahaannya.' }}
                </p>
                <ul class="mt-3 flex flex-wrap gap-1.5">
                    @forelse ($grouped as $menu)
                        <li class="rounded-md px-2 py-0.5 text-xs font-medium {{ $menu['access'] === 'edit' ? 'bg-emerald-50 text-emerald-700' : 'bg-brand-50 text-brand-700' }}">{{ $menu['label'] }} · {{ \App\Support\MenuCatalog::levelLabel($menu['access']) }}</li>
                    @empty
                        <li class="text-xs text-slate-400">Hanya Dashboard</li>
                    @endforelse
                </ul>
            </div>
        @endforeach
    </div>
</div>
</x-layouts.app>
