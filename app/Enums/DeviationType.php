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
}
