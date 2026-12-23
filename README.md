# Panduan Instalasi dan Menjalankan Mira Bakery

## 1. Persiapan

Pastikan beberapa kebutuhan berikut sudah terinstal:

- [XAMPP](https://www.apachefriends.org/) — Web server dan database.
- [Node.js](https://nodejs.org/) — Menjalankan npm.
- [Git](https://git-scm.com/) — Mengunduh repository.
- Browser — Google Chrome, Mozilla Firefox, atau lainnya.

## 2. Clone Repository

Buka terminal atau PowerShell, kemudian masuk ke direktori `htdocs` XAMPP:

```powershell
cd C:\xampp\htdocs
```

Clone repository:

```bash
git clone https://github.com/mrraa17/kasir.git
```

Masuk ke folder proyek:

```bash
cd kasir
```

## 3. Menjalankan XAMPP

1. Buka XAMPP Control Panel.
2. Klik **Start** pada Apache.
3. Klik **Start** pada MySQL.
4. Pastikan keduanya berjalan dengan normal.

## 4. Membuat dan Mengimpor Database

1. Buka browser dan akses:

   http://localhost/phpmyadmin

2. Pilih menu **Databases**.
3. Buat database baru dengan nama:

```text
kasir_bkry
```

4. Pilih database `kasir_bkry`.
5. Buka tab **Import**.
6. Klik **Choose File**, kemudian pilih file `kasir_bkry.sql` dari folder proyek.
7. Klik **Import** atau **Go**.
8. Pastikan proses import berhasil.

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

Sesuaikan `user` dan `pass` apabila konfigurasi MySQL yang digunakan berbeda.

## 6. Instalasi Dependency Tailwind CSS

Pastikan terminal berada di direktori utama proyek (`kasir`), kemudian jalankan:

```powershell
npm install -D tailwindcss @tailwindcss/cli
```

Perintah tersebut akan menginstal Tailwind CSS v4 beserta CLI yang digunakan untuk proses kompilasi CSS.

## 7. Menjalankan Tailwind CSS

Jalankan perintah berikut untuk mengaktifkan mode development:

```bash
npm run dev
```

Tailwind CSS akan memproses file `src/input.css` dan menghasilkan `src/output.css`.

**Catatan:** Biarkan terminal tetap berjalan agar Tailwind CSS dapat memantau perubahan selama proses pengembangan.

## 8. Menjalankan Aplikasi

Setelah Apache, MySQL, dan Tailwind CSS berjalan, buka browser kemudian akses:

**Halaman Login:**

```text
http://localhost/kasir/login.php
```

**Halaman Aplikasi:**

```text
http://localhost/kasir/
```

Aplikasi Mira Bakery siap digunakan.

---

**Mira Bakery — Sistem Informasi Kasir**
