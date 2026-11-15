<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk Kasir</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen bg-stone-100 flex items-center justify-center">
    <form method="POST" action="{{ url('/kasir/login') }}"
          class="w-96 bg-white border border-stone-300 rounded-lg p-8 space-y-4">
        @csrf
        <h1 class="text-xl font-semibold">Kedai Kopi Senja</h1>
        <p class="text-sm text-stone-500">Masuk sebagai Kasir</p>

        @error('nomor_hp')
            <div class="text-sm text-red-700 bg-red-50 border border-red-200 rounded p-2">{{ $message }}</div>
        @enderror

        <label class="block text-sm">Nomor HP
            <input name="nomor_hp" value="{{ old('nomor_hp') }}" autofocus
                   class="mt-1 w-full border border-stone-300 rounded px-3 py-2">
        </label>
        <label class="block text-sm">Password
            <input type="password" name="password"
                   class="mt-1 w-full border border-stone-300 rounded px-3 py-2">
            @error('password')
                <span class="text-xs text-red-700">{{ $message }}</span>
            @enderror
        </label>
        <button class="w-full bg-stone-800 text-white rounded py-2">Masuk</button>
    </form>
</body>
</html>