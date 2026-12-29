<?php

namespace Tests\Feature;

use App\Enums\HpsType;
use App\Models\CollateralCategory;
use App\Models\MarketPrice;
use App\Models\MarketPriceUpload;
use App\Models\Product;
use App\Models\Submission;
use App\Models\User;
use App\Support\XlsxReader;
use App\Support\XlsxWriter;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class HpsTest extends TestCase
{
    use RefreshDatabase;

    private const HP_HEADERS = ['NO', 'NAMA PT', 'MERK', 'TYPE', 'SERIES', 'RAM', 'STORAGE', 'HARGA'];

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
    }

    public function test_upload_formats_are_separate_for_handphone_and_laptop(): void
    {
        $admin = $this->user('admin');

        foreach ([HpsType::Handphone, HpsType::Laptop] as $type) {
            $response = $this->actingAs($admin)->get(route('master.hps.template', $type->value))->assertOk();
            $this->assertStringContainsString('Format Upload HPS '.$type->label(), (string) $response->headers->get('content-disposition'));
            $rows = XlsxReader::rows($response->getFile()->getPathname());
            $this->assertSame(array_keys($type->columns()), $rows[1]);
        }

        $this->assertSame(self::HP_HEADERS, array_keys(HpsType::Handphone->columns()));
        $this->assertSame(['NO', 'NAMA PT', 'MERK', 'TYPE', 'SERIES', 'RAM', 'STORAGE', 'TYPE STORAGE', 'VGA', 'TAHUN', 'HARGA'], array_keys(HpsType::Laptop->columns()));
    }

    public function test_new_upload_replaces_previous_hps_of_the_same_type(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('master.hps.upload', 'hp'), ['file' => $this->workbook(self::HP_HEADERS, [
            [1, 'ALL', 'ASUS', 'ZENFONE MAX PRO M1', 'ZB602KL', 3, 32, 490000],
            [2, 'ALL', 'asus', 'Zenfone Max Pro M1', 'ZB602KL', 4, 64, 590000],
            [3, 'GCDA', 'SAMSUNG', 'GALAXY A54 5G', '-', 8, 256, 3500000],
        ], 'HPS November.xlsx')])->assertSessionHasNoErrors()->assertRedirect(route('master.hps.index', ['jenis' => 'hp']));

        $first = MarketPriceUpload::sole();
        $this->assertSame(3, $first->row_count);
        $this->assertSame('HPS November.xlsx', $first->file_name);
        $samsung = MarketPrice::where('brand', 'SAMSUNG')->sole();
        $this->assertSame('GCDA', $samsung->company_scope);
        $this->assertNull($samsung->series);
        $this->assertSame('3500000.00', $samsung->price);
        $this->assertSame('SAMSUNG GALAXY A54 5G (RAM 8 GB · 256 GB)', $samsung->description());
        $this->assertSame(2, MarketPrice::where('brand', 'ASUS')->where('model', 'ZENFONE MAX PRO M1')->count());

        // Laptop terpisah: upload laptop tidak menonaktifkan HPS handphone.
        $this->actingAs($admin)->post(route('master.hps.upload', 'laptop'), ['file' => $this->workbook(array_keys(HpsType::Laptop->columns()), [
            [1, 'ALL', 'LENOVO', 'IDEAPAD SLIM 3', '15IAH8', 16, 512, 'SSD', 'INTEL UHD', 2024, 5100000],
        ])])->assertSessionHasNoErrors();
        $this->assertSame('LENOVO IDEAPAD SLIM 3 15IAH8 (RAM 16 GB · 512 GB SSD · INTEL UHD · 2024)', MarketPrice::where('type', HpsType::Laptop)->sole()->description());

        // Upload HP berikutnya: data HP lama otomatis nonaktif tetapi tetap tersimpan.
        $this->actingAs($admin)->post(route('master.hps.upload', 'hp'), ['file' => $this->workbook(self::HP_HEADERS, [
            [1, 'ALL', 'XIAOMI', 'REDMI NOTE 13', '-', 8, 128, 1900000],
        ])])->assertSessionHasNoErrors();

        $this->assertFalse($first->fresh()->is_active);
        $this->assertSame(3, MarketPrice::where('type', HpsType::Handphone)->where('is_active', false)->count());
        $this->assertSame(['XIAOMI'], MarketPrice::where('type', HpsType::Handphone)->where('is_active', true)->pluck('brand')->all());
        $this->assertSame(1, MarketPrice::where('type', HpsType::Laptop)->where('is_active', true)->count());

        $this->actingAs($admin)->get(route('master.hps.index', ['jenis' => 'hp']))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Master/Hps')
                ->where('type', 'hp')
                ->where('types.0.count', 1)
                ->where('types.1.count', 1)
                ->where('active.rows', 1)
                ->has('prices.data', 1)
                ->where('prices.data.0.brand', 'XIAOMI')
                ->has('history', 2)
                ->where('history.0.isActive', true)
                ->where('history.1.isActive', false)
                ->where('columns', self::HP_HEADERS));

        $this->actingAs($admin)->get(route('master.hps.index', ['jenis' => 'laptop', 'cari' => 'ideapad']))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('type', 'laptop')->has('prices.data', 1)->where('prices.data.0.vga', 'INTEL UHD'));
    }

    public function test_invalid_upload_is_rejected_and_keeps_current_hps(): void
    {
        $admin = $this->user('admin');
        $this->actingAs($admin)->post(route('master.hps.upload', 'hp'), ['file' => $this->workbook(self::HP_HEADERS, [
            [1, 'ALL', 'OPPO', 'RENO 10', '-', 8, 256, 3000000],
        ])])->assertSessionHasNoErrors();

        $this->actingAs($admin)->post(route('master.hps.upload', 'hp'), ['file' => $this->workbook(self::HP_HEADERS, [
            [1, 'ALL', 'VIVO', 'Y17', '-', 4, 128, 900000],
            [2, 'XYZ', 'VIVO', 'Y21', '-', 4, 64, 'gratis'],
            [3, 'ALL', '', 'Y35', '-', 8, 128, 1200000],
        ])])->assertSessionHasErrors('file');

        $messages = session('errors')->get('file');
        $this->assertSame('Data HPS tidak disimpan. Perbaiki baris berikut lalu upload ulang:', $messages[0]);
        $this->assertSame('Baris 3: HARGA harus angka lebih dari 0; NAMA PT "XYZ" tidak dikenal (isi ALL atau kode PT).', $messages[1]);
        $this->assertSame('Baris 4: MERK kosong.', $messages[2]);

        $this->actingAs($admin)->post(route('master.hps.upload', 'hp'), ['file' => $this->workbook(['NO', 'MERK', 'SERIES', 'HARGA'], [[1, 'OPPO', '-', 1000]])])
            ->assertSessionHasErrors(['file' => 'Kolom TYPE, RAM, STORAGE tidak ditemukan. Gunakan format upload HPS Handphone.']);

        $this->actingAs($admin)->post(route('master.hps.upload', 'hp'), ['file' => UploadedFile::fake()->create('hps.csv', 1, 'text/csv')])
            ->assertSessionHasErrors(['file' => 'Berkas HPS harus Excel (.xlsx) sesuai format upload.']);

        $this->assertSame(1, MarketPriceUpload::count());
        $this->assertSame(['OPPO'], MarketPrice::where('is_active', true)->pluck('brand')->all());
    }

    public function test_hps_menu_requires_permission(): void
    {
        $this->actingAs($this->user('kacab.jnp'))->get(route('master.hps.index'))->assertForbidden();
        $this->actingAs($this->user('kacab.jnp'))->post(route('master.hps.upload', 'hp'), ['file' => $this->workbook(self::HP_HEADERS, [[1, 'ALL', 'OPPO', 'A18', '-', 4, 64, 800000]])])->assertForbidden();
        $this->assertSame(0, MarketPriceUpload::count());
    }

    public function test_handphone_collateral_uses_hps_price_instead_of_karat_and_weight(): void
    {
        $kacab = $this->user('kacab.jnp');
        $handphone = CollateralCategory::where('hps_type', HpsType::Handphone)->sole();
        $upload = MarketPriceUpload::factory()->create(['row_count' => 3]);
        $allCompanies = MarketPrice::factory()->for($upload, 'upload')->create(['brand' => 'SAMSUNG', 'model' => 'GALAXY A54 5G', 'series' => 'SM-A546E', 'ram' => '8', 'storage' => '256', 'price' => 3_500_000]);
        $otherCompany = MarketPrice::factory()->for($upload, 'upload')->create(['company_scope' => 'GCDA', 'price' => 2_000_000]);
        $ownCompany = MarketPrice::factory()->for($upload, 'upload')->create(['company_scope' => $kacab->branch->company->code, 'price' => 1_000_000]);

        $this->actingAs($kacab)->get(route('submissions.create'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('categories.6.hpsType', 'hp')
                ->where('categories.7.hpsType', 'laptop')
                ->where('categories.0.hpsType', null)
                ->where('hpsPrices', fn ($prices) => collect($prices)->pluck('id')->sort()->values()->all() === collect([$allCompanies->id, $ownCompany->id])->map(fn (int $id) => (string) $id)->sort()->values()->all())
                ->where('branchCompanies.'.$kacab->branch_id, $kacab->branch->company->code));

        $payload = fn (array $collaterals) => [
            'transaction_type' => 'gadai_baru',
            'product_id' => Product::where('code', 'ELK')->value('id'),
            'collaterals' => $collaterals,
            'customer_name' => 'NASABAH HP',
            'disbursement' => 3_000_000,
            'deviation_types' => ['rate'],
            'rate_requested' => 7.8,
            'reasons' => ['Nasabah lama.'],
        ];
        $phone = fn (int|string|null $priceId) => ['collateral_category_id' => $handphone->id, 'market_price_id' => $priceId, 'quantity' => 2, 'unit' => 'unit'];

        // Wajib memilih barang dari HPS; HPS khusus PT lain atau yang sudah nonaktif ditolak.
        $this->actingAs($kacab)->from(route('submissions.create'))->post(route('submissions.store'), $payload([$phone(null)]))
            ->assertSessionHasErrors(['collaterals.0.market_price_id' => 'Pilih barang dari Master HPS (merk, type, dan spesifikasi).']);
        $this->actingAs($kacab)->post(route('submissions.store'), $payload([$phone($otherCompany->id)]))
            ->assertSessionHasErrors(['collaterals.0.market_price_id' => 'Harga HPS barang jaminan ke-1 tidak tersedia atau sudah tidak berlaku. Pilih ulang dari HPS Handphone terbaru.']);
        $this->assertSame(0, Submission::where('customer_name', 'NASABAH HP')->count());

        // Produk menentukan dasar taksiran (seperti STLE): gadai elektronik hanya untuk barang HPS, produk emas hanya untuk barang emas.
        $gold = ['collateral_category_id' => CollateralCategory::where('sort_order', 5)->value('id'), 'description' => 'Gelang', 'quantity' => 1, 'unit' => 'pcs', 'karat' => 24, 'gross_weight' => 2, 'net_weight' => 2];
        $this->actingAs($kacab)->post(route('submissions.store'), $payload([$phone($allCompanies->id), $gold]))
            ->assertSessionHasErrors(['collaterals.1.collateral_category_id' => 'Produk Gadai Elektronik memakai taksiran HPS: barang jaminan ke-2 harus kategori Handphone atau Laptop (Master HPS).']);
        $this->actingAs($kacab)->post(route('submissions.store'), ['product_id' => Product::where('code', 'REG')->value('id')] + $payload([$phone($allCompanies->id)]))
            ->assertSessionHasErrors(['collaterals.0.collateral_category_id' => 'Barang jaminan ke-1 (Handphone) ditaksir dari HPS sehingga hanya dapat diajukan dengan produk gadai elektronik.']);

        // Uraian, karatase, dan berat tidak diisi untuk HP; taksiran = harga HPS x jumlah, tanpa STLE.
        $this->actingAs($kacab)->post(route('submissions.store'), $payload([$phone($allCompanies->id), $phone($ownCompany->id)]))->assertSessionHasNoErrors();

        $submission = Submission::where('customer_name', 'NASABAH HP')->with('collaterals')->sole();
        $item = $submission->collaterals->firstWhere('market_price_id', $allCompanies->id);
        $this->assertSame('SAMSUNG GALAXY A54 5G SM-A546E (RAM 8 GB · 256 GB)', $item->description);
        $this->assertSame('3500000.00', $item->unit_price);
        $this->assertSame('7000000.00', $item->appraisal);
        $this->assertNull($item->karat);
        $this->assertNull($item->net_weight);
        $this->assertSame('-', $item->weightLabel());
        $this->assertSame('9000000.00', $submission->appraisal);
        $this->assertNull($submission->stle);
        $this->assertTrue($submission->usesHps());

        $this->actingAs($kacab)->get(route('submissions.show', $submission))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('submission.collaterals.0.hpsPrice', 'Rp 3.500.000')
                ->where('submission.appraisalBasis', 'HPS (Master HPS) saat pengajuan')
                ->where('submission.components', fn ($components) => ! collect($components)->contains('label', 'STLE')));
        $this->actingAs($kacab)->postJson(route('submissions.evaluate'), ['product_id' => $submission->product_id, 'collateral_category_ids' => [$handphone->id]])
            ->assertOk()->assertJsonPath('normals.stle', null);

        // HPS diperbarui: pengajuan yang sudah memakai harga lama tetap dapat diubah dengan harga saat pengajuan.
        $retired = MarketPrice::factory()->for($upload, 'upload')->create(['price' => 500_000]);
        $upload->update(['is_active' => false]);
        MarketPrice::query()->update(['is_active' => false]);
        $this->actingAs($kacab)->get(route('submissions.edit', $submission))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('initial.collaterals.0.market_price_id', (string) $allCompanies->id)->has('hpsPrices', 2)
                ->where('products', fn ($products) => collect($products)->firstWhere('id', (string) $submission->product_id)['usesHps'] === true));
        $this->actingAs($kacab)->put(route('submissions.update', $submission), $payload([$phone($allCompanies->id)]))->assertSessionHasNoErrors();
        $this->assertSame('7000000.00', $submission->fresh()->appraisal);
        $this->actingAs($kacab)->put(route('submissions.update', $submission), $payload([$phone($retired->id)]))
            ->assertSessionHasErrors('collaterals.0.market_price_id');
    }

    public function test_product_sets_hps_or_stle_valuation(): void
    {
        $admin = $this->user('admin');

        $this->assertTrue(Product::where('code', 'ELK')->value('uses_hps'));
        $this->assertFalse(Product::where('code', 'REG')->value('uses_hps'));

        $this->actingAs($admin)->post(route('master.products.store'), ['code' => 'gtb', 'name' => 'Gadai Tablet', 'uses_hps' => '1'])->assertSessionHasNoErrors();
        $tablet = Product::where('code', 'GTB')->sole();
        $this->assertTrue($tablet->uses_hps);

        $this->actingAs($admin)->put(route('master.products.update', $tablet), ['code' => 'GTB', 'name' => 'Gadai Tablet', 'is_active' => '1'])->assertSessionHasNoErrors();
        $this->assertFalse($tablet->fresh()->uses_hps);

        $this->actingAs($admin)->get(route('master.products.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('products', fn ($products) => collect($products)->firstWhere('code', 'ELK')['usesHps'] === true
                && collect($products)->firstWhere('code', 'REG')['usesHps'] === false));
    }

    public function test_category_can_be_marked_as_hps(): void
    {
        $admin = $this->user('admin');

        $this->actingAs($admin)->post(route('master.categories.store'), ['name' => 'Tablet', 'sort_order' => 9, 'hps_type' => 'hp', 'karat_from' => 6, 'karat_to' => 16, 'is_precious_metal' => '1'])->assertSessionHasNoErrors();
        $tablet = CollateralCategory::where('name', 'Tablet')->sole();
        $this->assertSame(HpsType::Handphone, $tablet->hps_type);
        $this->assertNull($tablet->karat_from);
        $this->assertFalse($tablet->is_precious_metal);

        $this->actingAs($admin)->post(route('master.categories.store'), ['name' => 'Kamera', 'sort_order' => 10, 'hps_type' => 'kamera'])->assertSessionHasErrors('hps_type');
        $this->actingAs($admin)->get(route('master.categories.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('hpsTypes', 2)
                ->where('categories', fn ($categories) => collect($categories)->firstWhere('name', 'Laptop')['hpsLabel'] === 'Laptop'));
    }

    /**
     * @param  array<int, string>  $headers
     * @param  array<int, array<int, string|int|float>>  $rows
     */
    private function workbook(array $headers, array $rows, string $name = 'hps.xlsx'): UploadedFile
    {
        $path = tempnam(sys_get_temp_dir(), 'hps-test').'.xlsx';
        XlsxWriter::write($path, 'Sheet3', $headers, $rows);

        return new UploadedFile($path, $name, 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', null, true);
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
