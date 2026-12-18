<?php

namespace App\Enums;

/**
 * Jenis Harga Pasar Setempat (HPS) barang elektronik. Barang jaminan kategori HPS ditaksir dari harga HPS
 * yang berlaku saat pengajuan, bukan dari karat dan berat.
 */
enum HpsType: string
{
    case Handphone = 'hp';
    case Laptop = 'laptop';

    public function label(): string
    {
        return match ($this) {
            self::Handphone => 'Handphone',
            self::Laptop => 'Laptop',
        };
    }

    /**
     * Kolom format upload (judul kolom Excel => kolom tabel market_prices). Format HP dan Laptop dipisahkan.
     *
     * @return array<string, string|null>
     */
    public function columns(): array
    {
        $common = ['NO' => null, 'NAMA PT' => 'company_scope', 'MERK' => 'brand', 'TYPE' => 'model', 'SERIES' => 'series', 'RAM' => 'ram', 'STORAGE' => 'storage'];

        return match ($this) {
            self::Handphone => $common + ['HARGA' => 'price'],
            self::Laptop => $common + ['TYPE STORAGE' => 'storage_type', 'VGA' => 'vga', 'TAHUN' => 'year', 'HARGA' => 'price'],
        };
    }

    /**
     * Contoh baris pada format upload.
     *
     * @return array<int, array<int, string|int>>
     */
    public function exampleRows(): array
    {
        return match ($this) {
            self::Handphone => [
                [1, 'ALL', 'SAMSUNG', 'GALAXY A54 5G', 'SM-A546E', 8, 256, 3_500_000],
                [2, 'GCDA', 'XIAOMI', 'REDMI NOTE 13', '-', 8, 128, 1_900_000],
            ],
            self::Laptop => [
                [1, 'ALL', 'ASUS', 'VIVOBOOK 14', 'A1404ZA', 8, 512, 'SSD', 'INTEL UHD', 2023, 4_200_000],
                [2, 'GCDA', 'LENOVO', 'IDEAPAD SLIM 3', '15IAH8', 16, 512, 'SSD', 'INTEL UHD', 2024, 5_100_000],
            ],
        };
    }
}
