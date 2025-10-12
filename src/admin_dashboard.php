<?php
session_start();
include "koneksi.php";

// Cek login admin
if (!isset($_SESSION['admin'])) {
    header("Location: admin_auth.php");
    exit;
}

// Statistik
$total_menu      = $pdo->query("SELECT COUNT(*) FROM Menu")->fetchColumn();
$total_pesanan   = $pdo->query("SELECT COUNT(*) FROM pesanan")->fetchColumn();
$total_pelanggan = $pdo->query("SELECT COUNT(*) FROM pelanggan")->fetchColumn();
$total_pendapatan = $pdo->query("SELECT SUM(total_harga) FROM pesanan")->fetchColumn() ?? 0;

// Pesanan terbaru dengan bukti pembayaran, order_type, dan table_number
$recent_orders = $pdo->query("
    SELECT p.id, p.tanggal_pesanan, p.total_harga, pl.nama, p.metode, p.bukti_pembayaran, p.order_type, p.table_number
    FROM pesanan p
    JOIN pelanggan pl ON p.id_pelanggan = pl.id
    ORDER BY p.tanggal_pesanan DESC
    LIMIT 10
")->fetchAll();

// Data menu
$menu_items = $pdo->query("SELECT * FROM Menu ORDER BY nama_menu")->fetchAll();

// Ambil menu untuk edit
$edit_menu = null;
if (isset($_GET['edit_menu'])) {
    $id_edit = $_GET['edit_menu'];
    $stmt = $pdo->prepare("SELECT * FROM Menu WHERE id_menu = ?");
    $stmt->execute([$id_edit]);
    $edit_menu = $stmt->fetch();
}

// Hapus pesanan
if (isset($_GET['delete_order'])) {
    $id_pesanan = $_GET['delete_order'];
    
    // Hapus detail pesanan terlebih dahulu
    $stmt = $pdo->prepare("DELETE FROM detail_pesanan WHERE id_pesanan = ?");
    $stmt->execute([$id_pesanan]);
    
    // Hapus pesanan
    $stmt = $pdo->prepare("DELETE FROM pesanan WHERE id = ?");
    if ($stmt->execute([$id_pesanan])) {
        header("Location: admin_dashboard.php?success=Pesanan berhasil dihapus");
        exit;
    }
}

// Hapus menu
if (isset($_GET['delete_menu'])) {
    $id_menu = $_GET['delete_menu'];
    $stmt = $pdo->prepare("DELETE FROM Menu WHERE id_menu = ?");
    if ($stmt->execute([$id_menu])) {
        header("Location: admin_dashboard.php?success=Menu berhasil dihapus");
        exit;
    }
}

// Tambah menu
if (isset($_POST['add_menu'])) {
    $nama_menu = trim($_POST['nama_menu']);
    $harga     = $_POST['harga'];
    $deskripsi = trim($_POST['deskripsi']);
    $gambar_in = trim($_POST['gambar']);

    // Pastikan path gambar tersimpan sesuai input
    if (strpos($gambar_in, 'img/') === 0) {
        $gambar = $gambar_in;
    } else {
        $gambar = 'img/product/' . basename($gambar_in);
    }

    $stmt = $pdo->prepare("INSERT INTO Menu (nama_menu, harga, deskripsi, gambar) VALUES (?, ?, ?, ?)");
    if ($stmt->execute([$nama_menu, $harga, $deskripsi, $gambar])) {
        header("Location: admin_dashboard.php?success=Menu berhasil ditambahkan");
        exit;
    }
}

// Update menu
if (isset($_POST['update_menu'])) {
    $id_menu   = $_POST['id_menu'];
    $nama_menu = trim($_POST['nama_menu']);
    $harga     = $_POST['harga'];
    $deskripsi = trim($_POST['deskripsi']);
    $gambar_in = trim($_POST['gambar']);

    // Pastikan path gambar tersimpan sesuai input
    if (strpos($gambar_in, 'img/') === 0) {
        $gambar = $gambar_in;
    } else {
        $gambar = 'img/product/' . basename($gambar_in);
    }

    $stmt = $pdo->prepare("UPDATE Menu SET nama_menu = ?, harga = ?, deskripsi = ?, gambar = ? WHERE id_menu = ?");
    if ($stmt->execute([$nama_menu, $harga, $deskripsi, $gambar, $id_menu])) {
        header("Location: admin_dashboard.php?success=Menu berhasil diupdate");
        exit;
    }
}

// Function untuk format metode pembayaran
function formatPaymentMethod($method) {
    $methods = [
        'transfer' => ['label' => 'Transfer Bank', 'color' => 'success'],
        'ewallet' => ['label' => 'E-Wallet', 'color' => 'warning'],
        'cod' => ['label' => 'COD', 'color' => 'info'],
        'cash' => ['label' => 'Bayar di Kasir', 'color' => 'secondary']
    ];
    return $methods[$method] ?? ['label' => ucfirst($method), 'color' => 'secondary'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BESKEMS</title>
    <style>
        * {margin:0; padding:0; box-sizing:border-box;}
        body {
            font-family: Arial, sans-serif;
            background: #f5f5f5;
            color: #333;
        }
        .header {
            background: #064E3B; color: white;
            padding: 1rem 2rem;
            display: flex; justify-content: space-between; align-items: center;
        }
        .header h1 { color: #10B981; font-size: 1.5rem; }
        .header-right { display: flex; gap: 1rem; align-items: center; }
        .btn {
            padding: 8px 16px; border: none;
            border-radius: 5px; cursor: pointer;
            text-decoration: none; font-size: 14px;
            display: inline-block;
        }
        .btn-primary { background: #10B981; color: white; }
        .btn-primary:hover { background: #059669; }
        .btn-danger { background: #dc2626; color: white; }
        .btn-danger:hover { background: #b91c1c; }
        .btn-warning { background: #f59e0b; color: white; }
        .btn-warning:hover { background: #d97706; }
        .btn-secondary { background: #6b7280; color: white; }
        .btn-info { background: #3b82f6; color: white; }
        .btn-info:hover { background: #2563eb; }

        .container { max-width: 1400px; margin: 0 auto; padding: 2rem; }

        /* Statistik */
        .stats {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem; margin-bottom: 2rem;
        }
        .stat-card {
            background: white; padding: 1.5rem;
            border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            text-align: center;
        }
        .stat-number {
            font-size: 2rem; font-weight: bold;
            color: #10B981; margin-bottom: 0.5rem;
        }
        .stat-label { color: #666; font-size: 0.9rem; }

        /* Section */
        .section {
            background: white; padding: 1.5rem;
            border-radius: 10px; box-shadow: 0 2px 10px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        .section-title {
            font-size: 1.2rem; color: #10B981;
            margin-bottom: 1rem; border-bottom: 2px solid #f0f0f0;
            padding-bottom: 0.5rem;
        }

        /* Table */
        table { width: 100%; border-collapse: collapse; }
        table th, table td {
            padding: 10px; text-align: left; border-bottom: 1px solid #f0f0f0;
        }
        table th { background: #f8f9fa; font-weight: bold; }

        /* Bukti Pembayaran */
        .payment-proof {
            width: 60px;
            height: 60px;
            object-fit: cover;
            border-radius: 5px;
            cursor: pointer;
            border: 2px solid #ddd;
            transition: all 0.3s;
        }
        .payment-proof:hover {
            transform: scale(1.1);
            border-color: #10B981;
        }

        /* Modal */
        .modal {
            display: none;
            position: fixed;
            z-index: 1000;
            left: 0;
            top: 0;
            width: 100%;
            height: 100%;
            background-color: rgba(0,0,0,0.9);
            justify-content: center;
            align-items: center;
        }
        .modal-content {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
        }
        .close-modal {
            position: absolute;
            top: 20px;
            right: 40px;
            color: #f1f1f1;
            font-size: 40px;
            font-weight: bold;
            cursor: pointer;
        }
        .close-modal:hover {
            color: #10B981;
        }

        /* Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(200px, 1fr));
            gap: 1rem; margin-top: 1rem;
        }
        .menu-card {
            border: 1px solid #e0e0e0;
            border-radius: 8px; padding: 1rem;
            text-align: center;
        }
        .menu-card.editing {
            border: 2px solid #f59e0b;
            background: #fffbeb;
        }
        .menu-card img {
            width: 60px; height: 60px;
            border-radius: 50%; object-fit: cover;
            margin-bottom: 10px;
        }
        .menu-card h4 { margin: 5px 0; color: #333; }
        .menu-card p {
            color: #10B981; font-weight: bold; margin-bottom: 5px;
        }
        .menu-desc {
            font-size: 12px; color: #666; margin-bottom: 8px;
            height: 35px; overflow: hidden;
        }
        .menu-actions {
            display: flex;
            gap: 5px;
            justify-content: center;
            margin-top: 10px;
        }

        /* Form */
        .form-inline {
            display: flex; gap: 10px;
            align-items: end; margin-bottom: 1rem;
            flex-wrap: wrap;
        }
        .form-group { display: flex; flex-direction: column; }
        .form-group label {
            font-size: 12px; margin-bottom: 3px; color: #666;
        }
        .form-group input {
            padding: 8px; border: 1px solid #ddd;
            border-radius: 4px; width: 150px;
        }

        .edit-form {
            background: #fffbeb;
            border: 2px solid #f59e0b;
            padding: 1rem;
            border-radius: 8px;
            margin-bottom: 1rem;
        }

        .edit-form h3 {
            color: #f59e0b;
            margin-bottom: 1rem;
        }

        .success {
            background: #d4edda; color: #155724;
            padding: 10px; border-radius: 5px;
            margin-bottom: 1rem; border: 1px solid #c3e6cb;
        }

        .badge {
            display: inline-block;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 12px;
            font-weight: bold;
        }
        .badge-success { background: #d4edda; color: #155724; }
        .badge-warning { background: #fff3cd; color: #856404; }
        .badge-info { background: #cfe2ff; color: #084298; }
        .badge-secondary { background: #e2e3e5; color: #41464b; }

        .order-type-badge {
            display: inline-flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: bold;
            background: #f0f9ff;
            color: #0369a1;
        }

        @media (max-width: 768px) {
            .form-inline { flex-direction: column; align-items: stretch; }
            .form-group input { width: 100%; }
            table { font-size: 12px; }
            .btn { padding: 6px 10px; font-size: 12px; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="header">
        <h1>KASIR Beskem'S</h1>
        <div class="header-right">
            <span>Selamat datang, <?= htmlspecialchars($_SESSION['admin']['username']) ?></span>
            <a href="index.php" class="btn btn-primary">Lihat Website</a>
            <a href="admin_logout.php" class="btn btn-secondary">Logout</a>
        </div>
    </div>

    <div class="container">
        <?php if (isset($_GET['success'])): ?>
            <div class="success"><?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>

        <!-- Statistik -->
        <div class="stats">
            <div class="stat-card">
                <div class="stat-number"><?= $total_menu ?></div>
                <div class="stat-label">Total Menu</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $total_pesanan ?></div>
                <div class="stat-label">Total Pesanan</div>
            </div>
            <div class="stat-card">
                <div class="stat-number"><?= $total_pelanggan ?></div>
                <div class="stat-label">Total Pelanggan</div>
            </div>
            <div class="stat-card">
                <div class="stat-number">Rp<?= number_format($total_pendapatan, 0, ',', '.') ?></div>
                <div class="stat-label">Total Pendapatan</div>
            </div>
        </div>

        <!-- Pesanan Terbaru -->
        <div class="section">
            <h2 class="section-title">Pesanan Terbaru</h2>
            <table>
                <thead>
                    <tr>
                        <th>ID</th>
                        <th>Tanggal</th>
                        <th>Pelanggan</th>
                        <th>Total</th>
                        <th>Tipe</th>
                        <th>Metode</th>
                        <th>Bukti Bayar</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($recent_orders as $order): 
                        $paymentInfo = formatPaymentMethod($order['metode']);
                    ?>
                    <tr>
                        <td>#<?= $order['id'] ?></td>
                        <td><?php
                            $tanggalPesanan = new DateTime($order['tanggal_pesanan']);
                            $serverTimezone = date_default_timezone_get();
                            if ($serverTimezone !== 'Asia/Jakarta') {
                                $tanggalPesanan->setTimezone(new DateTimeZone('Asia/Jakarta'));
                            }
                            echo $tanggalPesanan->format('d/m/Y H:i');
                        ?> WIB</td>
                        <td><?= htmlspecialchars($order['nama']) ?></td>
                        <td>Rp<?= number_format($order['total_harga'], 0, ',', '.') ?></td>
                        <td>
                            <?php if ($order['order_type'] == 'dine-in'): ?>
                                <span class="order-type-badge">
                                    🍽️ Dine In
                                    <?php if ($order['table_number']): ?>
                                        <span style="background:#fef3c7; padding:2px 6px; border-radius:3px;">
                                            Meja <?= $order['table_number'] ?>
                                        </span>
                                    <?php endif; ?>
                                </span>
                            <?php else: ?>
                                <span class="order-type-badge" style="background:#fef2f2; color:#991b1b;">
                                    🥡 Take Away
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-<?= $paymentInfo['color'] ?>">
                                <?= $paymentInfo['label'] ?>
                            </span>
                        </td>
                        <td>
                            <?php if (!empty($order['bukti_pembayaran'])): ?>
                                <img src="<?= htmlspecialchars($order['bukti_pembayaran']) ?>" 
                                     alt="Bukti Bayar" 
                                     class="payment-proof"
                                     onclick="openModal('<?= htmlspecialchars($order['bukti_pembayaran']) ?>')">
                            <?php else: ?>
                                <span style="color: #999; font-size: 11px;">
                                    <?php if (in_array($order['metode'], ['cod', 'cash'])): ?>
                                        Tidak perlu
                                    <?php else: ?>
                                        Tidak ada
                                    <?php endif; ?>
                                </span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <a href="struk.php?id=<?= $order['id'] ?>" class="btn btn-primary" target="_blank">Struk</a>
                            <a href="?delete_order=<?= $order['id'] ?>" 
                               class="btn btn-danger"
                               onclick="return confirm('Yakin hapus pesanan #<?= $order['id'] ?>?')">
                               Hapus
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>

        <!-- Kelola Menu -->
        <div class="section">
            <h2 class="section-title">Kelola Menu</h2>

            <?php if ($edit_menu): ?>
            <!-- Form Edit Menu -->
            <div class="edit-form">
                <h3>✏️ Edit Menu: <?= htmlspecialchars($edit_menu['nama_menu']) ?></h3>
                <form method="POST" class="form-inline">
                    <input type="hidden" name="id_menu" value="<?= $edit_menu['id_menu'] ?>">
                    <div class="form-group">
                        <label>Nama Menu</label>
                        <input type="text" name="nama_menu" value="<?= htmlspecialchars($edit_menu['nama_menu']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Harga</label>
                        <input type="number" name="harga" value="<?= $edit_menu['harga'] ?>" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <input type="text" name="deskripsi" value="<?= htmlspecialchars($edit_menu['deskripsi']) ?>" required>
                    </div>
                    <div class="form-group">
                        <label>URL / Nama Gambar</label>
                        <input type="text" name="gambar" value="<?= htmlspecialchars($edit_menu['gambar']) ?>" required>
                    </div>
                    <button type="submit" name="update_menu" class="btn btn-warning">Update Menu</button>
                    <a href="admin_dashboard.php" class="btn btn-secondary">Batal</a>
                </form>
            </div>
            <?php endif; ?>

            <!-- Form Tambah Menu -->
            <form method="POST" class="form-inline">
                <div class="form-group">
                    <label>Nama Menu</label>
                    <input type="text" name="nama_menu" required>
                </div>
                <div class="form-group">
                    <label>Harga</label>
                    <input type="number" name="harga" required>
                </div>
                <div class="form-group">
                    <label>Deskripsi</label>
                    <input type="text" name="deskripsi" placeholder="Contoh: Kopi hitam tanpa gula" required>
                </div>
                <div class="form-group">
                    <label>URL / Nama Gambar</label>
                    <input type="text" name="gambar" placeholder="contoh: img/product/kopi.jpg" required>
                </div>
                <button type="submit" name="add_menu" class="btn btn-primary">Tambah Menu</button>
            </form>

            <!-- Daftar Menu -->
            <div class="menu-grid">
                <?php foreach ($menu_items as $menu): ?>
                <div class="menu-card <?= ($edit_menu && $edit_menu['id_menu'] == $menu['id_menu']) ? 'editing' : '' ?>">
                    <img src="<?= htmlspecialchars($menu['gambar']) ?>" alt="<?= htmlspecialchars($menu['nama_menu']) ?>">
                    <h4><?= htmlspecialchars($menu['nama_menu']) ?></h4>
                    <div class="menu-desc"><?= htmlspecialchars($menu['deskripsi']) ?></div>
                    <p>Rp<?= number_format($menu['harga'], 0, ',', '.') ?></p>
                    <div class="menu-actions">
                        <a href="?edit_menu=<?= $menu['id_menu'] ?>" class="btn btn-warning">Edit</a>
                        <a href="?delete_menu=<?= $menu['id_menu'] ?>"
                           class="btn btn-danger"
                           onclick="return confirm('Yakin hapus menu <?= htmlspecialchars($menu['nama_menu']) ?>?')">
                           Hapus
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>
    </div>

    <!-- Modal untuk bukti pembayaran -->
    <div id="imageModal" class="modal" onclick="closeModal()">
        <span class="close-modal">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>

    <script>
    function openModal(imageSrc) {
        const modal = document.getElementById('imageModal');
        const modalImg = document.getElementById('modalImage');
        modal.style.display = 'flex';
        modalImg.src = imageSrc;
    }

    function closeModal() {
        document.getElementById('imageModal').style.display = 'none';
    }

    // Close modal with Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape') {
            closeModal();
        }
    });
    </script>
</body>
</html>