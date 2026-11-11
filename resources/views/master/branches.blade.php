<x-layouts.app title="Area & Cabang" subtitle="Kode cabang dipakai pada nomor memo DEV/YYMM/[KODE CABANG]/XXX">
    <div class="space-y-6">
        @foreach ($companies as $company)
            <div class="card overflow-hidden">
                <div class="flex flex-col gap-3 border-b border-slate-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                    <h3 class="font-semibold">{{ $company->name }} <span class="text-sm font-normal text-slate-500">({{ $company->code }}{{ $company->erp_code ? ' · ERP '.$company->erp_code : '' }}) · {{ $company->areas->sum(fn ($area) => $area->branches->count()) }} cabang</span></h3>
                    <form method="POST" action="{{ route('master.areas.store') }}" class="flex gap-2">
                        @csrf
                        <input type="hidden" name="company_id" value="{{ $company->id }}">
                        <input name="name" placeholder="Nama area baru" class="form-input py-1.5" required>
                        <button class="btn btn-secondary btn-sm whitespace-nowrap">+ Area</button>
                    </form>
                </div>
                <div class="divide-y divide-slate-100">
                    @forelse ($company->areas as $area)
                        <div class="px-5 py-4">
                            <div class="flex items-center justify-between">
                                <p class="text-sm font-semibold text-brand-700">{{ $area->name }} @if ($area->code)<span class="ml-1 rounded bg-brand-50 px-1.5 text-xs font-medium">{{ $area->code }}</span>@endif</p>
                                @if ($area->branches->isEmpty())
                                    <form method="POST" action="{{ route('master.areas.destroy', $area) }}" onsubmit="return confirm('Hapus area ini?')">@csrf @method('DELETE')<button class="text-xs text-rose-600 hover:underline">Hapus area</button></form>
                                @endif
                            </div>
                            <div class="mt-3 grid gap-2 md:grid-cols-2 xl:grid-cols-3">
                                @foreach ($area->branches as $branch)
                                    <div class="rounded-xl border border-slate-200 p-3" x-data="{ edit: false }">
                                        <div x-show="!edit" class="flex items-start justify-between gap-2">
                                            <div><p class="text-sm font-semibold">{{ $branch->name }} <span class="rounded bg-slate-100 px-1.5 text-xs">{{ $branch->code }}</span></p><p class="text-xs text-slate-500">{{ $branch->address ?: '-' }}</p></div>
                                            <button class="text-xs font-semibold text-brand-600" @click="edit = true">Ubah</button>
                                        </div>
                                        <form x-show="edit" x-cloak method="POST" action="{{ route('master.branches.update', $branch) }}" class="space-y-2">
                                            @csrf @method('PUT')
                                            <input type="hidden" name="area_id" value="{{ $area->id }}">
                                            <div class="grid grid-cols-[80px_1fr] gap-2"><input name="code" value="{{ $branch->code }}" class="form-input py-1.5" required><input name="name" value="{{ $branch->name }}" class="form-input py-1.5" required></div>
                                            <input name="address" value="{{ $branch->address }}" placeholder="Alamat" class="form-input py-1.5">
                                            <div class="flex gap-2"><button class="btn btn-primary btn-sm">Simpan</button><button type="button" class="btn btn-secondary btn-sm" @click="edit = false">Batal</button></div>
                                        </form>
                                    </div>
                                @endforeach
                                <form method="POST" action="{{ route('master.branches.store') }}" class="space-y-2 rounded-xl border border-dashed border-slate-300 p-3">
                                    @csrf
                                    <input type="hidden" name="area_id" value="{{ $area->id }}">
                                    <div class="grid grid-cols-[80px_1fr] gap-2"><input name="code" placeholder="Kode" class="form-input py-1.5" required><input name="name" placeholder="Nama cabang" class="form-input py-1.5" required></div>
                                    <button class="btn btn-secondary btn-sm">+ Cabang</button>
                                </form>
                            </div>
                        </div>
                    @empty
                        <p class="px-5 py-6 text-sm text-slate-500">Belum ada area. Tambahkan area terlebih dahulu.</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>
</x-layouts.app>
