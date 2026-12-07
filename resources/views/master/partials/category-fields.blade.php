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
<label class="flex items-start gap-2 text-sm">
    <input type="checkbox" name="is_precious_metal" value="1" @checked($category?->is_precious_metal) class="mt-0.5 rounded border-slate-300">
    <span>Logam mulia (LM): karatase tetap {{ \App\Models\CollateralCategory::PRECIOUS_METAL_KARAT }} karat dan tidak dapat diubah di formulir pengajuan</span>
</label>
