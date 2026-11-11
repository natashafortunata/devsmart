<?php

namespace App\Enums;

/**
 * Level wewenang pada master deviasi, dari terendah (Kepala Cabang) sampai tertinggi.
 */
enum ApprovalLevel: string
{
    case KepalaCabang = 'kepala_cabang';
    case AreaManager = 'area_manager';
    case Gm = 'gm';
    case GmDirekturUtama = 'gm_direktur_utama';
    case DirekturUtama = 'direktur_utama';
    case DirekturUtamaKeuangan = 'direktur_utama_keuangan';

    public function rank(): int
    {
        return match ($this) {
            self::KepalaCabang => 0,
            self::AreaManager => 1,
            self::Gm => 2,
            self::GmDirekturUtama, self::DirekturUtama => 3,
            self::DirekturUtamaKeuangan => 4,
        };
    }

    public function label(): string
    {
        return match ($this) {
            self::KepalaCabang => 'Kepala Cabang',
            self::AreaManager => 'Area Manager',
            self::Gm => 'GM Sales & Distribution',
            self::GmDirekturUtama => 'GM S&D & Direktur Utama',
            self::DirekturUtama => 'Direktur Utama',
            self::DirekturUtamaKeuangan => 'Direktur Utama & Direktur Keuangan',
        };
    }

    public function reachesDirekturUtama(): bool
    {
        return $this->rank() >= 3;
    }

    /**
     * @param  array<int, self>  $levels
     */
    public static function highest(array $levels): self
    {
        return collect($levels)->sortByDesc(fn (self $level) => $level->rank())->first() ?? self::KepalaCabang;
    }

    /**
     * @return array<string, string>
     */
    public static function loanOptions(): array
    {
        return collect([self::KepalaCabang, self::AreaManager, self::Gm, self::DirekturUtama, self::DirekturUtamaKeuangan])
            ->mapWithKeys(fn (self $level) => [$level->value => $level->label()])->all();
    }

    /**
     * @return array<string, string>
     */
    public static function rateLtvOptions(): array
    {
        return collect([self::KepalaCabang, self::AreaManager, self::GmDirekturUtama])
            ->mapWithKeys(fn (self $level) => [$level->value => $level->label()])->all();
    }
}
