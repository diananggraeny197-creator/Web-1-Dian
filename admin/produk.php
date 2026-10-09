<?php
require_once 'auth_check.php';
require_once '../config/koneksi.php';

$produk = $conn->query('SELECT * FROM produk ORDER BY id_produk DESC');
$info = isset($_GET['info']) ? $_GET['info'] : '';
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Produk - E-Grocery Admin</title>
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
                <a href="logout.php" onclick="return confirm('Logout?');">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <div class="page-head">
            <h2>Kelola Produk</h2>
            <a href="tambah_produk.php" class="btn btn-primary">+ Tambah Produk</a>
        </div>

        <?php if ($info): ?>
            <div class="alert"><?= htmlspecialchars($info) ?></div>
        <?php endif; ?>

        <table class="table">
            <thead>
                <tr>
                    <th>ID</th><th>Gambar</th><th>Nama</th><th>Kategori</th>
                    <th>Harga</th><th>Stok</th><th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($p = $produk->fetch_assoc()): ?>
                    <tr>
                        <td><?= (int)$p['id_produk'] ?></td>
                        <td>
                            <?php if ($p['gambar'] && file_exists('../uploads/produk/' . $p['gambar'])): ?>
                                <img src="../uploads/produk/<?= htmlspecialchars($p['gambar']) ?>" class="thumb" alt="">
                            <?php else: ?>
                                —
                            <?php endif; ?>
                        </td>
                        <td><?= htmlspecialchars($p['nama_produk']) ?></td>
                        <td><?= htmlspecialchars($p['kategori']) ?></td>
                        <td><?= rupiah($p['harga']) ?></td>
                        <td><?= (int)$p['stok'] ?></td>
                        <td>
                            <a href="edit_produk.php?id=<?= (int)$p['id_produk'] ?>" class="btn btn-outline btn-sm">Edit</a>
                            <form method="post" action="hapus_produk.php" style="display:inline" onsubmit="return confirm('Hapus produk ini?');">
                                <input type="hidden" name="id_produk" value="<?= (int)$p['id_produk'] ?>">
                                <button class="btn btn-danger btn-sm">Hapus</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </main>
</body>
</html>