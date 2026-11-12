<div class="grid gap-4 sm:grid-cols-2">
    <div><label class="form-label">Nama lengkap</label><input name="name" value="{{ $user?->name }}" class="form-input" required></div>
    <div><label class="form-label">Jabatan (tampil di dokumen)</label><input name="position" value="{{ $user?->position }}" class="form-input"></div>
    <div><label class="form-label">Username</label><input name="username" value="{{ $user?->username }}" class="form-input" required></div>
    <div><label class="form-label">Email</label><input type="email" name="email" value="{{ $user?->email }}" class="form-input" required></div>
    <div>
        <label class="form-label">Peran</label>
        <select name="role" class="form-input" required>
            @foreach ($roles as $value => $label)<option value="{{ $value }}" @selected($user?->role?->value === $value)>{{ $label }}</option>@endforeach
        </select>
    </div>
    <div><label class="form-label">Kata sandi {{ $user ? '(kosongkan jika tidak diubah)' : '' }}</label><input type="password" name="password" class="form-input" @required(! $user) autocomplete="new-password"></div>
    <div>
        <label class="form-label">Perusahaan</label>
        <select name="company_id" class="form-input">
            <option value="">Holding / Pusat</option>
            @foreach ($companies as $company)<option value="{{ $company->id }}" @selected($user?->company_id === $company->id)>{{ $company->code }} · {{ $company->name }}</option>@endforeach
        </select>
        <p class="form-hint">Untuk Direktur PT.</p>
    </div>
    <div>
        <label class="form-label">Area</label>
        <select name="area_id" class="form-input">
            <option value="">-</option>
            @foreach ($areas as $area)<option value="{{ $area->id }}" @selected($user?->area_id === $area->id)>{{ $area->company->code }} · {{ $area->name }}</option>@endforeach
        </select>
        <p class="form-hint">Untuk Area Manager dan Area Operation Manager. AOM tanpa area mencakup seluruh area perusahaannya.</p>
    </div>
    <div>
        <label class="form-label">Cabang</label>
        <select name="branch_id" class="form-input">
            <option value="">-</option>
            @foreach ($branches as $branch)<option value="{{ $branch->id }}" @selected($user?->branch_id === $branch->id)>{{ $branch->company->code }} · {{ $branch->name }}</option>@endforeach
        </select>
        <p class="form-hint">Untuk Teller dan Kepala Cabang.</p>
    </div>
    <label class="flex items-center gap-2 self-end pb-3 text-sm"><input type="checkbox" name="is_alternate" value="1" @checked($user?->is_alternate) class="rounded border-slate-300"> Pejabat alternatif (mis. GM Operasional, Direktur GCDA 2; Area Operation Manager otomatis alternatif)</label>
</div>
