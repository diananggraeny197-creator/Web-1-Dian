<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

$idPelanggan = isset($_SESSION['id_pelanggan']) ? (int)$_SESSION['id_pelanggan'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $idPesanan = isset($_POST['id_pesanan']) ? (int)$_POST['id_pesanan'] : 0;

    $stmt = $conn->prepare("SELECT id_pesanan FROM pesanan WHERE id_pesanan = ? AND id_pelanggan = ? AND status_pesanan = 'Menunggu'");
    $stmt->bind_param('ii', $idPesanan, $idPelanggan);
    $stmt->execute();
    if ($stmt->get_result()->num_rows === 1) {
        mysqli_begin_transaction($conn);
        try {
            $stmt = $conn->prepare("UPDATE pesanan SET status_pesanan = 'Dibatalkan' WHERE id_pesanan = ?");
            $stmt->bind_param('i', $idPesanan);
            $stmt->execute();

            $stmt = $conn->prepare('SELECT id_produk, jumlah FROM detail_pesanan WHERE id_pesanan = ?');
            $stmt->bind_param('i', $idPesanan);
            $stmt->execute();
            $detail = $stmt->get_result();

            $stmt = $conn->prepare('UPDATE produk SET stok = stok + ? WHERE id_produk = ?');
            while ($d = $detail->fetch_assoc()) {
                $stmt->bind_param('ii', $d['jumlah'], $d['id_produk']);
                $stmt->execute();
            }
            mysqli_commit($conn);
            $info = 'Pesanan berhasil dibatalkan.';
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $info = 'Gagal membatalkan pesanan.';
        }
    } else {
        $info = 'Pesanan tidak dapat dibatalkan.';
    }
    header('Location: pesanan.php?info=' . urlencode($info));
    exit;
}

$info = isset($_GET['info']) ? $_GET['info'] : '';

if ($idPelanggan > 0) {
    $stmt = $conn->prepare('SELECT p.*, pel.nama, pel.no_hp, pel.alamat
                            FROM pesanan p JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
                            WHERE p.id_pelanggan = ?
                            ORDER BY p.id_pesanan DESC');
    $stmt->bind_param('i', $idPelanggan);
    $stmt->execute();
    $pesanan = $stmt->get_result();
} else {
    $pesanan = null;
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Pesanan Saya - E-Grocery</title>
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
        <h2>Pesanan Saya</h2>

        <?php if ($info): ?>
            <div class="alert"><?= htmlspecialchars($info) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['baru'])): ?>
            <div class="alert alert-success">Pesanan berhasil dibuat! Simpan ini untuk melihat pesanan Anda selama sesi ini.</div>
        <?php endif; ?>

        <?php if (!$pesanan || $pesanan->num_rows === 0): ?>
            <p class="empty">
                Belum ada pesanan. <a href="produk.php">Belanja dulu, yuk!</a>
            </p>
        <?php else: ?>
            <?php while ($o = $pesanan->fetch_assoc()): ?>
                <div class="card order-card">
                    <div class="order-head">
                        <div>
                            <strong>#<?= (int)$o['id_pesanan'] ?></strong> —
                            <?= date('d M Y H:i', strtotime($o['tanggal'])) ?>
                        </div>
                        <span class="badge badge-<?= strtolower($o['status_pesanan']) ?>"><?= htmlspecialchars($o['status_pesanan']) ?></span>
                    </div>
                    <div class="order-detail">
                        <div>
                            Total: <strong><?= rupiah($o['total']) ?></strong><br>
                            Pembayaran: <?= htmlspecialchars($o['metode_pembayaran']) ?>
                        </div>
                        <div style="display:flex; gap:8px; flex-wrap:wrap;">
                            <a href="detail_pesanan.php?id=<?= (int)$o['id_pesanan'] ?>" class="btn btn-outline btn-sm">Lihat Detail</a>
                            <?php if ($o['status_pesanan'] === 'Menunggu'): ?>
                                <form method="post" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');" style="display:inline">
                                    <input type="hidden" name="id_pesanan" value="<?= (int)$o['id_pesanan'] ?>">
                                    <button class="btn btn-danger btn-sm">Batalkan</button>
                                </form>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endwhile; ?>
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