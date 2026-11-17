@extends('layouts.kasir')

@section('judul', 'Pelanggan')

@section('isi')
<div x-data="daftarPelanggan(@js(session('password_sementara')), @js(url('/kasir/pelanggan')))"
     @keydown.escape.window="batal()">

    <div class="mb-6">
        <h1 class="text-2xl font-bold">Pelanggan</h1>
        <p class="text-redup mt-1.5">Cari akun pelanggan dan bantu reset password.</p>
    </div>

    <div class="bg-white border border-garis rounded-2xl p-5">
        {{-- Pencarian: form GET, terkirim otomatis 0,4 detik setelah berhenti mengetik --}}
        <form method="GET" action="{{ route('kasir.pelanggan.index') }}">
            <label class="flex items-center gap-2 w-[400px] max-w-full h-11 px-3 border border-garis rounded-xl text-redup">
                <x-ikon nama="search" :ukuran="18" />
                <input name="cari" value="{{ $cari }}" placeholder="Cari nomor HP, contoh 0812..." inputmode="numeric"
                       @input.debounce.400ms="$el.form.requestSubmit()"
                       class="w-full bg-transparent outline-none text-espresso">
            </label>
        </form>

        <div class="mt-5 border-t border-garis">
            @forelse ($pelanggan as $p)
                <div class="flex items-center gap-4 py-4 {{ ! $loop->last ? 'border-b border-garis' : '' }}">
                    <span class="grid place-items-center w-11 h-11 rounded-full bg-[#eee4db] text-sm font-bold">
                        {{ collect(explode(' ', $p->nama))->map(fn ($k) => mb_strtoupper(mb_substr($k, 0, 1)))->take(2)->implode('') }}
                    </span>

                    <div class="mr-auto">
                        <p class="font-semibold">{{ $p->nama }}</p>
                        <p class="text-sm text-redup">{{ preg_replace('/(\d{4})(?=\d)/', '$1 ', $p->nomor_hp) }}</p>
                    </div>

                    <button type="button" @click="tanya({{ $p->id }}, @js($p->nama))"
                            class="h-11 px-5 border border-garis rounded-xl text-sm font-semibold hover:bg-[#f3eee8]">
                        Reset Password
                    </button>
                </div>
            @empty
                <p class="py-10 text-center text-sm text-redup">
                    {{ $cari !== '' ? 'Tidak ada pelanggan dengan nomor itu.' : 'Belum ada pelanggan yang mendaftar.' }}
                </p>
            @endforelse
        </div>
    </div>

    {{-- Modal 1: konfirmasi --}}
    <template x-if="konfirmasi">
        <div class="fixed inset-0 z-30 grid place-items-center bg-espresso/50 p-6" @click.self="batal()">
            <form method="POST" :action="aksi" class="w-full max-w-[410px] bg-white rounded-3xl p-8 text-center shadow-xl">
                @csrf
                <h2 class="text-xl font-bold">Reset password pelanggan?</h2>
                <p class="text-sm text-redup mt-3">
                    Password <b x-text="konfirmasi.nama"></b> akan diganti dengan password sementara.
                </p>
                <div class="flex justify-end gap-3 mt-6">
                    <button type="button" @click="batal()" class="h-11 px-5 border border-garis rounded-xl text-sm font-semibold">Batal</button>
                    <button class="h-11 px-5 rounded-xl bg-senja text-white text-sm font-semibold">Ya, Reset</button>
                </div>
            </form>
        </div>
    </template>

    {{-- Modal 2: password sementara, hanya muncul sekali setelah reset --}}
    <template x-if="hasil">
        <div class="fixed inset-0 z-30 grid place-items-center bg-espresso/50 p-6">
            <div class="w-full max-w-[410px] bg-white rounded-3xl p-8 text-center shadow-xl" role="dialog" aria-modal="true">
                <span class="mx-auto grid place-items-center w-12 h-12 rounded-full bg-[#e0f0e6] text-[#2f6a47] text-2xl">✓</span>
                <h2 class="text-xl font-bold mt-4">Password sementara dibuat</h2>
                <p class="text-sm text-redup mt-3">
                    Tampilkan kepada <b x-text="hasil.nama"></b> sekarang. Password ini hanya ditampilkan satu kali.
                </p>

                <div class="flex items-center justify-between mt-5 px-5 h-14 bg-[#f6f1ea] border border-garis rounded-xl">
                    <span class="text-xl font-bold select-all" x-text="hasil.password"></span>
                    <button type="button" @click="salin()"
                            class="h-9 px-4 bg-white border border-garis rounded-lg text-sm font-semibold"
                            x-text="tersalin ? 'Tersalin' : 'Salin'"></button>
                </div>

                <button type="button" @click="selesai()" class="w-full h-12 mt-5 rounded-xl bg-senja text-white font-semibold">Selesai</button>
            </div>
        </div>
    </template>
</div>
@endsection