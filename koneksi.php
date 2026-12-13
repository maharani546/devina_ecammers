<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$db_host = 'localhost';
$db_user = 'root';
$db_pass = '';
$db_name = 'db_ecommerce';

mysqli_report(MYSQLI_REPORT_OFF);
$conn = @mysqli_connect($db_host, $db_user, $db_pass, $db_name);

if (!$conn) {
    http_response_code(500);
    die(
        '<div style="font-family:system-ui,sans-serif;max-width:600px;margin:40px auto;padding:24px;border:1px solid #fecaca;background:#fef2f2;border-radius:12px;color:#991b1b;">'
        . '<h3 style="margin-top:0;">Koneksi Database Gagal</h3>'
        . '<p>Pastikan server MySQL aktif dan database <strong>db_ecommerce</strong> sudah diimpor dari file <code>database.sql</code>.</p>'
        . '<small>Detail: ' . htmlspecialchars(mysqli_connect_error(), ENT_QUOTES, 'UTF-8') . '</small>'
        . '</div>'
    );
}

mysqli_set_charset($conn, 'utf8mb4');

if (!isset($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
    $_SESSION['keranjang'] = [];
}

/**
 * Format angka menjadi mata uang Rupiah.
 */
function rupiah($angka)
{
    return 'Rp ' . number_format((int) $angka, 0, ',', '.');
}

/**
 * Escape string untuk mencegah XSS saat ditampilkan ke HTML.
 */
function e($str)
{
    return htmlspecialchars((string) $str, ENT_QUOTES, 'UTF-8');
}

/**
 * Hitung total seluruh kuantitas item di session keranjang.
 */
function hitung_total_item_keranjang()
{
    if (empty($_SESSION['keranjang']) || !is_array($_SESSION['keranjang'])) {
        return 0;
    }

    $total = 0;
    foreach ($_SESSION['keranjang'] as $qty) {
        $total += max(0, (int) $qty);
    }
    return $total;
}

/**
 * Resolve URL/path gambar produk dengan fallback aman.
 */
function url_gambar($gambar)
{
    $gambar = trim((string) $gambar);
    if ($gambar === '') {
        return 'assets/img/default-product.svg';
    }

    if (preg_match('#^https?://#i', $gambar)) {
        return $gambar;
    }

    if (file_exists(__DIR__ . '/' . ltrim($gambar, '/'))) {
        return ltrim($gambar, '/');
    }

    if (file_exists(__DIR__ . '/assets/img/' . basename($gambar))) {
        return 'assets/img/' . basename($gambar);
    }

    return 'assets/img/default-product.svg';
}

/**
 * Simpan pesan flash sementara di session.
 */
function set_flash($type, $message)
{
    $_SESSION['flash'] = [
        'type' => $type,
        'message' => $message,
    ];
}

/**
 * Ambil dan hapus pesan flash dari session.
 */
function get_flash()
{
    if (!isset($_SESSION['flash'])) {
        return null;
    }
    $flash = $_SESSION['flash'];
    unset($_SESSION['flash']);
    return $flash;
}

/**
 * Redirect aman ke URL tujuan.
 */
function redirect_to($url)
{
    header('Location: ' . $url);
    exit;
}
