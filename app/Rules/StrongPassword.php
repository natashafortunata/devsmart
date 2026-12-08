<?php

namespace App\Rules;

use App\Models\User;
use Closure;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Facades\Hash;
use Illuminate\Translation\PotentiallyTranslatedString;

/**
 * Kriteria kata sandi baru: minimal 8 karakter berisi huruf, angka, dan simbol dengan minimal 1 huruf besar; tidak memakai
 * informasi pribadi (nama/username); dan tidak sama dengan kata sandi sebelumnya.
 */
class StrongPassword implements ValidationRule
{
    public const MIN_LENGTH = 8;

    public function __construct(private User $user) {}

    /**
     * @param  Closure(string, ?string=): PotentiallyTranslatedString  $fail
     */
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        $password = (string) $value;

        if (mb_strlen($password) < self::MIN_LENGTH) {
            $fail('Kata sandi baru minimal '.self::MIN_LENGTH.' karakter.');
        }

        if (! preg_match('/\pL/u', $password) || ! preg_match('/\pN/u', $password) || ! preg_match('/[^\pL\pN\s]/u', $password)) {
            $fail('Kata sandi baru wajib kombinasi huruf, angka, dan simbol (mis. ~ ! * @ , . /).');
        }

        if (! preg_match('/\p{Lu}/u', $password)) {
            $fail('Kata sandi baru wajib mengandung minimal 1 huruf besar (A–Z).');
        }

        $lower = mb_strtolower($password);
        foreach (self::personalWords($this->user) as $word) {
            if (str_contains($lower, $word)) {
                $fail('Kata sandi baru tidak boleh memakai informasi pribadi seperti nama atau username.');
                break;
            }
        }

        if (filled($this->user->password) && Hash::check($password, $this->user->password)) {
            $fail('Kata sandi baru tidak boleh sama dengan kata sandi sebelumnya.');
        }
    }

    /**
     * Kata dari nama dan username (huruf kecil, minimal 3 karakter) yang tidak boleh ada di kata sandi.
     * Dipakai juga oleh pemeriksaan langsung di browser.
     *
     * @return list<string>
     */
    public static function personalWords(User $user): array
    {
        $words = preg_split('/[^\pL\pN]+/u', mb_strtolower($user->name.' '.$user->username), -1, PREG_SPLIT_NO_EMPTY) ?: [];
        $words[] = mb_strtolower((string) $user->username);

        return collect($words)
            ->filter(fn (string $word) => mb_strlen($word) >= 3)
            ->unique()
            ->values()
            ->all();
    }

    /**
     * Ringkasan kriteria untuk ditampilkan di formulir.
     */
    public static function hint(): string
    {
        return 'Minimal '.self::MIN_LENGTH.' karakter, kombinasi huruf, angka, dan simbol (mis. ~ ! * @ , . /), minimal 1 huruf besar, tidak memakai nama/username, dan berbeda dari kata sandi sebelumnya.';
    }
}
