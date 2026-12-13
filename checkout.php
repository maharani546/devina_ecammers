<?php
require_once __DIR__ . '/koneksi.php';

if (empty($_SESSION['keranjang'])) {
    set_flash('info', 'Keranjang Anda masih kosong. Silakan pilih produk terlebih dahulu.');
    redirect_to('keranjang.php');
}

// Ambil item keranjang saat ini untuk validasi & ringkasan
$ids = array_filter(array_map('intval', array_keys($_SESSION['keranjang'])), function ($id) {
    return $id > 0;
});

if (empty($ids)) {
    $_SESSION['keranjang'] = [];
    set_flash('info', 'Keranjang Anda kosong.');
    redirect_to('keranjang.php');
}

$id_list = implode(',', $ids);
$res = mysqli_query($conn, "SELECT id_produk, nama_produk, harga, stok, gambar FROM produk WHERE id_produk IN ($id_list)");
$produk_map = [];
if ($res) {
    while ($row = mysqli_fetch_assoc($res)) {
        $produk_map[(int) $row['id_produk']] = $row;
    }
}

$items_checkout = [];
$total_bayar = 0;

foreach ($ids as $id) {
    $qty = (int) ($_SESSION['keranjang'][$id] ?? 0);
    if ($qty <= 0 || !isset($produk_map[$id])) {
        set_flash('warning', 'Beberapa produk di keranjang sudah tidak tersedia. Silakan periksa keranjang.');
        redirect_to('keranjang.php');
    }
    $prod = $produk_map[$id];
    if ($qty > (int) $prod['stok']) {
        set_flash('warning', 'Stok "' . $prod['nama_produk'] . '" tidak mencukupi. Silakan sesuaikan jumlah di keranjang.');
        redirect_to('keranjang.php');
    }
    $subtotal = (int) $prod['harga'] * $qty;
    $total_bayar += $subtotal;
    $items_checkout[] = [
        'id_produk' => $id,
        'nama_produk' => $prod['nama_produk'],
        'harga' => (int) $prod['harga'],
        'stok' => (int) $prod['stok'],
        'gambar' => $prod['gambar'],
        'jumlah' => $qty,
        'subtotal' => $subtotal,
    ];
}

$errors = [];
$nama_pembeli = '';
$no_hp = '';
$alamat = '';
$metode_pembayaran = 'Transfer Bank';
$allowed_methods = ['Transfer Bank', 'QRIS/E-Wallet', 'COD'];

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['proses_checkout'])) {
    $nama_pembeli = trim($_POST['nama_pembeli'] ?? '');
    $no_hp = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $metode_pembayaran = trim($_POST['metode_pembayaran'] ?? '');

    if ($nama_pembeli === '' || mb_strlen($nama_pembeli) > 100) {
        $errors[] = 'Nama lengkap wajib diisi (maksimal 100 karakter).';
    }
    if ($no_hp === '' || !preg_match('/^[0-9+\-\s]{8,20}$/', $no_hp)) {
        $errors[] = 'Nomor HP wajib diisi dengan format angka yang valid (8–20 digit).';
    }
    if ($alamat === '') {
        $errors[] = 'Alamat lengkap pengiriman wajib diisi.';
    }
    if (!in_array($metode_pembayaran, $allowed_methods, true)) {
        $errors[] = 'Pilih metode pembayaran yang valid.';
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            $locked_items = [];
            $server_total = 0;

            $stmt_lock = mysqli_prepare($conn, 'SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ? FOR UPDATE');
            foreach ($items_checkout as $item) {
                $pid = $item['id_produk'];
                $qty = $item['jumlah'];
                mysqli_stmt_bind_param($stmt_lock, 'i', $pid);
                mysqli_stmt_execute($stmt_lock);
                $res_lock = mysqli_stmt_get_result($stmt_lock);
                $prod_db = mysqli_fetch_assoc($res_lock);

                if (!$prod_db || (int) $prod_db['stok'] < $qty) {
                    throw new RuntimeException('Stok untuk "' . ($prod_db['nama_produk'] ?? 'Produk') . '" tidak mencukupi.');
                }

                $sub = (int) $prod_db['harga'] * $qty;
                $server_total += $sub;
                $locked_items[] = [
                    'id_produk' => $pid,
                    'jumlah' => $qty,
                    'subtotal' => $sub,
                ];
            }
            mysqli_stmt_close($stmt_lock);

            // Simpan ke tabel pesanan
            $stmt_order = mysqli_prepare(
                $conn,
                'INSERT INTO pesanan (nama_pembeli, no_hp, alamat, metode_pembayaran, total_bayar) VALUES (?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($stmt_order, 'ssssi', $nama_pembeli, $no_hp, $alamat, $metode_pembayaran, $server_total);
            if (!mysqli_stmt_execute($stmt_order)) {
                throw new RuntimeException('Gagal menyimpan data pesanan.');
            }
            $id_pesanan = (int) mysqli_insert_id($conn);
            mysqli_stmt_close($stmt_order);

            // Simpan ke detail_pesanan & kurangi stok produk
            $stmt_detail = mysqli_prepare(
                $conn,
                'INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, subtotal) VALUES (?, ?, ?, ?)'
            );
            $stmt_stok = mysqli_prepare(
                $conn,
                'UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?'
            );

            foreach ($locked_items as $li) {
                mysqli_stmt_bind_param($stmt_detail, 'iiii', $id_pesanan, $li['id_produk'], $li['jumlah'], $li['subtotal']);
                if (!mysqli_stmt_execute($stmt_detail)) {
                    throw new RuntimeException('Gagal menyimpan detail pesanan.');
                }

                mysqli_stmt_bind_param($stmt_stok, 'iii', $li['jumlah'], $li['id_produk'], $li['jumlah']);
                if (!mysqli_stmt_execute($stmt_stok) || mysqli_stmt_affected_rows($stmt_stok) !== 1) {
                    throw new RuntimeException('Gagal memperbarui stok produk.');
                }
            }
            mysqli_stmt_close($stmt_detail);
            mysqli_stmt_close($stmt_stok);

            mysqli_commit($conn);

            // Kosongkan keranjang dan arahkan ke nota
            $_SESSION['keranjang'] = [];
            set_flash('success', 'Pesanan berhasil dibuat! Berikut adalah nota transaksi Anda.');
            redirect_to('nota.php?id=' . $id_pesanan);
        } catch (Throwable $ex) {
            mysqli_rollback($conn);
            $errors[] = $ex->getMessage();
        }
    }
}

$page_title = 'Checkout Pesanan — DevinaStore';
$active_page = 'checkout';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Checkout Pesanan</h1>
        <p class="text-secondary mb-0">Lengkapi data pengiriman dan pilih metode pembayaran.</p>
    </div>
    <a href="keranjang.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Kembali ke Keranjang
    </a>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Gagal memproses checkout:</strong>
        <ul class="mb-0 mt-1 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<form method="post" action="checkout.php">
    <div class="row g-4 align-items-start">
        <div class="col-lg-7">
            <div class="surface-card p-4">
                <h2 class="h5 fw-bold mb-3"><i class="bi bi-person-lines-fill text-primary me-2"></i>Data Pembeli</h2>

                <div class="mb-3">
                    <label for="nama_pembeli" class="form-label fw-semibold">Nama Lengkap</label>
                    <input
                        type="text"
                        class="form-control"
                        id="nama_pembeli"
                        name="nama_pembeli"
                        maxlength="100"
                        required
                        placeholder="Contoh: Budi Santoso"
                        value="<?= e($nama_pembeli) ?>"
                    >
                </div>

                <div class="mb-3">
                    <label for="no_hp" class="form-label fw-semibold">Nomor HP / WhatsApp</label>
                    <input
                        type="text"
                        class="form-control"
                        id="no_hp"
                        name="no_hp"
                        maxlength="20"
                        required
                        placeholder="Contoh: 081234567890"
                        value="<?= e($no_hp) ?>"
                    >
                </div>

                <div class="mb-4">
                    <label for="alamat" class="form-label fw-semibold">Alamat Lengkap Pengiriman</label>
                    <textarea
                        class="form-control"
                        id="alamat"
                        name="alamat"
                        rows="3"
                        required
                        placeholder="Nama jalan, nomor rumah, RT/RW, kelurahan, kecamatan, kota, kode pos..."
                    ><?= e($alamat) ?></textarea>
                </div>

                <h2 class="h5 fw-bold mb-3"><i class="bi bi-credit-card-2-front text-primary me-2"></i>Metode Pembayaran</h2>
                <div class="d-grid gap-2">
                    <?php
                    $metode_info = [
                        'Transfer Bank' => ['icon' => 'bi-bank', 'desc' => 'BCA / Mandiri / BNI / BRI Virtual Account'],
                        'QRIS/E-Wallet' => ['icon' => 'bi-qr-code-scan', 'desc' => 'QRIS, GoPay, OVO, DANA, ShopeePay'],
                        'COD' => ['icon' => 'bi-cash-stack', 'desc' => 'Bayar tunai langsung saat kurir tiba'],
                    ];
                    foreach ($metode_info as $val => $meta):
                    ?>
                        <label class="payment-option d-flex align-items-center gap-3">
                            <input
                                type="radio"
                                name="metode_pembayaran"
                                value="<?= e($val) ?>"
                                class="form-check-input mt-0"
                                <?= $metode_pembayaran === $val ? 'checked' : '' ?>
                                required
                            >
                            <span class="fs-4 text-primary"><i class="bi <?= e($meta['icon']) ?>"></i></span>
                            <span>
                                <span class="d-block fw-semibold"><?= e($val) ?></span>
                                <small class="text-secondary"><?= e($meta['desc']) ?></small>
                            </span>
                        </label>
                    <?php endforeach; ?>
                </div>
            </div>
        </div>

        <div class="col-lg-5">
            <div class="surface-card p-4">
                <h2 class="h5 fw-bold mb-3">Ringkasan Pesanan</h2>
                <div class="d-flex flex-column gap-3 mb-3">
                    <?php foreach ($items_checkout as $item): ?>
                        <div class="d-flex justify-content-between align-items-center gap-3">
                            <div class="d-flex align-items-center gap-2">
                                <img src="<?= e(url_gambar($item['gambar'])) ?>" alt="<?= e($item['nama_produk']) ?>" class="thumb-sm">
                                <div>
                                    <div class="fw-semibold small"><?= e($item['nama_produk']) ?></div>
                                    <small class="text-secondary"><?= (int) $item['jumlah'] ?> &times; <?= rupiah($item['harga']) ?></small>
                                </div>
                            </div>
                            <span class="fw-semibold text-nowrap"><?= rupiah($item['subtotal']) ?></span>
                        </div>
                    <?php endforeach; ?>
                </div>

                <hr>
                <div class="d-flex justify-content-between text-secondary mb-2">
                    <span>Ongkos Kirim</span>
                    <span class="text-success fw-semibold">Gratis</span>
                </div>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fw-bold fs-6">Total Bayar</span>
                    <span class="fs-4 fw-bold text-primary"><?= rupiah($total_bayar) ?></span>
                </div>

                <button type="submit" name="proses_checkout" class="btn btn-brand w-100 py-2 fw-semibold">
                    <i class="bi bi-bag-check me-1"></i>Buat Pesanan Sekarang
                </button>
            </div>
        </div>
    </div>
</form>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
