@extends('layouts.kasir')

@section('judul', 'Buat Pesanan')

@section('isi')
@php
    $dataMenu = $menus->map(fn ($m) => [
        'id' => $m->id,
        'nama' => $m->nama_menu,
        'kategori' => $m->kategori,
        'harga' => (float) $m->harga_jual,
        'status' => ! $m->hasResep() ? 'Belum ada resep' : $m->status_ketersediaan,
        'bisa' => $m->dapatDipesan(),
    ])->values();
@endphp

<script>
    window.dataPesanan = {
        menus: @js($dataMenu),
        jumlahLama: @js(old('jumlah', [])),
        mejaLama: @js(old('nomor_meja')),
        metodeLama: @js(old('metode_bayar', 'Tunai')),
    };
</script>

<div class="mb-6">
    <h1 class="text-2xl font-bold">Buat Pesanan</h1>
    <p class="text-redup mt-1.5">Pilih menu, meja, dan metode pembayaran.</p>
</div>

@if (session('sukses'))
    <div class="mb-4 rounded-xl border border-[#c9e3d2] bg-[#e8f4ec] text-[#2f6a47] text-sm p-3">{{ session('sukses') }}</div>
@endif

@if ($errors->any())
    <div class="mb-4 rounded-xl border border-[#eccacc] bg-[#fbecee] text-[#774147] text-xs p-3">
        <strong>Perlu diperiksa</strong>
        @foreach ($errors->all() as $pesan)
            <div>{{ $pesan }}</div>
        @endforeach
    </div>
@endif

<form method="POST" action="{{ route('kasir.pesanan.simpan') }}" x-data="pesanan(window.dataPesanan)"
      class="grid grid-cols-[minmax(0,1fr)_360px] gap-6 items-start">
    @csrf

    {{-- Kiri: pencarian, kategori, kartu menu --}}
    <section>
        <div class="flex flex-wrap items-center justify-between gap-3 mb-4">
            <label class="flex items-center gap-2 w-72 h-11 px-3 bg-white border border-garis rounded-xl text-redup">
                <x-ikon nama="search" :ukuran="18" />
                <input x-model="cari" placeholder="Cari menu" class="w-full bg-transparent outline-none text-espresso">
            </label>
            <div class="flex gap-2">
                <template x-for="k in kategoriList" :key="k">
                    <button type="button" @click="kategori = k" x-text="k"
                            :class="kategori === k ? 'bg-espresso border-espresso text-white' : 'bg-white border-garis'"
                            class="h-9 px-4 text-xs rounded-full border"></button>
                </template>
            </div>
        </div>

        <div class="grid grid-cols-3 gap-3">
            <template x-for="menu in menus" :key="menu.id">
                <button type="button" x-show="tampil(menu)" @click="tambah(menu)" :disabled="!menu.bisa"
        :class="!menu.bisa
            ? 'bg-[#f0eeeb] text-stone-400 border-garis cursor-not-allowed'
            : (keranjang[menu.id] > 0
                ? 'bg-[#fff4e8] border-senja ring-2 ring-senja/30'
                : 'bg-white border-garis hover:border-senja/50')"
        class="relative text-left flex gap-3 p-4 min-h-[130px] border rounded-xl">

    {{-- Lencana jumlah, muncul hanya kalau menu sudah dipilih --}}
    <span x-show="keranjang[menu.id] > 0" x-text="keranjang[menu.id]"
          class="absolute top-2 right-2 grid place-items-center min-w-6 h-6 px-1.5 rounded-full bg-senja text-white text-xs font-bold"></span>

    {{-- isi kartu (ikon, nama, kategori, harga, status) biarkan seperti semula --}}
    <span class="grid place-items-center w-10 h-10 shrink-0 rounded-xl bg-[#f7eee6] text-senja">
        <x-ikon nama="kopi" :ukuran="22" />
    </span>
    <span>
        <span class="block text-sm font-semibold" x-text="menu.nama"></span>
        <span class="block text-xs text-redup mt-1" x-text="menu.kategori"></span>
        <span class="block text-sm font-semibold mt-3" x-text="rupiah(menu.harga)"></span>
        <span x-show="menu.status !== 'Tersedia'" x-text="menu.status"
              class="inline-block mt-2 text-[11px] font-bold rounded-full px-2.5 py-0.5 bg-[#eceae8] text-[#6e6a67]"></span>
    </span>
</button>
            </template>
        </div>
    </section>

    {{-- Kanan: detail pesanan --}}
    <aside class="bg-white border border-garis rounded-xl p-5 grid gap-4 sticky top-24">
        <div>
            <p class="text-[10px] font-bold uppercase tracking-widest text-redup">Pesanan saat ini</p>
            <h2 class="text-lg font-bold">Detail Pesanan</h2>
        </div>

        <p class="text-xs font-semibold">Nomor meja</p>
        <div class="grid grid-cols-5 gap-2">
            <template x-for="n in 10" :key="n">
                <button type="button" @click="meja = n" x-text="n"
                        :class="meja === n ? 'bg-senja border-senja text-white font-bold' : 'bg-white border-garis'"
                        class="h-9 border rounded-lg"></button>
            </template>
        </div>
        <input type="hidden" name="nomor_meja" :value="meja">

        <p class="text-xs font-semibold">Metode bayar</p>
        <div class="grid grid-cols-2 gap-1 p-1 bg-[#f2ede7] rounded-lg">
            <template x-for="m in ['Tunai', 'QRIS']" :key="m">
                <button type="button" @click="metode = m" x-text="m"
                        :class="metode === m ? 'bg-white shadow-sm font-bold' : ''"
                        class="h-9 rounded-md text-sm"></button>
            </template>
        </div>
        <input type="hidden" name="metode_bayar" :value="metode">

        <div class="border-y border-garis">
            <template x-for="b in baris" :key="b.id">
                <div class="flex items-center justify-between py-3">
                    <div>
                        <p class="text-sm font-semibold" x-text="b.nama"></p>
                        <p class="text-xs text-redup mt-0.5" x-text="rupiah(b.harga)"></p>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="button" @click="kurang(b.id)" class="grid place-items-center w-7 h-7 border border-garis rounded-md"><x-ikon nama="minus" :ukuran="14" /></button>
                        <span class="w-4 text-center text-sm" x-text="b.jumlah"></span>
                        <button type="button" @click="tambah(b)" class="grid place-items-center w-7 h-7 border border-garis rounded-md"><x-ikon nama="plus" :ukuran="14" /></button>
                    </div>
                    <input type="hidden" :name="'jumlah[' + b.id + ']'" :value="b.jumlah">
                </div>
            </template>
            <p x-show="baris.length === 0" class="py-5 text-center text-xs text-redup">Belum ada menu. Klik menu di sebelah kiri.</p>
        </div>

        <div class="grid gap-2 text-xs">
            <div class="flex justify-between"><span>Subtotal</span><span x-text="rupiah(subtotal)"></span></div>
            <div class="flex justify-between"><span>Service 5%</span><span x-text="rupiah(service)"></span></div>
            <div class="flex justify-between"><span>Pajak 10%</span><span x-text="rupiah(pajak)"></span></div>
            <div class="flex justify-between border-t border-garis pt-3 mt-1 text-base font-bold">
                <span>Total</span><span x-text="rupiah(total)"></span>
            </div>
        </div>

        <button :disabled="baris.length === 0"
                class="h-11 rounded-xl bg-senja text-white font-semibold disabled:bg-stone-300 disabled:cursor-not-allowed">
            Kirim Pesanan <span x-show="baris.length > 0" x-text="'· ' + rupiah(total)"></span>
        </button>
    </aside>
</form>
@endsection