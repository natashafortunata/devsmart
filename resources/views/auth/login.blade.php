<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk · SMART</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen overflow-x-hidden bg-[#f2f6fd] antialiased">
{{-- Bentuk latar lembut --}}
<div aria-hidden="true" class="pointer-events-none fixed inset-0 overflow-hidden">
    <div class="absolute -top-40 right-[-10%] h-[34rem] w-[34rem] rounded-full bg-brand-200/50 blur-2xl"></div>
    <div class="absolute bottom-[-18rem] left-[-12%] h-[36rem] w-[36rem] rounded-full bg-brand-300/40 blur-2xl"></div>
    <div class="absolute top-1/3 left-[8%] h-24 w-24 rounded-full bg-brand-200/60"></div>
</div>

<main class="relative flex min-h-screen items-center justify-center p-4 sm:p-8">
    <div class="w-full max-w-5xl rounded-[2rem] border-[3px] border-brand-600 bg-white/90 shadow-xl shadow-brand-900/10 backdrop-blur">
        <div class="grid items-center gap-8 px-6 py-10 sm:px-12 lg:grid-cols-[minmax(0,22rem)_1fr] lg:gap-12 lg:py-14">
            {{-- Form masuk --}}
            <div>
                <p class="text-sm font-bold tracking-[0.25em] text-brand-800">SMART</p>

                <h1 class="mt-10 text-4xl font-bold text-brand-900 lg:mt-16">Masuk</h1>
                <p class="mt-2 text-sm text-slate-500">Selamat datang. Masuk dengan akun Anda.</p>

                <form method="POST" action="{{ route('login.store') }}" class="mt-8 space-y-6" x-data="{ show: false }">
                    @csrf
                    <div>
                        <label for="username" class="text-sm font-medium text-slate-700">Username</label>
                        <input id="username" name="username" value="{{ old('username') }}" autofocus autocomplete="username" required
                               class="mt-1 block w-full border-0 border-b border-slate-300 bg-transparent px-0 py-2 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-0 focus:outline-none"
                               placeholder="Masukkan username">
                        @error('username')<p class="mt-1 text-xs font-medium text-rose-600">{{ $message }}</p>@enderror
                    </div>

                    <div>
                        <label for="password" class="text-sm font-medium text-slate-700">Kata sandi</label>
                        <div class="relative">
                            <input id="password" name="password" :type="show ? 'text' : 'password'" autocomplete="current-password" required
                                   class="mt-1 block w-full border-0 border-b border-slate-300 bg-transparent py-2 pr-9 pl-0 text-sm text-slate-900 placeholder:text-slate-400 focus:border-brand-600 focus:ring-0 focus:outline-none"
                                   placeholder="Masukkan kata sandi">
                            <button type="button" @click="show = !show" class="absolute inset-y-0 right-0 flex items-center text-slate-400 hover:text-brand-600" :aria-label="show ? 'Sembunyikan kata sandi' : 'Lihat kata sandi'">
                                <svg x-show="!show" class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/></svg>
                                <svg x-show="show" x-cloak class="h-5 w-5" fill="none" stroke="currentColor" stroke-width="1.8" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3l18 18M10.6 6.1A9.8 9.8 0 0112 6c6 0 9.5 6 9.5 6a17 17 0 01-3.2 3.9M6.6 7.6A17 17 0 002.5 12s3.5 6 9.5 6a9.6 9.6 0 004.2-.9M9.9 9.9a3 3 0 004.2 4.2"/></svg>
                            </button>
                        </div>
                        @error('password')
                            <p class="mt-1 text-xs font-semibold text-rose-600">{{ $message }}</p>
                        @else
                            <p class="mt-1 text-xs text-slate-400">Akun dikunci setelah {{ \App\Models\User::MAX_FAILED_ATTEMPTS }} kali salah kata sandi.</p>
                        @enderror
                    </div>

                    <label class="flex items-center gap-2 text-sm text-slate-500">
                        <input type="checkbox" name="remember" class="rounded border-slate-300 text-brand-600"> Ingat saya
                    </label>

                    <button class="rounded-lg bg-brand-500 px-12 py-3 text-xs font-bold tracking-widest text-white uppercase shadow-lg shadow-brand-500/30 transition hover:bg-brand-600 focus-visible:ring-2 focus-visible:ring-brand-300 focus-visible:outline-none">Masuk</button>
                </form>
            </div>

            {{-- Ilustrasi dashboard --}}
            <div class="hidden lg:block" aria-hidden="true">
                <svg viewBox="0 0 560 420" class="w-full" fill="none" xmlns="http://www.w3.org/2000/svg">
                    {{-- gumpalan latar dan daun --}}
                    <path d="M92 250c-14-70 34-140 104-160 54-16 96 10 150-6 62-18 112 6 130 60 22 66-6 132-70 150-60 17-118-4-176 6-66 12-124-6-138-50z" fill="#adc8e8" opacity=".55"/>
                    <path d="M70 300c-6-40 18-70 40-78-4 28 2 52 18 74z" fill="#7ca6d8" opacity=".55"/>
                    <path d="M492 150c30 6 46 34 40 62-20-14-40-18-62-14 6-18 14-34 22-48z" fill="#7ca6d8" opacity=".5"/>
                    <path d="M110 186c-10-22-6-46 12-62 6 22 4 42-12 62z" fill="#4c82c4" opacity=".35"/>

                    {{-- lantai --}}
                    <path d="M40 336h480" stroke="#7ca6d8" stroke-width="2"/>
                    <ellipse cx="290" cy="340" rx="200" ry="20" fill="#d6e4f4" opacity=".7"/>

                    {{-- monitor --}}
                    <rect x="150" y="92" width="290" height="196" rx="14" fill="#eef4fb" stroke="#4c82c4" stroke-width="3"/>
                    <rect x="150" y="92" width="38" height="196" rx="14" fill="#7ca6d8"/>
                    <rect x="174" y="92" width="14" height="196" fill="#7ca6d8"/>
                    <circle cx="169" cy="118" r="7" fill="#d6e4f4"/>
                    <circle cx="169" cy="146" r="7" fill="#d6e4f4"/>
                    <circle cx="169" cy="174" r="7" fill="#d6e4f4"/>
                    <circle cx="169" cy="202" r="7" fill="#d6e4f4"/>
                    <circle cx="169" cy="230" r="7" fill="#d6e4f4"/>

                    {{-- isi layar: baris teks --}}
                    <rect x="206" y="112" width="96" height="8" rx="4" fill="#7ca6d8"/>
                    <rect x="206" y="128" width="120" height="8" rx="4" fill="#adc8e8"/>
                    <rect x="206" y="144" width="80" height="8" rx="4" fill="#adc8e8"/>

                    {{-- isi layar: grafik batang horizontal --}}
                    <rect x="206" y="172" width="100" height="12" rx="3" fill="#adc8e8"/>
                    <rect x="206" y="172" width="64" height="12" rx="3" fill="#4c82c4"/>
                    <rect x="206" y="192" width="100" height="12" rx="3" fill="#adc8e8"/>
                    <rect x="206" y="192" width="86" height="12" rx="3" fill="#4c82c4"/>
                    <rect x="206" y="212" width="100" height="12" rx="3" fill="#adc8e8"/>
                    <rect x="206" y="212" width="44" height="12" rx="3" fill="#4c82c4"/>

                    {{-- isi layar: grafik lingkaran --}}
                    <circle cx="362" cy="178" r="42" fill="#adc8e8"/>
                    <path d="M362 178V136a42 42 0 0140.6 52.9z" fill="#2d66ab"/>
                    <path d="M362 178l40.6 10.9A42 42 0 01384 214.3z" fill="#7ca6d8"/>
                    <rect x="416" y="146" width="12" height="8" rx="2" fill="#2d66ab"/>
                    <rect x="416" y="162" width="12" height="8" rx="2" fill="#7ca6d8"/>

                    {{-- isi layar: ringkasan bawah --}}
                    <rect x="206" y="246" width="218" height="26" rx="6" fill="#d6e4f4"/>
                    <circle cx="222" cy="259" r="6" fill="#7ca6d8"/>
                    <rect x="234" y="255" width="40" height="8" rx="4" fill="#adc8e8"/>
                    <circle cx="300" cy="259" r="6" fill="#7ca6d8"/>
                    <rect x="312" y="255" width="40" height="8" rx="4" fill="#adc8e8"/>
                    <circle cx="378" cy="259" r="6" fill="#7ca6d8"/>
                    <rect x="390" y="255" width="26" height="8" rx="4" fill="#adc8e8"/>

                    {{-- kaki monitor --}}
                    <rect x="282" y="288" width="26" height="30" fill="#7ca6d8"/>
                    <rect x="248" y="316" width="94" height="10" rx="5" fill="#4c82c4"/>

                    {{-- papan grafik di kiri --}}
                    <rect x="62" y="232" width="78" height="64" rx="6" fill="#fff" stroke="#4c82c4" stroke-width="2.5"/>
                    <rect x="74" y="272" width="8" height="14" rx="2" fill="#7ca6d8"/>
                    <rect x="88" y="258" width="8" height="28" rx="2" fill="#4c82c4"/>
                    <rect x="102" y="248" width="8" height="38" rx="2" fill="#2d66ab"/>
                    <rect x="116" y="264" width="8" height="22" rx="2" fill="#7ca6d8"/>

                    {{-- balok 3D di kanan bawah --}}
                    <rect x="456" y="282" width="20" height="54" fill="#4c82c4"/>
                    <rect x="476" y="300" width="20" height="36" fill="#2d66ab"/>
                    <rect x="496" y="312" width="20" height="24" fill="#7ca6d8"/>

                    {{-- kartu melayang --}}
                    <rect x="432" y="196" width="88" height="30" rx="6" fill="#fff" stroke="#adc8e8" stroke-width="2"/>
                    <rect x="442" y="205" width="52" height="5" rx="2.5" fill="#7ca6d8"/>
                    <rect x="442" y="214" width="34" height="5" rx="2.5" fill="#adc8e8"/>

                    {{-- koin grafik dan bulatan melayang --}}
                    <g transform="rotate(-18 120 70)">
                        <ellipse cx="120" cy="72" rx="34" ry="30" fill="#7ca6d8"/>
                        <ellipse cx="120" cy="66" rx="34" ry="30" fill="#adc8e8"/>
                        <path d="M120 66V36a34 30 0 0131.2 41.7z" fill="#4c82c4"/>
                    </g>
                    <circle cx="478" cy="96" r="13" fill="#7ca6d8"/>
                </svg>
            </div>
        </div>
    </div>
</main>
</body>
</html>
