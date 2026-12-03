<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare('SELECT * FROM produk WHERE id_produk = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$produk = $stmt->get_result()->fetch_assoc();

if (!$produk) {
    die('Produk tidak ditemukan.');
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $jumlahInput = $_POST['jumlah'] ?? null;
    $jumlah = is_string($jumlahInput) ? filter_var($jumlahInput, FILTER_VALIDATE_INT) : false;

    if ($jumlah === false || $jumlah < 1) {
        $error = 'Jumlah harus berupa bilangan bulat minimal 1.';
    } elseif ($jumlah > $produk['stok']) {
        $error = 'Jumlah melebihi stok yang tersedia (' . $produk['stok'] . ').';
    } else {
        $_SESSION['keranjang'][$produk['id_produk']] = [
            'id_produk' => $produk['id_produk'],
            'nama'      => $produk['nama_produk'],
            'harga'     => (int)$produk['harga'],
            'jumlah'    => $jumlah,
            'stok'      => (int)$produk['stok']
        ];
        header('Location: keranjang.php');
        exit;
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($produk['nama_produk']) ?> - E-Grocery</title>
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
        <a href="produk.php" class="back-link">&larr; Kembali ke produk</a>

        <div class="detail-produk">
            <div class="produk-gambar besar">
                <?php if ($produk['gambar'] && is_file(__DIR__ . '/uploads/produk/' . basename($produk['gambar']))): ?>
                    <img src="uploads/produk/<?= htmlspecialchars($produk['gambar']) ?>" alt="<?= htmlspecialchars($produk['nama_produk']) ?>">
                <?php else: ?>
                    <span class="placeholder">📦</span>
                <?php endif; ?>
            </div>

            <div class="produk-info">
                <span class="kategori"><?= htmlspecialchars($produk['kategori']) ?></span>
                <h1><?= htmlspecialchars($produk['nama_produk']) ?></h1>
                <p class="harga besar"><?= rupiah($produk['harga']) ?></p>
                <p class="stok">Stok tersedia: <?= (int)$produk['stok'] ?></p>

                <?php if (isset($error)): ?>
                    <div class="alert alert-error"><?= htmlspecialchars($error) ?></div>
                <?php endif; ?>

                <?php if ($produk['stok'] > 0): ?>
                    <form method="post" class="add-form">
                        <?= csrf_field() ?>
                        <label for="jumlah">Jumlah</label>
                        <input type="number" id="jumlah" name="jumlah" value="1" min="1" max="<?= (int)$produk['stok'] ?>">
                        <button type="submit" class="btn btn-primary">Tambah ke Keranjang</button>
                    </form>
                <?php else: ?>
                    <p class="alert alert-error">Stok habis, mohon menunggu.</p>
                <?php endif; ?>
            </div>
        </div>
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