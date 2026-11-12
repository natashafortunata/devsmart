<x-layouts.app title="Master Area" subtitle="Area per perusahaan; Area Manager menyetujui pengajuan dari cabang di areanya">
    <x-read-only-notice menu="area" />
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between" x-data="{ open: false }">
        <form method="GET" class="flex flex-1 flex-wrap gap-2">
            <select name="company_id" class="form-input max-w-xs" onchange="this.form.submit()">
                <option value="">Semua perusahaan</option>
                @foreach ($companies as $company)<option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>{{ $company->code }} · {{ $company->name }}</option>@endforeach
            </select>
            <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode area" class="form-input max-w-xs">
        </form>
        @can('menu', ['area', 'edit'])
        <button class="btn btn-primary" @click="open = true">+ Tambah area</button>
        @endcan

        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            @can('menu', ['area', 'edit'])
            <form method="POST" action="{{ route('master.areas.store') }}" class="w-full max-w-lg space-y-4 rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                @csrf
                <h3 class="text-lg font-semibold">Tambah area</h3>
                @include('master.partials.area-fields', ['area' => null])
                <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
            </form>
            @endcan
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Kode</th><th>Nama area</th><th>Perusahaan</th><th>Cabang</th><th>Area Manager</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($areas as $area)
                    <tr x-data="{ open: false }">
                        <td class="font-mono text-xs">{{ $area->code ?? '-' }}</td>
                        <td class="font-medium">{{ $area->name }}</td>
                        <td>{{ $area->company->code }}</td>
                        <td><a href="{{ route('master.branches.index', ['area_id' => $area->id]) }}" class="text-brand-600 hover:underline">{{ $area->branches_count }} cabang</a></td>
                        <td class="text-xs">{{ ($managers[$area->id] ?? collect())->pluck('name')->implode(', ') ?: '-' }}</td>
                        <td class="text-right whitespace-nowrap">
                            @can('menu', ['area', 'edit'])
                            <button class="btn btn-secondary btn-sm" @click="open = true">Ubah</button>
                            @endcan
                            @if ($area->branches_count === 0)
                                @can('menu', ['area', 'edit'])
                                <form method="POST" action="{{ route('master.areas.destroy', $area) }}" class="inline" onsubmit="return confirm('Hapus area ini?')">@csrf @method('DELETE')<button class="btn btn-secondary btn-sm text-rose-600">Hapus</button></form>
                                @endcan
                            @endif
                            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 text-left whitespace-normal">
                                <form method="POST" action="{{ route('master.areas.update', $area) }}" class="w-full max-w-lg space-y-4 rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                                    @csrf @method('PUT')
                                    <h3 class="text-lg font-semibold">Ubah {{ $area->name }}</h3>
                                    @include('master.partials.area-fields', ['area' => $area])
                                    <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500">Tidak ada area.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $areas->links() }}</div>
</x-layouts.app>
