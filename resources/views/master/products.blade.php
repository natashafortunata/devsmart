<x-layouts.app title="Produk Gadai" subtitle="Produk yang dapat dipilih di formulir pengajuan; batas pinjaman dan rate per produk diatur di Master Pinjaman dan Master Sewa">
    <x-read-only-notice menu="produk" />
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between" x-data="{ open: false }">
        <p class="text-sm text-slate-500">{{ $products->where('is_active', true)->count() }} produk aktif dari {{ $products->count() }} produk.</p>
        @can('menu', ['produk', 'edit'])
            <button class="btn btn-primary" @click="open = true">+ Tambah produk</button>
            <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4">
                <form method="POST" action="{{ route('master.products.store') }}" class="w-full max-w-lg space-y-4 rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                    @csrf
                    <h3 class="text-lg font-semibold">Tambah produk gadai</h3>
                    @include('master.partials.product-fields', ['product' => null])
                    <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
                </form>
            </div>
        @endcan
    </div>

    <div class="card mt-4 overflow-hidden">
        <div class="overflow-x-auto">
            <table class="table-base">
                <thead><tr><th>Kode</th><th>Nama produk</th><th>Master Pinjaman</th><th>Master Sewa</th><th>Pengajuan</th><th>Status</th><th></th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                @forelse ($products as $product)
                    <tr x-data="{ open: false }">
                        <td class="font-mono text-xs">{{ $product->code }}</td>
                        <td class="font-medium">{{ $product->name }}</td>
                        <td><a href="{{ route('master.deviation.index', 'pinjaman').'#grup-'.$product->id }}" class="{{ $product->loan_limits_count ? 'text-brand-600' : 'text-amber-600' }} hover:underline">{{ $product->loan_limits_count ? $product->loan_limits_count.' baris' : 'Belum diatur' }}</a></td>
                        <td><a href="{{ route('master.deviation.index', 'sewa').'#grup-'.$product->id }}" class="{{ $product->rate_limits_count ? 'text-brand-600' : 'text-amber-600' }} hover:underline">{{ $product->rate_limits_count ? $product->rate_limits_count.' baris' : 'Belum diatur' }}</a></td>
                        <td>{{ $product->submissions_count }}</td>
                        <td>@if ($product->is_active)<span class="badge bg-emerald-50 text-emerald-700 ring-emerald-300">Aktif</span>@else<span class="badge bg-slate-100 text-slate-500 ring-slate-300">Nonaktif</span>@endif</td>
                        <td class="text-right whitespace-nowrap">
                            @can('menu', ['produk', 'edit'])
                                <button class="btn btn-secondary btn-sm" @click="open = true">Ubah</button>
                                @if ($product->submissions_count === 0)
                                    <form method="POST" action="{{ route('master.products.destroy', $product) }}" class="inline" onsubmit="return confirm('Hapus produk ini beserta batasnya di Master Pinjaman dan Master Sewa?')">@csrf @method('DELETE')<button class="btn btn-secondary btn-sm text-rose-600">Hapus</button></form>
                                @endif
                                <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4 text-left whitespace-normal">
                                    <form method="POST" action="{{ route('master.products.update', $product) }}" class="w-full max-w-lg space-y-4 rounded-3xl bg-white p-6 shadow-2xl" @click.outside="open = false">
                                        @csrf @method('PUT')
                                        <h3 class="text-lg font-semibold">Ubah {{ $product->name }}</h3>
                                        @include('master.partials.product-fields', ['product' => $product])
                                        <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="is_active" value="1" @checked($product->is_active) class="rounded border-slate-300"> Aktif (dapat dipilih di formulir pengajuan)</label>
                                        <div class="flex justify-end gap-2"><button type="button" class="btn btn-secondary" @click="open = false">Batal</button><button class="btn btn-primary">Simpan</button></div>
                                    </form>
                                </div>
                            @endcan
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="7" class="py-10 text-center text-sm text-slate-500">Belum ada produk gadai.</td></tr>
                @endforelse
                </tbody>
            </table>
        </div>
    </div>
</x-layouts.app>
