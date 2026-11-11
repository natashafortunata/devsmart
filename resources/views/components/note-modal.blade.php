@props(['action', 'title', 'button', 'buttonClass' => 'btn btn-secondary', 'label' => 'Catatan', 'description' => null])
<div x-data="{ open: false }">
    <button type="button" class="{{ $buttonClass }}" @click="open = true">{{ $button }}</button>
    <div x-show="open" x-cloak class="fixed inset-0 z-50 flex items-end justify-center bg-slate-900/50 sm:items-center sm:p-4" @keydown.escape.window="open = false">
        <div x-show="open" x-transition class="w-full rounded-t-3xl bg-white shadow-2xl sm:max-w-lg sm:rounded-3xl" @click.outside="open = false">
            <form method="POST" action="{{ $action }}">
                @csrf
                <div class="border-b border-slate-100 px-6 py-4">
                    <h3 class="text-lg font-semibold text-slate-900">{{ $title }}</h3>
                    @if ($description)<p class="mt-1 text-sm text-slate-500">{{ $description }}</p>@endif
                </div>
                <div class="px-6 py-5">
                    <label class="form-label">{{ $label }}</label>
                    <textarea name="note" rows="4" class="form-input" required></textarea>
                </div>
                <div class="flex justify-end gap-3 border-t border-slate-100 bg-slate-50 px-6 py-4">
                    <button type="button" class="btn btn-secondary" @click="open = false">Batal</button>
                    <button class="{{ $buttonClass }}">{{ $button }}</button>
                </div>
            </form>
        </div>
    </div>
</div>
