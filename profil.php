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
    $nama    = trim($_POST['nama'] ?? '');
    $no_hp   = trim($_POST['no_hp'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');
    $lat     = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null;
    $lng     = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;

    if ($nama === '')     $errors[] = 'Nama wajib diisi.';
    if ($no_hp === '')    $errors[] = 'Nomor HP wajib diisi.';
    if ($alamat === '')   $errors[] = 'Alamat wajib diisi.';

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
    
    <!-- CSS Leaflet.js untuk Peta -->
    <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" />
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
                <a href="logout.php" class="btn btn-outline btn-sm">Keluar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Profil Saya</h2>
        <p class="hint">Data ini akan otomatis terisi saat checkout. Geser pin di peta untuk menentukan lokasi tepat rumah Anda.</p>

        <?php if ($info): ?>
            <div class="alert alert-success"><?= htmlspecialchars($info) ?></div>
        <?php endif; ?>
        <?php foreach ($errors as $e): ?>
            <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>

        <div class="card" style="max-width: 600px;">
            <form method="post">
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
                    <div style="margin-bottom: 8px;">
                        <button type="button" id="btn-gps" class="btn btn-outline btn-sm">📍 Gunakan Lokasi Saya Saat Ini</button>
                    </div>
                    <div id="map" style="height: 300px; width: 100%; border-radius: 8px; border: 1px solid #ccc; margin-bottom: 8px;"></div>
                    <p class="hint">Geser pin merah atau klik pada peta tepat di lokasi rumah Anda.</p>

                    <!-- Input Tersembunyi (Otomatis terisi saat pin digeser/peta diklik) -->
                    <input type="hidden" id="latitude" name="latitude" value="<?= htmlspecialchars($pelanggan['latitude'] ?? '') ?>">
                    <input type="hidden" id="longitude" name="longitude" value="<?= htmlspecialchars($pelanggan['longitude'] ?? '') ?>">
                </div>

                <button type="submit" class="btn btn-primary">Simpan Perubahan</button>
            </form>
        </div>
    </main>

    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>

    <!-- JS Leaflet.js -->
    <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js"></script>
    <script>
        // Koordinat default jika pengguna belum punya koordinat (misal Jakarta)
        const defaultLat = -6.2088;
        const defaultLng = 106.8456;

        const latInput = document.getElementById('latitude');
        const lngInput = document.getElementById('longitude');

        // Gunakan koordinat dari database jika ada
        let curLat = parseFloat(latInput.value) || defaultLat;
        let curLng = parseFloat(lngInput.value) || defaultLng;

        // Inisialisasi Peta
        const map = L.map('map').setView([curLat, curLng], 15);

        L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
            attribution: '© OpenStreetMap'
        }).addTo(map);

        // Buat Pin / Marker yang bisa digeser (draggable)
        let marker = L.marker([curLat, curLng], { draggable: true }).addTo(map);

        function setCoordinates(lat, lng) {
            latInput.value = lat.toFixed(6);
            lngInput.value = lng.toFixed(6);
        }

        // Jalankan sekali saat pertama dimuat jika belum ada koordinat
        if (!latInput.value || !lngInput.value) {
            setCoordinates(curLat, curLng);
        }

        // Event saat marker digeser
        marker.on('dragend', function (e) {
            const pos = e.target.getLatLng();
            setCoordinates(pos.lat, pos.lng);
        });

        // Event saat peta diklik
        map.on('click', function (e) {
            marker.setLatLng(e.latlng);
            setCoordinates(e.latlng.lat, e.latlng.lng);
        });

        // Tombol Ambil Lokasi GPS HP/Laptop
        document.getElementById('btn-gps').addEventListener('click', function() {
            if (navigator.geolocation) {
                navigator.geolocation.getCurrentPosition(function(position) {
                    const lat = position.coords.latitude;
                    const lng = position.coords.longitude;

                    map.setView([lat, lng], 16);
                    marker.setLatLng([lat, lng]);
                    setCoordinates(lat, lng);
                }, function() {
                    alert('Gagal mengambil lokasi GPS. Pastikan izin lokasi di browser sudah diaktifkan.');
                });
            } else {
                alert('Browser Anda tidak mendukung fitur Geolocation GPS.');
            }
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