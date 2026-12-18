<?php

namespace App\Services;

use App\Enums\HpsType;
use App\Models\Company;
use App\Models\MarketPrice;
use App\Models\MarketPriceUpload;
use App\Models\User;
use App\Support\XlsxReader;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Mengimpor format upload Master HPS (Handphone atau Laptop). Seluruh baris diperiksa dulu; bila ada yang
 * salah tidak ada yang disimpan. Bila berhasil, data HPS sebelumnya dari jenis yang sama otomatis nonaktif.
 */
class HpsImporter
{
    private const MAX_ROWS = 20_000;

    private const MAX_ERRORS = 10;

    /**
     * @throws ValidationException
     */
    public function import(HpsType $type, UploadedFile $file, User $user): MarketPriceUpload
    {
        $rows = $this->rows($type, $file);

        return DB::transaction(function () use ($type, $file, $user, $rows): MarketPriceUpload {
            MarketPriceUpload::where('type', $type)->where('is_active', true)->update(['is_active' => false]);
            MarketPrice::where('type', $type)->where('is_active', true)->update(['is_active' => false]);

            $upload = MarketPriceUpload::create([
                'type' => $type,
                'file_name' => $file->getClientOriginalName(),
                'row_count' => count($rows),
                'uploaded_by' => $user->id,
                'is_active' => true,
            ]);

            $now = now();
            foreach (array_chunk($rows, 500) as $chunk) {
                MarketPrice::insert(array_map(fn (array $row) => $row + [
                    'market_price_upload_id' => $upload->id,
                    'type' => $type->value,
                    'is_active' => true,
                    'created_at' => $now,
                    'updated_at' => $now,
                ], $chunk));
            }

            return $upload;
        });
    }

    /**
     * Baris siap simpan dari berkas; kolom dikenali dari judulnya sehingga urutan kolom boleh berbeda
     * dan kolom tambahan diabaikan.
     *
     * @return array<int, array<string, string|float|null>>
     *
     * @throws ValidationException
     */
    private function rows(HpsType $type, UploadedFile $file): array
    {
        try {
            $sheet = XlsxReader::rows($file->getRealPath());
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages(['file' => $exception->getMessage()]);
        }

        $columns = $type->columns();
        $headerIndex = null;
        $positions = [];

        foreach ($sheet as $index => $cells) {
            $headers = array_map(fn (string $value) => preg_replace('/\s+/', ' ', strtoupper(trim($value))), $cells);
            if (in_array('MERK', $headers, true) && in_array('HARGA', $headers, true)) {
                $headerIndex = $index;
                foreach ($headers as $position => $header) {
                    if (array_key_exists($header, $columns) && $columns[$header] !== null) {
                        $positions[$columns[$header]] = $position;
                    }
                }
                break;
            }
        }

        $missing = array_keys(array_filter($columns, fn (?string $field, string $header) => $field !== null && $header !== 'NAMA PT' && ! isset($positions[$field]), ARRAY_FILTER_USE_BOTH));
        if ($headerIndex === null || $missing !== []) {
            throw ValidationException::withMessages(['file' => 'Kolom '.implode(', ', $missing ?: ['MERK', 'HARGA']).' tidak ditemukan. Gunakan format upload HPS '.$type->label().'.']);
        }

        $companyCodes = Company::pluck('code')->map(fn (string $code) => strtoupper($code))->all();
        $value = fn (array $cells, string $field) => isset($positions[$field]) ? trim($cells[$positions[$field]] ?? '') : '';
        $optional = fn (array $cells, string $field) => in_array($value($cells, $field), ['', '-'], true) ? null : $value($cells, $field);
        $rows = [];
        $errors = [];

        foreach ($sheet as $line => $cells) {
            if ($line <= $headerIndex || implode('', array_map('trim', $cells)) === '') {
                continue;
            }

            $brand = strtoupper($value($cells, 'brand'));
            $model = strtoupper($value($cells, 'model'));
            $scope = strtoupper($value($cells, 'company_scope')) ?: MarketPrice::ALL_COMPANIES;
            $price = $this->price($value($cells, 'price'));

            $problems = array_filter([
                $brand === '' ? 'MERK kosong' : null,
                $model === '' ? 'TYPE kosong' : null,
                $price === null ? 'HARGA harus angka lebih dari 0' : null,
                $scope !== MarketPrice::ALL_COMPANIES && ! in_array($scope, $companyCodes, true) ? 'NAMA PT "'.$scope.'" tidak dikenal (isi ALL atau kode PT)' : null,
            ]);

            if ($problems !== []) {
                $errors[] = 'Baris '.$line.': '.implode('; ', $problems).'.';
                if (count($errors) >= self::MAX_ERRORS) {
                    break;
                }

                continue;
            }

            $rows[] = [
                'company_scope' => $scope,
                'brand' => mb_substr($brand, 0, 100),
                'model' => mb_substr($model, 0, 150),
                'series' => $this->limit($optional($cells, 'series'), 100),
                'ram' => $this->limit($optional($cells, 'ram'), 30),
                'storage' => $this->limit($optional($cells, 'storage'), 30),
                'storage_type' => $this->limit($optional($cells, 'storage_type'), 30),
                'vga' => $this->limit($optional($cells, 'vga'), 100),
                'year' => $this->limit($optional($cells, 'year'), 10),
                'price' => $price,
            ];

            if (count($rows) > self::MAX_ROWS) {
                throw ValidationException::withMessages(['file' => 'Berkas melebihi '.number_format(self::MAX_ROWS, 0, ',', '.').' baris.']);
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages(['file' => array_merge(['Data HPS tidak disimpan. Perbaiki baris berikut lalu upload ulang:'], $errors)]);
        }

        if ($rows === []) {
            throw ValidationException::withMessages(['file' => 'Berkas tidak berisi data HPS di bawah judul kolom.']);
        }

        return $rows;
    }

    /**
     * Harga dari sel Excel: angka mentah (490000) atau teks berformat ("Rp 1.450.000").
     */
    private function price(string $raw): ?float
    {
        $price = is_numeric($raw) ? (float) $raw : (float) preg_replace('/\D/', '', preg_replace('/[.,]00$/', '', $raw) ?? '');

        return $price > 0 ? round($price, 2) : null;
    }

    private function limit(?string $value, int $length): ?string
    {
        return $value === null ? null : mb_substr(strtoupper($value), 0, $length);
    }
}
