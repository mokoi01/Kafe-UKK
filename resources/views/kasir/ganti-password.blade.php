@extends('layouts.kasir')

@section('judul', 'Ganti Password')

@section('isi')
<div class="max-w-md mx-auto pt-4">
    <div class="mb-6 text-center">
        <h1 class="text-2xl font-bold">Ganti Password</h1>
        <p class="text-redup mt-1 text-sm">Gunakan password yang mudah kamu ingat.</p>
    </div>

    @if (session('sukses'))
        <div class="mb-4 rounded-xl border border-[#c9e3d2] bg-[#e8f4ec] text-[#2f6a47] text-sm p-3 text-center">
            {{ session('sukses') }}
        </div>
    @endif

    <form method="POST" action="{{ route('kasir.password') }}" class="bg-white border border-garis rounded-2xl p-6 grid gap-4">
        @csrf
        @method('PUT')

        {{-- Password lama --}}
        <div class="grid gap-1.5">
            <label for="password_lama" class="text-xs font-semibold">Password lama</label>
            <div class="relative">
                <input type="password" id="password_lama" name="password_lama"
                       class="w-full h-11 pl-3.5 pr-10 text-sm border border-garis rounded-xl outline-none focus:border-[#d49b70] @error('password_lama') border-red-400 @enderror">
                <button type="button" onclick="togglePass('password_lama', this)" aria-label="Lihat password"
                        class="absolute inset-y-0 right-3 flex items-center text-redup hover:text-espresso">
                    <span data-eye><x-ikon nama="eye" :ukuran="18" /></span>
                    <span data-eye-off class="hidden"><x-ikon nama="eye-off" :ukuran="18" /></span>
                </button>
            </div>
            @error('password_lama')
                <span class="text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        {{-- Password baru --}}
        <div class="grid gap-1.5">
            <label for="password_baru" class="text-xs font-semibold">Password baru</label>
            <div class="relative">
                <input type="password" id="password_baru" name="password_baru"
                       class="w-full h-11 pl-3.5 pr-10 text-sm border border-garis rounded-xl outline-none focus:border-[#d49b70] @error('password_baru') border-red-400 @enderror">
                <button type="button" onclick="togglePass('password_baru', this)" aria-label="Lihat password"
                        class="absolute inset-y-0 right-3 flex items-center text-redup hover:text-espresso">
                    <span data-eye><x-ikon nama="eye" :ukuran="18" /></span>
                    <span data-eye-off class="hidden"><x-ikon nama="eye-off" :ukuran="18" /></span>
                </button>
            </div>
            <p class="text-[11px] text-redup">Min. 8 karakter, kombinasi huruf & angka.</p>
            @error('password_baru')
                <span class="text-xs text-red-600">{{ $message }}</span>
            @enderror
        </div>

        {{-- Konfirmasi password baru --}}
        <div class="grid gap-1.5">
            <label for="password_baru_confirmation" class="text-xs font-semibold">Konfirmasi password baru</label>
            <div class="relative">
                <input type="password" id="password_baru_confirmation" name="password_baru_confirmation"
                       class="w-full h-11 pl-3.5 pr-10 text-sm border border-garis rounded-xl outline-none focus:border-[#d49b70]">
                <button type="button" onclick="togglePass('password_baru_confirmation', this)" aria-label="Lihat password"
                        class="absolute inset-y-0 right-3 flex items-center text-redup hover:text-espresso">
                    <span data-eye><x-ikon nama="eye" :ukuran="18" /></span>
                    <span data-eye-off class="hidden"><x-ikon nama="eye-off" :ukuran="18" /></span>
                </button>
            </div>
        </div>

        <button type="submit" class="h-11 rounded-xl bg-senja text-white text-sm font-semibold mt-2 hover:opacity-90 transition cursor-pointer">
            Simpan Password
        </button>
    </form>
</div>

<script>
    function togglePass(id, btn) {
        const input = document.getElementById(id);
        const show = input.type === 'password';
        input.type = show ? 'text' : 'password';
        btn.querySelector('[data-eye]').classList.toggle('hidden', show);
        btn.querySelector('[data-eye-off]').classList.toggle('hidden', !show);
    }
</script>
@endsection