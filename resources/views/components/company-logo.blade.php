@props(['company'])
@if ($company->logo_path)
    <img src="{{ $company->logoUrl() }}" alt="Logo {{ $company->code }}" {{ $attributes->merge(['class' => 'keep-white shrink-0 rounded-xl border border-slate-200 bg-white object-contain p-1']) }}>
@else
    <span {{ $attributes->merge(['class' => 'flex shrink-0 items-center justify-center rounded-full text-xs font-bold text-white']) }} style="background: {{ $company->logo_color }}">{{ $company->code }}</span>
@endif
