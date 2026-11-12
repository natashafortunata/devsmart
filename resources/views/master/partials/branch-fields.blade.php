<div>
    <label class="form-label">Area</label>
    <select name="area_id" class="form-input" required>
        @foreach ($areas as $area)<option value="{{ $area->id }}" @selected($branch?->area_id === $area->id)>{{ $area->company->code }} · {{ $area->name }}{{ $area->code ? ' ('.$area->code.')' : '' }}</option>@endforeach
    </select>
    <p class="form-hint">Perusahaan cabang mengikuti area yang dipilih.</p>
</div>
<div class="grid grid-cols-[140px_1fr] gap-3">
    <div><label class="form-label">Kode cabang</label><input name="code" value="{{ $branch?->code }}" class="form-input" placeholder="mis. C01011" required></div>
    <div><label class="form-label">Nama cabang</label><input name="name" value="{{ $branch?->name }}" class="form-input" placeholder="mis. Cabang Jeneponto" required></div>
</div>
<div><label class="form-label">Alamat</label><input name="address" value="{{ $branch?->address }}" class="form-input"></div>
