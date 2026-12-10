<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    {{-- Warna bilah alamat peramban ponsel, senada dengan sidebar. --}}
    <meta name="theme-color" content="#18355d">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    {{-- Terapkan mode terang/gelap sebelum halaman digambar agar tidak berkedip. --}}
    <script>try { if (localStorage.getItem('smart-theme') === 'dark') { document.documentElement.classList.add('dark'); } } catch (e) {}</script>
    @viteReactRefresh
    @vite(['resources/css/app.css', 'resources/js/app.jsx'])
    <x-inertia::head>
        <title>SMART</title>
    </x-inertia::head>
</head>
<body class="h-full bg-slate-100 text-slate-800 antialiased">
    <x-inertia::app />
</body>
</html>
