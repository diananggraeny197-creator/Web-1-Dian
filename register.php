<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

if (isset($_SESSION['id_pelanggan'])) {
    header('Location: index.php');
    exit;
}
$redirect = $_GET['redirect'] ?? 'index.php';
if (!in_array($redirect, ['index.php', 'checkout.php'], true)) {
    $redirect = 'index.php';
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $nama    = trim($_POST['nama'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $no_hp   = trim($_POST['no_hp'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');
    $rawLat  = trim($_POST['latitude'] ?? '');
    $rawLng  = trim($_POST['longitude'] ?? '');
    $lat     = $rawLat !== '' && is_numeric($rawLat) ? (float)$rawLat : null;
    $lng     = $rawLng !== '' && is_numeric($rawLng) ? (float)$rawLng : null;

    if ($nama === '')     $errors[] = 'Nama wajib diisi.';
    if ($email === '')    $errors[] = 'Email wajib diisi.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if ($password === '') $errors[] = 'Password wajib diisi.';
    elseif (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($no_hp === '')    $errors[] = 'Nomor HP wajib diisi.';
    elseif (strlen($no_hp) > 20 || !preg_match('/^[0-9+().\s-]+$/', $no_hp) || !preg_match('/[0-9]/', $no_hp)) $errors[] = 'Nomor HP hanya boleh berisi angka, spasi, dan tanda + ( ) -.';
    if ($alamat === '')   $errors[] = 'Alamat wajib diisi.';
    if (($rawLat !== '') !== ($rawLng !== '')) $errors[] = 'Latitude dan longitude harus diisi berpasangan.';
    if ($rawLat !== '' && (!is_numeric($rawLat) || $lat < -90 || $lat > 90)) $errors[] = 'Latitude harus berupa angka antara -90 dan 90.';
    if ($rawLng !== '' && (!is_numeric($rawLng) || $lng < -180 || $lng > 180)) $errors[] = 'Longitude harus berupa angka antara -180 dan 180.';

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id_pelanggan FROM pelanggan WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        if ($stmt->get_result()->num_rows > 0) {
            $errors[] = 'Email sudah terdaftar.';
        }
    }

    if (empty($errors)) {
        $hash = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare('INSERT INTO pelanggan (nama, email, password, no_hp, alamat, latitude, longitude) VALUES (?, ?, ?, ?, ?, ?, ?)');
        $stmt->bind_param('sssssdd', $nama, $email, $hash, $no_hp, $alamat, $lat, $lng);
        if ($stmt->execute()) {
            session_regenerate_id(true);
            $_SESSION['id_pelanggan'] = $conn->insert_id;
            $_SESSION['nama_pelanggan'] = $nama;
            header('Location: ' . $redirect . '?reg=1');
            exit;
        } else {
            $errors[] = 'Registrasi gagal: ' . $conn->error;
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar - E-Grocery</title>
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
                <a href="login.php" class="btn btn-sm btn-nav-login">Masuk</a>
            </nav>
        </div>
    </header>

    <main class="container login-page">
        <div class="login-box card">
            <h2>Buat Akun</h2>
            <p class="hint">Dengan akun, Anda tidak perlu mengisi alamat berulang saat checkout.</p>

            <?php foreach ($errors as $e): ?>
                <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>

            <form method="post" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                <div class="form-group">
                    <label>Nama Lengkap</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required minlength="6">
                </div>
                <div class="form-group">
                    <label>Nomor HP</label>
                    <input type="tel" name="no_hp" inputmode="tel" maxlength="20" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Alamat Lengkap</label>
                    <textarea name="alamat" rows="3" required><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Lokasi Rumah (Opsional)</label>
                    <div class="delivery-map-search">
                        <label class="sr-only" for="register-map-search">Tempel tautan Google Maps atau koordinat</label>
                        <input type="text" id="register-map-search" placeholder="Tempel link Google Maps atau koordinat (latitude, longitude)" autocomplete="off">
                        <button type="button" id="register-map-open" class="btn btn-outline btn-sm">Cari / Buka Google Maps</button>
                    </div>
                    <div class="delivery-map-actions">
                        <button type="button" id="register-btn-gps" class="btn btn-outline btn-sm delivery-map-location-button">📍 Gunakan Lokasi Saya</button>
                    </div>
                    <iframe id="register-map" class="delivery-map-canvas" title="Peta Google Maps lokasi rumah" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    <p id="register-map-status" class="delivery-map-status" role="status" aria-live="polite">Lokasi bersifat opsional. Peta dimuat setelah koordinat tersedia.</p>
                    <p class="hint">Koordinat akan disimpan saat akun dibuat dan dapat diperbarui di Profil. Klik peta iframe tidak mengubah koordinat. Tautan pendek maps.app.goo.gl perlu dibuka lalu disalin sebagai koordinat atau URL Google Maps lengkap.</p>
                    <input type="hidden" id="register-latitude" name="latitude" value="<?= htmlspecialchars($_POST['latitude'] ?? '') ?>">
                    <input type="hidden" id="register-longitude" name="longitude" value="<?= htmlspecialchars($_POST['longitude'] ?? '') ?>">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Daftar</button>
            </form>
            <p style="margin-top:14px; text-align:center;">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
        </div>
    </main>

    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>
    <script src="js/google-map-embed.js"></script>
    <script>
        window.GoogleMapEmbed.initialize({
            mapFrameId: 'register-map',
            statusId: 'register-map-status',
            latitudeInputId: 'register-latitude',
            longitudeInputId: 'register-longitude',
            gpsButtonId: 'register-btn-gps',
            pasteInputId: 'register-map-search',
            openButtonId: 'register-map-open'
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