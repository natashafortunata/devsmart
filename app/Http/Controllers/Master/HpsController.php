<?php

namespace App\Http\Controllers\Master;

use App\Enums\HpsType;
use App\Http\Controllers\Controller;
use App\Models\MarketPrice;
use App\Models\MarketPriceUpload;
use App\Services\HpsImporter;
use App\Support\XlsxWriter;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Master HPS (Harga Pasar Setempat) Handphone dan Laptop. Data diperbarui dengan upload Excel sesuai format per jenis;
 * setiap upload menggantikan data sebelumnya dari jenis yang sama (data lama otomatis nonaktif).
 */
class HpsController extends Controller
{
    public function index(Request $request): Response
    {
        $type = HpsType::tryFrom((string) $request->query('jenis')) ?? HpsType::Handphone;
        $search = trim((string) $request->query('cari'));
        $active = MarketPriceUpload::with('uploader')->where('type', $type)->where('is_active', true)->latest('id')->first();

        $prices = MarketPrice::where('type', $type)->where('is_active', true)
            ->when($search !== '', fn (Builder $query) => $query->where(fn (Builder $inner) => $inner
                ->whereLike('brand', "%{$search}%")->orWhereLike('model', "%{$search}%")->orWhereLike('series', "%{$search}%")))
            ->orderBy('brand')->orderBy('model')->orderBy('id')
            ->paginate(50)->withQueryString()
            ->through(fn (MarketPrice $price) => [
                'id' => $price->id,
                'company' => $price->company_scope,
                'brand' => $price->brand,
                'model' => $price->model,
                'series' => $price->series ?? '-',
                'ram' => $price->ram ?? '-',
                'storage' => $price->storage ?? '-',
                'storageType' => $price->storage_type ?? '-',
                'vga' => $price->vga ?? '-',
                'year' => $price->year ?? '-',
                'price' => rupiah($price->price),
            ]);

        return Inertia::render('Master/Hps', [
            'type' => $type->value,
            'types' => collect(HpsType::cases())->map(fn (HpsType $item) => [
                'value' => $item->value,
                'label' => $item->label(),
                'href' => route('master.hps.index', ['jenis' => $item->value]),
                'count' => MarketPrice::where('type', $item)->where('is_active', true)->count(),
            ])->all(),
            'label' => $type->label(),
            'search' => $search,
            'prices' => $prices,
            'active' => $active ? $this->uploadRow($active) : null,
            'history' => MarketPriceUpload::with('uploader')->where('type', $type)->latest('id')->limit(10)->get()->map(fn (MarketPriceUpload $upload) => $this->uploadRow($upload))->all(),
            'columns' => array_keys($type->columns()),
            'templateUrl' => route('master.hps.template', $type->value),
            'uploadUrl' => route('master.hps.upload', $type->value),
            'canEdit' => $request->user()->can('menu', ['hps', 'edit']),
        ]);
    }

    public function upload(Request $request, string $type, HpsImporter $importer): RedirectResponse
    {
        $hpsType = HpsType::from($type);
        $request->validate(['file' => ['required', 'file', 'mimes:xlsx', 'max:10240']], [
            'file.mimes' => 'Berkas HPS harus Excel (.xlsx) sesuai format upload.',
        ], ['file' => 'berkas HPS']);

        $upload = $importer->import($hpsType, $request->file('file'), $request->user());

        return redirect()->route('master.hps.index', ['jenis' => $hpsType->value])
            ->with('success', 'HPS '.$hpsType->label().' diperbarui: '.number_format($upload->row_count, 0, ',', '.').' baris aktif. Data HPS sebelumnya otomatis nonaktif.');
    }

    /**
     * Format upload Excel per jenis (HP dan Laptop dipisahkan), berisi judul kolom dan contoh baris.
     */
    public function template(string $type): BinaryFileResponse
    {
        $hpsType = HpsType::from($type);
        $path = tempnam(sys_get_temp_dir(), 'hps').'.xlsx';
        $headers = array_keys($hpsType->columns());

        XlsxWriter::write($path, 'HPS '.$hpsType->label(), $headers, $hpsType->exampleRows(), array_map(fn (string $header) => match ($header) {
            'NO' => 6, 'MERK' => 14, 'TYPE' => 26, 'SERIES' => 16, 'VGA' => 18, 'HARGA' => 14, default => 11,
        }, $headers));

        return response()->download($path, 'Format Upload HPS '.$hpsType->label().'.xlsx', [
            'Content-Type' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ])->deleteFileAfterSend();
    }

    /**
     * @return array{id: int, fileName: string, rows: int, uploadedBy: string, uploadedAt: string, isActive: bool}
     */
    private function uploadRow(MarketPriceUpload $upload): array
    {
        return [
            'id' => $upload->id,
            'fileName' => $upload->file_name,
            'rows' => $upload->row_count,
            'uploadedBy' => $upload->uploader?->name ?? '-',
            'uploadedAt' => tanggal($upload->created_at),
            'isActive' => $upload->is_active,
        ];
    }
}
