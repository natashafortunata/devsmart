@props(['maxWidth' => 'max-w-2xl'])
{{-- Modal yang isinya dimuat saat dibuka (dipakai bersama x-data="lazyModal"). Menampilkan animasi memuat sampai formulir siap. --}}
<div x-show="open" x-cloak x-transition.opacity class="fixed inset-0 z-50 flex items-center justify-center bg-slate-900/50 p-4" @keydown.escape.window="close()">
    <div class="max-h-[90vh] w-full {{ $maxWidth }} overflow-y-auto rounded-3xl bg-white p-6 shadow-2xl" @click.outside="if (! loading) close()" role="dialog" aria-modal="true" :aria-busy="loading">
        <div class="flex items-center justify-between gap-3">
            <h3 class="text-lg font-semibold" x-text="title"></h3>
            <button type="button" class="rounded-lg p-1 text-slate-400 hover:bg-slate-100 hover:text-slate-600" @click="close()" aria-label="Tutup">&times;</button>
        </div>

        <div x-show="loading" class="space-y-4 py-6" aria-live="polite">
            <div class="flex items-center justify-center gap-3 text-sm text-slate-500">
                <span class="spinner"></span> Memuat formulir…
            </div>
            <div class="grid animate-pulse gap-4 sm:grid-cols-2">
                @foreach (range(1, 6) as $i)
                    <div class="space-y-2"><div class="h-3 w-24 rounded bg-slate-200"></div><div class="h-10 rounded-xl bg-slate-100"></div></div>
                @endforeach
            </div>
        </div>

        <p x-show="error" x-cloak class="mt-4 rounded-xl border border-rose-200 bg-rose-50 p-3 text-sm text-rose-700" x-text="error"></p>

        <div x-ref="body" x-show="! loading" class="mt-4"></div>
    </div>
</div>
