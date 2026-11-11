<?php

namespace App\Notifications;

use App\Models\Submission;
use Illuminate\Notifications\Notification;

/**
 * Notifikasi dalam aplikasi untuk setiap perubahan status dan pengingat.
 */
class SubmissionNotification extends Notification
{
    public function __construct(
        public Submission $submission,
        public string $title,
        public string $message,
        public string $kind = 'info',
    ) {}

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array<string, mixed>
     */
    public function toArray(object $notifiable): array
    {
        return [
            'submission_id' => $this->submission->id,
            'title' => $this->title,
            'message' => $this->message,
            'kind' => $this->kind,
            'url' => route('submissions.show', $this->submission),
        ];
    }
}
