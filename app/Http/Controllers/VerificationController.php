<?php

namespace App\Http\Controllers;

use App\Models\Signature;
use App\Services\SignatureService;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Halaman verifikasi hasil scan barcode/QR; dapat dibuka publik tanpa login untuk audit dan kontrol.
 */
class VerificationController extends Controller
{
    public function show(string $code, SignatureService $signatures): Response
    {
        $signature = Signature::with('submission.company', 'submission.branch')->where('verification_code', $code)->first();

        return Inertia::render('Verify', [
            'signature' => $signature === null ? null : [
                'image' => $signatures->imageDataUri($signature->image_path),
                'details' => [
                    ['label' => 'Nama', 'value' => $signature->signer_name],
                    ['label' => 'Jabatan', 'value' => $signature->signer_position],
                    ['label' => 'Aksi', 'value' => ucfirst($signature->action)],
                    ['label' => 'Nomor pengajuan', 'value' => $signature->submission->number],
                    ['label' => 'Perusahaan', 'value' => $signature->submission->company->name],
                    ['label' => 'Waktu', 'value' => tanggal($signature->signed_at)],
                ],
            ],
        ]);
    }
}
