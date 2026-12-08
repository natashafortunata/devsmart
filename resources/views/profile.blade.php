<x-layouts.app title="Profil">
    <div class="grid gap-6 lg:grid-cols-2">
        <div class="card p-6">
            <div class="flex items-center gap-4">
                <span class="flex h-14 w-14 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-700">{{ $user->initials() }}</span>
                <div>
                    <p class="text-lg font-semibold">{{ $user->name }}</p>
                    <p class="text-sm text-slate-500">{{ $user->positionLabel() }}</p>
                </div>
            </div>
            <dl class="mt-6 space-y-3 text-sm">
                @foreach (['Username' => $user->username, 'Peran' => $user->role->label(), 'Perusahaan' => $user->company?->name ?? 'Holding / Pusat', 'Area' => $user->area?->name ?? '-', 'Cabang' => $user->branch?->name ?? '-'] as $label => $value)
                    <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-500">{{ $label }}</dt><dd class="text-right font-medium">{{ $value }}</dd></div>
                @endforeach
            </dl>
        </div>
        <form method="POST" action="{{ route('profile.signature') }}" enctype="multipart/form-data" class="card space-y-4 p-6" x-data="{ preview: null }">
            @csrf
            <div>
                <h2 class="font-semibold">Tanda tangan tersimpan</h2>
                <p class="form-hint mt-1">Dipakai setiap kali Anda menyetujui pengajuan (bersama kata sandi). Pengaju juga dapat memakainya, atau tetap menggambar tanda tangan saat mengajukan. Dokumen yang sudah ditandatangani tidak berubah bila tanda tangan ini diganti.</p>
            </div>
            <div class="keep-white flex h-36 items-center justify-center rounded-2xl border-2 border-dashed border-slate-300 bg-white p-3">
                <img x-show="preview" x-cloak :src="preview" class="max-h-full max-w-full" alt="Pratinjau tanda tangan baru">
                @if ($signatureImage)
                    <img x-show="! preview" src="{{ $signatureImage }}" class="max-h-full max-w-full" alt="Tanda tangan tersimpan">
                @else
                    <p x-show="! preview" class="text-sm text-amber-700">Belum ada tanda tangan tersimpan.</p>
                @endif
            </div>
            <div>
                <label class="form-label">{{ $signatureImage ? 'Ganti tanda tangan' : 'Unggah tanda tangan' }}</label>
                <input type="file" name="signature_file" accept="image/png,image/jpeg" required @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                <p class="form-hint">Hasil scan/foto tanda tangan di kertas putih (PNG/JPG, maks. 2 MB). PNG dengan latar transparan paling rapi.</p>
                @error('signature_file')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-primary">Simpan tanda tangan</button>
        </form>
        <form method="POST" action="{{ route('profile.password') }}" class="card space-y-4 p-6">
            @csrf @method('PUT')
            <h2 class="font-semibold">Ubah kata sandi</h2>
            <div><label class="form-label">Kata sandi saat ini</label><input type="password" name="current_password" class="form-input" required></div>
            <div><label class="form-label">Kata sandi baru</label><input type="password" name="password" class="form-input" required><p class="form-hint">Minimal 8 karakter.</p></div>
            <div><label class="form-label">Ulangi kata sandi baru</label><input type="password" name="password_confirmation" class="form-input" required></div>
            <button class="btn btn-primary">Simpan kata sandi</button>
        </form>
    </div>
</x-layouts.app>
