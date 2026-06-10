# 🛒 My Indomaret - Sistem POS & Manajemen Inventaris Minimarket

**My Indomaret** adalah platform Point of Sales (POS) dan Manajemen Inventaris terintegrasi yang dirancang khusus untuk memodernisasi dan mengoptimalkan operasional retail skala minimarket. Proyek ini dibangun sebagai bagian dari tugas **RPL Semester 4**.

Sistem ini dirancang dengan arsitektur modern untuk mengatasi masalah operasional toko, seperti perbedaan stok (*stock discrepancy*), potensi kecurangan kasir, fluktuasi Harga Pokok Penjualan (HPP) historis, serta mencegah bentrok data (*race conditions*) saat checkout bersamaan.

---

## 🚀 Fitur Utama & Keunggulan

Sistem ini terbagi menjadi modul-modul dinamis yang diakses oleh 3 aktor utama (**Admin Gudang**, **Kasir**, dan **Manager**):

### 1. 💼 Modul Point of Sales (POS) Kasir
* **Cashier Session (Shift Kerja):** Kasir wajib membuka sesi kerja dengan menginput modal awal kas laci. Saat tutup shift, kasir memasukkan perhitungan fisik kas akhir untuk mendeteksi selisih kas secara otomatis.
* **Keranjang Belanja Dinamis:** Checkout instan dengan keyboard shortcuts atau input manual.
* **Integrasi Scanner Kamera (WebRTC):** Scan barcode produk 1D (format EAN-13) menggunakan kamera perangkat terintegrasi library `html5-qrcode`.
* **Audio Feedback:** Bunyi bip scanner otomatis yang disintesis langsung via Web Audio API browser (tanpa perlu aset audio eksternal).
* **Cetak Struk Thermal:** Print struk belanja lebar 80mm dengan layout teroptimasi otomatis menggunakan CSS `@media print`.

### 2. 📦 Modul Persediaan & Logistik (Admin Gudang)
* **Manajemen Master Data:** Pengelolaan Produk, Kategori, dan Supplier. Kode SKU produk digenerate otomatis (`PRD-XXXX`).
* **Restock Supplier:** Pembelian stok baru dari supplier terpilih. Secara dinamis menyaring produk milik supplier bersangkutan serta memperbarui harga beli (HPP berjalan).
* **Stock Opname:** Penyesuaian stok sistem dengan stok fisik rak untuk mendeteksi deviasi/kehilangan barang.
* **Kartu Mutasi Stok:** Jurnal mutasi detail (`barang_masuk`, `penjualan`, `retur_baik`, `retur_rusak`, `stock_opname`) untuk audit pergerakan barang.

### 3. 🔄 Retur Penjualan (Refund)
* **Validasi Invoice:** Cari transaksi penjualan dan proses pengembalian item. Invoice dibatasi hanya bisa diretur satu kali.
* **Manajemen Kondisi Barang:** 
  * Jika barang **Bagus**, stok dikembalikan ke sistem (tercatat mutasi `retur_baik`).
  * Jika barang **Rusak**, stok tidak dikembalikan (dihapus sebagai kerugian, tercatat mutasi `retur_rusak`).

### 4. 📊 Manajerial & Dashboard Analitik (Manager)
* **Visual Dashboard:** Grafik tren penjualan terlaris, persentase margin keuntungan harian/bulanan, dan notifikasi stok kritis.
* **Laporan Laba Kotor Presisi:** Perhitungan laba kotor real berdasarkan snapshot harga beli aktual (`harga_beli_snapshot`) saat checkout transaksi, menjamin profit historis tetap akurat meskipun ada fluktuasi harga di masa depan.
* **Audit Kasir:** Pemantauan riwayat shift kasir dan audit selisih kas laci untuk mencegah fraud keuangan.
* **Pengaturan Sistem:** Mengonfigurasi parameter scanner (FPS, dimensi box, cooldown) dan perizinan login username/email.

---

## 🛠️ Tech Stack yang Digunakan

* **Backend Framework:** [Laravel 11](https://laravel.com/) (PHP 8.2+)
* **Interactive UI Engine:** [Livewire 3](https://livewire.laravel.com/) (Single Page Application feel tanpa reload halaman)
* **Frontend Design:** [Bootstrap 5](https://getbootstrap.com/) & Vanilla CSS (Desain korporat premium bertema semi-glassmorphism)
* **Database:** MySQL RDBMS
* **WebRTC Scan & Audio:** `html5-qrcode` & Web Audio API

---

## ⚙️ Panduan Setup Project di Localhost

Ikuti langkah-langkah di bawah ini untuk menjalankan proyek **My Indomaret** di localhost Anda atau teman-teman tim Anda.

### 📋 Prasyarat (Prerequisites)
Pastikan komputer Anda sudah terinstal tools berikut:
* **PHP >= 8.2** (disarankan menggunakan bundle [Laragon](https://laragon.org/) atau [XAMPP](https://www.apachefriends.org/))
* **Composer** (untuk dependensi PHP)
* **Node.js & NPM** (untuk build sistem asset Vite)
* **MySQL Database Server**

---

### 💻 Langkah Instalasi

#### 1. Clone / Copy Source Code
Salin folder proyek ini ke direktori web server lokal Anda:
* Jika menggunakan **Laragon**: letakkan di `C:\laragon\www\MyIndomaret`
* Jika menggunakan **XAMPP**: letakkan di `C:\xampp\htdocs\MyIndomaret`

#### 2. Install Dependensi PHP (Composer)
Buka terminal/command prompt di direktori proyek tersebut, lalu jalankan:
```bash
composer install
```

#### 3. Install Dependensi Frontend (NPM)
Jalankan perintah berikut untuk menginstal package Javascript yang diperlukan:
```bash
npm install
```

#### 4. Konfigurasi Environment (`.env`)
Duplikat file `.env.example` dan ubah namanya menjadi `.env`:
* **Di terminal (Windows CMD/PowerShell):**
  ```bash
  copy .env.example .env
  ```
* **Konfigurasi Database di dalam `.env`:**
  Buka file `.env` yang baru dibuat dengan text editor, cari konfigurasi database, dan sesuaikan ke MySQL. 
  
  > [!IMPORTANT]
  > Laravel 11 secara default menggunakan `sqlite`. Anda **wajib** mengubahnya menjadi `mysql` seperti berikut:
  ```env
  DB_CONNECTION=mysql
  DB_HOST=127.0.0.1
  DB_PORT=3306
  DB_DATABASE=my_indomaret
  DB_USERNAME=root
  DB_PASSWORD=
  ```
  *(Catatan: Sesuaikan `DB_USERNAME` dan `DB_PASSWORD` sesuai dengan konfigurasi MySQL localhost Anda)*

#### 5. Generate Application Key Laravel
Jalankan perintah berikut untuk mengamankan session enkripsi aplikasi:
```bash
php artisan key:generate
```

#### 6. Buat Database & Jalankan Migrasi + Seed Data
1. Buka database manager Anda (phpMyAdmin / DBeaver / Laragon Database).
2. Buat database baru bernama **`my_indomaret`** (atau sesuaikan dengan nama yang Anda tulis pada `DB_DATABASE` di file `.env`).
3. Jalankan perintah migrasi tabel beserta pengisian data awal (seeder) secara otomatis:
   ```bash
   php artisan migrate --seed
   ```
   *(Perintah ini akan membuat semua struktur tabel dan mengisi data default seperti akun pengguna, produk sampel, kategori, supplier, dan konfigurasi POS).*

#### 7. Link Storage File (Opsional)
Jalankan perintah link storage untuk menghubungkan file lokal:
```bash
php artisan storage:link
```

#### 8. Build Aset Frontend (Vite)
Pilih salah satu metode di bawah ini untuk menjalankan Vite:
* **Untuk mode Development (Hot Reloading / Auto Refresh):**
  ```bash
  npm run dev
  ```
* **Untuk mode Production (Kompilasi statis sekali jadi - Direkomendasikan jika ingin langsung pakai):**
  ```bash
  npm run build
  ```

---

### 🚀 Cara Menjalankan Aplikasi

Ada dua cara untuk mengakses aplikasi ini di browser:

#### Opsi A: Menggunakan Laravel Dev Server (Sederhana & Cepat)
1. Di terminal proyek Anda, jalankan server bawaan Laravel:
   ```bash
   php artisan serve
   ```
2. Aplikasi akan berjalan di port default. Buka browser Anda dan akses:
   👉 **`http://127.0.0.1:8000`**

#### Opsi B: Menggunakan Laragon (Virtual Host)
1. Jika Anda menggunakan Laragon, klik tombol **"Stop"** lalu **"Start All"** pada control panel Laragon untuk mendeteksi virtual host baru.
2. Anda bisa mengakses aplikasi langsung melalui nama domain lokal:
   👉 **`http://myindomaret.test`** atau **`http://localhost/MyIndomaret/public`**

---

## 🔑 Kredensial Login Default (Seeder)

Anda dapat masuk ke dalam sistem menggunakan akun simulasi yang telah disediakan oleh seeder database di bawah ini:

| Peran (Role) | Username | Email | Password | Deskripsi Akses |
| :--- | :--- | :--- | :--- | :--- |
| **Admin Gudang** | `admin` | `admin@indomaret.test` | `password` | Mengelola data produk, kategori, supplier, restock barang, opname, & mutasi stok. |
| **Kasir 1** | `kasir1` | `kasir1@indomaret.test` | `password` | Mengoperasikan POS belanja harian, retur barang, & mutasi shift kasir berjalan. |
| **Kasir 2** | `kasir2` | `kasir2@indomaret.test` | `password` | Akun kasir cadangan untuk pengujian shift bergantian. |
| **Manager / Owner**| `manager` | `manager@indomaret.test` | `password` | Melihat performa analitik laba kotor harian, audit kasir, mutasi, & panel konfigurasi setting. |

---

## ⌨️ Pintasan Keyboard POS (Shortcuts)

Untuk mempercepat pelayanan transaksi di konsol kasir, gunakan pintasan keyboard berikut saat membuka halaman **POS Kasir**:

* **`F9`** : Memfokuskan kursor langsung ke kolom pencarian produk atau scan barcode.
* **`F2`** : Memfokuskan kursor langsung ke kolom input nominal pembayaran tunai pelanggan.
* **`F10`** : Melakukan checkout otomatis untuk memproses transaksi penjualan (cetak struk & potong stok).
* **`Enter`** : Menambahkan item ke keranjang atau mengkonfirmasi aksi dialog popup.

---

## ⚙️ Troubleshooting Umum

* **Aset / Tampilan Berantakan (CSS & JS tidak termuat):**
  Pastikan Anda telah menjalankan `npm run build` terlebih dahulu untuk mengompilasi aset Vite ke folder public, atau biarkan terminal tetap menjalankan `npm run dev` di latar belakang.
* **Database Connection Refused:**
  Cek kembali file `.env` Anda. Pastikan nama database `my_indomaret` sudah dibuat di MySQL, port MySQL sudah benar (biasanya `3306`), dan credential `DB_USERNAME` serta `DB_PASSWORD` sudah sesuai dengan server MySQL Anda.
* **Kamera Scanner Tidak Terbuka:**
  Aplikasi POS membutuhkan izin akses kamera browser. Jika dijalankan di localhost tanpa SSL (HTTPS), pastikan Anda membukanya menggunakan domain `http://localhost` atau `http://127.0.0.1` agar peramban mengizinkan akses kamera WebRTC.
