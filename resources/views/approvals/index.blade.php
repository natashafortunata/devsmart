<x-layouts.app title="Persetujuan" subtitle="Pengajuan yang menunggu keputusan Anda, termasuk dari delegasi aktif">
    <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
        @forelse ($steps as $step)
            @php $submission = $step->submission; @endphp
            <a href="{{ route('submissions.show', $submission) }}" class="card group block p-5 transition hover:-translate-y-0.5 hover:shadow-md">
                <div class="flex items-center justify-between">
                    <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-xs font-semibold text-amber-800">{{ $step->roleLabel() }}</span>
                    <span class="text-xs text-slate-400">{{ $submission->submitted_at?->diffForHumans() }}</span>
                </div>
                <p class="mt-3 font-semibold text-slate-900">{{ $submission->number }}</p>
                <p class="text-sm text-slate-600">{{ $submission->customer_name }}</p>
                <div class="mt-3 flex flex-wrap gap-1">
                    @foreach ($submission->deviationTypeEnums() as $type)
                        <span class="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">{{ $type->label() }}</span>
                    @endforeach
                </div>
                <dl class="mt-4 grid grid-cols-2 gap-2 text-xs">
                    <div><dt class="text-slate-500">Cabang</dt><dd class="font-medium">{{ $submission->branch->name }} ({{ $submission->company->code }})</dd></div>
                    <div><dt class="text-slate-500">Pembiayaan diajukan</dt><dd class="font-medium">{{ rupiah($submission->disbursement) }}</dd></div>
                    <div><dt class="text-slate-500">LTV diminta</dt><dd class="font-medium">{{ persen($submission->ltv_requested) }}</dd></div>
                    <div><dt class="text-slate-500">Pengaju</dt><dd class="font-medium">{{ $submission->submitter?->name }}</dd></div>
                </dl>
                <p class="mt-4 text-sm font-semibold text-brand-600 group-hover:underline">Periksa dan putuskan →</p>
            </a>
        @empty
            <div class="card col-span-full px-6 py-16 text-center">
                <p class="text-4xl">✅</p>
                <p class="mt-3 font-semibold text-slate-700">Tidak ada pengajuan yang menunggu persetujuan Anda.</p>
                <p class="mt-1 text-sm text-slate-500">Notifikasi akan muncul saat ada pengajuan baru di level Anda.</p>
            </div>
        @endforelse
    </div>
</x-layouts.app>
