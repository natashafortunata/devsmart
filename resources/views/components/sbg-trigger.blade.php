@props(['submission', 'withDetail' => true])
{{-- Tombol pembuka popup Nomor SBG (<x-sbg-modal>) untuk satu pengajuan. --}}
<button type="button" {{ $attributes->merge(['class' => 'text-left']) }}
        @click="$dispatch('open-sbg', @js([
            'action' => route('archive.sbg', $submission),
            'number' => $submission->number,
            'current' => $submission->sbg_number,
            'detail' => $withDetail ? route('submissions.show', $submission) : '',
        ]))">{{ $slot }}</button>
