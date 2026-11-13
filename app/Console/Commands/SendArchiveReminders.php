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
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Notifications\DatabaseNotification;
use Illuminate\Support\Facades\Notification;

/**
 * Dijalankan scheduler setiap jam. Dokumen final yang belum diunduh pengaju, Kepala Cabang, atau Teller
 * diingatkan setiap 5 jam (config smart.archive_reminder_hours) sampai diunduh. Pengingat baru
 * menggantikan pengingat sebelumnya yang belum dibaca, agar notifikasi tidak menumpuk.
 */
#[Signature('smart:archive-reminders')]
#[Description('Kirim pengingat unduh arsip/dokumen final setiap 5 jam sampai diunduh')]
class SendArchiveReminders extends Command
{
    public const TITLE = 'Arsip belum diunduh';

    public function handle(): int
    {
        $hours = max(1, (int) config('smart.archive_reminder_hours'));
        $due = now()->subHours($hours);
        $sent = 0;

        Submission::with(['branch', 'submitter'])
            ->whereIn('status', [SubmissionStatus::Disetujui, SubmissionStatus::Ditolak])
            ->whereNotNull('final_pdf_path')
            ->whereDoesntHave('downloads', fn (Builder $query) => $query->where('counts_for_retention', true))
            ->where(fn (Builder $query) => $query
                ->where(fn (Builder $first) => $first->whereNull('archive_reminded_at')->where('finished_at', '<=', $due))
                ->orWhere('archive_reminded_at', '<=', $due))
            ->each(function (Submission $submission) use (&$sent): void {
                $this->remind($submission);
                $sent++;
            });

        $this->info("Pengingat unduh arsip: {$sent}.");

        return self::SUCCESS;
    }

    private function remind(Submission $submission): void
    {
        $recipients = User::where('branch_id', $submission->branch_id)
            ->whereIn('role', [Role::KepalaCabang, Role::Teller])
            ->where('is_active', true)
            ->get()
            ->push($submission->submitter)
            ->filter()
            ->unique('id');

        DatabaseNotification::query()
            ->where('type', SubmissionNotification::class)
            ->whereNull('read_at')
            ->whereIn('notifiable_id', $recipients->pluck('id'))
            ->where('data', 'like', '%"submission_id":'.$submission->id.',%')
            ->where('data', 'like', '%"title":"'.self::TITLE.'"%')
            ->delete();

        $age = $submission->finished_at?->lte(now()->subYear()) ? ' Arsip sudah berumur 1 tahun; setelah diunduh, arsip dibersihkan dari SMART.' : '';

        Notification::send($recipients, new SubmissionNotification(
            $submission,
            self::TITLE,
            'Dokumen final '.$submission->number.' ('.$submission->status->label().') belum diunduh. Unduh PDF-nya dari menu Arsip.'.$age,
            'warning',
        ));

        $submission->forceFill(['archive_reminded_at' => now()])->saveQuietly();
    }
}
