import Alpine from 'alpinejs';

Alpine.data('pesanan', (data) => ({
    menus: data.menus,
    cari: '',
    kategori: 'Semua',
    meja: data.mejaLama ? Number(data.mejaLama) : null,
    metode: data.metodeLama || 'Tunai',
    keranjang: Object.fromEntries(
        Object.entries(data.jumlahLama || {})
            .map(([id, jml]) => [id, Number(jml)])
            .filter(([, jml]) => jml > 0)
    ),

    get kategoriList() {
        return ['Semua', ...new Set(this.menus.map((m) => m.kategori))];
    },
    tampil(menu) {
        const cocokNama = menu.nama.toLowerCase().includes(this.cari.toLowerCase());
        const cocokKategori = this.kategori === 'Semua' || menu.kategori === this.kategori;
        return cocokNama && cocokKategori;
    },
    tambah(menu) {
        if (!menu.bisa) return;
        this.keranjang[menu.id] = (this.keranjang[menu.id] || 0) + 1;
    },
    kurang(id) {
        if (this.keranjang[id] > 1) {
            this.keranjang[id]--;
        } else {
            delete this.keranjang[id];
        }
    },
    get baris() {
        return this.menus
            .filter((m) => this.keranjang[m.id] > 0)
            .map((m) => ({ ...m, jumlah: this.keranjang[m.id] }));
    },
    get subtotal() { return this.baris.reduce((t, b) => t + b.harga * b.jumlah, 0); },
    get service() { return Math.round(this.subtotal * 0.05 * 100) / 100; },
    get pajak() { return Math.round((this.subtotal + this.service) * 0.10 * 100) / 100; },
    get total() { return this.subtotal + this.service + this.pajak; },
    rupiah(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); },
}));

Alpine.data('daftarPelanggan', (passwordSementara, urlReset) => ({
    urlReset,                    // contoh: http://localhost:8000/kasir/pelanggan
    konfirmasi: null,            // { id, nama } pelanggan yang akan direset
    hasil: passwordSementara,    // { nama, password } dari flash session, atau null
    tersalin: false,

    tanya(id, nama) { this.konfirmasi = { id, nama }; },
    batal() { this.konfirmasi = null; },
    selesai() { this.hasil = null; },

    // alamat form dibuat dari pelanggan yang dipilih
    get aksi() {
        return this.konfirmasi ? `${this.urlReset}/${this.konfirmasi.id}/reset` : '#';
    },

    async salin() {
        try {
            await navigator.clipboard.writeText(this.hasil.password);
            this.tersalin = true;
            setTimeout(() => (this.tersalin = false), 1500);
        } catch (e) { /* clipboard bisa diblokir di http non-localhost, password tetap terlihat */ }
    },
}));

Alpine.data('daftarPesanan', (detail) => ({
    detail,          // { [id pesanan]: data struk }
    terbuka: null,   // pesanan yang sedang dibuka di modal

    buka(id) { this.terbuka = this.detail[id] ?? null; },
    tutup() { this.terbuka = null; },
    rupiah(n) { return 'Rp' + Math.round(n).toLocaleString('id-ID'); },
}));

window.Alpine = Alpine;
Alpine.start();