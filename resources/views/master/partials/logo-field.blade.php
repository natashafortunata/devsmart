<div x-data="{ preview: @js($company?->logoUrl()) }" class="rounded-xl border border-slate-200 p-3">
    <span class="form-label">Logo perusahaan</span>
    <div class="flex items-center gap-3">
        <span class="flex h-14 w-14 shrink-0 items-center justify-center overflow-hidden rounded-xl border border-slate-200 bg-slate-50">
            <img x-show="preview" :src="preview" alt="Pratinjau logo" class="h-full w-full object-contain">
            <span x-show="!preview" class="text-[10px] text-slate-400">Belum ada</span>
        </span>
        <input type="file" name="logo" accept=".png,.jpg,.jpeg,image/png,image/jpeg"
               @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : preview"
               class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
    </div>
    <p class="form-hint">PNG, JPG, atau JPEG, maks. 2 MB. Dipakai pada kop PDF dan tampilan aplikasi.</p>
    @if ($company?->logo_path)
        <label class="mt-2 flex items-center gap-2 text-xs text-rose-600"><input type="checkbox" name="remove_logo" value="1" class="rounded border-slate-300"> Hapus logo</label>
    @endif
    <label class="mt-2 flex items-center gap-2 text-xs text-slate-600"><input type="color" name="logo_color" value="{{ $company?->logo_color ?? '#2d66ab' }}" class="h-7 w-10 rounded"> Warna cadangan jika logo belum ada</label>
</div>
