<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';
require_once 'includes/store_location.php';
require_once 'includes/upload_validation.php';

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
$lokasiToko = getStoreLocation($conn);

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

$tokoLat = $lokasiToko['latitude'];
$tokoLng = $lokasiToko['longitude'];
$ongkirPerKm = 3000;

$lokasiPelangganLat = is_numeric($pelanggan['latitude'] ?? null) ? (float)$pelanggan['latitude'] : null;
$lokasiPelangganLng = is_numeric($pelanggan['longitude'] ?? null) ? (float)$pelanggan['longitude'] : null;
$errors = [];
$stmtProdukKeranjang = $conn->prepare('SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ?');
$keranjangTerbaru = [];
foreach ($keranjang as $key => $item) {
    $idProduk = (int)($item['id_produk'] ?? $key);
    $jumlahInput = $item['jumlah'] ?? null;
    $jumlah = (is_string($jumlahInput) || is_int($jumlahInput))
        ? filter_var($jumlahInput, FILTER_VALIDATE_INT)
        : false;
    if ($idProduk <= 0 || $jumlah === false || $jumlah < 1) {
        $errors[] = 'Isi keranjang tidak valid. Kembali ke keranjang dan periksa produknya.';
        continue;
    }

    $stmtProdukKeranjang->bind_param('i', $idProduk);
    $stmtProdukKeranjang->execute();
    $produkKeranjang = $stmtProdukKeranjang->get_result()->fetch_assoc();
    if (!$produkKeranjang) {
        $errors[] = 'Salah satu produk di keranjang sudah tidak tersedia.';
        continue;
    }

    $keranjangTerbaru[$idProduk] = [
        'id_produk' => $idProduk,
        'nama' => $produkKeranjang['nama_produk'],
        'harga' => (int)$produkKeranjang['harga'],
        'jumlah' => $jumlah,
        'stok' => (int)$produkKeranjang['stok'],
    ];
}
$keranjang = $keranjangTerbaru;
$_SESSION['keranjang'] = $keranjang;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $rawLat = trim($_POST['latitude'] ?? '');
    $rawLng = trim($_POST['longitude'] ?? '');
    $lokasiPelangganLat = $rawLat !== '' && is_numeric($rawLat) ? (float)$rawLat : null;
    $lokasiPelangganLng = $rawLng !== '' && is_numeric($rawLng) ? (float)$rawLng : null;
    if (($rawLat !== '') !== ($rawLng !== '')) {
        $errors[] = 'Latitude dan longitude lokasi pengiriman harus diisi berpasangan.';
    }
    if ($rawLat !== '' && (!is_numeric($rawLat) || $lokasiPelangganLat < -90 || $lokasiPelangganLat > 90)) {
        $errors[] = 'Latitude lokasi pengiriman tidak valid.';
    }
    if ($rawLng !== '' && (!is_numeric($rawLng) || $lokasiPelangganLng < -180 || $lokasiPelangganLng > 180)) {
        $errors[] = 'Longitude lokasi pengiriman tidak valid.';
    }
}
if (
    $lokasiPelangganLat !== null && ($lokasiPelangganLat < -90 || $lokasiPelangganLat > 90) ||
    $lokasiPelangganLng !== null && ($lokasiPelangganLng < -180 || $lokasiPelangganLng > 180)
) {
    $lokasiPelangganLat = null;
    $lokasiPelangganLng = null;
}

$jarakKm = null;
$ongkir = 0;
if ($lokasiPelangganLat !== null && $lokasiPelangganLng !== null) {
    $jarakKm = hitungJarak($tokoLat, $tokoLng, $lokasiPelangganLat, $lokasiPelangganLng);
    $ongkir = ceil($jarakKm) * $ongkirPerKm;
}

$subtotal = 0;
foreach ($keranjang as $item) {
    $subtotal += $item['harga'] * $item['jumlah'];
}
$totalBayar = $subtotal + $ongkir;

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $metode = $_POST['metode'] ?? '';

    if (!in_array($metode, ['COD', 'Transfer'], true)) $errors[] = 'Pilih metode pembayaran.';
    $namaBukti = null;
    $fileBukti = $_FILES['bukti'] ?? null;
    if ($metode === 'Transfer' && (!$fileBukti || $fileBukti['error'] === UPLOAD_ERR_NO_FILE)) {
        $errors[] = 'Bukti transfer wajib diunggah untuk pembayaran Transfer.';
    } elseif ($fileBukti && $fileBukti['error'] !== UPLOAD_ERR_NO_FILE) {
        try {
            $extension = validate_uploaded_image(
                $fileBukti,
                ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'],
                2 * 1024 * 1024
            );
            $namaBukti = bin2hex(random_bytes(16)) . '.' . $extension;
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        mysqli_begin_transaction($conn);
        $buktiDipindah = false;
        try {
            $cartItems = array_values($keranjang);
            usort($cartItems, function ($left, $right) {
                return $left['id_produk'] <=> $right['id_produk'];
            });

            $stmtStok = $conn->prepare('SELECT id_produk, nama_produk, harga, stok FROM produk WHERE id_produk = ? FOR UPDATE');
            $orderItems = [];
            $subtotal = 0;
            foreach ($cartItems as $item) {
                $stmtStok->bind_param('i', $item['id_produk']);
                $stmtStok->execute();
                $produkDb = $stmtStok->get_result()->fetch_assoc();
                if (!$produkDb) {
                    throw new DomainException('Salah satu produk sudah tidak tersedia. Perbarui keranjang.');
                }
                if ($item['jumlah'] > (int)$produkDb['stok']) {
                    throw new DomainException('Stok "' . $produkDb['nama_produk'] . '" kini tersisa ' . (int)$produkDb['stok'] . ' buah. Perbarui keranjang.');
                }
                $orderItems[] = [
                    'id_produk' => (int)$produkDb['id_produk'],
                    'nama' => $produkDb['nama_produk'],
                    'harga' => (int)$produkDb['harga'],
                    'jumlah' => $item['jumlah'],
                ];
                $subtotal += (int)$produkDb['harga'] * $item['jumlah'];
            }

            $jarakKm = null;
            $ongkir = 0;
            if ($lokasiPelangganLat !== null && $lokasiPelangganLng !== null) {
                $jarakKm = hitungJarak($tokoLat, $tokoLng, $lokasiPelangganLat, $lokasiPelangganLng);
                $ongkir = (int)(ceil($jarakKm) * $ongkirPerKm);
            }
            $totalBayar = $subtotal + $ongkir;

            if ($namaBukti !== null) {
                $uploadDir = __DIR__ . '/uploads/bukti/';
                if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                    throw new DomainException('Gagal menyiapkan direktori bukti transfer.');
                }
                if (!move_uploaded_file($fileBukti['tmp_name'], $uploadDir . $namaBukti)) {
                    throw new DomainException('Gagal menyimpan bukti transfer.');
                }
                $buktiDipindah = true;
            }

            $stmtLokasi = $conn->prepare('UPDATE pelanggan SET latitude = ?, longitude = ? WHERE id_pelanggan = ?');
            $stmtLokasi->bind_param('ddi', $lokasiPelangganLat, $lokasiPelangganLng, $idPelanggan);
            $stmtLokasi->execute();

            $stmt = $conn->prepare('INSERT INTO pesanan (id_pelanggan, total, ongkir, jarak_km, latitude_pengiriman, longitude_pengiriman, metode_pembayaran, bukti_transfer, status_pesanan) VALUES (?, ?, ?, ?, ?, ?, ?, ?, "Menunggu")');
            $stmt->bind_param('iiidddss', $idPelanggan, $totalBayar, $ongkir, $jarakKm, $lokasiPelangganLat, $lokasiPelangganLng, $metode, $namaBukti);
            $stmt->execute();
            $idPesanan = $conn->insert_id;

            $stmt = $conn->prepare('INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, harga) VALUES (?, ?, ?, ?)');
            $stmt2 = $conn->prepare('UPDATE produk SET stok = stok - ? WHERE id_produk = ? AND stok >= ?');
            foreach ($orderItems as $item) {
                $stmt->bind_param('iiii', $idPesanan, $item['id_produk'], $item['jumlah'], $item['harga']);
                $stmt->execute();
                $stmt2->bind_param('iii', $item['jumlah'], $item['id_produk'], $item['jumlah']);
                $stmt2->execute();
                if ($stmt2->affected_rows !== 1) {
                    throw new DomainException('Stok "' . $item['nama'] . '" tidak mencukupi. Pesanan tidak dibuat.');
                }
            }

            mysqli_commit($conn);

            unset($_SESSION['keranjang']);

            header('Location: pesanan.php?baru=1');
            exit;
        } catch (DomainException $e) {
            mysqli_rollback($conn);
            if ($buktiDipindah && is_file(__DIR__ . '/uploads/bukti/' . $namaBukti)) {
                unlink(__DIR__ . '/uploads/bukti/' . $namaBukti);
            }
            $errors[] = $e->getMessage();
        } catch (Throwable $e) {
            mysqli_rollback($conn);
            if ($buktiDipindah && is_file(__DIR__ . '/uploads/bukti/' . $namaBukti)) {
                unlink(__DIR__ . '/uploads/bukti/' . $namaBukti);
            }
            error_log('Checkout failed for customer #' . $idPelanggan . ': ' . $e->getMessage());
            $errors[] = 'Terjadi kesalahan saat menyimpan pesanan. Silakan coba lagi.';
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
                <a href="logout.php" class="btn btn-sm btn-logout">Keluar</a>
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
                <?= csrf_field() ?>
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
                <section class="delivery-map-card" aria-labelledby="checkout-map-title">
                    <h3 id="checkout-map-title">Peta Lokasi Pengiriman</h3>
                    <div class="delivery-map-search">
                        <label class="sr-only" for="checkout-address-search">Tempel tautan Google Maps atau koordinat</label>
                        <input type="text" id="checkout-address-search" placeholder="Tempel link Google Maps atau koordinat (latitude, longitude)" autocomplete="off">
                        <button type="button" id="checkout-address-search-button" class="btn btn-outline btn-sm">Cari / Buka Google Maps</button>
                    </div>
                    <div class="delivery-map-actions">
                        <button type="button" id="checkout-btn-gps" class="btn btn-outline btn-sm delivery-map-location-button">📍 Gunakan Lokasi Saya</button>
                    </div>
                    <iframe id="checkout-delivery-map" class="delivery-map-canvas" title="Peta Google Maps rute toko ke alamat pelanggan" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    <p id="checkout-map-status" class="delivery-map-status" role="status" aria-live="polite">Peta dimuat setelah koordinat tersedia. Gunakan GPS, tempel koordinat, atau buka Google Maps untuk mencari lokasi.</p>
                    <p class="delivery-map-note">
                        Jarak ongkir <?= $jarakKm !== null ? 'saat ini sekitar ' . number_format($jarakKm, 1, ',', '.') . ' km' : 'dihitung setelah koordinat dipilih' ?>. Koordinat tersimpan bersama pesanan; klik peta iframe tidak mengubah koordinat. Tautan maps.app.goo.gl perlu dibuka dan disalin sebagai koordinat atau URL Google Maps lengkap.
                    </p>
                    <input type="hidden" id="checkout-latitude" name="latitude" value="<?= htmlspecialchars($lokasiPelangganLat === null ? '' : (string)$lokasiPelangganLat) ?>">
                    <input type="hidden" id="checkout-longitude" name="longitude" value="<?= htmlspecialchars($lokasiPelangganLng === null ? '' : (string)$lokasiPelangganLng) ?>">
                </section>

                <div class="form-group">
                    <label>Metode Pembayaran</label>
                    <label class="radio"><input type="radio" name="metode" value="COD" <?= (($_POST['metode'] ?? '') === 'COD' || !isset($_POST['metode'])) ? 'checked' : '' ?> required> COD (bayar saat barang datang)</label>
                    <label class="radio"><input type="radio" name="metode" value="Transfer" <?= (($_POST['metode'] ?? '') === 'Transfer') ? 'checked' : '' ?>> Transfer (upload bukti)</label>
                </div>

                <div class="form-group" id="group-bukti" style="display:none">
                    <label for="bukti">Bukti Transfer (JPG, JPEG, atau PNG; maksimal 2 MB)</label>
                    <p class="hint">Pembayaran transfer dilakukan manual. Unggah bukti transfer untuk diperiksa admin; pembayaran belum terhubung ke payment gateway.</p>
                    <input type="file" id="bukti" name="bukti" accept=".jpg,.jpeg,.png,image/jpeg,image/png" aria-describedby="bukti-error">
                    <div class="alert alert-error" id="bukti-error" role="alert" aria-live="polite" hidden></div>
                </div>

                <button type="submit" class="btn btn-primary btn-block">Buat Pesanan</button>
            </form>

            <div class="checkout-ringkasan">
                <h3>Ringkasan Pesanan</h3>
                <div class="table-responsive mobile-table-wrapper">
                <table class="table responsive-card-table checkout-table">
                    <thead><tr><th>Produk</th><th>Jml</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        <?php foreach ($keranjang as $item): ?>
                            <tr>
                                <td class="checkout-product"><?= htmlspecialchars($item['nama']) ?></td>
                                <td class="checkout-quantity" data-label="Jumlah"><?= (int)$item['jumlah'] ?></td>
                                <td class="checkout-subtotal" data-label="Subtotal"><?= rupiah($item['harga'] * $item['jumlah']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot>
                        <tr><td colspan="2" class="text-right">Subtotal</td><td><?= rupiah($subtotal) ?></td></tr>
                        <tr>
                            <td colspan="2" class="text-right" id="checkout-ongkir-label">
                                <?= $jarakKm !== null ? 'Ongkir (~' . number_format($jarakKm, 1) . ' km × Rp 3.000)' : 'Ongkir (pilih lokasi di peta)' ?>
                            </td>
                            <td id="checkout-ongkir-value"><?= rupiah($ongkir) ?></td>
                        </tr>
                        <tr><th colspan="2" class="text-right">Total Bayar</th><th id="checkout-total-value"><?= rupiah($totalBayar) ?></th></tr>
                    </tfoot>
                </table>
                </div>
            </div>
        </div>
    </main>

    <script src="js/google-map-embed.js"></script>
    <script>
        window.EGroceryCheckoutLocationUpdated = function (latitude, longitude) {
            const earthRadiusKm = 6371;
            const toRadians = function (degrees) { return degrees * Math.PI / 180; };
            const lat1 = toRadians(<?= json_encode($tokoLat) ?>);
            const lat2 = toRadians(latitude);
            const deltaLat = lat2 - lat1;
            const deltaLng = toRadians(longitude - <?= json_encode($tokoLng) ?>);
            const angle = 2 * Math.asin(Math.sqrt(
                Math.pow(Math.sin(deltaLat / 2), 2) +
                Math.cos(lat1) * Math.cos(lat2) * Math.pow(Math.sin(deltaLng / 2), 2)
            ));
            const distanceKm = angle * earthRadiusKm;
            const shipping = Math.ceil(distanceKm) * 3000;
            const subtotal = <?= json_encode($subtotal) ?>;
            const formatRupiah = function (amount) {
                return 'Rp ' + amount.toLocaleString('id-ID');
            };

            document.getElementById('checkout-ongkir-label').textContent =
                'Ongkir (~' + distanceKm.toFixed(1).replace('.', ',') + ' km × Rp 3.000)';
            document.getElementById('checkout-ongkir-value').textContent = formatRupiah(shipping);
            document.getElementById('checkout-total-value').textContent = formatRupiah(subtotal + shipping);
        };
        window.GoogleMapEmbed.initialize({
            mapFrameId: 'checkout-delivery-map',
            statusId: 'checkout-map-status',
            latitudeInputId: 'checkout-latitude',
            longitudeInputId: 'checkout-longitude',
            gpsButtonId: 'checkout-btn-gps',
            pasteInputId: 'checkout-address-search',
            openButtonId: 'checkout-address-search-button',
            route: true,
            storeLatitude: <?= json_encode($tokoLat) ?>,
            storeLongitude: <?= json_encode($tokoLng) ?>,
            onLocationChange: window.EGroceryCheckoutLocationUpdated
        });
    </script>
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