<?php

use App\Http\Controllers\AttachmentController;
use App\Http\Middleware\EnsureMenuAccess;
use App\Http\Middleware\EnsurePasswordChanged;
use App\Http\Middleware\EnsureSingleDevice;
use App\Http\Middleware\EnsureUserHasRole;
use App\Http\Middleware\HandleInertiaRequests;
use App\Http\Middleware\LogoutIdleUser;
use App\Http\Middleware\RecordUserActivity;
use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Exceptions\PostTooLargeException;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'role' => EnsureUserHasRole::class,
            'menu' => EnsureMenuAccess::class,
        ]);
        // Setiap aktivitas user (termasuk hanya membuka menu) dicatat ke Log Audit.
        // Pengguna yang idle melewati batas di Pengaturan Sistem dikeluarkan lebih dulu.
        // Kata sandi sementara wajib diganti dulu (dicek sebelum pencatatan agar menu yang dialihkan tidak tercatat).
        // Satu akun satu perangkat: perangkat lama dikeluarkan bila akun masuk di perangkat lain.
        // HandleInertiaRequests: data bersama untuk halaman React (Inertia).
        $middleware->web(append: [LogoutIdleUser::class, EnsureSingleDevice::class, EnsurePasswordChanged::class, RecordUserActivity::class, HandleInertiaRequests::class]);
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('dashboard'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
        // Unggahan melebihi post_max_size PHP: kembali ke halaman sebelumnya dengan pesan, bukan halaman error 413.
        $exceptions->render(fn (PostTooLargeException $exception, Request $request) => $request->expectsJson() ? null : back()->withErrors([
            'files' => 'Total ukuran berkas terlalu besar untuk satu kali unggah (maks. '.intdiv(AttachmentController::maxRequestBytes(), 1024 * 1024).' MB). Unggah berkas secara bertahap.',
        ]));
    })->create();
