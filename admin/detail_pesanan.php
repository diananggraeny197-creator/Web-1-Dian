<?php
require_once 'auth_check.php';
require_once '../config/koneksi.php';
require_once '../includes/notifications.php';

$idPesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($idPesanan <= 0) {
    header('Location: pesanan.php');
    exit;
}

$stmt = $conn->prepare('SELECT p.*, pel.nama, pel.no_hp, pel.alamat FROM pesanan p JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan WHERE p.id_pesanan = ?');
$stmt->bind_param('i', $idPesanan);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    header('Location: pesanan.php');
    exit;
}

$stmt = $conn->prepare('SELECT dp.*, pr.nama_produk FROM detail_pesanan dp LEFT JOIN produk pr ON dp.id_produk = pr.id_produk WHERE dp.id_pesanan = ?');
$stmt->bind_param('i', $idPesanan);
$stmt->execute();
$detailItems = $stmt->get_result();

// Get unread count for this order
$stmt = $conn->prepare("SELECT COUNT(*) as unread_count FROM pesan WHERE id_pesanan = ? AND pengirim = 'pelanggan' AND dibaca = 0");
$stmt->bind_param('i', $idPesanan);
$stmt->execute();
$unreadCount = $stmt->get_result()->fetch_assoc()['unread_count'];

// For nav badges
$notifData = $GLOBALS['unreadData'] ?? ['chat'=>0,'orders'=>0,'is_admin'=>false,'is_customer'=>false,'user_id'=>0];
$unreadChat = $notifData['chat'];
$ordersWithUnread = $notifData['orders'];
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Detail Pesanan #<?= (int)$pesanan['id_pesanan'] ?> - E-Grocery Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/notifications.js"></script>
</head>
<body>
    <header class="navbar navbar-admin">
        <div class="container nav-inner">
            <a href="index.php" class="logo">🛒 E-Grocery Admin</a>
            <nav>
                <a href="index.php">Dashboard <span class="badge" data-notif-badge="chat" style="margin-left:4px; display:<?= $unreadChat > 0 ? 'inline-flex' : 'none' ?>;"><?= $unreadChat ?></span></a>
                <a href="produk.php">Produk</a>
                <a href="pesanan.php">Pesanan <span class="badge" data-notif-badge="orders" style="margin-left:4px; display:<?= $ordersWithUnread > 0 ? 'inline-flex' : 'none' ?>;"><?= $ordersWithUnread ?></span></a>
                <a href="logout.php" onclick="return confirm('Logout?');">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <a href="pesanan.php" class="btn btn-outline btn-sm" style="margin-bottom:16px;">&larr; Kembali ke Daftar Pesanan</a>

        <h2>Detail Pesanan #<?= (int)$pesanan['id_pesanan'] ?></h2>

        <div class="card order-info" style="margin-bottom:20px;">
            <div class="order-head">
                <div>
                    <strong>#<?= (int)$pesanan['id_pesanan'] ?></strong> —
                    <?= htmlspecialchars($pesanan['nama']) ?> (<?= htmlspecialchars($pesanan['no_hp']) ?>) —
                    <?= date('d M Y H:i', strtotime($pesanan['tanggal'])) ?>
                </div>
                <span class="badge badge-<?= strtolower($pesanan['status_pesanan']) ?>"><?= htmlspecialchars($pesanan['status_pesanan']) ?></span>
            </div>
            <p class="order-alamat">Alamat: <?= htmlspecialchars($pesanan['alamat']) ?></p>
            <p>
                Total: <strong><?= rupiah($pesanan['total']) ?></strong> |
                Bayar: <?= htmlspecialchars($pesanan['metode_pembayaran']) ?>
                <?php if ($pesanan['bukti_transfer'] && is_file(__DIR__ . '/../uploads/bukti/' . basename($pesanan['bukti_transfer']))): ?>
                    <a href="../bukti_transfer.php?id=<?= (int)$pesanan['id_pesanan'] ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat Bukti</a>
                <?php endif; ?>
            </p>

            <div style="display:flex; gap:8px; flex-wrap:wrap; margin-top:12px;">
                <a href="chat_admin.php?id=<?= $idPesanan ?>" class="btn btn-primary btn-sm">
                    💬 Chat Pelanggan
                    <span data-room-unread-badge="<?= (int)$idPesanan ?>" class="badge" style="margin-left:6px; background:#fff3cd; color:#856404; display:<?= $unreadCount > 0 ? 'inline-flex' : 'none' ?>;"><?= (int)$unreadCount ?> baru</span>
                </a>
            </div>
        </div>

        <h3>Isi Pesanan</h3>
        <div class="table-responsive">
        <table class="table">
            <thead><tr><th>Produk</th><th>Harga</th><th>Jumlah</th><th>Subtotal</th></tr></thead>
            <tbody>
                <?php $total = 0; ?>
                <?php while ($d = $detailItems->fetch_assoc()): $total += $d['harga'] * $d['jumlah']; ?>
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
        </div>

        <div style="margin-top:20px;">
            <form method="post" action="pesanan.php" class="form-inline status-form" onsubmit="return confirm('Ubah status pesanan ini?')">
                <?= csrf_field() ?>
                <input type="hidden" name="id_pesanan" value="<?= (int)$pesanan['id_pesanan'] ?>">
                <select name="aksi">
                    <option value="">Ubah status…</option>
                    <?php if ($pesanan['status_pesanan'] === 'Menunggu'): ?>
                        <option value="Diproses">→ Diproses (verifikasi pembayaran OK / COD diterima)</option>
                    <?php elseif ($pesanan['status_pesanan'] === 'Diproses'): ?>
                        <option value="Dikirim">→ Dikirim</option>
                    <?php elseif ($pesanan['status_pesanan'] === 'Dikirim'): ?>
                        <option value="Selesai">→ Selesai</option>
                    <?php endif; ?>
                </select>
                <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
            </form>
            <?php if (!in_array($pesanan['status_pesanan'], ['Selesai', 'Dibatalkan'], true)): ?>
                <form method="post" action="pesanan.php" style="display:inline; margin-left:6px" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.');">
                    <?= csrf_field() ?>
                    <input type="hidden" name="id_pesanan" value="<?= (int)$pesanan['id_pesanan'] ?>">
                    <button type="submit" name="aksi" value="batalkan" class="btn btn-danger btn-sm">Batalkan</button>
                </form>
            <?php endif; ?>
        </div>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.EGroceryNotifications) {
                window.EGroceryNotifications.init(<?= json_encode($notifData) ?>);
            }
        });
    </script>
</body>
</html>