<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Kasir | Kedai Kopi Senja</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-[#f3ece5] text-espresso font-sans antialiased grid place-items-center p-5">
    <form method="POST" action="{{ url('/kasir/login') }}"
          class="w-[420px] bg-white border border-garis rounded-2xl p-9 grid gap-5 shadow-sm">
        @csrf

        <div class="flex items-center justify-center gap-3 text-lg">
            <span class="grid place-items-center w-9 h-9 rounded-xl bg-[#f4e5d7] text-senja"><x-ikon nama="kopi" /></span>
            <span>Kedai Kopi <b>Senja</b></span>
        </div>

        <div class="text-center">
            <h1 class="text-2xl font-bold">Selamat datang</h1>
            <p class="text-redup mt-1.5">Masuk ke sistem operasional kedai.</p>
        </div>

        @if ($errors->any())
            <div class="rounded-xl border border-[#eccacc] bg-[#fbecee] text-[#774147] text-xs p-3">
                <strong>Perlu diperiksa</strong>
                @foreach ($errors->all() as $pesan)
                    <div>{{ $pesan }}</div>
                @endforeach
            </div>
        @endif

        <label class="grid gap-1.5 text-xs font-semibold">Nomor HP
            <input name="nomor_hp" value="{{ old('nomor_hp') }}" placeholder="08xxxxxxxxxx" autofocus
                   class="h-11 px-3 text-sm font-normal border border-garis rounded-xl outline-none focus:border-[#d49b70]">
        </label>
        <label class="grid gap-1.5 text-xs font-semibold">Password
            <input type="password" name="password" placeholder="Masukkan password"
                   class="h-11 px-3 text-sm font-normal border border-garis rounded-xl outline-none focus:border-[#d49b70]">
        </label>

        <button class="h-11 rounded-xl bg-senja text-white font-semibold">Masuk</button>
    </form>
</body>
</html>