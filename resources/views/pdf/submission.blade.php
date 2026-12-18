@php
    use App\Models\ApprovalStep;
    use App\Models\Submission;
    $company = $submission->company;
    $companyLogo = $company->logoDataUri();
    $stepStatus = [
        ApprovalStep::STATUS_APPROVED => 'Disetujui',
        ApprovalStep::STATUS_REJECTED => 'Ditolak',
        ApprovalStep::STATUS_RETURNED => 'Dikembalikan',
        ApprovalStep::STATUS_WAITING => 'Menunggu',
    ];
    $number = $submission->number ?? 'DRAF-'.$submission->id;
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $number }}</title>
    <style>
        @page { margin: 28px 36px 60px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5px; color: #1a1a1a; }
        .kop { border-bottom: 2px solid #282828; padding-bottom: 8px; margin-bottom: 10px; }
        .logo { width: 52px; height: 34px; padding-top: 18px; border-radius: 26px; color: #fff; font-weight: bold; font-size: 12px; text-align: center; line-height: 1; }
        .kop-name { font-size: 15px; font-weight: bold; }
        .muted { color: #5a5a5a; }
        h1 { font-size: 15px; text-align: center; margin: 6px 0 10px; letter-spacing: .5px; }
        h2 { font-size: 11px; margin: 12px 0 5px; }
        table { width: 100%; border-collapse: collapse; }
        .grid td, .grid th { border: 1px solid #9a9a9a; padding: 4px 6px; vertical-align: middle; }
        .grid th { background: #eeeeea; text-align: left; }
        .header td { padding: 1.5px 0; vertical-align: top; }
        .wet { background: #fcf8ec; }
        img.ttd { height: 34px; }
        table.plain td { border: 0 !important; padding: 0 !important; vertical-align: middle; }
        .qr { width: 48px; height: 48px; }
        .footer { position: fixed; bottom: -40px; left: 0; right: 0; border-top: 1px solid #999; padding-top: 4px; font-size: 8px; color: #5a5a5a; }
        .page-break { page-break-before: always; }
        .status { font-weight: bold; font-size: 10.5px; margin-top: 8px; }
        .attachment img { max-width: 100%; max-height: 640px; }
        .photo-grid { table-layout: fixed; }
        .photo-grid td { padding: 4px; text-align: center; vertical-align: top; font-size: 8px; }
        .photo-grid img { max-width: 100%; }
        .draft { position: fixed; top: 300px; left: 60px; font-size: 90px; color: rgba(0,0,0,0.06); transform: rotate(-35deg); }
    </style>
</head>
<body>
@if (! $submission->status->isFinal())<div class="draft">PRATINJAU</div>@endif

{{-- ================= LEMBAR 1: MEMO ================= --}}
<div class="footer"><table><tr><td>{{ $number }} · Dokumen dibuat otomatis oleh SMART. Pindai barcode/QR untuk memverifikasi tanda tangan digital.</td><td style="text-align:right">{{ $company->code }} · {{ $submission->branch->name }}</td></tr></table></div>
<div class="kop">
    <table><tr>
        <td style="width:62px">@if ($companyLogo)<img src="{{ $companyLogo }}" style="width:52px; height:52px; object-fit:contain">@else<div class="logo" style="background: {{ $company->logo_color }}">{{ $company->code }}</div>@endif</td>
        <td><div class="kop-name">{{ strtoupper($company->name) }}</div><div class="muted">{{ $submission->branch->name }}{{ $submission->branch->address ? ' · '.$submission->branch->address : '' }}</div></td>
    </tr></table>
</div>
<h1>MEMO DINAS DEVIASI</h1>

<table class="header">
    <tr><td style="width:90px">Nomor</td><td>: {{ $number }}</td></tr>
    <tr><td>Tanggal</td><td>: {{ ($submission->submitted_at ?? $submission->created_at)->translatedFormat('d F Y') }}</td></tr>
    @php $recipients = $submission->recipientLines(sheet: 1); @endphp
    <tr>
        <td>Kepada</td>
        <td>
            @if ($recipients === [])
                : -
            @else
                <table class="plain">
                    @foreach ($recipients as $recipient)
                        <tr><td style="width:8px">{{ $loop->first ? ':' : '' }}</td><td style="width:14px">{{ $loop->iteration }}.</td><td>{{ $recipient }}</td></tr>
                    @endforeach
                </table>
            @endif
        </td>
    </tr>
    <tr><td>Dari</td><td>: Kepala {{ $submission->branch->name }}</td></tr>
    <tr><td>Lampiran</td><td>: {{ $submission->attachments->count() }} berkas{{ $submission->activeLoans->isNotEmpty() ? ' + rincian pinjaman aktif nasabah' : '' }}</td></tr>
    <tr><td>Perihal</td><td>: Pengajuan {{ $submission->perihal() }}</td></tr>
</table>

<h2>A. Data nasabah</h2>
<table class="grid">
    <tr><td style="width:30%">Nama</td><td>{{ $submission->customer_name }}</td></tr>
    <tr><td>Alamat</td><td>{{ $submission->customer_address ?: '-' }}</td></tr>
</table>

<h2>B. Data transaksi dan deviasi</h2>
<table class="grid">
    <tr><td style="width:30%">Jenis transaksi / produk</td><td>{{ Submission::TRANSACTION_TYPES[$submission->transaction_type] }} / {{ $submission->product->name }}</td></tr>
</table>
<table class="grid" style="margin-top:6px">
    <tr><th style="width:4%">No</th><th>Barang jaminan</th><th style="width:9%">Jumlah</th><th style="width:22%">Kategori</th><th style="width:8%">Karatase</th><th style="width:15%">Berat kotor / bersih</th><th style="width:13%">Taksiran</th></tr>
    @foreach ($submission->collaterals as $item)
        <tr><td>{{ $loop->iteration }}</td><td>{{ $item->description }}@if ($item->unit_price !== null)<br><small>HPS {{ rupiah($item->unit_price) }} per unit</small>@endif</td><td>{{ $item->quantityLabel() }}</td><td>{{ $item->category->name }}</td><td>{{ $item->karatLabel() }}</td><td>{{ $item->weightLabel() }}</td><td style="text-align:right">{{ rupiah($item->appraisal, false) }}</td></tr>
    @endforeach
    <tr><td colspan="6" style="text-align:right"><strong>Total taksiran</strong> (karat / karat maks. × STLE {{ rupiah($submission->stle, false) }} × berat bersih@if ($submission->collaterals->contains(fn ($item) => $item->unit_price !== null)); barang HPS: harga HPS × jumlah@endif)</td><td style="text-align:right"><strong>{{ rupiah($submission->appraisal, false) }}</strong></td></tr>
</table>
<table class="grid" style="margin-top:6px">
    <tr><th style="width:30%">Komponen</th><th>Default</th><th>Diajukan</th><th>Keterangan</th></tr>
    <tr><td>Pembiayaan yang diajukan</td><td>maks. {{ rupiah($submission->loan_limit_normal, false) }}</td><td>{{ rupiah($submission->disbursement, false) }}</td><td>{{ in_array('limit', $submission->deviation_types ?? []) ? 'Deviasi Limit Transaksi' : 'Dalam limit Kepala Cabang' }}</td></tr>
    <tr><td>Total taksiran (STLE {{ rupiah($submission->stle, false) }})</td><td>{{ rupiah($submission->appraisal, false) }}</td><td>{{ rupiah($submission->appraisal, false) }}</td><td>Dihitung dari barang jaminan</td></tr>
    @php $defaultMaxFinancing = $submission->appraisal !== null && $submission->ltv_normal !== null ? round((float) $submission->appraisal * (float) $submission->ltv_normal / 100, 2) : null; @endphp
    <tr><td>Maksimal Pembiayaan</td><td>{{ rupiah($defaultMaxFinancing, false) }}</td><td>{{ rupiah($submission->maxFinancing(), false) }}</td><td>Total taksiran × {{ persen($submission->financingLtv()) }} ({{ $submission->ltv_requested === null ? 'default LTV' : 'LTV yang diajukan' }})</td></tr>
    <tr><td>LTV</td><td>{{ persen($submission->ltv_normal) }}</td><td>{{ persen($submission->ltv_requested ?? $submission->ltv_normal) }}</td><td>{{ in_array('ltv', $submission->deviation_types ?? []) ? 'Deviasi LTV' : 'Normal' }}</td></tr>
    <tr><td>Rate sewa</td><td>{{ persen($submission->rate_normal) }}</td><td>{{ persen($submission->rate_requested ?? $submission->rate_normal) }}</td><td>{{ in_array('rate', $submission->deviation_types ?? []) ? 'Deviasi Rate' : 'Normal' }}</td></tr>
    <tr><td>Biaya administrasi</td><td>{{ rupiah($submission->admin_fee_normal, false) }}</td><td>{{ rupiah($submission->admin_fee_requested ?? $submission->admin_fee_normal, false) }}</td><td>{{ in_array('admin', $submission->deviation_types ?? []) ? 'Deviasi Biaya Administrasi' : 'Normal' }}</td></tr>
    @if ($submission->activeLoans->isNotEmpty())
        <tr><td>Total pinjaman aktif nasabah</td><td>maks. {{ rupiah(config('smart.one_obligor_limit'), false) }}</td><td>{{ rupiah($submission->activeLoansTotal(), false) }} ({{ $submission->activeLoans->count() }} SBG)</td><td>{{ in_array('one_obligor', $submission->deviation_types ?? []) ? 'Deviasi One Obligor' : 'Normal' }}; rincian di lampiran</td></tr>
    @endif
</table>

@if ($submission->isPerpanjangan() && $submission->existing_facility)
    <h2>Fasilitas eksisting</h2>
    <table class="grid">
        @foreach (collect(Submission::EXISTING_FACILITY_FIELDS)->filter(fn ($label, $key) => filled($submission->existing_facility[$key] ?? null))->chunk(2) as $pair)
            <tr>@foreach ($pair as $key => $label)<td style="width:25%">{{ $label }}</td><td>{{ $submission->existing_facility[$key] }}</td>@endforeach</tr>
        @endforeach
    </table>
@endif

<h2>C. Alasan pengajuan</h2>
<ol style="margin:0; padding-left:16px">
    @foreach ($submission->reasons ?? [] as $reason)<li>{{ $reason }}</li>@endforeach
</ol>

<h2>D. Penandatanganan</h2>
<table class="sig">
    <tr>
        <td style="width:50%; vertical-align:top">
            <strong>Diajukan oleh</strong><br>
            @if ($submitterSignature)
                <table class="plain"><tr>
                    <td style="width:120px">@if ($signatureImages[$submitterSignature->id])<img class="ttd" src="{{ $signatureImages[$submitterSignature->id] }}">@endif</td>
                    <td style="width:56px"><img class="qr" src="{{ $qrCodes[$submitterSignature->id] }}"></td>
                    <td><strong>{{ $submitterSignature->signer_name }}</strong><br>{{ $submitterSignature->signer_position }}<br><span class="muted">{{ tanggal($submitterSignature->signed_at) }}</span></td>
                </tr></table>
            @else
                <span class="muted">Belum diajukan</span>
            @endif
        </td>
    </tr>
</table>
<p style="margin:8px 0 3px"><strong>Disetujui oleh</strong></p>
<table class="grid">
    <tr><th style="width:6%">Level</th><th style="width:26%">Jabatan / nama</th><th style="width:32%">Keputusan dan catatan</th><th style="width:36%">Tanda tangan dan waktu</th></tr>
    @forelse ($sheetOneSteps as $index => $step)
        @php $signature = $step->signature; @endphp
        <tr class="{{ $step->is_wet_signature ? 'wet' : '' }}">
            <td>{{ $index + 1 }}</td>
            <td>{{ $step->roleLabel() }}<br>{{ $step->officialName() }}</td>
            @if ($step->is_wet_signature)
                <td>Manual (tanpa akses SMART).<br>Ditandatangani setelah persetujuan Holding.</td>
                <td style="height:70px; vertical-align:top"><strong>Tanda tangan basah</strong><br><br><br>Nama: ..............................<br>Tanggal: ..........................</td>
            @else
                <td>{{ $stepStatus[$step->status] ?? $step->status }}<br>{{ $step->note }}</td>
                <td>
                    @if ($signature)
                        <table class="plain"><tr>
                            <td>@if ($signatureImages[$signature->id])<img class="ttd" src="{{ $signatureImages[$signature->id] }}">@endif<br><span class="muted">{{ tanggal($signature->signed_at) }}</span></td>
                            <td style="width:52px"><img class="qr" src="{{ $qrCodes[$signature->id] }}"></td>
                        </tr></table>
                    @elseif ($step->decided_at)
                        <span class="muted">{{ tanggal($step->decided_at) }}</span>
                    @endif
                </td>
            @endif
        </tr>
    @empty
        <tr><td colspan="4" class="muted">Rute approval dibentuk saat pengajuan diajukan.</td></tr>
    @endforelse
</table>
@if ($sheetTwoSteps->isNotEmpty())
    
@else
    <p class="status">Status: {{ strtoupper($submission->status->label()) }}{{ $submission->finished_at ? ' ('.tanggal($submission->finished_at).')' : '' }}</p>
@endif

{{-- ================= LEMBAR 2: PERSETUJUAN LANJUTAN ================= --}}
@if ($sheetTwoSteps->isNotEmpty())
    <div class="page-break"></div>
    <div class="kop">
        <table><tr>
            <td style="width:62px">@if ($companyLogo)<img src="{{ $companyLogo }}" style="width:52px; height:52px; object-fit:contain">@else<div class="logo" style="background: {{ $company->logo_color }}">{{ $company->code }}</div>@endif</td>
            <td><div class="kop-name">{{ strtoupper($company->name) }}</div><div class="muted">{{ $submission->branch->name }}</div></td>
        </tr></table>
    </div>
    <h1>LEMBAR PERSETUJUAN LANJUTAN</h1>
    <p class="muted" style="text-align:center; margin-top:-6px">Persetujuan tingkat Holding</p>
    <h2>Ringkasan pengajuan</h2>
    <table class="grid">
        <tr><td style="width:30%">Nomor memo</td><td>{{ $number }} (lembar 1)</td></tr>
        <tr><td>Perusahaan / cabang</td><td>{{ $company->name }} / {{ $submission->branch->name }}</td></tr>
        <tr><td>Nasabah</td><td>{{ $submission->customer_name }}</td></tr>
        <tr><td>Perihal</td><td>{{ $submission->perihal() }}</td></tr>
        <tr><td>Deviasi</td><td>Default LTV {{ persen($submission->ltv_normal) }}, diajukan {{ persen($submission->ltv_requested) }}; default rate {{ persen($submission->rate_normal) }}, diajukan {{ persen($submission->rate_requested ?? $submission->rate_normal) }}; pembiayaan yang diajukan {{ rupiah($submission->disbursement, false) }}@if ($submission->activeLoans->isNotEmpty()); total pinjaman aktif {{ rupiah($submission->activeLoansTotal(), false) }} ({{ $submission->activeLoans->count() }} SBG)@endif</td></tr>
        <tr><td>Persetujuan sebelumnya</td><td>{{ $sheetOneSteps->map(fn ($step) => $step->roleLabel().': '.($step->is_wet_signature ? 'tanda tangan basah di lembar 1' : ($stepStatus[$step->status] ?? $step->status)))->implode('; ') }}</td></tr>
    </table>
    <h2>Persetujuan lanjutan</h2>
    <table class="grid">
        <tr><th style="width:6%">Level</th><th style="width:26%">Jabatan / nama</th><th style="width:32%">Keputusan dan catatan</th><th style="width:36%">Tanda tangan dan waktu</th></tr>
        @foreach ($sheetTwoSteps as $index => $step)
            @php $signature = $step->signature; @endphp
            <tr>
                <td>{{ $sheetOneSteps->count() + $index + 1 }}</td>
                <td>{{ $step->roleLabel() }}<br>{{ $step->officialName() }}</td>
                <td>{{ $stepStatus[$step->status] ?? $step->status }}<br>{{ $step->note }}</td>
                <td>
                    @if ($signature)
                        <table class="plain"><tr>
                            <td>@if ($signatureImages[$signature->id])<img class="ttd" src="{{ $signatureImages[$signature->id] }}">@endif<br><span class="muted">{{ tanggal($signature->signed_at) }}</span></td>
                            <td style="width:52px"><img class="qr" src="{{ $qrCodes[$signature->id] }}"></td>
                        </tr></table>
                    @elseif ($step->decided_at)
                        <span class="muted">{{ tanggal($step->decided_at) }}</span>
                    @endif
                </td>
            </tr>
        @endforeach
    </table>
    <p class="status">Status akhir: {{ strtoupper($submission->status->label()) }}{{ $submission->finished_at ? ' ('.tanggal($submission->finished_at).')' : '' }}</p>
@endif

{{-- ================= LEMBAR 3: LAMPIRAN ================= --}}
@if ($submission->activeLoans->isNotEmpty())
    <div class="page-break"></div>
    <h1>LAMPIRAN · RINCIAN PINJAMAN AKTIF NASABAH</h1>
    <p class="muted" style="text-align:center; margin-top:-6px">{{ in_array('one_obligor', $submission->deviation_types ?? []) ? 'Dasar Deviasi One Obligor' : 'Pinjaman aktif nasabah' }} · memo {{ $number }}</p>
    <table class="grid" style="margin-bottom:6px">
        <tr><td style="width:30%">Nama nasabah</td><td>{{ $submission->customer_name }}</td></tr>
        <tr><td>Pembiayaan yang diajukan</td><td>{{ rupiah($submission->disbursement, false) }} ({{ $submission->product->name }})</td></tr>
    </table>
    <table class="grid">
        <tr><th style="width:6%">No</th><th style="width:26%">Tanggal pencairan</th><th>Nomor SBG</th><th style="width:28%; text-align:right">Nominal pinjaman</th></tr>
        @foreach ($submission->activeLoans as $loan)
            <tr><td>{{ $loop->iteration }}</td><td>{{ $loan->disbursed_on->translatedFormat('d F Y') }}</td><td>{{ $loan->sbg_number }}</td><td style="text-align:right">{{ rupiah($loan->amount, false) }}</td></tr>
        @endforeach
        <tr><td colspan="3" style="text-align:right"><strong>Total pinjaman aktif</strong> (batas One Obligor {{ rupiah(config('smart.one_obligor_limit'), false) }})</td><td style="text-align:right"><strong>{{ rupiah($submission->activeLoansTotal(), false) }}</strong></td></tr>
    </table>
@endif
@if ($submission->attachments->isNotEmpty())
    @foreach ($attachmentPages as $page)
        <div class="page-break"></div>
        <h1>LAMPIRAN {{ $loop->iteration }} · {{ strtoupper($page['label']) }}</h1>
        @if (count($page['images']) === 1)
            <p class="muted" style="text-align:center">{{ $page['images'][0]['name'] }}</p>
            <div class="attachment" style="text-align:center"><img src="{{ $page['images'][0]['data'] }}"></div>
        @else
            {{-- Beberapa foto barang jaminan dalam satu lembar. --}}
            <p class="muted" style="text-align:center">{{ count($page['images']) }} foto</p>
            <table class="photo-grid">
                @foreach (array_chunk($page['images'], $page['columns']) as $row)
                    <tr>
                        @foreach ($row as $image)
                            <td style="width:{{ floor(100 / $page['columns']) }}%">
                                <img src="{{ $image['data'] }}" style="max-height:{{ $page['max_height'] }}px">
                                <div class="muted">{{ $image['name'] }}</div>
                            </td>
                        @endforeach
                        @for ($i = count($row); $i < $page['columns']; $i++)<td style="width:{{ floor(100 / $page['columns']) }}%"></td>@endfor
                    </tr>
                @endforeach
            </table>
        @endif
    @endforeach
    @if ($otherAttachments->isNotEmpty())
        <div class="page-break"></div>
        <h1>LAMPIRAN BERKAS PDF</h1>
        <p class="muted" style="text-align:center">Berkas berikut tersimpan di SMART dan dapat diunduh dari halaman pengajuan.</p>
        <table class="grid">
            <tr><th>Jenis lampiran</th><th>Nama berkas</th></tr>
            @foreach ($otherAttachments as $attachment)<tr><td>{{ $attachment->type->label() }}</td><td>{{ $attachment->original_name }}</td></tr>@endforeach
        </table>
    @endif
@endif
</body>
</html>
