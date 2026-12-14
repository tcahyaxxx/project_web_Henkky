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
    <title>Checkout - Selesaikan Pesanan</title>
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }
        
        body {
            font-family: 'Poppins', sans-serif;
            background: linear-gradient(135deg, #064d3b 0%, #0a6b4f 100%);
            min-height: 100vh;
            padding: 20px;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1fr 400px;
            gap: 30px;
            align-items: start;
        }
        
        .main-content {
            background: #fff;
            border-radius: 20px;
            padding: 40px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideInLeft 0.6s ease;
        }
        
        .sidebar {
            position: sticky;
            top: 20px;
            background: #fff;
            border-radius: 20px;
            padding: 30px;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: slideInRight 0.6s ease;
        }
        
        @keyframes slideInLeft {
            from {
                opacity: 0;
                transform: translateX(-30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        @keyframes slideInRight {
            from {
                opacity: 0;
                transform: translateX(30px);
            }
            to {
                opacity: 1;
                transform: translateX(0);
            }
        }
        
        .page-header {
            display: flex;
            align-items: center;
            gap: 15px;
            margin-bottom: 30px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .page-header h1 {
            font-size: 28px;
            background: linear-gradient(135deg, #064d3b, #0a6b4f);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            font-weight: 700;
        }
        
        .page-header .icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #064d3b, #0a6b4f);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }
        
        .section {
            margin-bottom: 35px;
        }
        
        .section-title {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 15px;
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .section-title::before {
            content: '';
            width: 4px;
            height: 24px;
            background: linear-gradient(135deg, #064d3b, #0a6b4f);
            border-radius: 10px;
        }
        
        .login-prompt {
            background: linear-gradient(135deg, #e8f5f1, #d4ede6);
            padding: 20px;
            border-radius: 15px;
            margin-bottom: 25px;
            text-align: center;
            border: 2px dashed #064d3b;
            animation: pulse 2s infinite;
        }
        
        @keyframes pulse {
            0%, 100% { transform: scale(1); }
            50% { transform: scale(1.02); }
        }
        
        .login-prompt a {
            color: #064d3b;
            font-weight: 600;
            text-decoration: none;
            transition: all 0.3s;
        }
        
        .login-prompt a:hover {
            color: #0a6b4f;
            text-decoration: underline;
        }
        
        .order-type-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 15px;
            margin-top: 15px;
        }
        
        .order-type-card {
            position: relative;
            padding: 25px 20px;
            border: 3px solid #e0e0e0;
            border-radius: 15px;
            cursor: pointer;
            text-align: center;
            transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
            background: #fff;
        }
        
        .order-type-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(6, 77, 59, 0.2);
            border-color: #064d3b;
        }
        
        .order-type-card.selected {
            border-color: #064d3b;
            background: linear-gradient(135deg, rgba(6, 77, 59, 0.1), rgba(10, 107, 79, 0.1));
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(6, 77, 59, 0.3);
        }
        
        .order-type-card input[type="radio"] {
            display: none;
        }
        
        .order-type-icon {
            font-size: 40px;
            margin-bottom: 10px;
        }
        
        .order-type-label {
            font-size: 16px;
            font-weight: 600;
            color: #333;
            margin-bottom: 5px;
        }
        
        .order-type-card.selected .order-type-label {
            color: #064d3b;
        }
        
        .order-type-desc {
            font-size: 13px;
            color: #666;
        }
        
        .checkmark {
            position: absolute;
            top: 10px;
            right: 10px;
            width: 24px;
            height: 24px;
            background: #064d3b;
            border-radius: 50%;
            display: none;
            align-items: center;
            justify-content: center;
            color: #fff;
            font-size: 14px;
        }
        
        .order-type-card.selected .checkmark {
            display: flex;
        }
        
        .form-group {
            margin-bottom: 25px;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 10px;
            font-weight: 600;
            color: #333;
            font-size: 14px;
        }
        
        .required {
            color: #e74c3c;
        }
        
        .form-group input[type="text"],
        .form-group input[type="number"],
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 14px 18px;
            border: 2px solid #e0e0e0;
            border-radius: 12px;
            font-size: 14px;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s;
            background: #fafafa;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: #064d3b;
            background: #fff;
            box-shadow: 0 0 0 4px rgba(6, 77, 59, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .form-group input[type="file"] {
            padding: 12px;
            border: 2px dashed #e0e0e0;
            border-radius: 12px;
            cursor: pointer;
            background: #fafafa;
            width: 100%;
            font-size: 14px;
        }
        
        .form-group input[type="file"]:hover {
            border-color: #064d3b;
            background: #e8f5f1;
        }
        
        .form-group small {
            display: block;
            margin-top: 8px;
            color: #666;
            font-size: 12px;
        }
        
        .user-info {
            background: linear-gradient(135deg, #e8f5f1, #d4ede6);
            padding: 25px;
            border-radius: 15px;
            border: 2px solid #e0e0e0;
        }
        
        .user-info-item {
            display: flex;
            align-items: center;
            gap: 15px;
            padding: 12px 0;
            border-bottom: 1px solid rgba(0,0,0,0.05);
        }
        
        .user-info-item:last-child {
            border-bottom: none;
        }
        
        .user-info-icon {
            width: 40px;
            height: 40px;
            background: linear-gradient(135deg, #064d3b, #0a6b4f);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 18px;
        }
        
        .user-info-content strong {
            display: block;
            font-size: 12px;
            color: #666;
            margin-bottom: 3px;
        }
        
        .user-info-content span {
            font-size: 14px;
            color: #333;
            font-weight: 500;
        }
        
        .alert {
            padding: 18px 20px;
            border-radius: 12px;
            margin: 15px 0;
            display: flex;
            align-items: center;
            gap: 15px;
            animation: slideDown 0.4s ease;
        }
        
        @keyframes slideDown {
            from {
                opacity: 0;
                transform: translateY(-10px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }
        
        .alert-info {
            background: #e3f2fd;
            border-left: 4px solid #2196F3;
            color: #1565c0;
        }
        
        .alert-warning {
            background: #fff3e0;
            border-left: 4px solid #ff9800;
            color: #e65100;
        }
        
        .alert-icon {
            font-size: 24px;
        }
        
        .order-summary-header {
            text-align: center;
            margin-bottom: 25px;
            padding-bottom: 20px;
            border-bottom: 2px solid #f0f0f0;
        }
        
        .order-summary-header h2 {
            font-size: 20px;
            color: #333;
            font-weight: 600;
        }
        
        .cart-items {
            max-height: 300px;
            overflow-y: auto;
            margin-bottom: 20px;
        }
        
        .cart-item {
            display: flex;
            justify-content: space-between;
            align-items: start;
            padding: 15px 0;
            border-bottom: 1px solid #f0f0f0;
        }
        
        .cart-item:last-child {
            border-bottom: none;
        }
        
        .cart-item-info {
            flex: 1;
        }
        
        .cart-item-name {
            font-weight: 600;
            color: #333;
            font-size: 14px;
            margin-bottom: 5px;
        }
        
        .cart-item-detail {
            font-size: 12px;
            color: #666;
        }
        
        .cart-item-price {
            font-weight: 600;
            color: #064d3b;
            font-size: 14px;
            text-align: right;
        }
        
        .total-section {
            background: linear-gradient(135deg, #e8f5f1, #d4ede6);
            padding: 20px;
            border-radius: 15px;
            margin-top: 20px;
        }
        
        .total-row {
            display: flex;
            justify-content: space-between;
            padding: 10px 0;
            font-size: 14px;
        }
        
        .total-row.subtotal {
            color: #666;
        }
        
        .total-row.discount {
            color: #e74c3c;
            font-weight: 600;
        }
        
        .total-row.ppn {
            color: #3498db;
            font-weight: 600;
        }
        
        .total-row.final {
            border-top: 2px solid #064d3b;
            padding-top: 15px;
            margin-top: 10px;
            font-size: 18px;
            font-weight: 700;
            color: #064d3b;
        }
        
        .button-group {
            display: flex;
            gap: 15px;
            margin-top: 30px;
        }
        
        .btn {
            padding: 16px 32px;
            border-radius: 12px;
            border: none;
            cursor: pointer;
            font-weight: 600;
            font-size: 16px;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: all 0.3s;
            font-family: 'Poppins', sans-serif;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #064d3b, #0a6b4f);
            color: #fff;
            flex: 1;
            box-shadow: 0 4px 15px rgba(6, 77, 59, 0.4);
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 6px 20px rgba(6, 77, 59, 0.6);
        }
        
        .btn-back {
            background: #333;
            color: #fff;
            padding: 16px 24px;
        }
        
        .btn-back:hover {
            background: #555;
            transform: translateY(-2px);
        }
        
        @media (max-width: 1024px) {
            .container {
                grid-template-columns: 1fr;
            }
            
            .sidebar {
                position: static;
            }
        }
        
        @media (max-width: 768px) {
            body {
                padding: 10px;
            }
            
            .main-content,
            .sidebar {
                padding: 25px;
            }
            
            .page-header h1 {
                font-size: 24px;
            }
            
            .order-type-grid {
                grid-template-columns: 1fr;
            }
            
            .button-group {
                flex-direction: column;
            }
            
            .btn {
                width: 100%;
            }
        }
    </style>
</head>
<body>
    <?php if (!empty($cart)): ?>
    <form action="proses_pembayaran.php" method="post" enctype="multipart/form-data">
        <input type="hidden" name="subtotal" value="<?= $subtotal ?>">
        <input type="hidden" name="total" value="<?= $total_akhir ?>">
        <input type="hidden" name="diskon" value="<?= $diskon ?>">
        <input type="hidden" name="ppn" value="<?= $ppn ?>">
        
        <div class="container">
            <div class="main-content">
                <div class="page-header">
                    <div class="icon">🛒</div>
                    <h1>Checkout Pesanan</h1>
                </div>
                
                <?php if (!$isLoggedIn): ?>
                <div class="login-prompt">
                    💡 <strong>Sudah punya akun?</strong> <a href="member_auth.php">Login di sini</a> untuk mendapatkan diskon 10%!
                </div>
                <?php endif; ?>
                
                <div class="section">
                    <div class="section-title">Tipe Pesanan</div>
                    <div class="order-type-grid">
                        <label class="order-type-card" for="dine-in">
                            <div class="checkmark">✓</div>
                            <input type="radio" name="order_type" value="dine-in" id="dine-in" required>
                            <div class="order-type-icon">🍽️</div>
                            <div class="order-type-label">Dine In</div>
                            <div class="order-type-desc">Makan di tempat</div>
                        </label>
                        <label class="order-type-card" for="take-away">
                            <div class="checkmark">✓</div>
                            <input type="radio" name="order_type" value="take-away" id="take-away" required>
                            <div class="order-type-icon">🥡</div>
                            <div class="order-type-label">Take Away</div>
                            <div class="order-type-desc">Bawa pulang</div>
                        </label>
                    </div>
                </div>
                
                <div class="section" id="table_number_section" style="display:none;">
                    <div class="form-group">
                        <label for="table_number">Nomor Meja <span class="required">*</span></label>
                        <input type="number" id="table_number" name="table_number" min="1" placeholder="MEJA NOMER 1">
                        <small>Masukkan nomor meja tempat Anda duduk</small>
                    </div>
                </div>
                
                <div class="section">
                    <div class="section-title">Informasi Pembeli</div>
                    <?php if ($isLoggedIn): ?>
                    <div class="user-info">
                        <div class="user-info-item">
                            <div class="user-info-icon">👤</div>
                            <div class="user-info-content">
                                <strong>Nama</strong>
                                <span><?= htmlspecialchars($_SESSION['user']['nama'] ?? '') ?></span>
                            </div>
                        </div>
                        <div class="user-info-item">
                            <div class="user-info-icon">📱</div>
                            <div class="user-info-content">
                                <strong>No. HP</strong>
                                <span><?= htmlspecialchars($_SESSION['user']['no_telepon'] ?? '-') ?></span>
                            </div>
                        </div>
                        <div class="user-info-item" id="user_address">
                            <div class="user-info-icon">📍</div>
                            <div class="user-info-content">
                                <strong>Alamat</strong>
                                <span><?= htmlspecialchars($_SESSION['user']['alamat'] ?? '-') ?></span>
                            </div>
                        </div>
                    </div>
                    <?php else: ?>
                    <div class="form-group">
                        <label for="guest_nama">Nama Lengkap <span class="required">*</span></label>
                        <input type="text" id="guest_nama" name="guest_nama" required placeholder="Masukkan nama lengkap Anda">
                    </div>
                    <div class="form-group">
                        <label for="guest_no_hp">Nomor HP <span class="required">*</span></label>
                        <input type="text" id="guest_no_hp" name="guest_no_hp" required placeholder="Contoh: 081234567890">
                    </div>
                    <div class="form-group" id="guest_address_section">
                        <label for="guest_alamat">Alamat <span class="required">*</span></label>
                        <textarea id="guest_alamat" name="guest_alamat" required placeholder="Masukkan alamat lengkap Anda"></textarea>
                    </div>
                    <?php endif; ?>
                </div>
                
                <div class="section">
                    <div class="section-title">Metode Pembayaran</div>
                    <div class="form-group">
                        <label>Pilih Metode Pembayaran <span class="required">*</span></label>
                        <select id="metode_pembayaran" name="metode_pembayaran" required onchange="tampilkanRekening()">
                            <option value="">-- Pilih Metode --</option>
                            <option value="transfer">🏦 Transfer Bank</option>
                            <option value="ewallet">💳 E-Wallet (Dana/OVO/Gopay)</option>
                            <option value="cod">💵 COD (Cash on Delivery)</option>
                            <option value="cash">💰 Bayar di Kasir</option>
                        </select>
                    </div>
                    
                    <div id="rekening_info" class="alert alert-info" style="display:none;">
                        <div class="alert-icon">ℹ️</div>
                        <div id="rekening_content"></div>
                    </div>
                    
                    <div id="cash_info" class="alert alert-warning" style="display:none;">
                        <div class="alert-icon">⚠️</div>
                        <div id="cash_content"></div>
                    </div>
                    
                    <div class="form-group" id="bukti_upload_section" style="display:none;">
                        <label for="bukti_pembayaran">Upload Bukti Pembayaran <span class="required">*</span></label>
                        <input type="file" id="bukti_pembayaran" name="bukti_pembayaran" accept="image/*">
                        <small>Format: JPG, PNG, JPEG (Maksimal 5MB)</small>
                    </div>
                </div>
                
                <div class="button-group">
                    <a class="btn btn-back" href="cart.php">← Kembali</a>
                    <button type="submit" class="btn btn-primary">
                        <span>Pesan Sekarang</span>
                        <span>🚀</span>
                    </button>
                </div>
            </div>
            
            <div class="sidebar">
                <div class="order-summary-header">
                    <h2>🧾 Ringkasan Pesanan</h2>
                </div>
                
                <div class="cart-items">
                    <?php foreach ($cart as $item): ?>
                    <div class="cart-item">
                        <div class="cart-item-info">
                            <div class="cart-item-name"><?= htmlspecialchars($item['nama_menu']) ?></div>
                            <div class="cart-item-detail">
                                Rp<?= number_format($item['harga'], 0, ',', '.') ?> × <?= $item['qty'] ?>
                            </div>
                        </div>
                        <div class="cart-item-price">
                            Rp<?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                </div>
                
                <div class="total-section">
                    <div class="total-row subtotal">
                        <span>Subtotal</span>
                        <span>Rp<?= number_format($subtotal, 0, ',', '.') ?></span>
                    </div>
                    <?php if ($isLoggedIn): ?>
                    <div class="total-row discount">
                        <span>Diskon (10%)</span>
                        <span>- Rp<?= number_format($diskon, 0, ',', '.') ?></span>
                    </div>
                    <div class="total-row subtotal">
                        <span>Setelah Diskon</span>
                        <span>Rp<?= number_format($total_setelah_diskon, 0, ',', '.') ?></span>
                    </div>
                    <?php endif; ?>
                    <div class="total-row ppn">
                        <span>PPN (10%)</span>
                        <span>+ Rp<?= number_format($ppn, 0, ',', '.') ?></span>
                    </div>
                    <div class="total-row final">
                        <span>Total Bayar</span>
                        <span>Rp<?= number_format($total_akhir, 0, ',', '.') ?></span>
                    </div>
                </div>
            </div>
        </div>
    </form>
    <?php else: ?>
    <div class="container" style="grid-template-columns: 1fr;">
        <div class="main-content" style="text-align: center; padding: 60px 40px;">
            <div style="font-size: 80px; margin-bottom: 20px;">🛒</div>
            <h2 style="margin-bottom: 15px; color: #333;">Keranjang Kosong</h2>
            <p style="color: #666; margin-bottom: 30px;">Belum ada item di keranjang Anda</p>
            <a class="btn btn-primary" href="index.php">Mulai Belanja</a>
        </div>
    </div>
    <?php endif; ?>
    
    <script>
    // Event listener untuk order type
    document.addEventListener('DOMContentLoaded', function() {
        const dineInRadio = document.getElementById('dine-in');
        const takeAwayRadio = document.getElementById('take-away');
        const tableSection = document.getElementById('table_number_section');
        const tableInput = document.getElementById('table_number');
        const guestAddressSection = document.getElementById('guest_address_section');
        const guestAddressInput = document.getElementById('guest_alamat');
        const userAddress = document.getElementById('user_address');
        const metodeSelect = document.getElementById('metode_pembayaran');
        
        function updateOrderType() {
            const selectedValue = document.querySelector('input[name="order_type"]:checked')?.value;
            
            // Update visual selected state
            document.querySelectorAll('.order-type-card').forEach(card => {
                card.classList.remove('selected');
            });
            
            if (selectedValue) {
                const selectedCard = document.querySelector(`label[for="${selectedValue}"]`);
                if (selectedCard) {
                    selectedCard.classList.add('selected');
                }
            }
            
            if (selectedValue === 'dine-in') {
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
                
                // Tampilkan opsi Bayar di Kasir
                const cashOption = metodeSelect.querySelector('option[value="cash"]');
                if (cashOption) {
                    cashOption.style.display = 'block';
                    cashOption.disabled = false;
                }
            } else if (selectedValue === 'take-away') {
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
                    userAddress.style.display = 'flex';
                }
                
                // Sembunyikan opsi Bayar di Kasir
                const cashOption = metodeSelect.querySelector('option[value="cash"]');
                if (cashOption) {
                    cashOption.style.display = 'none';
                    cashOption.disabled = true;
                }
                // Reset jika sedang dipilih
                if (metodeSelect.value === 'cash') {
                    metodeSelect.value = '';
                    tampilkanRekening();
                }
            }
        }
        
        // Attach event listeners
        if (dineInRadio) {
            dineInRadio.addEventListener('change', updateOrderType);
        }
        if (takeAwayRadio) {
            takeAwayRadio.addEventListener('change', updateOrderType);
        }
    });

    function tampilkanRekening() {
        const metode = document.getElementById("metode_pembayaran").value;
        const rekeningInfo = document.getElementById("rekening_info");
        const cashInfo = document.getElementById("cash_info");
        const buktiUploadSection = document.getElementById("bukti_upload_section");
        const buktiInput = document.getElementById("bukti_pembayaran");
        const rekeningContent = document.getElementById("rekening_content");
        const cashContent = document.getElementById("cash_content");

        rekeningInfo.style.display = "none";
        cashInfo.style.display = "none";
        buktiUploadSection.style.display = "none";
        buktiInput.required = false;

        if (metode === "transfer") {
            rekeningInfo.style.display = "flex";
            rekeningContent.innerHTML = "<div><strong>Transfer ke rekening berikut:</strong><br>Bank SEA: <b>901352881230</b> a.n <b>Henkky Tri Cahya</b></div>";
            buktiUploadSection.style.display = "block";
            buktiInput.required = true;
        } else if (metode === "ewallet") {
            rekeningInfo.style.display = "flex";
            rekeningContent.innerHTML = "<div><strong>Kirim ke E-Wallet berikut:</strong><br>DANA/OVO/Gopay: <b>0812-3053-8521</b> a.n <b>Henkky Tri Cahya</b></div>";
            buktiUploadSection.style.display = "block";
            buktiInput.required = true;
        } else if (metode === "cod") {
            cashInfo.style.display = "flex";
            cashContent.innerHTML = "<div><strong>COD (Cash on Delivery)</strong><br>Pembayaran dilakukan saat pesanan diterima. Pastikan uang pas untuk mempermudah transaksi.</div>";
        } else if (metode === "cash") {
            cashInfo.style.display = "flex";
            cashContent.innerHTML = "<div><strong>Bayar di Kasir</strong><br>Silakan lakukan pembayaran di kasir setelah pesanan selesai. Tunjukkan nomor pesanan Anda.</div>";
        }
    }
    </script>
</body>
</html>