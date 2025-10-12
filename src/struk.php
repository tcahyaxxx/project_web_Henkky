<?php
require 'koneksi.php';

// Ambil id_pesanan dari URL
$id_pesanan = $_GET['id'] ?? null;

if (!$id_pesanan) {
    die("ID pesanan tidak ditemukan.");
}

// Ambil data pesanan + pelanggan (TAMBAHKAN kolom diskon dan ppn)
$stmt = $pdo->prepare("
    SELECT p.id, p.total_harga, p.tanggal_pesanan, p.diskon, p.ppn,
           pl.nama, pl.no_telepon, pl.alamat
    FROM pesanan p
    JOIN pelanggan pl ON p.id_pelanggan = pl.id
    WHERE p.id = ?
");
$stmt->execute([$id_pesanan]);
$pesanan = $stmt->fetch();

if (!$pesanan) {
    die("Pesanan tidak ditemukan.");
}

// Set default diskon dan ppn jika tidak ada
$diskon = $pesanan['diskon'] ?? 0;
$ppn = $pesanan['ppn'] ?? 0;

// Ambil detail pesanan
$stmt2 = $pdo->prepare("
    SELECT qty, harga, nama_produk as nama_menu
    FROM detail_pesanan
    WHERE id_pesanan = ?
");
$stmt2->execute([$id_pesanan]);
$detail = $stmt2->fetchAll();

// Hitung subtotal sebelum diskon
$subtotal = 0;
foreach ($detail as $item) {
    $subtotal += $item['harga'] * $item['qty'];
}

// Hitung total setelah diskon (sebelum PPN)
$totalSetelahDiskon = $subtotal - $diskon;
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Struk Thermal</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Courier New', monospace;
            background: #f0f0f0;
            padding: 20px;
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
        }

        .thermal-receipt {
            width: 80mm;
            background: white;
            padding: 10mm 5mm;
            border: 1px solid #ddd;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
            font-size: 11px;
            line-height: 1.2;
            color: #000;
        }

        .header {
            text-align: center;
            margin-bottom: 10px;
            border-bottom: 1px dashed #000;
            padding-bottom: 8px;
        }

        .store-name {
            font-size: 14px;
            font-weight: bold;
            margin-bottom: 3px;
        }

        .store-info {
            font-size: 10px;
            margin-bottom: 2px;
        }

        .receipt-info {
            margin-bottom: 10px;
            font-size: 10px;
        }

        .receipt-info div {
            margin-bottom: 1px;
        }

        .items {
            margin-bottom: 10px;
        }

        .item {
            margin-bottom: 5px;
            font-size: 10px;
        }

        .item-name {
            font-weight: bold;
        }

        .item-details {
            display: flex;
            justify-content: space-between;
            margin-top: 1px;
        }

        .separator {
            border-top: 1px dashed #000;
            margin: 8px 0;
        }

        .total-section {
            font-size: 11px;
        }

        .total-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
        }

        .discount-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            font-weight: bold;
        }

        .ppn-row {
            display: flex;
            justify-content: space-between;
            margin-bottom: 2px;
            font-weight: bold;
        }

        .total-final {
            font-weight: bold;
            font-size: 12px;
            border-top: 1px solid #000;
            padding-top: 3px;
            margin-top: 5px;
        }

        .footer {
            text-align: center;
            margin-top: 10px;
            padding-top: 8px;
            border-top: 1px dashed #000;
            font-size: 9px;
        }

        .print-btn {
            text-align: center;
            margin-top: 15px;
        }

        .print-btn button {
            background: #2ab573;
            color: white;
            border: none;
            padding: 8px 16px;
            border-radius: 4px;
            cursor: pointer;
            font-size: 12px;
        }

        .print-btn button:hover {
            background: #1e8a5a;
        }

        @media print {
            body {
                background: white;
                padding: 0;
            }
            .thermal-receipt {
                box-shadow: none;
                border: none;
                width: 80mm;
            }
            .print-btn {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="thermal-receipt">
        <div class="header">
            <div class="store-name">BESKEM'S</div>
            <div class="store-info">Jl. Kediri No. 123</div>
            <div class="store-info">Telp: 0812-3456-7890</div>
        </div>

        <div class="receipt-info">
            <div>No: <?= str_pad($pesanan['id'], 6, '0', STR_PAD_LEFT) ?></div>
            <div>Kasir: Admin</div>
            <div>
                Tanggal: <?php
                    $tanggalPesanan = new DateTime($pesanan['tanggal_pesanan']);
                    $serverTimezone = date_default_timezone_get();
                    if ($serverTimezone !== 'Asia/Jakarta') {
                        $tanggalPesanan->setTimezone(new DateTimeZone('Asia/Jakarta'));
                    }
                    echo $tanggalPesanan->format('d/m/Y H:i:s');
                ?> WIB
            </div>
            <div>Pelanggan: <?= htmlspecialchars($pesanan['nama']) ?></div>
        </div>

        <div class="separator"></div>

        <div class="items">
            <?php foreach ($detail as $item): ?>
            <div class="item">
                <div class="item-name"><?= htmlspecialchars($item['nama_menu']) ?></div>
                <div class="item-details">
                    <span><?= $item['qty'] ?> x Rp<?= number_format($item['harga'], 0, ',', '.') ?></span>
                    <span>Rp<?= number_format($item['harga'] * $item['qty'], 0, ',', '.') ?></span>
                </div>
            </div>
            <?php endforeach; ?>
        </div>

        <div class="separator"></div>

        <div class="total-section">
            <div class="total-row">
                <span>Subtotal:</span>
                <span>Rp<?= number_format($subtotal, 0, ',', '.') ?></span>
            </div>
            
            <?php if ($diskon > 0): ?>
            <div class="discount-row">
                <span>Diskon (10%):</span>
                <span>- Rp<?= number_format($diskon, 0, ',', '.') ?></span>
            </div>
            <div class="total-row">
                <span>Setelah Diskon:</span>
                <span>Rp<?= number_format($totalSetelahDiskon, 0, ',', '.') ?></span>
            </div>
            <?php endif; ?>
            
            <div class="ppn-row">
                <span>PPN (10%):</span>
                <span>+ Rp<?= number_format($ppn, 0, ',', '.') ?></span>
            </div>
            
            <div class="total-row total-final">
                <span>TOTAL:</span>
                <span>Rp<?= number_format($pesanan['total_harga'], 0, ',', '.') ?></span>
            </div>
        </div>

        <div class="footer">
            <div>Terima kasih atas kunjungan Anda!</div>
            <div>Selamat menikmati</div>
            <div style="margin-top: 5px;">www.beskem.com</div>
        </div>

        <div class="print-btn">
            <button onclick="window.print()">Cetak Struk</button>
        </div>
    </div>
</body>
</html>z