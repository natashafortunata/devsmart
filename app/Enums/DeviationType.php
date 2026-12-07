<?php

namespace App\Enums;

enum DeviationType: string
{
    case Ltv = 'ltv';
    case LimitTransaksi = 'limit';
    case Rate = 'rate';
    case BiayaAdministrasi = 'admin';
    case OneObligor = 'one_obligor';

    public function label(): string
    {
        return match ($this) {
            self::Ltv => 'Deviasi LTV',
            self::LimitTransaksi => 'Deviasi Limit Transaksi',
            self::Rate => 'Deviasi Rate',
            self::BiayaAdministrasi => 'Deviasi Biaya Administrasi',
            self::OneObligor => 'Deviasi One Obligor',
        };
    }

    /**
     * Nama singkat pada checklist jenis deviasi di formulir pengajuan.
     */
    public function shortLabel(): string
    {
        return match ($this) {
            self::BiayaAdministrasi => 'Biaya Administrasi',
            self::Rate => 'Sewa (Rate)',
            self::LimitTransaksi => 'Limit Transaksi',
            self::Ltv => 'LTV',
            self::OneObligor => 'One Obligor',
        };
    }

    /**
     * Penjelasan singkat kapan deviasi ini terjadi, ditampilkan di checklist.
     */
    public function hint(): string
    {
        return match ($this) {
            self::BiayaAdministrasi => 'Biaya administrasi di bawah normal SE 018',
            self::Rate => 'Rate sewa di bawah default rate',
            self::LimitTransaksi => 'Pencairan di atas limit Kepala Cabang',
            self::Ltv => 'LTV di atas default LTV',
            self::OneObligor => 'Total pinjaman aktif di atas batas One Obligor',
        };
    }

    /**
     * Urutan pilihan pada checklist jenis deviasi (Deviasi STLE ditunda, tidak termasuk).
     *
     * @return array<int, self>
     */
    public static function checklist(): array
    {
        return [self::BiayaAdministrasi, self::Rate, self::LimitTransaksi, self::Ltv, self::OneObligor];
    }
}
