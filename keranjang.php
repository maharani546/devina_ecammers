<?php
require_once __DIR__ . '/koneksi.php';

// Tangani aksi update keranjang (+, -, hapus, kosongkan)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = $_POST['aksi'] ?? '';
    $id_produk = (int) ($_POST['id_produk'] ?? 0);

    if ($aksi === 'kosongkan') {
        $_SESSION['keranjang'] = [];
        set_flash('info', 'Keranjang belanja berhasil dikosongkan.');
        redirect_to('keranjang.php');
    }

    if ($id_produk > 0 && isset($_SESSION['keranjang'][$id_produk])) {
        if ($aksi === 'hapus') {
            unset($_SESSION['keranjang'][$id_produk]);
            set_flash('info', 'Produk dihapus dari keranjang.');
            redirect_to('keranjang.php');
        }

        if ($aksi === 'kurang') {
            $qty_sekarang = (int) $_SESSION['keranjang'][$id_produk];
            if ($qty_sekarang > 1) {
                $_SESSION['keranjang'][$id_produk] = $qty_sekarang - 1;
            } else {
                unset($_SESSION['keranjang'][$id_produk]);
                set_flash('info', 'Produk dihapus dari keranjang.');
            }
            redirect_to('keranjang.php');
        }

        if ($aksi === 'tambah') {
            $stmt = mysqli_prepare($conn, 'SELECT nama_produk, stok FROM produk WHERE id_produk = ?');
            mysqli_stmt_bind_param($stmt, 'i', $id_produk);
            mysqli_stmt_execute($stmt);
            $res = mysqli_stmt_get_result($stmt);
            $produk = mysqli_fetch_assoc($res);
            mysqli_stmt_close($stmt);

            if (!$produk || (int) $produk['stok'] <= 0) {
                unset($_SESSION['keranjang'][$id_produk]);
                set_flash('warning', 'Produk sudah tidak tersedia dan dihapus dari keranjang.');
                redirect_to('keranjang.php');
            }

            $qty_sekarang = (int) $_SESSION['keranjang'][$id_produk];
            $stok = (int) $produk['stok'];
            if ($qty_sekarang < $stok) {
                $_SESSION['keranjang'][$id_produk] = $qty_sekarang + 1;
            } else {
                set_flash('warning', 'Jumlah "' . $produk['nama_produk'] . '" sudah mencapai batas stok (' . $stok . ').');
            }
            redirect_to('keranjang.php');
        }
    }

    redirect_to('keranjang.php');
}

// Ambil detail produk yang ada di keranjang dari database
$items_keranjang = [];
$total_belanja = 0;
$total_qty = 0;
$penyesuaian_pesan = [];

if (!empty($_SESSION['keranjang'])) {
    $ids = array_map('intval', array_keys($_SESSION['keranjang']));
    $ids = array_filter($ids, function ($id) {
        return $id > 0;
    });

    if (!empty($ids)) {
        $id_list = implode(',', $ids);
        $sql = "SELECT id_produk, nama_produk, harga, stok, gambar FROM produk WHERE id_produk IN ($id_list)";
        $res = mysqli_query($conn, $sql);
        $produk_map = [];
        if ($res) {
            while ($row = mysqli_fetch_assoc($res)) {
                $produk_map[(int) $row['id_produk']] = $row;
            }
        }

        foreach ($ids as $id) {
            $qty = (int) ($_SESSION['keranjang'][$id] ?? 0);
            if ($qty <= 0 || !isset($produk_map[$id])) {
                unset($_SESSION['keranjang'][$id]);
                continue;
            }

            $prod = $produk_map[$id];
            $stok = (int) $prod['stok'];
            if ($stok <= 0) {
                unset($_SESSION['keranjang'][$id]);
                $penyesuaian_pesan[] = '"' . $prod['nama_produk'] . '" dihapus karena stok habis.';
                continue;
            }

            if ($qty > $stok) {
                $qty = $stok;
                $_SESSION['keranjang'][$id] = $stok;
                $penyesuaian_pesan[] = 'Jumlah "' . $prod['nama_produk'] . '" disesuaikan ke stok maksimal (' . $stok . ').';
            }

            $harga = (int) $prod['harga'];
            $subtotal = $harga * $qty;
            $total_belanja += $subtotal;
            $total_qty += $qty;

            $items_keranjang[] = [
                'id_produk' => $id,
                'nama_produk' => $prod['nama_produk'],
                'harga' => $harga,
                'stok' => $stok,
                'gambar' => $prod['gambar'],
                'jumlah' => $qty,
                'subtotal' => $subtotal,
            ];
        }
    }
}

$page_title = 'Keranjang Belanja — DevinaStore';
$active_page = 'keranjang';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Keranjang Belanja</h1>
        <p class="text-secondary mb-0">Periksa kembali item dan jumlah pesanan sebelum checkout.</p>
    </div>
    <a href="index.php" class="btn btn-outline-secondary">
        <i class="bi bi-arrow-left me-1"></i>Lanjut Belanja
    </a>
</div>

<?php if (!empty($penyesuaian_pesan)): ?>
    <div class="alert alert-warning">
        <ul class="mb-0 ps-3">
            <?php foreach ($penyesuaian_pesan as $msg): ?>
                <li><?= e($msg) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<?php if (empty($items_keranjang)): ?>
    <div class="surface-card p-5 text-center">
        <div class="display-4 text-secondary mb-3"><i class="bi bi-cart-x"></i></div>
        <h2 class="h5 fw-bold">Keranjang Anda masih kosong</h2>
        <p class="text-secondary mb-4">Yuk, jelajahi katalog produk dan temukan barang favorit Anda.</p>
        <a href="index.php" class="btn btn-brand px-4">
            <i class="bi bi-bag me-1"></i>Mulai Belanja
        </a>
    </div>
<?php else: ?>
    <div class="row g-4 align-items-start">
        <div class="col-lg-8">
            <div class="surface-card overflow-hidden">
                <div class="table-responsive">
                    <table class="table align-middle mb-0">
                        <thead class="table-light">
                            <tr>
                                <th class="ps-4">Produk</th>
                                <th>Harga</th>
                                <th class="text-center">Jumlah</th>
                                <th class="text-end">Subtotal</th>
                                <th class="text-center pe-4">Aksi</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($items_keranjang as $item): ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= e(url_gambar($item['gambar'])) ?>" alt="<?= e($item['nama_produk']) ?>" class="thumb-sm">
                                            <div>
                                                <div class="fw-semibold"><?= e($item['nama_produk']) ?></div>
                                                <small class="text-secondary">Stok tersedia: <?= (int) $item['stok'] ?></small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-nowrap"><?= rupiah($item['harga']) ?></td>
                                    <td>
                                        <div class="d-inline-flex align-items-center justify-content-center border rounded-3 bg-light p-1 w-100" style="min-width: 118px;">
                                            <form method="post" action="keranjang.php" class="m-0">
                                                <input type="hidden" name="id_produk" value="<?= (int) $item['id_produk'] ?>">
                                                <input type="hidden" name="aksi" value="kurang">
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-white border-0 px-2"
                                                    title="<?= $item['jumlah'] <= 1 ? 'Hapus dari keranjang' : 'Kurangi jumlah' ?>"
                                                >
                                                    <i class="bi bi-dash-lg"></i>
                                                </button>
                                            </form>

                                            <span class="px-3 fw-bold"><?= (int) $item['jumlah'] ?></span>

                                            <form method="post" action="keranjang.php" class="m-0">
                                                <input type="hidden" name="id_produk" value="<?= (int) $item['id_produk'] ?>">
                                                <input type="hidden" name="aksi" value="tambah">
                                                <button
                                                    type="submit"
                                                    class="btn btn-sm btn-white border-0 px-2"
                                                    title="Tambah jumlah"
                                                    <?= $item['jumlah'] >= $item['stok'] ? 'disabled' : '' ?>
                                                >
                                                    <i class="bi bi-plus-lg"></i>
                                                </button>
                                            </form>
                                        </div>
                                    </td>
                                    <td class="text-end fw-bold text-nowrap"><?= rupiah($item['subtotal']) ?></td>
                                    <td class="text-center pe-4">
                                        <form method="post" action="keranjang.php" class="m-0" onsubmit="return confirm('Hapus produk ini dari keranjang?');">
                                            <input type="hidden" name="id_produk" value="<?= (int) $item['id_produk'] ?>">
                                            <input type="hidden" name="aksi" value="hapus">
                                            <button type="submit" class="btn btn-sm btn-outline-danger" title="Hapus item">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>

                <div class="p-3 bg-light border-top d-flex justify-content-between align-items-center">
                    <small class="text-secondary">Total <?= (int) $total_qty ?> item dalam keranjang</small>
                    <form method="post" action="keranjang.php" class="m-0" onsubmit="return confirm('Kosongkan seluruh keranjang?');">
                        <input type="hidden" name="aksi" value="kosongkan">
                        <button type="submit" class="btn btn-sm btn-outline-secondary">
                            <i class="bi bi-x-circle me-1"></i>Kosongkan Keranjang
                        </button>
                    </form>
                </div>
            </div>
        </div>

        <div class="col-lg-4">
            <div class="surface-card p-4">
                <h2 class="h5 fw-bold mb-3">Ringkasan Belanja</h2>
                <div class="d-flex justify-content-between text-secondary mb-2">
                    <span>Total Barang</span>
                    <span><?= (int) $total_qty ?> pcs</span>
                </div>
                <div class="d-flex justify-content-between text-secondary mb-3">
                    <span>Biaya Layanan</span>
                    <span class="text-success fw-semibold">Gratis</span>
                </div>
                <hr>
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <span class="fw-bold">Total Belanja</span>
                    <span class="fs-4 fw-bold text-primary"><?= rupiah($total_belanja) ?></span>
                </div>
                <a href="checkout.php" class="btn btn-brand w-100 py-2 fw-semibold">
                    Lanjut ke Checkout <i class="bi bi-arrow-right ms-1"></i>
                </a>
            </div>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
