<?php

namespace App\Console\Commands;

use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\Submission;
use App\Models\User;
use App\Notifications\SubmissionNotification;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;

/**
 * Dijalankan scheduler sekali sehari: pengingat nomor SBG, pengingat unduh arsip, dan penghapusan arsip 1 tahun.
 */
#[Signature('smart:reminders')]
#[Description('Kirim pengingat nomor SBG dan unduh arsip, serta hapus arsip berumur 1 tahun yang sudah diunduh')]
class SendReminders extends Command
{
    public function handle(): int
    {
        $sbgCount = 0;
        Submission::with('branch')
            ->where('status', SubmissionStatus::Disetujui)
            ->whereNull('sbg_number')
            ->where('finished_at', '<=', now()->subDay())
            ->each(function (Submission $submission) use (&$sbgCount): void {
                $this->notifyBranch($submission, 'Nomor SBG belum diisi', 'Isi nomor SBG untuk '.$submission->number.' setelah transaksi diinput ke core system.');
                $sbgCount++;
            });

        $deleted = 0;
        $archiveReminders = 0;
        Submission::with('branch')
            ->whereIn('status', [SubmissionStatus::Disetujui, SubmissionStatus::Ditolak])
            ->where('finished_at', '<=', now()->subYear())
            ->each(function (Submission $submission) use (&$deleted, &$archiveReminders): void {
                if ($submission->downloads()->where('counts_for_retention', true)->exists()) {
                    Storage::deleteDirectory('arsip/'.$submission->id);
                    Storage::deleteDirectory('lampiran/'.$submission->id);
                    $submission->delete();
                    $deleted++;

                    return;
                }

                $this->notifyBranch($submission, 'Arsip belum diunduh', 'Arsip '.$submission->number.' sudah berumur 1 tahun. Unduh PDF final agar arsip dapat dibersihkan dari SMART.');
                $archiveReminders++;
            });

        $this->info("Pengingat SBG: {$sbgCount}, pengingat arsip: {$archiveReminders}, arsip dihapus: {$deleted}.");

        return self::SUCCESS;
    }

    private function notifyBranch(Submission $submission, string $title, string $message): void
    {
        Notification::send(
            User::where('branch_id', $submission->branch_id)->whereIn('role', [Role::KepalaCabang, Role::Teller])->where('is_active', true)->get()
                ->push($submission->submitter)->filter()->unique('id'),
            new SubmissionNotification($submission, $title, $message, 'warning'),
        );
    }
}
