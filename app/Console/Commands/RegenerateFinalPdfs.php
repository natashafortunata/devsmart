<?php

namespace App\Console\Commands;

use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Services\SubmissionWorkflow;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Membuat ulang PDF final yang sudah tersimpan dengan format memo terbaru. Data pengajuan, tanda tangan,
 * dan kode verifikasi QR tidak berubah; setiap pembuatan ulang dicatat di riwayat pengajuan.
 */
#[Signature('smart:regenerate-pdfs {--dry-run : Tampilkan jumlah PDF tanpa membuat ulang}')]
#[Description('Buat ulang PDF final arsip dengan format memo terbaru')]
class RegenerateFinalPdfs extends Command
{
    public function handle(SubmissionWorkflow $workflow): int
    {
        $query = Submission::query()
            ->whereIn('status', [SubmissionStatus::Disetujui, SubmissionStatus::Ditolak])
            ->whereNotNull('final_pdf_path')
            ->orderBy('id');

        $total = $query->count();

        if ($this->option('dry-run')) {
            $this->info("PDF final yang akan dibuat ulang: {$total}.");

            return self::SUCCESS;
        }

        $done = 0;
        $failed = [];

        $query->each(function (Submission $submission) use ($workflow, &$done, &$failed): void {
            try {
                $workflow->storeFinalPdf($submission);
                $workflow->log($submission, null, 'pdf_dibuat_ulang', 'PDF final dibuat ulang dengan format memo terbaru; isi dan tanda tangan tidak berubah.');
                $done++;
            } catch (\Throwable $exception) {
                $failed[] = $submission->number.': '.$exception->getMessage();
            }
        });

        $this->info("PDF final dibuat ulang: {$done} dari {$total}.");
        foreach ($failed as $message) {
            $this->error('Gagal '.$message);
        }

        return $failed === [] ? self::SUCCESS : self::FAILURE;
    }
}
