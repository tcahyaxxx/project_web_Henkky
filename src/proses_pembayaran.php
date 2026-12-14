<?php
// proses_pembayaran.php — versi fix diskon login + PPN 10% + order type + validasi tamu
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}

require 'koneksi.php';

try {
    // ===== CEK KERANJANG =====
    if (empty($_SESSION['cart']) || !is_array($_SESSION['cart'])) {
        throw new Exception("Keranjang belanja kosong. Silakan pilih menu terlebih dahulu.");
    }

    $cart = $_SESSION['cart'];

    // ===== AMBIL DATA DARI FORM (sudah dihitung di checkout.php) =====
    $subtotal = floatval($_POST['subtotal'] ?? 0);
    $diskon = floatval($_POST['diskon'] ?? 0);
    $ppn = floatval($_POST['ppn'] ?? 0);
    $total_akhir = floatval($_POST['total'] ?? 0);
    
    $metode = $_POST['metode_pembayaran'] ?? null;
    if (!$metode) throw new Exception("Metode pembayaran belum dipilih.");

    // ===== AMBIL ORDER TYPE DAN TABLE NUMBER =====
    $order_type = $_POST['order_type'] ?? null;
    if (!$order_type) throw new Exception("Tipe pesanan belum dipilih.");
    
    $table_number = null;
    if ($order_type === 'dine-in') {
        $table_number = intval($_POST['table_number'] ?? 0);
        if ($table_number <= 0) {
            throw new Exception("Nomor meja wajib diisi untuk pesanan Dine In.");
        }
    }

    // ===== CEK LOGIN =====
    $isLoggedIn = isset($_SESSION['user']) && !empty($_SESSION['user']['id']);

    // ===== MULAI TRANSAKSI =====
    $pdo->beginTransaction();

    // ===== TANGANI DATA PELANGGAN =====
    if ($isLoggedIn) {
        // Ambil dari session
        $id_pelanggan = $_SESSION['user']['id'];
        if (empty($id_pelanggan)) {
            throw new Exception("Data login tidak valid. Silakan login ulang.");
        }
    } else {
        // Validasi data tamu (guest)
        $guest_nama   = trim($_POST['guest_nama'] ?? '');
        $guest_no_hp  = trim($_POST['guest_no_hp'] ?? '');
        $guest_alamat = trim($_POST['guest_alamat'] ?? '');

        if ($guest_nama === '' || $guest_no_hp === '' || $guest_alamat === '') {
            throw new Exception("Nama, nomor HP, dan alamat wajib diisi untuk melanjutkan pesanan.");
        }

        // Buat akun tamu sementara
        $guest_email = "guest_" . time() . "_" . rand(1000, 9999) . "@starcoffee.local";
        $guest_pass  = password_hash("guest123", PASSWORD_DEFAULT);

        $stmtGuest = $pdo->prepare("
            INSERT INTO pelanggan (nama, no_telepon, alamat, email, password)
            VALUES (?, ?, ?, ?, ?)
        ");
        $stmtGuest->execute([$guest_nama, $guest_no_hp, $guest_alamat, $guest_email, $guest_pass]);
        $id_pelanggan = $pdo->lastInsertId();
    }

    // ===== UPLOAD BUKTI PEMBAYARAN (OPSIONAL UNTUK COD & CASH) =====
    $bukti_file = null;
    if (isset($_FILES['bukti_pembayaran']) && $_FILES['bukti_pembayaran']['error'] === UPLOAD_ERR_OK) {
        $uploadDir = __DIR__ . '/uploads/';
        if (!is_dir($uploadDir)) mkdir($uploadDir, 0777, true);

        $ext = strtolower(pathinfo($_FILES['bukti_pembayaran']['name'], PATHINFO_EXTENSION));
        $allowed = ['jpg', 'jpeg', 'png'];

        if (!in_array($ext, $allowed)) throw new Exception("Format file tidak valid. Gunakan JPG, JPEG, atau PNG.");
        if ($_FILES['bukti_pembayaran']['size'] > 5 * 1024 * 1024) throw new Exception("Ukuran file terlalu besar (maks 5MB).");

        $newName = 'bukti_' . time() . '_' . uniqid() . '.' . $ext;
        $targetPath = $uploadDir . $newName;
        if (!move_uploaded_file($_FILES['bukti_pembayaran']['tmp_name'], $targetPath)) {
            throw new Exception("Gagal mengunggah bukti pembayaran.");
        }

        $bukti_file = 'uploads/' . $newName;
    }

    // ===== SIMPAN PESANAN (DENGAN PPN, ORDER TYPE, TABLE NUMBER) =====
    $stmtPesanan = $pdo->prepare("
        INSERT INTO pesanan (id_pelanggan, total_harga, diskon, ppn, tanggal_pesanan, metode, bukti_pembayaran, order_type, table_number)
        VALUES (?, ?, ?, ?, NOW(), ?, ?, ?, ?)
    ");
    
    $result = $stmtPesanan->execute([
        $id_pelanggan, 
        $total_akhir,    // Total akhir (sudah termasuk PPN)
        $diskon,         // Nilai diskon
        $ppn,            // Nilai PPN dari form
        $metode,         // Metode pembayaran
        $bukti_file,     // Bukti pembayaran (bisa NULL)
        $order_type,     // dine-in atau take-away
        $table_number    // Nomor meja (NULL jika take-away)
    ]);
    
    if (!$result) {
        throw new Exception("Gagal menyimpan pesanan ke database.");
    }
    
    $id_pesanan = $pdo->lastInsertId();

    // ===== SIMPAN DETAIL PESANAN =====
    $stmtItem = $pdo->prepare("
        INSERT INTO detail_pesanan (id_pesanan, nama_produk, harga, qty)
        VALUES (?, ?, ?, ?)
    ");

    foreach ($cart as $item) {
        $stmtItem->execute([
            $id_pesanan,
            $item['nama_menu'],
            $item['harga'],
            $item['qty']
        ]);
    }

    // ===== SELESAI =====
    $pdo->commit();
    unset($_SESSION['cart']);
    
    // Redirect ke order_success.php atau success.php
    $successPage = file_exists('order_success.php') ? 'order_success.php' : 'success.php';
    header("Location: " . $successPage . "?id=" . $id_pesanan);
    exit;

} catch (Exception $e) {
    if (isset($pdo) && $pdo->inTransaction()) $pdo->rollBack();
    echo "<h3>Terjadi kesalahan:</h3><pre>" . htmlspecialchars($e->getMessage()) . "</pre>";
    echo "<br><a href='checkout.php'>Kembali ke Checkout</a>";
    exit;
}