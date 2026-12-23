<?php
// Mulai sesi agar akses halaman dapat dibatasi untuk pengguna yang sudah masuk.
session_start();

// Alihkan pengguna ke halaman masuk jika sesi autentikasi belum tersedia.
if (!isset($_SESSION['login'])) {
    header("Location: login.php?msg=belum_login");
    exit();
}

// Muat koneksi database dari lokasi proyek yang tersedia.
if (file_exists(__DIR__ . '/../conn/koneksi.php')) {
    include(__DIR__ . '/../conn/koneksi.php');
} elseif (file_exists(__DIR__ . '/conn/koneksi.php')) {
    include(__DIR__ . '/conn/koneksi.php');
} elseif (file_exists(__DIR__ . '/../koneksi.php')) {
    include(__DIR__ . '/../koneksi.php');
} else {
    include 'koneksi.php';
}

// Aktifkan exception MySQLi agar kegagalan transaksi dapat dibatalkan dan dilaporkan.
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

// Tetapkan lokasi file gambar yang dipakai katalog menu.
$upload_dir = __DIR__ . '/uploads_img/';

// Siapkan pesan kesalahan dan nilai formulir yang dapat dipulihkan setelah validasi gagal.
$error_msg = '';
$nama_pembeli_form = '';
$meja_form = '0';
$items_form = [];
// Karena toko roti, status pembayaran otomatis Lunas.
$status_bayar_form = 'Lunas';
// Atur nominal awal ke nol agar transaksi tanpa pembayaran tidak mengandung nilai kosong.
$uang_bayar_form = '0';

// Proses pesanan hanya ketika formulir dikirim dengan tombol simpan.
if (isset($_POST['simpan_pesanan'])) {
    // Terima nama pelanggan sebagai teks saja, lalu rapikan spasi di kedua ujungnya.
    $nama_pembeli_form = is_string($_POST['nama_pembeli'] ?? null) ? trim($_POST['nama_pembeli']) : '';
    // Simpan nilai meja sebagai string dahulu agar format yang salah dapat ditolak (bisa 0 untuk take away).
    $meja_form = is_string($_POST['meja'] ?? null) ? trim($_POST['meja']) : '0';
    // Status pembayaran otomatis Lunas untuk toko roti.$status_bayar_form = 'Lunas';
    // Ambil nominal pembayaran sebagai teks.
    $uang_bayar_form = is_string($_POST['uang_bayar'] ?? null) ? trim($_POST['uang_bayar']) : '';
    // Pertahankan jumlah item yang dimasukkan agar formulir tidak kosong setelah gagal.
    $items_form = is_array($_POST['items'] ?? null) ? $_POST['items'] : [];
    // Siapkan keranjang server yang hanya berisi ID menu dan jumlah yang lolos validasi.
    $keranjang = [];
    // Batasi setiap angka rupiah sesuai kapasitas kolom INT bertanda pada basis data.
    $batas_int = 2147483647;
    // Pastikan nama valid sebagai UTF-8 dan panjangnya tidak melampaui kolom VARCHAR(100).
    $nama_valid = preg_match('/\A.{1,100}\z/us',$nama_pembeli_form) === 1;

    // Tolak nama tidak valid atau nomor meja di luar rentang kolom INT (bisa 0 untuk take away).
    if (!$nama_valid || !preg_match('/^[0-9]+$/D', $meja_form) || (float)$meja_form > $batas_int) {$error_msg = 'Nama pembeli wajib diisi maksimal 100 karakter dan nomor meja harus berupa angka (0 untuk take away).';
    }

    // Pastikan uang dibayar berupa bilangan bulat nonnegatif dalam batas kolom INT.
    if (!preg_match('/^[0-9]+$/D', $uang_bayar_form) || (float)$uang_bayar_form > $batas_int) {$error_msg = 'Uang yang dibayarkan harus berupa nominal rupiah yang valid.';
    }

    // Periksa jumlah setiap menu tanpa mempercayai nilai dari peramban.
    foreach ($items_form as $id_menu =>$qty) {
        if (!preg_match('/^[1-9][0-9]*$/D', (string) $id_menu) || !is_scalar($qty) || !preg_match('/^[0-9]+$/D', (string) $qty) || (float)$qty > $batas_int) {$error_msg = 'Data menu atau jumlah pesanan tidak valid.';
            break;
        }

        if ((int) $qty > 0) {$keranjang[(int) $id_menu] = (int)$qty;
        }
    }

    if ($error_msg === '' && $keranjang === []) {$error_msg = 'Pilih minimal satu menu dengan jumlah lebih dari nol.';
    }

    if ($error_msg === '') {
        try {
            $conn->begin_transaction();
            $menu_stmt =$conn->prepare('SELECT nama_menu, harga FROM menu WHERE id = ?');
            $pesanan_stmt =$conn->prepare("INSERT INTO pembelian (nama_pembeli, no_meja, tanggal_pembelian, total_tagihan, status_bayar, uang_bayar, kembalian) VALUES (?, ?, CURDATE(), ?, ?, ?, ?)");
            $detail_stmt = $conn->prepare('INSERT INTO detail_pembelian (pembelian_id, menu_id, jumlah, subtotal) VALUES (?, ?, ?, ?)');$total_tagihan = 0;
            $rincian = [];

            foreach ($keranjang as$id_menu => $jumlah) {$menu_stmt->bind_param('i', $id_menu);$menu_stmt->execute();
                $menu =$menu_stmt->get_result()->fetch_assoc();

                if (!$menu) {
                    throw new DomainException('Salah satu menu tidak ditemukan. Muat ulang halaman dan coba lagi.');
                }

                $harga = (int)$menu['harga'];
                if ($harga < 0 || ($harga > 0 &&$jumlah > intdiv($batas_int,$harga))) {
                    throw new DomainException('Jumlah pesanan terlalu besar untuk diproses.');
                }

                $subtotal = $harga * $jumlah;
                if ($total_tagihan > $batas_int -$subtotal) {
                    throw new DomainException('Total pesanan melebihi batas transaksi.');
                }

                $total_tagihan +=$subtotal;
                $rincian[] = ['id' =>$id_menu, 'jumlah' => $jumlah, 'subtotal' =>$subtotal];
            }

            if ($total_tagihan < 1) {
                throw new DomainException('Total pesanan harus lebih dari Rp 0.');
            }

            $uang_bayar = (int)$uang_bayar_form;
            if ($uang_bayar <$total_tagihan) {
                throw new DomainException('Uang dibayarkan belum cukup untuk melunasi pesanan.');
            }

            $kembalian = $uang_bayar -$total_tagihan;
            $meja = (int)$meja_form;

            $pesanan_stmt->bind_param('siisii',$nama_pembeli_form, $meja,$total_tagihan, $status_bayar_form,$uang_bayar, $kembalian);$pesanan_stmt->execute();
            $pembelian_id =$conn->insert_id;

            foreach ($rincian as$item) {
                $id_menu =$item['id'];
                $jumlah =$item['jumlah'];
                $subtotal =$item['subtotal'];
                $detail_stmt->bind_param('iiii',$pembelian_id, $id_menu,$jumlah, $subtotal);$detail_stmt->execute();
            }

            $menu_stmt->close();$pesanan_stmt->close();
            $detail_stmt->close();$conn->commit();

            header('Location: transaksi.php?msg=sukses_pesan');
            exit();
        } catch (Throwable $exception) {$conn->rollback();
            error_log($exception->getMessage());
            $error_msg =$exception instanceof DomainException
                ? $exception->getMessage()
                : 'Pesanan gagal disimpan. Periksa koneksi dan struktur basis data, lalu coba lagi.';
        }
    }
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Input Pesanan - Mira Bakery</title>
    <link rel="stylesheet" href="src/output.css">
</head>

<body class="min-h-screen bg-[#f8f6f3] font-sans text-gray-800">
    <div class="flex min-h-screen">
        <?php include __DIR__ . '/sidenav.php'; ?>

        <main class="min-w-0 flex-1 p-5 sm:p-8">
            <div class="mb-8 rounded-xl bg-[#4a3321] px-6 py-3 text-white shadow-md">
                <div class="flex items-center justify-between gap-3">
                    <div class="flex items-center space-x-2">
                        <span class="text-sm font-bold tracking-wider">INPUT PESANAN</span>
                    </div>
                    <div>
                        <a href="logout.php" onclick="return confirm('Apakah Anda yakin ingin keluar?');" class="rounded-full bg-amber-100 px-5 py-1.5 text-xs font-bold text-[#4a3321] shadow transition hover:bg-white">
                            logout
                        </a>
                    </div>
                </div>
            </div>

            <div class="mb-8 text-center">
                <h1 class="text-3xl font-bold font-serif text-[#4a3321]">mira bakery</h1>
                <p class="mt-1 text-xs italic text-[#a07855]">Balanced sweetness, undeniable softness</p>
            </div>

            <?php if (($_GET['msg'] ?? '') === 'sukses_pesan'): ?>
                <div class="mb-6 rounded-md border-l-4 border-green-500 bg-green-100 p-4 text-sm font-medium text-green-700 shadow-sm" role="status">
                    Pesanan berhasil disimpan.
                </div>
            <?php endif; ?>

            <?php if ($error_msg !== ''): ?>
                <div class="mb-6 rounded-md border-l-4 border-red-500 bg-red-100 p-4 text-sm font-medium text-red-700 shadow-sm" role="alert">
                    <?php echo htmlspecialchars($error_msg); ?>
                </div>
            <?php endif; ?>

            <form action="transaksi.php" method="POST">
                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <section class="h-fit rounded-xl border border-amber-100 border-t-4 border-t-[#8b5a2b] bg-white p-6 shadow-sm">
                        <h2 class="mb-5 text-xl font-bold text-[#4a3321]">Detail pelanggan</h2>

                        <div class="mb-4">
                            <label for="nama_pembeli" class="mb-2 block text-sm font-bold text-gray-700">Nama pembeli</label>
                            <input type="text" name="nama_pembeli" id="nama_pembeli" required maxlength="100" value="<?php echo htmlspecialchars($nama_pembeli_form, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Masukkan nama pelanggan..."
                                class="w-full rounded-lg border bg-gray-50 px-3 py-2.5 text-sm transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8b5a2b]">
                        </div>

                        <div class="mb-6">
                            <label for="meja" class="mb-2 block text-sm font-bold text-gray-700">Nomor meja (0 = Take Away)</label>
                            <input type="number" name="meja" id="meja" required min="0" max="2147483647" step="1" value="<?php echo htmlspecialchars($meja_form, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Contoh: 0 atau 5"
                                class="w-full rounded-lg border bg-gray-50 px-3 py-2.5 text-sm transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8b5a2b]">
                            <p class="mt-1 text-xs text-gray-500">Isi 0 jika pelanggan memilih bawa pulang (take away).</p>
                        </div>

                        <div class="mb-6">
                            <label for="uang_bayar" class="mb-2 block text-sm font-bold text-gray-700">Uang dibayarkan (Rp)</label>
                            <input type="number" name="uang_bayar" id="uang_bayar" required min="0" max="2147483647" step="1" value="<?php echo htmlspecialchars($uang_bayar_form, ENT_QUOTES, 'UTF-8'); ?>" placeholder="Contoh: 50000"
                                class="w-full rounded-lg border bg-gray-50 px-3 py-2.5 text-sm transition focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8b5a2b]">
                        </div>

                        <div class="mb-6 rounded-lg border border-amber-100 bg-[#fcf8f3] p-4" aria-live="polite">
                            <div class="flex justify-between text-sm text-gray-600">
                                <span>Jumlah item</span>
                                <span id="jumlah-item" class="font-semibold text-[#4a3321]">0</span>
                            </div>
                            <div class="mt-3 flex justify-between border-t border-amber-100 pt-3">
                                <span class="font-bold text-[#4a3321]">Total</span>
                                <span id="total-tagihan" class="font-bold text-[#8b5a2b]">Rp 0</span>
                            </div>
                            <div class="mt-3 flex justify-between text-sm">
                                <span class="text-gray-600">Kembalian</span>
                                <span id="nilai-kembalian" class="font-semibold text-[#4a3321]">Rp 0</span>
                            </div>
                            <p id="validasi-pembayaran" class="mt-2 text-xs text-red-600" role="status"></p>
                        </div>

                        <button type="submit" name="simpan_pesanan" class="block w-full cursor-pointer rounded-lg bg-[#8b5a2b] px-4 py-3 text-center font-bold text-white shadow-sm transition hover:bg-[#6c4420]">
                            Simpan pesanan
                        </button>
                    </section>

                    <section class="rounded-xl border border-amber-100 border-t-4 border-t-[#8b5a2b] bg-white p-6 shadow-sm lg:col-span-2">
                        <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center mb-5 gap-3">
                            <h2 class="text-xl font-bold text-[#4a3321]">Pilih menu pesanan (Klik kartu untuk menambah)</h2>
                            <!-- Kotak Input Live Search Menu -->
                            <input type="text" id="cari-menu-input" placeholder="Cari menu (misal: p)..." class="border border-gray-300 px-3 py-1.5 rounded-lg text-sm bg-gray-50 focus:bg-white focus:outline-none focus:ring-2 focus:ring-[#8b5a2b] w-full sm:w-64">
                        </div>

                        <div class="grid max-h-[550px] grid-cols-1 gap-4 overflow-y-auto pr-1 sm:grid-cols-2">
                            <?php
                            $get_menu = mysqli_query($conn, "SELECT * FROM menu ORDER BY nama_menu ASC");
                            if ($get_menu && mysqli_num_rows($get_menu) > 0):
                                while ($m = mysqli_fetch_assoc($get_menu)):
                                    $qty_id = 'qty_' . (int)$m['id'];
                            ?>
                                <article class="menu-card flex items-center gap-3 rounded-xl border border-amber-100 bg-[#fcf8f3] p-3 transition hover:border-[#c9a47e] cursor-pointer" data-target-id="<?php echo $qty_id; ?>" data-nama="<?php echo strtolower(htmlspecialchars($m['nama_menu'])); ?>">
                                    <?php if (!empty($m['gambar']) && file_exists($upload_dir .$m['gambar'])): ?>
                                        <img src="uploads_img/<?php echo htmlspecialchars($m['gambar']); ?>" alt="<?php echo htmlspecialchars($m['nama_menu']); ?>" class="h-16 w-16 rounded-lg border border-amber-100 object-cover">
                                    <?php else: ?>
                                        <div class="flex h-16 w-16 items-center justify-center rounded-lg bg-amber-100 text-[10px] font-bold text-[#9a7658]" aria-label="Gambar tidak tersedia">NO IMG</div>
                                    <?php endif; ?>

                                    <div class="min-w-0 flex-1">
                                        <h3 class="truncate text-sm font-bold text-[#4a3321]"><?php echo htmlspecialchars($m['nama_menu']); ?></h3>
                                        <p class="mt-0.5 text-xs font-bold text-[#8b5a2b]">Rp <?php echo number_format($m['harga'], 0, ',', '.'); ?></p>

                                        <div class="mt-2 flex items-center gap-2">
                                            <label for="<?php echo $qty_id; ?>" class="text-xs font-semibold text-gray-500">Qty:</label>
                                            <?php
                                            $qty_form =$items_form[$m['id']] ?? '0';$qty_form = is_scalar($qty_form) ? (string)$qty_form : '0';
                                            ?>
                                            <input type="number" name="items[<?php echo (int) $m['id']; ?>]" id="<?php echo $qty_id; ?>" min="0" max="2147483647" step="1" value="<?php echo htmlspecialchars($qty_form, ENT_QUOTES, 'UTF-8'); ?>" data-harga="<?php echo (int) $m['harga']; ?>"
                                                class="w-16 rounded-md border bg-white px-2 py-1 text-center text-xs focus:outline-none focus:ring-2 focus:ring-[#8b5a2b]">
                                        </div>
                                        <p class="mt-1 text-xs text-gray-500">Subtotal: <span class="subtotal-menu">Rp 0</span></p>
                                    </div>
                                </article>
                            <?php
                                endwhile;
                            else:
                            ?>
                                <p class="col-span-full py-10 text-center text-sm text-gray-400">
                                    Belum ada menu yang tersedia. Silakan isi daftar menu terlebih dahulu di halaman Menu.
                                </p>
                            <?php endif; ?>
                        </div>
                    </section>
                </div>
            </form>
        </main>
    </div>

    <script>
        const formatRupiah = new Intl.NumberFormat('id-ID');
        const inputJumlahMenu = document.querySelectorAll('[data-harga]');
        const inputUangBayar = document.getElementById('uang_bayar');
        const tampilanKembalian = document.getElementById('nilai-kembalian');
        const pesanValidasiPembayaran = document.getElementById('validasi-pembayaran');
        let totalKeranjang = 0;

        function hitungKeranjang() {
            let jumlahItem = 0;
            let totalTagihan = 0;
            inputJumlahMenu.forEach((input) => {
                const jumlah = Number(input.value);
                const harga = Number(input.dataset.harga);
                const jumlahValid = Number.isSafeInteger(jumlah) && jumlah >= 0 ? jumlah : 0;
                const subtotal = harga * jumlahValid;
                const tampilanSubtotal = input.closest('article').querySelector('.subtotal-menu');
                tampilanSubtotal.textContent = `Rp ${formatRupiah.format(subtotal)}`;
                jumlahItem += jumlahValid;
                totalTagihan += subtotal;
            });
            document.getElementById('jumlah-item').textContent = formatRupiah.format(jumlahItem);
            document.getElementById('total-tagihan').textContent = `Rp ${formatRupiah.format(totalTagihan)}`;
            totalKeranjang = totalTagihan;
            hitungPembayaran();
        }

        function hitungPembayaran() {
            const uangBayar = Number(inputUangBayar.value);
            const uangValid = Number.isSafeInteger(uangBayar) && uangBayar >= 0 ? uangBayar : 0;
            const kembalian = Math.max(uangValid - totalKeranjang, 0);
            tampilanKembalian.textContent = `Rp ${formatRupiah.format(kembalian)}`;
            inputUangBayar.min = String(totalKeranjang);

            let pesan = '';
            if (uangValid < totalKeranjang) {
                pesan = 'Uang dibayarkan harus minimal sebesar total tagihan.';
            }
            inputUangBayar.setCustomValidity(pesan);
            pesanValidasiPembayaran.textContent = pesan;
        }

        // Fitur klik pada kartu menu agar kuantitas otomatis bertambah 1
        document.querySelectorAll('.menu-card').forEach((card) => {
            card.addEventListener('click', function(e) {
                if (e.target.tagName === 'INPUT') return;
                const targetId = this.getAttribute('data-target-id');
                const inputQty = document.getElementById(targetId);
                if (inputQty) {
                    let currentVal = Number(inputQty.value) || 0;
                    inputQty.value = currentVal + 1;
                    hitungKeranjang();
                }
            });
        });

        // Fitur Live Search Menu (Otomatis muncul sesuai huruf yang diketik tanpa enter)
        const searchInput = document.getElementById('cari-menu-input');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                const keyword = this.value.toLowerCase().trim();
                document.querySelectorAll('.menu-card').forEach((card) => {
                    const namaMenu = card.getAttribute('data-nama');
                    if (namaMenu.includes(keyword)) {
                        card.style.display = 'flex'; // Tampilkan kartu jika cocok
                    } else {
                        card.style.display = 'none'; // Sembunyikan kartu jika tidak cocok
                    }
                });
            });
        }

        inputJumlahMenu.forEach((input) => input.addEventListener('input', hitungKeranjang));
        inputUangBayar.addEventListener('input', hitungPembayaran);
        hitungKeranjang();
    </script>
</body>
</html>