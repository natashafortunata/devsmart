<?php

namespace Database\Seeders;

use App\Models\Area;
use App\Models\Branch;
use App\Models\Company;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Mengimpor perusahaan, area, dan cabang dari Master Cabang (Gadai ERP).
 *
 * Aman dijalankan berulang: data dicocokkan dengan kode ERP, lalu diperbarui atau ditambahkan.
 * Holding GHA (kode PT A00) dilewati karena bukan perusahaan gadai pengaju deviasi.
 */
class BranchMasterSeeder extends Seeder
{
    private const HOLDING_ERP_CODE = 'A00';

    /**
     * @var array<string, string>
     */
    private const LOGO_COLORS = [
        'GHTS' => '#B08934', 'GCDA' => '#1F6FB2', 'GCAM' => '#2E8B57',
        'GJRM' => '#8E44AD', 'GCTA' => '#C0392B', 'GTAM' => '#16A085',
    ];

    public function run(): void
    {
        $path = database_path('data/master_cabang_erp.csv');
        $handle = fopen($path, 'r') ?: throw new RuntimeException("File {$path} tidak dapat dibuka.");
        $header = fgetcsv($handle, escape: '');

        $counts = ['companies' => 0, 'areas' => 0, 'branches' => 0];

        while (($values = fgetcsv($handle, escape: '')) !== false) {
            if ($values === [null] || count($values) < count($header)) {
                continue;
            }

            $row = array_combine($header, array_map('trim', $values));

            if ($row['kode_pt'] === self::HOLDING_ERP_CODE) {
                continue;
            }

            preg_match('/\(([A-Z0-9]+)\)\s*$/', $row['nama_pt'], $matches);
            $companyCode = $matches[1] ?? $row['kode_pt'];

            $company = Company::where('erp_code', $row['kode_pt'])->first() ?? Company::firstOrNew(['code' => $companyCode]);
            if (! $company->exists) {
                $counts['companies']++;
            }
            $company->fill([
                'code' => $companyCode,
                'erp_code' => $row['kode_pt'],
                'name' => $this->companyName($row['nama_pt']),
                'logo_color' => $company->logo_color ?? self::LOGO_COLORS[$companyCode] ?? '#2D66AB',
                'director_has_access' => $company->exists ? $company->director_has_access : $companyCode !== 'GHTS',
            ])->save();

            $area = Area::firstOrNew(['code' => $row['kode_area']]);
            if (! $area->exists) {
                $counts['areas']++;
            }
            $area->fill(['company_id' => $company->id, 'name' => 'Area '.$this->title($row['nama_area'])])->save();

            $branch = Branch::firstOrNew(['code' => $row['kode_cabang']]);
            if (! $branch->exists) {
                $counts['branches']++;
            }
            $branch->fill([
                'company_id' => $company->id,
                'area_id' => $area->id,
                'name' => $this->branchName($row['nama_cabang']),
            ])->save();
        }

        fclose($handle);

        $this->command?->info("Master cabang ERP: {$counts['companies']} perusahaan, {$counts['areas']} area, {$counts['branches']} cabang baru.");
    }

    /**
     * "PT GADAI CAHAYA DANA ABADI (GCDA)" menjadi "PT Gadai Cahaya Dana Abadi".
     */
    private function companyName(string $erpName): string
    {
        $name = trim(preg_replace('/\([^)]*\)\s*$/', '', $erpName));

        return preg_replace('/^Pt\b/', 'PT', $this->title($name));
    }

    /**
     * "BANDUNG - RANCAMANYAR" menjadi "Cabang Bandung - Rancamanyar"; "HO GCDA" tetap "HO GCDA".
     */
    private function branchName(string $erpName): string
    {
        return str_starts_with($erpName, 'HO ') ? $erpName : 'Cabang '.$this->title($erpName);
    }

    /**
     * Title case dengan singkatan perusahaan (GHTS, GCDA, ...) tetap huruf besar.
     */
    private function title(string $value): string
    {
        return collect(explode(' ', Str::lower($value)))
            ->map(fn (string $word) => array_key_exists(Str::upper($word), self::LOGO_COLORS) ? Str::upper($word) : Str::ucfirst($word))
            ->implode(' ');
    }
}
