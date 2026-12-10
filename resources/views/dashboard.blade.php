@php
    use App\Enums\SubmissionStatus;
    $user = auth()->user();
    $cards = [
        ['status' => SubmissionStatus::Draf, 'color' => 'from-slate-500 to-slate-600'],
        ['status' => SubmissionStatus::MenungguApproval, 'color' => 'from-amber-500 to-amber-600'],
        ['status' => SubmissionStatus::PerluRevisi, 'color' => 'from-orange-500 to-orange-600'],
        ['status' => SubmissionStatus::Disetujui, 'color' => 'from-emerald-500 to-emerald-600'],
        ['status' => SubmissionStatus::Ditolak, 'color' => 'from-rose-500 to-rose-600'],
    ];
@endphp
<x-layouts.app title="Dashboard" :subtitle="'Selamat datang, '.$user->name">
    <div class="grid grid-cols-2 gap-4 md:grid-cols-3 xl:grid-cols-5">
        @foreach ($cards as $card)
            <a href="{{ route('submissions.index', ['status' => $card['status']->value]) }}" class="group overflow-hidden rounded-2xl bg-gradient-to-br {{ $card['color'] }} p-5 text-white shadow-sm transition hover:-translate-y-0.5 hover:shadow-md">
                <p class="text-sm font-medium text-white/80">{{ $card['status']->label() }}</p>
                <p class="mt-2 text-3xl font-bold">{{ $counts[$card['status']->value] ?? 0 }}</p>
                <p class="mt-1 text-xs text-white/70 group-hover:text-white">Lihat daftar →</p>
            </a>
        @endforeach
    </div>

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3">
        <div class="space-y-6 xl:col-span-2">
            @if ($user->isApproverInAnyPosition())
                <div class="card">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h2 class="font-semibold text-slate-900">Menunggu persetujuan Anda</h2>
                            <p class="text-xs text-slate-500">Tidak ada batas waktu, tetapi pengajuan tidak dapat melewati level Anda.</p>
                        </div>
                        <a href="{{ route('approvals.index') }}" class="text-sm font-semibold text-brand-600 hover:underline">Semua</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($pendingSteps->take(5) as $step)
                            <a href="{{ route('submissions.show', $step->submission) }}" class="flex items-center gap-4 px-5 py-4 hover:bg-slate-50">
                                <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-amber-100 text-amber-700">
                                    <svg class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M12 8v4l3 3"/><circle cx="12" cy="12" r="9"/></svg>
                                </span>
                                <span class="min-w-0 flex-1">
                                    <span class="block truncate text-sm font-semibold text-slate-800">{{ $step->submission->number }} · {{ $step->submission->customer_name }}</span>
                                    <span class="block truncate text-xs text-slate-500">{{ $step->submission->branch->name }} · {{ $step->submission->perihal() }}</span>
                                </span>
                                <span class="hidden text-xs text-slate-400 sm:block">{{ $step->submission->submitted_at?->diffForHumans() }}</span>
                            </a>
                        @empty
                            <p class="px-5 py-10 text-center text-sm text-slate-500">Tidak ada pengajuan yang menunggu Anda. 🎉</p>
                        @endforelse
                    </div>
                </div>
            @endif

            @if ($canCreate)
                <div class="card">
                    <div class="flex items-center justify-between border-b border-slate-100 px-5 py-4">
                        <div>
                            <h2 class="font-semibold text-slate-900">Draf dan pengajuan perlu revisi</h2>
                            @unless ($user->role->isBranchUser())
                                <p class="text-xs text-slate-500">Anda menggantikan Kepala Cabang lewat delegasi aktif.</p>
                            @endunless
                        </div>
                        <a href="{{ route('submissions.create') }}" class="btn btn-primary btn-sm">+ Buat pengajuan</a>
                    </div>
                    <div class="divide-y divide-slate-100">
                        @forelse ($drafts as $draft)
                            <a href="{{ route('submissions.show', $draft) }}" class="flex items-center justify-between gap-4 px-5 py-3 hover:bg-slate-50">
                                <span class="min-w-0">
                                    <span class="block truncate text-sm font-semibold">{{ $draft->customer_name }}</span>
                                    <span class="block text-xs text-slate-500">Diubah {{ $draft->updated_at->diffForHumans() }}</span>
                                </span>
                                <x-status-badge :status="$draft->status" />
                            </a>
                        @empty
                            <p class="px-5 py-8 text-center text-sm text-slate-500">Belum ada draf.</p>
                        @endforelse
                    </div>
                </div>
            @endif

            @if ($companySummary->isNotEmpty())
                <div class="card overflow-hidden">
                    <div class="border-b border-slate-100 px-5 py-4">
                        <h2 class="font-semibold text-slate-900">Ringkasan seluruh perusahaan</h2>
                        <p class="text-xs text-slate-500">Jumlah pengajuan per status untuk setiap perusahaan grup.</p>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="table-base">
                            <thead>
                                <tr>
                                    <th>Perusahaan</th>
                                    @foreach ($cards as $card)<th class="text-center">{{ $card['status']->label() }}</th>@endforeach
                                    @if ($showSbgReminder)<th class="text-center">SBG belum diisi</th>@endif
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($companySummary as $row)
                                    <tr>
                                        <td><div class="flex items-center gap-2"><x-company-logo :company="$row['company']" class="h-7 w-7 text-[9px]" /><span class="font-medium">{{ $row['company']->code }}</span></div></td>
                                        @foreach ($cards as $card)
                                            @php $total = $row['counts'][$card['status']->value] ?? 0; @endphp
                                            <td class="text-center {{ $total > 0 ? 'font-semibold text-slate-800' : 'text-slate-300' }}">{{ $total }}</td>
                                        @endforeach
                                        @if ($showSbgReminder)<td class="text-center {{ $row['sbg_missing'] > 0 ? 'font-semibold text-amber-600' : 'text-slate-300' }}">{{ $row['sbg_missing'] }}</td>@endif
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @endif

            <div class="card">
                <div class="border-b border-slate-100 px-5 py-4"><h2 class="font-semibold text-slate-900">Aktivitas terbaru</h2></div>
                <div class="overflow-x-auto">
                    <table class="table-base">
                        <thead><tr><th>Nomor / nasabah</th><th>Cabang</th><th>Status</th><th>Diperbarui</th></tr></thead>
                        <tbody class="divide-y divide-slate-100">
                        @forelse ($recent as $item)
                            <tr class="cursor-pointer hover:bg-slate-50" onclick="window.location='{{ route('submissions.show', $item) }}'">
                                <td><p class="font-semibold text-slate-800">{{ $item->number ?? 'Draf #'.$item->id }}</p><p class="text-xs text-slate-500">{{ $item->customer_name }}</p></td>
                                <td>{{ $item->branch->name }}<p class="text-xs text-slate-500">{{ $item->company->code }}</p></td>
                                <td><x-status-badge :status="$item->status" /></td>
                                <td class="text-xs text-slate-500">{{ $item->updated_at->diffForHumans() }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="py-8 text-center text-slate-500">Belum ada pengajuan.</td></tr>
                        @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="space-y-6">
            @if ($needsWetSignature->isNotEmpty())
                <div class="card border-gold-500/40 bg-gold-50">
                    <div class="px-5 py-4">
                        <h2 class="font-semibold text-gold-600">Perlu tanda tangan basah</h2>
                        <p class="mt-1 text-xs text-slate-600">Cetak lembar 1, minta tanda tangan basah Direktur PT, lalu unggah hasil pindainya.</p>
                        <ul class="mt-3 space-y-2">
                            @foreach ($needsWetSignature as $item)
                                <li><a href="{{ route('submissions.show', $item) }}" class="block rounded-xl bg-white px-3 py-2 text-sm font-medium hover:shadow">{{ $item->number }} <span class="text-xs text-slate-500">· {{ $item->company->code }}</span></a></li>
                            @endforeach
                        </ul>
                    </div>
                </div>
            @endif

            @if ($showSbgReminder)
                <div class="card">
                    <div class="px-5 py-4">
                        <h2 class="font-semibold text-slate-900">Nomor SBG belum diisi</h2>
                        <p class="mt-1 text-xs text-slate-500">Isi setelah transaksi diinput ke core system. Pengingat dikirim sehari sekali.</p>
                        <ul class="mt-3 space-y-2">
                            @forelse ($needsSbg as $item)
                                <li>
                                    @if ($item->sbgEditableBy($user))
                                        {{-- Cabang pengaju: klik nomor pengajuan membuka popup isi SBG. --}}
                                        <x-sbg-trigger :submission="$item" class="flex w-full items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50">
                                            <span class="font-medium">{{ $item->number }}</span><span class="text-xs font-medium text-amber-600">Isi SBG</span>
                                        </x-sbg-trigger>
                                    @else
                                        <a href="{{ route('submissions.show', $item) }}" class="flex items-center justify-between rounded-xl border border-slate-200 px-3 py-2 text-sm hover:bg-slate-50"><span class="font-medium">{{ $item->number }}</span><span class="text-xs text-amber-600">SBG belum diisi</span></a>
                                    @endif
                                </li>
                            @empty
                                <li class="rounded-xl bg-slate-50 px-3 py-4 text-center text-sm text-slate-500">Semua nomor SBG sudah diisi.</li>
                            @endforelse
                        </ul>
                    </div>
                </div>
                <x-sbg-modal />
            @endif

            <div class="card px-5 py-4 text-sm text-slate-600">
                <h2 class="font-semibold text-slate-900">Akses Anda</h2>
                <dl class="mt-3 space-y-2">
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Peran</dt><dd class="text-right font-medium">{{ $user->roleLabel() }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Perusahaan</dt><dd class="text-right font-medium">{{ $user->company?->name ?? 'Holding / Pusat' }}</dd></div>
                    <div class="flex justify-between gap-4"><dt class="text-slate-500">Cakupan data</dt><dd class="text-right font-medium">{{ $user->role->seesAllBranches() ? 'Seluruh cabang' : ($user->branch?->name ?? $user->area?->name ?? $user->company?->code) }}</dd></div>
                </dl>
            </div>
        </div>
    </div>
</x-layouts.app>
