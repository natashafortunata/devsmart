<div class="grid gap-4 sm:grid-cols-3">
    <div>
        <label class="form-label">Kode produk</label>
        <input name="code" value="{{ $product?->code }}" class="form-input uppercase" placeholder="mis. REG" maxlength="20" required>
    </div>
    <div class="sm:col-span-2">
        <label class="form-label">Nama produk</label>
        <input name="name" value="{{ $product?->name }}" class="form-input" placeholder="mis. Gadai Reguler" required>
    </div>
</div>
