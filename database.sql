-- Database E-Commerce: db_ecommerce
CREATE DATABASE IF NOT EXISTS `db_ecommerce`
  DEFAULT CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `db_ecommerce`;

-- --------------------------------------------------------
-- Tabel 1: produk
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `produk` (
  `id_produk` INT NOT NULL AUTO_INCREMENT,
  `nama_produk` VARCHAR(150) NOT NULL,
  `harga` INT NOT NULL,
  `stok` INT NOT NULL DEFAULT 0,
  `deskripsi` TEXT,
  `gambar` VARCHAR(255) DEFAULT NULL,
  PRIMARY KEY (`id_produk`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel 2: pesanan
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `pesanan` (
  `id_pesanan` INT NOT NULL AUTO_INCREMENT,
  `nama_pembeli` VARCHAR(100) NOT NULL,
  `no_hp` VARCHAR(20) NOT NULL,
  `alamat` TEXT NOT NULL,
  `metode_pembayaran` VARCHAR(50) NOT NULL,
  `total_bayar` INT NOT NULL,
  `tanggal_pesan` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id_pesanan`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Tabel 3: detail_pesanan
-- --------------------------------------------------------
CREATE TABLE IF NOT EXISTS `detail_pesanan` (
  `id_detail` INT NOT NULL AUTO_INCREMENT,
  `id_pesanan` INT NOT NULL,
  `id_produk` INT NOT NULL,
  `jumlah` INT NOT NULL,
  `subtotal` INT NOT NULL,
  PRIMARY KEY (`id_detail`),
  KEY `idx_detail_pesanan` (`id_pesanan`),
  KEY `idx_detail_produk` (`id_produk`),
  CONSTRAINT `fk_detail_pesanan`
    FOREIGN KEY (`id_pesanan`) REFERENCES `pesanan` (`id_pesanan`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_detail_produk`
    FOREIGN KEY (`id_produk`) REFERENCES `produk` (`id_produk`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------
-- Sample Data Produk Awal
-- --------------------------------------------------------
INSERT INTO `produk` (`nama_produk`, `harga`, `stok`, `deskripsi`, `gambar`) VALUES
('Headphone Wireless ANC Pro', 1250000, 15, 'Headphone nirkabel dengan Active Noise Cancelling, baterai tahan hingga 40 jam, dan driver audio 40mm beresolusi tinggi.', 'assets/img/headphone.svg'),
('Keyboard Mechanical RGB 75%', 785000, 20, 'Keyboard mekanikal compact layout 75% dengan hot-swappable switch, keycaps PBT double-shot, dan konektivitas tri-mode.', 'assets/img/keyboard.svg'),
('Smartwatch AMOLED Sport', 1490000, 12, 'Jam tangan pintar layar AMOLED 1.43 inci, pemantau detak jantung 24/7, GPS bawaan, dan tahan air 5ATM.', 'assets/img/smartwatch.svg'),
('Mouse Ergonomis Wireless', 365000, 25, 'Mouse nirkabel ergonomis dengan sensor optik presisi 4000 DPI, klik senyap, dan pengisian daya cepat USB-C.', 'assets/img/mouse.svg'),
('Tas Ransel Laptop 15.6 Inch', 420000, 18, 'Tas ransel minimalis tahan air dengan kompartemen laptop berlapis busa tebal dan port USB eksternal.', 'assets/img/backpack.svg'),
('Tumbler Stainless Vacuum 750ml', 185000, 30, 'Botol minum insulasi vakum dua lapis yang menjaga suhu minuman dingin hingga 24 jam dan panas hingga 12 jam.', 'assets/img/tumbler.svg'),
('Speaker Bluetooth Portable', 540000, 14, 'Speaker portable bertenaga 20W dengan bass mendalam, sertifikasi IPX7 tahan cipratan air, dan fitur TWS pairing.', 'assets/img/speaker.svg'),
('Lampu Meja LED Minimalis', 275000, 10, 'Lampu belajar dan kerja dengan 3 mode suhu warna, pengaturan tingkat kecerahan sentuh, dan lengan fleksibel.', 'assets/img/lamp.svg');
