<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

$keranjang = isset($_SESSION['keranjang']) ? $_SESSION['keranjang'] : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
    $id = isset($_POST['id_produk']) ? (int)$_POST['id_produk'] : 0;

    if (isset($keranjang[$id])) {
        if ($aksi === 'hapus') {
            unset($keranjang[$id]);
        } elseif ($aksi === 'update') {
            $jumlah = isset($_POST['jumlah']) ? max(1, (int)$_POST['jumlah']) : 1;
            if ($jumlah > $keranjang[$id]['stok']) {
                $_SESSION['info'] = 'Jumlah tidak boleh melebihi stok (' . $keranjang[$id]['stok'] . ').';
            } else {
                $keranjang[$id]['jumlah'] = $jumlah;
            }
        }
    }
    $_SESSION['keranjang'] = $keranjang;
    header('Location: keranjang.php');
    exit;
}

$total = 0;
foreach ($keranjang as $item) {
    $total += $item['harga'] * $item['jumlah'];
}
$info = isset($_SESSION['info']) ? $_SESSION['info'] : '';
unset($_SESSION['info']);
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Keranjang - E-Grocery</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/notifications.js"></script>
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
                    <a href="pesanan.php">Pesanan <span class="badge" data-notif-badge="orders" style="margin-left:4px; display:none;"></span></a>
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
        <h2>Keranjang Belanja</h2>

        <?php if ($info): ?>
            <div class="alert"><?= htmlspecialchars($info) ?></div>
        <?php endif; ?>

        <?php if (!$keranjang): ?>
            <p class="empty">Keranjang masih kosong. <a href="produk.php">Mulai belanja</a>.</p>
        <?php else: ?>
            <table class="table">
                <thead>
                    <tr>
                        <th>Produk</th>
                        <th>Harga</th>
                        <th>Jumlah</th>
                        <th>Subtotal</th>
                        <th>Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($keranjang as $item): ?>
                        <tr>
                            <td><?= htmlspecialchars($item['nama']) ?></td>
                            <td><?= rupiah($item['harga']) ?></td>
                            <td>
                                <form method="post" class="form-inline">
                                    <input type="hidden" name="id_produk" value="<?= (int)$item['id_produk'] ?>">
                                    <input type="hidden" name="aksi" value="update">
                                    <input type="number" name="jumlah" value="<?= (int)$item['jumlah'] ?>" min="1" max="<?= (int)$item['stok'] ?>" style="width:70px">
                                    <button class="btn btn-outline btn-sm">Ubah</button>
                                </form>
                            </td>
                            <td><?= rupiah($item['harga'] * $item['jumlah']) ?></td>
                            <td>
                                <form method="post" onsubmit="return confirm('Hapus item ini?');">
                                    <input type="hidden" name="id_produk" value="<?= (int)$item['id_produk'] ?>">
                                    <input type="hidden" name="aksi" value="hapus">
                                    <button class="btn btn-danger btn-sm">Hapus</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
                <tfoot>
                    <tr>
                        <th colspan="3" class="text-right">Total</th>
                        <th colspan="2"><?= rupiah($total) ?></th>
                    </tr>
                </tfoot>
            </table>

            <div class="actions">
                <a href="produk.php" class="btn btn-outline">Lanjut Belanja</a>
                <a href="checkout.php" class="btn btn-primary">Checkout</a>
            </div>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>
<?php
$notifData = $GLOBALS['unreadData'] ?? ['chat'=>0,'orders'=>0,'is_admin'=>false,'is_customer'=>false,'user_id'=>0];
?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (window.EGroceryNotifications) {
            window.EGroceryNotifications.init(<?= json_encode($notifData) ?>);
        }
    });
</script>
</body>
</html>