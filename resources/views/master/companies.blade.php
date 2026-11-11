<x-layouts.app title="Perusahaan" subtitle="Perusahaan grup pengguna SMART; kop surat dan master deviasi mengikuti perusahaan">
    <div class="grid gap-5 md:grid-cols-2 xl:grid-cols-3">
        @foreach ($companies as $company)
            <div class="card p-5" x-data="{ edit: false }">
                <div x-show="!edit">
                    <div class="flex items-center gap-3">
                        <span class="flex h-12 w-12 items-center justify-center rounded-full text-xs font-bold text-white" style="background: {{ $company->logo_color }}">{{ $company->code }}</span>
                        <div><p class="font-semibold">{{ $company->name }}</p><p class="text-xs text-slate-500">{{ $company->areas_count }} area · {{ $company->branches_count }} cabang</p></div>
                    </div>
                    <p class="mt-3 text-sm {{ $company->director_has_access ? 'text-emerald-700' : 'text-gold-600' }}">
                        {{ $company->director_has_access ? 'Direktur PT memakai akun SMART' : 'Direktur PT tanpa akses SMART (tanda tangan basah)' }}
                    </p>
                    <div class="mt-4 flex gap-2">
                        <button class="btn btn-secondary btn-sm" @click="edit = true">Ubah</button>
                    </div>
                </div>
                <form x-show="edit" x-cloak method="POST" action="{{ route('master.companies.update', $company) }}" class="space-y-3">
                    @csrf @method('PUT')
                    <div class="grid grid-cols-[100px_1fr] gap-2"><input name="code" value="{{ $company->code }}" class="form-input" required><input name="name" value="{{ $company->name }}" class="form-input" required></div>
                    <input name="address" value="{{ $company->address }}" placeholder="Alamat" class="form-input">
                    <label class="flex items-center gap-2 text-sm"><input type="color" name="logo_color" value="{{ $company->logo_color }}" class="h-9 w-12 rounded"> Warna logo</label>
                    <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="director_has_access" value="1" @checked($company->director_has_access) class="rounded border-slate-300"> Direktur PT memakai akun SMART</label>
                    <input type="hidden" name="is_active" value="1">
                    <div class="flex gap-2"><button class="btn btn-primary btn-sm">Simpan</button><button type="button" class="btn btn-secondary btn-sm" @click="edit = false">Batal</button></div>
                </form>
            </div>
        @endforeach

        <form method="POST" action="{{ route('master.companies.store') }}" class="card space-y-3 border-dashed p-5">
            @csrf
            <h3 class="font-semibold">Tambah perusahaan</h3>
            <div class="grid grid-cols-[100px_1fr] gap-2"><input name="code" placeholder="Kode" class="form-input" required><input name="name" placeholder="Nama perusahaan" class="form-input" required></div>
            <input name="address" placeholder="Alamat" class="form-input">
            <label class="flex items-center gap-2 text-sm"><input type="color" name="logo_color" value="#2d66ab" class="h-9 w-12 rounded"> Warna logo</label>
            <label class="flex items-center gap-2 text-sm"><input type="checkbox" name="director_has_access" value="1" checked class="rounded border-slate-300"> Direktur PT memakai akun SMART</label>
            <button class="btn btn-primary btn-sm">Tambah</button>
        </form>
    </div>
</x-layouts.app>
