# Mira Bakery — Panduan Instalasi dan Menjalankan Aplikasi

Dokumentasi ini berisi langkah-langkah instalasi, konfigurasi database, pemasangan dependency, dan cara menjalankan aplikasi Mira Bakery di lingkungan lokal Windows.

## 1. Persiapan

Pastikan perangkat sudah memiliki aplikasi berikut:

- [XAMPP](https://www.apachefriends.org/) — Menyediakan PHP dan MySQL/MariaDB.
- [Node.js](https://nodejs.org/) — Menjalankan npm.
- [Git](https://git-scm.com/) — Mengunduh repository.
- Browser — Google Chrome, Mozilla Firefox, atau browser lainnya.

## 2. Clone Repository

Buka PowerShell atau terminal, kemudian masuk ke direktori tempat proyek akan disimpan.

Contoh menggunakan drive E:

```powershell
cd E:\
```

Clone repository:

```bash
git clone https://github.com/mrraa17/kasir.git
```

Masuk ke direktori proyek:

```powershell
cd E:\kasir
```

Pastikan struktur folder proyek memiliki file `index.php`, `login.php`, dan `package.json`.

## 3. Menjalankan MySQL melalui XAMPP

1. Buka XAMPP Control Panel.
2. Klik **Start** pada modul MySQL.
3. Pastikan MySQL berhasil berjalan.

Apache tidak wajib dijalankan untuk mengakses aplikasi karena proyek akan menggunakan PHP Development Server.

Namun, Apache dapat dijalankan apabila diperlukan untuk membuka phpMyAdmin melalui browser.

## 4. Membuat dan Mengimpor Database

1. Buka browser.
2. Akses phpMyAdmin:

   http://localhost/phpmyadmin

3. Pilih menu **Databases**.
4. Buat database baru dengan nama:

```text
kasir_bkry
```

5. Pilih database `kasir_bkry`.
6. Buka tab **Import**.
7. Klik **Choose File** dan pilih file `kasir_bkry.sql` dari direktori proyek.
8. Klik **Import** atau **Go**.
9. Pastikan proses import berhasil.

Database ini digunakan untuk menyimpan data pengguna, menu, pesanan, dan transaksi pembayaran.

## 5. Konfigurasi Koneksi Database

Buka file:

```text
conn/koneksi.php
```

Pastikan konfigurasi database sesuai dengan pengaturan MySQL lokal:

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

Sesuaikan username dan password apabila konfigurasi MySQL yang digunakan berbeda.

## 6. Instalasi Dependency Tailwind CSS

Buka terminal baru dan pastikan posisi terminal berada di direktori utama proyek:

```powershell
cd E:\kasir
```

Jalankan perintah berikut:

```powershell
npm install -D tailwindcss @tailwindcss/cli
```

Perintah tersebut digunakan untuk memasang:

- `tailwindcss` — Package inti Tailwind CSS.
- `@tailwindcss/cli` — CLI untuk menjalankan dan mengompilasi Tailwind CSS.

## 7. Menjalankan Tailwind CSS

Buka terminal pertama di dalam direktori proyek, kemudian jalankan:

```powershell
npm run dev
```

Tailwind CSS akan membaca file `src/input.css`, menghasilkan `src/output.css`, dan memantau perubahan selama proses development.

Apabila berhasil, terminal akan menampilkan output seperti:

```text
≈ tailwindcss v4.3.5

Done in xxxms
```

**Penting:** Biarkan terminal pertama tetap berjalan selama aplikasi digunakan agar perubahan CSS dapat diproses secara otomatis.

## 8. Menjalankan PHP Development Server

Buka **terminal kedua** di VS Code atau PowerShell.

Masuk ke direktori proyek:

```powershell
cd E:\kasir
```

Jalankan PHP Development Server menggunakan PHP bawaan XAMPP:

```powershell
& "C:\xampp\php\php.exe" -S 127.0.0.1:8000 -t "E:\kasir"
```

Jika berhasil, terminal akan menampilkan informasi bahwa PHP Development Server telah berjalan.

**Penting:** Biarkan terminal kedua tetap berjalan selama aplikasi digunakan.

PHP Development Server digunakan agar aplikasi dapat dijalankan langsung dari `E:\kasir` tanpa harus memindahkan folder proyek ke `C:\xampp\htdocs`.

## 9. Membuka Aplikasi

Setelah MySQL, Tailwind CSS, dan PHP Development Server berjalan, buka browser.

**Halaman Login:**

```text
http://127.0.0.1:8000/login.php
```

**Halaman Utama:**

```text
http://127.0.0.1:8000/
```

Aplikasi Mira Bakery siap digunakan.

## 10. Ringkasan Perintah Menjalankan Aplikasi

Setiap kali ingin menjalankan kembali proyek, ikuti urutan berikut:

**1. Jalankan MySQL melalui XAMPP.**

**2. Terminal pertama — Jalankan Tailwind CSS:**

```powershell
cd E:\kasir
npm run dev
```

**3. Terminal kedua — Jalankan PHP Development Server:**

```powershell
cd E:\kasir
& "C:\xampp\php\php.exe" -S 127.0.0.1:8000 -t "E:\kasir"
```

**4. Buka aplikasi melalui browser:**

```text
http://127.0.0.1:8000/
```

## Catatan

- Jangan menutup kedua terminal selama aplikasi sedang digunakan.
- Pastikan MySQL tetap aktif agar aplikasi dapat terhubung ke database.
- Gunakan alamat `127.0.0.1:8000` untuk mengakses aplikasi.
- Jangan menggunakan `http://localhost/kasir/` karena proyek dijalankan langsung dari `E:\kasir`, bukan dari direktori `htdocs`.
- PHP Development Server ditujukan untuk kebutuhan development lokal, bukan deployment produksi.

---

**Mira Bakery — Sistem Informasi Kasir**
