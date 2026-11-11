<?php

namespace App\Enums;

enum DeviationType: string
{
    case Ltv = 'ltv';
    case LimitTransaksi = 'limit';
    case Rate = 'rate';

    public function label(): string
    {
        return match ($this) {
            self::Ltv => 'Deviasi LTV',
            self::LimitTransaksi => 'Deviasi Limit Transaksi',
            self::Rate => 'Deviasi Rate',
        };
    }
}
