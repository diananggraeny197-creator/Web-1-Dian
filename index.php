<?php
require_once 'config/koneksi.php';

$stmt = $conn->prepare('SELECT * FROM produk ORDER BY id_produk DESC LIMIT 8');
$stmt->execute();
$produkTerbaru = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Grocery - Toko Sembako Online</title>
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

    <section class="banner">
        <div class="container">
            <h1>Belanja Sembako Mudah &amp; Cepat</h1>
            <p>Pesan antar langkah jauh dari rumah. COD atau Transfer, terserah kamu.</p>
            <a href="produk.php" class="btn btn-primary">Lihat Produk</a>
        </div>
    </section>

    <main class="container">
        <h2>Produk Terbaru</h2>
        <div class="grid produk-grid">
            <?php while ($p = $produkTerbaru->fetch_assoc()): ?>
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
    </main>

    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>
</body>
</html>