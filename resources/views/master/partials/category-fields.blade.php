<div class="grid gap-4 sm:grid-cols-4">
    <div>
        <label class="form-label">No. urut</label>
        <input type="number" name="sort_order" value="{{ $category?->sort_order ?? $nextOrder }}" min="1" max="999" class="form-input" required>
    </div>
    <div class="sm:col-span-3">
        <label class="form-label">Nama kategori</label>
        <input name="name" value="{{ $category?->name }}" class="form-input" placeholder="mis. Perhiasan produk Hartadinata" required>
    </div>
</div>
<label class="flex items-center gap-2 text-sm"><input type="checkbox" name="requires_karat" value="1" @checked($category?->requires_karat) class="rounded border-slate-300"> Wajib isi karat (perhiasan non produk Hartadinata)</label>
