<?php

namespace App\Http\Controllers\Master;

use App\Http\Controllers\Controller;
use App\Models\ApprovalPosition;
use App\Models\CollateralCategory;
use App\Models\Company;
use App\Models\LoanLimit;
use App\Models\LtvLimit;
use App\Models\Product;
use App\Models\RateLimit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Pinjaman, Master Sewa, dan Master LTV: batas normal dan rentang deviasi per jabatan (Master Jabatan).
 */
class DeviationMasterController extends Controller
{
    /**
     * @var array<string, array{title: string, subtitle: string, model: class-string<Model>, group: string, min: string, max: string, unit: string}>
     */
    private const TYPES = [
        'pinjaman' => ['title' => 'Master Pinjaman', 'subtitle' => 'Limit pencairan (Deviasi Limit Transaksi) per produk gadai', 'model' => LoanLimit::class, 'group' => 'product_id', 'min' => 'min_amount', 'max' => 'max_amount', 'unit' => 'Rp'],
        'sewa' => ['title' => 'Master Sewa', 'subtitle' => 'Rate sewa modal (Deviasi Rate) per produk gadai. Baris jabatan normal (Kepala Cabang) adalah rate normal (batas bawah).', 'model' => RateLimit::class, 'group' => 'product_id', 'min' => 'min_rate', 'max' => 'max_rate', 'unit' => '%'],
        'ltv' => ['title' => 'Master LTV', 'subtitle' => 'LTV (Deviasi LTV) per kategori barang jaminan, dua angka di belakang koma', 'model' => LtvLimit::class, 'group' => 'collateral_category_id', 'min' => 'min_ltv', 'max' => 'max_ltv', 'unit' => '%'],
    ];

    public function index(Request $request, string $type): Response
    {
        $config = self::TYPES[$type];
        $companies = Company::ordered()->get();
        $company = $companies->firstWhere('id', $request->integer('company_id')) ?? $companies->first();
        $positions = ApprovalPosition::byCode();

        $groups = $config['group'] === 'product_id'
            ? Product::orderBy('code')->get()->map(fn (Product $product) => ['id' => $product->id, 'name' => $product->code.' · '.$product->name, 'active' => $product->is_active])
            : CollateralCategory::orderBy('sort_order')->orderBy('id')->get()->map(fn (CollateralCategory $category) => ['id' => $category->id, 'name' => $category->sort_order.'. '.$category->name, 'active' => $category->is_active]);

        $rows = $config['model']::where('company_id', $company->id)->get()
            ->sortBy(fn (Model $row) => $positions[$row->level]->rank ?? 99)
            ->groupBy($config['group']);

        $isRupiah = $config['unit'] === 'Rp';
        $display = fn ($value) => $isRupiah ? rupiah($value) : persen($value);
        $raw = fn ($value) => $value === null ? '' : ($isRupiah ? (string) (int) round((float) $value) : (string) (float) $value);

        return Inertia::render('Master/Deviation', [
            'type' => $type,
            'config' => ['title' => $config['title'], 'subtitle' => $config['subtitle'], 'group' => $config['group'], 'min' => $config['min'], 'max' => $config['max'], 'isRupiah' => $isRupiah],
            'companies' => $companies->map(fn (Company $item) => ['id' => $item->id, 'code' => $item->code, 'url' => route('master.deviation.index', ['type' => $type, 'company_id' => $item->id])])->all(),
            'companyId' => $company->id,
            'groups' => $groups->map(fn (array $group) => $group + [
                'rows' => ($rows[$group['id']] ?? collect())->map(function (Model $row) use ($config, $positions, $display, $raw, $type) {
                    $position = $positions[$row->level] ?? null;

                    return [
                        'id' => $row->id,
                        'level' => $row->level,
                        'position' => ($position?->name ?? $row->level).($position?->isNormal() ? ' (normal)' : ''),
                        'isNormal' => (bool) $position?->isNormal(),
                        'min' => $display($row->{$config['min']}),
                        'max' => $row->{$config['max']} === null ? 'tanpa batas' : $display($row->{$config['max']}),
                        'values' => ['min' => $raw($row->{$config['min']}), 'max' => $raw($row->{$config['max']})],
                        'updateUrl' => route('master.deviation.update', [$type, $row->id]),
                        'destroyUrl' => route('master.deviation.destroy', [$type, $row->id]),
                    ];
                })->values()->all(),
            ])->values()->all(),
            'levels' => $positions->where('is_active', true)->map(fn (ApprovalPosition $position) => ['value' => $position->code, 'label' => $position->name.($position->isNormal() ? ' (normal)' : '')])->values()->all(),
            'canEdit' => $request->user()->can('menu', [$type, 'edit']),
            'storeUrl' => route('master.deviation.store', $type),
        ]);
    }

    public function store(Request $request, string $type): RedirectResponse
    {
        $config = self::TYPES[$type];
        $config['model']::create($this->validated($request, $type));

        return back()->with('success', $config['title'].' ditambahkan.');
    }

    public function update(Request $request, string $type, int $id): RedirectResponse
    {
        $config = self::TYPES[$type];
        $config['model']::findOrFail($id)->update($this->validated($request, $type));

        return back()->with('success', $config['title'].' diperbarui. Perubahan berlaku untuk pengajuan berikutnya.');
    }

    public function destroy(string $type, int $id): RedirectResponse
    {
        $config = self::TYPES[$type];
        $config['model']::findOrFail($id)->delete();

        return back()->with('success', 'Baris '.$config['title'].' dihapus.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validated(Request $request, string $type): array
    {
        $config = self::TYPES[$type];
        $groupTable = $config['group'] === 'product_id' ? 'products' : 'collateral_categories';

        return $request->validate([
            'company_id' => ['required', 'exists:companies,id'],
            $config['group'] => ['required', "exists:{$groupTable},id"],
            'level' => ['required', Rule::exists('approval_positions', 'code')->where('is_active', true)],
            $config['min'] => ['required', 'numeric', 'min:0'],
            $config['max'] => ['nullable', 'numeric', 'gte:'.$config['min']],
        ], [], [$config['min'] => 'batas bawah', $config['max'] => 'batas atas', 'level' => 'jabatan']);
    }
}
