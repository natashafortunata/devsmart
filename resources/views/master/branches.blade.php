<x-layouts.app title="Master Cabang" subtitle="Kode cabang dipakai pada nomor memo DEV/YYMM/[KODE CABANG]/XXX">
    <x-read-only-notice menu="cabang" />
    <div class="flex flex-col gap-3 lg:flex-row lg:items-center lg:justify-between" x-data="{ open: false }">
        <form method="GET" class="flex flex-1 flex-wrap gap-2">
            <select name="company_id" class="form-input max-w-[14rem]" onchange="this.form.submit()">
                <option value="">Semua perusahaan</option>
                @foreach ($companies as $company)<option value="{{ $company->id }}" @selected(request('company_id') == $company->id)>{{ $company->code }}</option>@endforeach
            </select>
            <select name="area_id" class="form-input max-w-[16rem]" onchange="this.form.submit()">
                <option value="">Semua area</option>
                @foreach ($areas->when(request('company_id'), fn ($areas) => $areas->where('company_id', (int) request('company_id'))) as $area)
                    <option value="{{ $area->id }}" @selected(request('area_id') == $area->id)>{{ $area->company->code }} · {{ $area->name }}</option>
                @endforeach
            </select>
            <input name="q" value="{{ request('q') }}" placeholder="Cari nama atau kode cabang" class="form-input max-w-xs">
        </form>
        <div class="flex gap-2">
            <a href="{{ route('master.areas.index') }}" class="btn btn-secondary">Master Area</a>
            @can('menu', ['cabang', 'edit'])
            <button class="btn btn-primary" @click="open = true">+ Tambah cabang</button>
            @endcan
        </div>

        <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
            @can('menu', ['cabang', 'edit'])
            <form method="POST" action="{{ route('master.branches.store') }}" class="w-full max-w-lg space-y-4 rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                @csrf
                <h3 class="text-lg font-semibold">Tambah cabang</h3>
                @include('master.partials.branch-fields', ['branch' => null])
                <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
            </form>
            @endcan
        </div>
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Kode</th><th>Nama cabang</th><th>Area</th><th>Perusahaan</th><th>Alamat</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($branches as $branch)
                    <tr x-data="{ open: false }">
                        <td class="font-mono text-xs">{{ $branch->code }}</td>
                        <td class="font-medium">{{ $branch->name }}</td>
                        <td>{{ $branch->area->name }}</td>
                        <td>{{ $branch->company->code }}</td>
                        <td class="text-xs text-slate-500">{{ $branch->address ?: '-' }}</td>
                        <td class="text-right whitespace-nowrap">
                            @can('menu', ['cabang', 'edit'])
                            <button class="btn btn-secondary btn-sm" @click="open = true">Ubah</button>
                            @endcan
                            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 text-left whitespace-normal">
                                <form method="POST" action="{{ route('master.branches.update', $branch) }}" class="w-full max-w-lg space-y-4 rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                                    @csrf @method('PUT')
                                    <h3 class="text-lg font-semibold">Ubah {{ $branch->name }}</h3>
                                    @include('master.partials.branch-fields', ['branch' => $branch])
                                    <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500">Tidak ada cabang yang cocok.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="mt-4">{{ $branches->links() }}</div>
</x-layouts.app>
