<?php

namespace App\Notifications;

use Illuminate\Notifications\Notification;

/**
 * Notifikasi dalam aplikasi setiap kali kata sandi akun berubah (diganti sendiri atau direset Admin).
 */
class PasswordChangedNotification extends Notification
{
    public function __construct(
        public bool $byAdmin = false,
        public ?string $ipAddress = null,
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
        $when = now()->translatedFormat('d F Y H:i');

        return [
            'title' => $this->byAdmin ? 'Kata sandi direset Admin' : 'Kata sandi berhasil diubah',
            'message' => $this->byAdmin
                ? 'Kata sandi akun Anda direset Admin pada '.$when.'. Ganti kata sandi sementara tersebut saat masuk berikutnya.'
                : 'Kata sandi akun Anda diubah pada '.$when.($this->ipAddress ? ' dari alamat IP '.$this->ipAddress : '').'. Jika bukan Anda, segera hubungi Admin.',
            'kind' => 'warning',
            'url' => route('profile.password.edit'),
        ];
    }
}
