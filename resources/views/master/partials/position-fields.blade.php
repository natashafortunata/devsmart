<div class="grid gap-3 sm:grid-cols-[1fr_140px]">
    <div><label class="form-label">Nama jabatan</label><input name="name" value="{{ $position?->name }}" class="form-input" placeholder="mis. Area Manager" required></div>
    <div><label class="form-label">Urutan wewenang</label><input type="number" min="0" max="20" name="rank" value="{{ $position?->rank ?? 1 }}" class="form-input" required></div>
</div>
<div>
    <span class="form-label">Penyetuju pada jabatan ini</span>
    <div class="flex flex-wrap gap-3">
        @foreach (\App\Models\ApprovalPosition::approverRoleOptions() as $value => $label)
            <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-white px-3 py-2 text-sm">
                <input type="checkbox" name="roles[]" value="{{ $value }}" @checked(in_array($value, $position?->roles ?? [], true)) class="rounded border-slate-300 text-brand-600"> {{ $label }}
            </label>
        @endforeach
    </div>
    <p class="form-hint">Kosongkan untuk jabatan normal (urutan 0). Dua penyetuju pada satu jabatan menyetujui sesuai urutan rute (Direktur Utama &amp; Direktur Keuangan bersamaan).</p>
</div>
