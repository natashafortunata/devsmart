<x-layouts.app title="Master Biaya Administrasi" subtitle="Tiering biaya administrasi per golongan uang pinjaman (SE 018/PT. GHA-DIR/IV/2026). Biaya di bawah ketentuan menjadi Deviasi Biaya Administrasi yang disetujui sampai GM Sales & Distribution.">
    <x-read-only-notice menu="biaya_admin" />
    <div class="flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
        <div class="flex flex-wrap gap-2">
            @foreach ($companies as $item)
                <a href="{{ route('master.admin-fees.index', ['company_id' => $item->id]) }}"
                   class="rounded-full px-3.5 py-1.5 text-sm font-semibold {{ $item->id === $company?->id ? 'bg-brand-600 text-white' : 'bg-white text-slate-600 ring-1 ring-slate-200 hover:bg-slate-50' }}">{{ $item->code }}</a>
            @endforeach
        </div>
        <p class="text-xs text-slate-500">Perubahan dicatat di Log Audit dan berlaku untuk pengajuan berikutnya.</p>
    </div>

    <div class="mt-5 grid gap-5 xl:grid-cols-2">
        @foreach ($products as $product)
            @php $rows = $fees[$product->id] ?? collect(); @endphp
            <div class="card overflow-hidden" x-data="{ adding: false }">
                <div class="flex items-center justify-between border-b border-slate-100 px-5 py-3">
                    <h3 class="font-semibold text-slate-900">{{ $product->code }} · {{ $product->name }}@unless ($product->is_active)<span class="ml-2 text-xs font-normal text-slate-400">(nonaktif)</span>@endunless</h3>
                    @can('menu', ['biaya_admin', 'edit'])
                        <button type="button" class="btn btn-secondary btn-sm" @click="adding = !adding">+ Golongan</button>
                    @endcan
                </div>
                <table class="table-base">
                    <thead><tr><th class="w-12">Gol</th><th>Uang pinjaman</th><th class="text-right">Biaya administrasi</th><th></th></tr></thead>
                    <tbody class="divide-y divide-slate-100">
                    @forelse ($rows as $row)
                        <tr x-data="{ edit: false }">
                            <template x-if="!edit">
                                <td colspan="4" class="p-0">
                                    <div class="grid grid-cols-[3rem_1fr_9rem_auto] items-center gap-2 px-4 py-2.5">
                                        <span class="font-mono text-xs">{{ $loop->iteration }}</span>
                                        <span>{{ rupiah($row->min_amount) }} – {{ $row->max_amount === null ? 'tanpa batas' : rupiah($row->max_amount) }}</span>
                                        <span class="text-right font-semibold">{{ rupiah($row->fee) }}</span>
                                        <span class="flex gap-1">
                                            @can('menu', ['biaya_admin', 'edit'])
                                                <button type="button" class="rounded-lg px-2 py-1 text-xs font-semibold text-brand-600 hover:bg-brand-50" @click="edit = true">Ubah</button>
                                                <form method="POST" action="{{ route('master.admin-fees.destroy', $row) }}" onsubmit="return confirm('Hapus golongan ini?')">@csrf @method('DELETE')<button class="rounded-lg px-2 py-1 text-xs font-semibold text-rose-600 hover:bg-rose-50">Hapus</button></form>
                                            @endcan
                                        </span>
                                    </div>
                                </td>
                            </template>
                            <template x-if="edit">
                                <td colspan="4" class="bg-brand-50/50">
                                    <form method="POST" action="{{ route('master.admin-fees.update', $row) }}" class="grid gap-2 sm:grid-cols-[1fr_1fr_1fr_auto]">
                                        @csrf @method('PUT')
                                        <input type="hidden" name="company_id" value="{{ $company->id }}">
                                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                                        <x-rupiah-input name="min_amount" :id="'min_amount_'.$row->id" :value="$row->min_amount" placeholder="Dari" required />
                                        <x-rupiah-input name="max_amount" :id="'max_amount_'.$row->id" :value="$row->max_amount" placeholder="Sampai (kosong = tanpa batas)" />
                                        <x-rupiah-input name="fee" :id="'fee_'.$row->id" :value="$row->fee" placeholder="Biaya" required />
                                        <span class="flex gap-1"><button class="btn btn-primary btn-sm">Simpan</button><button type="button" class="btn btn-secondary btn-sm" @click="edit = false">Batal</button></span>
                                    </form>
                                </td>
                            </template>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="py-6 text-center text-xs text-slate-500">Belum ada golongan. Biaya administrasi tidak tampil otomatis untuk produk ini.</td></tr>
                    @endforelse
                    </tbody>
                </table>
                @can('menu', ['biaya_admin', 'edit'])
                    <form x-show="adding" x-cloak method="POST" action="{{ route('master.admin-fees.store') }}" class="grid gap-2 border-t border-slate-100 bg-slate-50 p-4 sm:grid-cols-[1fr_1fr_1fr_auto]">
                        @csrf
                        <input type="hidden" name="company_id" value="{{ $company->id }}">
                        <input type="hidden" name="product_id" value="{{ $product->id }}">
                        <x-rupiah-input name="min_amount" :id="'new_min_'.$product->id" placeholder="Uang pinjaman dari" required />
                        <x-rupiah-input name="max_amount" :id="'new_max_'.$product->id" placeholder="Sampai (kosong = tanpa batas)" />
                        <x-rupiah-input name="fee" :id="'new_fee_'.$product->id" placeholder="Biaya administrasi" required />
                        <button class="btn btn-primary btn-sm">Tambah</button>
                    </form>
                @endcan
            </div>
        @endforeach
    </div>
</x-layouts.app>
