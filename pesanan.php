<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

$idPelanggan = isset($_SESSION['id_pelanggan']) ? (int)$_SESSION['id_pelanggan'] : 0;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $idPesanan = isset($_POST['id_pesanan']) ? (int)$_POST['id_pesanan'] : 0;

    mysqli_begin_transaction($conn);
    try {
        $stmt = $conn->prepare('SELECT status_pesanan FROM pesanan WHERE id_pesanan = ? AND id_pelanggan = ? FOR UPDATE');
        $stmt->bind_param('ii', $idPesanan, $idPelanggan);
        $stmt->execute();
        $pesanan = $stmt->get_result()->fetch_assoc();

        if (!$pesanan || $pesanan['status_pesanan'] !== 'Menunggu') {
            $info = 'Pesanan tidak dapat dibatalkan.';
        } else {
            $stmt = $conn->prepare("UPDATE pesanan SET status_pesanan = 'Dibatalkan' WHERE id_pesanan = ? AND id_pelanggan = ? AND status_pesanan = 'Menunggu'");
            $stmt->bind_param('ii', $idPesanan, $idPelanggan);
            $stmt->execute();
            if ($stmt->affected_rows !== 1) {
                throw new RuntimeException('Status pesanan berubah sebelum pembatalan selesai.');
            }

            $stmt = $conn->prepare('SELECT id_produk, jumlah FROM detail_pesanan WHERE id_pesanan = ?');
            $stmt->bind_param('i', $idPesanan);
            $stmt->execute();
            $detail = $stmt->get_result();

            $stmt = $conn->prepare('UPDATE produk SET stok = stok + ? WHERE id_produk = ?');
            while ($item = $detail->fetch_assoc()) {
                $stmt->bind_param('ii', $item['jumlah'], $item['id_produk']);
                $stmt->execute();
                if ($stmt->affected_rows !== 1) {
                    throw new RuntimeException('Stok produk gagal dipulihkan.');
                }
            }
            $info = 'Pesanan berhasil dibatalkan.';
        }
        mysqli_commit($conn);
    } catch (Throwable $e) {
        mysqli_rollback($conn);
        error_log('Customer cancellation failed for order #' . $idPesanan . ': ' . $e->getMessage());
        $info = 'Gagal membatalkan pesanan. Silakan coba lagi.';
    }
    header('Location: pesanan.php?info=' . urlencode($info));
    exit;
}

$info = isset($_GET['info']) ? $_GET['info'] : '';

$pesananAktif = [];
$riwayatPesanan = [];

if ($idPelanggan > 0) {
    $stmt = $conn->prepare('SELECT p.*, pel.nama, pel.no_hp, pel.alamat
                            FROM pesanan p JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
                            WHERE p.id_pelanggan = ?
                            ORDER BY p.id_pesanan DESC');
    $stmt->bind_param('i', $idPelanggan);
    $stmt->execute();
    $resultPesanan = $stmt->get_result();

    while ($pesanan = $resultPesanan->fetch_assoc()) {
        if (in_array($pesanan['status_pesanan'], ['Menunggu', 'Diproses', 'Dikirim'], true)) {
            $pesananAktif[] = $pesanan;
        } elseif (in_array($pesanan['status_pesanan'], ['Selesai', 'Dibatalkan'], true)) {
            $riwayatPesanan[] = $pesanan;
        }
    }
}

function renderOrderCards($orders, $allowCancellation)
{
    foreach ($orders as $order): ?>
        <div class="card order-card">
            <div class="order-head">
                <div>
                    <strong>#<?= (int)$order['id_pesanan'] ?></strong> —
                    <?= date('d M Y H:i', strtotime($order['tanggal'])) ?>
                </div>
                <span class="badge badge-<?= strtolower($order['status_pesanan']) ?>"><?= htmlspecialchars($order['status_pesanan']) ?></span>
            </div>
            <div class="order-detail">
                <div>
                    Total: <strong><?= rupiah($order['total']) ?></strong><br>
                    Pembayaran: <?= htmlspecialchars($order['metode_pembayaran']) ?>
                </div>
                <div style="display:flex; gap:8px; flex-wrap:wrap;">
                    <a href="detail_pesanan.php?id=<?= (int)$order['id_pesanan'] ?>" class="btn btn-outline btn-sm">Lihat Detail</a>
                    <?php if ($allowCancellation && $order['status_pesanan'] === 'Menunggu'): ?>
                        <form method="post" onsubmit="return confirm('Yakin ingin membatalkan pesanan ini?');" style="display:inline">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_pesanan" value="<?= (int)$order['id_pesanan'] ?>">
                            <button class="btn btn-danger btn-sm">Batalkan</button>
                        </form>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    <?php endforeach;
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
        <h2>Pesanan Saya</h2>

        <?php if ($info): ?>
            <div class="alert"><?= htmlspecialchars($info) ?></div>
        <?php endif; ?>

        <?php if (isset($_GET['baru'])): ?>
            <div class="alert alert-success">Pesanan berhasil dibuat! Simpan ini untuk melihat pesanan Anda selama sesi ini.</div>
        <?php endif; ?>

        <section class="order-section" aria-labelledby="active-orders-title">
            <div class="order-section-head">
                <h3 id="active-orders-title">Pesanan Aktif (Sedang Berjalan)</h3>
                <span class="order-section-count"><?= count($pesananAktif) ?></span>
            </div>
            <?php if ($pesananAktif): ?>
                <?php renderOrderCards($pesananAktif, true); ?>
            <?php else: ?>
                <p class="empty">Tidak ada pesanan yang sedang berjalan.</p>
            <?php endif; ?>
        </section>

        <section class="order-section" aria-labelledby="order-history-title">
            <div class="order-section-head">
                <h3 id="order-history-title">Riwayat Pesanan</h3>
                <span class="order-section-count"><?= count($riwayatPesanan) ?></span>
            </div>
            <?php if ($riwayatPesanan): ?>
                <?php renderOrderCards($riwayatPesanan, false); ?>
            <?php else: ?>
                <p class="empty">Belum ada riwayat pesanan.</p>
            <?php endif; ?>
        </section>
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