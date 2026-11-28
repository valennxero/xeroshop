# XeroShop

**XeroShop** adalah aplikasi web toko online dan manajemen penjualan serta pembelian barang yang dikembangkan menggunakan PHP Native dan MySQL. Aplikasi ini dirancang untuk memudahkan pengelolaan toko, mulai dari manajemen produk, pemesanan pelanggan, transaksi penjualan, pembayaran, hingga laporan penjualan.

Aplikasi memiliki tiga jenis pengguna dengan hak akses berbeda, yaitu Administrator, Pegawai, dan Customer.

## 📌 Fitur Utama

- Sistem registrasi dan login pengguna.
- Hak akses berdasarkan role (Administrator, Pegawai, Customer).
- Manajemen data pengguna.
- Manajemen kategori barang.
- Manajemen produk dan stok barang.
- Manajemen data supplier.
- Pemesanan barang oleh customer.
- Pengelolaan Purchase Order (PO).
- Transaksi penjualan barang.
- Transaksi pembelian barang dari supplier.
- Sistem pembayaran dan verifikasi pembayaran.
- Upload bukti pembayaran.
- Dashboard statistik berdasarkan role pengguna.
- Monitoring stok barang menipis.
- Laporan penjualan dan cetak PDF.

## 🛠️ Teknologi yang Digunakan

| Teknologi | Kegunaan |
|---|---|
| PHP Native | Backend aplikasi |
| MySQL / MariaDB | Database |
| PDO | Koneksi dan pengelolaan database |
| HTML5 | Struktur halaman |
| CSS3 | Tampilan antarmuka |
| JavaScript | Interaktivitas aplikasi |
| Apache | Web server |

## 📋 Persyaratan Sistem

Sebelum menjalankan aplikasi, pastikan perangkat sudah memiliki:

- PHP 8.x
- MySQL atau MariaDB
- Apache Web Server
- XAMPP (direkomendasikan)
- Web browser seperti Google Chrome atau Mozilla Firefox

## 🚀 Instalasi Aplikasi

### 1. Clone Repository

Buka terminal atau Command Prompt, kemudian jalankan:

```bash
git clone https://github.com/valennxero/xeroshop.git
```

### 2. Pindahkan Folder Project

Jika menggunakan XAMPP, pindahkan folder `xeroshop` ke direktori:

```text
C:\xampp\htdocs\xeroshop
```

### 3. Jalankan XAMPP

Buka XAMPP Control Panel, kemudian aktifkan:

- Apache
- MySQL

### 4. Import Database

1. Buka phpMyAdmin melalui http://localhost/phpmyadmin.
2. Pilih menu **Import**.
3. Pilih file `aas_shop.sql` yang terdapat di folder project.
4. Klik **Import** atau **Go**.
5. Tunggu hingga proses import selesai.

Database yang digunakan bernama `aas_shop`.

**Catatan:** Import ulang file SQL akan menghapus database `aas_shop` yang sudah ada sebelum membuat ulang database. Backup data terlebih dahulu jika diperlukan.

### 5. Konfigurasi Database

Buka file:

```text
config/config.php
```

Sesuaikan konfigurasi database:

```php
define('DB_HOST', '127.0.0.1');
define('DB_NAME', 'aas_shop');
define('DB_USER', 'root');
define('DB_PASS', '');
```

Konfigurasi tersebut merupakan konfigurasi default untuk XAMPP. Sesuaikan username dan password jika menggunakan konfigurasi database berbeda.

### 6. Konfigurasi Logo

Letakkan logo toko dengan nama:

```text
assets/logobrand.jpg
```

Logo akan digunakan pada halaman login, registrasi, dan navigasi aplikasi.

### 7. Jalankan Aplikasi

Buka browser dan akses:

```text
http://localhost/xeroshop/
```

Aplikasi akan mengarahkan pengguna ke halaman login.

---

## 🔑 Akun Demo

Berikut akun yang telah disediakan pada database untuk keperluan pengujian:

| Role | Email | Password |
|---|---|---|
| Administrator | admin@toko.test | Admin#2026 |
| Pegawai | pegawai@toko.test | Pegawai#2026 |
| Customer | customer@toko.test | Customer#2026 |

**Catatan:** Akun tersebut merupakan akun demo. Disarankan mengganti password setelah instalasi.

---

## 📖 Panduan Penggunaan Aplikasi

Aplikasi XeroShop memiliki tiga jenis pengguna. Setiap pengguna memiliki fitur dan hak akses yang berbeda.

### 1. Administrator

Administrator merupakan pengguna dengan hak akses tertinggi yang bertanggung jawab mengelola dan memantau keseluruhan aktivitas toko.

**Fitur Administrator:**

- **Dashboard:** Melihat statistik pengguna, jumlah barang aktif, PO yang menunggu, pembayaran yang perlu diverifikasi, dan omzet penjualan.
- **Manajemen Pengguna:** Mengelola akun pengguna dan hak akses berdasarkan role.
- **Manajemen Kategori:** Menambahkan, mengubah, dan mengelola kategori barang.
- **Manajemen Barang:** Mengelola informasi produk, harga beli, harga jual, stok, dan gambar produk.
- **Manajemen Supplier:** Mengelola informasi pemasok barang.
- **Manajemen Penjualan:** Memantau transaksi penjualan.
- **Manajemen Pembelian:** Memantau pembelian barang dari supplier.
- **Verifikasi Pembayaran:** Memeriksa dan memverifikasi pembayaran customer.
- **Laporan:** Melihat laporan penjualan dan mencetak laporan PDF.

### 2. Pegawai

Pegawai bertanggung jawab membantu operasional toko, terutama dalam memproses pesanan, transaksi, pembayaran, dan pengelolaan stok.

**Fitur Pegawai:**

- **Dashboard:** Melihat jumlah PO yang menunggu persetujuan dan penjualan yang belum dibayar.
- **Pengelolaan Pesanan:** Memeriksa dan memproses pesanan dari customer.
- **Persetujuan PO:** Menyetujui atau menolak pesanan customer.
- **Transaksi Penjualan:** Melakukan pencatatan transaksi penjualan langsung.
- **Verifikasi Pembayaran:** Memeriksa bukti pembayaran dan menentukan status pembayaran.
- **Pembelian Barang:** Mencatat pembelian barang dari supplier.
- **Monitoring Stok:** Memantau jumlah stok barang yang tersedia dan stok yang menipis.

### 3. Customer

Customer merupakan pengguna yang dapat melihat produk dan melakukan pemesanan barang melalui aplikasi.

**Fitur Customer:**

- **Registrasi:** Membuat akun baru untuk menggunakan aplikasi.
- **Login:** Masuk menggunakan email dan password.
- **Melihat Produk:** Melihat katalog barang yang tersedia.
- **Pemesanan Barang:** Memilih barang dan membuat pesanan.
- **Informasi Pengiriman:** Mengisi alamat pengiriman dan catatan pesanan.
- **Riwayat Pesanan:** Melihat daftar dan status pesanan.
- **Pembayaran:** Melakukan pembayaran melalui metode yang tersedia.
- **Upload Bukti Pembayaran:** Mengunggah bukti pembayaran untuk proses verifikasi.
- **Dashboard:** Melihat jumlah pesanan, pesanan yang menunggu persetujuan, dan tagihan yang belum dibayar.

---

## 🔄 Alur Transaksi

Berikut merupakan gambaran umum proses transaksi pada aplikasi XeroShop.

### 1. Proses Pemesanan

1. Customer melakukan login.
2. Customer memilih barang yang ingin dibeli.
3. Customer menentukan jumlah barang.
4. Customer mengisi alamat pengiriman.
5. Customer mengirimkan pesanan.
6. Pesanan masuk ke sistem dengan status `menunggu`.
7. Pegawai atau administrator memeriksa pesanan.
8. Pesanan dapat disetujui atau ditolak.

### 2. Proses Pembayaran

1. Setelah pesanan disetujui dan penjualan dibuat, customer dapat melakukan pembayaran.
2. Customer memilih metode pembayaran yang tersedia.
3. Customer mengisi jumlah pembayaran.
4. Customer mengunggah bukti pembayaran jika diperlukan.
5. Pegawai atau administrator memeriksa pembayaran.
6. Pembayaran dapat diterima atau ditolak berdasarkan hasil pemeriksaan.
7. Jika pembayaran diterima, transaksi penjualan akan berstatus dibayar.

### 3. Proses Pembelian Barang

1. Pegawai melakukan pencatatan pembelian barang.
2. Pegawai memilih supplier.
3. Pegawai menentukan barang dan jumlah yang dibeli.
4. Sistem menyimpan transaksi pembelian.
5. Stok barang diperbarui sesuai proses pembelian.

### Status Transaksi

| Jenis Transaksi | Status |
|---|---|
| Pemesanan | menunggu |
| Pemesanan | disetujui |
| Pemesanan | ditolak |
| Pemesanan | dibatalkan |
| Pemesanan | selesai |
| Penjualan | belum_bayar |
| Penjualan | dibayar |
| Penjualan | batal |
| Pembayaran | menunggu_verifikasi |
| Pembayaran | diterima |
| Pembayaran | ditolak |

---

## 🗄️ Struktur Database

Aplikasi menggunakan database `aas_shop` dengan beberapa tabel utama:

| Tabel | Deskripsi |
|---|---|
| `users` | Menyimpan data pengguna |
| `roles` | Menyimpan jenis role pengguna |
| `login_attempts` | Mencatat percobaan login |
| `audit_log` | Mencatat aktivitas pengguna |
| `kategori` | Menyimpan kategori barang |
| `barang` | Menyimpan informasi produk |
| `supplier` | Menyimpan data supplier |
| `pemesanan` | Menyimpan data pemesanan customer |
| `detail_pemesanan` | Menyimpan detail barang yang dipesan |
| `penjualan` | Menyimpan transaksi penjualan |
| `detail_penjualan` | Menyimpan detail penjualan |
| `pembayaran` | Menyimpan informasi pembayaran |
| `pembelian` | Menyimpan transaksi pembelian |
| `detail_pembelian` | Menyimpan detail pembelian |
| `v_laporan_penjualan` | View untuk laporan penjualan |

---

## 🔐 Keamanan Aplikasi

XeroShop menerapkan beberapa mekanisme keamanan untuk membantu melindungi data dan aktivitas pengguna.

Beberapa mekanisme keamanan yang diterapkan:

- Password hashing menggunakan mekanisme PHP password hashing.
- PDO Prepared Statements untuk mencegah SQL Injection.
- CSRF Protection untuk melindungi formulir.
- Role-Based Access Control (RBAC) untuk membatasi hak akses pengguna.
- Login Rate Limiting untuk membatasi percobaan login.
- Session Management dengan batas waktu tidak aktif.
- Validasi file upload.
- Security Headers dan Content Security Policy.
- Audit Logging untuk mencatat aktivitas penting.

Untuk penggunaan pada server produksi, gunakan HTTPS, password database yang kuat, serta konfigurasi server yang aman.

---

## ⚙️ Troubleshooting

### 1. Tidak Bisa Mengakses Aplikasi

Pastikan Apache sudah berjalan dan folder project berada di:

```text
C:\xampp\htdocs\xeroshop
```

Periksa juga alamat URL yang digunakan.

### 2. Koneksi Database Gagal

Periksa konfigurasi berikut pada `config/config.php`:

```php
DB_HOST
DB_NAME
DB_USER
DB_PASS
```

Pastikan MySQL berjalan dan database `aas_shop` sudah berhasil di-import.

### 3. Logo Tidak Muncul

Pastikan file logo tersedia di:

```text
assets/logobrand.jpg
```

### 4. Session atau CSRF Token Tidak Valid

Muat ulang halaman dan coba kirim ulang formulir. Pastikan cookie browser tidak diblokir.

### 5. Error 500

Periksa konfigurasi PHP dan log error pada folder:

```text
logs/
```

Saat pengembangan lokal, pastikan `APP_ENV` menggunakan nilai `dev` agar error lebih mudah ditelusuri.

---

## 👨‍💻 Developer

**XeroShop** merupakan project pengembangan aplikasi web toko online menggunakan PHP Native dan MySQL.

- GitHub: [@valennxero](https://github.com/valennxero)
- Repository: [xeroshop](https://github.com/valennxero/xeroshop)

---

**XeroShop - Online Store & Management System**  
*Developed for educational and learning purposes.*
