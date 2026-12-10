@php
    use App\Enums\SubmissionStatus;
    use App\Models\ApprovalStep;
    use App\Models\Submission;
    $user = auth()->user();
    $logLabels = [
        'draf_dibuat' => 'Draf dibuat', 'draf_diubah' => 'Draf diubah', 'diajukan' => 'Diajukan', 'diajukan_ulang' => 'Diajukan ulang',
        'disetujui' => 'Disetujui', 'ditolak' => 'Ditolak', 'dikembalikan' => 'Dikembalikan untuk revisi', 'dibatalkan' => 'Dibatalkan',
        'selesai' => 'Selesai disetujui', 'arsip_diunduh' => 'Arsip diunduh', 'sbg_diperbarui' => 'Nomor SBG diperbarui',
        'tanda_tangan_basah_diunggah' => 'Scan tanda tangan basah diunggah',
        'pdf_dibuat_ulang' => 'PDF final dibuat ulang (format terbaru)',
    ];
    $stepStyles = [
        ApprovalStep::STATUS_APPROVED => ['bg-emerald-500 text-white', 'Disetujui'],
        ApprovalStep::STATUS_REJECTED => ['bg-rose-500 text-white', 'Ditolak'],
        ApprovalStep::STATUS_RETURNED => ['bg-orange-500 text-white', 'Dikembalikan'],
        ApprovalStep::STATUS_MANUAL => ['bg-gold-500 text-white', 'Tanda tangan basah'],
        ApprovalStep::STATUS_WAITING => ['bg-slate-200 text-slate-600', 'Menunggu'],
    ];
    $signatureByStep = $submission->signatures->keyBy('approval_step_id');
    $submitterSignature = $submission->signatures->firstWhere('action', 'mengajukan');
@endphp
<x-layouts.app :title="$submission->number ?? 'Draf #'.$submission->id" :subtitle="$submission->customer_name.' · '.$submission->branch->name.' ('.$submission->company->code.')'">
    {{-- Header --}}
    <div class="card p-5 sm:p-6">
        <div class="flex flex-col gap-4 lg:flex-row lg:items-center lg:justify-between">
            <div>
                <div class="flex flex-wrap items-center gap-2">
                    <x-status-badge :status="$submission->status" />
                    @foreach ($submission->deviationTypeEnums() as $type)
                        <span class="rounded-md bg-brand-50 px-2 py-0.5 text-xs font-medium text-brand-700">{{ $type->label() }}</span>
                    @endforeach
                    @if ($submission->needsSbg())<span class="badge bg-amber-50 text-amber-700 ring-amber-300">SBG belum diisi</span>@endif
                    @if ($submission->needsWetSignatureUpload())<span class="badge bg-gold-50 text-gold-600 ring-gold-500/40">Menunggu scan tanda tangan basah</span>@endif
                </div>
                <h2 class="mt-2 text-xl font-bold text-slate-900">{{ $submission->perihal() }}</h2>
                <p class="mt-1 text-sm text-slate-500">
                    Dibuat {{ $submission->creator->name }} · {{ tanggal($submission->created_at) }}
                    @if ($submission->submitted_at) · Diajukan {{ tanggal($submission->submitted_at) }} @endif
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('submissions.pdf', $submission) }}" target="_blank" class="btn btn-secondary">
                    <svg class="h-4 w-4" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path d="M2 12s3.5-7 10-7 10 7 10 7-3.5 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg>
                    Pratinjau PDF
                </a>
                @if ($submission->status->isFinal() && $submission->final_pdf_path)
                    <a href="{{ route('archive.download', $submission) }}" download class="btn btn-primary">Unduh PDF final</a>
                @endif
                @if ($canEdit)
                    <a href="{{ route('submissions.edit', $submission) }}" class="btn btn-secondary">Ubah data</a>
                @endif
                @if ($canSubmit)
                    @if ($missing === [])
                        <x-signature-modal :action="route('submissions.submit', $submission)" title="Ajukan dan tanda tangani" button="Ajukan pengajuan" :allowDraw="true"
                                           description="Tanda tangan dan kata sandi Anda menjadi persetujuan sebagai pengaju (Diajukan oleh). Pakai tanda tangan tersimpan atau gambar langsung." />
                    @else
                        <button class="btn btn-primary" disabled title="Lengkapi kekurangan terlebih dahulu">Ajukan pengajuan</button>
                    @endif
                @endif
                @if ($canEdit && $submission->status === SubmissionStatus::Draf)
                    <form method="POST" action="{{ route('submissions.destroy', $submission) }}" onsubmit="return confirm('Batalkan draf ini?')">
                        @csrf @method('DELETE')
                        <button class="btn btn-secondary text-rose-600">Batalkan draf</button>
                    </form>
                @endif
            </div>
        </div>

        @if ($submission->status->isEditable() && $missing !== [])
            <div class="mt-5 rounded-2xl border border-amber-200 bg-amber-50 p-4">
                <p class="text-sm font-semibold text-amber-800">Belum dapat diajukan. Lengkapi dulu:</p>
                <ul class="mt-2 list-disc space-y-1 pl-5 text-sm text-amber-800">
                    @foreach ($missing as $item)<li>{{ $item }}</li>@endforeach
                </ul>
            </div>
        @endif
        @if ($user->role === \App\Enums\Role::Teller && $submission->status->isEditable())
            <p class="mt-4 rounded-2xl bg-brand-50 p-3 text-sm text-brand-800">Teller hanya dapat membuat dan mengubah draf. Kepala Cabang yang memeriksa dan mengajukan.</p>
        @endif
    </div>

    {{-- Panel keputusan approver --}}
    @if ($actionableStep)
        <div class="card mt-6 border-amber-300 bg-amber-50/60 p-5 sm:p-6">
            <div class="flex flex-col gap-4 md:flex-row md:items-center md:justify-between">
                <div>
                    <p class="text-sm font-semibold text-amber-800">Menunggu keputusan Anda sebagai {{ $actionableStep->roleLabel() }}</p>
                    <p class="mt-1 text-sm text-slate-600">Setujui dengan tanda tangan tersimpan dan kata sandi. Kembalikan untuk revisi dan Tolak tidak memerlukan kata sandi.</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <x-note-modal :action="route('approvals.return', $actionableStep)" title="Kembalikan untuk revisi" button="Kembalikan" buttonClass="btn btn-warning" label="Catatan revisi untuk cabang"
                                  description="Pengajuan kembali ke Kepala Cabang. Setelah diajukan ulang, approval dimulai lagi dari level 1." />
                    <x-note-modal :action="route('approvals.reject', $actionableStep)" title="Tolak pengajuan" button="Tolak" buttonClass="btn btn-danger" label="Alasan penolakan"
                                  description="Penolakan menghentikan pengajuan dan langsung diarsipkan." />
                    <x-signature-modal :action="route('approvals.approve', $actionableStep)" title="Setujui pengajuan" button="Setujui" buttonClass="btn btn-success"
                                       description="Tanda tangan tersimpan di profil Anda, barcode/QR, dan timestamp dicetak pada kolom persetujuan.">
                        <div>
                            <label class="form-label">Catatan persetujuan (opsional)</label>
                            <textarea name="note" rows="2" class="form-input"></textarea>
                        </div>
                    </x-signature-modal>
                </div>
            </div>
        </div>
    @endif

    {{-- Rute approval --}}
    @if ($route->isNotEmpty())
        <div class="card mt-6 p-5 sm:p-6">
            <h3 class="font-semibold text-slate-900">Rute approval</h3>
            <ol class="mt-5 grid gap-4 md:grid-cols-2 xl:grid-cols-4">
                <li class="relative rounded-2xl border border-emerald-200 bg-emerald-50/50 p-4">
                    <p class="text-xs font-semibold text-emerald-700 uppercase">Lembar 1 · Pengaju</p>
                    <p class="mt-1 font-semibold">Kepala Cabang</p>
                    <p class="text-sm text-slate-600">{{ $submitterSignature?->signer_name ?? '-' }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ tanggal($submitterSignature?->signed_at) }}</p>
                </li>
                @foreach ($route as $sequence => $steps)
                    @foreach ($steps as $step)
                        @php [$style, $label] = $stepStyles[$step->status] ?? $stepStyles[ApprovalStep::STATUS_WAITING]; $isCurrent = $submission->current_sequence === $step->sequence && $step->status === ApprovalStep::STATUS_WAITING; @endphp
                        <li class="relative rounded-2xl border p-4 {{ $isCurrent ? 'border-amber-300 bg-amber-50 ring-2 ring-amber-100' : 'border-slate-200' }}">
                            <div class="flex items-start justify-between gap-2">
                                <p class="text-xs font-semibold text-slate-500 uppercase">Lembar {{ $step->sheet }} · Level {{ $loop->parent->iteration }}</p>
                                <span class="rounded-full px-2 py-0.5 text-[11px] font-semibold {{ $isCurrent ? 'bg-amber-500 text-white' : $style }}">{{ $isCurrent ? 'Posisi saat ini' : $label }}</span>
                            </div>
                            <p class="mt-1 font-semibold">{{ $step->roleLabel() }}</p>
                            <p class="text-sm text-slate-600">{{ $step->officialName() ?? ($step->is_wet_signature ? 'Tanpa akses SMART' : '-') }}</p>
                            @if ($step->decided_at)<p class="mt-1 text-xs text-slate-500">{{ tanggal($step->decided_at) }}</p>@endif
                            @if ($step->note)<p class="mt-2 rounded-lg bg-slate-50 p-2 text-xs text-slate-600">“{{ $step->note }}”</p>@endif
                            @if ($step->is_wet_signature)<p class="mt-2 text-xs text-gold-600">Admin meminta tanda tangan basah setelah persetujuan Holding, lalu mengunggah hasil pindainya.</p>@endif
                        </li>
                    @endforeach
                @endforeach
            </ol>
        </div>
    @endif

    <div class="mt-6 grid grid-cols-1 gap-6 xl:grid-cols-3" x-data="{ tab: 'detail' }">
        <div class="xl:col-span-2">
            <div class="mb-4 grid grid-cols-2 gap-1 rounded-2xl sm:flex bg-white p-1 shadow-sm ring-1 ring-slate-200">
                @foreach (['detail' => 'Detail', 'lampiran' => 'Lampiran ('.$submission->attachments->count().')', 'tanda-tangan' => 'Tanda tangan', 'riwayat' => 'Riwayat'] as $key => $label)
                    <button type="button" @click="tab = '{{ $key }}'" :class="tab === '{{ $key }}' ? 'bg-brand-600 text-white shadow' : 'text-slate-600 hover:bg-slate-50'" class="rounded-xl px-3 py-2 text-sm font-semibold sm:flex-1">{{ $label }}</button>
                @endforeach
            </div>

            {{-- Detail --}}
            <div x-show="tab === 'detail'" class="space-y-6">
                <div class="card p-5 sm:p-6">
                    <h3 class="font-semibold text-slate-900">Data transaksi dan deviasi</h3>
                    <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2">
                        @foreach ([
                            'Nasabah' => $submission->customer_name,
                            'Alamat' => $submission->customer_address ?: '-',
                            'Jenis transaksi' => Submission::TRANSACTION_TYPES[$submission->transaction_type],
                            'Produk gadai' => $submission->product->name,
                            'Total OS nasabah' => rupiah($submission->total_outstanding),
                            'Nomor SBG' => $submission->sbg_number ?: '-',
                        ] as $label => $value)
                            <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="font-medium text-slate-800">{{ $value }}</dd></div>
                        @endforeach
                    </dl>
                    <h4 class="mt-5 text-sm font-semibold text-slate-900">Barang jaminan ({{ $submission->collaterals->count() }})</h4>
                    <div class="mt-2 overflow-x-auto rounded-xl ring-1 ring-slate-200">
                        <table class="table-base">
                            <thead><tr><th class="w-10">No</th><th>Barang</th><th>Jumlah</th><th>Kategori</th><th>Karatase</th><th>Berat kotor / bersih</th><th class="text-right">Taksiran</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                @foreach ($submission->collaterals as $item)
                                    <tr>
                                        <td>{{ $loop->iteration }}</td>
                                        <td class="font-medium text-slate-800">{{ $item->description }}</td>
                                        <td class="whitespace-nowrap">{{ $item->quantityLabel() }}</td>
                                        <td class="text-xs">{{ $item->category->name }}</td>
                                        <td>{{ $item->karatLabel() }}</td>
                                        <td class="whitespace-nowrap">{{ $item->weightLabel() }}</td>
                                        <td class="text-right">{{ rupiah($item->appraisal) }}</td>
                                    </tr>
                                @endforeach
                                <tr class="bg-slate-50"><td colspan="6" class="text-right text-xs text-slate-500">Total taksiran · STLE {{ rupiah($submission->stle) }} (Master STLE)</td><td class="text-right font-semibold text-slate-900">{{ rupiah($submission->appraisal) }}</td></tr>
                            </tbody>
                        </table>
                    </div>
                    <div class="mt-5 overflow-x-auto rounded-xl ring-1 ring-slate-200">
                        <table class="table-base">
                            <thead><tr><th>Komponen</th><th>Default</th><th>Diajukan</th><th>Keterangan</th></tr></thead>
                            <tbody class="divide-y divide-slate-100">
                                <tr><td>Pembiayaan yang diajukan</td><td>maks. {{ rupiah($evaluation['normals']['loan_limit']) }}</td><td class="font-semibold">{{ rupiah($submission->disbursement) }}</td><td>{{ isset($evaluation['deviations']['limit']) ? 'Deviasi Limit Transaksi · '.$evaluation['deviations']['limit']['level_label'] : 'Dalam limit Kepala Cabang' }}</td></tr>
                                <tr><td>Total taksiran</td><td>-</td><td class="font-semibold">{{ rupiah($submission->appraisal) }}</td><td>Dihitung dari barang jaminan</td></tr>
                                @php
                                    $defaultLtv = $submission->ltv_normal !== null ? (float) $submission->ltv_normal : $evaluation['normals']['ltv'];
                                    $defaultMaxFinancing = $submission->appraisal !== null && $defaultLtv !== null ? round((float) $submission->appraisal * $defaultLtv / 100, 2) : null;
                                @endphp
                                <tr><td>Maksimal Pembiayaan</td><td>{{ rupiah($defaultMaxFinancing) }}</td><td class="font-semibold">{{ rupiah($submission->maxFinancing($defaultLtv)) }}</td><td>Total taksiran × {{ persen($submission->financingLtv($defaultLtv)) }} ({{ $submission->ltv_requested === null ? 'default LTV' : 'LTV yang diajukan' }})</td></tr>
                                <tr><td>STLE</td><td>{{ rupiah($evaluation['normals']['stle']) }}</td><td class="font-semibold">{{ rupiah($submission->stle) }}</td><td>Deviasi STLE ditunda</td></tr>
                                <tr><td>LTV</td><td>{{ persen($submission->ltv_normal ?? $evaluation['normals']['ltv']) }}</td><td class="font-semibold">{{ persen($submission->ltv_requested ?? $submission->ltv_normal ?? $evaluation['normals']['ltv']) }}@if ($submission->ltv_requested === null)<span class="ml-1 text-xs font-normal text-slate-500">(default)</span>@endif</td><td>{{ isset($evaluation['deviations']['ltv']) ? 'Deviasi LTV · '.$evaluation['deviations']['ltv']['level_label'] : 'Normal' }}</td></tr>
                                <tr><td>Rate sewa</td><td>{{ persen($submission->rate_normal ?? $evaluation['normals']['rate']) }}</td><td class="font-semibold">{{ persen($submission->rate_requested ?? $submission->rate_normal ?? $evaluation['normals']['rate']) }}@if ($submission->rate_requested === null)<span class="ml-1 text-xs font-normal text-slate-500">(default)</span>@endif</td><td>{{ isset($evaluation['deviations']['rate']) ? 'Deviasi Rate · '.$evaluation['deviations']['rate']['level_label'] : 'Normal' }}</td></tr>
                                @php $adminFeeNormal = $submission->admin_fee_normal ?? $evaluation['normals']['admin_fee']; @endphp
                                <tr><td>Biaya administrasi</td><td>{{ rupiah($adminFeeNormal) }}</td><td class="font-semibold">{{ rupiah($submission->admin_fee_requested ?? $adminFeeNormal) }}@if ($submission->admin_fee_requested === null)<span class="ml-1 text-xs font-normal text-slate-500">(default)</span>@elseif ($adminFeeNormal > 0)<span class="ml-1 text-xs font-normal text-slate-500">({{ number_format((float) $submission->admin_fee_requested / (float) $adminFeeNormal * 100, 0, ',', '.') }}% dari normal)</span>@endif</td><td>{{ isset($evaluation['deviations']['admin']) ? 'Deviasi Biaya Administrasi · '.$evaluation['deviations']['admin']['level_label'] : 'Normal' }}</td></tr>
                                @if ($submission->activeLoans->isNotEmpty())
                                    <tr><td>Total pinjaman aktif nasabah</td><td>maks. {{ rupiah($evaluation['normals']['one_obligor_limit']) }}</td><td class="font-semibold">{{ rupiah($submission->activeLoansTotal()) }}<span class="ml-1 text-xs font-normal text-slate-500">({{ $submission->activeLoans->count() }} SBG)</span></td><td>{{ isset($evaluation['deviations']['one_obligor']) ? 'Deviasi One Obligor · '.$evaluation['deviations']['one_obligor']['level_label'] : 'Normal' }} · <button type="button" @click="tab = 'lampiran'" class="text-brand-700 hover:underline">rincian di lampiran</button></td></tr>
                                @endif
                            </tbody>
                        </table>
                    </div>
                </div>

                @if ($submission->isPerpanjangan() && $submission->existing_facility)
                    <div class="card p-5 sm:p-6">
                        <h3 class="font-semibold text-slate-900">Fasilitas eksisting</h3>
                        <dl class="mt-4 grid gap-x-6 gap-y-3 text-sm sm:grid-cols-2 lg:grid-cols-3">
                            @foreach (Submission::EXISTING_FACILITY_FIELDS as $key => $label)
                                @continue(blank($submission->existing_facility[$key] ?? null))
                                <div><dt class="text-xs text-slate-500">{{ $label }}</dt><dd class="font-medium">{{ $submission->existing_facility[$key] }}</dd></div>
                            @endforeach
                        </dl>
                    </div>
                @endif

                <div class="card p-5 sm:p-6">
                    <h3 class="font-semibold text-slate-900">Alasan pengajuan</h3>
                    <ol class="mt-3 list-decimal space-y-2 pl-5 text-sm text-slate-700">
                        @forelse ($submission->reasons ?? [] as $reason)<li class="whitespace-pre-line">{{ $reason }}</li>@empty<li class="text-slate-400">Belum diisi</li>@endforelse
                    </ol>
                </div>
            </div>

            {{-- Lampiran --}}
            <div x-show="tab === 'lampiran'" x-cloak class="card p-5 sm:p-6">
                @if ($submission->activeLoans->isNotEmpty())
                    <div class="mb-6">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <h3 class="text-sm font-semibold text-slate-900">Rincian pinjaman aktif nasabah (One Obligor)</h3>
                            @isset($evaluation['deviations']['one_obligor'])
                                <span class="rounded-full bg-amber-100 px-2.5 py-0.5 text-[11px] font-semibold text-amber-800">Deviasi One Obligor</span>
                            @endisset
                        </div>
                        <div class="mt-2 overflow-x-auto rounded-xl ring-1 ring-slate-200">
                            <table class="table-base">
                                <thead><tr><th class="w-10">No</th><th>Tanggal pencairan</th><th>Nomor SBG</th><th class="text-right">Nominal pinjaman</th></tr></thead>
                                <tbody class="divide-y divide-slate-100">
                                    @foreach ($submission->activeLoans as $loan)
                                        <tr>
                                            <td>{{ $loop->iteration }}</td>
                                            <td class="whitespace-nowrap">{{ $loan->disbursed_on->translatedFormat('d F Y') }}</td>
                                            <td class="font-medium text-slate-800">{{ $loan->sbg_number }}</td>
                                            <td class="text-right">{{ rupiah($loan->amount) }}</td>
                                        </tr>
                                    @endforeach
                                    <tr class="bg-slate-50"><td colspan="3" class="text-right text-xs text-slate-500">Total pinjaman aktif · batas One Obligor {{ rupiah($evaluation['normals']['one_obligor_limit']) }}</td><td class="text-right font-semibold text-slate-900">{{ rupiah($submission->activeLoansTotal()) }}</td></tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif
                <div class="grid gap-3 sm:grid-cols-2">
                    @foreach ($attachmentTypes as $type)
                        @php $files = $submission->attachments->where('type', $type); @endphp
                        @continue(! $type->isRequired() && $files->isEmpty() && ! $canEdit)
                        <div class="rounded-2xl border p-4 {{ $type->isRequired() && $files->isEmpty() ? 'border-amber-300 bg-amber-50/50' : 'border-slate-200' }}">
                            <div class="flex items-center justify-between gap-2">
                                <p class="text-sm font-semibold">{{ $type->label() }}</p>
                                <span class="text-[11px] font-semibold {{ $type->isRequired() ? 'text-rose-600' : 'text-slate-400' }}">{{ $type->isRequired() ? 'Wajib' : 'Opsional' }}</span>
                            </div>
                            @if ($type === \App\Enums\AttachmentType::FotoJaminan)
                                <p class="mt-0.5 text-[11px] text-slate-500">Boleh lebih dari satu foto{{ $files->count() > 1 ? ' ('.$files->count().' foto)' : '' }}; semua dicetak dalam satu lembar lampiran.</p>
                            @endif
                            <ul class="mt-2 space-y-1.5">
                                @forelse ($files as $file)
                                    <li class="flex items-center justify-between gap-2 rounded-lg bg-slate-50 px-2.5 py-1.5 text-xs">
                                        <a href="{{ route('attachments.show', $file) }}" target="_blank" class="truncate font-medium text-brand-700 hover:underline">{{ $file->original_name }}</a>
                                        @if ($canEdit)
                                            <form method="POST" action="{{ route('attachments.destroy', $file) }}" onsubmit="return confirm('Hapus lampiran ini?')">@csrf @method('DELETE')<button class="text-slate-400 hover:text-rose-600">&times;</button></form>
                                        @endif
                                    </li>
                                @empty
                                    <li class="text-xs text-slate-400">Belum ada berkas</li>
                                @endforelse
                            </ul>
                        </div>
                    @endforeach
                </div>

                @if ($canEdit)
                    <form method="POST" action="{{ route('attachments.store', $submission) }}" enctype="multipart/form-data" class="mt-6 rounded-2xl bg-slate-50 p-4"
                          x-data="dropzone({{ \App\Http\Controllers\AttachmentController::MAX_FILE_KB * 1024 }}, {{ \App\Http\Controllers\AttachmentController::maxRequestBytes() }})" @submit="submit($event)">
                        @csrf
                        <p class="text-sm font-semibold">Unggah lampiran</p>
                        <p class="form-hint mt-0.5">Boleh memilih beberapa berkas sekaligus. Foto barang jaminan lebih dari satu dicetak bersama dalam satu lembar lampiran PDF.</p>
                        <div class="mt-3 grid gap-3 sm:grid-cols-3">
                            <select name="type" class="form-input">
                                @foreach ($attachmentTypes as $type)<option value="{{ $type->value }}">{{ $type->label() }}</option>@endforeach
                            </select>
                            <label @dragover.prevent="dragging = true" @dragleave="dragging = false" @drop.prevent="drop($event)"
                                   :class="dragging ? 'border-brand-500 bg-brand-50' : 'border-slate-300 bg-white'"
                                   class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed px-3 py-3 text-center text-xs text-slate-500 sm:col-span-2">
                                <input type="file" name="files[]" multiple accept=".jpg,.jpeg,.png,.webp,.pdf" class="hidden" x-ref="input" @change="pick($event)">
                                <span x-show="files.length === 0">Tarik berkas ke sini atau <span class="font-semibold text-brand-600">pilih berkas</span> (JPG, PNG, PDF, maks. 10 MB per berkas)</span>
                                <span x-show="files.length > 0" class="font-medium text-slate-700" x-text="files.join(', ')"></span>
                            </label>
                        </div>
                        <p x-show="error" x-cloak x-text="error" class="mt-2 text-xs font-medium text-rose-600"></p>
                        <div class="mt-3 text-right"><button class="btn btn-primary btn-sm" :disabled="error !== ''">Unggah</button></div>
                    </form>
                @endif
            </div>

            {{-- Tanda tangan --}}
            <div x-show="tab === 'tanda-tangan'" x-cloak class="card p-5 sm:p-6">
                <div class="grid gap-4 sm:grid-cols-2">
                    @forelse ($submission->signatures->sortBy('signed_at') as $signature)
                        <div class="flex gap-4 rounded-2xl border border-slate-200 p-4">
                            <img src="{{ $qrCodes[$signature->id] }}" alt="QR verifikasi" class="h-20 w-20 rounded-lg border border-slate-200">
                            <div class="min-w-0 text-sm">
                                <p class="font-semibold">{{ $signature->signer_name }}</p>
                                <p class="text-xs text-slate-500">{{ $signature->signer_position }} · {{ ucfirst($signature->action) }}</p>
                                <p class="text-xs text-slate-500">{{ tanggal($signature->signed_at) }}</p>
                                <a href="{{ route('verify.show', $signature->verification_code) }}" target="_blank" class="mt-1 inline-block text-xs font-semibold text-brand-600 hover:underline">Halaman verifikasi →</a>
                            </div>
                        </div>
                    @empty
                        <p class="text-sm text-slate-500">Belum ada tanda tangan.</p>
                    @endforelse
                </div>
            </div>

            {{-- Riwayat --}}
            <div x-show="tab === 'riwayat'" x-cloak class="card p-5 sm:p-6">
                <ol class="relative space-y-5 border-l-2 border-slate-200 pl-6">
                    @foreach ($submission->logs as $log)
                        <li>
                            <span class="absolute -left-[9px] mt-1 h-4 w-4 rounded-full border-2 border-white bg-brand-500"></span>
                            <p class="text-sm font-semibold">{{ $logLabels[$log->action] ?? $log->action }}</p>
                            <p class="text-xs text-slate-500">{{ $log->user?->name ?? 'Sistem' }} · {{ tanggal($log->created_at) }}</p>
                            @if ($log->note)<p class="mt-1 text-sm text-slate-600">{{ $log->note }}</p>@endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        {{-- Panel kanan: arsip --}}
        <div class="space-y-6">
            <div class="card p-5">
                <h3 class="font-semibold text-slate-900">Ringkasan</h3>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Pembiayaan diajukan</dt><dd class="font-semibold">{{ rupiah($submission->disbursement) }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Level tertinggi</dt><dd class="text-right font-semibold">{{ $submission->routePosition?->name ?? $evaluation['level_label'] }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Cabang</dt><dd class="text-right">{{ $submission->branch->name }}</dd></div>
                    <div class="flex justify-between gap-3"><dt class="text-slate-500">Area</dt><dd class="text-right">{{ $submission->branch->area->name }}</dd></div>
                </dl>
            </div>

            @if ($submission->status === SubmissionStatus::Disetujui)
                <div class="card p-5">
                    <h3 class="font-semibold text-slate-900">Nomor SBG</h3>
                    <p class="mt-1 text-xs text-slate-500">Diisi setelah transaksi diinput ke core system, agar SBG mudah dicocokkan dengan pengajuan ini.</p>
                    @if ($submission->sbg_number)
                        <p class="mt-3 rounded-xl bg-emerald-50 px-3 py-2 font-mono text-sm font-semibold text-emerald-800">{{ $submission->sbg_number }}</p>
                        <p class="mt-1 text-xs text-slate-500">Oleh {{ $submission->sbgUpdater?->name }} · {{ tanggal($submission->sbg_updated_at) }}</p>
                    @endif
                    @if ($canUpdateSbg)
                        <form method="POST" action="{{ route('archive.sbg', $submission) }}" class="mt-3 flex gap-2">
                            @csrf @method('PUT')
                            <input name="sbg_number" value="{{ $submission->sbg_number }}" placeholder="Nomor SBG" class="form-input" required>
                            <button class="btn btn-primary">Simpan</button>
                        </form>
                    @elseif (! $submission->sbg_number)
                        <p class="mt-3 rounded-xl bg-amber-50 px-3 py-2 text-sm text-amber-700">SBG belum diisi oleh cabang.</p>
                    @endif
                </div>
            @endif

            @if ($submission->requires_wet_signature && $submission->status === SubmissionStatus::Disetujui)
                <div class="card border-gold-500/40 p-5">
                    <h3 class="font-semibold text-slate-900">Tanda tangan basah Direktur PT {{ $submission->company->code }}</h3>
                    <p class="mt-1 text-xs text-slate-500">Admin mencetak lembar 1, meminta tanda tangan basah, memindainya secara manual, lalu mengunggah hasilnya.</p>
                    @if ($submission->wet_signature_path)
                        <a href="{{ route('archive.wet-signature.download', $submission) }}" download class="btn btn-secondary mt-3 w-full">Unduh lembar 1 bertanda tangan basah</a>
                        <p class="mt-1 text-xs text-slate-500">Diunggah {{ tanggal($submission->wet_signature_uploaded_at) }}</p>
                    @endif
                    @if ($user->isAdmin())
                        <form method="POST" action="{{ route('archive.wet-signature', $submission) }}" enctype="multipart/form-data" class="mt-3 space-y-2">
                            @csrf
                            <input type="file" name="file" accept=".pdf,.jpg,.jpeg,.png" required class="block w-full text-sm file:mr-3 file:rounded-lg file:border-0 file:bg-brand-50 file:px-3 file:py-2 file:font-semibold file:text-brand-700">
                            <p class="form-hint">PDF, JPG, atau PNG, maks. 10 MB.</p>
                            <button class="btn btn-primary w-full">{{ $submission->wet_signature_path ? 'Ganti hasil pindai' : 'Unggah hasil pindai' }}</button>
                        </form>
                    @endif
                </div>
            @endif
        </div>
    </div>
</x-layouts.app>
