<?php
require_once 'auth_check.php';
require_once '../config/koneksi.php';
require_once '../includes/notifications.php';

$info = isset($_GET['info']) ? $_GET['info'] : '';

// Update status / verifikasi / batal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    require_valid_csrf_token();
    $idPesanan = (int)($_POST['id_pesanan'] ?? 0);
    $aksi = $_POST['aksi'];

    if ($idPesanan > 0 && $aksi === 'batalkan') {
        mysqli_begin_transaction($conn);
        try {
            $stmt = $conn->prepare('SELECT status_pesanan FROM pesanan WHERE id_pesanan = ? FOR UPDATE');
            $stmt->bind_param('i', $idPesanan);
            $stmt->execute();
            $pesanan = $stmt->get_result()->fetch_assoc();

            if (!$pesanan) {
                $info = 'Pesanan tidak ditemukan.';
            } elseif (in_array($pesanan['status_pesanan'], ['Selesai', 'Dibatalkan'], true)) {
                $info = 'Pesanan tidak dapat dibatalkan karena statusnya ' . $pesanan['status_pesanan'] . '.';
            } else {
                $stmt = $conn->prepare("UPDATE pesanan SET status_pesanan = 'Dibatalkan' WHERE id_pesanan = ?");
                $stmt->bind_param('i', $idPesanan);
                $stmt->execute();
                if ($stmt->affected_rows !== 1) {
                    throw new RuntimeException('Status pesanan gagal diperbarui.');
                }

                $stmt = $conn->prepare('SELECT id_produk, jumlah FROM detail_pesanan WHERE id_pesanan = ?');
                $stmt->bind_param('i', $idPesanan);
                $stmt->execute();
                $detail = $stmt->get_result();

                $stmt = $conn->prepare('UPDATE produk SET stok = stok + ? WHERE id_produk = ?');
                while ($d = $detail->fetch_assoc()) {
                    $stmt->bind_param('ii', $d['jumlah'], $d['id_produk']);
                    $stmt->execute();
                    if ($stmt->affected_rows !== 1) {
                        throw new RuntimeException('Stok produk #' . (int)$d['id_produk'] . ' gagal dipulihkan.');
                    }
                }
                $info = 'Pesanan #' . $idPesanan . ' dibatalkan, stok dikembalikan.';
            }
            mysqli_commit($conn);
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            error_log('Gagal membatalkan pesanan #' . $idPesanan . ': ' . $e->getMessage());
            $info = 'Gagal membatalkan pesanan. Perubahan stok tidak disimpan; silakan coba lagi.';
        }
    } else {
        if ($idPesanan <= 0 || !in_array($aksi, ['Diproses', 'Dikirim', 'Selesai'], true)) {
            $info = 'Aksi pesanan tidak valid.';
        } else {
            mysqli_begin_transaction($conn);
            try {
                $stmt = $conn->prepare('SELECT status_pesanan FROM pesanan WHERE id_pesanan = ? FOR UPDATE');
                $stmt->bind_param('i', $idPesanan);
                $stmt->execute();
                $pesanan = $stmt->get_result()->fetch_assoc();

                $alur = ['Menunggu' => ['Diproses'], 'Diproses' => ['Dikirim'], 'Dikirim' => ['Selesai'], 'Selesai' => []];
                if (!$pesanan) {
                    $info = 'Pesanan tidak ditemukan.';
                } elseif (!in_array($aksi, $alur[$pesanan['status_pesanan']] ?? [], true)) {
                    $info = 'Transisi status tidak valid dari ' . $pesanan['status_pesanan'] . '.';
                } else {
                    $statusLama = $pesanan['status_pesanan'];
                    $stmt = $conn->prepare('UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ? AND status_pesanan = ?');
                    $stmt->bind_param('sis', $aksi, $idPesanan, $statusLama);
                    $stmt->execute();
                    if ($stmt->affected_rows !== 1) {
                        throw new RuntimeException('Status pesanan berubah sebelum pembaruan selesai.');
                    }

                    $pesanOtomatis = '';
                    if ($aksi === 'Diproses') {
                        $pesanOtomatis = '📦 Status Pesanan: Pesanan kamu sedang dikemas oleh toko!';
                    } elseif ($aksi === 'Dikirim') {
                        $pesanOtomatis = '🛵 Status Pesanan: Pesanan kamu sedang diantar oleh kurir!';
                    } else {
                        $pesanOtomatis = '🎉 Status Pesanan: Pesanan kamu telah selesai/diterima. Terima kasih sudah berbelanja!';
                    }

                    $stmtPesan = $conn->prepare("INSERT INTO pesan (id_pesanan, pengirim, isi) VALUES (?, 'admin', ?)");
                    $stmtPesan->bind_param('is', $idPesanan, $pesanOtomatis);
                    $stmtPesan->execute();
                    $info = 'Status pesanan #' . $idPesanan . ' menjadi ' . $aksi . '.';
                }
                mysqli_commit($conn);
            } catch (Throwable $e) {
                mysqli_rollback($conn);
                error_log('Admin order update failed for #' . $idPesanan . ': ' . $e->getMessage());
                $info = 'Gagal memperbarui status pesanan. Silakan coba lagi.';
            }
        }
    }

    header('Location: pesanan.php?info=' . urlencode($info));
    exit;
}

$pesanan = $conn->query('SELECT p.*, pel.nama, pel.no_hp, pel.alamat
                         FROM pesanan p JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
                         ORDER BY p.id_pesanan DESC');

// Get unread message counts per order
$unreadPerOrder = [];
$stmt = $conn->query("SELECT id_pesanan, COUNT(*) as unread_count FROM pesan WHERE pengirim = 'pelanggan' AND dibaca = 0 GROUP BY id_pesanan");
while ($row = $stmt->fetch_assoc()) {
    $unreadPerOrder[(int)$row['id_pesanan']] = (int)$row['unread_count'];
}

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
    <title>Kelola Pesanan - E-Grocery Admin</title>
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
        <h2>Kelola Pesanan</h2>

        <?php if ($info): ?>
            <div class="alert"><?= htmlspecialchars($info) ?></div>
        <?php endif; ?>

        <?php if ($pesanan->num_rows === 0): ?>
            <p class="empty">Belum ada pesanan.</p>
        <?php else: ?>
            <?php while ($o = $pesanan->fetch_assoc()): ?>
                <?php $unreadCount = $unreadPerOrder[(int)$o['id_pesanan']] ?? 0; ?>
                <div class="card order-card">
                    <div class="order-head">
                        <div>
                            <strong>#<?= (int)$o['id_pesanan'] ?></strong> —
                            <?= htmlspecialchars($o['nama']) ?> (<?= htmlspecialchars($o['no_hp']) ?>) —
                            <?= date('d M Y H:i', strtotime($o['tanggal'])) ?>
                            <?php if ($unreadCount > 0): ?>
                                <span class="badge badge-diproses" style="margin-left:8px; background:#fff3cd; color:#856404;">💬 <?= $unreadCount ?> baru</span>
                            <?php endif; ?>
                        </div>
                        <span class="badge badge-<?= strtolower($o['status_pesanan']) ?>"><?= htmlspecialchars($o['status_pesanan']) ?></span>
                    </div>
                    <p class="order-alamat">Alamat: <?= htmlspecialchars($o['alamat']) ?></p>
                    <p>
                        Total: <strong><?= rupiah($o['total']) ?></strong> |
                        Bayar: <?= htmlspecialchars($o['metode_pembayaran']) ?>
                        <?php if ($o['bukti_transfer'] && is_file(__DIR__ . '/../uploads/bukti/' . basename($o['bukti_transfer']))): ?>
                            <a href="../bukti_transfer.php?id=<?= (int)$o['id_pesanan'] ?>" target="_blank" rel="noopener" class="btn btn-outline btn-sm">Lihat Bukti</a>
                        <?php endif; ?>
                    </p>

                    <a href="detail_pesanan.php?id=<?= (int)$o['id_pesanan'] ?>" class="btn btn-outline btn-sm">Lihat Detail</a>

                    <form method="post" class="form-inline status-form" onsubmit="return confirm('Ubah status pesanan ini?')">
                        <?= csrf_field() ?>
                        <input type="hidden" name="id_pesanan" value="<?= (int)$o['id_pesanan'] ?>">
                        <select name="aksi">
                            <option value="">Ubah status…</option>
                            <?php if ($o['status_pesanan'] === 'Menunggu'): ?>
                                <option value="Diproses">→ Diproses (verifikasi pembayaran OK / COD diterima)</option>
                            <?php elseif ($o['status_pesanan'] === 'Diproses'): ?>
                                <option value="Dikirim">→ Dikirim</option>
                            <?php elseif ($o['status_pesanan'] === 'Dikirim'): ?>
                                <option value="Selesai">→ Selesai</option>
                            <?php endif; ?>
                        </select>
                        <button type="submit" class="btn btn-primary btn-sm">Terapkan</button>
                    </form>
                    <?php if (!in_array($o['status_pesanan'], ['Selesai', 'Dibatalkan'], true)): ?>
                        <form method="post" style="display:inline; margin-left:6px" onsubmit="return confirm('Batalkan pesanan ini? Stok akan dikembalikan.');">
                            <?= csrf_field() ?>
                            <input type="hidden" name="id_pesanan" value="<?= (int)$o['id_pesanan'] ?>">
                            <button type="submit" name="aksi" value="batalkan" class="btn btn-danger btn-sm">Batalkan</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
<?php endif; ?>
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