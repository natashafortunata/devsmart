{{--
    Popup pengisian Nomor SBG. Cukup satu per halaman; dibuka oleh <x-sbg-trigger> lewat event "open-sbg".
    Bila validasi gagal, popup terbuka kembali untuk pengajuan yang sama beserta pesan kesalahannya.
--}}
@php
    $reopen = $errors->has('sbg_number') && old('sbg_action')
        ? ['action' => old('sbg_action'), 'number' => old('sbg_label'), 'current' => old('sbg_number'), 'detail' => old('sbg_detail')]
        : null;
@endphp
<div x-data="{
        open: false,
        action: '',
        number: '',
        current: '',
        detail: '',
        show(data) {
            Object.assign(this, { action: data.action, number: data.number, current: data.current ?? '', detail: data.detail ?? '' });
            this.open = true;
            this.$nextTick(() => this.$refs.input.focus());
        },
    }"
     x-init="@if ($reopen) show(@js($reopen)) @endif"
     @open-sbg.window="show($event.detail)"
     @keydown.escape.window="open = false">
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 sm:items-center sm:p-4">
        <div x-show="open" x-transition role="dialog" aria-modal="true" aria-labelledby="sbg-modal-title"
             class="w-full rounded-t-3xl bg-white shadow-2xl sm:max-w-md sm:rounded-3xl" @click.outside="open = false">
            <form method="POST" :action="action">
                @csrf
                @method('PUT')
                <input type="hidden" name="sbg_action" :value="action">
                <input type="hidden" name="sbg_label" :value="number">
                <input type="hidden" name="sbg_detail" :value="detail">
                <div class="border-b border-slate-100 px-6 py-4">
                    <h3 id="sbg-modal-title" class="text-lg font-semibold text-slate-900">Isi Nomor SBG</h3>
                    <p class="mt-1 text-sm text-slate-500">Pengajuan <span class="font-semibold text-slate-700" x-text="number"></span>. Isi setelah transaksi diinput ke core system.</p>
                </div>
                <div class="px-6 py-5">
                    <label for="sbg-modal-input" class="form-label">Nomor SBG</label>
                    <input id="sbg-modal-input" x-ref="input" name="sbg_number" x-model="current" maxlength="100" required
                           placeholder="Masukkan nomor SBG" autocomplete="off" class="form-input font-mono">
                    @error('sbg_number')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    <a x-show="detail" :href="detail" class="mt-3 inline-block text-sm font-medium text-brand-700 hover:underline">Lihat detail pengajuan →</a>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4 sm:rounded-b-3xl">
                    <button type="button" class="btn btn-secondary" @click="open = false">Batal</button>
                    <button class="btn btn-primary">Simpan</button>
                </div>
            </form>
        </div>
    </div>
</div>
