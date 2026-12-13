<?php
require_once __DIR__ . '/koneksi.php';

$cari = trim($_GET['cari'] ?? '');

// Proses tambah ke keranjang dengan validasi stok
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['tambah_keranjang'])) {
    $id_produk = (int) ($_POST['id_produk'] ?? 0);
    $jumlah_tambah = max(1, (int) ($_POST['jumlah'] ?? 1));
    $redirect_cari = trim($_POST['cari_aktif'] ?? '');
    $redirect_url = 'index.php' . ($redirect_cari !== '' ? '?cari=' . urlencode($redirect_cari) : '');

    if ($id_produk <= 0) {
        set_flash('danger', 'Produk tidak valid.');
        redirect_to($redirect_url);
    }

    $stmt = mysqli_prepare($conn, 'SELECT id_produk, nama_produk, stok FROM produk WHERE id_produk = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id_produk);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $produk = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if (!$produk) {
        set_flash('danger', 'Produk tidak ditemukan.');
        redirect_to($redirect_url);
    }

    $stok_tersedia = (int) $produk['stok'];
    $qty_di_keranjang = (int) ($_SESSION['keranjang'][$id_produk] ?? 0);

    if ($stok_tersedia <= 0) {
        set_flash('warning', 'Maaf, stok "' . $produk['nama_produk'] . '" sedang habis.');
        redirect_to($redirect_url);
    }

    if (($qty_di_keranjang + $jumlah_tambah) > $stok_tersedia) {
        $sisa_boleh = max(0, $stok_tersedia - $qty_di_keranjang);
        if ($sisa_boleh === 0) {
            set_flash('warning', 'Jumlah "' . $produk['nama_produk'] . '" di keranjang sudah mencapai batas maksimal stok (' . $stok_tersedia . ').');
        } else {
            set_flash('warning', 'Stok "' . $produk['nama_produk'] . '" tidak mencukupi. Maksimal bisa menambah ' . $sisa_boleh . ' lagi.');
        }
        redirect_to($redirect_url);
    }

    $_SESSION['keranjang'][$id_produk] = $qty_di_keranjang + $jumlah_tambah;
    set_flash('success', '"' . $produk['nama_produk'] . '" berhasil ditambahkan ke keranjang.');
    redirect_to($redirect_url);
}

// Ambil daftar produk (dengan filter pencarian jika ada)
$produk_list = [];
if ($cari !== '') {
    $keyword = '%' . $cari . '%';
    $stmt = mysqli_prepare($conn, 'SELECT * FROM produk WHERE nama_produk LIKE ? OR deskripsi LIKE ? ORDER BY id_produk DESC');
    mysqli_stmt_bind_param($stmt, 'ss', $keyword, $keyword);
    mysqli_stmt_execute($stmt);
    $result = mysqli_stmt_get_result($stmt);
    while ($row = mysqli_fetch_assoc($result)) {
        $produk_list[] = $row;
    }
    mysqli_stmt_close($stmt);
} else {
    $result = mysqli_query($conn, 'SELECT * FROM produk ORDER BY id_produk DESC');
    if ($result) {
        while ($row = mysqli_fetch_assoc($result)) {
            $produk_list[] = $row;
        }
    }
}

$page_title = 'Katalog Produk — DevinaStore';
$active_page = 'index';
require_once __DIR__ . '/includes/header.php';
?>

<section class="hero-banner p-4 p-md-5 mb-4">
    <div class="row align-items-center g-4">
        <div class="col-lg-7">
            <span class="badge bg-primary-subtle text-primary rounded-pill px-3 py-2 mb-3 fw-semibold">
                <i class="bi bi-stars me-1"></i>Belanja Mudah &amp; Terpercaya
            </span>
            <h1 class="display-6 fw-bold mb-2">Temukan Produk Pilihan Terbaik Anda</h1>
            <p class="text-secondary mb-0">
                Katalog terkurasi dengan stok real-time, proses keranjang cepat, dan pembayaran fleksibel via Transfer Bank, QRIS/E-Wallet, maupun COD.
            </p>
        </div>
        <div class="col-lg-5">
            <form method="get" action="index.php" class="bg-white p-2 rounded-4 border shadow-sm">
                <div class="input-group">
                    <span class="input-group-text bg-transparent border-0 text-secondary">
                        <i class="bi bi-search"></i>
                    </span>
                    <input
                        type="text"
                        name="cari"
                        class="form-control border-0 shadow-none"
                        placeholder="Cari nama atau deskripsi produk..."
                        value="<?= e($cari) ?>"
                    >
                    <?php if ($cari !== ''): ?>
                        <a href="index.php" class="btn btn-light border-0 text-secondary" title="Reset pencarian">
                            <i class="bi bi-x-lg"></i>
                        </a>
                    <?php endif; ?>
                    <button type="submit" class="btn btn-brand rounded-3 px-3 fw-semibold">Cari</button>
                </div>
            </form>
        </div>
    </div>
</section>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
    <div>
        <h2 class="h5 fw-bold mb-0">
            <?php if ($cari !== ''): ?>
                Hasil pencarian untuk "<?= e($cari) ?>"
            <?php else: ?>
                Semua Produk
            <?php endif; ?>
        </h2>
        <small class="text-secondary">Menampilkan <?= count($produk_list) ?> produk</small>
    </div>
    <?php if (hitung_total_item_keranjang() > 0): ?>
        <a href="keranjang.php" class="btn btn-sm btn-outline-primary rounded-pill px-3">
            <i class="bi bi-cart-check me-1"></i>Lihat Keranjang (<?= hitung_total_item_keranjang() ?> item)
        </a>
    <?php endif; ?>
</div>

<?php if (empty($produk_list)): ?>
    <div class="surface-card p-5 text-center">
        <div class="display-4 text-secondary mb-3"><i class="bi bi-search"></i></div>
        <h3 class="h5 fw-bold">Produk tidak ditemukan</h3>
        <p class="text-secondary mb-3">
            <?= $cari !== '' ? 'Tidak ada produk yang cocok dengan kata kunci "' . e($cari) . '".' : 'Belum ada produk yang tersedia di katalog.' ?>
        </p>
        <?php if ($cari !== ''): ?>
            <a href="index.php" class="btn btn-brand">Tampilkan Semua Produk</a>
        <?php else: ?>
            <a href="admin.php" class="btn btn-brand">Tambah Produk di Admin</a>
        <?php endif; ?>
    </div>
<?php else: ?>
    <div class="row row-cols-1 row-cols-sm-2 row-cols-lg-4 g-4">
        <?php foreach ($produk_list as $p): ?>
            <?php
            $id = (int) $p['id_produk'];
            $stok = (int) $p['stok'];
            $di_keranjang = (int) ($_SESSION['keranjang'][$id] ?? 0);
            $sisa_bisa_tambah = max(0, $stok - $di_keranjang);
            $img_url = url_gambar($p['gambar'] ?? '');
            ?>
            <div class="col">
                <div class="card product-card h-100">
                    <div class="product-img-wrap">
                        <img src="<?= e($img_url) ?>" alt="<?= e($p['nama_produk']) ?>" loading="lazy">
                        <span class="position-absolute top-0 end-0 m-2 badge rounded-pill <?= $stok > 5 ? 'bg-success' : ($stok > 0 ? 'bg-warning text-dark' : 'bg-danger') ?>">
                            <?php if ($stok <= 0): ?>
                                Habis
                            <?php elseif ($stok <= 5): ?>
                                Sisa <?= $stok ?>
                            <?php else: ?>
                                Stok: <?= $stok ?>
                            <?php endif; ?>
                        </span>
                    </div>
                    <div class="card-body d-flex flex-column">
                        <h3 class="h6 fw-bold mb-1"><?= e($p['nama_produk']) ?></h3>
                        <p class="text-secondary small product-desc-clamp mb-3">
                            <?= e($p['deskripsi'] ?: 'Tidak ada deskripsi produk.') ?>
                        </p>

                        <div class="mt-auto">
                            <div class="d-flex justify-content-between align-items-center mb-3">
                                <span class="fs-5 fw-bold text-primary"><?= rupiah($p['harga']) ?></span>
                                <?php if ($di_keranjang > 0): ?>
                                    <span class="badge bg-primary-subtle text-primary rounded-pill">
                                        Di keranjang: <?= $di_keranjang ?>
                                    </span>
                                <?php endif; ?>
                            </div>

                            <div class="d-flex gap-2">
                                <form method="post" action="index.php" class="flex-grow-1">
                                    <input type="hidden" name="id_produk" value="<?= $id ?>">
                                    <input type="hidden" name="jumlah" value="1">
                                    <input type="hidden" name="cari_aktif" value="<?= e($cari) ?>">
                                    <button
                                        type="submit"
                                        name="tambah_keranjang"
                                        class="btn btn-brand w-100 btn-sm py-2 fw-semibold"
                                        <?= ($stok <= 0 || $sisa_bisa_tambah <= 0) ? 'disabled' : '' ?>
                                    >
                                        <i class="bi bi-cart-plus me-1"></i>
                                        <?php if ($stok <= 0): ?>
                                            Stok Habis
                                        <?php elseif ($sisa_bisa_tambah <= 0): ?>
                                            Maks. Stok
                                        <?php else: ?>
                                            Tambah
                                        <?php endif; ?>
                                    </button>
                                </form>
                                <button
                                    type="button"
                                    class="btn btn-outline-secondary btn-sm px-3 btn-detail-produk"
                                    data-bs-toggle="modal"
                                    data-bs-target="#detailProdukModal"
                                    data-id="<?= $id ?>"
                                    data-nama="<?= e($p['nama_produk']) ?>"
                                    data-harga="<?= e(rupiah($p['harga'])) ?>"
                                    data-stok="<?= $stok ?>"
                                    data-sisa="<?= $sisa_bisa_tambah ?>"
                                    data-deskripsi="<?= e($p['deskripsi'] ?: 'Tidak ada deskripsi produk.') ?>"
                                    data-gambar="<?= e($img_url) ?>"
                                    title="Lihat detail"
                                >
                                    <i class="bi bi-eye"></i>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<!-- Modal Detail Produk -->
<div class="modal fade" id="detailProdukModal" tabindex="-1" aria-labelledby="detailModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg">
        <div class="modal-content border-0 rounded-4 overflow-hidden">
            <div class="modal-header border-bottom">
                <h5 class="modal-title fw-bold" id="detailModalLabel">Detail Produk</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Tutup"></button>
            </div>
            <div class="modal-body p-4">
                <div class="row g-4 align-items-center">
                    <div class="col-md-5">
                        <img id="modalGambar" src="" alt="" class="img-fluid rounded-3 border w-100" style="aspect-ratio:4/3;object-fit:cover;">
                    </div>
                    <div class="col-md-7">
                        <span id="modalStokBadge" class="badge mb-2"></span>
                        <h4 id="modalNama" class="fw-bold mb-2"></h4>
                        <div id="modalHarga" class="fs-4 fw-bold text-primary mb-3"></div>
                        <p id="modalDeskripsi" class="text-secondary mb-4"></p>

                        <form method="post" action="index.php" class="d-flex align-items-center gap-2">
                            <input type="hidden" name="id_produk" id="modalIdProduk" value="">
                            <input type="hidden" name="cari_aktif" value="<?= e($cari) ?>">
                            <input type="number" name="jumlah" id="modalJumlah" value="1" min="1" class="form-control" style="max-width: 90px;">
                            <button type="submit" name="tambah_keranjang" id="modalSubmitBtn" class="btn btn-brand flex-grow-1 fw-semibold">
                                <i class="bi bi-cart-plus me-1"></i>Tambah ke Keranjang
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function () {
    const detailModal = document.getElementById('detailProdukModal');
    if (!detailModal) return;

    detailModal.addEventListener('show.bs.modal', function (event) {
        const btn = event.relatedTarget;
        const id = btn.getAttribute('data-id');
        const nama = btn.getAttribute('data-nama');
        const harga = btn.getAttribute('data-harga');
        const stok = parseInt(btn.getAttribute('data-stok'), 10);
        const sisa = parseInt(btn.getAttribute('data-sisa'), 10);
        const deskripsi = btn.getAttribute('data-deskripsi');
        const gambar = btn.getAttribute('data-gambar');

        document.getElementById('modalIdProduk').value = id;
        document.getElementById('modalNama').textContent = nama;
        document.getElementById('modalHarga').textContent = harga;
        document.getElementById('modalDeskripsi').textContent = deskripsi;
        document.getElementById('modalGambar').src = gambar;
        document.getElementById('modalGambar').alt = nama;

        const badge = document.getElementById('modalStokBadge');
        const qtyInput = document.getElementById('modalJumlah');
        const submitBtn = document.getElementById('modalSubmitBtn');

        if (stok <= 0) {
            badge.className = 'badge bg-danger mb-2';
            badge.textContent = 'Stok Habis';
            qtyInput.disabled = true;
            submitBtn.disabled = true;
        } else if (sisa <= 0) {
            badge.className = 'badge bg-warning text-dark mb-2';
            badge.textContent = 'Stok: ' + stok + ' (Maksimal di keranjang)';
            qtyInput.disabled = true;
            submitBtn.disabled = true;
        } else {
            badge.className = 'badge bg-success-subtle text-success mb-2';
            badge.textContent = 'Stok Tersedia: ' + stok;
            qtyInput.disabled = false;
            qtyInput.value = 1;
            qtyInput.max = sisa;
            submitBtn.disabled = false;
        }
    });
});
</script>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
