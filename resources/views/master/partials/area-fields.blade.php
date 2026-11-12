<div>
    <label class="form-label">Perusahaan</label>
    <select name="company_id" class="form-input" required>
        @foreach ($companies as $company)<option value="{{ $company->id }}" @selected($area?->company_id === $company->id)>{{ $company->code }} · {{ $company->name }}</option>@endforeach
    </select>
</div>
<div class="grid grid-cols-[120px_1fr] gap-3">
    <div><label class="form-label">Kode area</label><input name="code" value="{{ $area?->code }}" class="form-input" placeholder="mis. 020"></div>
    <div><label class="form-label">Nama area</label><input name="name" value="{{ $area?->name }}" class="form-input" required></div>
</div>
