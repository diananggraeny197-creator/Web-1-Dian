<?php
require_once 'config/koneksi.php';

$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$query = 'SELECT * FROM produk';
$params = [];
$types = '';

if ($kategori !== '' && $kategori !== 'Semua') {
    $query .= ' WHERE kategori = ?';
    $params[] = $kategori;
    $types .= 's';
}
$query .= ' ORDER BY nama_produk ASC';

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$produk = $stmt->get_result();

$stmtK = $conn->query('SELECT DISTINCT kategori FROM produk ORDER BY kategori');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Produk - E-Grocery</title>
    <link rel="stylesheet" href="css/style.css">
</head>
<body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="logo">🛒 E-Grocery</a>
            <nav>
                <a href="index.php">Beranda</a>
                <a href="produk.php">Produk</a>
                <a href="keranjang.php">Keranjang</a>
                <?php if (isset($_SESSION['id_pelanggan'])): ?>
                    <a href="pesanan.php">Pesanan</a>
                    <a href="profil.php">Profil</a>
                    <a href="logout.php" class="btn btn-outline btn-sm">Keluar</a>
                <?php else: ?>
                    <a href="pesanan.php">Pesanan</a>
                    <a href="login.php" class="btn btn-outline btn-sm">Masuk</a>
                    <a href="register.php" class="btn btn-primary btn-sm">Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Daftar Produk</h2>

        <div class="filter">
            <a href="produk.php" class="btn <?= ($kategori === '' || $kategori === 'Semua') ? 'btn-primary' : 'btn-outline' ?> btn-sm">Semua</a>
            <?php while ($k = $stmtK->fetch_assoc()): ?>
                <a href="produk.php?kategori=<?= urlencode($k['kategori']) ?>"
                   class="btn <?= ($kategori === $k['kategori']) ? 'btn-primary' : 'btn-outline' ?> btn-sm"><?= htmlspecialchars($k['kategori']) ?></a>
            <?php endwhile; ?>
        </div>

        <?php if ($produk->num_rows === 0): ?>
            <p class="empty">Tidak ada produk.</p>
        <?php else: ?>
        <div class="grid produk-grid">
            <?php while ($p = $produk->fetch_assoc()): ?>
                <div class="card produk-card">
                    <div class="produk-gambar">
                        <?php if ($p['gambar'] && file_exists('uploads/produk/' . $p['gambar'])): ?>
                            <img src="uploads/produk/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
                        <?php else: ?>
                            <span class="placeholder">📦</span>
                        <?php endif; ?>
                    </div>
                    <div class="produk-info">
                        <span class="kategori"><?= htmlspecialchars($p['kategori']) ?></span>
                        <h3><?= htmlspecialchars($p['nama_produk']) ?></h3>
                        <p class="harga"><?= rupiah($p['harga']) ?></p>
                        <p class="stok">Stok: <?= (int)$p['stok'] ?></p>
                        <a href="detail_produk.php?id=<?= (int)$p['id_produk'] ?>" class="btn btn-primary btn-sm">Detail</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>
</body>
</html>