@props(['action', 'title', 'button', 'buttonClass' => 'btn btn-primary', 'description' => null, 'allowDraw' => false])
{{-- Tanda tangan memakai tanda tangan tersimpan di profil, lalu dikonfirmasi kata sandi.
     Menggambar di layar hanya tersedia untuk pengaju (allowDraw). --}}
@php
    $storedSignature = app(\App\Services\SignatureService::class)->userSignatureDataUri(auth()->user());
    $canSign = $allowDraw || $storedSignature !== null;
@endphp
<div x-data="signatureForm(@js($storedSignature !== null ? 'stored' : 'draw'))" {{ $attributes }}>
    <button type="button" class="{{ $buttonClass }}" @click="show()">{{ $button }}</button>

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-0 sm:items-center sm:p-4" @keydown.escape.window="open = false">
        <div x-show="open" x-transition class="max-h-[95vh] w-full overflow-y-auto rounded-t-3xl bg-white shadow-2xl sm:max-w-lg sm:rounded-3xl" @click.outside="open = false">
            <form method="POST" action="{{ $action }}" @submit="submit($event)">
                @csrf
                <input type="hidden" name="signature_source" :value="mode">
                <input type="hidden" name="signature_data" x-ref="signatureData">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h3 class="text-lg font-semibold text-slate-900">{{ $title }}</h3>
                    @if ($description)<p class="mt-1 text-sm text-slate-500">{{ $description }}</p>@endif
                </div>
                <div class="space-y-5 px-6 py-5">
                    {{ $slot }}

                    <div>
                        <div class="mb-2 flex items-center justify-between">
                            <span class="form-label mb-0">Tanda tangan</span>
                            @if ($allowDraw && $storedSignature)
                                <div class="flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                                    <button type="button" @click="mode = 'stored'" :class="mode === 'stored' ? 'bg-white shadow text-brand-700' : 'text-slate-500'" class="rounded-lg px-3 py-1">Tersimpan</button>
                                    <button type="button" @click="mode = 'draw'; $nextTick(() => initPad())" :class="mode === 'draw' ? 'bg-white shadow text-brand-700' : 'text-slate-500'" class="rounded-lg px-3 py-1">Gambar</button>
                                </div>
                            @endif
                        </div>
                        @if ($storedSignature)
                            <div x-show="mode === 'stored'">
                                <div class="keep-white flex h-36 items-center justify-center rounded-2xl border border-slate-200 bg-white p-3">
                                    <img src="{{ $storedSignature }}" class="max-h-full max-w-full" alt="Tanda tangan tersimpan">
                                </div>
                                <p class="form-hint">Tanda tangan tersimpan di profil Anda. Untuk menggantinya, buka Pengaturan → Tanda Tangan.</p>
                            </div>
                        @elseif (! $allowDraw)
                            <div class="rounded-2xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-800">
                                {{ \App\Services\SignatureService::missingStoredSignatureMessage() }}
                                <a href="{{ route('profile.signature.edit') }}" class="mt-2 block font-semibold text-brand-700 hover:underline">Buka menu Tanda Tangan</a>
                            </div>
                        @endif
                        @if ($allowDraw)
                            <div x-show="mode === 'draw'" @if ($storedSignature) x-cloak @endif>
                                <div class="keep-white relative rounded-2xl border-2 border-dashed border-slate-300 bg-white">
                                    <canvas x-ref="canvas" class="h-44 w-full touch-none rounded-2xl"></canvas>
                                    <p x-show="empty" class="pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-slate-400">Gambar tanda tangan di sini (jari, stylus, atau mouse)</p>
                                </div>
                                <button type="button" @click="clear()" class="mt-2 text-xs font-semibold text-brand-600 hover:underline">Ulangi</button>
                            </div>
                        @endif
                    </div>

                    @if ($canSign)
                        <div>
                            <label class="form-label">Kata sandi akun SMART</label>
                            <input type="password" name="password" class="form-input" required autocomplete="current-password">
                            <p class="form-hint">Akun dikunci setelah 3 kali salah kata sandi berturut-turut.</p>
                        </div>
                    @endif
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button" class="btn btn-secondary" @click="open = false">Batal</button>
                    <button class="{{ $buttonClass }}" @disabled(! $canSign)>{{ $button }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
