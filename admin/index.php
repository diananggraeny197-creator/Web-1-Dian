<?php
require_once 'auth_check.php';
require_once '../config/koneksi.php';
require_once '../includes/notifications.php';

$jmlProduk = $conn->query('SELECT COUNT(*) AS total FROM produk')->fetch_assoc()['total'];
$jmlPesanan = $conn->query('SELECT COUNT(*) AS total FROM pesanan')->fetch_assoc()['total'];
$jmlPesananAktif = (int)$conn->query("SELECT COUNT(*) AS total FROM pesanan WHERE status_pesanan IN ('Menunggu', 'Diproses', 'Dikirim')")->fetch_assoc()['total'];
$totalOmset = $conn->query("SELECT COALESCE(SUM(total), 0) AS total FROM pesanan WHERE status_pesanan NOT IN ('Dibatalkan')")->fetch_assoc()['total'];

$notifData = $GLOBALS['unreadData'] ?? ['chat'=>0,'orders'=>0,'is_admin'=>false,'is_customer'=>false,'user_id'=>0];
$unreadChat = (int)$conn->query("SELECT COUNT(*) AS total FROM pesan WHERE dibaca = 0 AND pengirim = 'pelanggan'")->fetch_assoc()['total'];
$notifData['chat'] = $unreadChat;
$ordersWithUnread = $notifData['orders'];
$unreadChatOrderId = 0;
if ($unreadChat > 0) {
    $unreadChatOrder = $conn->query("SELECT id_pesanan FROM pesan WHERE pengirim = 'pelanggan' AND dibaca = 0 ORDER BY created_at ASC LIMIT 1");
    $unreadChatOrderId = (int)($unreadChatOrder->fetch_assoc()['id_pesanan'] ?? 0);
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard Admin - E-Grocery</title>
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
                <a href="pesanan.php">Pesanan<?php if ($jmlPesananAktif > 0): ?> <span class="badge" style="margin-left:4px; background:#d33; color:#fff;"><?= $jmlPesananAktif ?></span><?php endif; ?></a>
                <a href="logout.php" onclick="return confirm('Logout?');">Logout (<?= htmlspecialchars($_SESSION['username_admin']) ?>)</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Dashboard</h2>
        <div class="grid stat-grid">
            <div class="card stat">
                <span class="stat-angka"><?= (int)$jmlProduk ?></span>
                <span class="stat-label">Produk</span>
            </div>
            <div class="card stat">
                <span class="stat-angka"><?= (int)$jmlPesanan ?></span>
                <span class="stat-label">Pesanan</span>
            </div>
            <div class="card stat">
                <span class="stat-angka"><?= rupiah($totalOmset) ?></span>
                <span class="stat-label">Total Penjualan</span>
            </div>
            <div class="card stat" style="border-left: 4px solid #e67e22;">
                <span class="stat-angka" style="color: #e67e22;"><?= (int)$unreadChat ?></span>
                <span class="stat-label">Chat Belum Dibaca</span>
                <?php if ($unreadChatOrderId > 0): ?>
                    <a href="chat_admin.php?id=<?= $unreadChatOrderId ?>" class="btn btn-primary btn-sm" style="margin-top:10px; display:inline-block;">Lihat Chat</a>
                <?php endif; ?>
            </div>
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