<x-layouts.app title="Master STLE" subtitle="STLE normal per perusahaan (Rp per gram). Deviasi STLE masih ditunda; jika diaktifkan, semua Deviasi STLE disetujui sampai Direktur Utama GHA.">
    <x-read-only-notice menu="stle" />
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($companies as $company)
            <div class="card p-5">
                <div class="flex items-center justify-between">
                    <h3 class="font-semibold">{{ $company->name }}</h3>
                    <span class="rounded-md bg-slate-100 px-2 py-0.5 text-xs font-semibold">{{ $company->code }}</span>
                </div>
                <p class="mt-3 text-xs text-slate-500">STLE berlaku saat ini</p>
                <p class="text-2xl font-bold text-brand-700">{{ rupiah($company->currentStle()) }}</p>
                <ul class="mt-4 space-y-1.5 text-sm">
                    @foreach ($company->stleValues as $stle)
                        <li class="flex items-center justify-between rounded-lg bg-slate-50 px-3 py-1.5">
                            <span>{{ rupiah($stle->value) }} <span class="text-xs text-slate-500">· mulai {{ $stle->effective_from->format('d-m-Y') }}</span></span>
                            @can('menu', ['stle', 'edit'])
                            <form method="POST" action="{{ route('master.stle.destroy', $stle) }}" onsubmit="return confirm('Hapus nilai STLE ini?')">@csrf @method('DELETE')<button class="text-xs text-slate-400 hover:text-rose-600">Hapus</button></form>
                            @endcan
                        </li>
                    @endforeach
                </ul>
                @can('menu', ['stle', 'edit'])
                <form method="POST" action="{{ route('master.stle.store') }}" class="mt-4 grid grid-cols-[1fr_1fr_auto] gap-2">
                    @csrf
                    <input type="hidden" name="company_id" value="{{ $company->id }}">
                    <x-rupiah-input name="value" :id="'stle_value_'.$company->id" placeholder="STLE baru" required />
                    <input type="date" name="effective_from" value="{{ now()->toDateString() }}" class="form-input" required>
                    <button class="btn btn-primary btn-sm">Simpan</button>
                </form>
                @endcan
            </div>
        @endforeach
    </div>
</x-layouts.app>
