<x-layouts.app title="Pengaturan Sistem" subtitle="Pengaturan yang berlaku untuk seluruh pengguna SMART">
<div class="max-w-2xl space-y-5">
    <form method="POST" action="{{ route('master.settings.update') }}" class="card overflow-hidden">
        @csrf @method('PUT')
        <div class="border-b border-slate-100 px-5 py-4">
            <h2 class="font-semibold text-slate-900">Batas waktu sesi idle</h2>
            <p class="text-xs text-slate-500">Pengguna yang tidak beraktivitas (tidak menggerakkan mouse, mengetik, menyentuh layar, atau menggulir) selama durasi ini otomatis keluar dari menu mana pun dan kembali ke halaman login.</p>
        </div>
        <div class="space-y-4 p-5">
            <div>
                <label for="idle_timeout_minutes" class="form-label">Durasi idle sebelum keluar otomatis</label>
                <div class="mt-1 flex items-center gap-2">
                    <input id="idle_timeout_minutes" name="idle_timeout_minutes" type="number" inputmode="numeric" min="{{ $minIdleTimeoutMinutes }}" max="{{ $maxIdleTimeoutMinutes }}" step="1"
                           value="{{ old('idle_timeout_minutes', $idleTimeoutMinutes) }}" class="form-input w-28" required>
                    <span class="text-sm text-slate-600">menit</span>
                </div>
                @error('idle_timeout_minutes')<p class="form-error">{{ $message }}</p>@enderror
                <p class="form-hint">Antara {{ $minIdleTimeoutMinutes }} dan {{ $maxIdleTimeoutMinutes }} menit (batas atas mengikuti umur sesi server). Bawaan {{ $defaultIdleTimeoutMinutes }} menit.</p>
            </div>
            <ul class="list-disc space-y-1 pl-5 text-xs text-slate-500">
                <li>Peringatan dengan hitung mundur muncul sebelum waktu habis; pengguna cukup menggerakkan mouse atau menekan <span class="font-semibold">Tetap masuk</span> untuk melanjutkan.</li>
                <li>Aktivitas di salah satu tab SMART menjaga semua tab yang terbuka di browser yang sama.</li>
                <li>Bila browser tertidur (mis. laptop ditutup), server tetap mengeluarkan pengguna pada permintaan berikutnya (kelonggaran {{ $graceSeconds }} detik).</li>
                <li>Isian formulir yang belum disimpan akan hilang saat keluar otomatis.</li>
                <li>Keluar otomatis tercatat di Log Audit sebagai LOGOUT.</li>
            </ul>
        </div>
        <div class="flex justify-end border-t border-slate-100 bg-slate-50 px-5 py-3">
            <button class="btn btn-primary btn-sm">Simpan pengaturan</button>
        </div>
    </form>
</div>
</x-layouts.app>
