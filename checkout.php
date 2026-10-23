<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

$keranjang = isset($_SESSION['keranjang']) ? $_SESSION['keranjang'] : [];

if (!$keranjang) {
    header('Location: keranjang.php');
    exit;
}

if (!isset($_SESSION['id_pelanggan'])) {
    header('Location: login.php?redirect=checkout.php');
    exit;
}

$idPelanggan = (int)$_SESSION['id_pelanggan'];

$stmt = $conn->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ?');
$stmt->bind_param('i', $idPelanggan);
$stmt->execute();
$pelanggan = $stmt->get_result()->fetch_assoc();

if (!$pelanggan) {
    session_destroy();
    header('Location: login.php');
    exit;
}

function hitungJarak($lat1, $lon1, $lat2, $lon2) {
    $earthRadius = 6371;
    $latFrom = deg2rad($lat1);
    $lonFrom = deg2rad($lon1);
    $latTo = deg2rad($lat2);
    $lonTo = deg2rad($lon2);
    $latDelta = $latTo - $latFrom;
    $lonDelta = $lonTo - $lonFrom;
    $angle = 2 * asin(sqrt(pow(sin($latDelta / 2), 2) + cos($latFrom) * cos($latTo) * pow(sin($lonDelta / 2), 2)));
    return $angle * $earthRadius;
}

$tokoLat = -6.901827052966121;
$tokoLng = 109.6593581681532;
$ongkirPerKm = 3000;

$jarakKm = null;
$ongkir = 0;
if ($pelanggan['latitude'] && $pelanggan['longitude']) {
    $jarakKm = hitungJarak($tokoLat, $tokoLng, (float)$pelanggan['latitude'], (float)$pelanggan['longitude']);
    $ongkir = ceil($jarakKm) * $ongkirPerKm;
}

$subtotal = 0;
foreach ($keranjang as $item) {
    $subtotal += $item['harga'] * $item['jumlah'];
}
$totalBayar = $subtotal + $ongkir;

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode = $_POST['metode'] ?? '';

    if (!in_array($metode, ['COD', 'Transfer'], true)) $errors[] = 'Pilih metode pembayaran.';
    if (empty($_FILES['bukti']['name']) && $metode === 'Transfer') {
        $errors[] = 'Unggah bukti transfer terlebih dahulu.';
    }

    $namaBukti = null;
    if (empty($errors) && !empty($_FILES['bukti']['name'])) {
        $file = $_FILES['bukti'];
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $tipeDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ekstensi, $tipeDiizinkan, true)) {
            $errors[] = 'Tipe file tidak diizinkan (jpg/jpeg/png/webp).';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran file maksimal 2 MB.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload bukti gagal.';
        } else {
            $namaBukti = time() . '_' . rand(1000, 9999) . '.' . $ekstensi;
        }
    }

    if (empty($errors)) {
        foreach ($keranjang as $item) {
            $q = $conn->prepare('SELECT stok FROM produk WHERE id_produk = ?');
            $q->bind_param('i', $item['id_produk']);
            $q->execute();
            $stokDb = (int)$q->get_result()->fetch_assoc()['stok'];
            if ($item['jumlah'] > $stokDb) {
                $errors[] = 'Stok "' . $item['nama'] . '" hanya tersisa ' . $stokDb . ' buah.';
            }
        }
    }

    if (empty($errors)) {
        $targetDir = 'uploads/bukti/';
        if ($namaBukti && !move_uploaded_file($_FILES['bukti']['tmp_name'], $targetDir . $namaBukti)) {
            $errors[] = 'Gagal menyimpan bukti transfer.';
            $namaBukti = null;
        }
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        try {
            $stmt = $conn->prepare('INSERT INTO pesanan (id_pelanggan, total, ongkir, jarak_km, metode_pembayaran, bukti_transfer, status_pesanan) VALUES (?, ?, ?, ?, ?, ?, "Menunggu")');
            $stmt->bind_param('iiidss', $idPelanggan, $totalBayar, $ongkir, $jarakKm, $metode, $namaBukti);
            $stmt->execute();
            $idPesanan = $conn->insert_id;

            $stmt = $conn->prepare('INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, harga) VALUES (?, ?, ?, ?)');
            $stmt2 = $conn->prepare('UPDATE produk SET stok = stok - ? WHERE id_produk = ?');
            foreach ($keranjang as $item) {
                $stmt->bind_param('iiii', $idPesanan, $item['id_produk'], $item['jumlah'], $item['harga']);
                $stmt->execute();
                $stmt2->bind_param('ii', $item['jumlah'], $item['id_produk']);
                $stmt2->execute();
            }

            mysqli_commit($conn);

            unset($_SESSION['keranjang']);

            header('Location: pesanan.php?baru=1');
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = 'Terjadi kesalahan saat menyimpan pesanan: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - E-Grocery</title>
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
                <a href="pesanan.php">Pesanan <span class="badge" data-notif-badge="orders" style="margin-left:4px; display:none;"></span></a>
                <a href="profil.php">Profil</a>
                <a href="logout.php" class="btn btn-outline btn-sm">Keluar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Checkout</h2>

        <?php foreach ($errors as $e): ?>
            <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>

        <div class="checkout-layout">
            <form method="post" enctype="multipart/form-data" class="checkout-form">
                <div class="form-group">
                    <label>Nama</label>
                    <input type="text" value="<?= htmlspecialchars($pelanggan['nama']) ?>" readonly style="background:#f5f5f5;">
                </div>
                <div class="form-group">
                    <label>Nomor HP</label>
                    <input type="text" value="<?= htmlspecialchars($pelanggan['no_hp']) ?>" readonly style="background:#f5f5f5;">
                </div>
                <div class="form-group">
                    <label>Alamat Pengiriman</label>
                    <textarea rows="3" readonly style="background:#f5f5f5;"><?= htmlspecialchars($pelanggan['alamat']) ?></textarea>
                    <p class="hint">Ubah alamat di <a href="profil.php">Profil</a>.</p>
                </div>

                <div class="form-group">
                    <label>Metode Pembayaran</label>
                    <label class="radio"><input type="radio" name="metode" value="COD" <?= (($_POST['metode'] ?? '') === 'COD' || !isset($_POST['metode'])) ? 'checked' : '' ?> required> COD (bayar saat barang datang)</label>
                    <label class="radio"><input type="radio" name="metode" value="Transfer" <?= (($_POST['metode'] ?? '') === 'Transfer') ? 'checked' : '' ?>> Transfer (upload bukti)</label>
                </div>

                <div class="form-group" id="group-bukti" style="display:none">
                    <label>Bukti Transfer (maks 2MB, jpg/png/webp)</label>
                    <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <button type="submit" class="btn btn-primary btn-block">Buat Pesanan</button>
            </form>

            <div class="checkout-ringkasan">
                <h3>Ringkasan Pesanan</h3>
                <table class="table">
                    <thead><tr><th>Produk</th><th>Jml</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        <?php foreach ($keranjang as $item): ?>
                            <tr>
                                <td><?= htmlspecialchars($item['nama']) ?></td>
                                <td><?= (int)$item['jumlah'] ?></td>
                                <td><?= rupiah($item['harga'] * $item['jumlah']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="2" class="text-right">Subtotal</td><td><?= rupiah($subtotal) ?></td></tr>
                        <?php if ($jarakKm !== null): ?>
                            <tr><td colspan="2" class="text-right">Ongkir (~<?= number_format($jarakKm, 1) ?> km × Rp 3.000)</td><td><?= rupiah($ongkir) ?></td></tr>
                        <?php else: ?>
                            <tr><td colspan="2" class="text-right">Ongkir</td><td><span class="hint">Isi koordinat di Profil untuk hitung otomatis</span></td></tr>
                        <?php endif; ?>
                        <tr><th colspan="2" class="text-right">Total Bayar</th><th><?= rupiah($totalBayar) ?></th></tr>
                    </tfoot>
                </table>
            </div>
        </div>
    </main>

    <script src="js/script.js"></script>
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