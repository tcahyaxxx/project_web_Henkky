<?php
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
require 'koneksi.php';

// Ambil ID pesanan dari URL
$id_pesanan = $_GET['id'] ?? 0;

// Debug: Cek apakah ID pesanan valid
if (empty($id_pesanan) || $id_pesanan <= 0) {
    die("
        <div style='text-align:center; padding:50px; font-family:Arial;'>
            <h2 style='color:#e74c3c;'>❌ ID Pesanan Tidak Valid</h2>
            <p>ID pesanan tidak ditemukan di URL.</p>
            <a href='index.php' style='display:inline-block; padding:10px 20px; background:#3498db; color:white; text-decoration:none; border-radius:5px; margin-top:20px;'>Kembali ke Menu</a>
        </div>
    ");
}

try {
    // Ambil data pesanan + pelanggan (TAMBAHKAN kolom diskon dan ppn)
    $stmt = $pdo->prepare("
        SELECT 
            p.id,
            p.total_harga,
            p.metode,
            p.tanggal_pesanan,
            p.diskon,
            p.ppn,
            pl.nama AS nama_pelanggan,
            pl.no_telepon,
            pl.alamat
        FROM pesanan p
        LEFT JOIN pelanggan pl ON p.id_pelanggan = pl.id
        WHERE p.id = ?
    ");
    $stmt->execute([$id_pesanan]);
    $pesanan = $stmt->fetch(PDO::FETCH_ASSOC);

    if (!$pesanan) {
        $count = $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
        die("
            <div style='text-align:center; padding:50px; font-family:Arial;'>
                <h2 style='color:#e74c3c;'>❌ Pesanan Tidak Ditemukan</h2>
                <p>Pesanan dengan ID <strong>#$id_pesanan</strong> tidak ditemukan di database.</p>
                <p><small>Total pesanan di database: $count</small></p>
                <a href='index.php' style='display:inline-block; padding:10px 20px; background:#3498db; color:white; text-decoration:none; border-radius:5px; margin-top:20px;'>Kembali ke Menu</a>
            </div>
        ");
    }

    // Set default diskon dan ppn jika tidak ada
    $diskon = $pesanan['diskon'] ?? 0;
    $ppn = $pesanan['ppn'] ?? 0;

    // Konversi waktu ke WIB
    $tanggalPesanan = new DateTime($pesanan['tanggal_pesanan']);
    $serverTimezone = date_default_timezone_get();
    if ($serverTimezone !== 'Asia/Jakarta') {
        $tanggalPesanan->setTimezone(new DateTimeZone('Asia/Jakarta'));
    }
    $formattedTanggal = $tanggalPesanan->format('d/m/Y H:i') . ' WIB';

    // Periksa kolom di detail_pesanan
    $colsStmt = $pdo->query("SHOW COLUMNS FROM detail_pesanan");
    $columns = array_column($colsStmt->fetchAll(PDO::FETCH_ASSOC), 'Field');

    $findCol = function($candidates) use ($columns) {
        foreach ($candidates as $c) {
            if (in_array($c, $columns, true)) return $c;
        }
        return null;
    };

    $orderIdCol = $findCol(['id_pesanan', 'pesanan_id', 'order_id']);
    $nameCol = $findCol(['nama_menu', 'nama_produk', 'nama', 'menu_name', 'menu']);
    $priceCol = $findCol(['harga', 'price', 'unit_price']);
    $qtyCol = $findCol(['qty', 'quantity', 'jumlah']);
    $subtotalCol = $findCol(['subtotal', 'sub_total', 'total_harga_item']);

    $selectCols = [];
    if ($nameCol) $selectCols[] = "d.$nameCol AS nama_menu";
    if ($priceCol) $selectCols[] = "d.$priceCol AS harga";
    if ($qtyCol) $selectCols[] = "d.$qtyCol AS qty";
    if ($subtotalCol) $selectCols[] = "d.$subtotalCol AS subtotal";

    if (empty($selectCols)) {
        throw new Exception("Tidak dapat menemukan kolom yang sesuai di detail_pesanan");
    }

    $sqlDetail = "SELECT " . implode(', ', $selectCols) . " 
                  FROM detail_pesanan d 
                  WHERE d.$orderIdCol = ?";

    $stmtDetail = $pdo->prepare($sqlDetail);
    $stmtDetail->execute([$id_pesanan]);
    $items = $stmtDetail->fetchAll(PDO::FETCH_ASSOC);

    // Hitung subtotal sebelum diskon
    $subtotalSebelumDiskon = 0;
    foreach ($items as $item) {
        $itemSubtotal = $item['subtotal'] ?? 0;
        if ($itemSubtotal == 0 && isset($item['harga']) && isset($item['qty'])) {
            $itemSubtotal = $item['harga'] * $item['qty'];
        }
        $subtotalSebelumDiskon += $itemSubtotal;
    }

    // Hitung total setelah diskon (sebelum PPN)
    $totalSetelahDiskon = $subtotalSebelumDiskon - $diskon;

} catch (PDOException $e) {
    die("
        <div style='text-align:center; padding:50px; font-family:Arial;'>
            <h2 style='color:#e74c3c;'>❌ Error Database</h2>
            <p>Terjadi kesalahan: " . htmlspecialchars($e->getMessage()) . "</p>
            <p><strong>ID Pesanan:</strong> $id_pesanan</p>
            <a href='index.php' style='display:inline-block; padding:10px 20px; background:#3498db; color:white; text-decoration:none; border-radius:5px; margin-top:20px;'>Kembali ke Menu</a>
        </div>
    ");
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Berhasil - StarCoffee</title>
    <link href="https://fonts.googleapis.com/css2?family=Montserrat:wght@400;600&family=Saira:wght@600&display=swap" rel="stylesheet">
    <style>
        :root {
            --first-color: hsl(166, 80%, 40%);
            --first-color-alt: hsl(166, 78%, 35%);
            --white-color: #fff;
            --body-color: #f5f7fa;
            --dark-color: #222;
            --body-font: "Montserrat", sans-serif;
            --second-font: "Saira", sans-serif;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; }
        body {
            font-family: var(--body-font);
            background: var(--body-color);
            display: flex;
            justify-content: center;
            align-items: center;
            min-height: 100vh;
            padding: 20px;
        }

        .container {
            background: var(--white-color);
            border-radius: 16px;
            padding: 3rem;
            max-width: 700px;
            width: 100%;
            box-shadow: 0 8px 30px rgba(0, 0, 0, 0.15);
            animation: fadeIn 0.5s ease-out;
        }

        @keyframes fadeIn { from {opacity:0; transform:translateY(20px);} to {opacity:1; transform:translateY(0);} }

        .success-icon {
            width: 100px;
            height: 100px;
            border-radius: 50%;
            background: var(--first-color);
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 20px;
            animation: scaleIn 0.5s ease-out 0.2s both;
        }

        @keyframes scaleIn { from {transform:scale(0);} to {transform:scale(1);} }

        .success-icon svg { 
            width: 60px; 
            height: 60px; 
            stroke: white; 
            stroke-width: 3;
            stroke-linecap: round;
            stroke-linejoin: round;
        }

        h1 {
            font-family: var(--second-font);
            color: var(--first-color);
            text-align: center;
            font-size: 2.2rem;
            margin-bottom: 10px;
        }

        p {
            text-align: center;
            color: #555;
            margin-bottom: 25px;
        }

        .order-info {
            background: #f9fafb;
            border-radius: 12px;
            padding: 1.5rem;
            margin-bottom: 2rem;
        }

        .info-row {
            display: flex;
            justify-content: space-between;
            padding: 0.6rem 0;
            border-bottom: 1px solid #eee;
        }
        .info-row:last-child { border-bottom: none; }

        .info-label { color: #666; }
        .info-value { 
            color: var(--dark-color); 
            font-weight: 600;
            text-align: right;
        }

        h3 {
            margin-bottom: 15px;
            color: var(--dark-color);
        }

        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 1rem;
        }
        th, td {
            text-align: left;
            padding: 10px;
        }
        th {
            background: var(--first-color);
            color: white;
            font-weight: 600;
        }
        tbody tr:nth-child(even) { background: #f3f4f6; }

        .subtotal-row {
            background: #e8f5e9 !important;
            font-weight: 600;
        }

        .discount-row {
            background: #fff3e0 !important;
            color: #e65100;
            font-weight: 600;
        }

        .ppn-row {
            background: #e3f2fd !important;
            color: #1565c0;
            font-weight: 600;
        }

        .total-row {
            background: var(--first-color) !important;
            color: white;
            font-weight: bold;
            font-size: 1.1rem;
        }

        .btn {
            display: inline-block;
            padding: 12px 25px;
            margin: 5px;
            border-radius: 50px;
            text-decoration: none;
            font-weight: 600;
            transition: all 0.3s;
            cursor: pointer;
        }
        .btn-primary {
            background: var(--first-color);
            color: white;
        }
        .btn-primary:hover {
            background: var(--first-color-alt);
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(22, 163, 137, 0.3);
        }
        .btn-secondary {
            background: #6b7280;
            color: white;
        }
        .btn-secondary:hover {
            background: #4b5563;
            transform: translateY(-2px);
        }

        .note {
            background: #fff3cd;
            border: 1px solid #ffecb5;
            border-radius: 8px;
            padding: 1rem;
            margin-top: 1rem;
            font-size: 0.9rem;
            color: #856404;
        }

        @media (max-width: 600px) {
            .container {
                padding: 2rem 1.5rem;
            }
            h1 {
                font-size: 1.8rem;
            }
            .btn {
                display: block;
                margin: 10px 0;
                text-align: center;
            }
            table {
                font-size: 0.85rem;
            }
            th, td {
                padding: 8px 5px;
            }
        }
    </style>
</head>
<body>
<div class="container">
    <div class="success-icon">
        <svg viewBox="0 0 52 52">
            <circle cx="26" cy="26" r="25" fill="none"/>
            <path fill="none" d="M14,27 L22,35 L38,19"/>
        </svg>
    </div>
    <h1>Pesanan Berhasil!</h1>
    <p>Terima kasih telah memesan di Beskem's<br>Pesanan Anda sedang diproses.</p>

    <div class="order-info">
        <div class="info-row">
            <span class="info-label">Nomor Pesanan:</span>
            <span class="info-value">#<?= str_pad($pesanan['id'], 6, '0', STR_PAD_LEFT) ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Nama Pelanggan:</span>
            <span class="info-value"><?= htmlspecialchars($pesanan['nama_pelanggan'] ?? '-') ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">No. Telepon:</span>
            <span class="info-value"><?= htmlspecialchars($pesanan['no_telepon'] ?? '-') ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Alamat:</span>
            <span class="info-value"><?= htmlspecialchars($pesanan['alamat'] ?? '-') ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Tanggal Pesanan:</span>
            <span class="info-value"><?= $formattedTanggal ?></span>
        </div>
        <div class="info-row">
            <span class="info-label">Metode Pembayaran:</span>
            <span class="info-value"><?= ucfirst($pesanan['metode']) ?></span>
        </div>
    </div>

    <h3>Rincian Pesanan</h3>
    <?php if (!empty($items)): ?>
    <table>
        <thead>
            <tr>
                <th>Menu</th>
                <th>Harga</th>
                <th>Qty</th>
                <th>Subtotal</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item): 
                $itemSubtotal = $item['subtotal'] ?? 0;
                if ($itemSubtotal == 0 && isset($item['harga']) && isset($item['qty'])) {
                    $itemSubtotal = $item['harga'] * $item['qty'];
                }
            ?>
                <tr>
                    <td><?= htmlspecialchars($item['nama_menu'] ?? '-') ?></td>
                    <td>Rp<?= number_format($item['harga'] ?? 0, 0, ',', '.') ?></td>
                    <td><?= $item['qty'] ?? 0 ?></td>
                    <td>Rp<?= number_format($itemSubtotal, 0, ',', '.') ?></td>
                </tr>
            <?php endforeach; ?>
            
            
            <!-- Baris Subtotal -->
            <tr class="subtotal-row">
                <td colspan="3" style="text-align:right; padding-right:20px;">Subtotal</td>
                <td>Rp<?= number_format($subtotalSebelumDiskon, 0, ',', '.') ?></td>
            </tr>
            
            <!-- Baris Diskon (jika ada) -->
            <?php if ($diskon > 0): ?>
            <tr class="discount-row">
                <td colspan="3" style="text-align:right; padding-right:20px;">🎉 Diskon (10%)</td>
                <td>- Rp<?= number_format($diskon, 0, ',', '.') ?></td>
            </tr>
            <tr class="subtotal-row">
                <td colspan="3" style="text-align:right; padding-right:20px;">Total setelah Diskon</td>
                <td>Rp<?= number_format($totalSetelahDiskon, 0, ',', '.') ?></td>
            </tr>
            <?php endif; ?>
            
            <!-- Baris PPN (selalu tampil) -->
            <tr class="ppn-row">
                <td colspan="3" style="text-align:right; padding-right:20px;">📋 PPN (10%)</td>
                <td>+ Rp<?= number_format($ppn, 0, ',', '.') ?></td>
            </tr>
            
            <!-- Baris Total -->
            <tr class="total-row">
                <td colspan="3" style="text-align:right; padding-right:20px;">TOTAL BAYAR</td>
                <td>Rp<?= number_format($pesanan['total_harga'], 0, ',', '.') ?></td>
            </tr>
        </tbody>
    </table>
    <?php else: ?>
        <p style="text-align:center; padding:1rem; color:#999;">Tidak ada detail pesanan tersedia.</p>
    <?php endif; ?>

    <div class="note">
        <strong>📌 Catatan:</strong> Pesanan Anda akan diproses setelah pembayaran dikonfirmasi oleh admin. Mohon simpan nomor pesanan Anda untuk referensi.
    </div>

    <div style="text-align:center; margin-top:25px;">
        <?php if (file_exists('struk.php')): ?>
        <a href="struk.php?id=<?= $pesanan['id'] ?>" class="btn btn-primary" target="_blank">📄 Cetak Struk</a>
        <?php endif; ?>
        <a href="index.php" class="btn btn-secondary">🏠 Kembali ke Menu</a>
    </div>
</div>
</body>
</html>