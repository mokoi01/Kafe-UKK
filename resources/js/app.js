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

window.Alpine = Alpine;
Alpine.start();