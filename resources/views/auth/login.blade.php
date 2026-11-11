<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SMART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-slate-100 antialiased">
<div class="grid min-h-screen lg:grid-cols-2">
    <div class="relative hidden overflow-hidden bg-brand-800 lg:flex lg:flex-col lg:justify-between lg:p-12">
        <div class="absolute -top-24 -right-24 h-96 w-96 rounded-full bg-brand-600/40"></div>
        <div class="absolute -bottom-32 -left-16 h-96 w-96 rounded-full bg-gold-500/20"></div>
        <div class="relative flex items-center gap-3">
            <span class="flex h-12 w-12 items-center justify-center rounded-2xl bg-gold-500 text-lg font-bold text-white">SM</span>
            <span class="text-2xl font-bold tracking-wide text-white">SMART</span>
        </div>
        <div class="relative">
            <h2 class="text-3xl leading-tight font-bold text-white">Pengajuan deviasi transaksi gadai, tanpa print dan scan.</h2>
            <p class="mt-4 max-w-md text-brand-100">Buat pengajuan, minta persetujuan berjenjang, lacak statusnya, dan simpan arsipnya dalam satu aplikasi.</p>
            <div class="mt-8 grid max-w-md grid-cols-2 gap-3 text-sm">
                @foreach (['Management' => 'Master deviasi per perusahaan', 'Approval' => 'Tanda tangan digital + kata sandi', 'Records' => 'PDF final tiga lembar', 'Tracking' => 'Status dan posisi real time'] as $head => $text)
                    <div class="rounded-2xl bg-white/10 p-4">
                        <p class="font-semibold text-gold-100">{{ $head }}</p>
                        <p class="mt-1 text-brand-100">{{ $text }}</p>
                    </div>
                @endforeach
            </div>
        </div>
        <p class="relative text-xs text-brand-300">System for Management, Approval, Records &amp; Tracking</p>
    </div>

    <div class="flex items-center justify-center p-6">
        <div class="w-full max-w-sm">
            <div class="mb-8 lg:hidden">
                <span class="text-2xl font-bold text-brand-700">SMART</span>
            </div>
            <h1 class="text-2xl font-bold text-slate-900">Masuk ke SMART</h1>
            <p class="mt-1 text-sm text-slate-500">Gunakan akun yang diberikan Admin.</p>

            <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-5" x-data="{ show: false }">
                @csrf
                <div>
                    <label for="username" class="form-label">Username atau email</label>
                    <input id="username" name="username" value="{{ old('username') }}" class="form-input" autofocus autocomplete="username" required>
                    @error('username')<p class="form-error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="password" class="form-label">Kata sandi</label>
                    <div class="relative">
                        <input id="password" name="password" :type="show ? 'text' : 'password'" class="form-input pr-16" autocomplete="current-password" required>
                        <button type="button" @click="show = !show" class="absolute inset-y-0 right-3 text-xs font-semibold text-brand-600" x-text="show ? 'Sembunyi' : 'Lihat'"></button>
                    </div>
                    <p class="form-hint">Akun dikunci setelah 3 kali salah kata sandi.</p>
                </div>
                <label class="flex items-center gap-2 text-sm text-slate-600">
                    <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600"> Ingat saya
                </label>
                <button class="btn btn-primary w-full">Masuk</button>
            </form>
        </div>
    </div>
</div>
</body>
</html>
