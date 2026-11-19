@props(['name', 'value' => null, 'required' => false, 'id' => null])
@php
    $raw = $value === null || $value === '' ? '' : (string) (int) round((float) $value);
@endphp
{{-- Input rupiah dengan pemisah ribuan saat diketik (mis. 41.160.000); nilai yang dikirim tetap angka tanpa titik. --}}
<div class="relative" x-data="rupiahInput(@js($raw))" @rupiah-set.window="if ($event.detail.name === @js($name)) { raw = $event.detail.value; }">
    <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-sm text-slate-500">Rp</span>
    <input type="text" inputmode="numeric" autocomplete="off" id="{{ $id ?? $name }}" :value="display" @input="update($event)"
           {{ $attributes->merge(['class' => 'form-input pl-10']) }} @required($required)>
    <input type="hidden" name="{{ $name }}" :value="raw">
</div>
