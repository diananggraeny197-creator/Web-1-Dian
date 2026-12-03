<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';
require_once 'includes/wa.php';

$idPelanggan = isset($_SESSION['id_pelanggan']) ? (int)$_SESSION['id_pelanggan'] : 0;
$idPesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare('
    SELECT p.*, pel.nama, pel.no_hp, pel.alamat
    FROM pesanan p
    JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
    WHERE p.id_pesanan = ? AND p.id_pelanggan = ?
');

$stmt->bind_param('ii', $idPesanan, $idPelanggan);
$stmt->execute();

$resultPesanan = $stmt->get_result();
$pesanan = $resultPesanan->fetch_assoc();

if (!$pesanan) {
    die('Pesanan tidak ditemukan.');
}

/*
 * Ambil detail pesanan
 */
$detail = $conn->prepare('
    SELECT dp.*, pr.nama_produk
    FROM detail_pesanan dp
    LEFT JOIN produk pr ON dp.id_produk = pr.id_produk
    WHERE dp.id_pesanan = ?
');

$detail->bind_param('i', $idPesanan);
$detail->execute();

$resultDetail = $detail->get_result();

$total = 0;
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>
        Detail Pesanan #<?= (int)$pesanan['id_pesanan'] ?> - E-Grocery
    </title>

    <link rel="stylesheet" href="css/style.css">
    <script src="js/notifications.js"></script>
</head>

<body>

<header class="navbar">
    <div class="container nav-inner">

        <a href="index.php" class="logo">
            🛒 E-Grocery
        </a>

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

    <a href="pesanan.php" class="back-link">
        &larr; Kembali
    </a>

    <h2>
        Pesanan #<?= (int)$pesanan['id_pesanan'] ?>
    </h2>


    <div class="card order-info">

        <p>
            <strong>Tanggal:</strong>
            <?= date('d M Y H:i', strtotime($pesanan['tanggal'])) ?>
        </p>

        <p>
            <strong>Nama:</strong>
            <?= htmlspecialchars($pesanan['nama']) ?>
        </p>

        <p>
            <strong>No HP:</strong>
            <?= htmlspecialchars($pesanan['no_hp']) ?>
        </p>

        <p>
            <strong>Alamat:</strong>
            <?= htmlspecialchars($pesanan['alamat']) ?>
        </p>

        <p>
            <strong>Pembayaran:</strong>
            <?= htmlspecialchars($pesanan['metode_pembayaran']) ?>
        </p>

        <?php if (isset($pesanan['ongkir']) && $pesanan['ongkir'] > 0): ?>
        <p>
            <strong>Ongkir:</strong>
            <?= rupiah($pesanan['ongkir']) ?>
            <?php if ($pesanan['jarak_km']): ?>
                <span class="hint">(~<?= number_format($pesanan['jarak_km'], 1) ?> km × Rp 3.000)</span>
            <?php endif; ?>
        </p>
        <?php endif; ?>

        <p>
            <strong>Status:</strong>

            <span class="badge badge-<?= strtolower($pesanan['status_pesanan']) ?>">
                <?= htmlspecialchars($pesanan['status_pesanan']) ?>
            </span>

        </p>

    </div>


    <div class="table-responsive mobile-table-wrapper">
    <table class="table responsive-card-table order-detail-table">

        <thead>
            <tr>
                <th>Produk</th>
                <th>Harga</th>
                <th>Jumlah</th>
                <th>Subtotal</th>
            </tr>
        </thead>


        <tbody>

        <?php while ($d = $resultDetail->fetch_assoc()): ?>

            <?php
                $subtotal = $d['harga'] * $d['jumlah'];
                $total += $subtotal;
            ?>

            <tr>

                <td class="order-product">
                    <?= htmlspecialchars(
                        $d['nama_produk'] ?? 'Produk terhapus'
                    ) ?>
                </td>

                <td class="order-price" data-label="Harga">
                    <?= rupiah($d['harga']) ?>
                </td>

                <td class="order-quantity" data-label="Jumlah">
                    <?= (int)$d['jumlah'] ?>
                </td>

                <td class="order-subtotal" data-label="Subtotal">
                    <?= rupiah($subtotal) ?>
                </td>

            </tr>

        <?php endwhile; ?>

        </tbody>


        <tfoot>

            <tr>

                <th colspan="3" class="text-right">
                    Subtotal Produk
                </th>

                <th>
                    <?= rupiah($total) ?>
                </th>

            </tr>
            <?php if (isset($pesanan['ongkir']) && $pesanan['ongkir'] > 0): ?>
            <tr>
                <th colspan="3" class="text-right">
                    Ongkir
                </th>
                <th>
                    <?= rupiah($pesanan['ongkir']) ?>
                </th>
            </tr>
            <?php endif; ?>
            <tr>
                <th colspan="3" class="text-right">
                    Total Bayar
                </th>

                <th>
                    <?= rupiah($total + (isset($pesanan['ongkir']) ? (int)$pesanan['ongkir'] : 0)) ?>
                </th>

            </tr>

        </tfoot>

    </table>
    </div>

    <?php if (in_array($pesanan['status_pesanan'], ['Menunggu', 'Diproses', 'Dikirim'])): ?>
    <div style="display:flex; gap:10px; margin-top:20px; flex-wrap:wrap; justify-content:center;">
        <a href="lacak.php?id=<?= (int)$pesanan['id_pesanan'] ?>" class="btn btn-primary">📍 Lacak Pesanan</a>
        <?php if ($appConfig['whatsapp_phone'] !== ''): ?>
            <a href="<?= htmlspecialchars(build_wa_link($appConfig['whatsapp_phone'], 'Halo admin, saya ingin menanyakan pesanan #' . (int)$pesanan['id_pesanan'] . '.'), ENT_QUOTES, 'UTF-8') ?>" class="btn btn-outline" target="_blank" rel="noopener noreferrer">
                💬 Hubungi Admin via WhatsApp
            </a>
        <?php else: ?>
            <span class="hint">WhatsApp admin belum dikonfigurasi.</span>
        <?php endif; ?>
    </div>
    <?php endif; ?>

</main>


<footer class="footer">

    <div class="container">
        © <?= date('Y') ?> E-Grocery - Toko Sembako Online
    </div>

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