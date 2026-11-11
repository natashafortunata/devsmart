<?php

use Illuminate\Support\Carbon;

if (! function_exists('rupiah')) {
    /**
     * Format angka sebagai rupiah tanpa desimal, mis. 13.900.000.
     */
    function rupiah(mixed $value, bool $withPrefix = true): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return ($withPrefix ? 'Rp ' : '').number_format((float) $value, 0, ',', '.');
    }
}

if (! function_exists('persen')) {
    /**
     * Format persentase dengan dua angka di belakang koma, mis. 93,00%.
     */
    function persen(mixed $value): string
    {
        if ($value === null || $value === '') {
            return '-';
        }

        return number_format((float) $value, 2, ',', '.').'%';
    }
}

if (! function_exists('tanggal')) {
    /**
     * Format tanggal dan waktu Indonesia, mis. 22-10-2026 14:05:32.
     */
    function tanggal(mixed $value, bool $withTime = true): string
    {
        if ($value === null) {
            return '-';
        }

        return Carbon::parse($value)->format($withTime ? 'd-m-Y H:i:s' : 'd-m-Y');
    }
}
