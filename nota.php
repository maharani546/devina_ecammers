<?php
require_once __DIR__ . '/koneksi.php';

$id_pesanan = isset($_GET['id']) ? (int) $_GET['id'] : 0;
$pesanan = null;
$detail_items = [];

if ($id_pesanan > 0) {
    $stmt = mysqli_prepare($conn, 'SELECT * FROM pesanan WHERE id_pesanan = ?');
    mysqli_stmt_bind_param($stmt, 'i', $id_pesanan);
    mysqli_stmt_execute($stmt);
    $res = mysqli_stmt_get_result($stmt);
    $pesanan = mysqli_fetch_assoc($res);
    mysqli_stmt_close($stmt);

    if ($pesanan) {
        $stmt_det = mysqli_prepare(
            $conn,
            'SELECT dp.jumlah, dp.subtotal, p.nama_produk, p.harga
             FROM detail_pesanan dp
             LEFT JOIN produk p ON dp.id_produk = p.id_produk
             WHERE dp.id_pesanan = ?
             ORDER BY dp.id_detail ASC'
        );
        mysqli_stmt_bind_param($stmt_det, 'i', $id_pesanan);
        mysqli_stmt_execute($stmt_det);
        $res_det = mysqli_stmt_get_result($stmt_det);
        while ($row = mysqli_fetch_assoc($res_det)) {
            $detail_items[] = $row;
        }
        mysqli_stmt_close($stmt_det);
    }
}

$page_title = $pesanan ? 'Nota #INV-' . str_pad((string) $id_pesanan, 4, '0', STR_PAD_LEFT) . ' — DevinaStore' : 'Nota Tidak Ditemukan';
$active_page = 'nota';
require_once __DIR__ . '/includes/header.php';
?>

<?php if (!$pesanan): ?>
    <div class="surface-card p-5 text-center mx-auto" style="max-width: 540px;">
        <div class="display-4 text-danger mb-3"><i class="bi bi-receipt"></i></div>
        <h1 class="h4 fw-bold">Nota Transaksi Tidak Ditemukan</h1>
        <p class="text-secondary mb-4">Nomor pesanan tidak valid atau data transaksi tidak tersedia.</p>
        <a href="index.php" class="btn btn-brand">Kembali ke Katalog</a>
    </div>
<?php else: ?>
    <div class="d-flex justify-content-between align-items-center mb-3 mx-auto no-print" style="max-width: 820px;">
        <a href="index.php" class="btn btn-outline-secondary">
            <i class="bi bi-arrow-left me-1"></i>Kembali Belanja
        </a>
        <div class="d-flex gap-2">
            <a href="admin.php#daftar-pesanan" class="btn btn-outline-primary">
                <i class="bi bi-list-ul me-1"></i>Daftar Pesanan
            </a>
            <button type="button" onclick="window.print()" class="btn btn-brand">
                <i class="bi bi-printer me-1"></i>Cetak Nota
            </button>
        </div>
    </div>

    <div class="invoice-sheet p-4 p-md-5 shadow-sm">
        <div class="d-flex flex-column flex-md-row justify-content-between align-items-start gap-3 border-bottom pb-4 mb-4">
            <div>
                <div class="d-flex align-items-center gap-2 mb-2">
                    <span class="navbar-brand-mark"><i class="bi bi-bag-check-fill"></i></span>
                    <span class="fs-4 fw-bold">Devina<span class="text-primary">Store</span></span>
                </div>
                <p class="text-secondary small mb-0">Bukti Transaksi Resmi E-Commerce</p>
            </div>
            <div class="text-md-end">
                <span class="badge bg-success-subtle text-success rounded-pill px-3 py-2 mb-2 fw-semibold">
                    <i class="bi bi-check-circle-fill me-1"></i>Pesanan Tercatat
                </span>
                <h1 class="h4 fw-bold mb-1">INVOICE #INV-<?= str_pad((string) $pesanan['id_pesanan'], 4, '0', STR_PAD_LEFT) ?></h1>
                <small class="text-secondary">
                    Tanggal: <?= e(date('d M Y, H:i', strtotime($pesanan['tanggal_pesan']))) ?> WIB
                </small>
            </div>
        </div>

        <div class="row g-4 mb-4">
            <div class="col-md-7">
                <div class="text-uppercase text-secondary small fw-bold mb-2">Informasi Pembeli</div>
                <div class="fw-bold fs-6"><?= e($pesanan['nama_pembeli']) ?></div>
                <div class="text-secondary small mb-1"><i class="bi bi-telephone me-1"></i><?= e($pesanan['no_hp']) ?></div>
                <div class="text-secondary small"><i class="bi bi-geo-alt me-1"></i><?= nl2br(e($pesanan['alamat'])) ?></div>
            </div>
            <div class="col-md-5 text-md-end">
                <div class="text-uppercase text-secondary small fw-bold mb-2">Metode Pembayaran</div>
                <span class="badge bg-primary-subtle text-primary fs-6 px-3 py-2">
                    <?= e($pesanan['metode_pembayaran']) ?>
                </span>
            </div>
        </div>

        <div class="table-responsive mb-4">
            <table class="table table-bordered align-middle mb-0">
                <thead class="table-light">
                    <tr>
                        <th style="width: 48px;" class="text-center">No</th>
                        <th>Nama Produk</th>
                        <th class="text-end">Harga Satuan</th>
                        <th class="text-center">Jumlah</th>
                        <th class="text-end">Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($detail_items)): ?>
                        <tr>
                            <td colspan="5" class="text-center text-secondary py-3">Detail produk tidak tersedia.</td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($detail_items as $idx => $item): ?>
                            <?php
                            $harga_satuan = isset($item['harga']) ? (int) $item['harga'] : ((int) $item['jumlah'] > 0 ? (int) ($item['subtotal'] / $item['jumlah']) : 0);
                            ?>
                            <tr>
                                <td class="text-center"><?= $idx + 1 ?></td>
                                <td class="fw-semibold"><?= e($item['nama_produk'] ?? 'Produk telah dihapus') ?></td>
                                <td class="text-end text-nowrap"><?= rupiah($harga_satuan) ?></td>
                                <td class="text-center"><?= (int) $item['jumlah'] ?></td>
                                <td class="text-end fw-semibold text-nowrap"><?= rupiah($item['subtotal']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
                <tfoot>
                    <tr class="table-light">
                        <th colspan="4" class="text-end fs-5">Total Bayar</th>
                        <th class="text-end fs-5 text-primary text-nowrap"><?= rupiah($pesanan['total_bayar']) ?></th>
                    </tr>
                </tfoot>
            </table>
        </div>

        <div class="bg-light rounded-3 p-3 small text-secondary d-flex flex-column flex-sm-row justify-content-between gap-2">
            <span>Terima kasih telah berbelanja di <strong>DevinaStore</strong>.</span>
            <span>Simpan nota ini sebagai bukti transaksi yang sah.</span>
        </div>
    </div>
<?php endif; ?>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
