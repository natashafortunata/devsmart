<?php

namespace App\Models;

use App\Models\Concerns\RecordsAudit;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Pengaturan sistem (kunci → nilai) yang diatur Admin di menu Pengaturan Sistem.
 */
#[Fillable(['key', 'value'])]
class AppSetting extends Model
{
    use RecordsAudit;

    public const IDLE_TIMEOUT_MINUTES = 'idle_timeout_minutes';

    /**
     * Batas waktu idle bawaan bila Admin belum mengaturnya.
     */
    public const DEFAULT_IDLE_TIMEOUT_MINUTES = 5;

    public const MIN_IDLE_TIMEOUT_MINUTES = 1;

    public static function get(string $key, ?string $default = null): ?string
    {
        return static::query()->where('key', $key)->value('value') ?? $default;
    }

    public static function put(string $key, ?string $value): self
    {
        $setting = static::firstOrNew(['key' => $key]);
        $setting->value = $value;
        $setting->save();

        return $setting;
    }

    /**
     * Lama idle (menit) sebelum pengguna dikeluarkan otomatis ke halaman login.
     */
    public static function idleTimeoutMinutes(): int
    {
        $minutes = (int) self::get(self::IDLE_TIMEOUT_MINUTES, (string) self::DEFAULT_IDLE_TIMEOUT_MINUTES);

        return min(max($minutes, self::MIN_IDLE_TIMEOUT_MINUTES), self::maxIdleTimeoutMinutes());
    }

    /**
     * Batas atas mengikuti umur sesi server (SESSION_LIFETIME), karena setelah itu sesi berakhir lebih dulu.
     */
    public static function maxIdleTimeoutMinutes(): int
    {
        return max((int) config('session.lifetime'), self::MIN_IDLE_TIMEOUT_MINUTES);
    }
}
