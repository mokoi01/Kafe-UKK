# Kedai Kopi Senja

Dokumentasi proyek UKK RPL 2026/2027 Soal 3 Varian C. Dokumen ini menjelaskan fungsi sistem, teknologi, cara menjalankan web dan APK, lokasi data, keputusan implementasi, serta self-check penerimaan.

## 1. Ringkasan

Kedai Kopi senja adalah web yang dibangun untuk membantu sistem manajemen kafe. Sistem ini memiliki tiga peran utama: Manajer, Kasir, dan Pelanggan. Manajer bertanggung jawab untuk menyiapkan dan restock bahan, membuat menu dan resep, juga membuat laporan penjualan dan stok. kasir mencatat dan memproses pesanan pelanggan, dan pelanggan dapat memesan menu lewat aplikasi dan memantau status pesanan mereka sendiri. Sistem ini juga menghitung biaya layanan dan pajak, serta mengelola stok bahan secara otomatis.

Alur utama dimulai dari data bahan yang di input oleh Manajer, bisa melalui csv atau menginput manual, kemudian Manajer membuat menu dan resep. Lalu kasir dapat mulai menerima pesanan pelanggan, dan sistem akan memproses pesanan tersebut, mengurangi stok bahan sesuai resep, menghitung biaya layanan dan pajak, serta melihat struk. Untuk pelanggan kita bisa melihat daftar menu dan memesannya, juga dapat memantau status pesanan. Sistem ini juga dapat mengupdate harga bahan dari supplier melalui API. 

## 2. Teknologi

* **Server / API**
  * **Teknologi:** PHP 8.3+, Laravel 13, Sanctum
  * **Alasan:** Menyediakan logika bisnis, autentikasi web/API, validasi, dan transaksi database.

* **Web**
  * **Teknologi:** Filament 5, Blade, Vite 8
  * **Alasan:** Mendukung panel administrasi Manajer dan halaman kerja Kasir.

* **Database**
  * **Teknologi:** MySQL
  * **Alasan:** Menyimpan akun, bahan, menu, resep, stok, dan pesanan secara relasional.

* **APK Pelanggan**
  * **Teknologi:** Ionic React 9, React 19, TypeScript, Capacitor 8
  * **Alasan:** Memakai satu UI berbasis web untuk aplikasi Android dan akses API.

* **Pengujian**
  * **Teknologi:** PHPUnit 12, Vitest
  * **Alasan:** Menguji perilaku backend dan unit aplikasi mobile.

**Catatan:** Versi mengikuti dependency yang tercantum di `composer.json` dan `package.json`; gunakan versi PHP minimal 8.3.

## 3. Cara menjalankan server (Windows)

### Persiapan

Pasang Git, PHP 8.3+, Composer, Node.js/npm, dan Laragon atau MySQL. Petunjuk ini ditulis untuk Windows PowerShell.

```powershell (masukkan di powershell)
git clone https://github.com/mokoi01/Kafe-UKK.git kedai-kopi-senja
Set-Location .\kedai-kopi-senja
if (!(Test-Path .env)) { Copy-Item .env.example .env }
composer install
npm install
```

Jalankan MySQL dari Laragon dan buat database kosong. Buka `.env`, lalu isi koneksi sesuai port, nama database, dan akun MySQL di komputer:

```.env
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=<port-MySQL-Laragon>
DB_DATABASE=<nama-database>
DB_USERNAME=<akun-MySQL>
DB_PASSWORD=<password-MySQL>
```

Atur juga alamat API supplier. `LAYANAN_URL` memiliki alamat default di `config/services.php`; isi `LAYANAN_API_KEY` dengan kunci yang diberikan untuk proyek. Jangan mengunggah API key atau password ke GitHub.

```.env
LAYANAN_URL=https://ukksmkn1katapang.next-it.co.id/kafe/harga-bahan
LAYANAN_API_KEY=<API-key-dari-pemberi-layanan>
```

Setelah menyimpan `.env`, jalankan migrasi dan akun uji:

```powershell
php artisan key:generate
php artisan config:clear
php artisan migrate
php artisan db:seed
```

`php artisan db:seed` menjalankan `DatabaseSeeder`, yang saat ini hanya membuat akun Kasir, Manajer, dan Pelanggan. Seeder katalog demo belum aktif.

### Impor data awal CSV

Letakkan file `bahan.csv`, `menu.csv`, dan `resep.csv` di `database/seeders/csv`. Folder dan CSV sumber tidak disertakan di repositori ini; minta file data awal kepada pemberi soal/klien.

Importer mengubah `kg` ke `g` dan `liter`/`l` ke `ml`, mencocokkan ejaan nama bahan resep yang berbeda satu karakter jika hasilnya tunggal, melewati bahan yang tidak dikenal, dan menetapkan batas minimum awal ke 0.

### Menjalankan web

Buka dua terminal di root repositori. Terminal pertama menjalankan Laravel agar juga bisa diakses APK di jaringan lokal; terminal kedua menjalankan Vite untuk aset web.

```powershell
# Terminal 1
php artisan serve --host=0.0.0.0 --port=8000
```

```powershell
# Terminal 2
npm run dev
```

- Kasir: `http://127.0.0.1:8000/kasir/login`
- Manajer: `http://127.0.0.1:8000/manajer/login`

## 4. Cara memasang APK

### Build APK untuk HP fisik

APK fisik harus memanggil alamat IPv4 laptop di jaringan Wi-Fi, bukan `localhost` atau `10.0.2.2` (alamat khusus emulator Android). Cari IPv4 laptop dengan `ipconfig`, pastikan HP dan laptop berada di jaringan yang sama, lalu dari PowerShell:

```powershell
Set-Location .\kafe-pelanggan
npm install
$env:VITE_API_BASE_URL = 'http://<IPv4-laptop>:8000/api'
npm run build
npx cap sync android
npx cap open android
```

Ganti `<IPv4-laptop>` dengan alamat sebenarnya, misalnya `192.168.1.6`. Di Android Studio, tunggu Gradle Sync lalu pilih **Build > Build Bundle(s) / APK(s) > Build APK(s)**. Hasil debug tersedia di `kafe-pelanggan/android/app/build/outputs/apk/debug/app-debug.apk`. Salin hasil terbaru ke folder `apk`:

```powershell
Copy-Item .\android\app\build\outputs\apk\debug\app-debug.apk ..\apk\kafe-pelanggan-debug.apk
```

### Instal dan jalankan

Pindahkan `apk/kafe-pelanggan-debug.apk` ke HP, buka file tersebut, lalu izinkan pemasangan aplikasi dari sumber yang dipakai bila Android memintanya. Jalankan MySQL dan Laravel dengan perintah di bagian 3, izinkan port 8000 pada jaringan lokal tepercaya di Windows Firewall, dan sambungkan HP ke Wi-Fi yang sama. Uji koneksi dengan membuka `http://<IPv4-laptop>:8000/up` di browser HP.

APK memakai alamat server yang ditetapkan saat build. Jika IPv4 laptop berubah, build ulang dengan alamat baru dan instal APK baru. Konfigurasi HTTP/cleartext ini untuk pengujian lokal; gunakan HTTPS untuk deployment produksi.

## 5. Akun uji

Akun berikut dibuat oleh `StafSeeder`. Gunakan hanya untuk pengujian lokal; ganti password dan jangan gunakan kredensial ini di produksi.

* **Kasir**
  * **Nomor HP:** `081200000001`
  * **Password sementara:** `password123`

* **Manajer**
  * **Nomor HP:** `081200000002`
  * **Password sementara:** `password123`

* **Pelanggan (APK)**
  * **Nomor HP:** `081200000003`
  * **Password sementara:** `password123`

## 6. Letak berkas data

* **Struktur Database**
  * **Lokasi:** `database/migrations/`
  * **Keterangan:** Dijalankan dengan `php artisan migrate`.

* **Impor CSV**
  * **Lokasi:** `app/Services/CatalogCsvImporter.php`, `app/Console/Commands/ImportCafeCsv.php`
  * **Keterangan:** `php artisan kafe:import-csv [direktori]`; mengharuskan tiga CSV sumber.

* **Seeder Akun**
  * **Lokasi:** `database/seeders/StafSeeder.php`
  * **Keterangan:** Dipanggil oleh `DatabaseSeeder`; jalankan `php artisan db:seed`.

* **Seeder Katalog**
  * **Lokasi:** `database/seeders/DemoSeeder.php`, `database/seeders/DataDummySeeder.php`
  * **Keterangan:** Isi data saat ini dikomentari, jadi keduanya belum menambahkan data demo.

* **Integrasi Supplier**
  * **Lokasi:** `app/Services/SupplierSyncService.php`, `config/services.php`
  * **Keterangan:** Memakai `LAYANAN_URL` dan `LAYANAN_API_KEY` dari `.env`.
  * **Kontrak respons:** API mengirim `diperbarui` dalam format tanggal `YYYY-MM-DD` pada tingkat utama JSON dan daftar bahan pada `data`. Setiap baris memakai `kode`, `nama`, `satuan_dasar`, dan `harga_per_satuan`; sinkronisasi mengabaikan jam dan menyimpan tanggal pembaruan sebagai tanggal saja.

## 7. Keputusan implementasi

- Satuan dasar bahan menggunakan `g`, `ml`, atau `pcs`; CSV `kg`, `liter`, dan `l` dikonversi ke satuan dasar.
- Batas minimum bahan hasil impor dimulai dari 0. Manajer dapat mengatur batas berikutnya.
- Pesanan menerima meja 1-10 dan metode pembayaran Tunai atau QRIS.
- Status pesanan bergerak `Baru` ke `Diproses` ke `Selesai`. Pesanan hanya dapat dibatalkan Kasir saat masih `Baru`, dan stoknya dikembalikan.
- Baris CSV resep dengan bahan yang tidak dikenal dilewati; ejaan yang hanya berbeda satu karakter diperbaiki jika cocok ke satu bahan saja.

## 8. Lembar self-check penerimaan (14 butir)

Status klaim di bawah mengikuti pemeriksaan kode dan tes otomatis terarah yang dijalankan saat dokumentasi ini disusun; langkah pada kolom terakhir perlu diulang pada instalasi penilaian. Butir 4 dan 7 adalah butir inti.

| No. | Butir penerimaan | Klaim (Ya/Tidak) | Langkah uji singkat |
| --- | --- | --- | --- |
| 1 | Kelola bahan (satuan dasar, nama tidak ganda), menu (bisa dinonaktifkan), dan resep (multi bahan, takaran). | Ya | Login sebagai Manajer; buat bahan, coba nama duplikat, buat/nonaktifkan menu, lalu isi resep dengan beberapa bahan dan takaran. |
| 2 | Pencatatan stok masuk; batas minimum per bahan diatur Manajer dan daftar bahan menipis langsung mengikutinya. | Ya | Atur batas minimum, catat stok masuk, lalu ubah stok di sekitar batas dan periksa status bahan menipis. |
| 3 | Pesanan dengan beberapa item; stok bahan berkurang sesuai resep × jumlah porsi; menu tanpa resep atau nonaktif tidak dapat dipesan. | Ya | Sebagai Kasir, pesan dua menu; hitung kebutuhan resep dan cek stok sebelum/sesudah. Coba menu nonaktif dan menu tanpa resep. |
| 4 | Pesanan ditolak bila bahan tidak cukup, kebutuhan gabungan antar item dihitung benar (butir inti). | Ya | Siapkan dua item yang memakai bahan sama; buat total kebutuhan melebihi stok. Pastikan pesanan ditolak, bahan kurang disebutkan, dan tidak ada pengurangan stok sebagian. |
| 5 | Menu otomatis berstatus Habis bila bahan tidak cukup untuk 1 porsi. | Ya | Turunkan stok salah satu bahan resep di bawah kebutuhan satu porsi; periksa status menu, lalu tambah stok dan periksa kembali. |
| 6 | Status pesanan berjenjang, loncat ditolak; batal hanya saat Baru, hanya oleh Kasir, dan stok kembali. | Ya | Coba alur Baru → Diproses → Selesai, loncat langsung ke Selesai, serta pembatalan pada status Baru dan Diproses. Pastikan hanya Kasir dapat membatalkan dan stok kembali. |
| 7 | Struk: subtotal, service 5%, pajak 10% (urutan benar), total; struk lama tidak berubah bila harga jual menu diubah (butir inti). | Ya | Buat pesanan lalu cocokkan subtotal, service, pajak, total, dan harga item. Ubah harga menu dan buka lagi struk lama. |
| 8 | HPP dan margin per menu dari resep. | Ya | Isi resep dan harga bahan, lalu cocokkan HPP serta margin menu dengan hitungan manual. |
| 9 | Laporan penjualan per menu, bahan menipis, margin per menu; hak akses: kelola menu, resep, bahan, stok masuk, dan laporan hanya Manajer (peran lain ditolak, juga bila halaman dibuka lewat alamat langsung); Kasir melihat daftar menu tanpa resep, HPP, margin; Manajer tidak membuat pesanan dan tidak mengubah statusnya. | Ya | Uji laporan dan halaman pengelolaan sebagai Manajer; coba akses URL langsung sebagai Kasir/Pelanggan. Pastikan Kasir tidak melihat data internal menu dan Manajer tidak dapat memproses pesanan. |
| 10 | Data awal CSV: satuan dinormalkan, nama bahan salah ketik di resep dicocokkan, bahan tidak dikenal tidak diimpor, batas minimum awal 0. | Ya | Letakkan tiga CSV sumber di `database/seeders/csv`, jalankan `php artisan kafe:import-csv`, lalu periksa hasil normalisasi, koreksi, bahan yang dilewati, dan batas minimum. |
| 11 | Integrasi Supplier (dengan API key), fallback harga terakhir + tanggal. | Ya | Atur `LAYANAN_URL` dan `LAYANAN_API_KEY`, jalankan sinkronisasi supplier, lalu uji respons sukses dan kegagalan. Sinkronisasi hanya menggunakan tanggal pembaruan `YYYY-MM-DD` dari tingkat utama respons API; jam tidak dipakai. |
| 12 | Akun pelanggan lengkap (APK): daftar sendiri dengan nomor HP unik + password minimal 8 karakter, login dengan nomor HP, ganti password, lupa password direset Kasir (wajib ganti saat login berikutnya), logout. | Ya | Di APK, daftar nomor baru, coba nomor duplikat/password pendek, login, logout, dan ganti password. Reset password pelanggan dari web sebagai Kasir, lalu pastikan APK mewajibkan ganti password. |
| 13 | Pelanggan (APK) memesan dengan memilih nomor meja; aturan pesanan dan stok sama dengan pesanan dari Kasir; hanya boleh satu pesanan berstatus Baru pada satu waktu. | Ya | Buat pesanan dari APK dengan meja valid, periksa pembayaran dan stok; coba stok tidak cukup dan buat pesanan kedua ketika masih ada pesanan Baru. |
| 14 | Pelanggan (APK) memantau status dan struk pesanannya sendiri; pesanan orang lain tidak bisa dibuka. | Ya | Login sebagai pelanggan, periksa status dan struknya, lalu coba akses riwayat/ID pesanan milik akun lain. |

### Fitur opsional

Belum ada fitur opsional yang diklaim. Sempat kepikiran untuk mengerjakan yang varian ukuran minuman dan laporan jam ramai, tapi belum sempat diimplementasikan.

## 9. Belum selesai dan keterbatasan

- Seeder katalog demo juga belum aktif; setelah migrasi, katalog harus diimpor dari CSV atau dibuat oleh Manajer.
- APK debug menggunakan HTTP untuk server lokal dan memerlukan IP jaringan yang benar serta jaringan yang dapat menghubungkan HP ke laptop. Ini bukan konfigurasi deployment produksi.

Jalankan pengujian dari root:

```powershell
php artisan test --compact
```

Untuk tes unit mobile:

```powershell
Set-Location .\kafe-pelanggan
npm run test:unit
```

## 10. Referensi dan bantuan

- Copilot di VS Code digunakan sebagai asisten AI untuk membantu pembangunan sistem, debugging, dan penyusunan dokumentasi. Saran disesuaikan dengan struktur proyek dan diperiksa melalui tes yang tersedia; AI tidak digunakan sebagai pengganti pengujian aplikasi.

- Gemini, ChatGPT, dan Claude untuk membantu debugging dan konsultasi arahan pembangunan web dan juga perancangan database serta alur sistem kerjanya

ionic build
npx cap sync android
cd android
.\gradlew assembleDebug