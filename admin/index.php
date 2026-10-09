<?php
require_once 'auth_check.php';
require_once '../config/koneksi.php';

$jmlProduk = $conn->query('SELECT COUNT(*) AS total FROM produk')->fetch_assoc()['total'];
$jmlPesanan = $conn->query('SELECT COUNT(*) AS total FROM pesanan')->fetch_assoc()['total'];
$totalOmset = $conn->query("SELECT COALESCE(SUM(total), 0) AS total FROM pesanan WHERE status_pesanan NOT IN ('Dibatalkan')")->fetch_assoc()['total'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - E-Grocery</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <header class="navbar navbar-admin">
        <div class="container nav-inner">
            <a href="index.php" class="logo">🛒 E-Grocery Admin</a>
            <nav>
                <a href="index.php">Dashboard</a>
                <a href="produk.php">Produk</a>
                <a href="pesanan.php">Pesanan</a>
                <a href="logout.php" onclick="return confirm('Logout?');">Logout (<?= htmlspecialchars($_SESSION['username_admin']) ?>)</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Dashboard</h2>
        <div class="grid stat-grid">
            <div class="card stat">
                <span class="stat-angka"><?= (int)$jmlProduk ?></span>
                <span class="stat-label">Produk</span>
            </div>
            <div class="card stat">
                <span class="stat-angka"><?= (int)$jmlPesanan ?></span>
                <span class="stat-label">Pesanan</span>
            </div>
            <div class="card stat">
                <span class="stat-angka"><?= rupiah($totalOmset) ?></span>
                <span class="stat-label">Total Penjualan</span>
            </div>
        </div>
    </main>
</body>
</html>