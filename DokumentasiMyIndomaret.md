# ANALISIS DAN PERANCANGAN SISTEM

## 4.1 Gambaran Umum Sistem

Sistem Informasi Point of Sales (POS) dan Manajemen Inventaris Minimarket "My Indomaret" merupakan sebuah platform aplikasi berbasis web terintegrasi yang dirancang khusus untuk menangani proses bisnis operasional ritel skala minimarket. Sistem ini dirancang untuk menyelesaikan berbagai kendala transaksional dan manajemen logistik secara real-time.

Secara spesifik, sistem ini dirancang untuk mengatasi permasalahan-permasalahan krusial berikut:

1. **Ketidakselarasan Stok (Stock Discrepancy):** Mengatasi perbedaan antara jumlah fisik barang di rak penyimpanan dengan catatan persediaan di database sistem melalui mekanisme modul Restock Supplier dan Stock Opname (penyesuaian stok secara manual) yang terstandardisasi.
2. **Kecurangan Kasir dan Kehilangan Kas (Cashier Fraud):** Mencegah manipulasi keuangan di laci kasir melalui pencatatan sesi kerja (Cashier Session/Shift) yang mewajibkan input kas awal (modal) dan kas akhir (perhitungan fisik) secara independen, serta secara otomatis mengalkulasi nilai selisih kas.
3. **Ketidakakuratan Laba Historis akibat Fluktuasi HPP:** Menyimpan snapshot harga beli aktual (*harga_beli_snapshot*) dan harga jual aktual (*harga_jual_snapshot*) di setiap item transaksi penjualan pada saat proses checkout. Hal ini menjamin nilai HPP (Harga Pokok Penjualan) historis dan laba kotor tetap konsisten dan akurat meskipun terjadi perubahan harga barang di masa mendatang.
4. **Bentrok Transaksi Bersamaan (Race Conditions):** Mencegah kegagalan pembentukan nomor nota (invoice) dan perhitungan sisa stok jika terdapat beberapa kasir yang melakukan checkout transaksi secara bersamaan pada waktu yang sama. Sistem mengimplementasikan teknik pembungkusan transaksi database (`DB::transaction`) dikombinasikan dengan penguncian baris barisan data (`lockForUpdate()`) pada tabel transaksi.

### Teknologi yang Digunakan

Implementasi perangkat lunak sistem ini dibangun dengan menggunakan tumpukan teknologi modern berkinerja tinggi:

- **Framework Utama:** Laravel 11 (berbasis PHP 8.2+) sebagai backend engine dengan arsitektur MVC.
- **State & UI Engine:** Livewire 3 untuk merender visual secara interaktif dan dinamis (Single Page Application feel) tanpa memerlukan reload halaman web penuh.
- **Desain Antarmuka:** Bootstrap 5 yang dimodifikasi menggunakan Vanilla CSS untuk mencerminkan palet warna identitas korporat Indomaret (biru, kuning, merah) dengan estetika semi-glassmorphism yang premium dan responsif.
- **Penyimpanan Data:** Relational Database Management System (RDBMS) MySQL.
- **Integrasi Hardware Scanner:** Library JavaScript `html5-qrcode` yang membatasi pendeteksian pada barcode 1D (seperti format EAN-13) demi optimalisasi kecepatan pencarian produk via kamera bawaan perangkat.
- **Audio Feedback:** Web Audio API (`AudioContext`) untuk mensintesis gelombang audio bunyi bip scanner secara dinamis dari sisi browser tanpa memerlukan aset file audio eksternal.

---

## 4.2 Analisis Aktor

Berdasarkan hak akses, middleware (`RoleMiddleware.php`), dan logic internal yang diimplementasikan pada source code, sistem ini memiliki 3 (tiga) aktor utama yang saling berinteraksi:

| Aktor | Deskripsi | Hak Akses |
| :--- | :--- | :--- |
| **Admin Operasional** *(Admin Gudang)* | Aktor yang bertanggung jawab atas pengelolaan persediaan barang di gudang, hubungan dengan supplier pihak ketiga, pemrosesan logistik barang masuk, dan sinkronisasi stok fisik melalui stock opname. | 1. Melakukan autentikasi (Login/Logout).<br>2. Mengelola data master kategori produk (CRUD).<br>3. Mengelola data master supplier produk (CRUD).<br>4. Mengelola data master produk (CRUD - dengan pembatasan input stok awal *read-only*).<br>5. Melakukan pencatatan restock barang masuk berdasarkan faktur supplier.<br>6. Melakukan pencatatan stock opname penyesuaian inventaris.<br>7. Melacak pergerakan mutasi stok barang (Kartu Mutasi).<br>8. Mengelola akun pengguna sistem (CRUD) namun tidak dapat menonaktifkan akun miliknya sendiri. |
| **Kasir** *(Cashier)* | Aktor yang bertugas melayani transaksi penjualan langsung dengan konsumen di area POS (Point of Sales), menangani pengembalian barang (retur), serta mempertanggungjawabkan perputaran uang di laci mesin kasir selama shift kerja berjalan. | 1. Melakukan autentikasi (Login/Logout).<br>2. Membuka shift kasir dengan menginput nominal kas awal (modal laci).<br>3. Mengoperasikan konsol POS (scan barcode manual/kamera, mengelola keranjang, input diskon global, kalkulasi kembalian).<br>4. Memproses pembayaran transaksi (Tunai, QRIS, Transfer).<br>5. Mencetak struk belanja thermal (lebar 80mm).<br>6. Memproses retur penjualan (kondisi barang bagus/rusak) dengan pembatasan 1 invoice hanya bisa diretur 1 kali.<br>7. Melihat riwayat transaksi selama shift aktif.<br>8. Menutup shift kasir dengan memasukkan perhitungan fisik kas akhir (menghasilkan selisih kas). |
| **Manager** *(Kepala Toko / Owner)* | Aktor dengan tingkat wewenang tertinggi yang memantau performa penjualan retail, menganalisis laba kotor harian/bulanan, mengaudit riwayat pergeseran shift kerja kasir, dan mengonfigurasi parameter teknis sistem POS. | 1. Melakukan autentikasi (Login/Logout).<br>2. Mengakses dashboard analisis grafis (Laba kotor, tren penjualan, notifikasi stok kritis, produk terlaris).<br>3. Memantau dan mengekspor laporan laba kotor presisi berdasarkan perhitungan snapshot HPP.<br>4. Mengaudit laporan shift kasir (memantau modal awal, uang masuk teoretis, uang fisik riil, dan mendeteksi selisih kas).<br>5. Membaca kartu mutasi stok barang secara *read-only*.<br>6. Mengelola data master pengguna sistem (CRUD) secara menyeluruh.<br>7. Mengonfigurasi parameter sistem (FPS kamera, dimensi scan box, cooldown scan, bunyi bip, dan kebijakan login username/email). |

---

## 4.3 Analisis Fitur Sistem

Modul-modul fungsionalitas di dalam sistem dikelompokkan berdasarkan batas otorisasi rute yang diatur oleh `routes/web.php` dan divalidasi oleh `RoleMiddleware`:

| Modul | Fitur | Aktor | Deskripsi Teknis Implementasi |
| :--- | :--- | :--- | :--- |
| **Autentikasi & Otorisasi** | Login | Guest (Semua) | Autentikasi ganda (Email/Username) dengan sistem pembatasan *Rate Limiter* maksimal 5 kali percobaan per menit untuk mencegah serangan brute force. |
| | Proteksi Middleware | Semua | Pengecekan status keaktifan akun (`status == 'active'`). Akun yang dinonaktifkan akan dikeluarkan otomatis dan diblokir dari rute internal. |
| | Logout | Semua | Penghapusan sesi aktif pengguna (`session()->invalidate()`) dan pembuatan ulang token CSRF (`session()->regenerateToken()`). |
| **POS (Point of Sales)** | Buka Shift | Kasir | Pencatatan sesi kasir (`cashier_sessions`) dengan status `open` sebelum konsol kasir dapat diakses sepenuhnya. |
| | Konsol Kasir (POS) | Kasir | Pemrosesan keranjang belanja secara dinamis. Mendukung barcode scanner eksternal via event key F9/F10, scan kamera WebRTC (`html5-qrcode`), serta sintesis bip Web Audio API. |
| | Checkout Transaksi | Kasir | Penyimpanan invoice menggunakan mekanisme transaksi database atomik untuk memotong stok produk dan mencatat log mutasi stok penjualan. |
| | Cetak Struk Thermal | Kasir | Pencetakan nota belanja dengan lebar layout 80mm menggunakan query CSS `@media print` untuk menonaktifkan elemen layout sidebar web. |
| | Riwayat Shift | Kasir | Halaman khusus untuk menampilkan daftar invoice yang berhasil diterbitkan oleh kasir yang bersangkutan pada sesi berjalan. |
| | Tutup Shift | Kasir | Input uang fisik akhir laci untuk mengunci sesi kasir (`status = 'closed'`) dan menghitung deviasi kas. |
| **Retur Penjualan** | Cari Invoice | Kasir | Pencarian transaksi berdasarkan nomor invoice dengan filter keamanan di mana invoice yang sudah pernah diretur tidak dapat dipilih kembali. |
| | Proses Retur | Kasir | Pengembalian item belanja. Jika kondisi barang **bagus**, stok dikembalikan ke database dan dicatat mutasi `retur_baik`. Jika kondisi barang **rusak**, stok tidak dikembalikan (dihapus sebagai kerugian) dan dicatat mutasi `retur_rusak`. |
| **Persediaan & Logistik** | CRUD Kategori | Admin Gudang | Pengelolaan entitas pengelompokan barang dagang. |
| | CRUD Supplier | Admin Gudang | Pengelolaan kontak dan alamat pemasok barang ritel. |
| | CRUD Produk | Admin Gudang | Pengelolaan detail barang. Kode SKU digenerate otomatis (`PRD-XXXX`). Stok awal dinonaktifkan (hanya bisa bertambah lewat pemesanan supplier). |
| | Restock Supplier | Admin Gudang | Modul barang masuk dengan membatasi daftar produk hanya milik supplier yang terpilih. Menambah stok fisik dan memperbarui harga beli default produk (HPP berjalan). |
| | Stock Opname | Admin Gudang | Penyesuaian stok sistem dengan stok rak fisik. Menghasilkan pencatatan selisih positif (berlebih) atau negatif (kurang) dengan mutasi jenis `stock_opname`. |
| | Kartu Mutasi Stok | Admin, Manager | Jurnal keluar masuk barang terperinci yang melacak tipe kejadian (`barang_masuk`, `penjualan`, `retur_baik`, `retur_rusak`, `stock_opname`). |
| **Manajerial & Audit** | Dashboard Analitik | Manager | Tampilan ringkasan bisnis: omzet harian, laba kotor (Omzet - HPP Snapshot), persentase margin laba, jumlah produk di bawah stok minimum, dan grafik 5 produk terlaris. |
| | Laporan Laba Kotor | Manager | Laporan keuangan yang menghitung profit bersih penjualan dengan menyelisihkan harga jual snapshot dengan harga beli snapshot. |
| | Audit Shift Kasir | Manager | Pelacakan rekam jejak kerja kasir dan pencarian indikasi ketidakjujuran kasir lewat riwayat selisih kas. |
| | Pengaturan Sistem | Manager | Panel konfigurasi parameter operasional hardware scanner dan pengaturan hak akses keamanan login. |
| **Manajemen User** | Kelola Pengguna | Admin, Manager | CRUD data akun pegawai. Proteksi sistem mencegah user menghapus atau menonaktifkan akunnya sendiri yang sedang aktif digunakan. |

---

## 4.4 Use Case Diagram

### Deskripsi Use Case Diagram

Use Case Diagram menggambarkan hubungan interaksi antara aktor (entitas di luar sistem) dengan fungsionalitas di dalam sistem "My Indomaret". Sistem membagi hak akses ke dalam tiga kategori peran (role): Admin Operasional (Admin Gudang), Kasir (Cashier), dan Manager (Kepala Toko / Owner).

Hubungan asosiasi aktor terhadap fungsionalitas sistem didefinisikan secara eksplisit menggunakan relasi relasional. Fungsionalitas tertentu saling bergantung satu sama lain menggunakan hubungan ketergantungan `<<include>>` (keharusan eksekusi proses pendukung) dan `<<extend>>` (perluasan proses bersyarat).

Secara khusus:

1. Proses **Melakukan Transaksi POS** secara mutlak menyertakan (`<<include>>`) aktivitas **Menginput Pembayaran** dan **Cetak Struk Belanja**.
2. Setiap proses penyesuaian logistik barang seperti **Menginput Restock Barang**, **Menginput Stock Opname**, dan **Memproses Retur Barang** secara sistematis menyertakan (`<<include>>`) aktivitas **Melihat Kartu Mutasi Stok** karena database diprogram secara otomatis merekam log perubahan stok ke tabel `stock_mutation_logs`.
3. Aktivitas **Melakukan Transaksi POS** diperluas (`<<extend>>`) oleh fungsionalitas **Input Diskon Global** apabila pihak kasir memasukkan nominal atau persentase potongan harga belanja.

### Daftar Use Case

Berikut adalah daftar use case yang didefinisikan dalam sistem beserta aktor yang memiliki hak otorisasi untuk menjalankannya:

| No | Use Case | Aktor |
| :--- | :--- | :--- |
| UC-01 | Melakukan Login | Admin Operasional, Kasir, Manager |
| UC-02 | Melakukan Logout | Admin Operasional, Kasir, Manager |
| UC-03 | Mengelola Kategori Produk (CRUD) | Admin Operasional |
| UC-04 | Mengelola Supplier (CRUD) | Admin Operasional |
| UC-05 | Mengelola Data Produk (CRUD) | Admin Operasional |
| UC-06 | Menginput Restock Barang | Admin Operasional |
| UC-07 | Menginput Stock Opname | Admin Operasional |
| UC-08 | Melihat Kartu Mutasi Stok | Admin Operasional, Manager |
| UC-09 | Membuka / Menutup Shift | Kasir |
| UC-10 | Melakukan Transaksi POS (Scan & Cart) | Kasir |
| UC-11 | Memproses Retur Barang | Kasir |
| UC-12 | Tampilkan Riwayat Transaksi Shift | Kasir |
| UC-13 | Memantau Dashboard Analitik | Manager |
| UC-14 | Memantau Laporan Laba Kotor | Manager |
| UC-15 | Mengaudit Laporan Shift Kasir | Manager |
| UC-16 | Mengonfigurasi Parameter Sistem | Manager |
| UC-17 | Mengelola Akun Pengguna | Admin Operasional, Manager |

### Relasi Use Case

1. **Include:**
   - **UC-10 (Melakukan Transaksi POS)** $\rightarrow$ **include** $\rightarrow$ **Menginput Pembayaran**: Proses kasir tidak dapat diselesaikan tanpa memasukkan nominal uang atau status bayar nontunai.
   - **UC-10 (Melakukan Transaksi POS)** $\rightarrow$ **include** $\rightarrow$ **Cetak Struk Belanja**: Setiap checkout sukses mewajibkan sistem merender modal visual struk untuk dicetak ke mesin printer thermal.
   - **UC-06 (Menginput Restock Barang)** $\rightarrow$ **include** $\rightarrow$ **UC-08 (Melihat Kartu Mutasi Stok)**: Penambahan stok barang dari supplier memicu pembuatan data baru kartu mutasi log stok.
   - **UC-07 (Menginput Stock Opname)** $\rightarrow$ **include** $\rightarrow$ **UC-08 (Melihat Kartu Mutasi Stok)**: Perubahan stok penyesuaian memicu pencatatan log mutasi tipe `stock_opname`.
   - **UC-11 (Memproses Retur Barang)** $\rightarrow$ **include** $\rightarrow$ **UC-08 (Melihat Kartu Mutasi Stok)**: Penerimaan barang retur memicu log mutasi tipe `retur_baik` atau `retur_rusak`.
2. **Extend:**
   - **UC-10 (Melakukan Transaksi POS)** $\leftarrow$ **extend** $\leftarrow$ **Input Diskon Global**: Kasir dapat memilih untuk memasukkan nilai diskon (nominal/persen) atau melewati langkah ini sesuai kebutuhan transaksi.
   - **UC-01 (Melakukan Login)** $\leftarrow$ **extend** $\leftarrow$ **Proteksi Rate Limiter**: Sistem memblokir upaya masuk jika pengguna salah memasukkan password sebanyak 5 kali dalam 1 menit.
   - **UC-01 (Melakukan Login)** $\leftarrow$ **extend** $\leftarrow$ **Verifikasi Keamanan Username**: Sistem menolak login berbasis username apabila konfigurasi global `allow_username_login` dinonaktifkan oleh Manager.

### PlantUML Use Case Diagram

```plantuml
@startuml
left to right direction
skinparam packageStyle rectangle
skinparam actorStyle awesome
skinparam UsecaseBackgroundColor #ffffff
skinparam UsecaseBorderColor #0055ff
skinparam ActorBorderColor #ffaa00
skinparam ActorBackgroundColor #ffffff

actor "Admin Operasional" as Admin
actor "Kasir" as Kasir
actor "Manager" as Manager

rectangle "Sistem POS My Indomaret" {
    usecase "UC-01: Melakukan Login" as UC_01
    usecase "UC-02: Melakukan Logout" as UC_02
    usecase "UC-03: Mengelola Kategori Produk (CRUD)" as UC_03
    usecase "UC-04: Mengelola Supplier (CRUD)" as UC_04
    usecase "UC-05: Mengelola Data Produk (CRUD)" as UC_05
    usecase "UC-06: Menginput Restock Barang" as UC_06
    usecase "UC-07: Menginput Stock Opname" as UC_07
    usecase "UC-08: Melihat Kartu Mutasi Stok" as UC_08
    usecase "UC-09: Membuka / Menutup Shift" as UC_09
    usecase "UC-10: Melakukan Transaksi POS (Scan & Cart)" as UC_10
    usecase "UC-11: Memproses Retur Barang" as UC_11
    usecase "UC-12: Tampilkan Riwayat Transaksi Shift" as UC_12
    usecase "UC-13: Memantau Dashboard Analitik" as UC_13
    usecase "UC-14: Memantau Laporan Laba Kotor" as UC_14
    usecase "UC-15: Mengaudit Laporan Shift Kasir" as UC_15
    usecase "UC-16: Mengonfigurasi Parameter Sistem" as UC_16
    usecase "UC-17: Mengelola Akun Pengguna" as UC_17
    
    usecase "Menginput Pembayaran" as UC_Pay
    usecase "Cetak Struk Belanja" as UC_Print
    usecase "Input Diskon Global" as UC_Discount
}

UC_10 ..> UC_Pay : <<include>>
UC_10 ..> UC_Print : <<include>>
UC_06 ..> UC_08 : <<include>>
UC_07 ..> UC_08 : <<include>>
UC_11 ..> UC_08 : <<include>>

UC_Discount ..> UC_10 : <<extend>>

Admin --> UC_01
Admin --> UC_02
Admin --> UC_03
Admin --> UC_04
Admin --> UC_05
Admin --> UC_06
Admin --> UC_07
Admin --> UC_08
Admin --> UC_17

Kasir --> UC_01
Kasir --> UC_02
Kasir --> UC_09
Kasir --> UC_10
Kasir --> UC_11
Kasir --> UC_12

Manager --> UC_01
Manager --> UC_02
Manager --> UC_13
Manager --> UC_14
Manager --> UC_15
Manager --> UC_08
Manager --> UC_17
Manager --> UC_16
@endum
```

---

---

## 4.5 Data Flow Diagram (DFD)

Data Flow Diagram (DFD) memodelkan aliran data secara logis yang mengalir masuk dan keluar dari sistem "My Indomaret". Model ini dipisahkan menjadi beberapa tingkatan abstraksi untuk memudahkan pemetaan proses bisnis.

### 4.5.1 Diagram Konteks

Diagram Konteks mendefinisikan batasan terluar sistem yang berinteraksi dengan entitas eksternal (aktor). Sistem beroperasi sebagai sebuah kesatuan proses terpusat yang menerima input data mentah dari aktor dan mentransformasikannya menjadi output informasi operasional dan finansial.

#### Entitas Eksternal

1. **Admin Operasional:** Menyediakan data logistik persediaan dan manajemen akun pengguna. Menerima status manipulasi data produk dan laporan kartu mutasi.
2. **Kasir:** Menyediakan input nominal kas awal/akhir shift, pindaian barcode barang belanjaan, nominal uang pembayaran tunai, dan detail invoice pengembalian retur. Menerima struk thermal penjualan, uang kembalian, dan struk refund uang retur.
3. **Manager:** Menyediakan konfigurasi parameter sistem, filter pencarian laporan keuangan, dan otorisasi akun. Menerima analisis keuangan grafis (dashboard), laporan laba kotor presisi, audit rekam shift kasir, dan status keamanan sistem.

#### Representasi Diagram Konteks (Mermaid)

```mermaid
graph TD
    %% Entities
    Admin([Admin Operasional])
    Kasir([Kasir])
    Manager([Manager])
    
    %% System
    S((Sistem POS & Inventaris <br/> My Indomaret))
    
    %% Admin Flows
    Admin -->|Kredensial Login, Data Kategori, <br/>Supplier, Produk, Restock, Opname, Akun User| S
    S -->|Status Data, SKU Generator, <br/>Laporan Kartu Mutasi Stok| Admin
    
    %% Kasir Flows
    Kasir -->|Kas Awal, Barcode, Pembayaran, <br/>Data Retur, Kas Akhir| S
    S -->|Status Sesi, Keranjang, Kembalian, <br/>Struk Belanja, Refund Uang| Kasir
    
    %% Manager Flows
    Manager -->|Kredensial Login, Filter Tanggal, <br/>Konfigurasi Settings, Akun User| S
    S -->|Grafik Profit, Laporan Laba Kotor, <br/>Audit Selisih Kas, Status Settings| Manager
```

---

### 4.5.2 DFD Level 0

DFD Level 0 menguraikan proses tunggal pada diagram konteks menjadi enam modul proses utama yang saling berinteraksi dengan sebelas penyimpanan data (*data store*) di database MySQL.

#### Daftar Proses Utama

1. **Proses 1.0 (Otentikasi & Otorisasi Pengguna):** Memvalidasi kredensial login, rate limiting percobaan, status keaktifan user, dan verifikasi aturan login username global.
2. **Proses 2.0 (Kelola Data Master):** Mengelola entitas dasar penunjang transaksi meliputi User, Kategori, Supplier, dan Produk ritel.
3. **Proses 3.0 (Persediaan & Logistik):** Memproses penambahan stok barang dari supplier (Restock) dan penyesuaian inventaris fisik (Stock Opname).
4. **Proses 4.0 (Pemrosesan POS Kasir):** Mengelola siklus transaksi harian dari pembukaan kas modal awal, pemindaian belanjaan, kalkulasi tagihan/kembalian, pencatatan struk penjualan, hingga tutup shift kasir.
5. **Proses 5.0 (Kelola Retur Barang):** Menangani proses pengembalian belanjaan pelanggan berdasarkan nomor faktur dengan memverifikasi kondisi kelayakan fisik barang.
6. **Proses 6.0 (Analitik Bisnis & Audit Finansial):** Mengolah data transaksi menjadi grafik tren bisnis, laporan laba kotor berjalan berdasarkan HPP snapshot, audit shift kasir, dan penyesuaian setelan parameter scanner.

#### Daftar Data Store (Penyimpanan Data)

- **DS-01 Users:** Menyimpan kredensial dan peran pegawai (`users`).
- **DS-02 Categories:** Menyimpan klasifikasi barang (`categories`).
- **DS-03 Suppliers:** Menyimpan kontak dan alamat supplier (`suppliers`).
- **DS-04 Products:** Menyimpan rincian produk ritel (`products`).
- **DS-05 Stock In:** Menyimpan transaksi masuk dari supplier (`stock_ins` dan `stock_in_items`).
- **DS-06 Stock Adjustment:** Menyimpan transaksi opname (`stock_adjustments` dan `stock_adjustment_items`).
- **DS-07 Stock Mutations:** Menyimpan log kartu mutasi persediaan (`stock_mutation_logs`).
- **DS-08 Cashier Sessions:** Menyimpan detail shift kerja kasir (`cashier_sessions`).
- **DS-09 Transactions:** Menyimpan invoice belanja (`transactions` dan `transaction_items`).
- **DS-10 Returns:** Menyimpan log retur barang belanja (`returns` dan `return_items`).
- **DS-11 Settings:** Menyimpan konfigurasi operasional POS (`settings`).

#### Representasi DFD Level 0 (Mermaid)

```mermaid
graph TD
    %% Entities
    Admin([Admin Operasional])
    Kasir([Kasir])
    Manager([Manager])

    %% Processes
    P1((1.0 <br/> Otentikasi <br/> & Otorisasi))
    P2((2.0 <br/> Kelola <br/> Data Master))
    P3((3.0 <br/> Persediaan <br/> & Logistik))
    P4((4.0 <br/> Pemrosesan <br/> POS Kasir))
    P5((5.0 <br/> Kelola <br/> Retur Barang))
    P6((6.0 <br/> Analitik <br/> & Audit))

    %% Data Stores
    D1[(DS-01 Users)]
    D2[(DS-02 Categories)]
    D3[(DS-03 Suppliers)]
    D4[(DS-04 Products)]
    D5[(DS-05 Stock In)]
    D6[(DS-06 Stock Adjustment)]
    D7[(DS-07 Stock Mutations)]
    D8[(DS-08 Cashier Sessions)]
    D9[(DS-09 Transactions)]
    D10[(DS-10 Returns)]
    D11[(DS-11 Settings)]

    %% Flow Admin
    Admin -->|Kredensial| P1
    P1 -->|Hak Akses| Admin
    Admin -->|Data Kategori, Supplier, Produk| P2
    P2 -->|Status CRUD| Admin
    Admin -->|Input Restock & Opname| P3
    P3 -->|Laporan Perubahan Stok| Admin

    %% Flow Kasir
    Kasir -->|Kredensial| P1
    P1 -->|Hak Akses| Kasir
    Kasir -->|Kas Awal & Kas Akhir| P4
    Kasir -->|Scan Barcode, Pembayaran| P4
    P4 -->|Struk, Kembalian| Kasir
    Kasir -->|Invoice, Item Retur| P5
    P5 -->|Refund, Notifikasi| Kasir

    %% Flow Manager
    Manager -->|Kredensial| P1
    P1 -->|Hak Akses| Manager
    Manager -->|Filter Tanggal, Settings| P6
    P6 -->|Laporan Laba Kotor, Audit Shift| Manager

    %% Process to Stores
    P1 <-->|Read/Write| D1
    P1 <-->|Read| D11
    P2 <-->|Write| D1
    P2 <-->|Write| D2
    P2 <-->|Write| D3
    P2 <-->|Write| D4
    P3 <-->|Write| D5
    P3 <-->|Write| D6
    P3 -->|Write| D7
    P3 <-->|Write| D4
    P4 <-->|Write| D8
    P4 <-->|Write| D9
    P4 -->|Write| D7
    P4 <-->|Write| D4
    P5 <-->|Write| D10
    P5 <-->|Write| D9
    P5 -->|Write| D7
    P5 <-->|Write| D4
    P6 <-->|Read| D9
    P6 <-->|Read| D8
    P6 <-->|Read| D7
    P6 <-->|Write| D11
```

---

### 4.5.3 DFD Level 1

Untuk menjelaskan aliran data secara lebih terperinci pada proses-proses operasional utama, berikut disajikan uraian DFD Level 1 untuk manajemen logistik, transaksi penjualan kasir, dan pengembalian barang retur.

#### 4.5.3.1 DFD Level 1 Proses 3.0 (Persediaan & Logistik)

Proses ini mendetailkan alur logistik barang masuk dari supplier dan proses stock opname fisik toko.

```mermaid
graph TD
    Admin([Admin Operasional])
    P3_1((3.1 <br/> Proses <br/> Restock Barang))
    P3_2((3.2 <br/> Proses <br/> Stock Opname))
    
    D3[(DS-03 Suppliers)]
    D4[(DS-04 Products)]
    D5[(DS-05 Stock In)]
    D6[(DS-06 Stock Adjustment)]
    D7[(DS-07 Stock Mutations)]
    
    Admin -->|Nomor Faktur & Kuantitas| P3_1
    P3_1 -->|Read Supplier| D3
    P3_1 -->|Write Stock In| D5
    P3_1 -->|Update Stok & HPP| D4
    P3_1 -->|Write Log Mutasi| D7
    
    Admin -->|Stok Fisik & Alasan| P3_2
    P3_2 -->|Read Stok Sistem| D4
    P3_2 -->|Write Opname| D6
    P3_2 -->|Update Stok Fisik| D4
    P3_2 -->|Write Log Mutasi| D7
```

#### 4.5.3.2 DFD Level 1 Proses 4.0 (Pemrosesan POS Kasir)

Proses ini menjabarkan siklus hidup transaksi penjualan langsung di kasir dari inisialisasi awal shift hingga kalkulasi selisih laci kasir di akhir kerja shift.

```mermaid
graph TD
    Kasir([Kasir])
    P4_1((4.1 <br/> Buka Shift))
    P4_2((4.2 <br/> Transaksi Cart <br/> & Scan))
    P4_3((4.3 <br/> Checkout & <br/> Pembayaran))
    P4_4((4.4 <br/> Tutup Shift))
    
    D4[(DS-04 Products)]
    D7[(DS-07 Stock Mutations)]
    D8[(DS-08 Cashier Sessions)]
    D9[(DS-09 Transactions)]
    
    Kasir -->|Kas Awal| P4_1
    P4_1 -->|Create Session open| D8
    
    Kasir -->|Scan Barcode| P4_2
    P4_2 -->|Read Product| D4
    P4_2 -->|Update Cart| P4_2
    
    Kasir -->|Pilih Bayar & Checkout| P4_3
    P4_3 -->|Read Session open| D8
    P4_3 -->|Write Transaction| D9
    P4_3 -->|Decrease Stok| D4
    P4_3 -->|Write Log Mutasi| D7
    P4_3 -->|Tampilkan Struk| Kasir
    
    Kasir -->|Kas Akhir| P4_4
    P4_4 -->|Read Transactions| D9
    P4_4 -->|Calculate Selisih| P4_4
    P4_4 -->|Update Session closed| D8
```

#### 4.5.3.3 DFD Level 1 Proses 5.0 (Kelola Retur Barang)

Proses ini merinci alur validasi retur barang dari pelanggan dengan pengamanan pencegahan transaksi ganda.

```mermaid
graph TD
    Kasir([Kasir])
    P5_1((5.1 <br/> Cari Invoice))
    P5_2((5.2 <br/> Validasi Item <br/> & Kuantitas))
    P5_3((5.3 <br/> Proses Refund <br/> & Mutasi Stok))
    
    D4[(DS-04 Products)]
    D7[(DS-07 Stock Mutations)]
    D9[(DS-09 Transactions)]
    D10[(DS-10 Returns)]
    
    Kasir -->|Nomor Invoice| P5_1
    P5_1 -->|Read Invoice| D9
    P5_1 -->|Verifikasi Retur| P5_1
    
    Kasir -->|Item & Qty Retur| P5_2
    P5_2 -->|Read Item Qty| D9
    P5_2 -->|Validasi Batas Qty| P5_2
    
    Kasir -->|Kondisi & Alasan| P5_3
    P5_3 -->|Write Return| D10
    P5_3 -->|Jika Bagus: Add Stok| D4
    P5_3 -->|Jika Rusak: Stok Tetap| D4
    P5_3 -->|Write Log Mutasi| D7
    P5_3 -->|Info Refund Uang| Kasir
```

---

---

## 4.6 Activity Diagram

Activity Diagram memodelkan alur kerja sistem (workflow) secara sekuensial yang terjadi di dalam berbagai fitur utama sistem "My Indomaret" berdasarkan implementasi kode sumber secara nyata.

### 4.6.1 Fitur: Melakukan Login

#### 4.6.1.1 Deskripsi Aktivitas

Aktivitas login mengamankan akses sistem dengan otentikasi kredensial (email/username dan password) terenkripsi, verifikasi status keaktifan akun, pencegahan brute force menggunakan Rate Limiter (maksimal 5 kali percobaan gagal per menit), serta pengecekan perizinan login username di tabel settings.

#### 4.6.1.2 Alur Aktivitas

1. Start
2. Pengguna mengakses halaman login `/login`.
3. Sistem merender form login.
4. Pengguna memasukkan Email/Username dan Password.
5. Sistem memeriksa limitasi rate limiter (apakah kesalahan < 5 kali?).
6. Decision: Jika tidak (kesalahan >= 5), sistem menampilkan error lockout dan menghentikan aktivitas (End). Jika ya, lanjut.
7. Sistem mendeteksi jenis input login:
   - Decision: Jika pengguna menginput Username, sistem memeriksa status setting `allow_username_login`. Jika dinonaktifkan (`false`), tampilkan pesan error login username diblokir, lanjut ke End. Jika diizinkan (`true`), lanjut.
   - Jika pengguna menginput Email, lanjut.
8. Sistem melakukan verifikasi kredensial menggunakan fungsi `Auth::attempt()`.
9. Decision: Apakah kredensial cocok? Jika tidak, hit rate limiter, tampilkan error kredensial salah, lanjut ke End. Jika ya, lanjut.
10. Sistem memeriksa status keaktifan akun user (`status`):
    - Decision: Jika tidak aktif (`status == 'inactive'`), sistem melakukan logout paksa, menampilkan pesan kesalahan, lanjut ke End.
    - Jika aktif (`status == 'active'`), lanjut.
11. Sistem menghapus riwayat rate limiter, meregenerasi sesi (`session()->regenerate()`), dan me-redirect user ke halaman dashboard perannya (Admin ke `/admin/dashboard`, Kasir ke `/pos/console`, Manager ke `/manager/dashboard`).
12. End

#### 4.6.1.3 PlantUML Activity Diagram

```plantuml
@startuml
start
:Membuka Halaman Login;
:Menampilkan Form Login;
:Menginput Email/Username & Password;
if (Jumlah Percobaan Gagal < 5?) then (Ya)
    if (Input berupa Username?) then (Ya)
        :Cek Setting allow_username_login;
        if (Diizinkan?) then (Ya)
            :Verifikasi Kredensial di Database;
        else (Tidak)
            :Tampilkan Error "Username login dinonaktifkan";
            stop
        endif
    else (Tidak / Email)
        :Verifikasi Kredensial di Database;
    endif
    
    if (Kredensial Cocok?) then (Ya)
        :Cek Status Keaktifan Akun;
        if (Status == active?) then (Ya)
            :Clear Rate Limiter;
            :Regenerasi Sesi Login;
            :Redirect ke Dashboard sesuai Role;
            stop
        else (Tidak / inactive)
            :Tampilkan Error "Akun dinonaktifkan";
            :Logout Sesi;
            stop
        endif
    else (Tidak)
        :Hit Rate Limiter;
        :Tampilkan Error "Kredensial Salah";
        stop
    endif
else (Tidak)
    :Tampilkan Error "Terlalu Banyak Percobaan";
    stop
endif
@endum
```

---

### 4.6.2 Fitur: Input Restock Barang

#### 4.6.2.1 Deskripsi Aktivitas

Aktivitas pencatatan barang masuk dari supplier untuk memperbarui stok barang dagang toko dan memperbarui harga beli (HPP berjalan). Sistem secara dinamis membatasi pemilihan produk hanya untuk produk yang disuplai oleh supplier terpilih.

#### 4.6.2.2 Alur Aktivitas

1. Start
2. Admin membuka halaman Restock Supplier.
3. Sistem menampilkan form restock dan memuat daftar supplier.
4. Admin menginput nomor faktur supplier dan memilih supplier dari dropdown.
5. Sistem secara otomatis menyaring daftar produk; hanya menampilkan produk yang dipasok oleh supplier terpilih.
6. Admin memilih produk, mengisi kuantitas pemesanan, mengisi harga beli aktual, dan mengklik "Tambah Item".
7. Sistem memasukkan barang ke daftar belanja restock sementara.
8. Decision: Apakah Admin ingin menambahkan item lain? Jika ya, ulangi langkah 6. Jika tidak, lanjut.
9. Admin mengklik tombol "Simpan Restock".
10. Sistem memulai DB Transaction.
11. Sistem menyimpan record pada tabel `stock_ins` dan `stock_in_items`.
12. Sistem mengambil stok lama produk, menjumlahkannya dengan kuantitas restock, memperbarui nilai kolom `stok` di `products`.
13. Sistem memperbarui kolom `harga_beli` produk dengan harga beli aktual terbaru.
14. Sistem mencatat kartu mutasi tipe `barang_masuk` pada `stock_mutation_logs`.
15. Sistem melakukan commit transaction, mengosongkan keranjang restock, dan menampilkan notifikasi sukses.
16. End

#### 4.6.2.3 PlantUML Activity Diagram

```plantuml
@startuml
start
:Membuka Halaman Restock;
:Memilih Supplier & Input Nomor Faktur;
:Sistem Filter Produk Berdasarkan Supplier Terpilih;
repeat
    :Memilih Produk, Input Qty & Harga Beli Aktual;
    :Klik "Tambah Item";
    :Sistem Memasukkan ke Daftar Restock Sementara;
backward:Sesuaikan Item;
repeat while (Tambah item lain?) is (Ya) not (Tidak)
:Klik "Simpan Restock";
:Memulai DB Transaction;
:Insert Data ke stock_ins & stock_in_items;
:Update Stok Produk (Stok Lama + Qty);
:Update Harga Beli Produk (HPP Berjalan);
:Insert Log ke stock_mutation_logs (barang_masuk);
:Commit Transaction;
:Kosongkan Form & Tampilkan Banner Sukses;
stop
@endum
```

---

### 4.6.3 Fitur: Input Stock Opname

#### 4.6.3.1 Deskripsi Aktivitas

Aktivitas pencocokan jumlah persediaan barang berjalan di sistem dengan jumlah fisik aktual di rak toko untuk mendeteksi deviasi (selisih) stok secara resmi.

#### 4.6.3.2 Alur Aktivitas

1. Start
2. Admin membuka halaman Stock Opname.
3. Sistem menampilkan form opname produk.
4. Admin memilih produk yang akan disesuaikan.
5. Sistem menampilkan jumlah stok berjalan di komputer (`stok_sistem`).
6. Admin menginput kuantitas fisik riil rak toko (`stok_fisik`) dan menuliskan alasan selisih.
7. Sistem mengalkulasi selisih secara otomatis (`selisih = stok_fisik - stok_sistem`).
8. Admin menekan tombol "Kirim Opname".
9. Sistem memulai DB Transaction.
10. Sistem menyimpan record ke tabel `stock_adjustments` dan `stock_adjustment_items`.
11. Sistem meng-update kolom `stok` produk di database menjadi senilai `stok_fisik`.
12. Sistem mencatat log mutasi stok tipe `stock_opname` dengan kuantitas sebesar `selisih` pada tabel `stock_mutation_logs`.
13. Sistem melakukan commit transaction, menampilkan pesan sukses, dan mereset form.
14. End

#### 4.6.3.3 PlantUML Activity Diagram

```plantuml
@startuml
start
:Membuka Halaman Stock Opname;
:Memilih Produk;
:Sistem Menampilkan stok_sistem;
:Menginput stok_fisik & Alasan Penyesuaian;
:Sistem Kalkulasi Selisih (stok_fisik - stok_sistem);
:Klik "Kirim Opname";
:Memulai DB Transaction;
:Insert Data ke stock_adjustments & stock_adjustment_items;
:Update Stok Produk = stok_fisik di database;
:Insert Log ke stock_mutation_logs (stock_opname, jumlah = selisih);
:Commit Transaction;
:Tampilkan Banner Sukses & Reset Form;
stop
@endum
```

---

### 4.6.4 Fitur: Transaksi POS Checkout

#### 4.6.4.1 Deskripsi Aktivitas

Aktivitas pemrosesan transaksi belanja konsumen langsung di kasir (Point of Sales) dengan integrasi barcode scanner, penanganan shortcut keyboard, dan pengamanan transaksi database dari race condition.

#### 4.6.4.2 Alur Aktivitas

1. Start
2. Kasir memindai barcode produk belanjaan atau mengetik nama produk di kolom pencarian.
3. Sistem memverifikasi stok produk di database:
   - Decision: Apakah stok produk > 0? Jika tidak, sistem menampilkan pesan error stok habis dan kembali ke pemindaian. Jika ya, lanjut.
4. Sistem menambahkan item produk ke keranjang belanja (`pos_cart`), memperbarui subtotal, dan browser mensintesis bunyi audio bip scanner.
5. Decision: Apakah proses pemindaian item belanja selesai? Jika tidak, ulangi langkah 2. Jika ya, lanjut.
6. Kasir memasukkan nilai diskon global (opsional), memilih metode pembayaran (Tunai, QRIS, atau Transfer), dan menginput uang bayar dari pelanggan.
7. Sistem menghitung total belanja bersih dan nominal kembalian.
8. Kasir menekan tombol kirim checkout (Shortcut F10).
9. Decision: Apakah nominal uang bayar cukup (uang bayar >= total belanja bersih)? Jika tidak, sistem menampilkan error uang kurang dan kembali ke penginputan pembayaran. Jika ya, lanjut.
10. Sistem memulai DB Transaction.
11. Sistem mencari nomor urutan nota belanja hari ini dengan pessimistic locking (`lockForUpdate()`) untuk mencegah race condition.
12. Sistem menyimpan invoice belanja ke tabel `transactions` dan detail item belanja ke tabel `transaction_items` (snapshot harga beli dan jual).
13. Sistem mengurangi sisa stok produk pada tabel `products` dan menulis mutasi tipe `penjualan` ke tabel `stock_mutation_logs`.
14. Sistem melakukan commit transaction, membersihkan keranjang belanja, dan menampilkan modal struk.
15. Kasir mencetak struk thermal belanja pelanggan.
16. End

#### 4.6.4.3 PlantUML Activity Diagram

```plantuml
@startuml
start
repeat
    :Pindai Barcode / Cari Produk;
    if (Stok Produk > 0?) then (Ya)
        :Tambah Produk ke Keranjang;
        :Sintesis Suara Bip (Scanner Success);
        :Update Subtotal Belanja;
    else (Tidak)
        :Tampilkan Pesan Stok Habis;
    endif
backward:Lanjut Scan;
repeat while (Selesai Scan?) is (Tidak) not (Ya)
:Masukkan Diskon & Pilih Metode Pembayaran;
:Input Nominal Bayar Pelanggan;
if (Uang Pembayaran >= Total Tagihan?) then (Ya)
    :Klik Checkout (F10);
    :Memulai DB Transaction;
    :Lock Urutan Invoice Hari ini (lockForUpdate);
    :Insert Data ke transactions & transaction_items;
    :Update Potong Stok Produk di database;
    :Insert Log ke stock_mutation_logs (penjualan);
    :Commit Transaction;
    :Clear Keranjang Belanja;
    :Tampilkan Modal Cetak Struk;
    :Cetak Struk Thermal;
    stop
else (Tidak)
    :Tampilkan Pesan Uang Kurang;
    stop
endif
@endum
```

---

### 4.6.5 Fitur: Memproses Retur Barang

#### 4.6.5.1 Deskripsi Aktivitas

Aktivitas pencatatan pengembalian barang dagangan dari pelanggan berdasarkan nomor invoice dengan membedakan penambahan stok toko berdasarkan kondisi fisik barang.

#### 4.6.5.2 Alur Aktivitas

1. Start
2. Kasir memasukkan nomor invoice penjualan pelanggan pada form retur.
3. Sistem memverifikasi invoice di database:
   - Decision: Apakah invoice valid dan belum pernah diproses retur sebelumnya? Jika tidak, tampilkan error invoice tidak valid/telah diretur dan menghentikan proses. Jika ya, lanjut.
4. Sistem menampilkan daftar item pembelian produk dari invoice tersebut.
5. Kasir memilih item produk, menginput kuantitas retur, dan menentukan kondisi fisik barang (Bagus atau Rusak).
6. Decision: Apakah kuantitas retur valid (qty retur <= qty pembelian awal)? Jika tidak, tampilkan error qty berlebih dan kembali ke pemilihan item. Jika ya, lanjut.
7. Sistem memasukkan item retur ke daftar retur sementara.
8. Decision: Apakah kasir ingin menambahkan item retur lain? Jika ya, ulangi langkah 5. Jika tidak, lanjut.
9. Kasir memasukkan alasan retur secara tertulis dan menekan tombol kirim.
10. Sistem memulai DB Transaction.
11. Sistem menyimpan transaksi retur pada tabel `returns` dan `return_items`, serta menghitung jumlah nominal refund.
12. Sistem mengevaluasi kondisi fisik barang untuk setiap item retur:
    - Decision: Apakah kondisi barang Bagus?
      - Jika ya, sistem menambah stok produk di tabel `products` dan menulis log mutasi tipe `retur_baik` pada tabel `stock_mutation_logs`.
      - Jika tidak (kondisi Rusak), sistem membiarkan stok produk tetap (tidak menambah stok toko) dan menulis log mutasi tipe `retur_rusak` pada tabel `stock_mutation_logs`.
13. Sistem melakukan commit transaction, merender nominal refund uang, dan menampilkan pesan sukses.
14. End

#### 4.6.5.3 PlantUML Activity Diagram

```plantuml
@startuml
start
:Input Nomor Invoice Penjualan;
:Verifikasi Invoice;
if (Invoice Ditemukan & Belum Pernah Diretur?) then (Ya)
    :Tampilkan Daftar Item Pembelian;
    repeat
        :Pilih Item, Input Qty Retur & Kondisi (Bagus/Rusak);
        if (Qty Retur <= Qty Beli Awal?) then (Ya)
            :Tambahkan ke Daftar Retur Sementara;
        else (Tidak)
            :Tampilkan Error Qty Berlebih;
        endif
    repeat while (Tambah Item Retur Lain?) is (Ya) not (Tidak)
    :Input Alasan Retur & Klik "Proses Retur";
    :Memulai DB Transaction;
    :Insert Data ke returns & return_items;
    if (Kondisi Barang == Bagus?) then (Ya)
        :Update Tambah Stok Produk (Stok Lama + Qty);
        :Insert Log ke stock_mutation_logs (retur_baik);
    else (Tidak / Rusak)
        :Stok Produk Tetap (Tidak Bertambah);
        :Insert Log ke stock_mutation_logs (retur_rusak);
    endif
    :Commit Transaction;
    :Tampilkan Notifikasi Sukses & Info Nominal Refund;
    stop
else (Tidak)
    :Tampilkan Error Invoice Tidak Valid / Sudah Pernah Diretur;
    stop
endif
@endum
```

---

## 4.7 Sequence Diagram

Sequence Diagram menggambarkan kolaborasi pesan dinamis (message calls) secara kronologis antar objek di dalam sistem untuk mengeksekusi proses bisnis utama.

### 4.7.1 Proses: Melakukan Login

#### 4.7.1.1 Objek yang Terlibat

- **Actor:** User (Pegawai)
- **Boundary:** `LoginView` (Form Login UI Blade)
- **Controller:** `LoginController` (Livewire Component)
- **Model:** `SettingModel` (Setting Eloquent Model)
- **Model:** `UserModel` (User Eloquent Model)
- **Database:** MySQL Database

#### 4.7.1.2 Alur Interaksi

1. User mengakses halaman login di peramban. `LoginView` menampilkan form input.
2. User menginput kredensial login (Email/Username) dan Password, lalu menekan tombol login.
3. `LoginView` mengirim data input dan memicu metode `authenticate()` pada `LoginController`.
4. `LoginController` memvalidasi kelayakan format input dan mengecek counter rate limiter.
5. Jika format input berupa username, `LoginController` memanggil fungsi static `SettingModel::get('allow_username_login')`.
6. `SettingModel` melakukan query pencarian key ke `Database`.
7. `Database` mengembalikan nilai setting ke `SettingModel`.
8. `SettingModel` meneruskan nilai boolean ke `LoginController`. Jika dinonaktifkan, `LoginController` menghentikan proses dan mengirim error ke `LoginView`.
9. `LoginController` memanggil `Auth::attempt()` untuk memverifikasi kredensial ke `Database`.
10. `Database` mencocokkan password terenkripsi dan mengembalikan hasil status otentikasi.
11. Jika sukses, `LoginController` memanggil metode `isActive()` pada model `UserModel` untuk mengecek status pegawai.
12. `UserModel` memverifikasi status dari `Database` dan mengembalikan nilai boolean ke `LoginController`.
13. Jika status aktif, `LoginController` meregenerasi ID sesi, menghapus rate limiter, dan mengalihkan user ke dashboard masing-masing. Jika status nonaktif, `LoginController` memanggil `Auth::logout()` dan mengembalikan error akun dinonaktifkan ke `LoginView`.

#### 4.7.1.3 PlantUML Sequence Diagram

```plantuml
@startuml
autonumber
actor User
boundary LoginView as "Login.blade.php"
control LoginController as "Login.php (Livewire)"
entity SettingModel as "Setting (Model)"
entity UserModel as "User (Model)"
database Database as "MySQL"

User -> LoginView : Akses Halaman Login
LoginView --> User : Tampilkan Form Login
User -> LoginView : Input Login (Email/Username) & Password
LoginView -> LoginController : authenticate()

alt Rate Limiter Block
    LoginController -> LoginController : Check Rate Limiter
    LoginController --> User : Error "Terlalu banyak percobaan"
else Rate Limiter Aman
    alt Input == Username
        LoginController -> SettingModel : get('allow_username_login')
        SettingModel -> Database : Query setting key
        Database --> SettingModel : return value
        SettingModel --> LoginController : return boolean
        alt Username login disabled
            LoginController --> User : Error "Login username dinonaktifkan"
        end
    end
    
    LoginController -> Database : Auth::attempt()
    Database --> LoginController : return authentication status
    
    alt Otentikasi Sukses
        LoginController -> UserModel : isActive()
        UserModel --> LoginController : return status keaktifan (bool)
        alt Akun Aktif
            LoginController -> LoginController : session()->regenerate()
            LoginController --> User : Redirect ke Dashboard per Role
        else Akun Nonaktif
            LoginController -> LoginController : Auth::logout()
            LoginController --> User : Error "Akun telah dinonaktifkan"
        end
    else Otentikasi Gagal
        LoginController -> LoginController : increment rate limiter
        LoginController --> User : Error "Kredensial salah"
    end
end
@endum
```

---

### 4.7.2 Proses: Input Restock Barang

#### 4.7.2.1 Objek yang Terlibat

- **Actor:** Admin Operasional
- **Boundary:** `RestockView` (Restock UI Blade)
- **Controller:** `RestockController` (Livewire Component)
- **Model:** `StockIn` (StockIn Eloquent Model)
- **Model:** `StockInItem` (StockInItem Eloquent Model)
- **Model:** `Product` (Product Eloquent Model)
- **Model:** `StockMutationLog` (StockMutationLog Eloquent Model)
- **Database:** MySQL Database

#### 4.7.2.2 Alur Interaksi

1. Admin memilih supplier di `RestockView`.
2. `RestockView` mengirim event updated ke `RestockController`.
3. `RestockController` meminta model `Product` menyaring daftar produk berdasarkan `supplier_id`.
4. Model `Product` melakukan query saring ke `Database`.
5. `Database` mengembalikan daftar produk terfilter ke `Product`.
6. Model `Product` mengembalikan data ke `RestockController` untuk ditampilkan di `RestockView`.
7. Admin menginput nomor faktur, item barang, qty, dan harga beli aktual, lalu menekan tombol "Simpan Restock".
8. `RestockController` memicu metode `submit()` dan membuka database transaction.
9. `RestockController` meminta model `StockIn` membuat data master restock.
10. Model `StockIn` menyimpan data ke `Database` dan mengembalikan ID restock.
11. Untuk setiap item restock, `RestockController` meminta model `StockInItem` menyimpan detail barang masuk ke `Database`.
12. `RestockController` memanggil model `Product` untuk menemukan detail barang. Model `Product` mengambil data dari `Database` dan mengembalikannya.
13. `RestockController` memerintahkan model `Product` menambah stok produk dan memperbarui harga beli default. Model `Product` menyimpan perubahan ke `Database`.
14. `RestockController` meminta model `StockMutationLog` menulis kartu mutasi persediaan.
15. Model `StockMutationLog` menyimpan log mutasi tipe `barang_masuk` ke `Database`.
16. `RestockController` menutup transaksi (commit), mengosongkan form, dan mengirim flash message sukses ke `RestockView`.

#### 4.7.2.3 PlantUML Sequence Diagram

```plantuml
@startuml
autonumber
actor Admin as "Admin Operasional"
boundary RestockView as "restock.blade.php"
control RestockController as "Restock.php (Livewire)"
entity StockIn as "StockIn (Model)"
entity StockInItem as "StockInItem (Model)"
entity Product as "Product (Model)"
entity StockMutationLog as "StockMutationLog (Model)"
database Database as "MySQL"

Admin -> RestockView : Pilih Supplier
RestockView -> RestockController : updatedSupplierId()
RestockController -> Product : where('supplier_id', $id)->get()
Product -> Database : Query produk supplier
Database --> Product : return array
Product --> RestockController : return products
RestockController --> RestockView : Tampilkan produk terfilter

Admin -> RestockView : Klik "Simpan Restock" (Faktur, Items)
RestockView -> RestockController : submit()

Note over RestockController, Database: Memulai DB::transaction()
RestockController -> StockIn : create([faktur, supplier_id, user_id, total])
StockIn -> Database : Insert stock_ins record
Database --> StockIn : return stock_in_id

loop Untuk setiap Item Restock
    RestockController -> StockInItem : create([stock_in_id, product_id, quantity, harga])
    StockInItem -> Database : Insert stock_in_items record
    
    RestockController -> Product : find(product_id)
    Product -> Database : Query product
    Database --> Product : return product data
    
    RestockController -> Product : update([stok, harga_beli])
    Product -> Database : Update products table
    
    RestockController -> StockMutationLog : create([product_id, stok_awal, jumlah_perubahan, stok_akhir, tipe_kejadian])
    StockMutationLog -> Database : Insert stock_mutation_logs (barang_masuk)
end

Note over RestockController, Database: Commit Transaction
RestockController --> RestockView : flash("success", "Restock berhasil")
RestockView --> Admin : Tampilkan notifikasi sukses
@endum
```

---

### 4.7.3 Proses: Transaksi POS Checkout

#### 4.7.3.1 Objek yang Terlibat

- **Actor:** Kasir
- **Boundary:** `PosView` (POS Console UI Blade)
- **Controller:** `PosController` (Livewire POS Component)
- **Model:** `Transaction` (Transaction Eloquent Model)
- **Model:** `TransactionItem` (TransactionItem Eloquent Model)
- **Model:** `Product` (Product Eloquent Model)
- **Model:** `StockMutationLog` (StockMutationLog Eloquent Model)
- **Database:** MySQL Database

#### 4.7.3.2 Alur Interaksi

1. Kasir menekan tombol bayar / F10 di `PosView`.
2. `PosView` memicu metode `checkout()` pada `PosController`.
3. `PosController` melakukan pengecekan validitas keranjang dan status shift aktif kasir.
4. `PosController` memulai database transaction (`DB::transaction`).
5. `PosController` melakukan query nomor urut transaksi hari ini dengan query pessimistic locking (`lockForUpdate()`) ke `Database` untuk mencegah race condition.
6. `Database` mengunci baris data transaksi hari ini dan mengembalikan nomor urut invoice baru.
7. `PosController` memerintahkan model `Transaction` menyimpan data nota belanja baru ke `Database`.
8. Untuk setiap item belanja di keranjang, `PosController` meminta model `TransactionItem` menyimpan detail item belanja (snapshot harga beli & jual) ke `Database`.
9. `PosController` memanggil model `Product` untuk mengambil data produk dari `Database`.
10. `PosController` memerintahkan model `Product` mengurangi persediaan barang di toko. Model `Product` menyimpan perubahan stok ke `Database`.
11. `PosController` meminta model `StockMutationLog` menulis log mutasi persediaan penjualan.
12. Model `StockMutationLog` menyimpan log mutasi tipe `penjualan` ke `Database`.
13. `PosController` menghapus data belanjaan dari session keranjang, melakukan commit transaction database, dan mengirim status sukses serta instruksi render struk thermal ke `PosView`.

#### 4.7.3.3 PlantUML Sequence Diagram

```plantuml
@startuml
autonumber
actor Kasir
boundary PosView as "pos-console.blade.php"
control PosController as "PosConsole.php (Livewire)"
entity Transaction as "Transaction (Model)"
entity TransactionItem as "TransactionItem (Model)"
entity Product as "Product (Model)"
entity StockMutationLog as "StockMutationLog (Model)"
database Database as "MySQL"

Kasir -> PosView : Klik Tombol Selesaikan / F10
PosView -> PosController : checkout()

Note over PosController, Database: Memulai DB::transaction()

PosController -> Database : Query transactions where invoice today (lockForUpdate)
Database --> PosController : return urutan invoice terkunci (maxTodayInvoice)

PosController -> Transaction : create([session_id, user_id, invoice_number, subtotal, diskon, total_bayar, nominal_bayar, kembalian, metode])
Transaction -> Database : Insert transactions record
Database --> Transaction : return transaction_id

loop Untuk setiap Item di Cart
    PosController -> TransactionItem : create([transaction_id, product_id, harga_beli_snapshot, harga_jual_snapshot, quantity, subtotal])
    TransactionItem -> Database : Insert transaction_items record
    
    PosController -> Product : find(product_id)
    Product -> Database : Query product data
    Database --> Product : return product object
    
    PosController -> Product : update([stok = stok_akhir])
    Product -> Database : Update products table (Potong Stok)
    
    PosController -> StockMutationLog : create([product_id, stok_awal, jumlah_perubahan = -qty, stok_akhir, tipe_kejadian = 'penjualan'])
    StockMutationLog -> Database : Insert stock_mutation_logs record
end

Note over PosController, Database: Commit Transaction
PosController -> PosController : session()->forget('pos_cart')
PosController --> PosView : Tampilkan modal receipt (showReceiptModal = true)
PosView --> Kasir : Renders receipt & print dialog
@endum
```

---

### 4.7.4 Proses: Memproses Retur Barang

#### 4.7.4.1 Objek yang Terlibat

- **Actor:** Kasir
- **Boundary:** `ReturnsView` (Returns UI Blade)
- **Controller:** `ReturnsController` (Livewire Component)
- **Model:** `ReturnPenjualan` (Return master Model)
- **Model:** `ReturnItem` (Return item Model)
- **Model:** `Product` (Product Model)
- **Model:** `StockMutationLog` (Mutation Model)
- **Database:** MySQL Database

#### 4.7.4.2 Alur Interaksi

1. Kasir memasukkan nomor invoice di `ReturnsView` dan mengklik Cari.
2. `ReturnsView` memicu metode `searchInvoice()` pada `ReturnsController`.
3. `ReturnsController` melakukan query ke `Database` untuk memverifikasi invoice dan mengecek apakah transaksi tersebut sudah pernah diretur sebelumnya.
4. `Database` mengembalikan data transaksi belanja pelanggan.
5. `ReturnsController` merender data barang belanjaan ke `ReturnsView`.
6. Kasir memilih item produk, menginput kuantitas retur, kondisi barang, alasan retur, lalu mengklik "Proses Retur".
7. `ReturnsView` memicu metode `submit()` pada `ReturnsController`.
8. `ReturnsController` memulai database transaction.
9. `ReturnsController` meminta model `ReturnPenjualan` membuat data master retur. Model `ReturnPenjualan` menyimpan data ke `Database` dan mengembalikan ID retur.
10. Untuk setiap item retur, `ReturnsController` meminta model `ReturnItem` menyimpan data detail item retur ke `Database`.
11. `ReturnsController` meminta model `Product` mencari data persediaan barang dari `Database`.
12. `ReturnsController` mengevaluasi kondisi barang:
    - Jika kondisi **Bagus**: `ReturnsController` memerintahkan model `Product` menambah stok di `Database`. Kemudian meminta model `StockMutationLog` menulis log mutasi tipe `retur_baik` ke `Database`.
    - Jika kondisi **Rusak**: `ReturnsController` membiarkan stok produk tetap. Kemudian meminta model `StockMutationLog` menulis log mutasi tipe `retur_rusak` ke `Database`.
13. `ReturnsController` melakukan commit transaction, mengembalikan flash banner sukses refund beserta nominal uang refund ke `ReturnsView` untuk diserahkan ke pelanggan.

#### 4.7.4.3 PlantUML Sequence Diagram

```plantuml
@startuml
autonumber
actor Kasir
boundary ReturnsView as "returns.blade.php"
control ReturnsController as "Returns.php (Livewire)"
entity ReturnPenjualan as "ReturnPenjualan (Model)"
entity ReturnItem as "ReturnItem (Model)"
entity Product as "Product (Model)"
entity StockMutationLog as "StockMutationLog (Model)"
database Database as "MySQL"

Kasir -> ReturnsView : Input invoice & Klik Cari
ReturnsView -> ReturnsController : searchInvoice()
ReturnsController -> Database : Query transaction & check returns exists
Database --> ReturnsController : return transaction data
ReturnsController --> ReturnsView : Tampilkan daftar item belanja

Kasir -> ReturnsView : Pilih Item, Qty, Kondisi & Klik "Proses Retur"
ReturnsView -> ReturnsController : submit()

Note over ReturnsController, Database: Memulai DB::transaction()
ReturnsController -> ReturnPenjualan : create([transaction_id, user_id, tanggal_retur, alasan, total_refund])
ReturnPenjualan -> Database : Insert returns record
Database --> ReturnPenjualan : return return_id

loop Untuk setiap Item Retur
    ReturnsController -> ReturnItem : create([return_id, product_id, quantity, kondisi_barang])
    ReturnItem -> Database : Insert return_items record
    
    ReturnsController -> Product : find(product_id)
    Product -> Database : Query product
    Database --> Product : return product object
    
    alt Kondisi == 'bagus' (Stok Kembali)
        ReturnsController -> Product : update([stok = stok_awal + qty])
        Product -> Database : Update products table (Tambah Stok)
        ReturnsController -> StockMutationLog : create([product_id, stok_awal, jumlah_perubahan = qty, stok_akhir, tipe_kejadian = 'retur_baik'])
        StockMutationLog -> Database : Insert stock_mutation_logs record
    else Kondisi == 'rusak' (Stok Tetap)
        ReturnsController -> StockMutationLog : create([product_id, stok_awal, jumlah_perubahan = 0, stok_akhir = stok_awal, tipe_kejadian = 'retur_rusak'])
        StockMutationLog -> Database : Insert stock_mutation_logs record
    end
end

Note over ReturnsController, Database: Commit Transaction
ReturnsController --> ReturnsView : flash("success", "Retur berhasil") dengan info nominal refund
ReturnsView --> Kasir : Tampilkan banner refund sukses
@endum
```

---

---

## 4.8 Class Diagram

Class Diagram menggambarkan struktur statis sistem dengan memetakan kelas-kelas model Eloquent ORM di Laravel, atribut-atributnya (yang merepresentasikan kolom tabel MySQL), metode logika bisnis, serta hubungan relasi antarkelas.

### 4.8.1 Daftar Class

#### 1. Class User

- **Attribute:**
  - `id: int` (PK)
  - `email: string`
  - `username: string`
  - `password: string`
  - `role: string` (admin/kasir/manager)
  - `status: string` (active/inactive)
  - `email_verified_at: datetime` (nullable)
  - `remember_token: string`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `isAdmin(): bool`
  - `isKasir(): bool`
  - `isManager(): bool`
  - `isActive(): bool`
  - `transactions(): HasMany`
  - `cashierSessions(): HasMany`
  - `stockIns(): HasMany`
  - `stockAdjustments(): HasMany`
  - `returns(): HasMany`
  - `stockMutationLogs(): HasMany`

#### 2. Class Category

- **Attribute:**
  - `id: int` (PK)
  - `name: string`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `products(): HasMany`

#### 3. Class Supplier

- **Attribute:**
  - `id: int` (PK)
  - `name: string`
  - `kontak_person: string`
  - `telepon: string`
  - `alamat: string`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `products(): HasMany`

#### 4. Class Product

- **Attribute:**
  - `id: int` (PK)
  - `category_id: int` (FK)
  - `supplier_id: int` (FK, nullable)
  - `barcode: string` (unique, nullable)
  - `sku: string` (unique)
  - `name: string`
  - `description: string` (nullable)
  - `harga_beli: decimal(12,2)`
  - `harga_jual: decimal(12,2)`
  - `stok: int`
  - `stok_minimum: int`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `category(): BelongsTo`
  - `supplier(): BelongsTo`
  - `stockMutationLogs(): HasMany`
  - `transactionItems(): HasMany`
  - `returnItems(): HasMany`
  - `isStockLow(): bool`

#### 5. Class CashierSession

- **Attribute:**
  - `id: int` (PK)
  - `user_id: int` (FK)
  - `waktu_buka: datetime`
  - `waktu_tutup: datetime` (nullable)
  - `kas_awal: decimal(12,2)`
  - `kas_akhir: decimal(12,2)` (nullable)
  - `total_penjualan_sistem: decimal(12,2)`
  - `selisih: decimal(12,2)`
  - `status: string` (open/closed)
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `user(): BelongsTo`
  - `transactions(): HasMany`

#### 6. Class Transaction

- **Attribute:**
  - `id: int` (PK)
  - `cashier_session_id: int` (FK)
  - `user_id: int` (FK)
  - `invoice_number: string` (unique)
  - `subtotal: decimal(12,2)`
  - `diskon: decimal(12,2)`
  - `total_bayar: decimal(12,2)`
  - `nominal_bayar: decimal(12,2)`
  - `kembalian: decimal(12,2)`
  - `metode_pembayaran: string` (tunai/qris/transfer)
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `cashierSession(): BelongsTo`
  - `user(): BelongsTo`
  - `items(): HasMany`
  - `returns(): HasMany`

#### 7. Class TransactionItem

- **Attribute:**
  - `id: int` (PK)
  - `transaction_id: int` (FK)
  - `product_id: int` (FK)
  - `harga_beli_snapshot: decimal(12,2)`
  - `harga_jual_snapshot: decimal(12,2)`
  - `quantity: int`
  - `subtotal: decimal(12,2)`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `transaction(): BelongsTo`
  - `product(): BelongsTo`

#### 8. Class StockIn

- **Attribute:**
  - `id: int` (PK)
  - `invoice_number: string` (unique)
  - `supplier_id: int` (FK)
  - `user_id: int` (FK)
  - `total_harga: decimal(12,2)`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `supplier(): BelongsTo`
  - `user(): BelongsTo`
  - `items(): HasMany`

#### 9. Class StockInItem

- **Attribute:**
  - `id: int` (PK)
  - `stock_in_id: int` (FK)
  - `product_id: int` (FK)
  - `quantity: int`
  - `harga_beli_aktual: decimal(12,2)`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `stockIn(): BelongsTo`
  - `product(): BelongsTo`

#### 10. Class StockAdjustment

- **Attribute:**
  - `id: int` (PK)
  - `user_id: int` (FK)
  - `tanggal_opname: datetime`
  - `alasan: string`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `user(): BelongsTo`
  - `items(): HasMany`

#### 11. Class StockAdjustmentItem

- **Attribute:**
  - `id: int` (PK)
  - `stock_adjustment_id: int` (FK)
  - `product_id: int` (FK)
  - `stok_sistem: int`
  - `stok_fisik: int`
  - `selisih: int`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `stockAdjustment(): BelongsTo`
  - `product(): BelongsTo`

#### 12. Class StockMutationLog

- **Attribute:**
  - `id: int` (PK)
  - `product_id: int` (FK)
  - `stok_awal: int`
  - `jumlah_perubahan: int`
  - `stok_akhir: int`
  - `tipe_kejadian: string` (barang_masuk/penjualan/retur_baik/retur_rusak/stock_opname)
  - `referensi_id: int` (nullable)
  - `user_id: int` (FK)
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `product(): BelongsTo`
  - `user(): BelongsTo`

#### 13. Class ReturnPenjualan (Model: ReturnPenjualan)

- **Attribute:**
  - `id: int` (PK)
  - `transaction_id: int` (FK)
  - `user_id: int` (FK)
  - `tanggal_retur: datetime`
  - `alasan: string`
  - `total_refund: decimal(12,2)`
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `transaction(): BelongsTo`
  - `user(): BelongsTo`
  - `items(): HasMany`

#### 14. Class ReturnItem

- **Attribute:**
  - `id: int` (PK)
  - `return_id: int` (FK)
  - `product_id: int` (FK)
  - `quantity: int`
  - `kondisi_barang: string` (bagus/rusak)
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `returnPenjualan(): BelongsTo`
  - `product(): BelongsTo`

#### 15. Class Setting

- **Attribute:**
  - `key: string` (PK)
  - `value: string` (nullable)
  - `created_at: datetime`
  - `updated_at: datetime`
- **Method:**
  - `get(key: string, default: mixed): mixed`
  - `set(key: string, value: mixed): Setting`

### 4.8.2 Relasi Antar Class

1. **Composition (Komposisi):**
   Relasi di mana siklus hidup kelas detail sangat bergantung pada kelas master. Jika kelas master dihapus, maka kelas detail akan ikut terhapus secara otomatis (`onDelete('cascade')`).
   - `Transaction` memiliki relasi **Composition** dengan `TransactionItem` (1 ke banyak).
   - `StockIn` memiliki relasi **Composition** dengan `StockInItem` (1 ke banyak).
   - `StockAdjustment` memiliki relasi **Composition** dengan `StockAdjustmentItem` (1 ke banyak).
   - `ReturnPenjualan` memiliki relasi **Composition** dengan `ReturnItem` (1 ke banyak).

2. **Aggregation (Agregasi):**
   Relasi di mana kelas detail dapat berdiri sendiri tanpa kelas kontainer.
   - `Category` memiliki relasi **Aggregation** dengan `Product` (1 ke banyak). Jika kategori dihapus, produk tidak langsung terhapus namun relasi terganggu (atau mengikuti aturan integritas).
   - `Supplier` memiliki relasi **Aggregation** dengan `Product` (1 ke banyak). Kolom `supplier_id` diatur nullable. Jika supplier dihapus, kolom supplier produk diset menjadi `null` (`onDelete('set null')`).

3. **Association (Asosiasi):**
   Relasi rujukan umum antar entitas.
   - `User` memiliki asosiasi 1-ke-banyak dengan `CashierSession`, `Transaction`, `StockIn`, `StockAdjustment`, `ReturnPenjualan`, dan `StockMutationLog`.
   - `Product` memiliki asosiasi 1-ke-banyak dengan `StockMutationLog`, `TransactionItem`, `StockInItem`, `StockAdjustmentItem`, dan `ReturnItem`.

### 4.8.3 PlantUML Class Diagram

```plantuml
@startuml
skinparam classAttributeIconSize 0
skinparam classBackgroundColor #ffffff
skinparam classBorderColor #0055ff

class User {
    +id : int
    +email : string
    +username : string
    +password : string
    +role : string
    +status : string
    +isAdmin() : bool
    +isKasir() : bool
    +isManager() : bool
    +isActive() : bool
}

class Category {
    +id : int
    +name : string
}

class Supplier {
    +id : int
    +name : string
    +kontak_person : string
    +telepon : string
    +alamat : string
}

class Product {
    +id : int
    +category_id : int
    +supplier_id : int
    +barcode : string
    +sku : string
    +name : string
    +description : string
    +harga_beli : decimal
    +harga_jual : decimal
    +stok : int
    +stok_minimum : int
    +isStockLow() : bool
}

class CashierSession {
    +id : int
    +user_id : int
    +waktu_buka : datetime
    +waktu_tutup : datetime
    +kas_awal : decimal
    +kas_akhir : decimal
    +total_penjualan_sistem : decimal
    +selisih : decimal
    +status : string
}

class Transaction {
    +id : int
    +cashier_session_id : int
    +user_id : int
    +invoice_number : string
    +subtotal : decimal
    +diskon : decimal
    +total_bayar : decimal
    +nominal_bayar : decimal
    +kembalian : decimal
    +metode_pembayaran : string
}

class TransactionItem {
    +id : int
    +transaction_id : int
    +product_id : int
    +harga_beli_snapshot : decimal
    +harga_jual_snapshot : decimal
    +quantity : int
    +subtotal : decimal
}

class StockIn {
    +id : int
    +invoice_number : string
    +supplier_id : int
    +user_id : int
    +total_harga : decimal
}

class StockInItem {
    +id : int
    +stock_in_id : int
    +product_id : int
    +quantity : int
    +harga_beli_aktual : decimal
}

class StockAdjustment {
    +id : int
    +user_id : int
    +tanggal_opname : datetime
    +alasan : string
}

class StockAdjustmentItem {
    +id : int
    +stock_adjustment_id : int
    +product_id : int
    +stok_sistem : int
    +stok_fisik : int
    +selisih : int
}

class StockMutationLog {
    +id : int
    +product_id : int
    +stok_awal : int
    +jumlah_perubahan : int
    +stok_akhir : int
    +tipe_kejadian : string
    +referensi_id : int
    +user_id : int
}

class ReturnPenjualan {
    +id : int
    +transaction_id : int
    +user_id : int
    +tanggal_retur : datetime
    +alasan : string
    +total_refund : decimal
}

class ReturnItem {
    +id : int
    +return_id : int
    +product_id : int
    +quantity : int
    +kondisi_barang : string
}

class Setting {
    +key : string
    +value : string
    +get(key:string, default:mixed) : mixed
    +set(key:string, value:mixed) : Setting
}

' Relations
Category "1" o-- "*" Product : aggregates
Supplier "1" o-- "*" Product : aggregates
User "1" --> "*" CashierSession : opens
User "1" --> "*" Transaction : processes
User "1" --> "*" StockIn : records
User "1" --> "*" StockAdjustment : adjusts
User "1" --> "*" ReturnPenjualan : process_returns
User "1" --> "*" StockMutationLog : acts
CashierSession "1" *-- "*" Transaction : contains

Transaction "1" *-- "*" TransactionItem : composes
Product "1" -- "*" TransactionItem : sold_as
Product "1" -- "*" StockMutationLog : recorded_as

StockIn "1" *-- "*" StockInItem : composes
Product "1" -- "*" StockInItem : restocked_as

StockAdjustment "1" *-- "*" StockAdjustmentItem : composes
Product "1" -- "*" StockAdjustmentItem : adjusted_as

Transaction "1" <-- "1" ReturnPenjualan : returns
ReturnPenjualan "1" *-- "*" ReturnItem : composes
Product "1" -- "*" ReturnItem : returned_as
@endum
```

---

## 4.9 State Chart Diagram

State Chart Diagram memodelkan transisi perubahan status dinamis yang terjadi pada entitas persediaan barang (**Stok Produk**) berdasarkan pemicu kejadian (events) di dalam sistem.

### 4.9.1 Siklus Status Stok Produk

#### State (Status)

1. **Initial State (`[*]`):** Pintu masuk siklus hidup ketika barang pertama kali didaftarkan ke sistem.
2. **Terdaftar (Registered):** Kondisi produk baru dibuat di mana persediaan bernilai `0`.
3. **AdaStok (InStock):** Kondisi produk memiliki kuantitas persediaan di atas nol. Status ini dibagi menjadi:
   - **Normal:** Jumlah persediaan memadai (Stok > Stok Minimum).
   - **Kritis (Stok Tipis):** Jumlah persediaan dalam status waspada (0 < Stok <= Stok Minimum) sehingga memicu visual warning pada dashboard Manager.
4. **Habis (OutOfStock):** Kondisi persediaan produk mencapai angka nol.

#### Event (Kejadian Pemicu)

- **Restock / Opname +:** Pembelian barang ke supplier atau stock opname berlebih yang menambah kuantitas stok.
- **Penjualan POS / Opname -:** Pembelian konsumen atau stock opname kurang yang mengurangi kuantitas stok.
- **Retur Baik:** Barang diretur dengan kondisi layak jual kembali (menambah stok).
- **Retur Rusak:** Barang diretur dengan kondisi cacat (stok tetap, uang refund dikembalikan).

### 4.9.2 PlantUML State Diagram

```plantuml
@startuml
skinparam stateBackgroundColor #ffffff
skinparam stateBorderColor #0055ff
skinparam stateArrowColor #0055ff

[*] --> Terdaftar : Admin menambah produk baru (Stok = 0)

state Terdaftar {
}

Terdaftar --> Normal : Restock Supplier / Opname +
(Stok > Stok Min)
Terdaftar --> Kritis : Restock Supplier / Opname +
(Stok <= Stok Min & Stok > 0)

state AdaStok {
    state Normal {
    }
    
    state Kritis {
    }
    
    Normal --> Kritis : Penjualan POS / Opname -
(Stok <= Stok Min)
    Kritis --> Normal : Restock Supplier / Opname + / Retur Baik
(Stok > Stok Min)
    Normal --> Normal : Penjualan POS / Retur Baik
(Stok > Stok Min)
    Kritis --> Kritis : Penjualan POS / Retur Baik
(Stok <= Stok Min & Stok > 0)
}

Normal --> Habis : Penjualan POS / Opname -
(Stok = 0)
Kritis --> Habis : Penjualan POS / Opname -
(Stok = 0)

state Habis {
}

Habis --> Normal : Restock Supplier / Opname +
(Stok > Stok Min)
Habis --> Kritis : Restock Supplier / Opname +
(Stok <= Stok Min)

Habis --> [*] : Produk Dihapus (Tanpa Riwayat Transaksi)
@endum
```

---

## 4.10 Entity Relationship Diagram (ERD)

Entity Relationship Diagram (ERD) menggambarkan hubungan logis kardinalitas antar tabel di dalam database minimarket "My Indomaret" berdasarkan data migration Laravel riil.

### 4.10.1 Daftar Entitas dan Atribut

1. **Tabel `users`**
   - Primary Key: `id: bigint`
   - Atribut: `email: varchar(255)` (unique), `username: varchar(255)` (unique), `password: varchar(255)`, `role: enum('admin', 'kasir', 'manager')`, `status: enum('active', 'inactive')`, `created_at: timestamp`, `updated_at: timestamp`.

2. **Tabel `categories`**
   - Primary Key: `id: bigint`
   - Atribut: `name: varchar(255)`, `created_at: timestamp`, `updated_at: timestamp`.

3. **Tabel `suppliers`**
   - Primary Key: `id: bigint`
   - Atribut: `name: varchar(255)`, `kontak_person: varchar(255)`, `telepon: varchar(255)`, `alamat: text`, `created_at: timestamp`, `updated_at: timestamp`.

4. **Tabel `products`**
   - Primary Key: `id: bigint`
   - Foreign Key: `category_id: bigint` references `categories(id)` (cascade), `supplier_id: bigint` references `suppliers(id)` (nullable, set null).
   - Atribut: `barcode: varchar(255)` (unique, nullable), `sku: varchar(255)` (unique), `name: varchar(255)`, `description: text` (nullable), `harga_beli: decimal(12,2)`, `harga_jual: decimal(12,2)`, `stok: int`, `stok_minimum: int`, `created_at: timestamp`, `updated_at: timestamp`.

5. **Tabel `cashier_sessions`**
   - Primary Key: `id: bigint`
   - Foreign Key: `user_id: bigint` references `users(id)` (cascade).
   - Atribut: `waktu_buka: datetime`, `waktu_tutup: datetime` (nullable), `kas_awal: decimal(12,2)`, `kas_akhir: decimal(12,2)` (nullable), `total_penjualan_sistem: decimal(12,2)`, `selisih: decimal(12,2)`, `status: enum('open', 'closed')`, `created_at: timestamp`, `updated_at: timestamp`.

6. **Tabel `transactions`**
   - Primary Key: `id: bigint`
   - Foreign Key: `cashier_session_id: bigint` references `cashier_sessions(id)` (cascade), `user_id: bigint` references `users(id)` (cascade).
   - Atribut: `invoice_number: varchar(255)` (unique), `subtotal: decimal(12,2)`, `diskon: decimal(12,2)`, `total_bayar: decimal(12,2)`, `nominal_bayar: decimal(12,2)`, `kembalian: decimal(12,2)`, `metode_pembayaran: enum('tunai', 'qris', 'transfer')`, `created_at: timestamp`, `updated_at: timestamp`.

7. **Tabel `transaction_items`**
   - Primary Key: `id: bigint`
   - Foreign Key: `transaction_id: bigint` references `transactions(id)` (cascade), `product_id: bigint` references `products(id)` (cascade).
   - Atribut: `harga_beli_snapshot: decimal(12,2)`, `harga_jual_snapshot: decimal(12,2)`, `quantity: int`, `subtotal: decimal(12,2)`, `created_at: timestamp`, `updated_at: timestamp`.

8. **Tabel `stock_ins`**
   - Primary Key: `id: bigint`
   - Foreign Key: `supplier_id: bigint` references `suppliers(id)` (cascade), `user_id: bigint` references `users(id)` (cascade).
   - Atribut: `invoice_number: varchar(255)` (unique), `total_harga: decimal(12,2)`, `created_at: timestamp`, `updated_at: timestamp`.

9. **Tabel `stock_in_items`**
   - Primary Key: `id: bigint`
   - Foreign Key: `stock_in_id: bigint` references `stock_ins(id)` (cascade), `product_id: bigint` references `products(id)` (cascade).
   - Atribut: `quantity: int`, `harga_beli_aktual: decimal(12,2)`, `created_at: timestamp`, `updated_at: timestamp`.

10. **Tabel `stock_adjustments`**
    - Primary Key: `id: bigint`
    - Foreign Key: `user_id: bigint` references `users(id)` (cascade).
    - Atribut: `tanggal_opname: datetime`, `alasan: text`, `created_at: timestamp`, `updated_at: timestamp`.

11. **Tabel `stock_adjustment_items`**
    - Primary Key: `id: bigint`
    - Foreign Key: `stock_adjustment_id: bigint` references `stock_adjustments(id)` (cascade), `product_id: bigint` references `products(id)` (cascade).
    - Atribut: `stok_sistem: int`, `stok_fisik: int`, `selisih: int`, `created_at: timestamp`, `updated_at: timestamp`.

12. **Tabel `stock_mutation_logs`**
    - Primary Key: `id: bigint`
    - Foreign Key: `product_id: bigint` references `products(id)` (cascade), `user_id: bigint` references `users(id)` (cascade).
    - Atribut: `stok_awal: int`, `jumlah_perubahan: int`, `stok_akhir: int`, `tipe_kejadian: enum('barang_masuk', 'penjualan', 'retur_baik', 'retur_rusak', 'stock_opname')`, `referensi_id: bigint` (nullable), `created_at: timestamp`, `updated_at: timestamp`.

13. **Tabel `returns`**
    - Primary Key: `id: bigint`
    - Foreign Key: `transaction_id: bigint` references `transactions(id)` (cascade), `user_id: bigint` references `users(id)` (cascade).
    - Atribut: `tanggal_retur: datetime`, `alasan: text`, `total_refund: decimal(12,2)`, `created_at: timestamp`, `updated_at: timestamp`.

14. **Tabel `return_items`**
    - Primary Key: `id: bigint`
    - Foreign Key: `return_id: bigint` references `returns(id)` (cascade), `product_id: bigint` references `products(id)` (cascade).
    - Atribut: `quantity: int`, `kondisi_barang: enum('bagus', 'rusak')`, `created_at: timestamp`, `updated_at: timestamp`.

15. **Tabel `settings`**
    - Primary Key: `key: varchar(255)`
    - Atribut: `value: text` (nullable), `created_at: timestamp`, `updated_at: timestamp`.

### 4.10.2 Relasi Antar Tabel

1. **One to Many (Satu ke Banyak):**
   - `users` ke `cashier_sessions`: Satu user dapat membuka banyak sesi shift kasir sepanjang waktu.
   - `users` ke `transactions`: Satu user kasir dapat melayani banyak transaksi penjualan.
   - `users` ke `stock_ins`: Satu user admin dapat menginput banyak restock supplier.
   - `users` ke `stock_adjustments`: Satu user admin dapat menginput banyak penyesuaian stock opname.
   - `users` ke `returns`: Satu user kasir dapat menginput banyak retur penjualan pelanggan.
   - `users` ke `stock_mutation_logs`: Satu user dapat memicu banyak log mutasi stok barang.
   - `categories` ke `products`: Satu kategori produk dapat mencakup banyak produk ritel.
   - `suppliers` ke `products`: Satu supplier dapat menyuplai banyak jenis produk ritel.
   - `cashier_sessions` ke `transactions`: Satu sesi shift kasir mencakup banyak transaksi penjualan.
   - `products` ke `stock_mutation_logs`: Satu produk memiliki banyak log kartu mutasi persediaan.

2. **One to One / One to Many (Transaksi & Detail):**
   Relasi master-detail yang merepresentasikan komposisi tabel transaksi:
   - `transactions` ke `transaction_items`: Satu transaksi penjualan terbagi menjadi banyak detail produk belanjaan.
   - `stock_ins` ke `stock_in_items`: Satu dokumen restock terdiri atas banyak item barang masuk.
   - `stock_adjustments` ke `stock_adjustment_items`: Satu dokumen opname mencakup banyak item barang disesuaikan.
   - `returns` ke `return_items`: Satu dokumen retur mencakup banyak detail item barang dikembalikan.
   - `transactions` ke `returns` (1-ke-1 atau 1-ke-banyak): Satu transaksi penjualan hanya dapat diretur satu kali (`1 to 0..1`), yang divalidasi lewat program.

### 4.10.3 Mermaid ERD

```mermaid
erDiagram
    users {
        bigint id PK
        varchar email UK
        varchar username UK
        varchar password
        enum role
        enum status
        timestamp created_at
        timestamp updated_at
    }
    categories {
        bigint id PK
        varchar name
        timestamp created_at
        timestamp updated_at
    }
    suppliers {
        bigint id PK
        varchar name
        varchar kontak_person
        varchar telepon
        text alamat
        timestamp created_at
        timestamp updated_at
    }
    products {
        bigint id PK
        bigint category_id FK
        bigint supplier_id FK
        varchar barcode UK
        varchar sku UK
        varchar name
        text description
        decimal harga_beli
        decimal harga_jual
        int stok
        int stok_minimum
        timestamp created_at
        timestamp updated_at
    }
    cashier_sessions {
        bigint id PK
        bigint user_id FK
        datetime waktu_buka
        datetime waktu_tutup
        decimal kas_awal
        decimal kas_akhir
        decimal total_penjualan_sistem
        decimal selisih
        enum status
        timestamp created_at
        timestamp updated_at
    }
    transactions {
        bigint id PK
        bigint cashier_session_id FK
        bigint user_id FK
        varchar invoice_number UK
        decimal subtotal
        decimal diskon
        decimal total_bayar
        decimal nominal_bayar
        decimal kembalian
        enum metode_pembayaran
        timestamp created_at
        timestamp updated_at
    }
    transaction_items {
        bigint id PK
        bigint transaction_id FK
        bigint product_id FK
        decimal harga_beli_snapshot
        decimal harga_jual_snapshot
        int quantity
        decimal subtotal
        timestamp created_at
        timestamp updated_at
    }
    stock_ins {
        bigint id PK
        varchar invoice_number UK
        bigint supplier_id FK
        bigint user_id FK
        decimal total_harga
        timestamp created_at
        timestamp updated_at
    }
    stock_in_items {
        bigint id PK
        bigint stock_in_id FK
        bigint product_id FK
        int quantity
        decimal harga_beli_aktual
        timestamp created_at
        timestamp updated_at
    }
    stock_adjustments {
        bigint id PK
        bigint user_id FK
        datetime tanggal_opname
        text alasan
        timestamp created_at
        timestamp updated_at
    }
    stock_adjustment_items {
        bigint id PK
        bigint stock_adjustment_id FK
        bigint product_id FK
        int stok_sistem
        int stok_fisik
        int selisih
        timestamp created_at
        timestamp updated_at
    }
    stock_mutation_logs {
        bigint id PK
        bigint product_id FK
        int stok_awal
        int jumlah_perubahan
        int stok_akhir
        enum tipe_kejadian
        bigint referensi_id
        bigint user_id FK
        timestamp created_at
        timestamp updated_at
    }
    returns {
        bigint id PK
        bigint transaction_id FK
        bigint user_id FK
        datetime tanggal_retur
        text alasan
        decimal total_refund
        timestamp created_at
        timestamp updated_at
    }
    return_items {
        bigint id PK
        bigint return_id FK
        bigint product_id FK
        int quantity
        enum kondisi_barang
        timestamp created_at
        timestamp updated_at
    }
    settings {
        varchar key PK
        text value
        timestamp created_at
        timestamp updated_at
    }

    users ||--o{ cashier_sessions : opens
    users ||--o{ transactions : processes
    users ||--o{ stock_ins : inputs
    users ||--o{ stock_adjustments : opnames
    users ||--o{ returns : returns_log
    users ||--o{ stock_mutation_logs : performs

    categories ||--o{ products : contains
    suppliers ||--o{ products : supplies
    
    cashier_sessions ||--o{ transactions : gathers

    transactions ||--o{ transaction_items : details
    products ||--o{ transaction_items : sold_as

    stock_ins ||--o{ stock_in_items : details
    products ||--o{ stock_in_items : restocked_as

    stock_adjustments ||--o{ stock_adjustment_items : details
    products ||--o{ stock_adjustment_items : adjusted_as

    transactions ||--o{ returns : has_retur
    returns ||--o{ return_items : details
    products ||--o{ return_items : returned_as

    products ||--o{ stock_mutation_logs : logs
```

---

## 4.11 Dokumentasi Use Case

### 4.11.1 Use Case: Melakukan Login (UC-01)

#### 4.11.1.1 Deskripsi Use Case

Use case ini memfasilitasi proses autentikasi pengguna masuk ke dalam sistem menggunakan email atau username serta kata sandi. Keamanan didukung dengan Rate Limiter untuk menghalangi serangan brute force dan verifikasi status keaktifan user.

#### 4.11.1.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Membuka halaman utama aplikasi `/login` | 1. Menampilkan form input login (Email/Username) dan kata sandi. |
| 2. Mengisi kolom login, kata sandi, opsi remember me, lalu mengklik tombol "Login". | 2. Memvalidasi format input.<br>3. Memeriksa batasan percobaan login (Rate Limiter).<br>4. Memeriksa setelan login username jika input bukan format email.<br>5. Mencocokkan data pada tabel `users`.<br>6. Memvalidasi status akun pegawai (`status == 'active'`).<br>7. Mengarahkan pengguna menuju dashboard operasional sesuai perannya. |

#### 4.11.1.3 Skenario Detail Langkah Aktivitas

1. Pengguna membuka peramban web dan mengakses route `/login`.
2. Sistem merender form login interaktif.
3. Pengguna mengisi kolom input kredensial.
4. Sistem memverifikasi batasan *Rate Limiter* (maksimal 5 kali percobaan gagal per menit).
5. Sistem menyaring format input:
   - Jika berbentuk alamat email standar, proses pencarian di database menggunakan kolom `email`.
   - Jika berbentuk teks biasa (username), sistem memeriksa setelan global `allow_username_login` pada tabel `settings`. Apabila bernilai nonaktif (`false`), sistem langsung mengembalikan pesan error.
6. Sistem memverifikasi kredensial menggunakan fungsi `Auth::attempt()`.
7. Jika verifikasi gagal, counter rate limiter bertambah dan menampilkan sisa kesempatan login.
8. Jika berhasil, sistem memeriksa keaktifan akun user (`status`):
   - Jika status user adalah `inactive`, sistem melakukan logout seketika dan menampilkan notifikasi "Akun Anda telah dinonaktifkan".
   - Jika status user adalah `active`, sistem membersihkan rate limiter, melakukan regenerasi ID sesi (`session()->regenerate()`), dan mengalihkan user ke rute default (Admin ke `/admin/dashboard`, Kasir ke `/pos/console`, Manager ke `/manager/dashboard`).

---

### 4.11.2 Use Case: Mengelola Kategori Produk (UC-03)

#### 4.11.2.1 Deskripsi Use Case

Use case ini digunakan oleh Admin Operasional untuk menambah, menampilkan, mengedit, dan menghapus entitas pengelompokan barang dagangan ritel (kategori).

#### 4.11.2.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Mengklik menu "Kategori" pada bilah navigasi admin. | 1. Menampilkan tabel berisi seluruh daftar kategori produk dan tombol aksi. |
| 2. Mengisi form tambah kategori dan menekan tombol simpan. | 2. Memvalidasi data input.<br>3. Menyimpan kategori baru ke tabel `categories`.<br>4. Memperbarui tabel visual secara dinamis tanpa memuat ulang halaman. |
| 3. Memilih salah satu baris kategori, menekan tombol edit, mengubah nama, dan menyimpan. | 3. Memperbarui record kategori pada database dan menampilkan flash banner sukses. |
| 4. Mengklik tombol hapus kategori. | 4. Melakukan pengecekan integritas relasi tabel.<br>5. Menghapus data kategori dari database jika tidak ada ketergantungan relasi. |

#### 4.11.2.3 Skenario Detail Langkah Aktivitas

1. Admin mengakses halaman `/admin/categories`.
2. Sistem memuat komponen `App\Livewire\Admin\Categories` dan menampilkan daftar kategori.
3. Admin melakukan aksi pengelolaan:
   - **Tambah Data:** Admin menginput nama kategori baru. Sistem memvalidasi keunikan nama kategori. Data disimpan menggunakan model `Category::create()`.
   - **Edit Data:** Admin mengubah nama kategori lama. Sistem memperbarui baris data kategori bersangkutan.
   - **Hapus Data:** Admin mengklik tombol hapus. Sistem memverifikasi relasi data pada tabel `products`. Jika terdapat produk terikat, penghapusan dicegah untuk menjaga integritas database. Jika aman, kategori dihapus dari sistem.

---

### 4.11.3 Use Case: Mengelola Supplier (UC-04)

#### 4.11.3.1 Deskripsi Use Case

Use case ini memproses pengelolaan data pihak ketiga (supplier) yang menyediakan barang ke toko, meliputi data nama perusahaan, kontak person, telepon, dan alamat logistik.

#### 4.11.3.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Membuka halaman menu "Supplier" pada panel Admin. | 1. Menampilkan data master supplier yang terdaftar pada tabel database. |
| 2. Mengisi formulir supplier baru (nama, kontak_person, telepon, alamat) dan menyimpan. | 2. Memvalidasi kelayakan input dan menyimpan data ke tabel `suppliers`. |
| 3. Melakukan aksi pengeditan atau penghapusan record supplier. | 3. Memperbarui atau menghapus record supplier di database MySQL secara aman. |

#### 4.11.3.3 Skenario Detail Langkah Aktivitas

1. Admin menavigasi ke URL `/admin/suppliers`.
2. Sistem merender komponen Livewire `App\Livewire\Admin\Suppliers`.
3. Admin melakukan operasi:
   - **Tambah/Edit:** Admin menginput informasi supplier. Sistem melakukan validasi kolom wajib (kontak, telepon, alamat). Data disimpan ke dalam tabel `suppliers`.
   - **Hapus:** Admin menekan hapus. Sistem memastikan tidak ada data produk terikat pada supplier tersebut (atau jika ada, mengikuti aturan database). Record dihapus dari database.

---

### 4.11.4 Use Case: Mengelola Data Produk (UC-05)

#### 4.11.4.1 Deskripsi Use Case

Use case ini berfungsi untuk mengelola inventaris produk (CRUD). Aturan bisnis yang berlaku menetapkan stok awal barang tidak boleh diinput secara manual melalui form ini (stok terkunci di angka 0 dan bersifat read-only) untuk menjamin transparansi perubahan stok.

#### 4.11.4.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Membuka menu "Produk" pada panel Admin. | 1. Menampilkan daftar produk ritel lengkap dengan barcode, SKU, stok terkini, dan harga. |
| 2. Mengklik tombol tambah produk dan mengisi detail formulir. | 2. Mengunci kolom input stok di angka 0.<br>3. Menghasilkan kode SKU berformat `PRD-XXXX` secara berurutan otomatis.<br>4. Menyimpan informasi produk baru ke tabel `products`. |
| 3. Mengedit data produk atau menekan tombol hapus produk. | 3. Menyimpan pembaruan data atau menghapus produk dari tabel database (penghapusan ditolak jika produk telah memiliki riwayat transaksi). |

#### 4.11.4.3 Skenario Detail Langkah Aktivitas

1. Admin masuk ke halaman `/admin/products`.
2. Sistem memuat komponen `App\Livewire\Admin\Products`.
3. Untuk input produk baru:
   - Admin memasukkan nama produk, kategori, supplier, barcode, deskripsi, harga beli, harga jual, dan stok minimum.
   - Kolom stok dinonaktifkan (read-only) dengan nilai default `0`.
   - Sistem secara otomatis menghitung urutan ID produk terakhir untuk membentuk format SKU baru, misalnya `PRD-0007`.
   - Admin menyimpan data. Sistem merekam produk baru ke tabel `products`.
4. Untuk penghapusan:
   - Admin menekan tombol hapus.
   - Sistem memeriksa transaksi pada tabel `transaction_items` atau `stock_in_items`. Jika ditemukan riwayat transaksi terkait, sistem menggagalkan penghapusan dan memberikan pesan peringatan demi keamanan audit database.

---

### 4.11.5 Use Case: Menginput Restock Barang (UC-06)

#### 4.11.5.1 Deskripsi Use Case

Use case ini menangani pencatatan stok masuk dari supplier (Restock). Fitur penyaringan dinamis membatasi pemilihan barang hanya pada produk yang dikaitkan dengan supplier terpilih untuk mencegah kesalahan pasokan logistik.

#### 4.11.5.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Membuka modul "Restock" pada panel Admin. | 1. Menampilkan form input nomor faktur/invoice supplier, pilihan supplier, dan tabel keranjang restock. |
| 2. Memilih nama supplier pada dropdown pilihan. | 2. Mengunci pilihan supplier dan memfilter daftar produk agar hanya menampilkan barang yang disuplai oleh supplier terpilih tersebut. |
| 3. Memasukkan kuantitas dan harga perolehan aktual dari supplier, lalu mengklik tombol "Simpan Restock". | 3. Memulai transaksi database (`DB::transaction`).<br>4. Membuat record transaksi restock pada tabel `stock_ins` dan `stock_in_items`.<br>5. Menambahkan stok produk di tabel `products` serta memperbarui nilai harga beli terbarunya.<br>6. Menulis riwayat mutasi stok ke tabel `stock_mutation_logs`. |

#### 4.11.5.3 Skenario Detail Langkah Aktivitas

1. Admin menavigasi ke halaman `/admin/restock`.
2. Sistem memuat komponen Livewire `App\Livewire\Admin\Restock`.
3. Admin memasukkan nomor invoice restock (divalidasi unik pada tabel `stock_ins`).
4. Admin memilih supplier dari daftar.
5. Sistem memfilter daftar drop-down pencarian produk hanya untuk produk yang memiliki kolom `supplier_id` yang sama dengan supplier terpilih.
6. Admin menginput produk, jumlah pesanan, dan harga beli aktual. Item ditambahkan ke daftar sementara restock.
7. Admin mengklik tombol simpan.
8. Sistem menjalankan prosedur database transaction:
   - Menyimpan master data restock ke tabel `stock_ins` beserta kalkulasi total nilai restock.
   - Menyimpan detail data item ke tabel `stock_in_items`.
   - Mengambil stok awal produk, menjumlahkannya dengan kuantitas barang masuk, dan memperbarui kolom `stok` serta kolom `harga_beli` produk pada tabel `products` (sebagai HPP berjalan).
   - Menambahkan baris log mutasi ke tabel `stock_mutation_logs` dengan tipe kejadian `barang_masuk`.

---

### 4.11.6 Use Case: Menginput Stock Opname (UC-07)

#### 4.11.6.1 Deskripsi Use Case

Use case ini memfasilitasi proses penyesuaian jumlah persediaan produk fisik di toko dengan jumlah teoretis di komputer (stok sistem) demi menghasilkan transparansi selisih mutasi stok opname.

#### 4.11.6.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Membuka menu "Stock Opname" pada panel Admin. | 1. Menampilkan form penyesuaian stok produk. |
| 2. Memilih produk yang akan disesuaikan. | 2. Mengambil data persediaan berjalan dari database dan menampilkannya sebagai `stok_sistem`. |
| 3. Memasukkan jumlah fisik barang aktual di rak toko (`stok_fisik`) beserta penjelasan alasan selisih. | 3. Mengalkulasi selisih secara otomatis.<br>4. Memperbarui stok produk di tabel `products` menjadi sama dengan angka `stok_fisik`.<br>5. Menyimpan data penyesuaian ke tabel `stock_adjustments` dan `stock_adjustment_items`.<br>6. Mencatat riwayat ke kartu mutasi stok (`stock_mutation_logs`). |

#### 4.11.6.3 Skenario Detail Langkah Aktivitas

1. Admin mengakses halaman `/admin/opname`.
2. Sistem merender halaman stock opname.
3. Admin memilih produk yang akan disinkronkan.
4. Sistem memuat jumlah stok terkini produk tersebut dari tabel database ke variabel `stok_sistem`.
5. Admin menginput nominal stok riil yang dihitung di rak toko ke kolom `stok_fisik` serta mengetik deskripsi alasan (misal: "Barang Hilang" atau "Kemasan Bocor").
6. Sistem secara dinamis menghitung nilai deviasi selisih (`selisih = stok_fisik - stok_sistem`).
7. Admin mengklik tombol kirim.
8. Sistem melakukan pembungkusan transaksi database:
   - Membuat record master penyesuaian pada tabel `stock_adjustments`.
   - Membuat detail item penyesuaian pada tabel `stock_adjustment_items`.
   - Memperbarui langsung nilai kolom `stok` produk di tabel `products` dengan angka `stok_fisik`.
   - Menulis log ke tabel `stock_mutation_logs` dengan jenis tipe `stock_opname` dengan nilai kuantitas mutasi sesuai angka selisih (positif jika stok berlebih, negatif jika stok berkurang).

---

### 4.11.7 Use Case: Membuka / Menutup Shift (UC-09)

#### 4.11.7.1 Deskripsi Use Case

Use case ini mengatur siklus sesi kasir (shift). Kasir wajib mendaftarkan kas modal awal di awal kerja untuk mengaktifkan konsol POS, dan mendaftarkan kas fisik akhir di akhir kerja untuk menghitung selisih kas demi kepentingan audit keuangan.

#### 4.11.7.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Mengakses konsol POS pada awal waktu kerja. | 1. Memblokir tampilan POS kasir dan memunculkan form input modal kas awal laci. |
| 2. Mengisi nominal kas awal laci (`kas_awal_input`) dan menekan tombol "Buka Shift". | 2. Mendaftarkan sesi shift baru pada tabel `cashier_sessions` dengan status `open`.<br>3. Membuka blokir dan mengaktifkan penuh seluruh konsol POS transaksi. |
| 3. Mengklik tombol "Tutup Shift" di akhir waktu kerja. | 4. Memunculkan form input kas fisik akhir laci kasir (`kas_akhir_input`). |
| 4. Memasukkan jumlah fisik uang tunai riil di laci kasir dan menekan tombol konfirmasi tutup shift. | 5. Mengambil data total transaksi tunai dari database.<br>6. Menghitung jumlah uang teoretis sistem (`kas_awal` + `total_penjualan_sistem`).<br>7. Mengalkulasi deviasi nilai selisih kas.<br>8. Mengubah status sesi menjadi `closed`, mengunci record sesi, dan membersihkan keranjang POS. |

#### 4.11.7.3 Skenario Detail Langkah Aktivitas

1. Kasir mengakses rute URL `/pos/console`.
2. Sistem mengecek sesi aktif kasir bersangkutan di tabel `cashier_sessions`:
   - **Jika Sesi Tidak Ada/Tutup:** Sistem menampilkan form penyerahan uang modal kerja awal. Kasir memasukkan uang modal awal, menekan buka shift. Sesi terdaftar dengan status `open`. Konsol kasir aktif.
   - **Jika Sesi Masih Aktif:** Konsol kasir langsung terbuka secara otomatis.
3. Di akhir shift, Kasir menekan tombol "Tutup Shift".
4. Sistem memunculkan jendela modal isian uang fisik akhir laci kasir.
5. Kasir menghitung fisik uang tunai di laci secara manual, menginput nominalnya, dan menekan submit.
6. Sistem menjalankan proses penutupan sesi secara aman:
   - Sistem menjumlahkan semua nominal transaksi yang terikat pada ID sesi kasir tersebut untuk mendapatkan total penjualan riil sistem.
   - Sistem menghitung saldo teoretis sistem: `kas_awal` + `total_penjualan_sistem`.
   - Sistem membandingkan saldo teoretis dengan input kas fisik kasir untuk mendapatkan nilai selisih kas (`selisih = kas_akhir_input - saldo_teoretis`).
   - Sistem memperbarui tabel `cashier_sessions` (mengisi `waktu_tutup`, `kas_akhir`, `total_penjualan_sistem`, `selisih`, dan mengubah status sesi menjadi `closed`).
   - Sistem membersihkan data keranjang belanja dan menonaktifkan konsol POS.

---

### 4.11.8 Use Case: Melakukan Transaksi POS (UC-10)

#### 4.11.8.1 Deskripsi Use Case

Use case ini memfasilitasi kasir dalam memproses belanjaan pelanggan. Prosesnya didesain ramah perangkat keras (barcode scanner dengan shortcut F9/F10) dan aman dari tabrakan nomor invoice (race condition) menggunakan pessimistic locking database.

#### 4.11.8.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Memindai barcode barang menggunakan scanner fisik atau mengetik pencarian manual. | 1. Memeriksa ketersediaan stok barang.<br>2. Menambahkan barang ke keranjang belanja (`pos_cart`).<br>3. Memicu bunyi bip audio scanner via browser. |
| 2. Memasukkan diskon belanja (opsional), memilih metode pembayaran, dan menginput jumlah nominal uang yang diserahkan pelanggan. | 4. Mengalkulasi subtotal belanja, diskon global, total tagihan bersih, dan jumlah uang kembalian secara real-time. |
| 3. Menekan tombol checkout (Shortcut F10). | 5. Melakukan validasi kelayakan pembayaran.<br>6. Menjalankan proses transaksi database atomik.<br>7. Mengunci nomor antrean invoice hari ini menggunakan `lockForUpdate()`.<br>8. Menyimpan struk ke tabel `transactions` dan detail item ke tabel `transaction_items` (snapshot harga perolehan).<br>9. Mengurangi stok produk dan mencatat mutasi stok penjualan.<br>10. Menampilkan modal dialog cetak struk belanja thermal. |

#### 4.11.8.3 Skenario Detail Langkah Aktivitas

1. Kasir mengoperasikan konsol POS transaksi.
2. Kasir memindai barcode produk (kursor otomatis difokuskan ke kolom scan dengan menekan tombol keyboard `F9`).
3. Sistem mendeteksi barcode, mencari produk pada tabel database, memverifikasi kecukupan stok berjalan. Jika stok memadai, barang masuk ke keranjang belanja POS, subtotal diperbarui, dan browser mensintesis bunyi bip deteksi scanner.
4. Kasir memasukkan persentase atau nominal diskon global (opsional), lalu memilih metode bayar (Tunai, QRIS, Transfer).
5. Kasir memasukkan nominal uang bayar pelanggan (untuk metode nontunai, nominal bayar diisi otomatis sama dengan nilai belanja bersih).
6. Kasir menekan tombol kirim checkout (Shortcut `F10`).
7. Sistem menjalankan transaksi database (`DB::transaction`):
   - Sistem mencari nomor urutan transaksi hari ini untuk membuat invoice unik. Query ini diamankan menggunakan pessimistic locking `lockForUpdate()` pada tabel transaksi MySQL untuk mencegah bentrok penulisan invoice dari kasir lain.
   - Sistem menyimpan data invoice belanja ke tabel `transactions`.
   - Sistem menyalin informasi produk (harga beli saat ini ke kolom `harga_beli_snapshot` dan harga jual saat ini ke kolom `harga_jual_snapshot`) lalu menyimpannya ke tabel `transaction_items`.
   - Sistem mengurangi persediaan produk pada tabel `products`.
   - Sistem menulis mutasi log persediaan ke tabel `stock_mutation_logs` dengan tipe kejadian `penjualan`.
8. Sistem mengosongkan keranjang belanja, memunculkan modal dialog cetak struk. Kasir dapat mencetak struk dengan lebar 80mm ke printer thermal.

---

### 4.11.9 Use Case: Memproses Retur Barang (UC-11)

#### 4.11.9.1 Deskripsi Use Case

Use case ini memfasilitasi pemrosesan pengembalian barang dari pelanggan. Sistem memvalidasi agar 1 invoice hanya dapat diretur 1 kali, dan memisahkan alur pengembalian stok berdasarkan kondisi barang (bagus atau rusak).

#### 4.11.9.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Memasukkan nomor invoice transaksi penjualan pada form retur. | 1. Memverifikasi kelayakan invoice di database.<br>2. Memastikan invoice belum pernah diretur sebelumnya.<br>3. Menampilkan daftar produk yang dibeli beserta kuantitasnya. |
| 2. Memilih item barang yang diretur, mengisi kuantitas retur, dan menentukan kondisi fisik barang (Bagus atau Rusak). | 4. Memvalidasi kuantitas retur agar tidak melebihi kuantitas pembelian awal. |
| 3. Menginput alasan pengembalian secara tertulis, lalu menekan tombol proses retur. | 5. Menyimpan data retur ke tabel `returns` dan detail item ke tabel `return_items`.<br>6. Menghitung total dana refund.<br>7. Memproses pembaruan stok: jika kondisi **Bagus**, stok bertambah kembali dan dicatat mutasi `retur_baik`. Jika kondisi **Rusak**, stok tidak bertambah (dibuang sebagai kerugian) dan dicatat mutasi `retur_rusak`. |

#### 4.11.9.3 Skenario Detail Langkah Aktivitas

1. Kasir mengakses halaman `/pos/returns`.
2. Kasir memasukkan nomor invoice penjualan konsumen.
3. Sistem mencari record pada tabel `transactions`:
   - Jika nomor invoice tidak ditemukan, menampilkan pesan error.
   - Jika ditemukan, sistem mengecek keberadaan ID transaksi pada tabel `returns`. Jika sudah pernah diproses retur sebelumnya, sistem memblokir retur karena melanggar aturan bisnis (1 invoice = 1 kali proses retur).
4. Kasir memilih produk dari daftar belanja invoice tersebut.
5. Kasir menginput kuantitas barang yang dikembalikan. Sistem menolak jika kuantitas retur melebihi jumlah barang yang dibeli pada invoice asal.
6. Kasir memilih kondisi barang:
   - **Bagus:** Barang dianggap layak jual kembali.
   - **Rusak:** Barang dianggap cacat operasional.
7. Kasir memasukkan alasan retur tertulis dan menekan tombol kirim.
8. Sistem membungkus eksekusi dengan database transaction:
   - Merekam master transaksi retur ke tabel `returns` dan detail item retur ke tabel `return_items`.
   - Mengambil data produk terkait di tabel `products`.
   - Jika kondisi barang **Bagus**, sistem menjumlahkan stok lama produk dengan kuantitas retur, menyimpan perubahan stok ke tabel `products`, dan mencatat mutasi jenis `retur_baik` pada tabel `stock_mutation_logs`.
   - Jika kondisi barang **Rusak**, sistem membiarkan jumlah persediaan produk tetap (tidak menambah stok toko), namun mencatat mutasi jenis `retur_rusak` pada tabel `stock_mutation_logs` sebagai pengurang inventaris tidak layak jual.
9. Sistem memicu banner sukses yang menginstruksikan kasir untuk mengembalikan uang tunai refund kepada pelanggan.

---

### 4.11.10 Use Case: Memantau Dashboard Analitik (UC-13)

#### 4.11.10.1 Deskripsi Use Case

Use case ini menyajikan ringkasan visual analitik bisnis ritel kepada Manager untuk mendukung pengambilan keputusan.

#### 4.11.10.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Mengakses Dashboard Manager. | 1. Merender grafik tren omzet harian 7 hari terakhir secara visual.<br>2. Menyajikan widget metrik utama (Total Omzet, Total Transaksi, Laba Kotor berjalan, Persentase Margin Laba).<br>3. Menampilkan daftar peringatan produk dengan status stok kritis di bawah batas minimum.<br>4. Menampilkan daftar 5 produk terlaris. |

#### 4.11.10.3 Skenario Detail Langkah Aktivitas

1. Manager membuka rute `/manager/dashboard`.
2. Sistem memuat komponen `App\Livewire\Manager\Dashboard`.
3. Sistem mengekstrak data transaksi penjualan hari ini:
   - Sistem menjumlahkan kolom `total_bayar` pada tabel `transactions` untuk menghitung Omzet.
   - Sistem menjumlahkan keuntungan bersih dengan rumus: `total_bayar - HPP` (HPP dihitung dari penjumlahan perkalian `harga_beli_snapshot` dengan `quantity` dari baris detail item transaksi).
   - Sistem mencari data produk di tabel `products` yang memiliki sisa stok kurang dari atau sama dengan nilai `stok_minimum` untuk memunculkan daftar notifikasi peringatan.
   - Sistem menjumlahkan volume penjualan per barang pada tabel `transaction_items` untuk memetakan peringkat 5 produk dengan penjualan terbanyak.
4. Sistem menampilkan hasil analisis di antarmuka grafis manager.

---

### 4.11.11 Use Case: Memantau Laporan Laba Kotor (UC-14)

#### 4.11.11.1 Deskripsi Use Case

Use case ini memfasilitasi Manager untuk menganalisis perolehan keuntungan laba kotor toko berdasarkan pencarian rentang tanggal secara transparan.

#### 4.11.11.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Membuka halaman "Laporan Keuangan" pada panel Manager. | 1. Menampilkan tabel daftar seluruh transaksi penjualan historis toko. |
| 2. Menginput rentang tanggal pencarian dan mengklik tombol filter. | 2. Menyaring transaksi penjualan berdasarkan tanggal.<br>3. Menghitung akumulasi laba kotor presisi berdasarkan snapshot harga beli historis.<br>4. Memperbarui total omzet, total HPP, dan total laba kotor bersih pada tabel laporan. |

#### 4.11.11.3 Skenario Detail Langkah Aktivitas

1. Manager menavigasi ke URL `/manager/reports`.
2. Sistem merender komponen `App\Livewire\Manager\Reports`.
3. Manager menentukan rentang tanggal awal dan tanggal akhir pencarian.
4. Sistem memproses query ke database:
   - Sistem mengambil seluruh data transaksi penjualan yang terjadi dalam rentang tanggal tersebut.
   - Untuk setiap detail item transaksi, sistem mengalikan kuantitas barang dengan `harga_jual_snapshot` untuk memperoleh omzet item, dan mengalikan kuantitas barang dengan `harga_beli_snapshot` untuk mendapatkan nilai HPP item.
   - Laba kotor dihitung dengan rumus: `Omzet - HPP`.
5. Sistem menampilkan daftar lengkap transaksi dan jumlah total nilai laba rugi kotor berjalan pada antarmuka halaman laporan.

---

### 4.11.12 Use Case: Mengaudit Laporan Shift Kasir (UC-15)

#### 4.11.12.1 Deskripsi Use Case

Use case ini digunakan oleh Manager untuk memeriksa integritas transaksi kasir di akhir kerja shift dengan memantau selisih kas fisik vs pencatatan komputer.

#### 4.11.12.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Mengakses menu "Laporan Shift" pada panel Manager. | 1. Merender tabel audit shift berisi daftar rekam jejak kasir, waktu buka/tutup, kas awal, total omzet tunai sistem, kas akhir fisik, dan nilai deviasi selisih kas. |

#### 4.11.12.3 Skenario Detail Langkah Aktivitas

1. Manager menavigasi ke rute `/manager/shifts`.
2. Sistem menampilkan daftar riwayat sesi shift kasir dari tabel `cashier_sessions`.
3. Manager memantau status sesi kasir (apakah masih `open` atau sudah dikunci `closed`).
4. Manager memeriksa kolom selisih kas:
   - Jika selisih bernilai `0`, maka laci kasir dalam kondisi seimbang.
   - Jika selisih bernilai negatif (selisih < 0), terdeteksi kekurangan uang fisik di laci (indikasi kerugian/kesalahan pengembalian uang).
   - Jika selisih bernilai positif (selisih > 0), terdeteksi kelebihan uang fisik di laci kasir.
5. Manajer menggunakan informasi ini sebagai bukti audit fisik uang laci mesin kasir sebelum melakukan serah terima kasir di toko.

---

### 4.11.13 Use Case: Mengonfigurasi Parameter Sistem (UC-16)

#### 4.11.13.1 Deskripsi Use Case

Use case ini digunakan oleh Manager untuk memodifikasi parameter konfigurasi global aplikasi yang tersimpan secara terpusat di tabel basis data `settings`.

#### 4.11.13.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Membuka menu "Pengaturan" pada panel Manager. | 1. Membaca pengaturan saat ini dari database dan menampilkan form input konfigurasi sistem. |
| 2. Mengubah nilai setelan scanner (FPS, dimensi kotak scanner, cooldown scan, bunyi bip) atau perizinan login username, lalu menekan tombol "Simpan Pengaturan". | 2. Memproses pembaruan data konfigurasi.<br>3. Menyimpan perubahan ke tabel `settings` menggunakan metode `updateOrCreate`. |

#### 4.11.13.3 Skenario Detail Langkah Aktivitas

1. Manager mengakses halaman `/manager/settings`.
2. Sistem memuat komponen `App\Livewire\Manager\Settings`.
3. Sistem mengambil setelan parameter aktif dari database menggunakan helper model `Setting::get()`.
4. Manager memperbarui nilai setelan:
   - Mengatur FPS kamera scanner (misal dari 20 FPS ke 30 FPS untuk kelancaran deteksi).
   - Mengatur cooldown interval pemindaian barcode (untuk menghindari scan ganda tidak sengaja).
   - Mengaktifkan/menonaktifkan alarm bip audio scanner.
   - Mengaktifkan/menonaktifkan hak login memakai username (jika dinonaktifkan, pegawai wajib login menggunakan alamat email terdaftar demi keamanan kredensial).
5. Manager menyimpan setelan. Sistem melakukan penulisan data ke database dengan helper model `Setting::set()` dan menampilkan banner notifikasi perubahan pengaturan sukses.

---

### 4.11.14 Use Case: Mengelola Akun Pengguna (UC-17)

#### 4.11.14.1 Deskripsi Use Case

Use case ini memfasilitasi pembuatan dan pemeliharaan akun pegawai minimarket (Admin, Kasir, Manager). Fitur ini memiliki proteksi keamanan yang melarang pengguna menonaktifkan atau menghapus akun miliknya sendiri yang sedang login.

#### 4.11.14.2 Stimulus dan Respon

| Aksi Pengguna | Respon Sistem |
| :--- | :--- |
| 1. Membuka menu "Kelola Pengguna". | 1. Menampilkan daftar seluruh akun pegawai beserta role dan status keaktifan. |
| 2. Mengisi form tambah akun baru (email, username, password, role, status) dan menekan tombol simpan. | 2. Memvalidasi keunikan email/username.<br>3. Melakukan enkripsi hashing password menggunakan `Hash::make()`.<br>4. Menyimpan akun pegawai baru ke tabel `users`. |
| 3. Mengubah status akun menjadi nonaktif (`inactive`) atau mengklik tombol hapus akun. | 5. Memverifikasi status login user.<br>6. Menolak aksi jika target perubahan adalah akun milik pengguna yang sedang aktif menggunakan sistem.<br>7. Memperbarui status keaktifan akun atau menghapus data dari database jika tervalidasi aman. |

#### 4.11.14.3 Skenario Detail Langkah Aktivitas

1. Pengguna (Admin atau Manager) menavigasi ke halaman `/admin/users` atau `/manager/users`.
2. Sistem merender daftar akun pegawai minimarket dari tabel `users`.
3. Pengguna melakukan aksi administrasi akun:
   - **Tambah Akun:** Pengguna menginput username, email, password baru, role (admin, kasir, manager), dan status (active, inactive). Sistem melakukan validasi keunikan email dan username, melakukan enkripsi satu arah (*hashing*) pada password, dan menyimpan ke tabel `users`.
   - **Edit/Nonaktifkan Akun:** Pengguna mengubah data akun pegawai. Sistem memeriksa apakah ID user yang diedit sama dengan ID user yang sedang login saat ini. Jika ya, sistem memblokir perubahan status menjadi nonaktif atau perubahan kolom sensitif tertentu untuk menghindari pemutusan akses mendadak (self-lockout).
   - **Hapus Akun:** Pengguna mengklik tombol hapus. Sistem mengecek status login. Jika akun target adalah akun milik pegawai yang sedang login, penghapusan ditolak. Sistem juga mengecek riwayat transaksi kasir atau log gudang di database. Jika terdapat ketergantungan audit, penghapusan ditolak (disarankan hanya mengubah status akun menjadi `inactive`). Jika aman, record dihapus secara permanen dari tabel `users`.

---

---

## 4.12 Analisis Proses Bisnis

Berdasarkan hasil reverse engineering penuh terhadap arsitektur file routes, middleware, models, database migration, dan logic components pada proyek Laravel "My Indomaret", alur bisnis sistem dapat dianalisis secara terstruktur dari awal hingga akhir sebagai berikut:

### 1. Tahap Inisialisasi Sistem dan Konfigurasi Hak Akses (Setup Phase)

Sebelum aktivitas operasional dimulai, database diisi data awal menggunakan `DatabaseSeeder.php` yang mendaftarkan tiga peran utama: Admin Operasional, Kasir, dan Manager. Hubungan otorisasi dikendalikan oleh middleware `RoleMiddleware.php`.
Setiap kali request URL masuk, middleware menyaring status pengguna:

- Mengecek status keaktifan (`status == 'active'`). Pengguna tidak aktif langsung dikeluarkan (`Auth::logout()`).
- Memeriksa peran pengguna. Jika pengguna mencoba mengakses rute di luar wewenang perannya (misal: Kasir mencoba mengakses `/manager/reports`), request akan dicegah dan dialihkan kembali ke rute bawaan masing-masing peran.
Manager mengatur parameter global melalui menu Settings, seperti nilai FPS kamera pemindai barcode, jeda waktu cooldown deteksi barcode untuk mencegah scan ganda, bunyi bip audio via Web Audio API, serta hak login kasir (memaksa login wajib email demi keamanan kredensial).

### 2. Tahap Pengadaan Persediaan dan Logistik (Logistics Phase)

Aktivitas rantai pasok dikelola sepenuhnya oleh Admin Gudang melalui modul-modul berikut:

- **Pengelompokan Barang (Categories):** Admin membuat kategori produk di tabel `categories`.
- **Mitra Supplier (Suppliers):** Admin mendaftarkan profil supplier di tabel `suppliers`.
- **Master Produk (Products):** Admin mendaftarkan produk (barcode, SKU, nama, deskripsi, harga perolehan, harga jual, dan stok minimum). Kode SKU digenerate otomatis oleh sistem (`PRD-0001` dst). Stok produk awal terkunci pada angka `0` (read-only) untuk menjaga kepatuhan kontrol audit keuangan.
- **Modul Restock (Barang Masuk):** Untuk menambah persediaan, Admin membuat dokumen barang masuk pada menu Restock. Admin memilih nama Supplier terlebih dahulu. Sistem secara dinamis memfilter produk yang disajikan pada form belanja, sehingga **hanya produk yang terafiliasi dengan supplier tersebut yang dapat dipilih**.
Setelah formulir disimpan, transaksi database menyimpan catatan ke tabel `stock_ins` dan `stock_in_items`. Stok barang di tabel `products` bertambah. Jika harga beli produk dari supplier berubah, sistem secara otomatis memperbarui nilai kolom `harga_beli` produk di database. Terakhir, log kartu mutasi stok dicatat ke tabel `stock_mutation_logs` dengan tipe `barang_masuk` sebagai dokumen bukti audit.
- **Modul Stock Opname (Penyesuaian Fisik):** Admin Gudang secara berkala mencocokkan stok fisik di toko dengan stok sistem komputer. Pada halaman Stock Opname, Admin memilih produk dan menginput jumlah fisik aktual beserta alasan selisih. Sistem secara otomatis menghitung selisih (`selisih = stok_fisik - stok_sistem`). Stok produk di database diperbarui ke angka `stok_fisik`. Detail opname disimpan ke tabel `stock_adjustments` & `stock_adjustment_items`, serta dicatat log mutasi persediaan dengan jenis `stock_opname`.

### 3. Tahap Pemrosesan Transaksi Kasir POS (POS Operations Phase)

Aktivitas penjualan kasir dikendalikan melalui modul POS dengan alur sebagai berikut:

- **Buka Shift Kasir (Shift Initialization):** Sebelum diperkenankan mengakses konsol kasir, Kasir wajib mengisi nominal uang kas awal yang ditaruh di laci mesin kasir (`kas_awal_input`). Sistem membuat catatan baru pada tabel `cashier_sessions` dengan status `open`.
- **Pindai Belanjaan & Keranjang (POS Cart):** Kasir memindai barcode belanjaan pelanggan (fokus otomatis input difasilitasi dengan tombol pintasan `F9`). Sistem melakukan pencarian barang berdasarkan barcode. Jika ditemukan dan stok mencukupi, barang dimasukkan ke keranjang belanja (`pos_cart` yang disimpan di session) dan mengeluarkan sinyal bunyi bip audio scanner via Web Audio API. Kasir dapat menambah diskon belanja (nominal atau persen).
- **Checkout & Pembayaran (Checkout Processing):** Kasir memilih metode pembayaran (Tunai, QRIS, atau Transfer) dan memasukkan uang yang diserahkan pelanggan. Setelah menekan tombol Selesaikan (Shortcut `F10`), sistem menjalankan transaksi database (`DB::transaction`):
  - Sistem mencari nomor urutan transaksi hari ini untuk membuat invoice unik. Query ini diamankan menggunakan pessimistic locking `lockForUpdate()` pada tabel transaksi MySQL untuk mencegah bentrok penulisan invoice dari kasir lain.
  - Sistem menyimpan data invoice belanja ke tabel `transactions`.
  - Sistem menyalin informasi produk (harga beli saat ini ke kolom `harga_beli_snapshot` dan harga jual saat ini ke kolom `harga_jual_snapshot`) lalu menyimpannya ke tabel `transaction_items`.
  - Sistem mengurangi persediaan produk pada tabel `products`.
  - Sistem menulis mutasi log persediaan ke tabel `stock_mutation_logs` dengan tipe kejadian `penjualan`.
- **Cetak Struk Belanja:** Struk thermal lebar 80mm ditampilkan sebagai modal dialog dan dicetak langsung menggunakan printer kasir. Sesi keranjang dikosongkan untuk transaksi berikutnya.
- **Tutup Shift Kasir (Shift Auditing):** Di akhir jam kerja, Kasir menekan tombol tutup shift dan memasukkan nominal uang fisik riil di laci kasir (`kas_akhir_input`). Sistem secara otomatis menarik data teoretis penjualan tunai sistem ditambah kas awal laci. Selisih kas dihitung secara objektif (`selisih = kas_akhir_input - (kas_awal + penjualan_tunai)`). Sesi shift dikunci (`status = closed`) pada tabel `cashier_sessions`.

### 4. Tahap Pemrosesan Retur Barang (Return Exception Phase)

Apabila pelanggan membawa barang untuk ditukar/dikembalikan:

- Kasir mengakses menu Retur Penjualan dan memasukkan nomor invoice belanja asal.
- Sistem memverifikasi validitas invoice:
  - Invoice harus ada di database.
  - Invoice belum pernah diproses retur sebelumnya (1 invoice hanya berhak 1 kali retur).
- Kasir memilih barang yang dikembalikan. Kuantitas retur divalidasi tidak boleh melebihi kuantitas pembelian awal.
- Kasir memilih kondisi fisik barang:
  - **Kondisi Bagus:** Barang dikembalikan ke rak pajangan toko. Stok di tabel `products` bertambah kembali. Sistem mencatat mutasi jenis `retur_baik` di tabel `stock_mutation_logs`.
  - **Kondisi Rusak:** Barang tidak layak dijual kembali. Stok produk di tabel `products` tidak bertambah. Sistem mencatat transaksi retur rusak di tabel `stock_mutation_logs` dengan tipe `retur_rusak` (dihapuskan sebagai kerugian toko).
- Sistem mencatat transaksi di tabel `returns` dan `return_items` serta menghitung total refund uang yang wajib diserahkan kasir kepada pelanggan.

### 5. Tahap Analisis dan Audit Manajerial (Managerial Auditing Phase)

Manager memantau seluruh kinerja toko dari panel kendali khusus:

- **Dashboard Analitik:** Membaca indikator utama omzet harian berjalan, margin laba, peringatan stok kritis, dan peringkat 5 produk terlaris secara real-time.
- **Laporan Laba Kotor Presisi:** Manager menyaring laporan berdasarkan rentang tanggal. Sistem secara presisi menghitung Laba Kotor dengan rumus: `Omzet - HPP`. Nilai HPP dihitung dari perkalian kuantitas terjual dengan `harga_beli_snapshot` historis. Hal ini menjamin keuntungan yang ditampilkan tetap akurat secara finansial meskipun harga produk sekarang telah naik/turun di database.
- **Audit Shift Kasir:** Manager melacak daftar riwayat shift kasir. Jika ditemukan nilai selisih kas tidak bernilai `0` (misal: minus Rp 50.000), Manager memiliki bukti objektif adanya ketidakseimbangan fisik uang laci kasir untuk menindaklanjuti indikasi kelalaian atau kecurangan kasir.
