@php $groupKey = $config['group']; @endphp
<x-layouts.app :title="$config['title']" :subtitle="$config['subtitle']">
    <x-read-only-notice :menu="$type" />
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2">
            @foreach ($companies as $item)
                <a href="{{ route('master.deviation.index', ['type' => $type, 'company_id' => $item->id]) }}"
                   class="rounded-full px-3.5 py-1.5 text-sm font-semibold {{ $item->id === $company->id ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $item->code }}</a>
            @endforeach
        </div>
        <p class="text-xs text-slate-500">Perubahan dicatat di Log Audit dan berlaku untuk pengajuan berikutnya.</p>
    </div>

    <div class="mt-5 grid gap-5 lg:grid-cols-2">
        @foreach ($groups as $group)
            <div id="grup-{{ $group['id'] }}" class="card scroll-mt-24 overflow-hidden" x-data="{ adding: false }">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                    <h3 class="font-semibold text-slate-900">{{ $group['name'] }}@unless ($group['active'])<span class="ml-2 text-xs font-normal text-slate-400">(nonaktif)</span>@endunless</h3>
                    @can('menu', [$type, 'edit'])
                    <button type="button" class="btn btn-secondary btn-sm" @click="adding = !adding">+ Baris</button>
                    @endcan
                </div>
                <table class="table-base">
                    <thead><tr><th>Jabatan</th><th>Batas bawah</th><th>Batas atas</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse ($rows[$group['id']] ?? [] as $row)
                        <tr x-data="{ edit: false }">
                            <template x-if="!edit">
                                <td colspan="4" class="p-0">
                                    <div class="grid grid-cols-[1.3fr_1fr_1fr_auto] items-center gap-2 px-4 py-3">
                                        @php $position = $positions[$row->level] ?? null; @endphp
                                        <span class="font-medium {{ $position?->isNormal() ? 'text-emerald-700' : '' }}">{{ $position?->name ?? $row->level }}{{ $position?->isNormal() ? ' (normal)' : '' }}</span>
                                        <span>{{ $config['unit'] === 'Rp' ? rupiah($row->{$config['min']}) : persen($row->{$config['min']}) }}</span>
                                        <span>{{ $row->{$config['max']} === null ? 'tanpa batas' : ($config['unit'] === 'Rp' ? rupiah($row->{$config['max']}) : persen($row->{$config['max']})) }}</span>
                                        <span class="flex gap-1">
                                            @can('menu', [$type, 'edit'])
                                            <button type="button" class="rounded-lg px-2 py-1 text-xs font-semibold text-brand-600 hover:bg-brand-50" @click="edit = true">Ubah</button>
                                            @can('menu', [$type, 'edit'])
                                            @endcan
                                            <form method="POST" action="{{ route('master.deviation.destroy', [$type, $row->id]) }}" onsubmit="return confirm('Hapus baris ini?')">@csrf @method('DELETE')<button class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button></form>
                                            @endcan
                                        </span>
                                    </div>
                                </td>
                            </template>
                            <template x-if="edit">
                                <td colspan="4" class="bg-brand-50/50">
                                    <form method="POST" action="{{ route('master.deviation.update', [$type, $row->id]) }}" class="grid gap-2 sm:grid-cols-[1.3fr_1fr_1fr_auto]">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="company_id" value="{{ $company->id }}">
                                        <input type="hidden" name="{{ $groupKey }}" value="{{ $group['id'] }}">
                                        <select name="level" class="form-input">@foreach ($levels as $value => $label)<option value="{{ $value }}" @selected($row->level === $value)>{{ $label }}</option>@endforeach</select>
                                        @if ($config['unit'] === 'Rp')
                                            <x-rupiah-input :name="$config['min']" :id="$config['min'].'_'.$row->id" :value="$row->{$config['min']}" required />
                                            <x-rupiah-input :name="$config['max']" :id="$config['max'].'_'.$row->id" :value="$row->{$config['max']}" placeholder="kosong = tanpa batas" />
                                        @else
                                            <input type="number" step="0.01" name="{{ $config['min'] }}" value="{{ $row->{$config['min']} }}" class="form-input" required>
                                            <input type="number" step="0.01" name="{{ $config['max'] }}" value="{{ $row->{$config['max']} }}" class="form-input" placeholder="kosong = tanpa batas">
                                        @endif
                                        <span class="flex gap-1"><button class="btn btn-primary btn-sm">Simpan</button><button type="button" class="btn btn-secondary btn-sm" @click="edit = false">Batal</button></span>
                                    </form>
                                </td>
                            </template>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-xs text-slate-500">Belum ada baris.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                @can('menu', [$type, 'edit'])
                <form x-show="adding" x-cloak method="POST" action="{{ route('master.deviation.store', $type) }}" class="grid gap-2 border-t border-slate-100 bg-slate-50 p-4 sm:grid-cols-[1.3fr_1fr_1fr_auto]">
                    @csrf
                    <input type="hidden" name="company_id" value="{{ $company->id }}">
                    <input type="hidden" name="{{ $groupKey }}" value="{{ $group['id'] }}">
                    <select name="level" class="form-input">@foreach ($levels as $value => $label)<option value="{{ $value }}">{{ $label }}</option>@endforeach</select>
                    @if ($config['unit'] === 'Rp')
                        <x-rupiah-input :name="$config['min']" :id="'new_'.$config['min'].'_'.$group['id']" placeholder="Batas bawah" required />
                        <x-rupiah-input :name="$config['max']" :id="'new_'.$config['max'].'_'.$group['id']" placeholder="Batas atas (kosong = tanpa batas)" />
                    @else
                        <input type="number" step="0.01" name="{{ $config['min'] }}" placeholder="Batas bawah" class="form-input" required>
                        <input type="number" step="0.01" name="{{ $config['max'] }}" placeholder="Batas atas" class="form-input">
                    @endif
                    <button class="btn btn-primary btn-sm">Tambah</button>
                </form>
                @endcan
            </div>
        @endforeach
    </div>
</x-layouts.app>
