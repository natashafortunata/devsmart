@props(['name', 'field', 'label', 'autocomplete' => 'new-password'])
{{-- Isian kata sandi dengan tombol tampil/sembunyikan; dipakai di dalam komponen Alpine passwordForm. --}}
<div>
    <label class="form-label" for="{{ $name }}">{{ $label }}</label>
    <div class="relative">
        <input id="{{ $name }}" name="{{ $name }}" x-model="{{ $field }}" :type="show.{{ $field }} ? 'text' : 'password'"
               autocomplete="{{ $autocomplete }}" required {{ $attributes->merge(['class' => 'form-input pr-11']) }}>
        <button type="button" @click="show.{{ $field }} = ! show.{{ $field }}" class="absolute inset-y-0 right-0 flex w-11 items-center justify-center text-slate-400 hover:text-brand-600"
                :aria-label="show.{{ $field }} ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'" :title="show.{{ $field }} ? 'Sembunyikan kata sandi' : 'Tampilkan kata sandi'">
            <svg x-show="! show.{{ $field }}" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
            <svg x-show="show.{{ $field }}" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 6.1A9.8 9.8 0 0112 6c6 0 9.5 6 9.5 6a17 17 0 01-3.2 3.9M6.6 7.6A17 17 0 002.5 12s3.5 6 9.5 6a9.6 9.6 0 004.2-.9M9.9 9.9a3 3 0 004.2 4.2"/></svg>
        </button>
    </div>
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
    {{ $slot }}
</div>
