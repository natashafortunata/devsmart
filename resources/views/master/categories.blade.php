<x-layouts.app title="Kategori Barang Jaminan" subtitle="Kategori yang dipilih untuk setiap barang jaminan; batas LTV per kategori diatur di Master LTV">
    <x-read-only-notice menu="kategori_jaminan" />
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" x-data="{ open: false }">
        <p class="text-sm text-slate-500">{{ $categories->where('is_active', true)->count() }} kategori aktif dari {{ $categories->count() }} kategori.</p>
        @can('menu', ['kategori_jaminan', 'edit'])
            <button class="btn btn-primary" @click="open = true">+ Tambah kategori</button>
            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <form method="POST" action="{{ route('master.categories.store') }}" class="w-full max-w-lg space-y-4 rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                    @csrf
                    <h3 class="text-lg font-semibold">Tambah kategori barang jaminan</h3>
                    @include('master.partials.category-fields', ['category' => null, 'nextOrder' => ($categories->max('sort_order') ?? 0) + 1])
                    <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
                </form>
            </div>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>No. urut</th><th>Nama kategori</th><th>Master LTV</th><th>Barang di pengajuan</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($categories as $category)
                    <tr x-data="{ open: false }">
                        <td class="font-mono text-xs">{{ $category->sort_order }}</td>
                        <td class="font-medium">{{ $category->name }}@if ($category->is_precious_metal)<span class="badge ml-2 bg-amber-50 text-amber-700 ring-amber-300">LM · {{ \App\Models\CollateralCategory::PRECIOUS_METAL_KARAT }} karat</span>@endif</td>
                                                <td><a href="{{ route('master.deviation.index', 'ltv').'#grup-'.$category->id }}" class="{{ $category->ltv_limits_count ? 'text-brand-600' : 'text-amber-600' }} hover:underline">{{ $category->ltv_limits_count ? $category->ltv_limits_count.' baris' : 'Belum diatur' }}</a></td>
                        <td>{{ $category->submission_collaterals_count }}</td>
                        <td>@if ($category->is_active)<span class="badge bg-emerald-50 text-emerald-700 ring-emerald-300">Aktif</span>@else<span class="badge bg-slate-100 text-slate-500 ring-slate-300">Nonaktif</span>@endif</td>
                        <td class="text-right whitespace-nowrap">
                            @can('menu', ['kategori_jaminan', 'edit'])
                                <button class="btn btn-secondary btn-sm" @click="open = true">Ubah</button>
                                @if ($category->submission_collaterals_count === 0)
                                    <form method="POST" action="{{ route('master.categories.destroy', $category) }}" class="inline" onsubmit="return confirm('Hapus kategori ini beserta batasnya di Master LTV?')">@csrf @method('DELETE')<button class="btn btn-secondary btn-sm text-rose-600">Hapus</button></form>
                                @endif
                                <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 text-left whitespace-normal">
                                    <form method="POST" action="{{ route('master.categories.update', $category) }}" class="w-full max-w-lg space-y-4 rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                                        @csrf @method('PUT')
                                        <h3 class="text-lg font-semibold">Ubah kategori</h3>
                                        @include('master.partials.category-fields', ['category' => $category, 'nextOrder' => $category->sort_order])
                                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($category->is_active) class="rounded border-slate-300"> Aktif (dapat dipilih di formulir pengajuan)</label>
                                        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
                                    </form>
                                </div>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="py-10 text-center text-sm text-slate-500">Belum ada kategori barang jaminan.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
