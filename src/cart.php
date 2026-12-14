<?php
session_start();
require 'koneksi.php';

// Hapus item
if (isset($_GET['hapus'])) {
    $key = $_GET['hapus'];
    unset($_SESSION['cart'][$key]);
    $_SESSION['cart'] = array_values($_SESSION['cart']); // reset index array

    // Simpan notifikasi
    $_SESSION['notification'] = "Produk berhasil dihapus dari keranjang!";
    header("Location: cart.php");
    exit;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Keranjang Belanja</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            background: #064d3b;
            color: #333;
            display: flex;
            justify-content: center;
            padding: 40px;
        }
        .container {
            background: #fff;
            padding: 20px;
            border-radius: 12px;
            width: 80%;
            max-width: 900px;
            box-shadow: 0 4px 8px rgba(0,0,0,0.1);
        }
        h2 {margin-bottom: 20px;text-align: center;}
        table {width: 100%;border-collapse: collapse;}
        th, td {padding: 12px;border-bottom: 1px solid #ccc;text-align: center;}
        th {background: #eee;}
        img {max-width: 60px;border-radius: 8px;}
        .actions a, .actions button {padding: 6px 12px;border: none;border-radius: 6px;cursor: pointer;margin: 0 2px;}
        .btn-danger {background: #e74c3c;color: #fff;text-decoration: none;}
        .btn-primary {background: #2ecc71;color: #fff;text-decoration: none;padding: 8px 16px;border-radius: 6px;}
        .btn-back {background: #333;color: #fff;text-decoration: none;padding: 8px 16px;border-radius: 6px;}
        .total {text-align: right;margin-top: 20px;font-size: 18px;font-weight: bold;}
        .checkout {text-align: right;margin-top: 10px;}

        /* Notifikasi teks merah */
        .notif-text {
            color: #e74c3c;
            font-weight: bold;
            text-align: center;
            margin-bottom: 15px;
            transition: opacity 0.5s ease;
        }
    </style>
</head>
<body>

<div class="container">
    <h2>Keranjang Belanja</h2>

    <?php
    $notification = $_SESSION['notification'] ?? null;
    unset($_SESSION['notification']);
    ?>
    <?php if ($notification): ?>
        <div id="notif" class="notif-text"><?= htmlspecialchars($notification) ?></div>
        <script>
        setTimeout(() => {
            const notif = document.getElementById("notif");
            if (notif) {
                notif.style.opacity = "0";
                setTimeout(() => notif.remove(), 500);
            }
        }, 3000);
        </script>
    <?php endif; ?>

    <?php if (!empty($_SESSION['cart'])): ?>
        <table>
            <tr>
                <th>Gambar</th>
                <th>Produk</th>
                <th>Harga</th>
                <th>Qty</th>
                <th>Subtotal</th>
                <th>Aksi</th>
            </tr>
            <?php
            $total = 0;
            foreach ($_SESSION['cart'] as $key => $item):
                $subtotal = $item['harga'] * $item['qty'];
                $total += $subtotal;
            ?>
                <tr>
                    <td><img src="<?php echo htmlspecialchars($item['gambar']); ?>" alt=""></td>
                    <td><?php echo htmlspecialchars($item['nama_menu']); ?></td>
                    <td>Rp<?php echo number_format($item['harga'], 0, ',', '.'); ?></td>
                    <td>
                        <form action="update_cart.php" method="post" style="display:inline;">
                            <input type="hidden" name="key" value="<?php echo $key; ?>">
                            <button type="submit" name="action" value="minus">-</button>
                            <?php echo $item['qty']; ?>
                            <button type="submit" name="action" value="plus">+</button>
                        </form>
                    </td>
                    <td>Rp<?php echo number_format($subtotal, 0, ',', '.'); ?></td>
                    <td class="actions">
                        <a class="btn-danger" href="cart.php?hapus=<?php echo $key; ?>">Hapus</a>
                    </td>
                </tr>
            <?php endforeach; ?>
        </table>

        <div class="total">Total: Rp<?php echo number_format($total, 0, ',', '.'); ?></div>
        <div class="checkout">
            <a class="btn-back" href="index.php">← Kembali</a>
            <a class="btn-primary" href="checkout.php">Checkout</a>
        </div>

    <?php else: ?>
        <p>Keranjang masih kosong.</p>
        <a class="btn-back" href="index.php">← Kembali ke Menu</a>
    <?php endif; ?>
</div>
</body>
</html>
