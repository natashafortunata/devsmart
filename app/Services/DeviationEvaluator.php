<?php

namespace App\Services;

use App\Enums\DeviationType;
use App\Enums\Role;
use App\Models\ApprovalPosition;
use App\Models\Company;
use App\Models\LoanLimit;
use App\Models\LtvLimit;
use App\Models\RateLimit;
use Illuminate\Support\Collection;

/**
 * Membandingkan nilai yang diinput user dengan master deviasi untuk menandai deviasi
 * dan menentukan jabatan tertinggi (Master Jabatan). Sistem tidak menghitung rumus taksiran/LTV.
 */
class DeviationEvaluator
{
    public function __construct(private ApprovalRouter $router) {}

    /**
     * @return array{
     *     normals: array{loan_limit: float|null, ltv: float|null, rate: float|null, stle: float|null},
     *     deviations: array<string, array{label: string, level: string, level_label: string}>,
     *     level: string|null,
     *     level_label: string,
     *     reaches_direktur_utama: bool,
     *     route: array<int, string>,
     *     errors: array<int, string>
     * }
     */
    /**
     * @param  array<int, int|string|null>  $categoryIds  Kategori setiap barang jaminan; LTV dibandingkan per kategori dan diambil level tertinggi.
     */
    public function evaluate(Company $company, ?int $productId, array $categoryIds, ?float $disbursement, ?float $ltv, ?float $rate): array
    {
        $positions = ApprovalPosition::byCode();
        $rankOf = fn (string $code) => $positions[$code]->rank ?? ApprovalPosition::NORMAL_RANK;
        $isNormal = fn (string $code) => $rankOf($code) === ApprovalPosition::NORMAL_RANK;

        $deviations = [];
        $errors = [];
        $normals = ['loan_limit' => null, 'ltv' => null, 'rate' => null, 'stle' => $company->currentStle()];

        if ($productId) {
            $loanRows = LoanLimit::where('company_id', $company->id)->where('product_id', $productId)->get();
            $normals['loan_limit'] = $this->float($loanRows->first(fn (LoanLimit $limit) => $isNormal($limit->level))?->max_amount);

            if ($disbursement !== null && $loanRows->isNotEmpty()) {
                $row = $loanRows->first(fn (LoanLimit $limit) => $disbursement >= (float) $limit->min_amount
                    && ($limit->max_amount === null || $disbursement <= (float) $limit->max_amount));

                if ($row === null) {
                    $errors[] = 'Nilai pencairan tidak masuk rentang Master Pinjaman. Hubungi Admin untuk memperbarui master.';
                } elseif (! $isNormal($row->level)) {
                    $deviations[DeviationType::LimitTransaksi->value] = $row->level;
                }
            }

            $rateRows = RateLimit::where('company_id', $company->id)->where('product_id', $productId)->get();
            $normals['rate'] = $this->float($rateRows->first(fn (RateLimit $limit) => $isNormal($limit->level))?->min_rate);

            if ($rate !== null && $normals['rate'] !== null && round($rate, 2) < $normals['rate']) {
                $row = $rateRows->first(fn (RateLimit $limit) => ! $isNormal($limit->level)
                    && round($rate, 2) >= (float) $limit->min_rate && round($rate, 2) <= (float) $limit->max_rate);

                if ($row === null) {
                    $errors[] = 'Rate di bawah batas terendah Master Sewa sehingga tidak dapat diajukan. Hubungi Admin jika batas perlu diubah.';
                } else {
                    $deviations[DeviationType::Rate->value] = $row->level;
                }
            }
        }

        $categoryIds = collect($categoryIds)->filter()->map(fn (int|string $id) => (int) $id)->unique()->values();
        $ltvRowsByCategory = LtvLimit::where('company_id', $company->id)->whereIn('collateral_category_id', $categoryIds)->get()->groupBy('collateral_category_id');

        foreach ($categoryIds as $categoryId) {
            $ltvRows = $ltvRowsByCategory->get($categoryId, collect());
            $categoryNormal = $this->float($ltvRows->first(fn (LtvLimit $limit) => $isNormal($limit->level))?->max_ltv);

            if ($categoryNormal === null) {
                continue;
            }

            // Beberapa kategori: LTV normal yang berlaku adalah yang paling ketat.
            $normals['ltv'] = $normals['ltv'] === null ? $categoryNormal : min($normals['ltv'], $categoryNormal);

            if ($ltv === null || round($ltv, 2) <= $categoryNormal) {
                continue;
            }

            $row = $ltvRows->first(fn (LtvLimit $limit) => ! $isNormal($limit->level)
                && round($ltv, 2) >= (float) $limit->min_ltv && round($ltv, 2) <= (float) $limit->max_ltv);

            if ($row === null) {
                $errors[] = 'LTV di atas batas tertinggi Master LTV sehingga tidak dapat diajukan. Hubungi Admin jika batas perlu diubah.';
            } elseif (! isset($deviations[DeviationType::Ltv->value]) || $rankOf($row->level) > $rankOf($deviations[DeviationType::Ltv->value])) {
                $deviations[DeviationType::Ltv->value] = $row->level;
            }
        }

        $errors = array_values(array_unique($errors));

        $highest = collect($deviations)->sortByDesc(fn (string $code) => $rankOf($code))->first();
        $highestPosition = $highest ? $positions[$highest] ?? null : null;
        $roles = $highestPosition ? $this->router->rolesFor($highestPosition) : collect();

        return [
            'normals' => $normals,
            'deviations' => collect($deviations)->map(fn (string $code, string $type) => [
                'label' => DeviationType::from($type)->label(),
                'level' => $code,
                'level_label' => $positions[$code]->name ?? $code,
            ])->all(),
            'level' => $highest,
            'level_label' => $highestPosition?->name ?? 'Kepala Cabang',
            'reaches_direktur_utama' => $roles->contains(Role::DirekturUtama),
            'route' => $this->routeLabels($roles),
            'errors' => $errors,
        ];
    }

    /**
     * @param  Collection<int, Role>  $roles
     * @return array<int, string>
     */
    private function routeLabels(Collection $roles): array
    {
        if ($roles->isEmpty()) {
            return [];
        }

        if ($roles->contains(Role::DirekturUtama)) {
            $roles = $roles->push(Role::DirekturPt);
        }

        return $roles->unique()->sortBy(fn (Role $role) => $role->approvalSequence())
            ->groupBy(fn (Role $role) => $role->approvalSequence())
            ->map(fn (Collection $group) => $group->map(fn (Role $role) => $role->label())->implode(' & '))
            ->values()->all();
    }

    private function float(mixed $value): ?float
    {
        return $value === null ? null : (float) $value;
    }
}
