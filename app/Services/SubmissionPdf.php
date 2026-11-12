<?php

namespace App\Services;

use App\Models\Submission;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * PDF final tiga lembar: lembar 1 memo, lembar 2 persetujuan lanjutan (Holding), lembar 3 lampiran.
 */
class SubmissionPdf
{
    public function __construct(private SignatureService $signatures) {}

    public function render(Submission $submission): string
    {
        $submission->loadMissing(['company', 'branch', 'product', 'collaterals.category', 'attachments', 'steps.decider', 'steps.signature', 'signatures']);

        $submitterSignature = $submission->signatures->firstWhere('action', 'mengajukan');
        $signatureImages = [];
        $qrCodes = [];

        foreach ($submission->signatures as $signature) {
            $signatureImages[$signature->id] = $this->signatures->imageDataUri($signature->image_path);
            $qrCodes[$signature->id] = $this->signatures->qrDataUri($this->signatures->verificationUrl($signature));
        }

        $imageAttachments = $submission->attachments
            ->filter(fn ($attachment) => $attachment->isImage() && Storage::exists($attachment->path))
            ->map(fn ($attachment) => [
                'label' => $attachment->type->label(),
                'name' => $attachment->original_name,
                'data' => 'data:'.$attachment->mime.';base64,'.base64_encode(Storage::get($attachment->path)),
            ])->values();

        $otherAttachments = $submission->attachments->reject(fn ($attachment) => $attachment->isImage())->values();

        return Pdf::loadView('pdf.submission', [
            'submission' => $submission,
            'sheetOneSteps' => $submission->steps->where('sheet', 1)->values(),
            'sheetTwoSteps' => $submission->steps->where('sheet', 2)->values(),
            'submitterSignature' => $submitterSignature,
            'signatureImages' => $signatureImages,
            'qrCodes' => $qrCodes,
            'imageAttachments' => $imageAttachments,
            'otherAttachments' => $otherAttachments,
        ])->setPaper('a4')->output();
    }
}
