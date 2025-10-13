<?php
session_start();

// Pastikan session keranjang selalu tersedia
if (!isset($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
    $_SESSION['cart'] = [];
}

// Jalankan hanya untuk request POST
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Ambil data dari form dengan validasi dasar
    $nama_menu = trim($_POST['nama_menu'] ?? '');
    $harga     = isset($_POST['harga']) ? (int)$_POST['harga'] : 0;
    $gambar    = trim($_POST['gambar'] ?? '');

    // Validasi input minimal
    if ($nama_menu === '' || $harga <= 0) {
        $_SESSION['notification'] = "Data menu tidak valid.";
        $_SESSION['notification_type'] = "error";
        header("Location: index.php#products");
        exit;
    }

    // Cek apakah produk sudah ada di keranjang
    $found = false;
    foreach ($_SESSION['cart'] as &$item) {
        if ($item['nama_menu'] === $nama_menu) {
            $item['qty']++;
            $found = true;
            break;
        }
    }
    unset($item); // hindari referensi sisa

    // Jika belum ada, tambahkan item baru
    if (!$found) {
        $_SESSION['cart'][] = [
            'nama_menu' => $nama_menu,
            'harga'     => $harga,
            'gambar'    => $gambar,
            'qty'       => 1
        ];
    }

    // Set notifikasi sukses
    $_SESSION['notification'] = htmlspecialchars($nama_menu) . " telah ditambahkan ke keranjang.";
    $_SESSION['notification_type'] = "success";

    // Redirect kembali ke halaman produk dengan anchor
    header("Location: index.php#products");
    exit;
}

// Jika bukan POST, kembalikan ke index
header("Location: index.php#products");
exit;