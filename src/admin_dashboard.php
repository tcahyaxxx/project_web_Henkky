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
    $stmt = $pdo->prepare("DELETE FROM detail_pesanan WHERE id_pesanan = ?");
    $stmt->execute([$id_pesanan]);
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
        'transfer' => ['label' => 'Transfer Bank', 'icon' => '🏦'],
        'ewallet' => ['label' => 'E-Wallet', 'icon' => '💳'],
        'cod' => ['label' => 'COD', 'icon' => '💵'],
        'cash' => ['label' => 'Bayar di Kasir', 'icon' => '💰']
    ];
    return $methods[$method] ?? ['label' => ucfirst($method), 'icon' => '💳'];
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BESKEMS</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {margin:0; padding:0; box-sizing:border-box;}
        
        body {
            font-family: 'Inter', -apple-system, BlinkMacSystemFont, sans-serif;
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
            color: #1f2937;
            min-height: 100vh;
        }

        /* Sidebar */
        .sidebar {
            position: fixed;
            left: 0;
            top: 0;
            width: 260px;
            height: 100vh;
            background: linear-gradient(180deg, #064E3B 0%, #065f46 100%);
            padding: 2rem 0;
            box-shadow: 4px 0 20px rgba(0,0,0,0.1);
            z-index: 100;
        }

        .logo {
            text-align: center;
            padding: 0 1.5rem 2rem;
            border-bottom: 1px solid rgba(255,255,255,0.1);
        }

        .logo h1 {
            color: #10B981;
            font-size: 1.8rem;
            font-weight: 700;
            margin-bottom: 0.3rem;
        }

        .logo p {
            color: rgba(255,255,255,0.7);
            font-size: 0.85rem;
        }

        .nav-menu {
            padding: 1.5rem 0;
        }

        .nav-item {
            padding: 0.9rem 1.5rem;
            color: rgba(255,255,255,0.8);
            display: flex;
            align-items: center;
            gap: 12px;
            cursor: pointer;
            transition: all 0.3s;
            font-size: 0.95rem;
            border-left: 3px solid transparent;
            text-decoration: none;
        }

        .nav-item:hover, .nav-item.active {
            background: rgba(16, 185, 129, 0.15);
            color: #10B981;
            border-left-color: #10B981;
        }

        .nav-icon {
            font-size: 1.3rem;
        }

        .user-section {
            position: absolute;
            bottom: 0;
            width: 100%;
            padding: 1.5rem;
            border-top: 1px solid rgba(255,255,255,0.1);
            background: rgba(0,0,0,0.1);
        }

        .user-info {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 1rem;
        }

        .user-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: #10B981;
            display: flex;
            align-items: center;
            justify-content: center;
            font-weight: 700;
            color: white;
        }

        .user-name {
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
        }

        /* Main Content */
        .main-content {
            margin-left: 260px;
            padding: 2rem 2.5rem;
            min-height: 100vh;
        }

        .header-bar {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2.5rem;
        }

        .header-title h2 {
            font-size: 2rem;
            color: #064E3B;
            margin-bottom: 0.3rem;
        }

        .header-title p {
            color: #6b7280;
            font-size: 0.95rem;
        }

        .header-actions {
            display: flex;
            gap: 1rem;
        }

        .btn {
            padding: 0.75rem 1.5rem;
            border: none;
            border-radius: 10px;
            cursor: pointer;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 600;
            display: inline-flex;
            align-items: center;
            gap: 8px;
            transition: all 0.3s;
            box-shadow: 0 2px 8px rgba(0,0,0,0.1);
        }

        .btn-primary {
            background: linear-gradient(135deg, #10B981 0%, #059669 100%);
            color: white;
        }

        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 4px 12px rgba(16, 185, 129, 0.4);
        }

        .btn-danger {
            background: linear-gradient(135deg, #ef4444 0%, #dc2626 100%);
            color: white;
        }

        .btn-warning {
            background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%);
            color: white;
        }

        .btn-secondary {
            background: #6b7280;
            color: white;
        }

        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.85rem;
        }

        /* Stats Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: white;
            padding: 1.8rem;
            border-radius: 16px;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 8px 30px rgba(16, 185, 129, 0.2);
        }

        .stat-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #10B981 0%, #059669 100%);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: start;
            margin-bottom: 1rem;
        }

        .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
        }

        .stat-number {
            font-size: 2.2rem;
            font-weight: 700;
            color: #064E3B;
            margin-bottom: 0.3rem;
        }

        .stat-label {
            color: #6b7280;
            font-size: 0.9rem;
            font-weight: 500;
        }

        /* Section Card */
        .card {
            background: white;
            border-radius: 16px;
            padding: 2rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            margin-bottom: 2rem;
        }

        .card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #f3f4f6;
        }

        .card-title {
            font-size: 1.4rem;
            color: #064E3B;
            font-weight: 700;
            display: flex;
            align-items: center;
            gap: 10px;
        }

        /* Table */
        .table-wrapper {
            overflow-x: auto;
        }

        table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        table thead {
            background: linear-gradient(135deg, #f0fdf4 0%, #dcfce7 100%);
        }

        table th {
            padding: 1rem;
            text-align: left;
            font-weight: 600;
            color: #064E3B;
            font-size: 0.9rem;
            border-bottom: 2px solid #10B981;
        }

        table td {
            padding: 1rem;
            border-bottom: 1px solid #f3f4f6;
        }

        table tbody tr {
            transition: all 0.2s;
        }

        table tbody tr:hover {
            background: #f9fafb;
        }

        /* Badge */
        .badge {
            display: inline-flex;
            align-items: center;
            gap: 5px;
            padding: 6px 12px;
            border-radius: 8px;
            font-size: 0.85rem;
            font-weight: 600;
        }

        .badge-dine {
            background: #dbeafe;
            color: #1e40af;
        }

        .badge-take {
            background: #fee2e2;
            color: #991b1b;
        }

        /* Payment Proof */
        .payment-proof {
            width: 50px;
            height: 50px;
            object-fit: cover;
            border-radius: 8px;
            cursor: pointer;
            border: 2px solid #e5e7eb;
            transition: all 0.3s;
        }

        .payment-proof:hover {
            transform: scale(1.1);
            border-color: #10B981;
        }

        /* Menu Grid */
        .menu-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(220px, 1fr));
            gap: 1.5rem;
        }

        .menu-card {
            background: white;
            border: 2px solid #e5e7eb;
            border-radius: 12px;
            padding: 1.5rem;
            text-align: center;
            transition: all 0.3s;
            position: relative;
        }

        .menu-card:hover {
            border-color: #10B981;
            transform: translateY(-5px);
            box-shadow: 0 8px 20px rgba(16, 185, 129, 0.2);
        }

        .menu-card.editing {
            border-color: #f59e0b;
            background: #fffbeb;
        }

        .menu-img {
            width: 80px;
            height: 80px;
            border-radius: 50%;
            object-fit: cover;
            margin: 0 auto 1rem;
            border: 3px solid #10B981;
        }

        .menu-name {
            font-size: 1.1rem;
            font-weight: 600;
            color: #064E3B;
            margin-bottom: 0.5rem;
        }

        .menu-desc {
            font-size: 0.85rem;
            color: #6b7280;
            margin-bottom: 1rem;
            height: 40px;
            overflow: hidden;
        }

        .menu-price {
            font-size: 1.3rem;
            font-weight: 700;
            color: #10B981;
            margin-bottom: 1rem;
        }

        .menu-actions {
            display: flex;
            gap: 8px;
            justify-content: center;
        }

        /* Form */
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 1.5rem;
        }

        .form-group {
            display: flex;
            flex-direction: column;
        }

        .form-group label {
            font-size: 0.9rem;
            font-weight: 600;
            margin-bottom: 0.5rem;
            color: #374151;
        }

        .form-group input {
            padding: 0.75rem;
            border: 2px solid #e5e7eb;
            border-radius: 8px;
            font-size: 0.9rem;
            transition: all 0.3s;
        }

        .form-group input:focus {
            outline: none;
            border-color: #10B981;
            box-shadow: 0 0 0 3px rgba(16, 185, 129, 0.1);
        }

        .edit-form {
            background: linear-gradient(135deg, #fffbeb 0%, #fef3c7 100%);
            border: 2px solid #f59e0b;
            padding: 1.5rem;
            border-radius: 12px;
            margin-bottom: 2rem;
        }

        .success-alert {
            background: linear-gradient(135deg, #d1fae5 0%, #a7f3d0 100%);
            color: #065f46;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 1.5rem;
            border-left: 4px solid #10B981;
            font-weight: 500;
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
            background: rgba(0,0,0,0.9);
            justify-content: center;
            align-items: center;
        }

        .modal-content {
            max-width: 90%;
            max-height: 90%;
            object-fit: contain;
            border-radius: 12px;
        }

        .close-modal {
            position: absolute;
            top: 30px;
            right: 50px;
            color: white;
            font-size: 3rem;
            cursor: pointer;
            transition: all 0.3s;
        }

        .close-modal:hover {
            color: #10B981;
            transform: rotate(90deg);
        }

        @media (max-width: 1024px) {
            .sidebar {
                transform: translateX(-100%);
            }
            .main-content {
                margin-left: 0;
            }
        }

        @media (max-width: 768px) {
            .main-content {
                padding: 1.5rem;
            }
            .stats-grid {
                grid-template-columns: 1fr;
            }
            .form-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <!-- Sidebar -->
    <div class="sidebar">
        <div class="logo">
            <h1>BESKEM'S</h1>
            <p>Admin Dashboard</p>
        </div>

        <div class="nav-menu">
            <a href="javascript:void(0)" class="nav-item active" onclick="scrollToSection('dashboard')">
                <span class="nav-icon">📊</span>
                <span>Dashboard</span>
            </a>
            <a href="javascript:void(0)" class="nav-item" onclick="scrollToSection('pesanan')">
                <span class="nav-icon">🛍️</span>
                <span>Pesanan</span>
            </a>
            <a href="javascript:void(0)" class="nav-item" onclick="scrollToSection('menu')">
                <span class="nav-icon">☕</span>
                <span>Menu</span>
            </a>
            <a href="javascript:void(0)" class="nav-item" onclick="scrollToSection('pelanggan')">
                <span class="nav-icon">👥</span>
                <span>Pelanggan</span>
            </a>
        </div>

        <div class="user-section">
            <div class="user-info">
                <div class="user-avatar"><?= strtoupper(substr($_SESSION['admin']['username'], 0, 1)) ?></div>
                <div>
                    <div class="user-name"><?= htmlspecialchars($_SESSION['admin']['username']) ?></div>
                </div>
            </div>
            <a href="admin_logout.php" class="btn btn-secondary" style="width: 100%; justify-content: center;">
                🚪 Logout
            </a>
        </div>
    </div>

    <!-- Main Content -->
    <div class="main-content">
        <!-- Header -->
        <div class="header-bar">
            <div class="header-title">
                <h2>Dashboard Overview</h2>
                <p>Selamat datang kembali! Kelola bisnis kopi Anda</p>
            </div>
            <div class="header-actions">
                <a href="index.php" class="btn btn-primary">
                    🌐 Lihat Website
                </a>
            </div>
        </div>

        <?php if (isset($_GET['success'])): ?>
            <div class="success-alert">✅ <?= htmlspecialchars($_GET['success']) ?></div>
        <?php endif; ?>

        <!-- Stats -->
        <div class="stats-grid" id="dashboard">
            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?= $total_menu ?></div>
                        <div class="stat-label">Total Menu</div>
                    </div>
                    <div class="stat-icon">☕</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?= $total_pesanan ?></div>
                        <div class="stat-label">Total Pesanan</div>
                    </div>
                    <div class="stat-icon">🛍️</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number"><?= $total_pelanggan ?></div>
                        <div class="stat-label">Total Pelanggan</div>
                    </div>
                    <div class="stat-icon">👥</div>
                </div>
            </div>

            <div class="stat-card">
                <div class="stat-header">
                    <div>
                        <div class="stat-number">Rp<?= number_format($total_pendapatan / 1000, 0) ?></div>
                        <div class="stat-label">Total Pendapatan</div>
                    </div>
                    <div class="stat-icon">💰</div>
                </div>
            </div>
        </div>

        <!-- Pesanan Terbaru -->
        <div class="card" id="pesanan">
            <div class="card-header">
                <h3 class="card-title">🛍️ Pesanan Terbaru</h3>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Tanggal</th>
                            <th>Pelanggan</th>
                            <th>Total</th>
                            <th>Tipe</th>
                            <th>Metode</th>
                            <th>Bukti</th>
                            <th>Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($recent_orders as $order): 
                            $paymentInfo = formatPaymentMethod($order['metode']);
                        ?>
                        <tr>
                            <td><strong>#<?= $order['id'] ?></strong></td>
                            <td><?php
                                $tanggalPesanan = new DateTime($order['tanggal_pesanan']);
                                $serverTimezone = date_default_timezone_get();
                                if ($serverTimezone !== 'Asia/Jakarta') {
                                    $tanggalPesanan->setTimezone(new DateTimeZone('Asia/Jakarta'));
                                }
                                echo $tanggalPesanan->format('d/m/Y H:i');
                            ?></td>
                            <td><?= htmlspecialchars($order['nama']) ?></td>
                            <td><strong>Rp<?= number_format($order['total_harga'], 0, ',', '.') ?></strong></td>
                            <td>
                                <?php if ($order['order_type'] == 'dine-in'): ?>
                                    <span class="badge badge-dine">
                                        🍽️ Dine In
                                        <?php if ($order['table_number']): ?>
                                            - Meja <?= $order['table_number'] ?>
                                        <?php endif; ?>
                                    </span>
                                <?php else: ?>
                                    <span class="badge badge-take">🥡 Take Away</span>
                                <?php endif; ?>
                            </td>
                            <td><?= $paymentInfo['icon'] ?> <?= $paymentInfo['label'] ?></td>
                            <td>
                                <?php if (!empty($order['bukti_pembayaran'])): ?>
                                    <img src="<?= htmlspecialchars($order['bukti_pembayaran']) ?>" 
                                         class="payment-proof"
                                         onclick="openModal('<?= htmlspecialchars($order['bukti_pembayaran']) ?>')">
                                <?php else: ?>
                                    <span style="color: #999;">-</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <a href="struk.php?id=<?= $order['id'] ?>" class="btn btn-primary btn-sm" target="_blank">📄 Struk</a>
                                <a href="?delete_order=<?= $order['id'] ?>" 
                                   class="btn btn-danger btn-sm"
                                   onclick="return confirm('Yakin hapus?')">🗑️</a>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Kelola Menu -->
        <div class="card" id="menu">
            <div class="card-header">
                <h3 class="card-title">☕ Kelola Menu</h3>
            </div>

            <?php if ($edit_menu): ?>
            <div class="edit-form">
                <h3 style="color: #f59e0b; margin-bottom: 1rem;">✏️ Edit: <?= htmlspecialchars($edit_menu['nama_menu']) ?></h3>
                <form method="POST">
                    <input type="hidden" name="id_menu" value="<?= $edit_menu['id_menu'] ?>">
                    <div class="form-grid">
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
                            <label>Gambar</label>
                            <input type="text" name="gambar" value="<?= htmlspecialchars($edit_menu['gambar']) ?>" required>
                        </div>
                    </div>
                    <div style="display: flex; gap: 10px;">
                        <button type="submit" name="update_menu" class="btn btn-warning">💾 Update</button>
                        <a href="admin_dashboard.php" class="btn btn-secondary">❌ Batal</a>
                    </div>
                </form>
            </div>
            <?php endif; ?>

            <form method="POST">
                <div class="form-grid">
                    <div class="form-group">
                        <label>Nama Menu</label>
                        <input type="text" name="nama_menu" placeholder="Contoh: Americano" required>
                    </div>
                    <div class="form-group">
                        <label>Harga</label>
                        <input type="number" name="harga" placeholder="25000" required>
                    </div>
                    <div class="form-group">
                        <label>Deskripsi</label>
                        <input type="text" name="deskripsi" placeholder="Kopi hitam tanpa gula" required>
                    </div>
                    <div class="form-group">
                        <label>URL Gambar</label>
                        <input type="text" name="gambar" placeholder="img/product/kopi.jpg" required>
                    </div>
                </div>
                <button type="submit" name="add_menu" class="btn btn-primary">➕ Tambah Menu</button>
            </form>

            <div class="menu-grid" style="margin-top: 2rem;">
                <?php foreach ($menu_items as $menu): ?>
                <div class="menu-card <?= ($edit_menu && $edit_menu['id_menu'] == $menu['id_menu']) ? 'editing' : '' ?>">
                    <img src="<?= htmlspecialchars($menu['gambar']) ?>" 
                         alt="<?= htmlspecialchars($menu['nama_menu']) ?>" 
                         class="menu-img">
                    <h4 class="menu-name"><?= htmlspecialchars($menu['nama_menu']) ?></h4>
                    <div class="menu-desc"><?= htmlspecialchars($menu['deskripsi']) ?></div>
                    <div class="menu-price">Rp<?= number_format($menu['harga'], 0, ',', '.') ?></div>
                    <div class="menu-actions">
                        <a href="?edit_menu=<?= $menu['id_menu'] ?>" class="btn btn-warning btn-sm">✏️ Edit</a>
                        <a href="?delete_menu=<?= $menu['id_menu'] ?>"
                           class="btn btn-danger btn-sm"
                           onclick="return confirm('Yakin hapus <?= htmlspecialchars($menu['nama_menu']) ?>?')">
                           🗑️ Hapus
                        </a>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Pelanggan Section -->
        <div class="card" id="pelanggan">
            <div class="card-header">
                <h3 class="card-title">👥 Data Pelanggan</h3>
            </div>
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>ID</th>
                            <th>Nama</th>
                            <th>Email</th>
                            <th>No. Telepon</th>
                            <th>Total Pesanan</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $pelanggan_list = $pdo->query("
                            SELECT pl.*, COUNT(p.id) as total_pesanan
                            FROM pelanggan pl
                            LEFT JOIN pesanan p ON pl.id = p.id_pelanggan
                            GROUP BY pl.id
                            ORDER BY total_pesanan DESC
                            LIMIT 20
                        ")->fetchAll();
                        
                        foreach ($pelanggan_list as $customer): 
                        ?>
                        <tr>
                            <td><strong>#<?= $customer['id'] ?></strong></td>
                            <td><?= htmlspecialchars($customer['nama']) ?></td>
                            <td><?= htmlspecialchars($customer['email']) ?></td>
                            <td><?= htmlspecialchars($customer['no_telepon'] ?? '-') ?></td>
                            <td><span class="badge badge-dine"><?= $customer['total_pesanan'] ?> pesanan</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <!-- Modal untuk bukti pembayaran -->
    <div id="imageModal" class="modal" onclick="closeModal()">
        <span class="close-modal">&times;</span>
        <img class="modal-content" id="modalImage">
    </div>

    <script>
    // Function untuk scroll ke section
    function scrollToSection(sectionId) {
        const section = document.getElementById(sectionId);
        if (section) {
            // Remove active dari semua nav items
            document.querySelectorAll('.nav-item').forEach(item => {
                item.classList.remove('active');
            });
            
            // Add active ke item yang diklik
            event.currentTarget.classList.add('active');
            
            // Scroll dengan smooth
            section.scrollIntoView({ 
                behavior: 'smooth', 
                block: 'start',
                inline: 'nearest'
            });
        }
    }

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

    // Smooth scroll animation untuk edit menu
    const editParam = new URLSearchParams(window.location.search).get('edit_menu');
    if (editParam) {
        setTimeout(() => {
            const editForm = document.querySelector('.edit-form');
            if (editForm) {
                editForm.scrollIntoView({ behavior: 'smooth', block: 'center' });
            }
        }, 100);
    }

    // Update active menu on scroll
    let isScrolling = false;
    window.addEventListener('scroll', function() {
        if (isScrolling) return;
        
        const sections = ['dashboard', 'pesanan', 'menu', 'pelanggan'];
        let current = 'dashboard';

        sections.forEach(sectionId => {
            const section = document.getElementById(sectionId);
            if (section) {
                const rect = section.getBoundingClientRect();
                if (rect.top <= 150 && rect.bottom >= 150) {
                    current = sectionId;
                }
            }
        });

        document.querySelectorAll('.nav-item').forEach((item, index) => {
            item.classList.remove('active');
            const itemSection = sections[index];
            if (itemSection === current) {
                item.classList.add('active');
            }
        });
    });
    </script>
</body>
</html>