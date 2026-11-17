<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>@yield('judul', 'Kasir') | Kedai Kopi Senja</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-cream text-espresso font-sans antialiased">
@php
    $nama = auth()->user()->nama;
    $inisial = collect(explode(' ', $nama))->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->take(2)->implode('');
    $nav = [
        ['Buat Pesanan', 'kasir.pesanan.buat', 'order'],
        ['Daftar Pesanan', 'kasir.pesanan.index', 'list'],
        ['Pelanggan', 'kasir.pelanggan.index', 'users'],
        ['Ganti Password', 'kasir.password', 'lock'],
    ];
@endphp

<aside class="fixed inset-y-0 left-0 w-56 bg-espresso text-white px-4 py-6 flex flex-col">
    <div class="flex items-center gap-3 px-1">
        <span class="grid place-items-center w-9 h-9 rounded-xl bg-white/15 text-senja"><x-ikon nama="kopi" /></span>
        <span class="text-base">Kopi <b>Senja</b></span>
    </div>

    <nav class="mt-10 space-y-1.5 text-sm">
        @foreach ($nav as [$label, $rute, $ikon])
            <a href="{{ Route::has($rute) ? route($rute) : '#' }}"
               class="flex items-center gap-3 h-11 px-3 rounded-xl {{ request()->routeIs($rute) ? 'bg-senja text-white font-semibold' : 'text-white/70 hover:bg-white/10' }}">
                <x-ikon :nama="$ikon" />
                <span>{{ $label }}</span>
            </a>
        @endforeach
    </nav>

    <div class="mt-auto border-t border-white/15 px-2 pt-4 text-xs text-white/60">
        <p>Kedai buka</p>
        <p class="text-sm font-semibold text-white">07.00–22.00</p>
    </div>
</aside>

<div class="pl-56 min-h-screen">
    <header class="sticky top-0 z-10 h-16 bg-white border-b border-garis flex items-center justify-between px-8">
        <div class="flex items-center gap-3">
            <span class="grid place-items-center w-9 h-9 rounded-full bg-[#eee4db] text-xs font-bold">{{ $inisial }}</span>
            <span class="text-sm font-semibold">{{ $nama }}</span>
            <span class="rounded-full bg-[#e5edf2] text-[#4a6778] text-[11px] font-bold px-2.5 py-0.5">Kasir</span>
        </div>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="text-sm text-redup hover:text-espresso">Logout</button>
        </form>
    </header>

    <main class="px-8 py-8 max-w-[1500px]">
        @yield('isi')
    </main>
</div>
</body>
</html>