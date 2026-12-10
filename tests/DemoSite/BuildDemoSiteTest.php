<?php

namespace Tests\DemoSite;

use App\Enums\AttachmentType;
use App\Enums\SubmissionStatus;
use App\Models\ApprovalStep;
use App\Models\AppSetting;
use App\Models\CollateralCategory;
use App\Models\Product;
use App\Models\Submission;
use App\Models\User;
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
 * Halaman SMART yang asli dirender dengan data contoh (nama orang dan nasabah fiktif), lalu tautannya diubah menjadi
 * berkas HTML statis per peran. Formulir tidak menyimpan apa pun; tombol simpan menampilkan pesan demo.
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
    private const SKIPPED = '#^/(logout|sesi/|verifikasi/|lampiran/|notifikasi/|arsip/\d+/(unduh|tanda-tangan-basah)|pengajuan/\d+/pdf|master/log-audit/excel)#';

    private const MAX_PAGES_PER_ROLE = 45;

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
     * Pengajuan contoh dalam berbagai status: disetujui (SBG belum dan sudah diisi), menunggu approval,
     * perlu revisi, ditolak, dan draf.
     */
    private function createSampleSubmissions(): void
    {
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
     * Menelusuri halaman yang dapat dibuka peran ini mulai dari Dashboard (tanpa query string).
     */
    private function crawl(string $key, User $user): void
    {
        $queue = ['/'];
        $this->files[$key] = [];

        while ($queue !== [] && count($this->files[$key]) < self::MAX_PAGES_PER_ROLE) {
            $path = array_shift($queue);

            if (isset($this->files[$key][$path])) {
                continue;
            }

            $response = $this->actingAs($user)->get($path);

            if ($response->getStatusCode() !== 200 || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
                continue;
            }

            $this->files[$key][$path] = $key.'-'.($path === '/' ? 'dashboard' : Str::slug(str_replace('/', '-', trim($path, '/')))).'.html';

            foreach ($this->links($response->getContent()) as $link) {
                if (! isset($this->files[$key][$link]) && ! in_array($link, $queue, true)) {
                    $queue[] = $link;
                }
            }
        }
    }

    /**
     * Merender ulang halaman yang ditemukan (data sudah lengkap) dan menulisnya sebagai HTML statis.
     */
    private function writePages(string $key, User $user): void
    {
        foreach ($this->files[$key] as $path => $file) {
            $html = $this->actingAs($user)->get($path)->getContent();
            File::put($this->output.'/'.$file, $this->rewrite($html, $key));
        }
    }

    /**
     * @return array<int, string>
     */
    private function links(string $html): array
    {
        preg_match_all('/href="([^"#]*)"/', $this->stripOrigin($html), $matches);

        return collect($matches[1])
            ->map(fn (string $href) => strtok(html_entity_decode($href), '?') ?: '')
            ->filter(fn (string $path) => str_starts_with($path, '/') && ! str_starts_with($path, '//') && ! str_starts_with($path, '/build/') && ! preg_match(self::SKIPPED, $path))
            ->unique()
            ->values()
            ->all();
    }

    private function stripOrigin(string $html): string
    {
        $origin = rtrim((string) config('app.url'), '/');
        $host = preg_quote((string) parse_url($origin, PHP_URL_HOST), '#').(parse_url($origin, PHP_URL_PORT) ? ':'.parse_url($origin, PHP_URL_PORT) : '');

        // Termasuk URL yang di-escape di dalam JSON pada atribut Alpine (mis. http:\\\/\\\/localhost:8000).
        return preg_replace('#https?:[\\\\/]+'.$host.'#', '', $html);
    }

    /**
     * URL di dalam JSON atribut Alpine (popup SBG, batas sesi) diarahkan ke berkas demo.
     */
    private function rewriteJsonUrls(string $html, string $key): string
    {
        return preg_replace_callback('#(\\\\u0022(?:detail|expiredUrl)\\\\u0022:\\\\u0022)(.*?)(\\\\u0022)#', function (array $match) use ($key): string {
            $path = str_replace('\\', '', $match[2]);
            $target = str_starts_with($path, '/sesi/') ? 'index.html' : ($this->files[$key][$path] ?? 'tidak-tersedia.html');

            return $match[1].$target.$match[3];
        }, $html);
    }

    private function rewrite(string $html, string $key): string
    {
        $html = $this->rewriteJsonUrls($this->stripOrigin($html), $key);

        // Aset hasil build disalin ke docs/assets.
        $html = preg_replace('#(href|src)="/build/assets/#', '$1="assets/', $html);

        $html = preg_replace_callback('/(href|action)="(\/[^"]*)"/', function (array $match) use ($key): string {
            $path = strtok(html_entity_decode($match[2]), '?#') ?: '/';
            $target = $this->files[$key][$path] ?? ($match[1] === 'action' ? '#' : 'tidak-tersedia.html');

            return $match[1].'="'.$target.'"';
        }, $html);

        $banner = '<div class="demo-banner">Demo SMART · data contoh, tidak ada yang disimpan · <a href="index.html">Ganti peran</a></div>';
        $html = str_replace('<script type="module"', '<script src="assets/demo.js"></script><script type="module"', $html);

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

            File::put($this->output.'/assets/'.$file->getFilename(), $content);
        }

        File::put($this->output.'/assets/demo.js', <<<'JS'
// Demo statis SMART: tidak ada server. Permintaan latar belakang dijawab palsu dan formulir tidak dikirim.
(() => {
    const realFetch = window.fetch.bind(window);
    window.fetch = (input, init) => {
        const url = new URL(typeof input === 'string' ? input : input.url, window.location.href);
        if (url.origin === window.location.origin && !url.pathname.endsWith('.html') && !url.pathname.includes('/assets/')) {
            // Cek sesi selalu aktif; perhitungan server (POST) tidak tersedia; formulir popup diganti pesan demo.
            if (/sesi/.test(url.pathname)) {
                return Promise.resolve(new Response(JSON.stringify({ active: true }), { status: 200, headers: { 'Content-Type': 'application/json' } }));
            }
            if (init && init.method && init.method.toUpperCase() !== 'GET') {
                return Promise.resolve(new Response('', { status: 503 }));
            }
            return Promise.resolve(new Response('<p class="px-6 py-8 text-center text-sm text-slate-500">Formulir ini tidak tersedia di demo.</p>', { status: 200, headers: { 'Content-Type': 'text/html' } }));
        }
        return realFetch(input, init);
    };

    const toast = (message) => {
        const box = document.createElement('div');
        box.textContent = message;
        box.setAttribute('role', 'status');
        box.style.cssText = 'position:fixed;left:50%;bottom:24px;transform:translateX(-50%);z-index:9999;background:#18355d;color:#fff;padding:12px 18px;border-radius:14px;font-size:14px;box-shadow:0 10px 30px rgba(0,0,0,.25);max-width:90vw;text-align:center';
        document.body.appendChild(box);
        setTimeout(() => box.remove(), 3200);
    };

    document.addEventListener('submit', (event) => {
        event.preventDefault();
        event.stopImmediatePropagation();
        toast('Ini demo SMART: data tidak disimpan.');
    }, true);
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
