<?php

namespace App\Http\Controllers;

use App\Models\Signature;
use App\Services\SignatureService;
use Illuminate\View\View;

/**
 * Halaman verifikasi hasil scan barcode/QR; dapat dibuka publik tanpa login untuk audit dan kontrol.
 */
class VerificationController extends Controller
{
    public function show(string $code, SignatureService $signatures): View
    {
        $signature = Signature::with('submission.company', 'submission.branch')->where('verification_code', $code)->first();

        return view('verify', [
            'signature' => $signature,
            'image' => $signature ? $signatures->imageDataUri($signature->image_path) : null,
        ]);
    }
}
