@props(['action', 'title', 'button', 'buttonClass' => 'btn btn-primary', 'description' => null])
{{-- Tanda tangan dibuat setiap kali menandatangani: digambar di layar atau diunggah, lalu dikonfirmasi kata sandi. --}}
<div x-data="signatureForm()" {{ $attributes }}>
    <button type="button" class="{{ $buttonClass }}" @click="show()">{{ $button }}</button>

    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 p-0 sm:items-center sm:p-4" @keydown.escape.window="open = false">
        <div x-show="open" x-transition class="max-h-[95vh] w-full overflow-y-auto rounded-t-3xl bg-white shadow-2xl sm:max-w-lg sm:rounded-3xl" @click.outside="open = false">
            <form method="POST" action="{{ $action }}" enctype="multipart/form-data" @submit="submit($event)">
                @csrf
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
                            <div class="flex rounded-xl bg-slate-100 p-1 text-xs font-semibold">
                                <button type="button" @click="mode = 'draw'; $nextTick(() => initPad())" :class="mode === 'draw' ? 'bg-white shadow text-brand-700' : 'text-slate-500'" class="rounded-lg px-3 py-1">Gambar</button>
                                <button type="button" @click="mode = 'upload'" :class="mode === 'upload' ? 'bg-white shadow text-brand-700' : 'text-slate-500'" class="rounded-lg px-3 py-1">Unggah gambar</button>
                            </div>
                        </div>
                        <div x-show="mode === 'draw'">
                            <div class="keep-white relative rounded-2xl border-2 border-dashed border-slate-300 bg-white">
                                <canvas x-ref="canvas" class="h-44 w-full touch-none rounded-2xl"></canvas>
                                <p x-show="empty" class="pointer-events-none absolute inset-0 flex items-center justify-center text-sm text-slate-400">Gambar tanda tangan di sini (jari, stylus, atau mouse)</p>
                            </div>
                            <button type="button" @click="clear()" class="mt-2 text-xs font-semibold text-brand-600 hover:underline">Ulangi</button>
                        </div>
                        <div x-show="mode === 'upload'" x-cloak>
                            <input type="file" name="signature_file" accept="image/png,image/jpeg" @change="pickFile($event)" :disabled="mode !== 'upload'" class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                            <p class="form-hint">Hasil scan/foto tanda tangan (JPG/PNG). Tanda tangan tidak disimpan di profil.</p>
                            <img x-show="preview" :src="preview" class="mt-3 max-h-32 rounded-xl border border-slate-200 p-2" alt="Pratinjau tanda tangan">
                        </div>
                    </div>

                    <div>
                        <label class="form-label">Kata sandi akun SMART</label>
                        <input type="password" name="password" class="form-input" required autocomplete="current-password">
                        <p class="form-hint">Akun dikunci setelah 3 kali salah kata sandi berturut-turut.</p>
                    </div>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button" class="btn btn-secondary" @click="open = false">Batal</button>
                    <button class="{{ $buttonClass }}">{{ $button }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
