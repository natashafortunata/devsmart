<?php

namespace App\Services;

use App\Enums\AttachmentType;
use App\Models\Submission;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\Storage;

/**
 * PDF final tiga lembar: lembar 1 memo, lembar 2 persetujuan lanjutan (Holding), lembar 3 lampiran.
 */
class SubmissionPdf
{
    public function __construct(private SignatureService $signatures, private DeviationEvaluator $evaluator) {}

    public function render(Submission $submission): string
    {
        $submission->loadMissing(['company', 'branch', 'product', 'collaterals.category', 'activeLoans', 'attachments', 'steps.decider', 'steps.assignee', 'steps.signature', 'signatures']);

        // Pratinjau draf: nilai normal belum tersimpan (baru disimpan saat diajukan), jadi diambil dari master deviasi tanpa menyimpannya.
        if ($submission->status->isEditable() && $submission->ltv_normal === null) {
            $evaluation = $this->evaluator->evaluate(
                $submission->company,
                $submission->product_id,
                $submission->collaterals->pluck('collateral_category_id')->all(),
                $submission->disbursement !== null ? (float) $submission->disbursement : null,
                $submission->ltv_requested !== null ? (float) $submission->ltv_requested : null,
                $submission->rate_requested !== null ? (float) $submission->rate_requested : null,
                $submission->admin_fee_requested !== null ? (float) $submission->admin_fee_requested : null,
                $submission->activeLoansTotal(),
            );
            $submission = (clone $submission)->forceFill([
                'admin_fee_normal' => $evaluation['normals']['admin_fee'],
                'loan_limit_normal' => $evaluation['normals']['loan_limit'],
                'ltv_normal' => $evaluation['normals']['ltv'],
                'rate_normal' => $evaluation['normals']['rate'],
                'deviation_types' => array_keys($evaluation['deviations']),
            ]);
        }

        $submitterSignature = $submission->signatures->firstWhere('action', 'mengajukan');
        $signatureImages = [];
        $qrCodes = [];

        foreach ($submission->signatures as $signature) {
            $signatureImages[$signature->id] = $this->signatures->imageDataUri($signature->image_path);
            $qrCodes[$signature->id] = $this->signatures->qrDataUri($this->signatures->verificationUrl($signature));
        }

        $otherAttachments = $submission->attachments->reject(fn ($attachment) => $attachment->isImage())->values();

        return Pdf::loadView('pdf.submission', [
            'submission' => $submission,
            'sheetOneSteps' => $submission->steps->where('sheet', 1)->values(),
            'sheetTwoSteps' => $submission->steps->where('sheet', 2)->values(),
            'submitterSignature' => $submitterSignature,
            'signatureImages' => $signatureImages,
            'qrCodes' => $qrCodes,
            'attachmentPages' => $this->attachmentPages($submission),
            'otherAttachments' => $otherAttachments,
        ])->setPaper('a4')->output();
    }

    /**
     * Lembar lampiran gambar. Setiap gambar mendapat satu lembar, kecuali foto barang jaminan:
     * semua fotonya digabung dalam satu lembar (grid) di posisi foto pertama.
     *
     * @return list<array{label: string, columns: int, max_height: int, images: list<array{name: string, data: string}>}>
     */
    public function attachmentPages(Submission $submission): array
    {
        $pages = [];
        $collateralPage = null;

        foreach ($submission->attachments as $attachment) {
            if (! $attachment->isImage() || ! Storage::exists($attachment->path)) {
                continue;
            }

            $image = [
                'name' => $attachment->original_name,
                'data' => 'data:'.$attachment->mime.';base64,'.base64_encode(Storage::get($attachment->path)),
            ];

            if ($attachment->type === AttachmentType::FotoJaminan) {
                if ($collateralPage === null) {
                    $collateralPage = count($pages);
                    $pages[] = ['label' => $attachment->type->label(), 'images' => []];
                }
                $pages[$collateralPage]['images'][] = $image;

                continue;
            }

            $pages[] = ['label' => $attachment->type->label(), 'images' => [$image]];
        }

        return array_map(fn (array $page) => $page + self::gridFor(count($page['images'])), $pages);
    }

    /**
     * Ukuran grid agar semua gambar muat di satu halaman A4: 1 gambar penuh, 2–4 gambar dua kolom,
     * lebih dari itu tiga kolom; tinggi gambar dibagi rata per baris.
     *
     * @return array{columns: int, max_height: int}
     */
    public static function gridFor(int $count): array
    {
        $columns = match (true) {
            $count <= 1 => 1,
            $count <= 4 => 2,
            default => 3,
        };
        $rows = (int) ceil(max($count, 1) / $columns);

        return ['columns' => $columns, 'max_height' => $rows === 1 && $columns === 1 ? 640 : intdiv(900, $rows) - 24];
    }
}
