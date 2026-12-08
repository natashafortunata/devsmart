<x-layouts.app title="Profil">
    @if ($user->must_change_password)
        <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">
            <p class="font-semibold">Ganti kata sandi sementara</p>
            <p class="mt-1">Akun Anda masih memakai kata sandi sementara dari Admin. Ganti kata sandi terlebih dahulu sebelum memakai menu lain.</p>
            <a href="#ubah-kata-sandi" class="mt-2 inline-block font-semibold text-brand-700 hover:underline">Ubah kata sandi</a>
        </div>
    @endif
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
                <p class="form-hint">Hasil scan/foto tanda tangan di kertas putih (PNG/JPG, maks. 5 MB). PNG dengan latar transparan paling rapi.</p>
                @error('signature_file')<p class="form-error">{{ $message }}</p>@enderror
            </div>
            <button class="btn btn-primary">Simpan tanda tangan</button>
        </form>
        <form id="ubah-kata-sandi" method="POST" action="{{ route('profile.password') }}" class="card space-y-4 p-6 {{ $user->must_change_password ? 'ring-2 ring-amber-300' : '' }}"
              x-data="passwordForm(@js($personalWords), {{ \App\Rules\StrongPassword::MIN_LENGTH }})" @submit="submit($event)">
            @csrf @method('PUT')
            <div>
                <h2 class="font-semibold">Ubah kata sandi</h2>
                @if ($user->password_changed_at)
                    <p class="form-hint mt-1">Terakhir diubah {{ tanggal($user->password_changed_at) }}.</p>
                @endif
            </div>
            <x-password-input name="current_password" field="current" label="Kata sandi saat ini" autocomplete="current-password" />
            <x-password-input name="password" field="password" label="Kata sandi baru">
                <div x-show="strength" x-cloak class="mt-2">
                    <div class="flex gap-1">
                        @foreach ([1, 2, 3] as $level)
                            <span class="h-1.5 flex-1 rounded-full" :class="strength && strength.level >= {{ $level }} ? strength.bar : 'bg-slate-200'"></span>
                        @endforeach
                    </div>
                    <p class="mt-1 text-xs">Kekuatan kata sandi: <span class="font-semibold" :class="strength?.text" x-text="strength?.label"></span></p>
                </div>
            </x-password-input>
            <x-password-input name="password_confirmation" field="confirmation" label="Ulangi kata sandi baru" @blur="touchedConfirmation = true">
                <p x-show="touchedConfirmation && confirmation !== '' && confirmation !== password" x-cloak class="form-error">Konfirmasi kata sandi belum sama dengan kata sandi baru.</p>
            </x-password-input>
            <ul class="space-y-1 rounded-2xl bg-slate-50 p-3 text-xs">
                <template x-for="check in checks" :key="check.key">
                    <li class="flex items-center gap-2" :class="check.ok ? 'text-emerald-700' : 'text-slate-500'">
                        <span class="flex h-4 w-4 items-center justify-center rounded-full text-[10px] font-bold" :class="check.ok ? 'bg-emerald-100' : 'bg-slate-200'" x-text="check.ok ? '✓' : '•'"></span>
                        <span x-text="check.label"></span>
                    </li>
                </template>
            </ul>
            <button class="btn btn-primary" :disabled="! valid">Simpan kata sandi</button>
        </form>
    </div>
</x-layouts.app>
