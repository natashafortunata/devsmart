<?php

namespace Tests\Feature;

use App\Enums\AttachmentType;
use App\Enums\Role;
use App\Enums\SubmissionStatus;
use App\Models\AdminFee;
use App\Models\ApprovalPosition;
use App\Models\ApprovalStep;
use App\Models\CollateralCategory;
use App\Models\Delegation;
use App\Models\Product;
use App\Models\Submission;
use App\Models\User;
use App\Services\ApprovalRouter;
use App\Services\DeviationEvaluator;
use App\Services\SubmissionPdf;
use App\Services\SubmissionWorkflow;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Testing\TestResponse;
use Inertia\Testing\AssertableInertia as Assert;
use Tests\TestCase;

class SubmissionWorkflowTest extends TestCase
{
    use RefreshDatabase;

    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);

        // Setiap pengguna demo punya tanda tangan tersimpan (dipakai approver).
        foreach (User::all() as $user) {
            $path = 'user-signatures/'.$user->username.'.png';
            Storage::put($path, base64_decode(substr(self::SIGNATURE, strlen('data:image/png;base64,'))));
            $user->forceFill(['signature_path' => $path])->save();
        }
    }

    public function test_approver_signs_with_stored_signature_only(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 89.5);
        $this->submit($submission, 'kacab.jnp');
        $areaManager = $this->user('am.sulsel');
        $submission->refresh();
        $step = $submission->steps->where('sequence', $submission->current_sequence)->firstWhere('status', ApprovalStep::STATUS_WAITING);

        // Tanpa tanda tangan tersimpan: tidak dapat menyetujui, percobaan kata sandi tidak terpakai.
        $areaManager->forceFill(['signature_path' => null])->save();
        $this->actingAs($areaManager)->get(route('submissions.show', $submission))
            ->assertInertia(fn (Assert $page) => $page->where('signature.stored', null)->where('actionableStep.approveUrl', route('approvals.approve', $step)));
        $this->actingAs($areaManager)
            ->post(route('approvals.approve', $step), ['password' => 'password', 'signature_source' => 'draw', 'signature_data' => self::SIGNATURE])
            ->assertSessionHasErrors('signature');
        $this->assertSame(ApprovalStep::STATUS_WAITING, $step->fresh()->status);
        $this->assertSame(0, $areaManager->fresh()->failed_attempts);

        // Unggah tanda tangan di Profil, lalu menyetujui memakai salinan tanda tangan tersebut.
        $this->actingAs($areaManager)
            ->post(route('profile.signature'), ['signature_file' => UploadedFile::fake()->image('ttd.png', 300, 120)])
            ->assertSessionHasNoErrors();
        $storedPath = $areaManager->fresh()->signature_path;
        Storage::assertExists($storedPath);
        $this->actingAs($areaManager)->get(route('submissions.show', $submission))->assertInertia(fn (Assert $page) => $page->where('signature.stored', fn (?string $image) => str_starts_with((string) $image, 'data:image/')));

        $this->approveCurrentStep($submission, 'am.sulsel');
        $signature = $submission->fresh()->signatures()->where('approval_step_id', $step->id)->firstOrFail();
        $this->assertNotSame($storedPath, $signature->image_path);
        Storage::assertExists($signature->image_path);

        // Mengganti tanda tangan di Profil tidak mengubah dokumen yang sudah ditandatangani.
        $this->actingAs($areaManager)
            ->post(route('profile.signature'), ['signature_file' => UploadedFile::fake()->image('ttd-baru.jpg', 300, 120)])
            ->assertSessionHasNoErrors();
        Storage::assertMissing($storedPath);
        Storage::assertExists($signature->image_path);
    }

    public function test_multiple_collateral_photos_share_one_attachment_page_and_uploads_are_limited_to_10_mb(): void
    {
        $kacab = $this->user('kacab.jnp');
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 89.5);

        // Beberapa foto barang jaminan sekaligus; 10 MB per berkas diterima.
        $this->actingAs($kacab)->post(route('attachments.store', $submission), ['type' => 'foto_jaminan', 'files' => [
            UploadedFile::fake()->image('jaminan-2.jpg', 60, 40),
            UploadedFile::fake()->image('jaminan-3.jpg', 60, 40)->size(10240),
        ]])->assertSessionHasNoErrors();
        $this->assertCount(3, $submission->attachments()->where('type', 'foto_jaminan')->get());

        // Di atas 10 MB ditolak.
        $this->actingAs($kacab)->post(route('attachments.store', $submission), ['type' => 'foto_jaminan', 'files' => [
            UploadedFile::fake()->image('besar.jpg', 60, 40)->size(10241),
        ]])->assertSessionHasErrors(['files.0' => 'Ukuran setiap berkas maksimal 10 MB.']);

        // Melebihi batas total unggah server: kembali dengan pesan, bukan halaman error.
        $this->actingAs($kacab)->from(route('submissions.show', $submission))
            ->call('POST', route('attachments.store', $submission), [], [], [], ['CONTENT_LENGTH' => 1024 ** 3])
            ->assertRedirect(route('submissions.show', $submission))
            ->assertSessionHasErrors('files');

        // PDF: semua foto barang jaminan dalam satu lembar; lampiran gambar lain tetap satu lembar per gambar.
        $pages = collect(app(SubmissionPdf::class)->attachmentPages($submission->fresh('attachments')));
        $collateralPages = $pages->where('label', 'Foto barang jaminan');
        $this->assertCount(1, $collateralPages);
        $this->assertCount(3, $collateralPages->first()['images']);
        $this->assertSame(2, $collateralPages->first()['columns']);
        $this->assertCount(count(AttachmentType::required()), $pages);
        $this->assertTrue($pages->where('label', '!=', 'Foto barang jaminan')->every(fn (array $page) => count($page['images']) === 1));

        $this->assertSame(['columns' => 1, 'max_height' => 640], SubmissionPdf::gridFor(1));
        $this->assertSame(3, SubmissionPdf::gridFor(9)['columns']);

        $this->actingAs($kacab)->get(route('submissions.show', $submission))->assertInertia(fn (Assert $page) => $page
            ->where('submission.attachmentGroups', fn ($groups) => count(collect($groups)->firstWhere('isPhoto', true)['files']) === 3));
        $this->actingAs($kacab)->get(route('submissions.pdf', $submission))->assertOk();
    }

    public function test_submitter_can_use_stored_signature_or_draw(): void
    {
        $kacab = $this->user('kacab.jnp');
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 89.5);

        $this->actingAs($kacab)->get(route('submissions.show', $submission))
            ->assertInertia(fn (Assert $page) => $page->where('canSubmit', true)->where('signature.stored', fn (?string $image) => str_starts_with((string) $image, 'data:image/')));

        $this->actingAs($kacab)
            ->post(route('submissions.submit', $submission), ['password' => 'password', 'signature_source' => 'stored'])
            ->assertSessionHasNoErrors();

        $signature = $submission->fresh()->signatures()->where('action', 'mengajukan')->firstOrFail();
        $this->assertNotSame($kacab->signature_path, $signature->image_path);
        $this->assertSame(Storage::get($kacab->signature_path), Storage::get($signature->image_path));
    }

    public function test_stored_signature_is_uploaded_by_the_user_not_by_admin(): void
    {
        $user = $this->user('gm.sd');
        $user->forceFill(['signature_path' => null])->save();

        $this->actingAs($this->user('admin'))->get(route('master.users.index'))->assertInertia(fn (Assert $page) => $page
            ->where('users.data', fn ($users) => collect($users)->firstWhere('username', 'gm.sd')['hasSignature'] === false));

        // Master Pengguna tidak menerima unggahan tanda tangan: berkas yang dikirim Admin diabaikan.
        $this->actingAs($this->user('admin'))->put(route('master.users.update', $user), [
            'name' => $user->name, 'username' => $user->username, 'role' => $user->role->value, 'position' => $user->position,
            'is_active' => 1, 'signature_file' => UploadedFile::fake()->image('ttd.png', 300, 120),
        ])->assertSessionHasNoErrors();
        $this->assertFalse($user->fresh()->hasStoredSignature());
        $this->actingAs($this->user('admin'))->get(route('master.users.edit', $user))
            ->assertJsonPath('hasSignature', false)
            ->assertJsonMissingPath('signatureImage');

        // Pengguna mengunggah sendiri di Pengaturan → Tanda Tangan; batas 5 MB: 4,5 MB diterima, di atas 5 MB ditolak.
        $this->actingAs($user)
            ->post(route('profile.signature'), ['signature_file' => UploadedFile::fake()->image('ttd.png')->size(4608)])
            ->assertSessionHasNoErrors();
        $this->actingAs($user)
            ->post(route('profile.signature'), ['signature_file' => UploadedFile::fake()->image('ttd.png')->size(5121)])
            ->assertSessionHasErrors('signature_file');
        $this->assertTrue($user->fresh()->hasStoredSignature());
        Storage::assertExists($user->fresh()->signature_path);
        $this->actingAs($this->user('admin'))->get(route('master.users.edit', $user))->assertJsonPath('hasSignature', true);
    }

    public function test_ltv_deviation_for_ghts_goes_through_holding_and_needs_wet_signature(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 93);

        $this->actingAs($this->user('kacab.jnp'))
            ->post(route('submissions.submit', $submission), ['password' => 'password', 'signature_source' => 'draw', 'signature_data' => self::SIGNATURE])
            ->assertRedirect(route('submissions.show', $submission));

        $submission->refresh();
        $this->assertSame(SubmissionStatus::MenungguApproval, $submission->status);
        $this->assertMatchesRegularExpression('#^DEV/\d{4}/C01011/001$#', $submission->number);
        $this->assertTrue($submission->requires_wet_signature);
        $this->assertSame(['area_manager', 'direktur_pt', 'gm_sd', 'direktur_utama'], $submission->steps->pluck('role.value')->all());
        $this->assertSame([
            'Area Manager',
            'Direktur '.$submission->company->name,
            'GM Sales & Distribution',
            'Direktur Utama PT. Gemilang Hartadinata Abadi',
        ], $submission->recipientLines());
        // Memo lembar 1 hanya ditujukan kepada pejabat lembar 1 (Area Manager dan Direktur PT).
        $this->assertSame(['Area Manager', 'Direktur '.$submission->company->name], $submission->recipientLines(sheet: 1));

        $memo = view('pdf.submission', [
            'submission' => $submission->load(['branch', 'product', 'collaterals.category', 'attachments', 'steps.decider', 'signatures']),
            'sheetOneSteps' => $submission->steps->where('sheet', 1)->values(),
            'sheetTwoSteps' => $submission->steps->where('sheet', 2)->values(),
            'submitterSignature' => null, 'signatureImages' => [], 'qrCodes' => [],
            'attachmentPages' => [], 'otherAttachments' => collect(),
        ])->render();
        $this->assertStringContainsString('MEMO DINAS DEVIASI', $memo);
        $this->assertStringContainsString(': Pengajuan Deviasi LTV', $memo);
        $this->assertStringNotContainsString('dari 3', $memo);
        $this->assertStringNotContainsString('lihat lembar 2', $memo);
        $this->assertStringNotContainsString('4.</td><td>Direktur Utama', $memo);
        $this->assertSame('15265468.75', $submission->appraisal);
        $this->assertSame(ApprovalStep::STATUS_MANUAL, $submission->steps->firstWhere('role.value', 'direktur_pt')->status);

        foreach (['am.sulsel', 'gm.sd', 'dirut'] as $approver) {
            $this->approveCurrentStep($submission, $approver);
        }

        $submission->refresh();
        $this->assertSame(SubmissionStatus::Disetujui, $submission->status);
        $this->assertNotNull($submission->final_pdf_path);
        Storage::assertExists($submission->final_pdf_path);
        $this->assertCount(4, $submission->signatures);

        $this->actingAs($this->user('admin'))
            ->post(route('archive.wet-signature', $submission), ['file' => UploadedFile::fake()->create('lembar1.pdf', 50, 'application/pdf')])
            ->assertSessionHasNoErrors();
        $this->assertNotNull($submission->fresh()->wet_signature_path);

        $this->actingAs($this->user('teller.jnp'))
            ->put(route('archive.sbg', $submission), ['sbg_number' => 'SBG-JNP-0001'])
            ->assertSessionHasNoErrors();
        $this->assertSame('SBG-JNP-0001', $submission->fresh()->sbg_number);
    }

    public function test_sbg_reminder_card_is_hidden_only_from_directors_and_general_managers(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 89.5);
        $submission->forceFill(['status' => SubmissionStatus::Disetujui, 'finished_at' => now()])->save();

        foreach (['teller.jnp', 'penaksir.jnp', 'kacab.jnp', 'am.sulsel', 'aom.sulsel', 'pusat', 'audit', 'admin'] as $username) {
            $this->actingAs($this->user($username))->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('showSbgReminder', true)->where('needsSbg.0.number', $submission->number));
        }

        foreach (['dir.gcda2', 'gm.sd', 'dirut', 'dirkeu', 'dir.bo'] as $username) {
            $this->actingAs($this->user($username))->get(route('dashboard'))
                ->assertOk()
                ->assertInertia(fn (Assert $page) => $page->where('showSbgReminder', false)->where('needsSbg', []));
        }

        // Kepala Cabang pengaju membuka popup dari nomor pengajuan; Area Manager hanya diarahkan ke detail.
        $this->actingAs($this->user('kacab.jnp'))->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('needsSbg.0.sbg.action', route('archive.sbg', $submission)));
        $this->actingAs($this->user('am.sulsel'))->get(route('dashboard'))
            ->assertInertia(fn (Assert $page) => $page->where('needsSbg.0.sbg', null)->where('needsSbg.0.href', route('submissions.show', $submission)));
    }

    public function test_sbg_number_is_filled_through_a_popup_from_archive_and_detail(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 89.5);
        $submission->forceFill(['status' => SubmissionStatus::Disetujui, 'finished_at' => now()])->save();
        $teller = $this->user('teller.jnp');

        $this->actingAs($teller)->get(route('archive.index'))
            ->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('submissions.data.0.sbgNumber', null)->where('submissions.data.0.canFillSbg', true)
                ->where('submissions.data.0.sbg.action', route('archive.sbg', $submission)));
        $this->actingAs($this->user('am.sulsel'))->get(route('archive.index'))
            ->assertInertia(fn (Assert $page) => $page->where('submissions.data.0.sbgNumber', null)->where('submissions.data.0.canFillSbg', false));

        $this->actingAs($teller)->get(route('submissions.show', $submission))
            ->assertInertia(fn (Assert $page) => $page->where('canUpdateSbg', true)->where('submission.sbg.action', route('archive.sbg', $submission)));

        // Isian kosong: kembali ke Arsip dan popup terbuka lagi dengan pesan kesalahan.
        $this->actingAs($teller)->from(route('archive.index'))->put(route('archive.sbg', $submission), [
            'sbg_number' => '',
            'sbg_action' => route('archive.sbg', $submission),
            'sbg_label' => 'DEV/TES/001',
        ])->assertRedirect(route('archive.index'))->assertSessionHasErrors('sbg_number');
        $this->actingAs($teller)->from(route('archive.index'))->followingRedirects()->put(route('archive.sbg', $submission), [
            'sbg_number' => '',
            'sbg_action' => route('archive.sbg', $submission),
            'sbg_label' => 'DEV/TES/001',
        ])->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Archive/Index')->where('errors.sbg_number', 'Nomor SBG wajib diisi.'));

        $this->actingAs($teller)->from(route('archive.index'))
            ->put(route('archive.sbg', $submission), ['sbg_number' => 'SBG-JNP-0002'])
            ->assertRedirect(route('archive.index'))
            ->assertSessionHas('success', 'Nomor SBG tersimpan.');
        $this->assertSame('SBG-JNP-0002', $submission->fresh()->sbg_number);

        $this->actingAs($this->user('am.sulsel'))->put(route('archive.sbg', $submission), ['sbg_number' => 'X'])->assertForbidden();
    }

    public function test_archive_filters_by_submission_date_number_scope_and_sbg_and_exports_excel(): void
    {
        $approved = $this->createReadySubmission('kacab.jnp', ltv: 89.5);
        $approved->forceFill(['status' => SubmissionStatus::Disetujui, 'number' => 'DEV/2612/TES/001', 'submitted_at' => '2026-12-01 10:15:00', 'finished_at' => '2026-12-02 09:00:00', 'sbg_number' => 'SBG-JNP-0142'])->save();
        $rejected = $this->createReadySubmission('kacab.jnp', ltv: 89.5);
        $rejected->forceFill(['status' => SubmissionStatus::Ditolak, 'number' => 'DEV/2611/TES/002', 'submitted_at' => '2026-11-01 08:00:00', 'finished_at' => '2026-11-03 08:00:00'])->save();
        $teller = $this->user('teller.jnp');
        $jeneponto = $teller->branch;
        $jeneponto->update(['name' => 'Cabang Jeneponto']);
        $jeneponto->area->update(['name' => 'Area GHTS Jeneponto']);

        // User satu cabang hanya melihat cabang itu, area, dan PT-nya di pilihan filter.
        $this->actingAs($teller)->get(route('archive.index'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Archive/Index')
                ->has('companies', 1)->where('companies.0.name', $jeneponto->company->name)
                ->has('areas', 1)->where('areas.0.name', 'GHTS Jeneponto')
                ->has('branches', 1)->where('branches.0.id', (string) $jeneponto->id)
                ->has('submissions.data', 2)
                ->where('submissions.data.0.number', 'DEV/2612/TES/001')
                ->where('submissions.data.0.submitted', '01-12-2026 10:15:00')
                ->where('submissions.data.0.branch', 'Jeneponto')->where('branches.0.name', 'Jeneponto')
                // Tabel layar hanya menampilkan cabang; PT, area, dan tanggal selesai cukup di Excel.
                ->missing('submissions.data.0.company')->missing('submissions.data.0.area')->missing('submissions.data.0.finished')
                ->where('exportUrl', route('archive.export')));

        // Area Manager hanya melihat cabang di areanya; Admin melihat semua PT.
        $this->actingAs($this->user('am.sulsel'))->get(route('archive.index'))
            ->assertInertia(fn (Assert $page) => $page->has('areas', 1)->where('areas.0.id', (string) $jeneponto->area_id)
                ->where('branches', fn ($branches) => collect($branches)->every(fn (array $branch) => $branch['areaId'] === (string) $jeneponto->area_id)));
        $this->actingAs($this->user('admin'))->get(route('archive.index'))
            ->assertInertia(fn (Assert $page) => $page->where('companies', fn ($companies) => count($companies) > 1));

        $filtered = fn (array $query) => $this->actingAs($teller)->get(route('archive.index', $query));
        $filtered(['from' => '2026-11-15'])->assertInertia(fn (Assert $page) => $page->has('submissions.data', 1)->where('submissions.data.0.number', 'DEV/2612/TES/001')
            ->where('exportUrl', route('archive.export', ['from' => '2026-11-15'])));
        $filtered(['from' => '2026-11-30', 'to' => '2026-10-01'])->assertInertia(fn (Assert $page) => $page->has('submissions.data', 1)->where('submissions.data.0.number', 'DEV/2611/TES/002')
            ->where('filters.from', '2026-10-01')->where('filters.to', '2026-11-30'));
        $filtered(['number' => 'tes/002'])->assertInertia(fn (Assert $page) => $page->has('submissions.data', 1)->where('submissions.data.0.number', 'DEV/2611/TES/002'));
        $filtered(['sbg' => 'jnp-0142'])->assertInertia(fn (Assert $page) => $page->has('submissions.data', 1)->where('submissions.data.0.number', 'DEV/2612/TES/001'));
        $filtered(['company_id' => $jeneponto->company_id, 'area_id' => $jeneponto->area_id, 'branch_id' => $jeneponto->id])->assertInertia(fn (Assert $page) => $page->has('submissions.data', 2));
        $filtered(['branch_id' => $jeneponto->id + 1000])->assertInertia(fn (Assert $page) => $page->has('submissions.data', 0));

        // Tanggal setelah hari ini tidak dapat dipilih (max di kalender) dan ditolak server.
        $filtered([])->assertInertia(fn (Assert $page) => $page->where('today', today()->toDateString()));
        $this->actingAs($teller)->from(route('archive.index'))->get(route('archive.index', ['to' => today()->addDay()->toDateString()]))
            ->assertRedirect(route('archive.index'))->assertSessionHasErrors(['to' => 'Tanggal sampai dengan tidak boleh melewati hari ini.']);
        $this->actingAs($teller)->get(route('archive.export', ['from' => today()->addDay()->toDateString()]))->assertSessionHasErrors('from');

        $response = $this->actingAs($teller)->get(route('archive.export', ['from' => '2026-11-15']));
        $response->assertOk()->assertDownload('arsip-20261115-dst.xlsx');
        $zip = new \ZipArchive;
        $this->assertTrue($zip->open($response->getFile()->getPathname()));
        $sheet = $zip->getFromName('xl/worksheets/sheet1.xml');
        $zip->close();
        foreach (['Tanggal Pengajuan', 'Nama PT', 'Nama Area', 'Nama Cabang', 'Nomor Pengajuan', 'Nama Nasabah', 'Tanggal Selesai', 'Nomor SBG', 'Jumlah Unduhan', 'DEV/2612/TES/001', '01-12-2026 10:15:00', '02-12-2026 09:00:00', 'SBG-JNP-0142', 'Jeneponto', 'GHTS Jeneponto', $jeneponto->company->name] as $text) {
            $this->assertStringContainsString($text, $sheet);
        }
        $this->assertStringNotContainsString('DEV/2611/TES/002', $sheet);
        // Kata "Area" dan "Cabang" tidak diulang di isi kolom Nama Area dan Nama Cabang.
        $this->assertStringNotContainsString('Cabang Jeneponto', $sheet);
        $this->assertStringNotContainsString('Area GHTS Jeneponto', $sheet);

        $this->actingAs($this->user('admin'))->get(route('archive.export'))->assertOk()->assertDownload('arsip-semua.xlsx');
    }

    public function test_karat_is_limited_by_collateral_category_and_max_karat_is_fixed(): void
    {
        $kacab = $this->user('kacab.jnp');
        $category = fn (int $order) => CollateralCategory::where('sort_order', $order)->value('id');
        $payload = fn (int $categoryId, int|string $karat, int $maxKarat = 24) => [
            'transaction_type' => 'perpanjangan',
            'product_id' => Product::where('code', 'REG')->value('id'),
            'collaterals' => [[
                'collateral_category_id' => $categoryId,
                'karat' => $karat,
                'max_karat' => $maxKarat,
                'quantity' => 1,
                'unit' => 'pcs',
                'gross_weight' => 8.51,
                'net_weight' => 8.21,
                'description' => 'Gelang',
            ]],
            'customer_name' => 'NASABAH KARAT',
            'disbursement' => 5_000_000,
            'deviation_types' => ['ltv'],
            'ltv_requested' => 95,
            'reasons' => ['Nasabah lama.'],
        ];

        $this->actingAs($kacab)->get(route('submissions.create'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page
                ->where('categories.0.karatRange', [24, 24])
                ->where('categories.3.karatRange', [1, 24])
                ->where('categories.4.karatRange', [16, 24])
                ->where('categories.5.karatRange', [6, 16]));

        // Perhiasan non produk Hartadinata 16-23 karat: 16-24; di bawah 16 karat: 6-16; lainnya maksimal 24.
        foreach ([[5, 15, '16 sampai 24'], [5, 25, null], [6, 17, '6 sampai 16'], [6, 5, '6 sampai 16'], [4, 25, null]] as [$order, $karat, $range]) {
            $response = $this->actingAs($kacab)->from(route('submissions.create'))->post(route('submissions.store'), $payload($category($order), $karat))
                ->assertRedirect(route('submissions.create'))
                ->assertSessionHasErrors('collaterals.0.karat');
            if ($range !== null) {
                $response->assertSessionHasErrors(['collaterals.0.karat' => "Karatase barang jaminan ke-1 untuk kategori ini harus {$range} karat."]);
            }
        }
        $this->assertSame(0, Submission::where('customer_name', 'NASABAH KARAT')->count());

        // Batas rentang diterima; karat maksimal yang dikirim selain 24 tetap disimpan 24.
        foreach ([[5, 16], [5, 24], [6, 6], [6, 16]] as [$order, $karat]) {
            $this->actingAs($kacab)->post(route('submissions.store'), $payload($category($order), $karat, 22))->assertSessionHasNoErrors();
        }
        $saved = Submission::where('customer_name', 'NASABAH KARAT')->with('collaterals')->get()->flatMap->collaterals;
        $this->assertCount(4, $saved);
        $this->assertSame([24], $saved->pluck('max_karat')->map(fn ($value) => (int) $value)->unique()->values()->all());
    }

    public function test_gross_weight_cannot_be_less_than_net_weight(): void
    {
        $kacab = $this->user('kacab.jnp');
        $item = fn (float $gross, float $net) => ['collateral_category_id' => CollateralCategory::where('sort_order', 5)->value('id'), 'karat' => 21, 'quantity' => 1, 'unit' => 'pcs', 'gross_weight' => $gross, 'net_weight' => $net, 'description' => 'Gelang'];
        $payload = fn (array $collaterals) => [
            'transaction_type' => 'perpanjangan',
            'product_id' => Product::where('code', 'REG')->value('id'),
            'collaterals' => $collaterals,
            'customer_name' => 'NASABAH BERAT',
            'disbursement' => 5_000_000,
            'deviation_types' => ['ltv'],
            'ltv_requested' => 95,
            'reasons' => ['Nasabah lama.'],
        ];

        $this->actingAs($kacab)->from(route('submissions.create'))->post(route('submissions.store'), $payload([$item(8.51, 8.21), $item(8.20, 8.21)]))
            ->assertRedirect(route('submissions.create'))
            ->assertSessionHasErrors(['collaterals.1.gross_weight' => 'Berat kotor barang jaminan ke-2 tidak boleh lebih kecil dari berat bersih.'])
            ->assertSessionDoesntHaveErrors(['collaterals.0.gross_weight', 'collaterals.1.net_weight']);
        $this->assertSame(0, Submission::where('customer_name', 'NASABAH BERAT')->count());

        // Berat kotor sama dengan berat bersih diterima.
        $this->actingAs($kacab)->post(route('submissions.store'), $payload([$item(8.21, 8.21)]))->assertSessionHasNoErrors();
        $this->assertSame(1, Submission::where('customer_name', 'NASABAH BERAT')->count());
    }

    public function test_draft_cannot_be_saved_without_a_reason(): void
    {
        $kacab = $this->user('kacab.jnp');
        $payload = [
            'transaction_type' => 'perpanjangan',
            'product_id' => Product::where('code', 'REG')->value('id'),
            'collaterals' => [[
                'collateral_category_id' => CollateralCategory::where('sort_order', 5)->value('id'),
                'karat' => 21,
                'quantity' => 1,
                'unit' => 'pcs',
                'gross_weight' => 8.51,
                'net_weight' => 8.21,
                'description' => '1 pcs kalung 21K',
            ]],
            'customer_name' => 'NASABAH TANPA ALASAN',
            'disbursement' => 5_000_000,
            'deviation_types' => ['ltv'],
            'ltv_requested' => 95,
        ];

        foreach ([[], [''], ['', '   '], [null]] as $reasons) {
            $this->actingAs($kacab)->from(route('submissions.create'))->post(route('submissions.store'), $payload + ['reasons' => $reasons])
                ->assertRedirect(route('submissions.create'))
                ->assertSessionHasErrors(['reasons' => 'Alasan pengajuan wajib diisi minimal satu butir.']);
        }
        $this->assertSame(0, Submission::where('customer_name', 'NASABAH TANPA ALASAN')->count());

        // Butir kosong di samping butir yang terisi tetap boleh; yang kosong dibuang.
        $this->actingAs($kacab)->post(route('submissions.store'), $payload + ['reasons' => ['', 'Nasabah lama.']])->assertSessionHasNoErrors();
        $this->assertSame(['Nasabah lama.'], Submission::where('customer_name', 'NASABAH TANPA ALASAN')->sole()->reasons);
    }

    public function test_both_gcda_directors_sign_digitally_on_sheet_one(): void
    {
        $submission = $this->createReadySubmission('kacab.bjs', ltv: 95);
        $this->submit($submission, 'kacab.bjs');
        $submission->refresh();

        // GCDA memiliki dua Direksi: Direktur Utama (Suyat) dan Direktur (Litan), menandatangani bersamaan setelah Area Manager.
        $this->assertSame(['area_manager', 'direktur_pt', 'direktur_pt', 'gm_sd', 'direktur_utama'], $submission->steps->pluck('role.value')->all());
        $this->assertFalse($submission->requires_wet_signature);
        $directorSteps = $submission->steps->where('role', Role::DirekturPt)->values();
        $this->assertSame([2, 2], $directorSteps->pluck('sequence')->all());
        $this->assertSame(['Direktur Utama PT GCDA', 'Direktur PT GCDA'], $directorSteps->map->roleLabel()->all());
        $this->assertSame(['Suyat', 'Litan'], $directorSteps->map->officialName()->all());
        $this->assertSame([
            'Area Manager',
            'Direktur Utama '.$submission->company->name,
            'Direktur '.$submission->company->name,
        ], $submission->recipientLines(sheet: 1));

        $this->approveCurrentStep($submission, 'am.gcda');

        // Setiap Direksi hanya dapat menandatangani langkahnya sendiri dan keduanya diberi notifikasi.
        $router = app(ApprovalRouter::class);
        [$dirutStep, $direkturStep] = [$directorSteps[0]->fresh(), $directorSteps[1]->fresh()];
        $this->assertTrue($router->canAct($this->user('dir.gcda'), $dirutStep));
        $this->assertFalse($router->canAct($this->user('dir.gcda'), $direkturStep));
        $this->assertTrue($router->canAct($this->user('dir.gcda2'), $direkturStep));
        $this->assertTrue($this->user('dir.gcda2')->notifications->contains(fn ($notification) => str_contains($notification->data['message'], 'Direktur PT GCDA')));

        $this->actingAs($this->user('dir.gcda2'))
            ->post(route('approvals.approve', $direkturStep), ['password' => 'password', 'note' => 'Setuju.'])
            ->assertSessionHasNoErrors();
        // Masih menunggu Direktur Utama: GM S&D belum dapat menyetujui.
        $this->assertSame(2, $submission->fresh()->current_sequence);
        $this->assertFalse($router->canAct($this->user('gm.sd'), $submission->fresh()->steps->firstWhere('role', Role::GmSalesDistribution)));

        $this->actingAs($this->user('dir.gcda'))
            ->post(route('approvals.approve', $dirutStep), ['password' => 'password', 'note' => 'Setuju.'])
            ->assertSessionHasNoErrors();

        foreach (['gm.sd', 'dirut'] as $approver) {
            $this->approveCurrentStep($submission, $approver);
        }

        $submission->refresh();
        $this->assertSame(SubmissionStatus::Disetujui, $submission->status);
        $this->assertSame(['Direktur Utama', 'Direktur'], $submission->signatures->whereIn('approval_step_id', $directorSteps->pluck('id'))->sortBy('approval_step_id')->pluck('signer_position')->values()->all());
    }

    public function test_company_directors_follow_master_users_without_code_changes(): void
    {
        $admin = $this->user('admin');
        $litan = $this->user('dir.gcda2');
        $gcda = $litan->company;

        // Perubahan jabatan dan urutan cukup di Master Pengguna; tambah Direksi baru cukup membuat akun Direktur PT.
        $this->actingAs($admin)->put(route('master.users.update', $litan), [
            'name' => $litan->name, 'username' => $litan->username, 'role' => 'direktur_pt', 'position' => 'Direktur Operasional',
            'company_id' => $gcda->id, 'signing_order' => 3, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->actingAs($admin)->post(route('master.users.store'), [
            'name' => 'Direksi Baru', 'username' => 'dir.gcda3', 'role' => 'direktur_pt', 'position' => 'Direktur Keuangan PT. Gadai Cahaya Dana Abadi',
            'company_id' => $gcda->id, 'signing_order' => 2, 'password' => 'sementara123',
        ])->assertSessionHasNoErrors();

        $this->assertSame(['Suyat', 'Direksi Baru', 'Litan'], $gcda->signingDirectors()->pluck('name')->all());
        $this->actingAs($admin)->get(route('master.companies.index'))->assertInertia(fn (Assert $page) => $page->where('companies', fn ($companies) => collect(collect($companies)->firstWhere('code', 'GCDA')['directors'])
            ->map(fn (string $director) => explode(' · ', $director)[0])->all() === ['Suyat', 'Direksi Baru', 'Litan']));

        $submission = $this->createReadySubmission('kacab.bjs', ltv: 95);
        $this->submit($submission, 'kacab.bjs');
        $directorSteps = $submission->fresh()->steps->where('role', Role::DirekturPt)->values();

        $this->assertSame(['Direktur Utama PT GCDA', 'Direktur Keuangan PT. Gadai Cahaya Dana Abadi', 'Direktur Operasional PT GCDA'], $directorSteps->map->roleLabel()->all());

        // Direksi yang dinonaktifkan atau dijadikan alternatif tidak lagi ikut menandatangani pengajuan berikutnya.
        $litan->update(['is_alternate' => true]);
        $this->assertSame(['Suyat', 'Direksi Baru'], $gcda->signingDirectors()->pluck('name')->all());
        // Urutan tanda tangan hanya disimpan untuk Direktur PT.
        $this->actingAs($admin)->put(route('master.users.update', $litan), [
            'name' => $litan->name, 'username' => $litan->username, 'role' => 'gm_sd', 'position' => 'GM', 'signing_order' => 5, 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $this->assertNull($litan->fresh()->signing_order);
    }

    public function test_area_manager_level_stops_at_area_manager(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 89.5);
        $this->submit($submission, 'kacab.jnp');

        $this->assertSame(['area_manager'], $submission->fresh()->steps->pluck('role.value')->all());

        $this->approveCurrentStep($submission, 'am.sulsel');
        $this->assertSame(SubmissionStatus::Disetujui, $submission->fresh()->status);
    }

    public function test_return_for_revision_restarts_from_level_one(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 93);
        $this->submit($submission, 'kacab.jnp');
        $this->approveCurrentStep($submission, 'am.sulsel');

        $step = $submission->fresh()->steps->firstWhere('role.value', 'gm_sd');
        $this->actingAs($this->user('gm.sd'))->post(route('approvals.return', $step), ['note' => 'Lengkapi alasan.'])->assertSessionHasNoErrors();
        $this->assertSame(SubmissionStatus::PerluRevisi, $submission->fresh()->status);

        $this->submit($submission, 'kacab.jnp');
        $submission->refresh();
        $this->assertSame(1, $submission->current_sequence);
        $this->assertSame(ApprovalStep::STATUS_WAITING, $submission->steps->firstWhere('role.value', 'area_manager')->status);
    }

    public function test_reject_and_delegation(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 93);
        $this->submit($submission, 'kacab.jnp');

        Delegation::create([
            'from_user_id' => $this->user('am.sulsel')->id,
            'to_user_id' => $this->user('aom.sulsel')->id,
            'starts_on' => now()->subDay(), 'ends_on' => now()->addDay(),
            'created_by' => $this->user('admin')->id,
        ]);

        $this->approveCurrentStep($submission, 'aom.sulsel');
        $step = $submission->fresh()->steps->firstWhere('role.value', 'gm_sd');
        $this->actingAs($this->user('gm.sd'))->post(route('approvals.reject', $step), ['note' => 'Risiko terlalu tinggi.'])->assertSessionHasNoErrors();

        $this->assertSame(SubmissionStatus::Ditolak, $submission->fresh()->status);
    }

    public function test_director_with_secondary_gm_operasional_position_signs_gm_step_via_delegation(): void
    {
        $admin = $this->user('admin');
        $director = $this->user('dir.gcda');

        // Direktur PT GCDA merangkap GM Operasional (alternatif GM Sales & Distribution).
        $this->actingAs($admin)->put(route('master.users.update', $director), [
            'name' => $director->name, 'username' => $director->username,
            'role' => 'direktur_pt', 'position' => 'Direktur GCDA', 'company_id' => $director->company_id,
            'secondary_role' => 'gm_sd', 'secondary_position' => 'GM Operasional', 'is_active' => 1,
        ])->assertSessionHasNoErrors();
        $director->refresh();
        $this->assertSame('Direktur GCDA / GM Operasional', $director->positionsLabel());
        $this->actingAs($admin)->get(route('master.users.index'))->assertInertia(fn (Assert $page) => $page
            ->where('users.data', fn ($users) => collect($users)->firstWhere('username', 'dir.gcda')['secondary']['position'] === 'GM Operasional'));

        $submission = $this->createReadySubmission('kacab.jnp', ltv: 93);
        $this->submit($submission, 'kacab.jnp');
        $this->approveCurrentStep($submission, 'am.sulsel');
        $gmStep = $submission->fresh()->steps->firstWhere('role.value', 'gm_sd');

        // Tanpa delegasi, jabatan tambahan belum dapat menyetujui langkah GM.
        $this->assertFalse(app(ApprovalRouter::class)->canAct($director, $gmStep));

        $this->actingAs($admin)->post(route('master.delegations.store'), [
            'from_user_id' => $this->user('gm.sd')->id, 'to_user_id' => $director->id,
            'starts_on' => now()->toDateString(), 'ends_on' => now()->addDay()->toDateString(),
        ])->assertSessionHasNoErrors();

        // Pengajuan GHTS dapat dibuka walaupun peran utamanya Direktur PT GCDA.
        $this->actingAs($director)->get(route('submissions.show', $submission))->assertOk();
        $this->approveCurrentStep($submission, 'dir.gcda');

        $signature = $submission->fresh()->signatures()->where('approval_step_id', $gmStep->id)->first();
        $this->assertSame('GM Operasional', $signature->signer_position);
        $this->assertSame($director->id, $gmStep->fresh()->decided_by);

        $this->approveCurrentStep($submission, 'dirut');
        $this->assertSame(SubmissionStatus::Disetujui, $submission->fresh()->status);
    }

    public function test_archive_download_reminder_every_five_hours_until_downloaded(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 93);
        $this->submit($submission, 'kacab.jnp');
        foreach (['am.sulsel', 'gm.sd', 'dirut'] as $approver) {
            $this->approveCurrentStep($submission, $approver);
        }
        $this->assertSame(SubmissionStatus::Disetujui, $submission->fresh()->status);

        $kacab = $this->user('kacab.jnp');
        $reminders = fn () => $kacab->unreadNotifications()->get()->where('data.title', 'Arsip belum diunduh');

        $this->artisan('smart:archive-reminders')->assertSuccessful();
        $this->assertCount(0, $reminders());

        $this->travel(5)->hours();
        $this->artisan('smart:archive-reminders')->assertSuccessful();
        $this->assertCount(1, $reminders());
        $this->assertCount(1, $this->user('teller.jnp')->unreadNotifications()->get()->where('data.title', 'Arsip belum diunduh'));

        // Belum 5 jam sejak pengingat terakhir: tidak dikirim lagi.
        $this->travel(2)->hours();
        $this->artisan('smart:archive-reminders')->assertSuccessful();
        $firstReminder = $reminders()->first();

        // 5 jam berikutnya: pengingat baru menggantikan yang lama (tetap satu yang belum dibaca).
        $this->travel(3)->hours();
        $this->artisan('smart:archive-reminders')->assertSuccessful();
        $this->assertCount(1, $reminders());
        $this->assertNotSame($firstReminder->id, $reminders()->first()->id);

        // Setelah diunduh pengaju, pengingat berhenti.
        $this->actingAs($kacab)->get(route('archive.download', $submission))->assertOk();
        $kacab->unreadNotifications->markAsRead();
        $this->travel(6)->hours();
        $this->artisan('smart:archive-reminders')->assertSuccessful();
        $this->assertCount(0, $reminders());
    }

    public function test_regenerate_final_pdfs_keeps_signatures_and_logs_it(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 93);
        $this->submit($submission, 'kacab.jnp');
        foreach (['am.sulsel', 'gm.sd', 'dirut'] as $approver) {
            $this->approveCurrentStep($submission, $approver);
        }
        $submission->refresh();
        $codes = $submission->signatures()->pluck('verification_code')->sort()->values()->all();
        Storage::put($submission->final_pdf_path, 'format lama');

        $this->artisan('smart:regenerate-pdfs --dry-run')->expectsOutput('PDF final yang akan dibuat ulang: 1.')->assertSuccessful();
        $this->assertSame('format lama', Storage::get($submission->final_pdf_path));

        $this->artisan('smart:regenerate-pdfs')->expectsOutput('PDF final dibuat ulang: 1 dari 1.')->assertSuccessful();

        $this->assertStringStartsWith('%PDF', Storage::get($submission->final_pdf_path));
        $this->assertSame($codes, $submission->signatures()->pluck('verification_code')->sort()->values()->all());
        $this->assertTrue($submission->logs()->where('action', 'pdf_dibuat_ulang')->exists());
        $this->actingAs($this->user('kacab.jnp'))->get(route('submissions.show', $submission))->assertSee('PDF final dibuat ulang');
    }

    public function test_admin_fee_follows_se_018_and_lower_fee_is_deviation_up_to_gm(): void
    {
        $kacab = $this->user('kacab.jnp');
        $regular = Product::where('code', 'REG')->value('id');

        // Tiering SE 018: contoh Rp 10.000.000 -> Rp 50.000.
        foreach ([500_000 => 0, 1_000_000 => 10_000, 10_000_000 => 50_000, 10_000_001 => 85_000, 100_000_000 => 225_000, 150_000_000 => 250_000] as $amount => $fee) {
            $this->assertSame((float) $fee, AdminFee::normalFor($kacab->company_id, $regular, $amount), "Uang pinjaman {$amount}");
        }

        // Berlaku juga untuk Gadai Opsi Hartadinata (dan produk Rahn pada data asli); produk lain belum diatur.
        $this->assertSame(50_000.0, AdminFee::normalFor($kacab->company_id, Product::where('code', 'OPH')->value('id'), 10_000_000));
        $this->assertNull(AdminFee::normalFor($kacab->company_id, Product::where('code', 'ELK')->value('id'), 10_000_000));
        $this->assertTrue(AdminFee::appliesToProductCode('RMU'));
        $this->assertFalse(AdminFee::appliesToProductCode('GEL'));

        $store = fn (?int $adminFee) => $this->actingAs($kacab)->post(route('submissions.store'), [
            'transaction_type' => 'gadai_baru', 'product_id' => $regular,
            'collaterals' => [['collateral_category_id' => CollateralCategory::where('sort_order', 1)->value('id'), 'description' => 'Emasku', 'quantity' => 1, 'unit' => 'pcs', 'karat' => 24, 'gross_weight' => 10, 'net_weight' => 10]],
            'deviation_types' => ['admin'], 'customer_name' => 'Nasabah Prioritas', 'disbursement' => 10_000_000, 'admin_fee_requested' => $adminFee,
            'reasons' => ['Nasabah prioritas (prime customer).'],
        ]);

        // Biaya diajukan 50% (Rp 25.000) -> Deviasi Biaya Administrasi, rute sampai GM Sales & Distribution.
        $store(25_000)->assertSessionHasNoErrors();
        $submission = Submission::latest('id')->first();
        $evaluation = app(SubmissionWorkflow::class)->evaluate($submission);
        $this->assertSame(50_000.0, $evaluation['normals']['admin_fee']);
        $this->assertSame(['admin'], array_keys($evaluation['deviations']));
        $this->assertSame('GM Sales & Distribution', $evaluation['deviations']['admin']['level_label']);

        foreach (AttachmentType::required() as $type) {
            $this->actingAs($kacab)->post(route('attachments.store', $submission), ['type' => $type->value, 'files' => [UploadedFile::fake()->image($type->value.'.jpg', 40, 40)]]);
        }
        $this->submit($submission, 'kacab.jnp');
        $submission->refresh();
        $this->assertSame(['area_manager', 'gm_sd'], $submission->steps->pluck('role.value')->all());
        $this->assertSame('50000.00', $submission->admin_fee_normal);
        $this->assertStringContainsString('Deviasi Biaya Administrasi', $submission->perihal());
        $this->actingAs($kacab)->get(route('submissions.show', $submission))->assertSee('Biaya administrasi')->assertSee('50% dari normal');
        $this->actingAs($kacab)->get(route('submissions.pdf', $submission))->assertOk();

        // Lebih besar dari biaya normal tidak dapat diajukan; bila Deviasi Biaya Administrasi dicentang, biaya wajib diisi.
        $store(60_000)->assertSessionHasNoErrors();
        $this->assertContains('Biaya administrasi yang diajukan tidak boleh melebihi biaya administrasi normal.', app(SubmissionWorkflow::class)->evaluate(Submission::latest('id')->first())['errors']);
        $store(null)->assertSessionHasErrors(['admin_fee_requested' => 'Biaya administrasi yang diajukan wajib diisi karena Deviasi Biaya Administrasi dicentang.']);
        // Biaya sama dengan normal: dicentang tetapi bukan deviasi.
        $store(50_000)->assertSessionHasErrors('deviation_types');
    }

    public function test_active_loans_above_limit_are_one_obligor_deviation_up_to_dirut_and_dirkeu(): void
    {
        $kacab = $this->user('kacab.jnp');
        $regular = Product::where('code', 'REG')->value('id');
        $payload = fn (array $activeLoans) => [
            'transaction_type' => 'gadai_baru', 'product_id' => $regular,
            'collaterals' => [['collateral_category_id' => CollateralCategory::where('sort_order', 1)->value('id'), 'description' => 'Emasku', 'quantity' => 1, 'unit' => 'pcs', 'karat' => 24, 'gross_weight' => 10, 'net_weight' => 10]],
            'customer_name' => 'Nasabah Besar', 'disbursement' => 10_000_000, 'deviation_types' => ['one_obligor'],
            'active_loans' => $activeLoans,
            'reasons' => ['Nasabah loyal dengan riwayat pelunasan baik.'],
        ];

        // Total pinjaman aktif tepat Rp 250.000.000 belum termasuk One Obligor, sehingga centang One Obligor ditolak.
        $this->actingAs($kacab)->post(route('submissions.store'), $payload([
            ['disbursed_on' => '2026-05-02', 'sbg_number' => 'SBG-A-001', 'amount' => 250_000_000],
        ]))->assertSessionHasErrors(['deviation_types' => 'Deviasi One Obligor dicentang, tetapi nilai yang diajukan masih dalam batas normal. Ubah nilainya atau hapus centang One Obligor.']);
        $this->actingAs($kacab)->post(route('submissions.store'), $payload([]))->assertSessionHasErrors('active_loans');

        // Rincian wajib lengkap dan nomor SBG tidak boleh ganda.
        $this->actingAs($kacab)->post(route('submissions.store'), $payload([
            ['disbursed_on' => '2026-05-02', 'sbg_number' => 'SBG-A-001', 'amount' => 100_000_000],
            ['disbursed_on' => '', 'sbg_number' => 'SBG-A-001', 'amount' => ''],
        ]))->assertSessionHasErrors(['active_loans.1.disbursed_on', 'active_loans.1.sbg_number', 'active_loans.1.amount']);

        $this->actingAs($kacab)->post(route('submissions.store'), $payload([
            ['disbursed_on' => '2026-03-14', 'sbg_number' => 'SBG-A-001', 'amount' => 175_000_000],
            ['disbursed_on' => '2026-08-20', 'sbg_number' => 'SBG-A-002', 'amount' => 125_000_000],
        ]))->assertSessionHasNoErrors();
        $submission = Submission::latest('id')->first();
        $this->assertSame(['SBG-A-001', 'SBG-A-002'], $submission->activeLoans->pluck('sbg_number')->all());
        $this->assertSame(300_000_000.0, $submission->activeLoansTotal());

        $evaluation = app(SubmissionWorkflow::class)->evaluate($submission);
        $this->assertSame(['one_obligor'], array_keys($evaluation['deviations']));
        $this->assertSame('direktur_utama_keuangan', $evaluation['deviations']['one_obligor']['level']);
        $this->assertSame('Deviasi One Obligor', $evaluation['deviations']['one_obligor']['label']);

        // Evaluasi langsung di formulir memakai total pinjaman aktif.
        $this->actingAs($kacab)->postJson(route('submissions.evaluate'), ['product_id' => $regular, 'disbursement' => 10_000_000, 'active_loans_total' => 300_000_000])
            ->assertOk()->assertJsonPath('deviations.one_obligor.level', 'direktur_utama_keuangan');

        foreach (AttachmentType::required() as $type) {
            $this->actingAs($kacab)->post(route('attachments.store', $submission), ['type' => $type->value, 'files' => [UploadedFile::fake()->image($type->value.'.jpg', 40, 40)]]);
        }
        $this->submit($submission, 'kacab.jnp');
        $submission->refresh();
        $this->assertSame(['area_manager', 'direktur_pt', 'gm_sd', 'direktur_utama', 'direktur_keuangan'], $submission->steps->pluck('role.value')->all());
        $this->assertSame('Deviasi One Obligor - Gadai baru', $submission->perihal());

        $this->actingAs($kacab)->get(route('submissions.show', $submission))
            ->assertInertia(fn (Assert $page) => $page->where('submission.isOneObligor', true))
            ->assertSee('SBG-A-002')
            ->assertSee('14 Maret 2026');

        $memo = view('pdf.submission', [
            'submission' => $submission->load(['branch', 'product', 'collaterals.category', 'activeLoans', 'attachments', 'steps.decider', 'signatures']),
            'sheetOneSteps' => $submission->steps->where('sheet', 1)->values(),
            'sheetTwoSteps' => $submission->steps->where('sheet', 2)->values(),
            'submitterSignature' => null, 'signatureImages' => [], 'qrCodes' => [],
            'attachmentPages' => [], 'otherAttachments' => collect(),
        ])->render();
        $this->assertStringContainsString('LAMPIRAN · RINCIAN PINJAMAN AKTIF NASABAH', $memo);
        $this->assertStringContainsString('Dasar Deviasi One Obligor', $memo);
        $this->assertStringContainsString('SBG-A-001', $memo);
        $this->assertStringContainsString('300.000.000', $memo);

        foreach (['am.sulsel' => 'area_manager', 'gm.sd' => 'gm_sd', 'dirut' => 'direktur_utama', 'dirkeu' => 'direktur_keuangan'] as $username => $role) {
            $step = $submission->steps()->get()->first(fn (ApprovalStep $step) => $step->role->value === $role);
            $this->actingAs($this->user($username))
                ->post(route('approvals.approve', $step), ['password' => 'password', 'note' => 'Setuju.'])
                ->assertSessionHasNoErrors();
        }

        $submission->refresh();
        $this->assertSame(SubmissionStatus::Disetujui, $submission->status);
        Storage::assertExists($submission->final_pdf_path);
    }

    public function test_wrong_password_three_times_locks_account(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 93);
        $kacab = $this->user('kacab.jnp');

        foreach (range(1, 2) as $attempt) {
            $this->actingAs($kacab)->post(route('submissions.submit', $submission), ['password' => 'salah', 'signature_source' => 'draw', 'signature_data' => self::SIGNATURE])
                ->assertSessionHasErrors(['password' => "Salah kata sandi {$attempt}/3 kali, akun akan terkunci."]);
        }
        $this->actingAs($kacab)->post(route('submissions.submit', $submission), ['password' => 'salah', 'signature_source' => 'draw', 'signature_data' => self::SIGNATURE]);

        $this->assertTrue($kacab->fresh()->isLocked());
        $this->assertSame(SubmissionStatus::Draf, $submission->fresh()->status);
    }

    public function test_ltv_above_master_limit_cannot_be_submitted(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 105);

        $this->actingAs($this->user('kacab.jnp'))
            ->post(route('submissions.submit', $submission), ['password' => 'password', 'signature_source' => 'draw', 'signature_data' => self::SIGNATURE])
            ->assertSessionHasErrors('requirements');
    }

    public function test_reminder_command_notifies_missing_sbg(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 89.5);
        $this->submit($submission, 'kacab.jnp');
        $this->approveCurrentStep($submission, 'am.sulsel');
        $submission->update(['finished_at' => now()->subDays(2)]);

        $this->artisan('smart:reminders')->assertSuccessful();

        $this->assertTrue($this->user('teller.jnp')->notifications()->where('data', 'like', '%Nomor SBG belum diisi%')->exists());
    }

    public function test_pages_render_for_each_role(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 93);
        $this->submit($submission, 'kacab.jnp');

        $this->actingAs($this->user('am.sulsel'))->get(route('approvals.index'))->assertOk()->assertSee($submission->number);
        $this->actingAs($this->user('am.sulsel'))->get(route('submissions.show', $submission))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->where('actionableStep.approveUrl', fn (?string $url) => $url !== null));
        $this->actingAs($this->user('pusat'))->get(route('submissions.pdf', $submission))->assertOk()->assertHeader('Content-Type', 'application/pdf');
        $this->actingAs($this->user('kacab.bjs'))->get(route('submissions.show', $submission))->assertForbidden();

        $admin = $this->user('admin');
        foreach (['dashboard', 'archive.index', 'master.companies.index', 'master.areas.index', 'master.branches.index', 'master.users.index', 'master.roles.index', 'master.stle.index', 'master.delegations.index', 'master.audit.index'] as $route) {
            $this->actingAs($admin)->get(route($route))->assertOk();
        }
        foreach (['pinjaman', 'sewa', 'ltv'] as $type) {
            $this->actingAs($admin)->get(route('master.deviation.index', $type))->assertOk();
        }

        $code = $submission->signatures()->first()->verification_code;
        $this->post(route('logout'));
        $this->get(route('verify.show', $code))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Verify')->where('signature.image', fn (?string $image) => str_starts_with((string) $image, 'data:image/')));
    }

    private function createReadySubmission(string $username, float $ltv): Submission
    {
        $user = $this->user($username);

        $this->actingAs($user)->post(route('submissions.store'), [
            'transaction_type' => 'perpanjangan',
            'product_id' => Product::where('code', 'REG')->value('id'),
            'collaterals' => [[
                'collateral_category_id' => CollateralCategory::where('sort_order', 5)->value('id'),
                'karat' => 21,
                'quantity' => 1,
                'unit' => 'pcs',
                'gross_weight' => 8.51,
                'net_weight' => 8.21,
                'description' => '1 pcs kalung 21K, berat 8,51 / 8,21 gram',
            ]],
            'customer_name' => 'HJ NINI DG BULAENG',
            'customer_address' => 'PATTALASSANG',
            'disbursement' => 13_900_000,
            'deviation_types' => ['ltv'],
            'ltv_requested' => $ltv,
            'reasons' => ['Menarik minat masyarakat untuk menitipkan barang gadai emas.'],
        ])->assertSessionHasNoErrors();

        $submission = Submission::latest('id')->first();

        foreach (AttachmentType::required() as $type) {
            $this->actingAs($user)->post(route('attachments.store', $submission), [
                'type' => $type->value,
                'files' => [UploadedFile::fake()->image($type->value.'.jpg', 40, 40)],
            ])->assertSessionHasNoErrors();
        }

        return $submission;
    }

    public function test_precious_metal_category_always_uses_24_karat(): void
    {
        $user = $this->user('kacab.jnp');
        $lm = CollateralCategory::where('is_precious_metal', true)->orderBy('sort_order')->firstOrFail();
        $jewellery = CollateralCategory::where('is_precious_metal', false)->orderBy('sort_order')->firstOrFail();

        $this->actingAs($user)->get(route('submissions.create'))->assertOk()->assertInertia(fn (Assert $page) => $page->where('preciousMetalKarat', 24)
            ->where('categories', fn ($categories) => collect($categories)->firstWhere('id', $lm->id)['isPreciousMetal'] === true));

        // Karatase yang dikirim untuk kategori LM diabaikan; perhiasan tetap memakai karatase yang diisi.
        $this->actingAs($user)->post(route('submissions.store'), [
            'transaction_type' => 'gadai_baru',
            'product_id' => Product::where('code', 'REG')->value('id'),
            'collaterals' => [
                ['collateral_category_id' => $lm->id, 'description' => 'EMASKU', 'quantity' => 1, 'unit' => 'keping', 'karat' => 18, 'max_karat' => 20, 'gross_weight' => 20, 'net_weight' => 20],
                ['collateral_category_id' => $jewellery->id, 'description' => 'Cincin 18K', 'quantity' => 1, 'unit' => 'pcs', 'karat' => 18, 'gross_weight' => 3.3, 'net_weight' => 3.1],
            ],
            'customer_name' => 'Nasabah LM',
            'disbursement' => 12_000_000,
            'deviation_types' => ['ltv'],
            'ltv_requested' => 93,
            'reasons' => ['Barang jaminan logam mulia.'],
        ])->assertSessionHasNoErrors();

        $collaterals = Submission::latest('id')->firstOrFail()->collaterals()->orderBy('id')->get();
        $this->assertSame([24, 24], [$collaterals[0]->karat, $collaterals[0]->max_karat]);
        $this->assertSame(18, $collaterals[1]->karat);
    }

    public function test_max_financing_uses_requested_ltv_or_default_ltv(): void
    {
        $submission = $this->createReadySubmission('kacab.jnp', ltv: 93);
        $appraisal = (float) $submission->appraisal;
        $this->assertGreaterThan(0, $appraisal);

        // Deviasi LTV diajukan: Maksimal Pembiayaan = total taksiran × LTV yang diajukan.
        $this->assertSame(round($appraisal * 93 / 100, 2), $submission->maxFinancing());
        $this->actingAs($this->user('kacab.jnp'))->get(route('submissions.show', $submission))->assertOk()
            ->assertSee('Pembiayaan yang diajukan')->assertSee('Maksimal Pembiayaan')
            ->assertSee(rupiah(round($appraisal * 93 / 100, 2)))->assertSee('LTV yang diajukan');

        // Tanpa Deviasi LTV (draf belum menyimpan default LTV): dihitung dengan default LTV dari master.
        $submission->update(['ltv_requested' => null, 'ltv_normal' => null]);
        $this->assertNull($submission->maxFinancing());
        $this->assertSame(round($appraisal * 80 / 100, 2), $submission->maxFinancing(80));

        $defaultLtv = app(SubmissionWorkflow::class)->evaluate($submission)['normals']['ltv'];
        $this->actingAs($this->user('kacab.jnp'))->get(route('submissions.show', $submission))->assertOk()
            ->assertSee(rupiah(round($appraisal * $defaultLtv / 100, 2)))->assertSee('(default LTV)', false);
    }

    public function test_submission_accepts_multiple_collaterals_and_uses_highest_ltv_level(): void
    {
        $user = $this->user('kacab.jnp');
        $categories = CollateralCategory::orderBy('sort_order')->get();
        $evaluator = app(DeviationEvaluator::class);
        $company = $user->branch->company;
        $levelFor = fn (array $categoryIds) => $evaluator->evaluate($company, null, $categoryIds, null, 93, null)['deviations']['ltv']['level'] ?? null;
        $positions = ApprovalPosition::byCode();
        $rank = fn (?string $code) => $code ? $positions[$code]->rank : 0;

        $combined = $levelFor([$categories[0]->id, $categories[4]->id]);
        $this->assertSame(max($rank($levelFor([$categories[0]->id])), $rank($levelFor([$categories[4]->id]))), $rank($combined));

        $this->actingAs($user)->post(route('submissions.store'), [
            'transaction_type' => 'gadai_baru',
            'product_id' => Product::where('code', 'REG')->value('id'),
            'collaterals' => [
                ['collateral_category_id' => $categories[0]->id, 'description' => '1 pcs LM Emasku 10 gram', 'quantity' => 1, 'unit' => 'keping', 'karat' => 24, 'gross_weight' => 10, 'net_weight' => 10],
                ['collateral_category_id' => $categories[4]->id, 'description' => '1 pcs cincin 18K, berat 3,10 gram', 'quantity' => 1, 'unit' => 'pcs', 'karat' => 18, 'max_karat' => 24, 'gross_weight' => 3.3, 'net_weight' => 3.1],
            ],
            'customer_name' => 'Nasabah Dua Barang',
            'disbursement' => 12_000_000,
            'deviation_types' => ['ltv'],
            'ltv_requested' => 93,
            'reasons' => ['Dua barang jaminan dalam satu SBG.'],
        ])->assertSessionHasNoErrors();

        $submission = Submission::latest('id')->first();
        $this->assertSame(['1 pcs LM Emasku 10 gram', '1 pcs cincin 18K, berat 3,10 gram'], $submission->collaterals->pluck('description')->all());

        // Taksiran per barang = (karat / 24) x STLE 2.125.000 x berat bersih; total = jumlah taksiran barang.
        $this->assertSame(['21250000.00', '4940625.00'], $submission->collaterals->pluck('appraisal')->all());
        $this->assertSame('26190625.00', $submission->appraisal);
        $this->assertSame('2125000.00', $submission->stle);
        $this->assertSame($combined, app(SubmissionWorkflow::class)->evaluate($submission)['deviations']['ltv']['level'] ?? null);

        $this->actingAs($user)->get(route('submissions.show', $submission))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->has('submission.collaterals', 2))
            ->assertSeeInOrder(['1 pcs LM Emasku 10 gram', '1 keping', '24/24', '10,00 / 10,00 gr', '1 pcs cincin 18K', '18/24', '3,30 / 3,10 gr']);
        $this->actingAs($user)->get(route('submissions.pdf', $submission))->assertOk();

        // Karat dan berat bersih wajib untuk setiap barang (dipakai rumus taksiran); karat tidak boleh melebihi karat maksimal.
        // Dipakai kategori perhiasan karena karatase kategori LM selalu 24 karat.
        $update = fn (array $item) => $this->actingAs($user)->put(route('submissions.update', $submission), [
            'transaction_type' => 'gadai_baru',
            'product_id' => $submission->product_id,
            'collaterals' => [$item + ['collateral_category_id' => $categories[4]->id, 'description' => 'Cincin 21K', 'quantity' => 1, 'unit' => 'pcs', 'gross_weight' => 6]],
            'customer_name' => 'Nasabah Dua Barang',
            'disbursement' => 12_000_000,
            'deviation_types' => ['ltv'],
            'ltv_requested' => 93,
            'reasons' => ['Ubah barang.'],
        ]);
        $update(['net_weight' => 5])->assertSessionHasErrors('collaterals.0.karat');
        $update(['karat' => 24])->assertSessionHasErrors('collaterals.0.net_weight');
        $update(['karat' => 25, 'net_weight' => 5])->assertSessionHasErrors('collaterals.0.karat');
        $update(['karat' => 24, 'net_weight' => 7])->assertSessionHasErrors(['collaterals.0.gross_weight' => 'Berat kotor barang jaminan ke-1 tidak boleh lebih kecil dari berat bersih.']);
        $update(['karat' => 24, 'net_weight' => 5, 'unit' => '', 'quantity' => 0])->assertSessionHasErrors(['collaterals.0.unit', 'collaterals.0.quantity']);
        $this->assertCount(2, $submission->fresh()->collaterals);
    }

    public function test_empty_ltv_and_rate_use_normal_values_and_memo_lists_recipients(): void
    {
        $user = $this->user('kacab.jnp');
        $base = [
            'transaction_type' => 'gadai_baru',
            'product_id' => Product::where('code', 'REG')->value('id'),
            'collaterals' => [['collateral_category_id' => CollateralCategory::where('sort_order', 1)->value('id'), 'description' => 'Emasku', 'quantity' => 12, 'unit' => 'pcs', 'karat' => 24, 'gross_weight' => 30, 'net_weight' => 30]],
            'customer_name' => 'Nasabah LTV Kosong',
            'disbursement' => 62_916_000,
            'reasons' => ['Nasabah aktif.'],
        ];

        // Pencairan di atas limit Kepala Cabang wajib dicentang sebagai Deviasi Limit Transaksi; jenis deviasi wajib dipilih.
        $this->actingAs($user)->post(route('submissions.store'), $base + ['deviation_types' => ['ltv'], 'ltv_requested' => 93])
            ->assertSessionHasErrors(['deviation_types' => 'Nilai yang diajukan melewati batas normal Limit Transaksi. Centang Deviasi Limit Transaksi pada jenis deviasi.']);
        $this->actingAs($user)->post(route('submissions.store'), $base)->assertSessionHasErrors(['deviation_types' => 'Pilih minimal satu jenis deviasi yang diajukan.']);
        $this->actingAs($user)->post(route('submissions.store'), $base + ['deviation_types' => ['ltv']])->assertSessionHasErrors('ltv_requested');
        $this->assertSame(0, Submission::count());

        // LTV dan rate yang tidak dicentang sebagai deviasi tidak disimpan dan memakai nilai default.
        $this->actingAs($user)->post(route('submissions.store'), $base + ['deviation_types' => ['limit'], 'ltv_requested' => 93, 'rate_requested' => 1.5])->assertSessionHasNoErrors();

        $submission = Submission::latest('id')->first();
        $this->assertNull($submission->ltv_requested);
        $this->assertNull($submission->rate_requested);
        $this->assertSame(['limit'], $submission->deviation_types);
        $this->assertSame('Deviasi Limit Transaksi - Gadai baru', $submission->perihal());
        $this->assertArrayNotHasKey('ltv', app(SubmissionWorkflow::class)->evaluate($submission)['deviations']);
        $this->actingAs($user)->get(route('submissions.show', $submission))->assertOk()->assertSee('98,00%')->assertSee('(default)');

        foreach (AttachmentType::required() as $type) {
            $this->actingAs($user)->post(route('attachments.store', $submission), ['type' => $type->value, 'files' => [UploadedFile::fake()->image($type->value.'.jpg', 40, 40)]]);
        }
        $this->submit($submission, 'kacab.jnp');

        $submission->refresh()->load('steps', 'company');
        $this->assertSame('98.00', $submission->ltv_normal);
        $this->assertSame(['Area Manager'], $submission->recipientLines());
    }

    public function test_penaksir_submits_only_with_kepala_cabang_delegation(): void
    {
        $submission = $this->createReadySubmission('penaksir.jnp', ltv: 93);

        $this->actingAs($this->user('penaksir.jnp'))
            ->post(route('submissions.submit', $submission), ['password' => 'password', 'signature_source' => 'draw', 'signature_data' => self::SIGNATURE])
            ->assertForbidden();

        $this->delegateKepalaCabang('kacab.jnp', 'penaksir.jnp')->assertSessionHasNoErrors();
        $this->submit($submission, 'penaksir.jnp');

        $submission->refresh();
        $this->assertSame(SubmissionStatus::MenungguApproval, $submission->status);
        $this->assertSame($this->user('penaksir.jnp')->id, $submission->submitted_by);

        // Penaksir bukan approver: langkah Area Manager tetap disetujui Area Manager.
        $this->approveCurrentStep($submission, 'am.sulsel');
        $this->assertSame(3, $submission->fresh()->current_sequence);
    }

    public function test_area_manager_creates_submission_only_with_kepala_cabang_delegation(): void
    {
        $areaManager = $this->user('am.sulsel');
        $this->actingAs($areaManager)->get(route('submissions.create'))->assertForbidden();

        // Data fasilitas eksisting tidak lagi diisi (Surat Pernyataan hanya untuk Deviasi STLE yang ditunda).
        $this->actingAs($this->user('kacab.jnp'))->get(route('submissions.create'))->assertOk()
            ->assertInertia(fn (Assert $page) => $page->component('Submissions/Form')
                ->missing('initial.existing_facility')->where('initial.active_loans', [])->has('initial.reasons')
                ->where('deviationChecklist', fn ($items) => collect($items)->pluck('label')->contains('Sewa (Rate)')))
            ->assertDontSee('Pencairan baru / UP');

        $this->delegateKepalaCabang('kacab.jnp', 'am.sulsel')->assertSessionHasNoErrors();
        $this->actingAs($areaManager)->get(route('submissions.create'))->assertOk()->assertSee('Cabang Jeneponto');

        $submission = $this->createReadySubmission('am.sulsel', ltv: 93);
        $this->assertSame($this->user('kacab.jnp')->branch_id, $submission->branch_id);
        $this->submit($submission, 'am.sulsel');

        // Area Manager yang mengajukan: level Area Manager disetujui GM (BR-24).
        $this->approveCurrentStep($submission, 'gm.sd');
        $this->assertSame(SubmissionStatus::MenungguApproval, $submission->fresh()->status);
    }

    public function test_kepala_cabang_delegation_requires_stand_in_covering_the_branch(): void
    {
        $this->delegateKepalaCabang('kacab.jnp', 'am.gcda')->assertSessionHasErrors('to_user_id');
        $this->delegateKepalaCabang('kacab.jnp', 'teller.jnp')->assertSessionHasErrors('to_user_id');
        $this->delegateKepalaCabang('kacab.jnp', 'aom.sulsel')->assertSessionHasNoErrors();

        $this->assertTrue($this->user('aom.sulsel')->canCreateSubmissions());
    }

    private function delegateKepalaCabang(string $from, string $to): TestResponse
    {
        return $this->actingAs($this->user('admin'))->post(route('master.delegations.store'), [
            'from_user_id' => $this->user($from)->id,
            'to_user_id' => $this->user($to)->id,
            'starts_on' => now()->toDateString(),
            'ends_on' => now()->addDays(2)->toDateString(),
            'reason' => 'Kepala Cabang cuti',
        ]);
    }

    private function submit(Submission $submission, string $username): void
    {
        $this->actingAs($this->user($username))
            ->post(route('submissions.submit', $submission), ['password' => 'password', 'signature_source' => 'draw', 'signature_data' => self::SIGNATURE])
            ->assertSessionHasNoErrors();
    }

    private function approveCurrentStep(Submission $submission, string $username): void
    {
        $submission->refresh();
        $step = $submission->steps->where('sequence', $submission->current_sequence)->firstWhere('status', ApprovalStep::STATUS_WAITING);
        $this->assertNotNull($step, 'Tidak ada langkah yang menunggu untuk '.$username);

        $this->actingAs($this->user($username))
            ->post(route('approvals.approve', $step), ['password' => 'password', 'note' => 'Setuju.'])
            ->assertSessionHasNoErrors();
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
