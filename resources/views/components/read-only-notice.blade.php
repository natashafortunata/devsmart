@props(['menu'])
@cannot('menu', [$menu, 'edit'])
    <div class="mb-4 flex items-center gap-2 rounded-2xl border border-brand-200 bg-brand-50 px-4 py-2.5 text-sm text-brand-800">
        <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
        Mode lihat saja. Perubahan data dilakukan oleh peran yang memiliki akses ubah.
    </div>
@endcannot
