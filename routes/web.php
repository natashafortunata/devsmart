<?php

use App\Http\Controllers\ApprovalController;
use App\Http\Controllers\ArchiveController;
use App\Http\Controllers\AttachmentController;
use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\Master\AreaController;
use App\Http\Controllers\Master\AuditLogController;
use App\Http\Controllers\Master\BranchController;
use App\Http\Controllers\Master\CompanyController;
use App\Http\Controllers\Master\DelegationController;
use App\Http\Controllers\Master\DeviationMasterController;
use App\Http\Controllers\Master\RoleController;
use App\Http\Controllers\Master\StleController;
use App\Http\Controllers\Master\UserController;
use App\Http\Controllers\NotificationController;
use App\Http\Controllers\ProfileController;
use App\Http\Controllers\SubmissionController;
use App\Http\Controllers\VerificationController;
use Illuminate\Support\Facades\Route;

Route::get('/verifikasi/{code}', [VerificationController::class, 'show'])->name('verify.show');

Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'create'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:10,1')->name('login.store');
});

Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');
    Route::get('/', DashboardController::class)->name('dashboard');

    Route::get('/profil', [ProfileController::class, 'edit'])->name('profile.edit');
    Route::put('/profil/password', [ProfileController::class, 'updatePassword'])->name('profile.password');

    Route::get('/notifikasi', [NotificationController::class, 'index'])->name('notifications.index');
    Route::post('/notifikasi/baca-semua', [NotificationController::class, 'readAll'])->name('notifications.read-all');
    Route::get('/notifikasi/{id}', [NotificationController::class, 'open'])->name('notifications.open');

    Route::post('/pengajuan/evaluasi', [SubmissionController::class, 'evaluate'])->name('submissions.evaluate');
    Route::resource('pengajuan', SubmissionController::class)
        ->parameters(['pengajuan' => 'submission'])
        ->names('submissions');
    Route::post('/pengajuan/{submission}/ajukan', [SubmissionController::class, 'submit'])->name('submissions.submit');
    Route::get('/pengajuan/{submission}/pdf', [SubmissionController::class, 'pdf'])->name('submissions.pdf');
    Route::post('/pengajuan/{submission}/lampiran', [AttachmentController::class, 'store'])->name('attachments.store');
    Route::get('/lampiran/{attachment}', [AttachmentController::class, 'show'])->name('attachments.show');
    Route::delete('/lampiran/{attachment}', [AttachmentController::class, 'destroy'])->name('attachments.destroy');

    Route::get('/persetujuan', [ApprovalController::class, 'index'])->name('approvals.index');
    Route::post('/persetujuan/{step}/setujui', [ApprovalController::class, 'approve'])->name('approvals.approve');
    Route::post('/persetujuan/{step}/tolak', [ApprovalController::class, 'reject'])->name('approvals.reject');
    Route::post('/persetujuan/{step}/revisi', [ApprovalController::class, 'return'])->name('approvals.return');

    Route::get('/arsip', [ArchiveController::class, 'index'])->name('archive.index');
    Route::get('/arsip/{submission}/unduh', [ArchiveController::class, 'download'])->name('archive.download');
    Route::put('/arsip/{submission}/sbg', [ArchiveController::class, 'updateSbg'])->name('archive.sbg');
    Route::post('/arsip/{submission}/tanda-tangan-basah', [ArchiveController::class, 'uploadWetSignature'])->middleware('role:admin')->name('archive.wet-signature');
    Route::get('/arsip/{submission}/tanda-tangan-basah', [ArchiveController::class, 'downloadWetSignature'])->name('archive.wet-signature.download');

    Route::middleware('role:admin')->prefix('master')->name('master.')->group(function () {
        Route::resource('perusahaan', CompanyController::class)->parameters(['perusahaan' => 'company'])->names('companies')->except(['show', 'create', 'edit']);
        Route::resource('area', AreaController::class)->parameters(['area' => 'area'])->names('areas')->except(['show', 'create', 'edit']);
        Route::resource('cabang', BranchController::class)->parameters(['cabang' => 'branch'])->names('branches')->except(['show', 'create', 'edit']);
        Route::resource('pengguna', UserController::class)->parameters(['pengguna' => 'user'])->names('users')->except(['show', 'create', 'edit']);
        Route::post('pengguna/{user}/buka-kunci', [UserController::class, 'unlock'])->name('users.unlock');
        Route::get('peranan', [RoleController::class, 'index'])->name('roles.index');
        Route::post('peranan/jabatan', [RoleController::class, 'storePosition'])->name('roles.positions.store');
        Route::put('peranan/jabatan/{position}', [RoleController::class, 'updatePosition'])->name('roles.positions.update');
        Route::delete('peranan/jabatan/{position}', [RoleController::class, 'destroyPosition'])->name('roles.positions.destroy');
        Route::put('peranan/hak-akses', [RoleController::class, 'updatePermissions'])->name('roles.permissions');
        Route::resource('delegasi', DelegationController::class)->parameters(['delegasi' => 'delegation'])->names('delegations')->only(['index', 'store', 'destroy']);
        Route::get('log-audit', AuditLogController::class)->name('audit.index');
    });

    // Master deviasi: Admin dan peran yang diberi hak akses di Master Peranan.
    Route::prefix('master')->name('master.')->group(function () {
        Route::middleware('can:manage-master,type')->whereIn('type', ['pinjaman', 'sewa', 'ltv'])->group(function () {
            Route::get('deviasi/{type}', [DeviationMasterController::class, 'index'])->name('deviation.index');
            Route::post('deviasi/{type}', [DeviationMasterController::class, 'store'])->name('deviation.store');
            Route::put('deviasi/{type}/{id}', [DeviationMasterController::class, 'update'])->name('deviation.update');
            Route::delete('deviasi/{type}/{id}', [DeviationMasterController::class, 'destroy'])->name('deviation.destroy');
        });
        Route::middleware('can:manage-stle')->group(function () {
            Route::get('stle', [StleController::class, 'index'])->name('stle.index');
            Route::post('stle', [StleController::class, 'store'])->name('stle.store');
            Route::delete('stle/{stle}', [StleController::class, 'destroy'])->name('stle.destroy');
        });
    });
});
