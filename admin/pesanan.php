<?php
require_once 'auth_check.php';
require_once '../config/koneksi.php';

$info = isset($_GET['info']) ? $_GET['info'] : '';

// Update status / verifikasi / batal
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['aksi'])) {
    $idPesanan = (int)($_POST['id_pesanan'] ?? 0);
    $aksi = $_POST['aksi'];

    $stmt = $conn->prepare('SELECT status_pesanan FROM pesanan WHERE id_pesanan = ?');
    $stmt->bind_param('i', $idPesanan);
    $stmt->execute();
    $pesanan = $stmt->get_result()->fetch_assoc();

    if ($pesanan && $pesanan['status_pesanan'] !== 'Selesai') {
        if ($aksi === 'batalkan' && $pesanan['status_pesanan'] !== 'Dibatalkan') {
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
                $info = 'Pesanan #' . $idPesanan . ' dibatalkan, stok dikembalikan.';
            } catch (Exception $e) {
                mysqli_rollback($conn);
                $info = 'Gagal membatalkan pesanan.';
            }
        } elseif (in_array($aksi, ['Diproses', 'Dikirim', 'Selesai'], true)) {
            $alur = ['Menunggu' => ['Diproses'], 'Diproses' => ['Dikirim'], 'Dikirim' => ['Selesai'], 'Selesai' => []];
            if (in_array($aksi, $alur[$pesanan['status_pesanan']] ?? [], true)) {
                // 1. Update status pesanan di database
                $stmt = $conn->prepare('UPDATE pesanan SET status_pesanan = ? WHERE id_pesanan = ?');
                $stmt->bind_param('si', $aksi, $idPesanan);
                $stmt->execute();

                // 2. Tentukan isi pesan otomatis untuk pembeli
                $pesanOtomatis = "";
                if ($aksi === 'Diproses') {
                    $pesanOtomatis = "📦 Status Pesanan: Pesanan kamu sedang dikemas oleh toko!";
                } elseif ($aksi === 'Dikirim') {
                    $pesanOtomatis = "🛵 Status Pesanan: Pesanan kamu sedang diantar oleh kurir!";
                } elseif ($aksi === 'Selesai') {
                    $pesanOtomatis = "🎉 Status Pesanan: Pesanan kamu telah selesai/diterima. Terima kasih sudah berbelanja!";
                }

                // 3. Masukkan pesan ke tabel pesan (memicu notifikasi di chat pembeli)
                if ($pesanOtomatis !== "") {
                    $stmtPesan = $conn->prepare("INSERT INTO pesan (id_pesanan, pengirim, isi) VALUES (?, 'admin', ?)");
                    $stmtPesan->bind_param("is", $idPesanan, $pesanOtomatis);
                    $stmtPesan->execute();
                }

                $info = 'Status pesanan #' . $idPesanan . ' menjadi ' . $aksi . '.';
            } else {
                $info = 'Transisi status tidak valid dari ' . $pesanan['status_pesanan'] . '.';
            }
        }
    }
    header('Location: pesanan.php?info=' . urlencode($info));
    exit;
}

$pesanan = $conn->query('SELECT p.*, pel.nama, pel.no_hp, pel.alamat
                         FROM pesanan p JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
                         ORDER BY p.id_pesanan DESC');

$detailPesanan = isset($_GET['detail']) ? (int)$_GET['detail'] : 0;
$detailItems = null;
if ($detailPesanan > 0) {
    $stmt = $conn->prepare('SELECT dp.*, pr.nama_produk FROM detail_pesanan dp LEFT JOIN produk pr ON dp.id_produk = pr.id_produk WHERE dp.id_pesanan = ?');
    $stmt->bind_param('i', $detailPesanan);
    $stmt->execute();
    $detailItems = $stmt->get_result();
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Kelola Pesanan - E-Grocery Admin</title>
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
        <h2>Kelola Pesanan</h2>

        <?php if ($info): ?>
            <div class="alert"><?= htmlspecialchars($info) ?></div>
        <?php endif; ?>

        <?php if ($pesanan->num_rows === 0): ?>
            <p class="empty">Belum ada pesanan.</p>
        <?php else: ?>
            <?php while ($o = $pesanan->fetch_assoc()): ?>
                <div class="card order-card">
                    <div class="order-head">
                        <div>
                            <strong>#<?= (int)$o['id_pesanan'] ?></strong> —
                            <?= htmlspecialchars($o['nama']) ?> (<?= htmlspecialchars($o['no_hp']) ?>) —
                            <?= date('d M Y H:i', strtotime($o['tanggal'])) ?>
                        </div>
                        <span class="badge badge-<?= strtolower($o['status_pesanan']) ?>"><?= htmlspecialchars($o['status_pesanan']) ?></span>
                    </div>
                    <p class="order-alamat">Alamat: <?= htmlspecialchars($o['alamat']) ?></p>
                    <p>
                        Total: <strong><?= rupiah($o['total']) ?></strong> |
                        Bayar: <?= htmlspecialchars($o['metode_pembayaran']) ?>
                        <?php if ($o['bukti_transfer'] && file_exists('../uploads/bukti/' . $o['bukti_transfer'])): ?>
                            <a href="../uploads/bukti/<?= rawurldecode($o['bukti_transfer']) ?>" target="_blank" class="btn btn-outline btn-sm">Lihat Bukti</a>
                        <?php endif; ?>
                    </p>

                    <a href="?detail=<?= (int)$o['id_pesanan'] ?>" class="btn btn-outline btn-sm">Lihat Isi Pesanan</a>

                    <form method="post" class="form-inline status-form" onsubmit="return confirm('Ubah status pesanan ini?')">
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
                            <input type="hidden" name="id_pesanan" value="<?= (int)$o['id_pesanan'] ?>">
                            <button type="submit" name="aksi" value="batalkan" class="btn btn-danger btn-sm">Batalkan</button>
                        </form>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        <?php endif; ?>

        <?php if ($detailItems): ?>
            <h3>Isi Pesanan #<?= $detailPesanan ?></h3>
            <div style="margin-bottom:12px;">
                <a href="chat_admin.php?id=<?= $detailPesanan ?>" class="btn btn-primary btn-sm">💬 Chat Pelanggan</a>
            </div>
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
        <?php endif; ?>
    </main>
</body>
</html>