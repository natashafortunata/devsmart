<?php

namespace App\Services;

use App\Enums\DeviationType;
use App\Enums\Role;
use App\Models\AdminFee;
use App\Models\ApprovalPosition;
use App\Models\Company;
use App\Models\LoanLimit;
use App\Models\LtvLimit;
use App\Models\Product;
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
     *     normals: array{loan_limit: float|null, ltv: float|null, rate: float|null, stle: float|null, admin_fee: float|null, one_obligor_limit: float},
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
     * @param  float|null  $activeLoansTotal  Total pinjaman aktif nasabah (di luar pinjaman baru) untuk Deviasi One Obligor.
     */
    public function evaluate(Company $company, ?int $productId, array $categoryIds, ?float $disbursement, ?float $ltv, ?float $rate, ?float $adminFee = null, ?float $activeLoansTotal = null): array
    {
        $positions = ApprovalPosition::byCode();
        $rankOf = fn (string $code) => $positions[$code]->rank ?? ApprovalPosition::NORMAL_RANK;
        $isNormal = fn (string $code) => $rankOf($code) === ApprovalPosition::NORMAL_RANK;

        $deviations = [];
        $errors = [];
        $normals = ['loan_limit' => null, 'ltv' => null, 'rate' => null, 'stle' => $company->currentStle(), 'admin_fee' => null, 'one_obligor_limit' => (float) config('smart.one_obligor_limit')];

        // Produk HPS (Gadai Elektronik) menaksir dari Master HPS sehingga tidak memakai STLE.
        if ($productId && Product::whereKey($productId)->value('uses_hps')) {
            $normals['stle'] = null;
        }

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

        // Biaya administrasi normal mengikuti Master Biaya Administrasi (tiering per uang pinjaman). Biaya yang diajukan
        // di bawahnya menjadi Deviasi Biaya Administrasi, disetujui sampai GM Sales & Distribution.
        if ($productId && $disbursement !== null) {
            $normals['admin_fee'] = AdminFee::normalFor($company->id, $productId, $disbursement);
        }

        if ($adminFee !== null) {
            if ($normals['admin_fee'] === null) {
                $errors[] = 'Biaya administrasi normal belum diatur di Master Biaya Administrasi untuk produk dan nilai pencairan ini. Hubungi Admin.';
            } elseif (round($adminFee, 2) > $normals['admin_fee']) {
                $errors[] = 'Biaya administrasi yang diajukan tidak boleh melebihi biaya administrasi normal.';
            } elseif (round($adminFee, 2) < $normals['admin_fee']) {
                $level = $this->adminFeeDeviationLevel($positions);
                if ($level === null) {
                    $errors[] = 'Jabatan GM Sales & Distribution belum ada di Master Peranan, sehingga Deviasi Biaya Administrasi tidak dapat diajukan.';
                } else {
                    $deviations[DeviationType::BiayaAdministrasi->value] = $level;
                }
            }
        }

        // Nasabah dengan total pinjaman aktif di atas batas One Obligor yang mengajukan pinjaman lagi menjadi
        // Deviasi One Obligor, disetujui sampai Direktur Utama & Direktur Keuangan.
        if ($activeLoansTotal !== null && round($activeLoansTotal, 2) > $normals['one_obligor_limit']) {
            $level = $this->oneObligorDeviationLevel($positions);
            if ($level === null) {
                $errors[] = 'Jabatan Direktur Utama & Direktur Keuangan belum ada di Master Peranan, sehingga Deviasi One Obligor tidak dapat diajukan.';
            } else {
                $deviations[DeviationType::OneObligor->value] = $level;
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
     * Membandingkan jenis deviasi yang dicentang pengaju dengan deviasi hasil evaluasi master.
     * Bila evaluasi masih memiliki kesalahan (mis. nilai di luar master), perbedaan belum dinilai.
     *
     * @param  array<int, string>  $selected
     * @param  array{deviations: array<string, mixed>, errors: array<int, string>}  $evaluation
     * @return array<int, string>
     */
    public function selectionProblems(array $selected, array $evaluation): array
    {
        if ($selected === []) {
            return ['Pilih minimal satu jenis deviasi yang diajukan.'];
        }

        if ($evaluation['errors'] !== []) {
            return [];
        }

        $detected = array_keys($evaluation['deviations']);
        $problems = [];

        foreach (DeviationType::checklist() as $type) {
            $isSelected = in_array($type->value, $selected, true);
            $isDetected = in_array($type->value, $detected, true);

            if ($isSelected && ! $isDetected) {
                $problems[] = $type->label().' dicentang, tetapi nilai yang diajukan masih dalam batas normal. Ubah nilainya atau hapus centang '.$type->shortLabel().'.';
            } elseif ($isDetected && ! $isSelected) {
                $problems[] = 'Nilai yang diajukan melewati batas normal '.$type->shortLabel().'. Centang '.$type->label().' pada jenis deviasi.';
            }
        }

        return $problems;
    }

    /**
     * Jabatan penyetuju Deviasi Biaya Administrasi: jabatan aktif terendah yang hanya berisi GM Sales & Distribution
     * (Master Peranan), atau jabatan aktif terendah yang memuatnya.
     *
     * @param  Collection<string, ApprovalPosition>  $positions
     */
    private function adminFeeDeviationLevel(Collection $positions): ?string
    {
        $candidates = $positions
            ->filter(fn (ApprovalPosition $position) => $position->is_active && in_array(Role::GmSalesDistribution->value, $position->roles ?? [], true))
            ->sortBy([fn (ApprovalPosition $a, ApprovalPosition $b) => count($a->roles) <=> count($b->roles), fn ($a, $b) => $a->rank <=> $b->rank]);

        return $candidates->first()?->code;
    }

    /**
     * Jabatan penyetuju Deviasi One Obligor: jabatan aktif terendah yang memuat Direktur Utama dan Direktur Keuangan.
     *
     * @param  Collection<string, ApprovalPosition>  $positions
     */
    private function oneObligorDeviationLevel(Collection $positions): ?string
    {
        return $positions
            ->filter(fn (ApprovalPosition $position) => $position->is_active
                && in_array(Role::DirekturUtama->value, $position->roles ?? [], true)
                && in_array(Role::DirekturKeuangan->value, $position->roles ?? [], true))
            ->sortBy('rank')
            ->first()?->code;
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
