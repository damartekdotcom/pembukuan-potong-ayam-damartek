# Pembukuan Potong Ayam Damartek

Aplikasi web pembukuan untuk usaha **potong dan jual beli ayam & bebek**: catat kulakan per kilo, hasil setelah dipotong, penjualan per kilo, barang busuk/susut, biaya harian, lalu lihat **untung rugi** per kulakan, per hari dan per bulan.

PHP 8 + MySQL/MariaDB, tampilan Bootstrap 5 yang enak dipakai di HP.

## Fitur

- **Login dengan username dan sandi** (sandi disimpan dengan `password_hash`). Dua peran:
  - **admin** (pemilik): semua menu, laporan untung rugi, ubah dan hapus data, kelola pengguna.
  - **kasir** (karyawan): catat kulakan, penjualan, busuk/susut, biaya. Tidak melihat HPP/laba dan tidak bisa menghapus.
- **Kulakan**: jenis (ayam/bebek), hidup atau karkas, jumlah ekor, berat beli, harga per kg, biaya potong, transport, biaya lain, berat hasil potong. Otomatis menghitung modal, susut potong, rendemen (%) dan **HPP per kg**.
- **Penjualan per kg** diambil dari kulakan tertentu (stok paling lama ditawarkan dulu), nomor nota otomatis, bisa beberapa barang dalam satu nota, bisa bayar sebagian (piutang) dan tombol "Lunas".
- **Busuk / susut / mati / hilang**: mengurangi stok, nilainya (berat × HPP) mengurangi laba.
- **Biaya operasional**: upah, listrik, plastik, es, gas, sewa.
- **Stok** per jenis dan per kulakan, dengan peringatan "segera jual" bila stok sudah berumur lebih dari 2 hari (bisa diatur).
- **Laporan** harian dan bulanan, bisa disaring per jenis, ada rekap per kulakan, bisa dicetak.
- Pelanggan dan pemasok, lengkap dengan total transaksi dan sisa utang pelanggan.

## Cara hitung

Untuk setiap kulakan:

| Rumus | Keterangan |
|---|---|
| Modal = berat beli × harga beli/kg + biaya potong + transport + biaya lain | uang yang keluar untuk kulakan itu |
| Susut potong = berat beli − berat hasil potong | bulu, darah, jeroan yang tidak dijual |
| HPP per kg = Modal ÷ berat hasil potong | modal untuk setiap 1 kg daging yang bisa dijual |
| Sisa stok = berat hasil − terjual − busuk/susut | |
| Laba = penjualan − (kg terjual × HPP) − (kg busuk × HPP) | |

Laporan periode: **Laba kotor** = penjualan − HPP barang terjual − nilai busuk/susut. **Laba bersih** = laba kotor − biaya operasional.

### Contoh (sudah ada di data contoh, kulakan K-20261201-01)

Kulak bebek hidup 10 kg × Rp30.000 = Rp300.000, ongkos potong Rp20.000, transport Rp10.000.

- Modal = Rp330.000
- Setelah dipotong jadi 7 kg daging (susut potong 3 kg, rendemen 70%)
- HPP = Rp330.000 ÷ 7 = **Rp47.143 per kg**
- Terjual 6 kg × Rp60.000 = Rp360.000
- Busuk 1 kg = rugi Rp47.143
- **Laba = Rp360.000 − (6 × Rp47.143) − (1 × Rp47.143) = Rp30.000**

Kalau 6 kg itu hanya laku Rp50.000/kg (Rp300.000), hasilnya **rugi Rp30.000**. Selama stok belum habis, halaman kulakan juga menunjukkan harga minimal sisa stok supaya balik modal.

## Pasang di hosting

1. Unggah semua file ke hosting (misalnya ke folder `public_html/ayam`).
2. Buat database MySQL baru di cPanel, lalu buka **phpMyAdmin → Import** dan pilih `database.sql`. File ini membuat 7 tabel plus **data contoh fiktif**.
3. Salin `inc/config.example.php` menjadi `inc/config.php`, lalu isi nama database, user dan sandi database.
4. Buka alamatnya di browser, misalnya `https://domain-anda/ayam/`.
5. Masuk dengan akun awal di bawah. Aplikasi langsung meminta ganti sandi.
6. Bila sudah mencoba-coba, kosongkan data contoh (lihat bawah) sebelum dipakai sungguhan.

### Akun awal

| Username | Sandi awal | Peran |
|---|---|---|
| `admin` | `admin123` | admin (pemilik) |
| `kasir` | `kasir123` | kasir (karyawan) |

Keduanya **wajib ganti sandi** saat pertama masuk. Tambah, nonaktifkan atau reset sandi karyawan di menu **Pengguna**.

### Mengosongkan data contoh

Jalankan di phpMyAdmin (tab SQL). Akun pengguna tetap ada:

```sql
SET FOREIGN_KEY_CHECKS = 0;
TRUNCATE penjualan; TRUNCATE kerugian; TRUNCATE kulakan;
TRUNCATE biaya_operasional; TRUNCATE pelanggan; TRUNCATE pemasok;
SET FOREIGN_KEY_CHECKS = 1;
```

## Struktur database

| Tabel | Isi |
|---|---|
| `pengguna` | akun login, peran admin/kasir, wajib ganti sandi |
| `pemasok` | peternak / penjual |
| `pelanggan` | warung, rumah makan, pedagang, eceran |
| `kulakan` | tiap pembelian: berat, harga/kg, biaya, berat hasil potong, status aktif/selesai |
| `penjualan` | tiap penjualan per kg: dari kulakan mana, harga/kg, total, dibayar |
| `kerugian` | busuk, susut, mati, hilang per kulakan |
| `biaya_operasional` | biaya harian usaha |

## Struktur file

```
index.php        Beranda: stok, jual hari ini, laba bulan ini, piutang, 7 hari terakhir
kulakan.php      Daftar, form dan detail hitungan per kulakan
penjualan.php    Penjualan dan piutang
kerugian.php     Busuk / susut / mati / hilang
biaya.php        Biaya operasional
pelanggan.php, pemasok.php
laporan.php      Laporan untung rugi harian/bulanan (admin)
pengguna.php     Kelola akun (admin)
akun.php         Ganti sandi
login.php, keluar.php
inc/             app.php (inti), hitung.php (semua rumus), layout.php, kontak.php, config.example.php
assets/          app.css, app.js
tools/           uji-hitung.php, buat-sqlite.php (untuk uji di komputer)
pratinjau/       contoh tampilan statis dengan data contoh
```

## Uji hitungan

Di komputer yang ada PHP 8 dengan ekstensi pdo_sqlite:

```
php tools/uji-hitung.php
```

Skrip ini membuat database SQLite sementara dari `database.sql`, lalu mencocokkan 36 angka (contoh di atas, kelima kulakan contoh, laporan Desember, piutang) dengan hitungan manual.

## Keamanan

- Jangan unggah `inc/config.php` ke GitHub (sudah ada di `.gitignore`).
- Folder `inc/` ditutup dari akses langsung lewat `.htaccess` (Apache/LiteSpeed).
- Semua formulir memakai token CSRF, semua query memakai prepared statement.
- Login dibatasi: setelah 5 kali salah, tunggu 30 detik.
- Pakai HTTPS di hosting.
