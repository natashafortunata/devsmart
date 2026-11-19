<?php

namespace App\Enums;

enum DeviationType: string
{
    case Ltv = 'ltv';
    case LimitTransaksi = 'limit';
    case Rate = 'rate';
    case BiayaAdministrasi = 'admin';

    public function label(): string
    {
        return match ($this) {
            self::Ltv => 'Deviasi LTV',
            self::LimitTransaksi => 'Deviasi Limit Transaksi',
            self::Rate => 'Deviasi Rate',
            self::BiayaAdministrasi => 'Deviasi Biaya Administrasi',
        };
    }
}
