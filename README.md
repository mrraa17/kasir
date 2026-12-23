# Mira Bakery — Sistem Kasir

Aplikasi kasir berbasis web untuk membantu operasional Mira Bakery, mulai dari pengelolaan menu, pencatatan pesanan, pembayaran, hingga pemantauan transaksi.

Aplikasi ini dibuat menggunakan **PHP Native**, **MySQL/MariaDB**, dan **Tailwind CSS v4**.

## Fitur

- Login, registrasi akun, dan logout.
- Dashboard berisi ringkasan omzet hari ini, jumlah transaksi, pesanan yang belum lunas, dan jumlah menu.
- Pengelolaan menu: tambah, lihat, ubah, dan hapus data menu.
- Pencatatan pesanan beserta detail item dan jumlah pesanan.
- Pencatatan pembayaran, status pembayaran, uang yang dibayarkan, dan kembalian.
- Halaman riwayat transaksi/pembayaran.

## Teknologi yang Digunakan

- PHP dengan ekstensi `mysqli`.
- MySQL atau MariaDB.
- Apache Web Server.
- XAMPP sebagai lingkungan server lokal.
- Node.js dan npm.
- Tailwind CSS v4.

## Persiapan

Pastikan perangkat sudah memiliki:

1. **XAMPP** untuk menjalankan Apache dan MySQL.
2. **Node.js versi LTS** beserta npm.
3. **Git** untuk mengunduh repository.
4. Browser seperti Google Chrome, Mozilla Firefox, atau Microsoft Edge.

## Langkah Instalasi dan Menjalankan Aplikasi

### 1. Clone Repository

Buka Terminal atau PowerShell, kemudian masuk ke direktori `htdocs` milik XAMPP:

```powershell
cd C:\xampp\htdocs
```

Clone repository:

```bash
git clone https://github.com/mrraa17/kasir.git
```

Masuk ke direktori proyek:

```bash
cd kasir
```

Jika menggunakan file ZIP, ekstrak proyek ke direktori:

```text
C:\xampp\htdocs\kasir
```

### 2. Jalankan XAMPP

1. Buka XAMPP Control Panel.
2. Klik **Start** pada modul Apache.
3. Klik **Start** pada modul MySQL.
4. Pastikan kedua modul berhasil dijalankan.

### 3. Membuat Database

1. Buka browser.
2. Akses phpMyAdmin melalui alamat:

   http://localhost/phpmyadmin

3. Pilih menu **Databases**.
4. Buat database baru dengan nama:

```text
kasir_bkry
```

5. Pilih database `kasir_bkry`.
6. Buka tab **Import**.
7. Pilih file `kasir_bkry.sql` yang terdapat di folder utama proyek.
8. Klik **Import** atau **Go**.
9. Tunggu hingga proses import selesai.

File SQL tersebut berisi struktur tabel dan data awal aplikasi.

Tabel utama database:

| Nama Tabel | Fungsi |
|---|---|
| `users` | Menyimpan data pengguna. |
| `menu` | Menyimpan data menu atau produk. |
| `pembelian` | Menyimpan data transaksi dan pesanan. |
| `detail_pembelian` | Menyimpan rincian item setiap transaksi. |

### 4. Konfigurasi Database

Buka file:

```text
conn/koneksi.php
```

Pastikan konfigurasi database sesuai dengan pengaturan MySQL lokal.

Konfigurasi bawaan:

```php
<?php
$host = "localhost";
$user = "root";
$pass = "";
$db = "kasir_bkry";

$conn = new mysqli($host, $user, $pass, $db);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
```

Jika menggunakan username atau password database yang berbeda, sesuaikan konfigurasi tersebut.

### 5. Instalasi Dependency

Pastikan terminal berada di dalam direktori utama proyek yang memiliki file `package.json`.

Jalankan perintah:

```bash
npm install
```

Perintah ini akan menginstal seluruh dependency yang dibutuhkan, termasuk Tailwind CSS dan Tailwind CSS CLI.

### 6. Menjalankan Tailwind CSS

Untuk menjalankan Tailwind CSS dalam mode development, gunakan:

```bash
npm run dev
```

Tailwind CSS akan membaca file `src/input.css`, menghasilkan file `src/output.css`, dan memantau perubahan file selama proses pengembangan.

**Biarkan terminal tetap berjalan** selama proses development berlangsung.

Untuk melakukan kompilasi CSS satu kali tanpa mode pemantauan, gunakan:

```bash
npm run build
```

### 7. Menjalankan Aplikasi

Setelah Apache, MySQL, dan Tailwind CSS berjalan, buka browser dan akses:

**Halaman Login:**

http://localhost/kasir/login.php

**Halaman Utama:**

http://localhost/kasir/

Aplikasi siap digunakan setelah database berhasil dikonfigurasi.

## Struktur Direktori

```text
kasir/
├── conn/
│   └── koneksi.php
│
├── src/
│   ├── input.css
│   └── output.css
│
├── uploads_img/
│
├── index.php
├── login.php
├── register.php
├── logout.php
├── sidenav.php
├── menu.php
├── input_pesanan.php
├── transaksi.php
├── pembayaran.php
├── riwayat.php
│
├── kasir_bkry.sql
├── package.json
├── package-lock.json
└── README.md
```

## Perintah yang Sering Digunakan

| Perintah | Fungsi |
|---|---|
| `git clone` | Mengunduh repository. |
| `git pull` | Mengambil perubahan terbaru dari GitHub. |
| `npm install` | Menginstal dependency proyek. |
| `npm run dev` | Menjalankan Tailwind CSS dalam mode watch. |
| `npm run build` | Mengompilasi CSS satu kali. |

## Troubleshooting

### 1. Database Connection Error

Solusi:

- Pastikan MySQL pada XAMPP sudah berjalan.
- Pastikan database `kasir_bkry` sudah dibuat.
- Pastikan file SQL berhasil diimpor.
- Periksa konfigurasi pada `conn/koneksi.php`.

### 2. Tailwind CSS Tidak Menemukan Package

Jika muncul error:

```text
Error: Can't resolve 'tailwindcss'
```

Jalankan kembali:

```bash
npm install
npm run dev
```

Pastikan terminal berada di direktori utama proyek.

### 3. Tampilan Tidak Memiliki Styling

Solusi:

- Pastikan `npm run dev` sedang berjalan.
- Pastikan file `src/output.css` berhasil dibuat.
- Jalankan ulang kompilasi menggunakan `npm run build`.
- Refresh halaman browser.

### 4. Halaman Tidak Ditemukan (404)

Pastikan folder proyek berada di dalam direktori `htdocs`.

Contoh:

```text
C:\xampp\htdocs\kasir
```

Kemudian akses:

```text
http://localhost/kasir/
```

## Catatan Keamanan

Repository ini ditujukan untuk pembelajaran dan pengembangan lokal.

Sebelum digunakan pada lingkungan produksi, lakukan pemeriksaan keamanan terlebih dahulu.

Implementasi login dan registrasi saat ini menggunakan MD5 untuk pemrosesan password. Metode ini tidak direkomendasikan untuk penyimpanan password aplikasi nyata. Gunakan `password_hash()` dan `password_verify()`, serta tinjau kembali validasi input, query database, dan pengelolaan file upload.

---

**Mira Bakery — Sistem Informasi Kasir**