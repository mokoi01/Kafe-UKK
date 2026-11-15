<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Kasir</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="bg-stone-100 p-8">
    <div class="flex items-center justify-between">
        <h1 class="text-xl font-semibold">Halo, {{ auth()->user()->nama }}</h1>
        <form method="POST" action="{{ route('logout') }}">
            @csrf
            <button class="border border-stone-400 rounded px-3 py-1 text-sm">Logout</button>
        </form>
    </div>
</body>
</html>