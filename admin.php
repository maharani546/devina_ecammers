<?php
require_once __DIR__ . '/koneksi.php';

/**
 * Helper upload gambar produk opsional ke assets/img/.
 */
function handle_upload_gambar($field_name, &$errors)
{
    if (!isset($_FILES[$field_name]) || $_FILES[$field_name]['error'] === UPLOAD_ERR_NO_FILE) {
        return null;
    }

    $file = $_FILES[$field_name];
    if ($file['error'] !== UPLOAD_ERR_OK) {
        $errors[] = 'Gagal mengunggah file gambar (kode error: ' . (int) $file['error'] . ').';
        return null;
    }

    if ($file['size'] > 2 * 1024 * 1024) {
        $errors[] = 'Ukuran file gambar maksimal 2 MB.';
        return null;
    }

    $ext = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
    $allowed_ext = ['jpg', 'jpeg', 'png', 'webp', 'gif', 'svg'];
    if (!in_array($ext, $allowed_ext, true)) {
        $errors[] = 'Format gambar tidak didukung. Gunakan JPG, PNG, WEBP, GIF, atau SVG.';
        return null;
    }

    $upload_dir = __DIR__ . '/assets/img';
    if (!is_dir($upload_dir)) {
        mkdir($upload_dir, 0755, true);
    }

    $filename = 'produk_' . date('Ymd_His') . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    $target = $upload_dir . '/' . $filename;

    if (!move_uploaded_file($file['tmp_name'], $target)) {
        $errors[] = 'Gagal menyimpan file gambar ke server.';
        return null;
    }

    return 'assets/img/' . $filename;
}

$errors = [];
$edit_mode = false;
$form_data = [
    'id_produk' => 0,
    'nama_produk' => '',
    'harga' => '',
    'stok' => '',
    'deskripsi' => '',
    'gambar' => '',
];

// Handle Delete Produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['hapus_produk'])) {
    $id_hapus = (int) ($_POST['id_produk'] ?? 0);
    if ($id_hapus > 0) {
        $stmt = mysqli_prepare($conn, 'DELETE FROM produk WHERE id_produk = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id_hapus);
        if (mysqli_stmt_execute($stmt) && mysqli_stmt_affected_rows($stmt) > 0) {
            // Bersihkan jika ada di session keranjang
            unset($_SESSION['keranjang'][$id_hapus]);
            set_flash('success', 'Produk berhasil dihapus.');
        } else {
            set_flash('danger', 'Produk tidak ditemukan atau gagal dihapus.');
        }
        mysqli_stmt_close($stmt);
    }
    redirect_to('admin.php');
}

// Handle Create / Update Produk
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['simpan_produk'])) {
    $id_produk = (int) ($_POST['id_produk'] ?? 0);
    $edit_mode = $id_produk > 0;

    $nama_produk = trim($_POST['nama_produk'] ?? '');
    $harga_raw = trim($_POST['harga'] ?? '');
    $stok_raw = trim($_POST['stok'] ?? '');
    $deskripsi = trim($_POST['deskripsi'] ?? '');
    $gambar = trim($_POST['gambar'] ?? '');

    $form_data = [
        'id_produk' => $id_produk,
        'nama_produk' => $nama_produk,
        'harga' => $harga_raw,
        'stok' => $stok_raw,
        'deskripsi' => $deskripsi,
        'gambar' => $gambar,
    ];

    if ($nama_produk === '' || mb_strlen($nama_produk) > 150) {
        $errors[] = 'Nama produk wajib diisi (maksimal 150 karakter).';
    }
    if ($harga_raw === '' || !is_numeric($harga_raw) || (int) $harga_raw < 0) {
        $errors[] = 'Harga produk harus berupa angka 0 atau lebih.';
    }
    if ($stok_raw === '' || !is_numeric($stok_raw) || (int) $stok_raw < 0) {
        $errors[] = 'Stok produk harus berupa angka 0 atau lebih.';
    }
    if (mb_strlen($gambar) > 255) {
        $errors[] = 'Path/URL gambar maksimal 255 karakter.';
    }

    $uploaded_path = handle_upload_gambar('gambar_file', $errors);
    if ($uploaded_path !== null) {
        $gambar = $uploaded_path;
        $form_data['gambar'] = $gambar;
    }

    if (empty($errors)) {
        $harga = (int) $harga_raw;
        $stok = (int) $stok_raw;

        if ($edit_mode) {
            $stmt = mysqli_prepare(
                $conn,
                'UPDATE produk SET nama_produk = ?, harga = ?, stok = ?, deskripsi = ?, gambar = ? WHERE id_produk = ?'
            );
            mysqli_stmt_bind_param($stmt, 'siissi', $nama_produk, $harga, $stok, $deskripsi, $gambar, $id_produk);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                set_flash('success', 'Data produk "' . $nama_produk . '" berhasil diperbarui.');
                redirect_to('admin.php');
            }
            $errors[] = 'Gagal memperbarui produk: ' . mysqli_error($conn);
            mysqli_stmt_close($stmt);
        } else {
            $stmt = mysqli_prepare(
                $conn,
                'INSERT INTO produk (nama_produk, harga, stok, deskripsi, gambar) VALUES (?, ?, ?, ?, ?)'
            );
            mysqli_stmt_bind_param($stmt, 'siiss', $nama_produk, $harga, $stok, $deskripsi, $gambar);
            if (mysqli_stmt_execute($stmt)) {
                mysqli_stmt_close($stmt);
                set_flash('success', 'Produk baru "' . $nama_produk . '" berhasil ditambahkan.');
                redirect_to('admin.php');
            }
            $errors[] = 'Gagal menambahkan produk: ' . mysqli_error($conn);
            mysqli_stmt_close($stmt);
        }
    }
} elseif (isset($_GET['edit'])) {
    $id_edit = (int) $_GET['edit'];
    if ($id_edit > 0) {
        $stmt = mysqli_prepare($conn, 'SELECT * FROM produk WHERE id_produk = ?');
        mysqli_stmt_bind_param($stmt, 'i', $id_edit);
        mysqli_stmt_execute($stmt);
        $res = mysqli_stmt_get_result($stmt);
        $row = mysqli_fetch_assoc($res);
        mysqli_stmt_close($stmt);

        if ($row) {
            $edit_mode = true;
            $form_data = [
                'id_produk' => (int) $row['id_produk'],
                'nama_produk' => $row['nama_produk'],
                'harga' => (string) $row['harga'],
                'stok' => (string) $row['stok'],
                'deskripsi' => (string) ($row['deskripsi'] ?? ''),
                'gambar' => (string) ($row['gambar'] ?? ''),
            ];
        } else {
            set_flash('warning', 'Produk yang akan diedit tidak ditemukan.');
            redirect_to('admin.php');
        }
    }
}

// Ambil seluruh produk
$produk_list = [];
$total_stok = 0;
$res_produk = mysqli_query($conn, 'SELECT * FROM produk ORDER BY id_produk DESC');
if ($res_produk) {
    while ($row = mysqli_fetch_assoc($res_produk)) {
        $produk_list[] = $row;
        $total_stok += (int) $row['stok'];
    }
}

// Ambil seluruh pesanan masuk
$pesanan_list = [];
$total_omzet = 0;
$res_pesanan = mysqli_query($conn, 'SELECT * FROM pesanan ORDER BY id_pesanan DESC');
if ($res_pesanan) {
    while ($row = mysqli_fetch_assoc($res_pesanan)) {
        $pesanan_list[] = $row;
        $total_omzet += (int) $row['total_bayar'];
    }
}

$page_title = 'Admin Panel — DevinaStore';
$active_page = 'admin';
require_once __DIR__ . '/includes/header.php';
?>

<div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4">
    <div>
        <h1 class="h3 fw-bold mb-1">Admin Panel</h1>
        <p class="text-secondary mb-0">Kelola katalog produk (CRUD) dan pantau pesanan masuk.</p>
    </div>
    <a href="index.php" class="btn btn-outline-primary">
        <i class="bi bi-shop me-1"></i>Lihat Etalase Toko
    </a>
</div>

<!-- Statistik Ringkas -->
<div class="row g-3 mb-4">
    <div class="col-6 col-lg-3">
        <div class="surface-card p-3 h-100">
            <div class="text-secondary small">Total Produk</div>
            <div class="fs-3 fw-bold text-primary"><?= count($produk_list) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="surface-card p-3 h-100">
            <div class="text-secondary small">Total Unit Stok</div>
            <div class="fs-3 fw-bold"><?= (int) $total_stok ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="surface-card p-3 h-100">
            <div class="text-secondary small">Pesanan Masuk</div>
            <div class="fs-3 fw-bold text-success"><?= count($pesanan_list) ?></div>
        </div>
    </div>
    <div class="col-6 col-lg-3">
        <div class="surface-card p-3 h-100">
            <div class="text-secondary small">Total Omzet</div>
            <div class="fs-4 fw-bold text-dark text-nowrap"><?= rupiah($total_omzet) ?></div>
        </div>
    </div>
</div>

<?php if (!empty($errors)): ?>
    <div class="alert alert-danger">
        <strong>Periksa kembali input Anda:</strong>
        <ul class="mb-0 mt-1 ps-3">
            <?php foreach ($errors as $err): ?>
                <li><?= e($err) ?></li>
            <?php endforeach; ?>
        </ul>
    </div>
<?php endif; ?>

<div class="row g-4 align-items-start mb-5">
    <!-- Form Tambah / Edit Produk -->
    <div class="col-lg-4">
        <div class="surface-card p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h2 class="h5 fw-bold mb-0">
                    <?php if ($edit_mode): ?>
                        <i class="bi bi-pencil-square text-warning me-1"></i>Edit Produk #<?= (int) $form_data['id_produk'] ?>
                    <?php else: ?>
                        <i class="bi bi-plus-circle text-primary me-1"></i>Tambah Produk
                    <?php endif; ?>
                </h2>
                <?php if ($edit_mode): ?>
                    <a href="admin.php" class="btn btn-sm btn-outline-secondary">Batal</a>
                <?php endif; ?>
            </div>

            <form method="post" action="admin.php" enctype="multipart/form-data">
                <input type="hidden" name="id_produk" value="<?= (int) $form_data['id_produk'] ?>">

                <div class="mb-3">
                    <label for="nama_produk" class="form-label fw-semibold">Nama Produk</label>
                    <input
                        type="text"
                        class="form-control"
                        id="nama_produk"
                        name="nama_produk"
                        maxlength="150"
                        required
                        placeholder="Contoh: Earbuds Wireless"
                        value="<?= e($form_data['nama_produk']) ?>"
                    >
                </div>

                <div class="row g-2 mb-3">
                    <div class="col-7">
                        <label for="harga" class="form-label fw-semibold">Harga (Rp)</label>
                        <input
                            type="number"
                            class="form-control"
                            id="harga"
                            name="harga"
                            min="0"
                            required
                            placeholder="150000"
                            value="<?= e($form_data['harga']) ?>"
                        >
                    </div>
                    <div class="col-5">
                        <label for="stok" class="form-label fw-semibold">Stok</label>
                        <input
                            type="number"
                            class="form-control"
                            id="stok"
                            name="stok"
                            min="0"
                            required
                            placeholder="10"
                            value="<?= e($form_data['stok']) ?>"
                        >
                    </div>
                </div>

                <div class="mb-3">
                    <label for="deskripsi" class="form-label fw-semibold">Deskripsi</label>
                    <textarea
                        class="form-control"
                        id="deskripsi"
                        name="deskripsi"
                        rows="3"
                        placeholder="Deskripsi singkat keunggulan produk..."
                    ><?= e($form_data['deskripsi']) ?></textarea>
                </div>

                <div class="mb-3">
                    <label for="gambar" class="form-label fw-semibold">Path / URL Gambar</label>
                    <input
                        type="text"
                        class="form-control"
                        id="gambar"
                        name="gambar"
                        maxlength="255"
                        placeholder="assets/img/headphone.svg atau https://..."
                        value="<?= e($form_data['gambar']) ?>"
                    >
                    <small class="text-secondary">Opsional jika mengunggah file di bawah.</small>
                </div>

                <div class="mb-4">
                    <label for="gambar_file" class="form-label fw-semibold">Atau Upload Gambar Baru</label>
                    <input
                        type="file"
                        class="form-control"
                        id="gambar_file"
                        name="gambar_file"
                        accept=".jpg,.jpeg,.png,.webp,.gif,.svg"
                    >
                    <small class="text-secondary">Format: JPG, PNG, WEBP, GIF, SVG (maks. 2 MB).</small>
                </div>

                <button type="submit" name="simpan_produk" class="btn <?= $edit_mode ? 'btn-warning fw-semibold' : 'btn-brand fw-semibold' ?> w-100">
                    <i class="bi <?= $edit_mode ? 'bi-check-lg' : 'bi-save' ?> me-1"></i>
                    <?= $edit_mode ? 'Simpan Perubahan' : 'Tambah Produk' ?>
                </button>
            </form>
        </div>
    </div>

    <!-- Tabel Daftar Produk -->
    <div class="col-lg-8">
        <div class="surface-card overflow-hidden">
            <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
                <h2 class="h5 fw-bold mb-0">Daftar Produk</h2>
                <span class="badge bg-light text-dark border"><?= count($produk_list) ?> item</span>
            </div>
            <div class="table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th class="ps-4">Produk</th>
                            <th>Harga</th>
                            <th class="text-center">Stok</th>
                            <th class="text-end pe-4">Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($produk_list)): ?>
                            <tr>
                                <td colspan="4" class="text-center text-secondary py-4">Belum ada data produk.</td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($produk_list as $p): ?>
                                <?php $stok = (int) $p['stok']; ?>
                                <tr>
                                    <td class="ps-4 py-3">
                                        <div class="d-flex align-items-center gap-3">
                                            <img src="<?= e(url_gambar($p['gambar'] ?? '')) ?>" alt="<?= e($p['nama_produk']) ?>" class="thumb-sm">
                                            <div>
                                                <div class="fw-semibold"><?= e($p['nama_produk']) ?></div>
                                                <small class="text-secondary d-block text-truncate" style="max-width: 260px;">
                                                    <?= e($p['deskripsi'] ?: '-') ?>
                                                </small>
                                            </div>
                                        </div>
                                    </td>
                                    <td class="text-nowrap fw-semibold"><?= rupiah($p['harga']) ?></td>
                                    <td class="text-center">
                                        <span class="badge rounded-pill <?= $stok > 5 ? 'bg-success-subtle text-success' : ($stok > 0 ? 'bg-warning-subtle text-warning-emphasis' : 'bg-danger-subtle text-danger') ?>">
                                            <?= $stok ?>
                                        </span>
                                    </td>
                                    <td class="text-end pe-4 text-nowrap">
                                        <a href="admin.php?edit=<?= (int) $p['id_produk'] ?>" class="btn btn-sm btn-outline-warning me-1" title="Edit">
                                            <i class="bi bi-pencil"></i> Edit
                                        </a>
                                        <form method="post" action="admin.php" class="d-inline" onsubmit="return confirm('Yakin ingin menghapus produk ini?');">
                                            <input type="hidden" name="id_produk" value="<?= (int) $p['id_produk'] ?>">
                                            <button type="submit" name="hapus_produk" class="btn btn-sm btn-outline-danger" title="Hapus">
                                                <i class="bi bi-trash"></i>
                                            </button>
                                        </form>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Tabel Daftar Pesanan Masuk -->
<div id="daftar-pesanan" class="surface-card overflow-hidden">
    <div class="p-3 px-4 border-bottom d-flex justify-content-between align-items-center bg-white">
        <h2 class="h5 fw-bold mb-0"><i class="bi bi-receipt-cutoff text-primary me-2"></i>Daftar Pesanan Masuk</h2>
        <span class="badge bg-primary-subtle text-primary"><?= count($pesanan_list) ?> pesanan</span>
    </div>
    <div class="table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead class="table-light">
                <tr>
                    <th class="ps-4">ID Nota</th>
                    <th>Tanggal</th>
                    <th>Pembeli</th>
                    <th>Alamat</th>
                    <th>Metode</th>
                    <th class="text-end">Total Bayar</th>
                    <th class="text-center pe-4">Nota</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($pesanan_list)): ?>
                    <tr>
                        <td colspan="7" class="text-center text-secondary py-4">Belum ada pesanan masuk.</td>
                    </tr>
                <?php else: ?>
                    <?php foreach ($pesanan_list as $ord): ?>
                        <tr>
                            <td class="ps-4 fw-bold text-primary text-nowrap">
                                #INV-<?= str_pad((string) $ord['id_pesanan'], 4, '0', STR_PAD_LEFT) ?>
                            </td>
                            <td class="text-nowrap small text-secondary">
                                <?= e(date('d/m/Y H:i', strtotime($ord['tanggal_pesan']))) ?>
                            </td>
                            <td>
                                <div class="fw-semibold"><?= e($ord['nama_pembeli']) ?></div>
                                <small class="text-secondary"><?= e($ord['no_hp']) ?></small>
                            </td>
                            <td class="small text-secondary" style="max-width: 240px;">
                                <?= e($ord['alamat']) ?>
                            </td>
                            <td>
                                <span class="badge bg-light text-dark border"><?= e($ord['metode_pembayaran']) ?></span>
                            </td>
                            <td class="text-end fw-bold text-nowrap"><?= rupiah($ord['total_bayar']) ?></td>
                            <td class="text-center pe-4">
                                <a href="nota.php?id=<?= (int) $ord['id_pesanan'] ?>" class="btn btn-sm btn-outline-primary">
                                    <i class="bi bi-file-earmark-text me-1"></i>Nota
                                </a>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>

<?php require_once __DIR__ . '/includes/footer.php'; ?>
