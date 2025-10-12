<?php
session_start();
require 'koneksi.php';

// Ambil isi keranjang
$cart = $_SESSION['cart'] ?? [];
$subtotal = 0;
foreach ($cart as $item) {
    $subtotal += $item['harga'] * $item['qty'];
}

// Cek apakah user sudah login
$isLoggedIn = isset($_SESSION['user']);
$diskon = 0;
$total_setelah_diskon = $subtotal;

// Jika login, beri diskon 10%
if ($isLoggedIn) {
    $diskon = 0.10 * $subtotal;
    $total_setelah_diskon = $subtotal - $diskon;
}

// Hitung PPN 10% dari total setelah diskon
$ppn = 0.10 * $total_setelah_diskon;
$total_akhir = $total_setelah_diskon + $ppn;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan & Pembayaran</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        body {
            font-family: Arial, sans-serif;
            background: #064d3b;
            padding: 20px;
            display: flex;
            justify-content: center;
            min-height: 100vh;
        }
        .container {
            background: #fff;
            color: #333;
            padding: 30px;
            border-radius: 12px;
            width: 100%;
            max-width: 800px;
            box-shadow: 0 4px 10px rgba(0,0,0,0.2);
            margin: 20px 0;
        }
        h2 {
            text-align: center;
            margin-bottom: 25px;
            color: #222;
            font-size: 26px;
        }
        
        /* User Info Box */
        .user-info,
        .guest-form {
            background: #f9f9f9;
            border-radius: 8px;
            padding: 20px;
            margin: 20px 0;
        }
        .user-info p {
            margin: 10px 0;
            padding: 8px 0;
            border-bottom: 1px solid #e0e0e0;
        }
        .user-info p:last-child {
            border-bottom: none;
        }
        
        /* Table */
        table {
            width: 100%;
            border-collapse: collapse;
            margin: 20px 0;
        }
        th, td {
            padding: 12px;
            border-bottom: 1px solid #ddd;
            text-align: left;
        }
        th {
            background: #f4f4f4;
            font-weight: bold;
        }
        td:nth-child(2),
        td:nth-child(3),
        td:nth-child(4),
        th:nth-child(2),
        th:nth-child(3),
        th:nth-child(4) {
            text-align: center;
        }
        
        /* Total Section */
        .total-section {
            background: #f9f9f9;
            padding: 20px;
            border-radius: 8px;
            margin: 20px 0;
        }
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            font-size: 16px;
        }
        .total-row.subtotal {
            color: #333;
            font-weight: normal;
        }
        .total-row.discount {
            color: #e74c3c;
            font-weight: bold;
        }
        .total-row.ppn {
            color: #3498db;
            font-weight: bold;
        }
        .total-row.final {
            border-top: 2px solid #333;
            padding-top: 15px;
            margin-top: 10px;
            font-size: 20px;
            font-weight: bold;
            color: #2ecc71;
        }
        
        /* Form */
        .form-group {
            margin: 20px 0;
        }
        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: bold;
            font-size: 15px;
        }
        .form-group select,
        .form-group input[type="file"],
        .form-group input[type="text"],
        .form-group textarea {
            padding: 10px;
            border-radius: 6px;
            width: 100%;
            border: 1px solid #ccc;
            font-size: 14px;
        }
        .form-group textarea {
            resize: vertical;
            min-height: 80px;
        }
        
        /* Order Type Selection */
        .order-type-selection {
            display: flex;
            gap: 15px;
            margin-top: 10px;
        }
        .order-type-option {
            flex: 1;
            padding: 15px;
            border: 2px solid #ddd;
            border-radius: 8px;
            cursor: pointer;
            text-align: center;
            transition: all 0.3s;
        }
        .order-type-option:hover {
            border-color: #2ecc71;
            background: #f0fff4;
        }
        .order-type-option input[type="radio"] {
            display: none;
        }
        .order-type-option input[type="radio"]:checked + label {
            color: #2ecc71;
            font-weight: bold;
        }
        .order-type-option.selected {
            border-color: #2ecc71;
            background: #e8f5e9;
        }
        .order-type-icon {
            font-size: 24px;
            margin-bottom: 5px;
        }
        
        /* Alert Info */
        .alert-info {
            background: #d1ecf1;
            padding: 15px;
            border-radius: 6px;
            margin: 15px 0;
            border-left: 4px solid #0c5460;
        }
        
        .alert-warning {
            background: #fff3cd;
            padding: 15px;
            border-radius: 6px;
            margin: 15px 0;
            border-left: 4px solid #856404;
            color: #856404;
        }
        
        /* Login Prompt */
        .login-prompt {
            background: #e7f3ff;
            padding: 12px;
            border-radius: 6px;
            margin-bottom: 20px;
            text-align: center;
            border: 1px solid #b3d7ff;
        }
        .login-prompt a {
            color: #0066cc;
            font-weight: bold;
            text-decoration: none;
        }
        .login-prompt a:hover {
            text-decoration: underline;
        }
        
        /* Buttons */
        .button-group {
            display: flex;
            gap: 10px;
            margin-top: 30px;
            justify-content: space-between;
        }
        .btn {
            padding: 12px 24px;
            border-radius: 6px;
            border: none;
            cursor: pointer;
            font-weight: bold;
            font-size: 16px;
            text-decoration: none;
            display: inline-block;
            text-align: center;
        }
        .btn-primary {
            background: #2ecc71;
            color: #fff;
            flex: 1;
        }
        .btn-primary:hover {
            background: #27ae60;
        }
        .btn-back {
            background: #333;
            color: #fff;
        }
        .btn-back:hover {
            background: #555;
        }
        
        .section-title {
            font-size: 20px;
            font-weight: bold;
            margin: 30px 0 20px 0;
            text-align: center;
            color: #2ecc71;
        }
        
        small {
            color: #666;
            font-size: 13px;
            display: block;
            margin-top: 5px;
        }
        
        .required {
            color: red;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 20px;
            }
            h2 {
                font-size: 22px;
            }
            table {
                font-size: 14px;
            }
            th, td {
                padding: 8px 5px;
            }
            .button-group {
                flex-direction: column;
            }
            .order-type-selection {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <h2>Informasi Pembeli</h2>

    <?php if (!$isLoggedIn): ?>
        <div class="login-prompt">
            💡 Sudah punya akun? <a href="member_auth.php">Login di sini</a> untuk mendapatkan diskon 10%!
        </div>
    <?php endif; ?>

    <?php if (!empty($cart)): ?>
        <form action="proses_pembayaran.php" method="post" enctype="multipart/form-data">
            <input type="hidden" name="subtotal" value="<?= $subtotal ?>">
            <input type="hidden" name="total" value="<?= $total_akhir ?>">
            <input type="hidden" name="diskon" value="<?= $diskon ?>">
            <input type="hidden" name="ppn" value="<?= $ppn ?>">

            <!-- Tipe Pesanan -->
            <div class="form-group">
                <label>Tipe Pesanan <span class="required">*</span></label>
                <div class="order-type-selection">
                    <div class="order-type-option" onclick="selectOrderType('dine-in', this)">
                        <input type="radio" name="order_type" value="dine-in" id="dine-in" required>
                        <label for="dine-in">
                            <div class="order-type-icon">🍽️</div>
                            <div>Dine In</div>
                            <small>Makan di tempat</small>
                        </label>
                    </div>
                    <div class="order-type-option" onclick="selectOrderType('take-away', this)">
                        <input type="radio" name="order_type" value="take-away" id="take-away" required>
                        <label for="take-away">
                            <div class="order-type-icon">🥡</div>
                            <div>Take Away</div>
                            <small>Bawa pulang</small>
                        </label>
                    </div>
                </div>
            </div>

            <!-- Nomor Meja (hanya untuk Dine In) -->
            <div class="form-group" id="table_number_section" style="display:none;">
                <label for="table_number">Nomor Meja <span class="required">*</span></label>
                <input type="number" id="table_number" name="table_number" min="1" placeholder="MEJA 1">
                <small>Masukkan nomor meja tempat Anda duduk</small>
            </div>

            <!-- Informasi Pembeli -->
            <?php if ($isLoggedIn): ?>
                <div class="user-info">
                    <p><strong>Nama:</strong> <?= htmlspecialchars($_SESSION['user']['nama'] ?? '') ?></p>
                    <p><strong>No. HP:</strong> <?= htmlspecialchars($_SESSION['user']['no_telepon'] ?? '-') ?></p>
                    <p id="user_address"><strong>Alamat:</strong> <?= htmlspecialchars($_SESSION['user']['alamat'] ?? '-') ?></p>
                </div>
            <?php else: ?>
                <div class="guest-form">
                    <div class="form-group">
                        <label for="guest_nama">Nama <span class="required">*</span></label>
                        <input type="text" id="guest_nama" name="guest_nama" required placeholder="Masukkan nama lengkap">
                    </div>
                    <div class="form-group">
                        <label for="guest_no_hp">No. HP <span class="required">*</span></label>
                        <input type="text" id="guest_no_hp" name="guest_no_hp" required placeholder="Contoh: 081234567890">
                    </div>
                    <div class="form-group" id="guest_address_section">
                        <label for="guest_alamat">Alamat <span class="required">*</span></label>
                        <textarea id="guest_alamat" name="guest_alamat" required placeholder="Masukkan alamat lengkap"></textarea>
                    </div>
                </div>
            <?php endif; ?>

            <!-- Tabel Pesanan -->
            <div class="section-title">Rincian Pesanan</div>
            <table>
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Qty</th>
                        <th>Subtotal</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($cart as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['nama_menu']) ?></td>
                            <td>Rp<?= number_format($item['harga'], 0, ',', '.') ?></td>
                            <td><?= $item['qty'] ?></td>
                            <td>Rp<?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?></td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>

            <!-- Total & Diskon & PPN -->
            <div class="total-section">
                <div class="total-row subtotal">
                    <span>Subtotal:</span>
                    <span>Rp<?= number_format($subtotal, 0, ',', '.') ?></span>
                </div>
                <?php if ($isLoggedIn): ?>
                    <div class="total-row discount">
                        <span>Diskon (10%):</span>
                        <span>- Rp<?= number_format($diskon, 0, ',', '.') ?></span>
                    </div>
                    <div class="total-row subtotal">
                        <span>Total setelah diskon:</span>
                        <span>Rp<?= number_format($total_setelah_diskon, 0, ',', '.') ?></span>
                    </div>
                <?php endif; ?>
                <div class="total-row ppn">
                    <span>PPN (10%):</span>
                    <span>+ Rp<?= number_format($ppn, 0, ',', '.') ?></span>
                </div>
                <div class="total-row final">
                    <span>Total Bayar:</span>
                    <span>Rp<?= number_format($total_akhir, 0, ',', '.') ?></span>
                </div>
            </div>

            <!-- Detail Pembayaran -->
            <div class="section-title">Detail Pembayaran</div>

            <div class="form-group">
                <label for="metode_pembayaran">Metode Pembayaran <span class="required">*</span></label>
                <select id="metode_pembayaran" name="metode_pembayaran" required onchange="tampilkanRekening()">
                    <option value="">-- Pilih Metode Pembayaran --</option>
                    <option value="transfer">Transfer Bank</option>
                    <option value="ewallet">E-Wallet (Dana/OVO/Gopay)</option>
                    <option value="cod">COD (Cash on Delivery)</option>
                    <option value="cash">Bayar di Kasir</option>
                </select>
            </div>

            <div id="rekening_info" class="alert-info" style="display:none;"></div>
            <div id="cash_info" class="alert-warning" style="display:none;"></div>

            <div class="form-group" id="bukti_upload_section">
                <label for="bukti_pembayaran">Bukti Pembayaran <span class="required">*</span></label>
                <input type="file" id="bukti_pembayaran" name="bukti_pembayaran" accept="image/*">
                <small>Format: JPG, PNG, JPEG (Maksimal 5MB)</small>
            </div>

            <div class="button-group">
                <a class="btn btn-back" href="cart.php">← Kembali</a>
                <button type="submit" class="btn btn-primary">Pesan Sekarang</button>
            </div>
        </form>
    <?php else: ?>
        <p style="text-align:center; padding:20px;">Keranjang masih kosong.</p>
        <div style="text-align:center;">
            <a class="btn btn-back" href="index.php">← Kembali ke Menu</a>
        </div>
    <?php endif; ?>
</div>

<script>
let currentOrderType = '';

function selectOrderType(type, element) {
    currentOrderType = type;
    
    // Hapus class selected dari semua option
    document.querySelectorAll('.order-type-option').forEach(opt => {
        opt.classList.remove('selected');
    });
    
    // Tambah class selected ke option yang dipilih
    element.classList.add('selected');
    
    // Check radio button
    document.getElementById(type).checked = true;
    
    // Tampilkan/sembunyikan nomor meja
    const tableSection = document.getElementById('table_number_section');
    const tableInput = document.getElementById('table_number');
    
    // Tampilkan/sembunyikan alamat
    const guestAddressSection = document.getElementById('guest_address_section');
    const guestAddressInput = document.getElementById('guest_alamat');
    const userAddress = document.getElementById('user_address');
    
    if (type === 'dine-in') {
        // Tampilkan nomor meja
        tableSection.style.display = 'block';
        tableInput.required = true;
        
        // Sembunyikan alamat
        if (guestAddressSection) {
            guestAddressSection.style.display = 'none';
            guestAddressInput.required = false;
        }
        if (userAddress) {
            userAddress.style.display = 'none';
        }
    } else {
        // Sembunyikan nomor meja
        tableSection.style.display = 'none';
        tableInput.required = false;
        tableInput.value = '';
        
        // Tampilkan alamat
        if (guestAddressSection) {
            guestAddressSection.style.display = 'block';
            guestAddressInput.required = true;
        }
        if (userAddress) {
            userAddress.style.display = 'block';
        }
    }
    
    // Update opsi metode pembayaran
    updatePaymentOptions();
}

function updatePaymentOptions() {
    const metodeSelect = document.getElementById('metode_pembayaran');
    const cashOption = metodeSelect.querySelector('option[value="cash"]');
    
    if (currentOrderType === 'take-away') {
        // Hapus opsi "Bayar di Kasir" untuk take away
        if (cashOption) {
            cashOption.style.display = 'none';
            cashOption.disabled = true;
        }
        // Reset jika sedang dipilih
        if (metodeSelect.value === 'cash') {
            metodeSelect.value = '';
            tampilkanRekening();
        }
    } else if (currentOrderType === 'dine-in') {
        // Tampilkan opsi "Bayar di Kasir" untuk dine in
        if (cashOption) {
            cashOption.style.display = 'block';
            cashOption.disabled = false;
        }
    }
}

function tampilkanRekening() {
    const metode = document.getElementById("metode_pembayaran").value;
    const rekeningInfo = document.getElementById("rekening_info");
    const cashInfo = document.getElementById("cash_info");
    const buktiUploadSection = document.getElementById("bukti_upload_section");
    const buktiInput = document.getElementById("bukti_pembayaran");

    // Reset semua
    rekeningInfo.style.display = "none";
    cashInfo.style.display = "none";
    buktiUploadSection.style.display = "block";
    buktiInput.required = true;

    if (metode === "transfer") {
        rekeningInfo.style.display = "block";
        rekeningInfo.innerHTML = "<b>Silakan transfer ke rekening berikut:</b><br>Bank SEA: <b>901352881230</b> a.n <b>Henkky Tri Cahya</b>";
    } else if (metode === "ewallet") {
        rekeningInfo.style.display = "block";
        rekeningInfo.innerHTML = "<b>Silakan kirim ke E-Wallet berikut:</b><br>DANA/OVO/Gopay: <b>0812-3053-8521</b> a.n <b>Henkky Tri Cahya</b>";
    } else if (metode === "cod") {
        cashInfo.style.display = "block";
        cashInfo.innerHTML = "<b>💵 COD (Cash on Delivery)</b><br>Pembayaran dilakukan saat pesanan diterima. Pastikan uang pas untuk mempermudah transaksi.";
        buktiUploadSection.style.display = "none";
        buktiInput.required = false;
    } else if (metode === "cash") {
        cashInfo.style.display = "block";
        cashInfo.innerHTML = "<b>💰 Bayar di Kasir</b><br>Silakan lakukan pembayaran di kasir setelah pesanan selesai. Tunjukkan nomor pesanan Anda.";
        buktiUploadSection.style.display = "none";
        buktiInput.required = false;
    }
}
</script>
</body>
</html>