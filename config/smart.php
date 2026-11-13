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
    | Pengingat unduh arsip
    |--------------------------------------------------------------------------
    |
    | Selang waktu (jam) pengingat unduh dokumen final kepada pengaju, Kepala Cabang,
    | dan Teller sampai dokumen diunduh.
    |
    */

    'archive_reminder_hours' => (int) env('SMART_ARCHIVE_REMINDER_HOURS', 5),

];
