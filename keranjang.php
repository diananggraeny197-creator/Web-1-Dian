<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

$keranjang = isset($_SESSION['keranjang']) ? $_SESSION['keranjang'] : [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $aksi = isset($_POST['aksi']) ? $_POST['aksi'] : '';
    $id = isset($_POST['id_produk']) ? (int)$_POST['id_produk'] : 0;

    if (isset($keranjang[$id])) {
        if ($aksi === 'hapus') {
            unset($keranjang[$id]);
        } elseif ($aksi === 'update') {
            $jumlahInput = $_POST['jumlah'] ?? null;
            $jumlah = is_string($jumlahInput) ? filter_var($jumlahInput, FILTER_VALIDATE_INT) : false;
            if ($jumlah === false || $jumlah < 1) {
                $_SESSION['info'] = 'Jumlah harus berupa bilangan bulat minimal 1.';
            } else {
                $stmt = $conn->prepare('SELECT stok FROM produk WHERE id_produk = ?');
                $stmt->bind_param('i', $id);
                $stmt->execute();
                $produkTersedia = $stmt->get_result()->fetch_assoc();
                $stokTersedia = $produkTersedia ? (int)$produkTersedia['stok'] : 0;
                $keranjang[$id]['stok'] = $stokTersedia;
                if ($jumlah > $stokTersedia) {
                    $_SESSION['info'] = 'Stok "' . $keranjang[$id]['nama'] . '" hanya tersisa ' . $stokTersedia . ' buah.';
                } else {
                    $keranjang[$id]['jumlah'] = $jumlah;
                }
            }
        }
    }
    $_SESSION['keranjang'] = $keranjang;
    header('Location: keranjang.php');
    exit;
}

$stockErrors = [];
foreach ($keranjang as $idProduk => &$item) {
    $idProduk = (int)$idProduk;
    $stmt = $conn->prepare('SELECT stok FROM produk WHERE id_produk = ?');
    $stmt->bind_param('i', $idProduk);
    $stmt->execute();
    $produkTersedia = $stmt->get_result()->fetch_assoc();
    $stokTersedia = $produkTersedia ? (int)$produkTersedia['stok'] : 0;
    $item['stok'] = $stokTersedia;
    if ((int)$item['jumlah'] > $stokTersedia) {
        $stockErrors[] = 'Stok "' . $item['nama'] . '" hanya tersisa ' . $stokTersedia . ' buah. Ubah jumlah atau hapus produk dari keranjang.';
    }
}
unset($item);
$_SESSION['keranjang'] = $keranjang;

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
                    <a href="logout.php" class="btn btn-sm btn-logout">Keluar</a>
                <?php else: ?>
                    <a href="pesanan.php">Pesanan</a>
                    <a href="login.php" class="btn btn-sm btn-nav-login">Masuk</a>
                    <a href="register.php" class="btn btn-sm btn-nav-register">Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Keranjang Belanja</h2>

        <?php if ($info): ?>
            <div class="alert"><?= htmlspecialchars($info) ?></div>
        <?php endif; ?>

        <?php foreach ($stockErrors as $stockError): ?>
            <div class="alert alert-error"><?= htmlspecialchars($stockError) ?></div>
        <?php endforeach; ?>

        <?php if (!$keranjang): ?>
            <p class="empty">Keranjang masih kosong. <a href="produk.php">Mulai belanja</a>.</p>
        <?php else: ?>
            <div class="table-responsive mobile-table-wrapper">
            <table class="table responsive-card-table cart-table">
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
                            <td class="cart-product"><?= htmlspecialchars($item['nama']) ?></td>
                            <td class="cart-price" data-label="Harga"><?= rupiah($item['harga']) ?></td>
                            <td class="cart-quantity" data-label="Jumlah">
                                <form method="post" class="form-inline">
                                    <?= csrf_field() ?>
                                    <input type="hidden" name="id_produk" value="<?= (int)$item['id_produk'] ?>">
                                    <input type="hidden" name="aksi" value="update">
                                    <input type="number" name="jumlah" value="<?= (int)$item['jumlah'] ?>" min="1" max="<?= (int)$item['stok'] ?>" style="width:70px">
                                    <button class="btn btn-outline btn-sm">Ubah</button>
                                </form>
                            </td>
                            <td class="cart-subtotal" data-label="Subtotal"><?= rupiah($item['harga'] * $item['jumlah']) ?></td>
                            <td class="cart-actions" data-label="Aksi">
                                <form method="post" onsubmit="return confirm('Hapus item ini?');">
                                    <?= csrf_field() ?>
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
            </div>

            <div class="actions">
                <a href="produk.php" class="btn btn-outline">Lanjut Belanja</a>
                <?php if (!$stockErrors): ?>
                    <a href="checkout.php" class="btn btn-primary">Checkout</a>
                <?php else: ?>
                    <button type="button" class="btn btn-primary" disabled title="Sesuaikan jumlah dengan stok yang tersedia">Checkout</button>
                <?php endif; ?>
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