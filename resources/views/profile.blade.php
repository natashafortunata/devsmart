@php
    use App\Http\Controllers\ProfileController;

    $tabs = [
        ProfileController::TAB_PROFILE => ['label' => 'Profil', 'route' => 'profile.edit', 'icon' => 'M15.5 7.5a3.5 3.5 0 11-7 0 3.5 3.5 0 017 0zM4.5 20a7.5 7.5 0 0115 0'],
        ProfileController::TAB_SIGNATURE => ['label' => 'Tanda Tangan', 'route' => 'profile.signature.edit', 'icon' => 'M3 17c3-6 5-9 6.5-9S10 13 11 13s2.5-4 4-4 1 5 2.5 5S21 12 21 12M3 21h18'],
        ProfileController::TAB_PASSWORD => ['label' => 'Kata Sandi', 'route' => 'profile.password.edit', 'icon' => 'M5 4h14a1 1 0 011 1v14a1 1 0 01-1 1H5a1 1 0 01-1-1V5a1 1 0 011-1zm7 4v8m-3.5-6l7 4m0-4l-7 4'],
    ];
@endphp
<x-layouts.app title="Pengaturan" subtitle="Kelola profil dan pengaturan akun Anda">
    @if ($user->must_change_password)
        <div class="mb-6 rounded-2xl border border-amber-300 bg-amber-50 p-4 text-sm text-amber-800">
            <p class="font-semibold">Ganti kata sandi sementara</p>
            <p class="mt-1">Akun Anda masih memakai kata sandi sementara dari Admin. Ganti kata sandi terlebih dahulu sebelum memakai menu lain.</p>
            @if ($tab !== ProfileController::TAB_PASSWORD)
                <a href="{{ route('profile.password.edit') }}" class="mt-2 inline-block font-semibold text-brand-700 hover:underline">Ubah kata sandi</a>
            @endif
        </div>
    @endif

    <div class="grid grid-cols-1 gap-6 lg:grid-cols-[14rem_minmax(0,1fr)] lg:gap-10">
        {{-- Menu pengaturan --}}
        <nav class="flex gap-1 overflow-x-auto lg:flex-col" aria-label="Menu pengaturan">
            @foreach ($tabs as $key => $item)
                <a href="{{ route($item['route']) }}" @if ($tab === $key) aria-current="page" @endif
                   class="flex shrink-0 items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-medium transition {{ $tab === $key ? 'bg-white text-slate-900 shadow-sm ring-1 ring-slate-200' : 'text-slate-600 hover:bg-white/70 hover:text-slate-900' }}">
                    <svg class="h-5 w-5 shrink-0 {{ $tab === $key ? 'text-brand-600' : 'text-slate-400' }}" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="{{ $item['icon'] }}"/></svg>
                    {{ $item['label'] }}
                </a>
            @endforeach
        </nav>

        <div class="max-w-2xl space-y-6">
            @if ($tab === ProfileController::TAB_PROFILE)
                {{-- Informasi profil --}}
                <section class="card p-6">
                    <div class="flex items-center gap-4">
                        <span class="flex h-14 w-14 shrink-0 items-center justify-center rounded-full bg-brand-100 text-lg font-bold text-brand-700">{{ $user->initials() }}</span>
                        <div class="min-w-0">
                            <h2 class="text-base font-semibold text-slate-900">Informasi profil</h2>
                            <p class="text-sm text-slate-500">Perbarui nama Anda. Nama tersimpan ke data pengguna (Master Pengguna).</p>
                        </div>
                    </div>

                    <form method="POST" action="{{ route('profile.update') }}" class="mt-6 space-y-5">
                        @csrf @method('PUT')
                        <div>
                            <label for="name" class="form-label">Nama<span class="text-rose-500">*</span></label>
                            <input id="name" name="name" value="{{ old('name', $user->name) }}" maxlength="255" autocomplete="name" required class="form-input">
                            @error('name')<p class="form-error">{{ $message }}</p>@enderror
                            <p class="form-hint">Tampil di menu, Master Pengguna, notifikasi, dan kolom tanda tangan pengajuan. Gambar tanda tangan diatur di menu Tanda Tangan.</p>
                        </div>
                        <div>
                            <label for="username" class="form-label">Username</label>
                            <input id="username" value="{{ $user->username }}" class="form-input" disabled>
                            <p class="form-hint">Username dipakai untuk masuk dan hanya dapat diubah Admin.</p>
                        </div>
                        <dl class="grid gap-x-6 gap-y-3 rounded-2xl bg-slate-50 p-4 text-sm sm:grid-cols-2">
                            @foreach (['Peran' => $user->roleLabel(), 'Jabatan' => $user->positionLabel(), 'Perusahaan' => $user->company?->name ?? 'Holding / Pusat', 'Area' => $user->area?->name ?? '-', 'Cabang' => $user->branch?->name ?? '-'] as $label => $value)
                                <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="font-medium text-slate-800">{{ $value }}</dd></div>
                            @endforeach
                        </dl>
                        <button class="btn btn-primary">Simpan</button>
                    </form>
                </section>
            @elseif ($tab === ProfileController::TAB_SIGNATURE)
                {{-- Tanda tangan tersimpan --}}
                <form method="POST" action="{{ route('profile.signature') }}" enctype="multipart/form-data" class="card space-y-5 p-6" x-data="{ preview: null }">
                    @csrf
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Tanda tangan</h2>
                        <p class="mt-1 text-sm text-slate-500">Dipakai setiap kali Anda menyetujui pengajuan (bersama kata sandi). Pengaju juga dapat memakainya, atau tetap menggambar tanda tangan saat mengajukan. Dokumen yang sudah ditandatangani tidak berubah bila tanda tangan ini diganti.</p>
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
                        <label class="form-label" for="signature_file">{{ $signatureImage ? 'Ganti tanda tangan' : 'Unggah tanda tangan' }}</label>
                        <input id="signature_file" type="file" name="signature_file" accept="image/png,image/jpeg" required @change="preview = $event.target.files[0] ? URL.createObjectURL($event.target.files[0]) : null" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                        <p class="form-hint">Hasil scan/foto tanda tangan di kertas putih (PNG/JPG, maks. 5 MB). PNG dengan latar transparan paling rapi.</p>
                        @error('signature_file')<p class="form-error">{{ $message }}</p>@enderror
                    </div>
                    <button class="btn btn-primary">Simpan tanda tangan</button>
                </form>
            @else
                {{-- Ubah kata sandi --}}
                <form id="ubah-kata-sandi" method="POST" action="{{ route('profile.password') }}" class="card space-y-5 p-6 {{ $user->must_change_password ? 'ring-2 ring-amber-300' : '' }}"
                      x-data="passwordForm(@js($personalWords), {{ \App\Rules\StrongPassword::MIN_LENGTH }})" @submit="submit($event)">
                    @csrf @method('PUT')
                    <div>
                        <h2 class="text-base font-semibold text-slate-900">Ubah kata sandi</h2>
                        <p class="mt-1 text-sm text-slate-500">
                            Pakai kata sandi yang kuat dan tidak dipakai di aplikasi lain.
                            @if ($user->password_changed_at) Terakhir diubah {{ tanggal($user->password_changed_at) }}. @endif
                        </p>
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
            @endif
        </div>
    </div>
</x-layouts.app>
