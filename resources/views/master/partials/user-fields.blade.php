{{-- Perusahaan → Area → Cabang saling menyaring: pilih area, maka daftar cabang hanya berisi cabang di area tersebut. --}}
<div class="grid gap-4 sm:grid-cols-2" x-data="{
    company: @js((string) ($user?->company_id ?? '')),
    area: @js((string) ($user?->area_id ?? '')),
    branch: @js((string) ($user?->branch_id ?? '')),
    picked(event) { return event.target.selectedOptions[0]?.dataset ?? {}; },
    onCompany() {
        if (this.area && this.$refs.area.selectedOptions[0]?.dataset.company !== this.company) { this.area = ''; }
        if (this.branch && this.$refs.branch.selectedOptions[0]?.dataset.company !== this.company) { this.branch = ''; }
    },
    onArea(event) {
        if (this.area) { this.company = this.picked(event).company; }
        if (this.branch && this.$refs.branch.selectedOptions[0]?.dataset.area !== this.area) { this.branch = ''; }
    },
    onBranch(event) {
        if (this.branch) { this.area = this.picked(event).area; this.company = this.picked(event).company; }
    },
    showArea(companyId) { return ! this.company || this.company === companyId; },
    showBranch(areaId, companyId) { return this.area ? this.area === areaId : this.showArea(companyId); },
}">
    <div><label class="form-label">Nama lengkap</label><input name="name" value="{{ $user?->name }}" class="form-input" required></div>
    <div><label class="form-label">Jabatan (tampil di dokumen)</label><input name="position" value="{{ $user?->position }}" class="form-input"></div>
    <div><label class="form-label">Username</label><input name="username" value="{{ $user?->username }}" class="form-input" required></div>
    <div>
        <label class="form-label">Peran</label>
        <select name="role" class="form-input" required>
            @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected(($user?->roleCode() ?? '') === $value)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div>
        <label class="form-label">{{ $user ? 'Reset kata sandi (kosongkan jika tidak diubah)' : 'Kata sandi sementara' }}</label>
        <input type="password" name="password" class="form-input" @required(! $user) autocomplete="new-password">
        <p class="form-hint">Kata sandi sementara; pengguna wajib menggantinya saat login berikutnya.</p>
    </div>
    <div>
        <label class="form-label">Perusahaan</label>
        <select name="company_id" class="form-input" x-model="company" @change="onCompany()">
            <option value="">Holding / Pusat</option>
            @foreach ($companies as $company)<option value="{{ $company->id }}" @selected($user?->company_id === $company->id)>{{ $company->code }} · {{ $company->name }}</option>@endforeach
        </select>
        <p class="form-hint">Untuk Direktur PT.</p>
    </div>
    <div>
        <label class="form-label">Area</label>
        <select name="area_id" class="form-input" x-ref="area" x-model="area" @change="onArea($event)">
            <option value="">-</option>
            @foreach ($areas as $area)<option value="{{ $area->id }}" data-company="{{ $area->company_id }}" x-show="showArea('{{ $area->company_id }}')" :disabled="! showArea('{{ $area->company_id }}')" @selected($user?->area_id === $area->id)>{{ $area->company->code }} · {{ $area->name }}</option>@endforeach
        </select>
        <p class="form-hint">Untuk Area Manager dan Area Operation Manager. AOM tanpa area mencakup seluruh area perusahaannya.</p>
    </div>
    <div>
        <label class="form-label">Cabang</label>
        <select name="branch_id" class="form-input" x-ref="branch" x-model="branch" @change="onBranch($event)">
            <option value="">-</option>
            @foreach ($branches as $branch)<option value="{{ $branch->id }}" data-area="{{ $branch->area_id }}" data-company="{{ $branch->company_id }}" x-show="showBranch('{{ $branch->area_id }}', '{{ $branch->company_id }}')" :disabled="! showBranch('{{ $branch->area_id }}', '{{ $branch->company_id }}')" @selected($user?->branch_id === $branch->id)>{{ $branch->code }} · {{ $branch->name }}</option>@endforeach
        </select>
        <p class="form-hint">Untuk Teller, Penaksir, dan Kepala Cabang. Daftar cabang mengikuti area yang dipilih.</p>
    </div>
    <div>
        <label class="form-label">Urutan tanda tangan Direksi PT</label>
        <input type="number" name="signing_order" min="1" max="99" value="{{ $user?->signing_order }}" placeholder="mis. 1" class="form-input">
        <p class="form-hint">Khusus Direktur PT. Setiap Direktur PT (bukan alternatif) perusahaan ikut menandatangani pengajuan yang sampai Direktur Utama; urutan ini menentukan urutan kolomnya di lembar 1 (1 = paling atas, mis. Direktur Utama).</p>
    </div>
    <label class="flex items-center gap-2 self-end pb-3 text-sm"><input type="checkbox" name="is_alternate" value="1" @checked($user?->is_alternate) class="rounded border-slate-300"> Pejabat alternatif (mis. GM Operasional; Area Operation Manager otomatis alternatif). Direktur PT alternatif tidak ikut menandatangani, kecuali lewat delegasi.</label>

    {{-- Jabatan tambahan: satu orang merangkap dua jabatan, mis. Direktur PT GCDA sekaligus GM Operasional. --}}
    <div class="rounded-2xl border border-dashed border-slate-300 p-4 sm:col-span-2">
        <p class="text-sm font-semibold text-slate-800">Jabatan tambahan (opsional)</p>
        <p class="form-hint mt-0.5">Untuk pengguna yang merangkap jabatan. Jabatan tambahan selalu sebagai pejabat alternatif: menyetujui lewat delegasi (menu Delegasi), dan tanda tangannya memakai nama jabatan tambahan ini.</p>
        <div class="mt-3 grid gap-3 sm:grid-cols-2">
            <div>
                <label class="form-label">Peran jabatan tambahan</label>
                <select name="secondary_role" class="form-input">
                    <option value="">Tidak ada</option>
                    @foreach ($secondaryRoles as $value => $label)<option value="{{ $value }}" @selected($user?->secondary_role?->value === $value)>{{ $label }}</option>@endforeach
                </select>
            </div>
            <div>
                <label class="form-label">Nama jabatan tambahan (tampil di dokumen)</label>
                <input name="secondary_position" value="{{ $user?->secondary_position }}" placeholder="mis. GM Operasional" class="form-input">
            </div>
        </div>
    </div>

    {{-- Tanda tangan tersimpan: dipakai saat menyetujui; pengguna juga dapat mengunggahnya sendiri di Pengaturan → Tanda Tangan. --}}
    <div class="rounded-2xl border border-dashed border-slate-300 p-4 sm:col-span-2" x-data="{ preview: null }">
        <p class="text-sm font-semibold text-slate-800">Tanda tangan tersimpan</p>
        <p class="form-hint mt-0.5">Dipakai saat pengguna menyetujui pengajuan (bersama kata sandi). Pengguna juga dapat mengunggah atau menggantinya sendiri di Pengaturan → Tanda Tangan. PNG/JPG, maks. 5 MB. Kosongkan bila tidak diubah.</p>
        <div class="mt-3 grid items-center gap-3 sm:grid-cols-2">
            <div class="keep-white flex h-24 items-center justify-center rounded-xl border border-slate-200 bg-white p-2">
                <img x-show="preview" x-cloak :src="preview" class="max-h-full max-w-full" alt="Pratinjau tanda tangan baru">
                @if ($signatureImage ?? null)
                    <img x-show="! preview" src="{{ $signatureImage }}" class="max-h-full max-w-full" alt="Tanda tangan tersimpan">
                @else
                    <p x-show="! preview" class="text-xs text-amber-700">Belum ada tanda tangan tersimpan.</p>
                @endif
            </div>
            <input type="file" name="signature_file" accept="image/png,image/jpeg" @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
        </div>
    </div>
</div>
