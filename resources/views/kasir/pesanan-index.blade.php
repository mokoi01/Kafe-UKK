@extends('layouts.kasir')

@section('judul', 'Daftar Pesanan')

@section('isi')
@php
    // status kolom => [teks tombol, status tujuan]
    $aksi = ['Baru' => ['Proses', 'Diproses'], 'Diproses' => ['Selesai', 'Selesai']];
    $kolom = ['Baru' => $baru, 'Diproses' => $diproses, 'Selesai' => $selesai];

    $gaya = [
        'Baru'     => 'bg-[#e5edf2] text-[#4a6778]',
        'Diproses' => 'bg-[#fdf1cc] text-[#7a5c00]',
        'Selesai'  => 'bg-[#e0f0e6] text-[#2f6a47]',
    ];

    $rp = fn ($n) => 'Rp' . number_format($n, 0, ',', '.');
    $ringkas = fn ($p) => $p->detail->map(fn ($d) => $d->jumlah . '× ' . $d->menu->nama_menu)->implode(', ');
@endphp

{{-- Pembungkus Alpine: dibuka di sini, ditutup tepat sebelum @endsection --}}
<div x-data="daftarPesanan(@js($detail))" @keydown.escape.window="tutup()">

    <div class="mb-6">
        <h1 class="text-2xl font-bold">Daftar Pesanan</h1>
        <p class="text-redup mt-1.5">Pantau pesanan yang masuk dan perbarui statusnya.</p>
    </div>

    @if (session('sukses'))
        <div class="mb-4 rounded-xl border border-[#c9e3d2] bg-[#e8f4ec] text-[#2f6a47] text-sm p-3">{{ session('sukses') }}</div>
    @endif

    @if ($errors->any())
        <div class="mb-4 rounded-xl border border-[#eccacc] bg-[#fbecee] text-[#774147] text-xs p-3">
            <strong>Tidak bisa diproses</strong>
            @foreach ($errors->all() as $pesan)
                <div>{{ $pesan }}</div>
            @endforeach
        </div>
    @endif

    {{-- 3 kolom: tinggi kotak TETAP, isinya yang scroll ke bawah --}}
    <div class="grid grid-cols-3 gap-6">
        @foreach ($kolom as $status => $daftar)
            <section class="flex flex-col h-[460px] bg-[#f3eee8] border border-garis rounded-2xl p-5">
                <div class="flex items-center justify-between mb-4 shrink-0">
                    <span class="rounded-full text-xs font-bold px-3 py-1 {{ $gaya[$status] }}">{{ $status }}</span>
                    <span class="text-xs text-redup">{{ $daftar->count() }} pesanan</span>
                </div>

                {{-- flex-1 + overflow-y-auto: area ini mengisi sisa tinggi kotak lalu scroll --}}
                <div class="flex-1 overflow-y-auto flex flex-col gap-3 pr-1">
                    @forelse ($daftar as $p)
                        {{-- shrink-0: kartu tidak boleh mengecil saat jumlahnya banyak --}}
                        <article @click="buka({{ $p->id }})"
                                 class="shrink-0 bg-white border border-garis rounded-xl p-5 cursor-pointer hover:border-senja/50">
                            <div class="flex items-baseline justify-between">
                                <h2 class="text-lg font-bold">Meja {{ $p->nomor_meja }}</h2>
                                <span class="text-xs text-redup">{{ $p->created_at->format('H.i') }}</span>
                            </div>
                            <p class="text-sm text-redup mt-3">{{ $ringkas($p) }}</p>

                            <div class="flex items-center justify-between mt-4">
                                <span class="text-lg font-bold">{{ $rp($p->total_akhir) }}</span>

                                {{-- Kolom Selesai tidak punya tombol --}}
                                @isset($aksi[$status])
                                    <form method="POST" action="{{ route('kasir.pesanan.status', $p) }}" @click.stop>
                                        @csrf
                                        @method('PATCH')
                                        <input type="hidden" name="status" value="{{ $aksi[$status][1] }}">
                                        <button class="h-10 px-5 rounded-xl bg-senja text-white text-sm font-semibold">{{ $aksi[$status][0] }}</button>
                                    </form>
                                @endisset
                            </div>

                            {{-- Batal hanya muncul di kolom Baru --}}
                            @if ($status === 'Baru')
                                <form method="POST" action="{{ route('kasir.pesanan.batal', $p) }}" @click.stop
                                      onsubmit="return confirm('Batalkan pesanan Meja {{ $p->nomor_meja }}? Stok bahan akan dikembalikan.')">
                                    @csrf
                                    <button class="mt-3 text-sm text-[#b0535c] hover:underline">Batalkan pesanan</button>
                                </form>
                            @endif
                        </article>
                    @empty
                        <p class="py-10 text-center text-xs text-redup">Belum ada pesanan.</p>
                    @endforelse
                </div>
            </section>
        @endforeach
    </div>

    {{-- Kotak pembatalan: scroll ke samping --}}
    <section class="mt-6 bg-white border border-garis rounded-2xl p-5">
        <div class="flex items-center justify-between mb-4">
            <span class="rounded-full text-xs font-bold px-3 py-1 bg-[#fbecee] text-[#774147]">Dibatalkan</span>
            <span class="text-xs text-redup">{{ $dibatalkan->count() }} pesanan</span>
        </div>

        <div class="flex gap-3 overflow-x-auto pb-2">
            @forelse ($dibatalkan as $p)
                {{-- w-64 + shrink-0: lebar kartu tetap, kelebihan kartu jadi scroll samping --}}
                <article @click="buka({{ $p->id }})"
                         class="w-64 shrink-0 cursor-pointer bg-[#faf6f1] border border-garis rounded-xl p-4">
                    <div class="flex items-baseline justify-between">
                        <h3 class="font-bold">Meja {{ $p->nomor_meja }}</h3>
                        <span class="text-xs text-redup">{{ $p->updated_at->format('H.i') }}</span>
                    </div>
                    <p class="text-sm text-redup mt-2 line-clamp-2">{{ $ringkas($p) }}</p>
                    <p class="text-sm font-semibold mt-3 text-redup line-through">{{ $rp($p->total_akhir) }}</p>
                </article>
            @empty
                <p class="py-6 text-xs text-redup">Belum ada pesanan yang dibatalkan.</p>
            @endforelse
        </div>
    </section>

    {{-- Modal struk --}}
    <template x-if="terbuka">
        <div class="fixed inset-0 z-30 grid place-items-center bg-espresso/50 p-6" @click.self="tutup()">
            <div class="w-full max-w-[430px] bg-white rounded-3xl p-6 shadow-xl" role="dialog" aria-modal="true">

                <div class="flex items-start justify-between border-b border-garis pb-4">
                    <div>
                        <p class="text-[11px] font-bold text-redup" x-text="'PESANAN ' + terbuka.nomor"></p>
                        <h2 class="text-2xl font-bold mt-1" x-text="'Meja ' + terbuka.meja"></h2>
                    </div>
                    <button type="button" @click="tutup()" aria-label="Tutup"
                            class="grid place-items-center w-9 h-9 rounded-full bg-[#f3eee8] text-lg">×</button>
                </div>

                <div class="flex items-center justify-between py-4 border-b border-garis text-sm">
                    <span x-text="terbuka.tanggal"></span>
                    <span class="rounded-full text-[11px] font-bold px-3 py-1 bg-[#f3eee8]" x-text="terbuka.status"></span>
                </div>

                <div class="py-4 grid gap-3 border-b border-garis">
                    <template x-for="i in terbuka.item" :key="i.nama">
                        <div>
                            <div class="flex justify-between text-sm font-semibold">
                                <span x-text="i.jumlah + '× ' + i.nama"></span>
                                <span x-text="rupiah(i.subtotal)"></span>
                            </div>
                            <p class="text-xs text-redup" x-text="'@' + rupiah(i.harga)"></p>
                        </div>
                    </template>
                </div>

                <div class="py-4 grid gap-1.5 text-sm border-b border-garis">
                    <div class="flex justify-between"><span>Subtotal</span><span x-text="rupiah(terbuka.subtotal)"></span></div>
                    <div class="flex justify-between"><span>Service 5%</span><span x-text="rupiah(terbuka.service)"></span></div>
                    <div class="flex justify-between"><span>Pajak 10%</span><span x-text="rupiah(terbuka.pajak)"></span></div>
                </div>

                <div class="flex justify-between py-4 text-xl font-bold border-b border-garis">
                    <span>Total</span><span x-text="rupiah(terbuka.total)"></span>
                </div>

                <div class="flex justify-between pt-4 text-sm">
                    <span>Metode bayar</span><b x-text="terbuka.metode"></b>
                </div>
            </div>
        </div>
    </template>
</div>
@endsection