<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\AdminFeeController;
use App\Http\Controllers\Master\AreaController;
use App\Http\Controllers\Master\AuditLogController;
use App\Http\Controllers\Master\BranchController;
use App\Http\Controllers\Master\CollateralCategoryController;
use App\Http\Controllers\Master\CompanyController;
use App\Http\Controllers\Master\DelegationController;
use App\Http\Controllers\Master\DeviationMasterController;
use App\Http\Controllers\Master\HpsController;
use App\Http\Controllers\Master\ProductController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\SettingController;
use App\Http\Controllers\Master\StleController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SessionController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/verifikasi/{code}', [VerificationController::class, 'show'])->name('verify.show');
// Browser melaporkan waktu idle habis; tetap dapat dibuka setelah sesi server berakhir.
Route::get('/sesi/berakhir', [SessionController::class, 'expired'])->name('session.expired');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::post('/sesi/aktif', [SessionController::class, 'heartbeat'])->name('session.heartbeat');
    // Pemeriksaan berkala apakah akun sudah masuk di perangkat lain (tidak dihitung sebagai aktivitas).
    Route::get('/sesi/perangkat', [SessionController::class, 'device'])->name('session.device');
    Route::get('/', DashboardController::class)->name('dashboard');

    // Halaman Pengaturan akun: menu Profil (nama), Tanda Tangan (tanda tangan tersimpan), dan Kata Sandi.
    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil', [ProfileController::class, 'update'])->name('profile.update');
    Route::get('/profil/tanda-tangan', [ProfileController::class, 'editSignature'])->name('profile.signature.edit');
    Route::get('/profil/kata-sandi', [ProfileController::class, 'editPassword'])->name('profile.password.edit');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');
    Route::post('/profil/tanda-tangan', [ProfileController::class, 'updateSignature'])->name('profile.signature');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::post('/pengajuan/evaluasi', [SubmissionController::class, 'evaluate'])->name('submissions.evaluate');
    Route::get('/pengajuan', [SubmissionController::class, 'index'])->middleware('menu:pengajuan')->name('submissions.index');
    Route::get('/pengajuan/create', [SubmissionController::class, 'create'])->name('submissions.create');
    Route::post('/pengajuan', [SubmissionController::class, 'store'])->name('submissions.store');
    Route::get('/pengajuan/{submission}', [SubmissionController::class, 'show'])->middleware('menu:pengajuan')->name('submissions.show');
    Route::get('/pengajuan/{submission}/edit', [SubmissionController::class, 'edit'])->name('submissions.edit');
    Route::put('/pengajuan/{submission}', [SubmissionController::class, 'update'])->name('submissions.update');
    Route::delete('/pengajuan/{submission}', [SubmissionController::class, 'destroy'])->name('submissions.destroy');
    Route::post('/pengajuan/{submission}/ajukan', [SubmissionController::class, 'submit'])->name('submissions.submit');
    Route::get('/pengajuan/{submission}/pdf', [SubmissionController::class, 'pdf'])->middleware('menu:pengajuan')->name('submissions.pdf');
    Route::post('/pengajuan/{submission}/lampiran', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/lampiran/{attachment}', [AttachmentController::class, 'show'])->middleware('menu:pengajuan')->name('attachments.show');
    Route::delete('/lampiran/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    Route::get('/persetujuan', [ApprovalController::class, 'index'])->middleware('menu:persetujuan')->name('approvals.index');
    Route::post('/persetujuan/{step}/setujui', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('/persetujuan/{step}/tolak', [ApprovalController::class, 'reject'])->name('approvals.reject');
    Route::post('/persetujuan/{step}/revisi', [ApprovalController::class, 'return'])->name('approvals.return');

    Route::middleware('menu:arsip')->group(function () {
        Route::get('/arsip', [ArchiveController::class, 'index'])->name('archive.index');
        Route::get('/arsip/excel', [ArchiveController::class, 'export'])->name('archive.export');
        Route::get('/arsip/{submission}/unduh', [ArchiveController::class, 'download'])->name('archive.download');
        Route::get('/arsip/{submission}/tanda-tangan-basah', [ArchiveController::class, 'downloadWetSignature'])->name('archive.wet-signature.download');
    });
    Route::put('/arsip/{submission}/sbg', [ArchiveController::class, 'updateSbg'])->name('archive.sbg');
    Route::post('/arsip/{submission}/tanda-tangan-basah', [ArchiveController::class, 'uploadWetSignature'])->middleware('role:admin')->name('archive.wet-signature');

    Route::prefix('master')->name('master.')->group(function () {
        // Akses lihat/ubah setiap menu master diatur di Master Peranan; Admin selalu boleh.
        $crud = function (string $menu, string $uri, string $controller, string $name, string $parameter): void {
            Route::get($uri, [$controller, 'index'])->middleware("menu:{$menu},view")->name("{$name}.index");
            Route::post($uri, [$controller, 'store'])->middleware("menu:{$menu},edit")->name("{$name}.store");
            Route::put($uri.'/{'.$parameter.'}', [$controller, 'update'])->middleware("menu:{$menu},edit")->name("{$name}.update");
            Route::delete($uri.'/{'.$parameter.'}', [$controller, 'destroy'])->middleware("menu:{$menu},edit")->name("{$name}.destroy");
        };
        $crud('perusahaan', 'perusahaan', CompanyController::class, 'companies', 'company');
        $crud('area', 'area', AreaController::class, 'areas', 'area');
        $crud('cabang', 'cabang', BranchController::class, 'branches', 'branch');
        $crud('pengguna', 'pengguna', UserController::class, 'users', 'user');
        Route::get('pengguna/tambah', [UserController::class, 'create'])->middleware('menu:pengguna,edit')->name('users.create');
        Route::get('pengguna/{user}/ubah', [UserController::class, 'edit'])->middleware('menu:pengguna,edit')->name('users.edit');
        Route::post('pengguna/{user}/buka-kunci', [UserController::class, 'unlock'])->middleware('menu:pengguna,edit')->name('users.unlock');
        $crud('produk', 'produk-gadai', ProductController::class, 'products', 'product');
        $crud('kategori_jaminan', 'kategori-jaminan', CollateralCategoryController::class, 'categories', 'category');

        Route::whereIn('type', ['pinjaman', 'sewa', 'ltv'])->group(function () {
            Route::get('deviasi/{type}', [DeviationMasterController::class, 'index'])->middleware('menu::type,view')->name('deviation.index');
            Route::post('deviasi/{type}', [DeviationMasterController::class, 'store'])->middleware('menu::type,edit')->name('deviation.store');
            Route::put('deviasi/{type}/{id}', [DeviationMasterController::class, 'update'])->middleware('menu::type,edit')->name('deviation.update');
            Route::delete('deviasi/{type}/{id}', [DeviationMasterController::class, 'destroy'])->middleware('menu::type,edit')->name('deviation.destroy');
        });
        Route::get('biaya-administrasi', [AdminFeeController::class, 'index'])->middleware('menu:biaya_admin,view')->name('admin-fees.index');
        Route::post('biaya-administrasi', [AdminFeeController::class, 'store'])->middleware('menu:biaya_admin,edit')->name('admin-fees.store');
        Route::put('biaya-administrasi/{adminFee}', [AdminFeeController::class, 'update'])->middleware('menu:biaya_admin,edit')->name('admin-fees.update');
        Route::delete('biaya-administrasi/{adminFee}', [AdminFeeController::class, 'destroy'])->middleware('menu:biaya_admin,edit')->name('admin-fees.destroy');

        Route::get('stle', [StleController::class, 'index'])->middleware('menu:stle,view')->name('stle.index');
        Route::post('stle', [StleController::class, 'store'])->middleware('menu:stle,edit')->name('stle.store');
        Route::delete('stle/{stle}', [StleController::class, 'destroy'])->middleware('menu:stle,edit')->name('stle.destroy');

        Route::get('hps', [HpsController::class, 'index'])->middleware('menu:hps,view')->name('hps.index');
        Route::whereIn('type', ['hp', 'laptop'])->group(function () {
            Route::get('hps/{type}/format', [HpsController::class, 'template'])->middleware('menu:hps,view')->name('hps.template');
            Route::post('hps/{type}/upload', [HpsController::class, 'upload'])->middleware('menu:hps,edit')->name('hps.upload');
        });

        Route::get('delegasi', [DelegationController::class, 'index'])->middleware('menu:delegasi,view')->name('delegations.index');
        Route::post('delegasi', [DelegationController::class, 'store'])->middleware('menu:delegasi,edit')->name('delegations.store');
        Route::delete('delegasi/{delegation}', [DelegationController::class, 'destroy'])->middleware('menu:delegasi,edit')->name('delegations.destroy');
        Route::get('log-audit', [AuditLogController::class, 'index'])->middleware('menu:log_audit,view')->name('audit.index');
        Route::get('log-audit/excel', [AuditLogController::class, 'export'])->middleware('menu:log_audit,view')->name('audit.export');

        // Master Peranan hanya untuk Admin agar Admin tidak dapat mengunci dirinya sendiri; Pengaturan Sistem juga khusus Admin.
        Route::middleware('role:admin')->group(function () {
            Route::get('peranan', [RoleController::class, 'index'])->name('roles.index');
            Route::post('peranan/jabatan', [RoleController::class, 'storePosition'])->name('roles.positions.store');
            Route::put('peranan/jabatan/{position}', [RoleController::class, 'updatePosition'])->name('roles.positions.update');
            Route::delete('peranan/jabatan/{position}', [RoleController::class, 'destroyPosition'])->name('roles.positions.destroy');
            Route::put('peranan/hak-akses', [RoleController::class, 'updatePermissions'])->name('roles.permissions');
            Route::post('peranan/daftar', [RoleController::class, 'storeRole'])->name('roles.store');
            Route::put('peranan/daftar/{roleDefinition}', [RoleController::class, 'updateRole'])->name('roles.update');
            Route::delete('peranan/daftar/{roleDefinition}', [RoleController::class, 'destroyRole'])->name('roles.destroy');

            Route::get('pengaturan', [SettingController::class, 'index'])->name('settings.index');
            Route::put('pengaturan', [SettingController::class, 'update'])->name('settings.update');
        });
    });
});
