<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Perusahaan Holding
    |--------------------------------------------------------------------------
    |
    | Nama perusahaan induk yang ditulis di bagian "Kepada" memo untuk pejabat
    | Holding (Direktur Utama dan Direktur Keuangan).
    |
    */

    'holding_name' => env('SMART_HOLDING_NAME', 'PT. Gemilang Hartadinata Abadi'),

    /*
    |--------------------------------------------------------------------------
    | Karatase maksimal
    |--------------------------------------------------------------------------
    |
    | Pembagi karatase pada rumus taksiran: (karat / karat maksimal) x STLE x berat bersih.
    |
    */

    'max_karat' => 24,

    /*
    |--------------------------------------------------------------------------
    | Deviasi One Obligor
    |--------------------------------------------------------------------------
    |
    | Nasabah dengan total pinjaman aktif di atas batas ini yang mengajukan pinjaman lagi menjadi
    | Deviasi One Obligor, disetujui sampai Direktur Utama & Direktur Keuangan.
    |
    */

    'one_obligor_limit' => (int) env('SMART_ONE_OBLIGOR_LIMIT', 250_000_000),

    /*
    |--------------------------------------------------------------------------
    | Pengingat unduh arsip
    |--------------------------------------------------------------------------
    |
    | Selang waktu (jam) pengingat unduh dokumen final kepada pengaju, Kepala Cabang,
    | dan Teller sampai dokumen diunduh.
    |
    */

    'archive_reminder_hours' => (int) env('SMART_ARCHIVE_REMINDER_HOURS', 5),

];
