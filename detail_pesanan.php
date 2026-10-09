<?php
require_once 'config/koneksi.php';

$idPelanggan = isset($_SESSION['id_pelanggan']) ? (int)$_SESSION['id_pelanggan'] : 0;
$idPesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare('SELECT p.*, pel.nama, pel.no_hp, pel.alamat
                        FROM pesanan p JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
                        WHERE p.id_pesanan = ? AND p.id_pelanggan = ?');
$stmt->bind_param('ii', $idPesanan, $idPelanggan);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    die('Pesanan tidak ditemukan.');
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= (int)$pesanan['id_pesanan'] ?> - E-Grocery</title>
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
                <a href="pesanan.php">Pesanan</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <a href="pesanan.php" class="back-link">&larr; Kembali</a>
        <h2>Pesanan #<?= (int)$pesanan['id_pesanan'] ?></h2>

        <div class="card order-info">
            <p><strong>Tanggal:</strong> <?= date('d M Y H:i', strtotime($pesanan['tanggal'])) ?></p>
            <p><strong>Nama:</strong> <?= htmlspecialchars($pesanan['nama']) ?></p>
            <p><strong>No HP:</strong> <?= htmlspecialchars($pesanan['no_hp']) ?></p>
            <p><strong>Alamat:</strong> <?= htmlspecialchars($pesanan['alamat']) ?></p>
            <p><strong>Pembayaran:</strong> <?= htmlspecialchars($pesanan['metode_pembayaran']) ?></p>
            <p><strong>Status:</strong>
                <span class="badge badge-<?= strtolower($pesanan['status_pesanan']) ?>"><?= htmlspecialchars($pesanan['status_pesanan']) ?></span>
            </p>
        </div>

        <?php $detail = $conn->prepare('SELECT dp.*, pr.nama_produk FROM detail_pesanan dp LEFT JOIN produk pr ON dp.id_produk = pr.id_produk WHERE dp.id_pesanan = ?'); ?>
        <?php $detail->bind_param('i', $idPesanan); ?>
        <?php $detail->execute(); ?>
        <table class="table">
            <thead><tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
            <tbody>
                <?php $total = 0; ?>
                <?php while ($d = $detail->get_result()->fetch_assoc()): ?>
                    <?php $total += $d['harga'] * $d['jumlah']; ?>
                    <tr>
                        <td><?= htmlspecialchars($d['nama_produk'] ?? 'Produk terhapus') ?></td>
                        <td><?= rupiah($d['harga']) ?></td>
                        <td><?= (int)$d['jumlah'] ?></td>
                        <td><?= rupiah($d['harga'] * $d['jumlah']) ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
            <tfoot><tr><th colspan="3" class="text-right">Total</th><th><?= rupiah($total) ?></th></tr></tfoot>
        </table>
    </main>

    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>
</body>
</html>