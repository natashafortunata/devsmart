<?php

namespace App\Services;

use App\Enums\ApprovalLevel;
use App\Enums\DeviationType;
use App\Models\Company;
use App\Models\LoanLimit;
use App\Models\LtvLimit;
use App\Models\RateLimit;

/**
 * Membandingkan nilai yang diinput user dengan master deviasi untuk menandai deviasi
 * dan menentukan level approval tertinggi. Sistem tidak menghitung rumus taksiran/LTV.
 */
class DeviationEvaluator
{
    /**
     * @return array{
     *     normals: array{loan_limit: float|null, ltv: float|null, rate: float|null, stle: float|null},
     *     deviations: array<string, array{label: string, level: string, level_label: string}>,
     *     level: string,
     *     level_label: string,
     *     reaches_direktur_utama: bool,
     *     errors: array<int, string>
     * }
     */
    public function evaluate(Company $company, ?int $productId, ?int $categoryId, ?float $disbursement, ?float $ltv, ?float $rate): array
    {
        $deviations = [];
        $errors = [];
        $normals = ['loan_limit' => null, 'ltv' => null, 'rate' => null, 'stle' => $company->currentStle()];

        if ($productId) {
            $loanRows = LoanLimit::where('company_id', $company->id)->where('product_id', $productId)->get();
            $normals['loan_limit'] = $this->float($loanRows->firstWhere('level', ApprovalLevel::KepalaCabang)?->max_amount);

            if ($disbursement !== null && $loanRows->isNotEmpty()) {
                $row = $loanRows->first(fn (LoanLimit $limit) => $disbursement >= (float) $limit->min_amount
                    && ($limit->max_amount === null || $disbursement <= (float) $limit->max_amount));

                if ($row === null) {
                    $errors[] = 'Nilai pencairan tidak masuk rentang Master Pinjaman. Hubungi Admin untuk memperbarui master.';
                } elseif ($row->level !== ApprovalLevel::KepalaCabang) {
                    $deviations[DeviationType::LimitTransaksi->value] = $row->level;
                }
            }

            $rateRows = RateLimit::where('company_id', $company->id)->where('product_id', $productId)->get();
            $normals['rate'] = $this->float($rateRows->firstWhere('level', ApprovalLevel::KepalaCabang)?->min_rate);

            if ($rate !== null && $normals['rate'] !== null && round($rate, 2) < $normals['rate']) {
                $row = $rateRows->first(fn (RateLimit $limit) => $limit->level !== ApprovalLevel::KepalaCabang
                    && round($rate, 2) >= (float) $limit->min_rate && round($rate, 2) <= (float) $limit->max_rate);

                if ($row === null) {
                    $errors[] = 'Rate di bawah batas terendah Master Sewa sehingga tidak dapat diajukan. Hubungi Admin jika batas perlu diubah.';
                } else {
                    $deviations[DeviationType::Rate->value] = $row->level;
                }
            }
        }

        if ($categoryId) {
            $ltvRows = LtvLimit::where('company_id', $company->id)->where('collateral_category_id', $categoryId)->get();
            $normals['ltv'] = $this->float($ltvRows->firstWhere('level', ApprovalLevel::KepalaCabang)?->max_ltv);

            if ($ltv !== null && $normals['ltv'] !== null && round($ltv, 2) > $normals['ltv']) {
                $row = $ltvRows->first(fn (LtvLimit $limit) => $limit->level !== ApprovalLevel::KepalaCabang
                    && round($ltv, 2) >= (float) $limit->min_ltv && round($ltv, 2) <= (float) $limit->max_ltv);

                if ($row === null) {
                    $errors[] = 'LTV di atas batas tertinggi Master LTV sehingga tidak dapat diajukan. Hubungi Admin jika batas perlu diubah.';
                } else {
                    $deviations[DeviationType::Ltv->value] = $row->level;
                }
            }
        }

        $level = ApprovalLevel::highest(array_values($deviations));

        return [
            'normals' => $normals,
            'deviations' => collect($deviations)->map(fn (ApprovalLevel $deviationLevel, string $type) => [
                'label' => DeviationType::from($type)->label(),
                'level' => $deviationLevel->value,
                'level_label' => $deviationLevel->label(),
            ])->all(),
            'level' => $level->value,
            'level_label' => $level->label(),
            'reaches_direktur_utama' => $level->reachesDirekturUtama(),
            'errors' => $errors,
        ];
    }

    private function float(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
