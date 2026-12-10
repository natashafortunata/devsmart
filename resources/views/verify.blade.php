<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#18355d">
    <title>Verifikasi tanda tangan · SMART</title>
    @vite(['resources/css/app.css'])
</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-4 antialiased">
<div class="w-full max-w-md">
    <p class="mb-4 text-center text-sm font-semibold tracking-widest text-brand-700 uppercase">SMART · Verifikasi tanda tangan</p>
    @if ($signature)
        <div class="card overflow-hidden">
            <div class="flex items-center gap-3 bg-emerald-600 px-6 py-4 text-white">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M9 12l2 2 4-4M12 3l8 4v5c0 5-3.5 8-8 9-4.5-1-8-4-8-9V7l8-4z"/></svg>
                <div>
                    <p class="text-lg font-bold">Tanda tangan valid</p>
                    <p class="text-sm text-emerald-100">Tercatat di sistem SMART</p>
                </div>
            </div>
            <div class="p-6">
                @if ($image)
                    <div class="flex h-28 items-center justify-center rounded-2xl border border-slate-200 bg-white"><img src="{{ $image }}" alt="Tanda tangan" class="max-h-24"></div>
                @endif
                <dl class="mt-5 space-y-3 text-sm">
                    @foreach ([
                        'Nama' => $signature->signer_name,
                        'Jabatan' => $signature->signer_position,
                        'Aksi' => ucfirst($signature->action),
                        'Nomor pengajuan' => $signature->submission->number,
                        'Perusahaan' => $signature->submission->company->name,
                        'Waktu' => tanggal($signature->signed_at),
                    ] as $label => $value)
                        <div class="flex justify-between gap-4 border-b border-slate-100 pb-2"><dt class="text-slate-500">{{ $label }}</dt><dd class="text-right font-semibold">{{ $value }}</dd></div>
                    @endforeach
                </dl>
            </div>
        </div>
    @else
        <div class="card overflow-hidden">
            <div class="flex items-center gap-3 bg-rose-600 px-6 py-4 text-white">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" stroke-width="2" viewBox="0 0 24 24"><path stroke-linecap="round" d="M6 6l12 12M18 6L6 18"/></svg>
                <p class="text-lg font-bold">Tanda tangan tidak valid</p>
            </div>
            <p class="p-6 text-sm text-slate-600">Kode verifikasi tidak ditemukan. Dokumen mungkin bukan hasil SMART atau sudah diubah.</p>
        </div>
    @endif
</div>
</body>
</html>
