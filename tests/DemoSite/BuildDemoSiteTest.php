<?php

namespace Tests\DemoSite;

use App\Enums\AttachmentType;
use App\Enums\HpsType;
use App\Enums\SubmissionStatus;
use App\Models\ApprovalStep;
use App\Models\AppSetting;
use App\Models\CollateralCategory;
use App\Models\Product;
use App\Models\Submission;
use App\Models\User;
use App\Services\HpsImporter;
use App\Support\XlsxWriter;
use Database\Seeders\DatabaseSeeder;
use Database\Seeders\DemoUserSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

/**
 * Pembuat demo statis SMART untuk GitHub Pages (folder docs/).
 *
 * Halaman React SMART yang asli (Inertia) dirender dengan data contoh (nama orang dan nasabah fiktif): data halaman
 * disimpan di setiap berkas HTML statis per peran dan URL di dalamnya diubah menjadi nama berkas demo. Di browser,
 * assets/demo.js membatalkan kunjungan Inertia: membuka halaman berarti membuka berkas demo, menyimpan hanya
 * menampilkan pesan demo.
 * Bukan bagian dari suite tes biasa. Jalankan ulang setelah tampilan berubah:
 *
 *     npm run build
 *     php vendor/bin/phpunit tests/DemoSite
 */
class BuildDemoSiteTest extends TestCase
{
    use RefreshDatabase;

    private const SIGNATURE = 'data:image/png;base64,iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAYAAAAfFcSJAAAADUlEQVR42mNkYPhfDwAChwGA60e6kgAAAABJRU5ErkJggg==';

    /**
     * Peran yang dapat dipilih di halaman depan demo: kunci berkas => [username, judul, keterangan].
     *
     * @var array<string, array{0: string, 1: string, 2: string}>
     */
    private const ROLES = [
        'kasir' => ['teller.jnp', 'Kasir', 'Membuat draf pengajuan dan mengisi nomor SBG.'],
        'kacab' => ['kacab.jnp', 'Kepala Cabang', 'Mengajukan pengajuan cabang dan mengisi nomor SBG.'],
        'am' => ['am.sulsel', 'Area Manager', 'Menyetujui pengajuan di level area.'],
        'dirut' => ['dirut', 'Direktur Utama', 'Menyetujui pengajuan di level tertinggi.'],
        'audit' => ['audit', 'Internal Control & Audit', 'Melihat seluruh pengajuan, arsip, dan log audit.'],
        'admin' => ['admin', 'Administrator', 'Mengelola data master, pengguna, peranan, dan pengaturan.'],
    ];

    /**
     * Nama fiktif untuk akun contoh; halaman demo bersifat publik.
     *
     * @var array<string, string>
     */
    private const NAMES = [
        'pusat' => 'Rudi Hartono', 'audit' => 'Maya Anggraini', 'teller.jnp' => 'Sari Wulandari', 'penaksir.jnp' => 'Agus Setiawan',
        'kacab.jnp' => 'Budi Santoso', 'am.sulsel' => 'Hendra Wijaya', 'aom.sulsel' => 'Fitri Handayani', 'teller.bjs' => 'Nur Aisyah',
        'kacab.bjs' => 'Dimas Prasetyo', 'am.gcda' => 'Rizky Ramadhan', 'dir.gcda' => 'Bambang Susilo', 'dir.gcda2' => 'Lina Marlina',
        'gm.sd' => 'Arif Gunawan', 'gm.ops' => 'Yudi Firmansyah', 'dirut' => 'Joko Purnomo', 'dirkeu' => 'Ratna Sari',
        'dir.bo' => 'Eko Saputra', 'admin' => 'Admin Demo',
    ];

    /**
     * Halaman yang tidak dirender (unduhan, keluar, endpoint latar belakang).
     */
    private const SKIPPED = '#^/(logout|sesi/|verifikasi/|lampiran/|notifikasi/|arsip/excel|arsip/\d+/(unduh|tanda-tangan-basah)|pengajuan/\d+/pdf|master/log-audit/excel|master/hps/)#';

    private const MAX_PAGES_PER_ROLE = 90;

    /**
     * Alamat yang ditulis langsung di komponen React (bukan dari props), sebagai titik awal penelusuran.
     */
    private const START_PATHS = ['/', '/pengajuan', '/pengajuan/create', '/persetujuan', '/arsip', '/notifikasi', '/profil', '/profil/tanda-tangan', '/profil/kata-sandi', '/master/area', '/master/log-audit'];

    /**
     * Blok data halaman Inertia di HTML: pembuka, JSON halaman, penutup.
     */
    private const PAGE_SCRIPT = '#(<script data-page="app" type="application/json">)(.*?)(</script>)#s';

    private string $output;

    /**
     * @var array<string, array<string, string>> peran => [path => nama berkas]
     */
    private array $files = [];

    protected function setUp(): void
    {
        parent::setUp();

        Storage::fake();
        $this->seed([DatabaseSeeder::class, DemoUserSeeder::class]);
        AppSetting::put(AppSetting::IDLE_TIMEOUT_MINUTES, (string) AppSetting::maxIdleTimeoutMinutes());

        // Nama fiktif dan tanda tangan tersimpan untuk setiap akun contoh (dipakai approver).
        User::query()->each(function (User $user): void {
            $path = 'user-signatures/'.$user->username.'.png';
            Storage::put($path, base64_decode(substr(self::SIGNATURE, strlen('data:image/png;base64,'))));
            $user->forceFill([
                'name' => self::NAMES[$user->username] ?? 'Pengguna Demo '.$user->id,
                'must_change_password' => false,
                'signature_path' => $path,
            ])->save();
        });

        $this->output = base_path('docs');
    }

    public function test_build_demo_site(): void
    {
        $this->createSampleSubmissions();

        File::deleteDirectory($this->output);
        File::ensureDirectoryExists($this->output.'/assets');
        $this->copyAssets();

        foreach (self::ROLES as $key => [$username]) {
            $this->crawl($key, User::where('username', $username)->firstOrFail());
        }

        foreach (self::ROLES as $key => [$username]) {
            $this->writePages($key, User::where('username', $username)->firstOrFail());
        }

        File::put($this->output.'/index.html', $this->indexPage());
        File::put($this->output.'/tidak-tersedia.html', $this->unavailablePage());
        File::put($this->output.'/.nojekyll', '');

        $this->assertFileExists($this->output.'/kacab-dashboard.html');
        $this->assertFileExists($this->output.'/admin-master-log-audit.html');
    }

    /**
     * Contoh Master HPS fiktif (Handphone dan Laptop), diunggah lewat importer yang sama dengan menu Master HPS.
     */
    private function sampleHps(): void
    {
        $rows = [
            HpsType::Handphone->value => [
                [1, 'ALL', 'SAMSUNG', 'GALAXY A15', 'SM-A155F', 8, 128, 1_650_000],
                [2, 'ALL', 'SAMSUNG', 'GALAXY A55 5G', 'SM-A556E', 8, 256, 3_900_000],
                [3, 'ALL', 'XIAOMI', 'REDMI NOTE 13', '-', 8, 256, 1_900_000],
                [4, 'ALL', 'OPPO', 'RENO 11F 5G', 'CPH2603', 8, 256, 2_600_000],
                [5, 'ALL', 'APPLE', 'IPHONE 13', 'IBOX', '-', 128, 5_200_000],
            ],
            HpsType::Laptop->value => [
                [1, 'ALL', 'ASUS', 'VIVOBOOK 14', 'A1404ZA', 8, 512, 'SSD', 'INTEL UHD', 2023, 4_200_000],
                [2, 'ALL', 'LENOVO', 'IDEAPAD SLIM 3', '15IAH8', 16, 512, 'SSD', 'INTEL UHD', 2024, 5_100_000],
            ],
        ];

        foreach (HpsType::cases() as $type) {
            $path = tempnam(sys_get_temp_dir(), 'demo-hps').'.xlsx';
            XlsxWriter::write($path, 'HPS', array_keys($type->columns()), $rows[$type->value]);
            app(HpsImporter::class)->import($type, new UploadedFile($path, 'Contoh HPS '.$type->label().'.xlsx', null, null, true), $this->user('admin'));
        }
    }

    /**
     * Pengajuan contoh dalam berbagai status: disetujui (SBG belum dan sudah diisi), menunggu approval,
     * perlu revisi, ditolak, dan draf.
     */
    private function createSampleSubmissions(): void
    {
        $this->sampleHps();

        $approved = $this->draft('kacab.jnp', 'Siti Rahmawati', 93, 13_900_000);
        $this->submit($approved, 'kacab.jnp');
        $this->approveAll($approved);

        $approvedWithSbg = $this->draft('kacab.jnp', 'Ahmad Fauzi', 92, 12_500_000);
        $this->submit($approvedWithSbg, 'kacab.jnp');
        $this->approveAll($approvedWithSbg);
        $this->actingAs($this->user('teller.jnp'))->put(route('archive.sbg', $approvedWithSbg), ['sbg_number' => 'SBG-JNP-2026-0142']);

        $waiting = $this->draft('kacab.jnp', 'Andi Pratama', 94, 14_000_000);
        $this->submit($waiting, 'kacab.jnp');

        $revision = $this->draft('kacab.jnp', 'Dewi Kurniasih', 93.5, 13_000_000);
        $this->submit($revision, 'kacab.jnp');
        $this->decide($revision, 'approvals.return', 'Lengkapi foto timbangan yang lebih jelas.');

        $rejected = $this->draft('kacab.jnp', 'Rahmat Hidayat', 97, 15_500_000);
        $this->submit($rejected, 'kacab.jnp');
        $this->decide($rejected, 'approvals.reject', 'LTV terlalu tinggi untuk jaminan ini.');

        $this->draft('teller.jnp', 'Rina Kartika', 92.5, 11_000_000);
    }

    private function draft(string $username, string $customer, float $ltv, int $disbursement): Submission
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
            'customer_name' => strtoupper($customer),
            'customer_address' => 'Alamat contoh',
            'disbursement' => $disbursement,
            'deviation_types' => ['ltv'],
            'ltv_requested' => $ltv,
            'reasons' => ['Nasabah lama dengan riwayat pembayaran baik.'],
        ])->assertSessionHasNoErrors();

        $submission = Submission::latest('id')->firstOrFail();

        foreach (AttachmentType::required() as $type) {
            $this->actingAs($user)->post(route('attachments.store', $submission), [
                'type' => $type->value,
                'files' => [UploadedFile::fake()->image($type->value.'.jpg', 40, 40)],
            ]);
        }

        return $submission;
    }

    private function submit(Submission $submission, string $username): void
    {
        $this->actingAs($this->user($username))
            ->post(route('submissions.submit', $submission), ['password' => 'password', 'signature_source' => 'draw', 'signature_data' => self::SIGNATURE])
            ->assertSessionHasNoErrors();
    }

    /**
     * Menyetujui setiap langkah yang menunggu dengan akun contoh yang berwenang, sampai pengajuan selesai.
     */
    private function approveAll(Submission $submission): void
    {
        for ($guard = 0; $guard < 10 && $submission->refresh()->status === SubmissionStatus::MenungguApproval; $guard++) {
            $step = $this->waitingStep($submission);

            foreach ($this->candidates($step) as $candidate) {
                $this->actingAs($candidate)->post(route('approvals.approve', $step), ['password' => 'password', 'note' => 'Setuju.']);

                if ($step->refresh()->status !== ApprovalStep::STATUS_WAITING) {
                    break;
                }
            }
        }

        $this->assertSame(SubmissionStatus::Disetujui, $submission->refresh()->status);
    }

    private function decide(Submission $submission, string $route, string $note): void
    {
        $step = $this->waitingStep($submission->refresh());

        foreach ($this->candidates($step) as $candidate) {
            $this->actingAs($candidate)->post(route($route, $step), ['password' => 'password', 'note' => $note]);

            if ($step->refresh()->status !== ApprovalStep::STATUS_WAITING) {
                return;
            }
        }
    }

    private function waitingStep(Submission $submission): ApprovalStep
    {
        return $submission->steps()->where('sequence', $submission->current_sequence)->where('status', ApprovalStep::STATUS_WAITING)->firstOrFail();
    }

    /**
     * @return iterable<User>
     */
    private function candidates(ApprovalStep $step): iterable
    {
        if ($step->assigned_user_id) {
            yield User::findOrFail($step->assigned_user_id);
        }

        yield from User::where('role', $step->role)->get();
    }

    /**
     * Menelusuri halaman yang dapat dibuka peran ini. Tautan diambil dari props halaman React (URL dari route())
     * ditambah alamat yang ditulis langsung di komponen React (START_PATHS). Formulir pengguna yang dimuat saat dialog
     * dibuka (JSON) ikut disimpan sebagai berkas .json.
     */
    private function crawl(string $key, User $user): void
    {
        $queue = self::START_PATHS;
        $this->files[$key] = [];

        while ($queue !== [] && count($this->files[$key]) < self::MAX_PAGES_PER_ROLE) {
            $path = array_shift($queue);

            if (isset($this->files[$key][$path])) {
                continue;
            }

            $response = $this->actingAs($user)->get($path);
            $data = $response->getStatusCode() === 200 ? $this->responseData($response->getContent(), (string) $response->headers->get('Content-Type')) : null;

            if ($data === null) {
                continue;
            }

            $extension = str_contains((string) $response->headers->get('Content-Type'), 'json') ? 'json' : 'html';
            $this->files[$key][$path] = $key.'-'.($path === '/' ? 'dashboard' : Str::slug(str_replace('/', '-', trim($path, '/')))).'.'.$extension;

            foreach ($this->links($data) as $link) {
                if (! isset($this->files[$key][$link]) && ! in_array($link, $queue, true)) {
                    $queue[] = $link;
                }
            }
        }
    }

    /**
     * Data halaman: objek halaman Inertia dari HTML, atau isi respons JSON. Null bila bukan keduanya.
     *
     * @return array<mixed>|null
     */
    private function responseData(string $content, string $contentType): ?array
    {
        if (str_contains($contentType, 'json')) {
            $data = json_decode($content, true);

            return is_array($data) ? $data : null;
        }

        if (str_contains($contentType, 'text/html') && preg_match(self::PAGE_SCRIPT, $content, $match)) {
            return json_decode($match[2], true);
        }

        return null;
    }

    /**
     * Merender ulang halaman yang ditemukan (data sudah lengkap) dan menulisnya sebagai HTML atau JSON statis.
     */
    private function writePages(string $key, User $user): void
    {
        foreach ($this->files[$key] as $path => $file) {
            $response = $this->actingAs($user)->get($path);
            $data = $this->responseData($response->getContent(), (string) $response->headers->get('Content-Type'));

            if (str_ends_with($file, '.json')) {
                File::put($this->output.'/'.$file, json_encode($this->rewriteUrls($data, $key), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE));

                continue;
            }

            File::put($this->output.'/'.$file, $this->rewritePage($response->getContent(), $data, $key, $file));
        }
    }

    /**
     * Alamat aplikasi di dalam data halaman, mis. /pengajuan/3 (tanpa query string).
     *
     * @param  array<mixed>  $data
     * @return array<int, string>
     */
    private function links(array $data): array
    {
        return collect($this->strings($data))
            ->map(fn (string $value) => $this->appPath($value))
            ->filter(fn (?string $path) => $path !== null && ! str_starts_with($path, '/build/') && ! preg_match(self::SKIPPED, $path))
            ->unique()
            ->values()
            ->all();
    }

    /**
     * @param  array<mixed>  $data
     * @return array<int, string>
     */
    private function strings(array $data): array
    {
        $strings = [];
        array_walk_recursive($data, function (mixed $value) use (&$strings): void {
            if (is_string($value)) {
                $strings[] = $value;
            }
        });

        return $strings;
    }

    /**
     * Path aplikasi dari URL lengkap (http://localhost/...) atau path absolut; null bila bukan alamat aplikasi.
     */
    private function appPath(string $value): ?string
    {
        $origin = rtrim((string) config('app.url'), '/');
        $path = str_starts_with($value, $origin.'/') || $value === $origin ? substr($value, strlen($origin)) : $value;

        if (! str_starts_with($path, '/') || str_starts_with($path, '//') || str_contains($path, ' ')) {
            return null;
        }

        return strtok($path, '?#') ?: '/';
    }

    /**
     * Berkas demo untuk sebuah path: halaman yang dirender, halaman depan untuk sesi berakhir, selain itu "tidak tersedia".
     */
    private function demoFile(string $path, string $key): string
    {
        if (str_starts_with($path, '/sesi/')) {
            // Sesi berakhir kembali ke halaman depan; cek sesi dan perangkat tetap berupa path agar dijawab demo.js.
            return $path === '/sesi/berakhir' ? 'index.html' : $path;
        }

        return $this->files[$key][$path] ?? 'tidak-tersedia.html';
    }

    /**
     * Mengganti setiap URL aplikasi (hasil route()) di dalam data dengan nama berkas demo.
     *
     * @param  array<mixed>  $data
     * @return array<mixed>
     */
    private function rewriteUrls(array $data, string $key): array
    {
        $origin = rtrim((string) config('app.url'), '/');
        array_walk_recursive($data, function (mixed &$value) use ($origin, $key): void {
            if (is_string($value) && (str_starts_with($value, $origin.'/') || $value === $origin)) {
                $value = $this->demoFile($this->appPath($value) ?? '/', $key);
            }
        });

        return $data;
    }

    /**
     * Halaman HTML statis: data halaman Inertia ditulis ulang, aset diarahkan ke assets/, dan skrip demo dipasang
     * sebelum aplikasi React (memetakan alamat yang ditulis langsung di komponen ke berkas demo).
     *
     * @param  array<mixed>  $page
     */
    private function rewritePage(string $html, array $page, string $key, string $file): string
    {
        $page = $this->rewriteUrls($page, $key);
        $page['url'] = $file;

        $html = preg_replace_callback(self::PAGE_SCRIPT, fn (array $match) => $match[1].json_encode($page, JSON_HEX_TAG | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE).$match[3], $html);

        $origin = preg_quote(rtrim((string) config('app.url'), '/'), '#');
        $html = preg_replace('#(href|src)="(?:'.$origin.')?/build/assets/#', '$1="assets/', $html);

        $files = json_encode($this->files[$key], JSON_UNESCAPED_SLASHES | JSON_HEX_TAG);
        $html = str_replace('<script type="module"', '<script>window.SMART_DEMO = {files: '.$files.'};</script><script src="assets/demo.js"></script><script type="module"', $html);

        $banner = '<div class="demo-banner">Demo SMART · data contoh, tidak ada yang disimpan · <a href="index.html">Ganti peran</a></div>';

        return preg_replace('/<body([^>]*)>/', '<body$1>'.$banner, $html, 1);
    }

    private function copyAssets(): void
    {
        foreach (File::files(public_path('build/assets')) as $file) {
            $content = File::get($file->getPathname());

            if ($file->getExtension() === 'css') {
                $content = str_replace('/build/assets/', '', $content);
                $content .= "\n.demo-banner{position:sticky;top:0;z-index:70;background:#b08934;color:#fff;font-size:12px;font-weight:600;text-align:center;padding:6px 12px}.demo-banner a{text-decoration:underline}\n";
            }

            // Vite memuat potongan halaman dari /build/ (relatif terhadap modul di assets/); di demo jadi ../ agar tetap assets/.
            if ($file->getExtension() === 'js') {
                $content = str_replace(['`/build/`', '"/build/"'], ['`../`', '"../"'], $content);
            }

            File::put($this->output.'/assets/'.$file->getFilename(), $content);
        }

        File::put($this->output.'/assets/demo.js', <<<'JS'
// Demo statis SMART: tidak ada server. Perpindahan halaman diarahkan ke berkas HTML demo,
// penyimpanan diganti pesan demo, dan permintaan latar belakang dijawab palsu.
(() => {
    const files = (window.SMART_DEMO && window.SMART_DEMO.files) || {};
    const here = (name) => new URL(name, window.location.href).href;

    const toast = (message) => {
        const box = document.createElement('div');
        box.textContent = message;
        box.setAttribute('role', 'status');
        box.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:9999;background:#18355d;color:#fff;padding:12px 18px;border-radius:14px;font-size:14px;box-shadow:0 10px 30px rgba(0,0,0,.25);max-width:90vw;text-align:center';
        document.body.appendChild(box);
        setTimeout(() => box.remove(), 3200);
    };

    // Path aplikasi (mis. /pengajuan) dari alamat yang ditulis langsung di komponen; folder situs (mis. /devsmart/) dilewati.
    const appPath = (url) => {
        const folder = new URL('.', window.location.href).pathname;
        let path = url.pathname;
        if (path.startsWith(folder)) {
            path = '/' + path.slice(folder.length);
        }
        return path.length > 1 ? path.replace(/\/$/, '') : '/';
    };

    const target = (href) => {
        const url = new URL(href, window.location.href);
        if (url.origin !== window.location.origin || /\.(html|json)$/.test(url.pathname)) {
            return url.href;
        }
        const path = appPath(url);
        if (path === '/logout' || path.startsWith('/sesi/')) {
            return here('index.html');
        }
        return here(files[path] || 'tidak-tersedia.html');
    };

    const go = (href, hasQuery) => {
        const next = target(href);
        if (hasQuery && next.split('#')[0] === window.location.href.split('#')[0]) {
            toast('Ini demo SMART: pencarian dan filter tidak tersedia.');
            return;
        }
        window.location.href = next;
    };

    // Setiap kunjungan Inertia dibatalkan: GET membuka berkas demo, selain itu tidak menyimpan apa pun.
    document.addEventListener('inertia:before', (event) => {
        event.preventDefault();
        const visit = event.detail.visit;
        const url = new URL(String(visit.url.href || visit.url), window.location.href);
        if (String(visit.method || 'get').toLowerCase() === 'get') {
            go(url.href, url.search.length > 1);
            return;
        }
        if (appPath(url) === '/logout') {
            window.location.href = here('index.html');
            return;
        }
        toast('Ini demo SMART: data tidak disimpan.');
    });

    // Tautan biasa dengan path absolut (mis. href="/profil") diarahkan ke berkas demo.
    document.addEventListener('click', (event) => {
        const link = event.target.closest && event.target.closest('a[href^="/"]');
        if (link && !event.defaultPrevented && event.button === 0 && !event.metaKey && !event.ctrlKey) {
            event.preventDefault();
            event.stopPropagation();
            go(link.getAttribute('href'), link.getAttribute('href').includes('?'));
        }
    }, true);

    const realFetch = window.fetch.bind(window);
    window.fetch = (input, init) => {
        const url = new URL(typeof input === 'string' ? input : input.url, window.location.href);
        if (url.origin === window.location.origin && !/\.(html|json|js|css)$/.test(url.pathname)) {
            // Cek sesi dan perangkat selalu aktif; perhitungan server (POST) tidak tersedia di demo.
            if (/sesi/.test(url.pathname)) {
                return Promise.resolve(new Response(JSON.stringify({ active: true }), { status: 200, headers: { 'Content-Type': 'application/json' } }));
            }
            return Promise.resolve(new Response('', { status: 503 }));
        }
        return realFetch(input, init);
    };
})();
JS);
    }

    private function indexPage(): string
    {
        $css = collect(File::files($this->output.'/assets'))->filter(fn ($file) => $file->getExtension() === 'css')
            ->map(fn ($file) => '<link rel="stylesheet" href="assets/'.$file->getFilename().'">')->implode('');

        $cards = collect(self::ROLES)->map(fn (array $role, string $key) => '<a href="'.$key.'-dashboard.html" class="card block p-5 transition hover:-translate-y-0.5 hover:shadow-lg">'
            .'<span class="block text-base font-semibold text-brand-900">'.e($role[1]).'</span>'
            .'<span class="mt-1 block text-sm text-slate-500">'.e($role[2]).'</span>'
            .'<span class="mt-3 block text-xs font-semibold text-brand-700">Masuk sebagai '.e($role[1]).' →</span></a>')->implode('');

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="theme-color" content="#18355d">
    <title>Demo SMART · Management · Approval · Records · Tracking</title>
    {$css}
</head>
<body class="min-h-screen bg-slate-100 text-slate-800 antialiased">
<main class="mx-auto max-w-5xl px-4 py-10 sm:px-8 sm:py-16">
    <p class="text-sm font-bold tracking-[0.25em] text-brand-800">SMART</p>
    <h1 class="mt-4 text-3xl font-bold text-brand-900 sm:text-4xl">Demo interaktif SMART</h1>
    <p class="mt-3 max-w-2xl text-slate-600">Sistem pengajuan deviasi gadai: <strong>Management</strong> pengajuan cabang, <strong>Approval</strong> bertingkat dengan tanda tangan digital, <strong>Records</strong> arsip dokumen final, dan <strong>Tracking</strong> lewat log audit.</p>
    <div class="mt-6 rounded-2xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">Ini tampilan contoh tanpa server: semua nama orang dan nasabah fiktif, tombol simpan tidak menyimpan apa pun, dan unduhan PDF tidak tersedia.</div>
    <h2 class="mt-10 text-lg font-semibold text-slate-900">Pilih peran untuk mencoba</h2>
    <div class="mt-4 grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">{$cards}</div>
    <p class="mt-10 text-xs text-slate-500">Halaman dibuat otomatis dari tampilan SMART yang sebenarnya.</p>
</main>
</body>
</html>
HTML;
    }

    private function unavailablePage(): string
    {
        $css = collect(File::files($this->output.'/assets'))->filter(fn ($file) => $file->getExtension() === 'css')
            ->map(fn ($file) => '<link rel="stylesheet" href="assets/'.$file->getFilename().'">')->implode('');

        return <<<HTML
<!DOCTYPE html>
<html lang="id">
<head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Tidak tersedia di demo · SMART</title>{$css}</head>
<body class="flex min-h-screen items-center justify-center bg-slate-100 p-4 text-slate-800 antialiased">
<div class="card max-w-md p-8 text-center">
    <h1 class="text-xl font-bold text-brand-900">Tidak tersedia di demo</h1>
    <p class="mt-2 text-sm text-slate-600">Halaman atau unduhan ini membutuhkan server SMART yang sebenarnya.</p>
    <div class="mt-6 flex justify-center gap-2"><a href="javascript:history.back()" class="btn btn-secondary">Kembali</a><a href="index.html" class="btn btn-primary">Pilih peran</a></div>
</div>
</body>
</html>
HTML;
    }

    private function user(string $username): User
    {
        return User::where('username', $username)->firstOrFail();
    }
}
