<?php

namespace App\Http\Controllers\Master;

use App\Enums\HpsType;
use App\Http\Controllers\Controller;
use App\Models\CollateralCategory;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Inertia\Inertia;
use Inertia\Response;

/**
 * Master Kategori Barang Jaminan: kategori yang dapat dipilih untuk setiap barang jaminan
 * dan diatur batas LTV-nya di Master LTV.
 */
class CollateralCategoryController extends Controller
{
    public function index(Request $request): Response
    {
        $categories = CollateralCategory::withCount(['ltvLimits', 'submissionCollaterals'])->orderBy('sort_order')->orderBy('id')->get();

        return Inertia::render('Master/Categories', [
            'categories' => $categories->map(fn (CollateralCategory $category) => [
                'id' => $category->id,
                'sortOrder' => $category->sort_order,
                'name' => $category->name,
                'isPreciousMetal' => (bool) $category->is_precious_metal,
                'karatFrom' => $category->karat_from,
                'karatTo' => $category->karat_to,
                'karatRange' => $category->karatRange(),
                'hpsType' => $category->hps_type?->value,
                'hpsLabel' => $category->hps_type?->label(),
                'isActive' => (bool) $category->is_active,
                'ltvCount' => $category->ltv_limits_count,
                'ltvUrl' => route('master.deviation.index', 'ltv').'#grup-'.$category->id,
                'usedCount' => $category->submission_collaterals_count,
                'updateUrl' => route('master.categories.update', $category),
                'destroyUrl' => route('master.categories.destroy', $category),
            ])->all(),
            'nextOrder' => ($categories->max('sort_order') ?? 0) + 1,
            'preciousMetalKarat' => CollateralCategory::PRECIOUS_METAL_KARAT,
            'maxKarat' => (int) config('smart.max_karat'),
            'hpsTypes' => collect(HpsType::cases())->map(fn (HpsType $type) => ['value' => $type->value, 'label' => $type->label()])->all(),
            'canEdit' => $request->user()->can('menu', ['kategori_jaminan', 'edit']),
            'storeUrl' => route('master.categories.store'),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        CollateralCategory::create($this->validated($request) + ['is_active' => true]);

        return back()->with('success', 'Kategori barang jaminan ditambahkan. Lengkapi batasnya di Master LTV.');
    }

    public function update(Request $request, CollateralCategory $category): RedirectResponse
    {
        $category->update($this->validated($request) + ['is_active' => $request->boolean('is_active')]);

        return back()->with('success', 'Kategori barang jaminan diperbarui.');
    }

    public function destroy(CollateralCategory $category): RedirectResponse
    {
        abort_if($category->submissionCollaterals()->exists(), 422, 'Kategori sudah dipakai pada pengajuan. Nonaktifkan saja agar tidak dapat dipilih lagi.');

        $category->ltvLimits()->delete();
        $category->delete();

        return back()->with('success', 'Kategori barang jaminan dihapus.');
    }

    /**
     * Karat diisi untuk setiap barang (dipakai rumus taksiran), kecuali kategori logam mulia yang karatasenya tetap 24 karat.
     * Batas karatase (mulai dan sampai) membatasi input karatase di formulir; kosong berarti 1 sampai karat maksimal.
     *
     * Kategori HPS (Handphone/Laptop) ditaksir dari Master HPS, sehingga penanda LM dan batas karatase tidak berlaku.
     *
     * @return array{name: string, sort_order: int, karat_from: ?int, karat_to: ?int, hps_type: ?string, is_precious_metal: bool}
     */
    private function validated(Request $request): array
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'sort_order' => ['required', 'integer', 'min:1', 'max:999'],
            'karat_from' => ['nullable', 'integer', 'min:1', 'max:'.config('smart.max_karat')],
            'karat_to' => ['nullable', 'integer', 'min:1', 'max:'.config('smart.max_karat')],
            'hps_type' => ['nullable', Rule::enum(HpsType::class)],
        ], [], ['name' => 'nama kategori', 'sort_order' => 'nomor urut', 'karat_from' => 'karatase mulai', 'karat_to' => 'karatase sampai', 'hps_type' => 'penilaian taksiran']);
        $usesHps = filled($data['hps_type'] ?? null);

        if (! $usesHps && filled($data['karat_from'] ?? null) && filled($data['karat_to'] ?? null) && (int) $data['karat_to'] < (int) $data['karat_from']) {
            throw ValidationException::withMessages(['karat_to' => 'Karatase sampai tidak boleh lebih kecil dari karatase mulai.']);
        }

        return [
            'name' => $data['name'],
            'sort_order' => (int) $data['sort_order'],
            'karat_from' => ! $usesHps && filled($data['karat_from'] ?? null) ? (int) $data['karat_from'] : null,
            'karat_to' => ! $usesHps && filled($data['karat_to'] ?? null) ? (int) $data['karat_to'] : null,
            'hps_type' => $usesHps ? $data['hps_type'] : null,
            'is_precious_metal' => ! $usesHps && $request->boolean('is_precious_metal'),
        ];
    }
}
