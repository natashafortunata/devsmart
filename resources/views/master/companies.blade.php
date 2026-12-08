<x-layouts.app title="Perusahaan" subtitle="Perusahaan grup pengguna SMART; logo dan nama dipakai pada kop PDF, master deviasi mengikuti perusahaan">
    <x-read-only-notice menu="perusahaan" />
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($companies as $company)
            <div class="card p-5" x-data="{ edit: false }">
                <div x-show="!edit">
                    <div class="flex items-center gap-3">
                        <x-company-logo :company="$company" class="h-14 w-14" />
                        <div>
                            <p class="font-semibold">{{ $company->name }}</p>
                            <p class="text-xs text-slate-500">{{ $company->code }}{{ $company->erp_code ? ' · '.$company->erp_code : '' }} · {{ $company->areas_count }} area · {{ $company->branches_count }} cabang</p>
                        </div>
                    </div>
                    <p class="mt-3 text-sm {{ $company->director_has_access ? 'text-emerald-700' : 'text-gold-600' }}">
                        {{ $company->director_has_access ? 'Direktur PT memakai akun SMART' : 'Direktur PT tanpa akses SMART (tanda tangan basah)' }}
                    </p>
                    @if ($company->signingDirectors->isNotEmpty())
                        <div class="mt-2 rounded-xl bg-slate-50 px-3 py-2 text-xs">
                            <p class="font-semibold text-slate-700">Direksi penandatangan</p>
                            <ol class="mt-1 list-decimal space-y-0.5 pl-4 text-slate-600">
                                @foreach ($company->signingDirectors as $director)
                                    <li>{{ $director->name }} · {{ $director->position ?: 'Direktur PT' }}</li>
                                @endforeach
                            </ol>
                            <p class="mt-1 text-slate-400">Diatur di menu Pengguna (peran Direktur PT, jabatan, dan urutan tanda tangan).</p>
                        </div>
                    @elseif ($company->director_has_access)
                        <p class="mt-1 text-xs font-medium text-rose-600">Belum ada akun Direktur PT; buat di menu Pengguna agar pengajuan yang sampai Direktur Utama tidak tertahan.</p>
                    @endif
                    @unless ($company->logo_path)
                        <p class="mt-1 text-xs text-amber-600">Logo belum diunggah; kop PDF memakai lingkaran warna.</p>
                    @endunless
                    <div class="mt-4 flex gap-2">
                        @can('menu', ['perusahaan', 'edit'])
                        <button class="btn btn-secondary btn-sm" @click="edit = true">Ubah</button>
                        @endcan
                    </div>
                </div>
                <form x-show="edit" x-cloak method="POST" action="{{ route('master.companies.update', $company) }}" enctype="multipart/form-data" class="space-y-3">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-[100px_1fr] gap-2"><input name="code" value="{{ $company->code }}" class="form-input" required><input name="name" value="{{ $company->name }}" class="form-input" required></div>
                    <input name="address" value="{{ $company->address }}" placeholder="Alamat" class="form-input">
                    @include('master.partials.logo-field', ['company' => $company])
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="director_has_access" value="1" @checked($company->director_has_access) class="rounded border-slate-300"> Direktur PT memakai akun SMART</label>
                    <input type="hidden" name="is_active" value="1">
                    <div class="flex gap-2"><button class="btn btn-primary btn-sm">Simpan</button><button type="button" class="btn btn-secondary btn-sm" @click="edit = false">Batal</button></div>
                </form>
            </div>
        @endforeach

        @can('menu', ['perusahaan', 'edit'])
        <form method="POST" action="{{ route('master.companies.store') }}" enctype="multipart/form-data" class="card space-y-3 border-dashed p-5">
            @csrf
            <h3 class="font-semibold">Tambah perusahaan</h3>
            <div class="grid grid-cols-[100px_1fr] gap-2"><input name="code" placeholder="Kode" class="form-input" required><input name="name" placeholder="Nama perusahaan" class="form-input" required></div>
            <input name="address" placeholder="Alamat" class="form-input">
            @include('master.partials.logo-field', ['company' => null])
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="director_has_access" value="1" checked class="rounded border-slate-300"> Direktur PT memakai akun SMART</label>
            <button class="btn btn-primary btn-sm">Tambah</button>
        </form>
        @endcan
    </div>
</x-layouts.app>
