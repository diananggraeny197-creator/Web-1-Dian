<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

if (!isset($_SESSION['id_pelanggan'])) {
    header('Location: login.php');
    exit;
}

$idPelanggan = (int)$_SESSION['id_pelanggan'];
$info = '';
$errors = [];

$stmt = $conn->prepare('SELECT * FROM pelanggan WHERE id_pelanggan = ?');
$stmt->bind_param('i', $idPelanggan);
$stmt->execute();
$pelanggan = $stmt->get_result()->fetch_assoc();

if (!$pelanggan) {
    session_destroy();
    header('Location: login.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $nama    = trim($_POST['nama'] ?? '');
    $no_hp   = trim($_POST['no_hp'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');
    $rawLat  = trim($_POST['latitude'] ?? '');
    $rawLng  = trim($_POST['longitude'] ?? '');
    $lat     = $rawLat !== '' && is_numeric($rawLat) ? (float)$rawLat : null;
    $lng     = $rawLng !== '' && is_numeric($rawLng) ? (float)$rawLng : null;

    if ($nama === '')     $errors[] = 'Nama wajib diisi.';
    if ($no_hp === '')    $errors[] = 'Nomor HP wajib diisi.';
    if ($alamat === '')   $errors[] = 'Alamat wajib diisi.';
    if (($rawLat !== '') !== ($rawLng !== '')) $errors[] = 'Latitude dan longitude harus diisi berpasangan.';
    if ($rawLat !== '' && (!is_numeric($rawLat) || $lat < -90 || $lat > 90)) $errors[] = 'Latitude harus berupa angka antara -90 dan 90.';
    if ($rawLng !== '' && (!is_numeric($rawLng) || $lng < -180 || $lng > 180)) $errors[] = 'Longitude harus berupa angka antara -180 dan 180.';

    if (empty($errors)) {
        $stmt = $conn->prepare('UPDATE pelanggan SET nama = ?, no_hp = ?, alamat = ?, latitude = ?, longitude = ? WHERE id_pelanggan = ?');
        $stmt->bind_param('sssddi', $nama, $no_hp, $alamat, $lat, $lng, $idPelanggan);
        if ($stmt->execute()) {
            $_SESSION['nama_pelanggan'] = $nama;
            $info = 'Profil berhasil diperbarui.';
            $pelanggan['nama'] = $nama;
            $pelanggan['no_hp'] = $no_hp;
            $pelanggan['alamat'] = $alamat;
            $pelanggan['latitude'] = $lat;
            $pelanggan['longitude'] = $lng;
        } else {
            $errors[] = 'Gagal memperbarui profil: ' . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Profil Saya - E-Grocery</title>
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
                <a href="profil.php" style="font-weight:bold">Profil</a>
                <a href="logout.php" class="btn btn-sm btn-logout">Keluar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Profil Saya</h2>
        <p class="hint">Data ini akan otomatis terisi saat checkout. Pilih lokasi dengan GPS atau tempel koordinat/tautan Google Maps.</p>

        <?php if ($info): ?>
            <div class="alert alert-success"><?= htmlspecialchars($info) ?></div>
        <?php endif; ?>
        <?php foreach ($errors as $e): ?>
            <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>

        <div class="card" style="max-width: 600px;">
            <form method="post">
                <?= csrf_field() ?>
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($pelanggan['nama']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Email (tidak bisa diubah)</label>
                    <input type="email" value="<?= htmlspecialchars($pelanggan['email']) ?>" disabled style="background:#f5f5f5;">
                </div>
                <div class="form-group">
                    <label>Nomor HP</label>
                    <input type="text" name="no_hp" value="<?= htmlspecialchars($pelanggan['no_hp']) ?>" required>
                </div>
                <div class="form-group">
                    <label>Alamat Lengkap</label>
                    <textarea name="alamat" rows="3" required><?= htmlspecialchars($pelanggan['alamat']) ?></textarea>
                </div>

                <!-- Bagian Peta Interaktif -->
                <div class="form-group">
                    <label>Titik Lokasi Pengiriman (Peta)</label>
                    <div class="delivery-map-search">
                        <label class="sr-only" for="map-address-search">Tempel tautan Google Maps atau koordinat</label>
                        <input type="text" id="map-address-search" placeholder="Tempel link Google Maps atau koordinat (latitude, longitude)" autocomplete="off">
                        <button type="button" id="map-address-search-button" class="btn btn-outline btn-sm">Cari / Buka Google Maps</button>
                    </div>
                    <div class="delivery-map-actions">
                        <button type="button" id="btn-gps" class="btn btn-outline btn-sm delivery-map-location-button">📍 Gunakan Lokasi Saya</button>
                    </div>
                    <iframe id="map" class="delivery-map-canvas" title="Peta Google Maps lokasi pengiriman" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    <p id="map-status" class="delivery-map-status" role="status" aria-live="polite">Peta dimuat setelah koordinat tersedia. Gunakan GPS, tempel koordinat, atau buka Google Maps untuk mencari lokasi.</p>
                    <p class="hint">Koordinat tersimpan saat Anda menekan Simpan Perubahan. Peta iframe hanya untuk melihat lokasi; gunakan GPS atau koordinat/tautan agar pilihan tersinkron. Tautan pendek maps.app.goo.gl perlu dibuka lalu disalin sebagai koordinat atau URL Google Maps lengkap.</p>

                    <div class="delivery-map-coordinates">
                        <div class="form-group">
                            <label for="latitude">Latitude</label>
                            <input type="number" step="any" min="-90" max="90" id="latitude" name="latitude" value="<?= htmlspecialchars($_POST['latitude'] ?? $pelanggan['latitude'] ?? '') ?>" placeholder="-6.9">
                        </div>
                        <div class="form-group">
                            <label for="longitude">Longitude</label>
                            <input type="number" step="any" min="-180" max="180" id="longitude" name="longitude" value="<?= htmlspecialchars($_POST['longitude'] ?? $pelanggan['longitude'] ?? '') ?>" placeholder="109.6">
                        </div>
                    </div>
                </div>

                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>
    </main>

    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>

    <script src="js/google-map-embed.js"></script>
    <script>
        window.GoogleMapEmbed.initialize({
            mapFrameId: 'map',
            statusId: 'map-status',
            latitudeInputId: 'latitude',
            longitudeInputId: 'longitude',
            gpsButtonId: 'btn-gps',
            pasteInputId: 'map-address-search',
            openButtonId: 'map-address-search-button'
        });
    </script>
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