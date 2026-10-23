<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

if (isset($_SESSION['id_pelanggan'])) {
    header('Location: index.php');
    exit;
}

$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : 'index.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama    = trim($_POST['nama'] ?? '');
    $email   = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';
    $no_hp   = trim($_POST['no_hp'] ?? '');
    $alamat  = trim($_POST['alamat'] ?? '');
    $lat     = isset($_POST['latitude']) && $_POST['latitude'] !== '' ? (float)$_POST['latitude'] : null;
    $lng     = isset($_POST['longitude']) && $_POST['longitude'] !== '' ? (float)$_POST['longitude'] : null;

    if ($nama === '')     $errors[] = 'Nama wajib diisi.';
    if ($email === '')    $errors[] = 'Email wajib diisi.';
    elseif (!filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Format email tidak valid.';
    if ($password === '') $errors[] = 'Password wajib diisi.';
    elseif (strlen($password) < 6) $errors[] = 'Password minimal 6 karakter.';
    if ($no_hp === '')    $errors[] = 'Nomor HP wajib diisi.';
    if ($alamat === '')   $errors[] = 'Alamat wajib diisi.';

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
            $_SESSION['id_pelanggan'] = $conn->insert_id;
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
                <a href="login.php">Masuk</a>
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
                    <input type="text" name="no_hp" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Alamat Lengkap</label>
                    <textarea name="alamat" rows="3" required><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                </div>
                <div class="form-group">
                    <label>Lokasi (Opsional - untuk hitung ongkir otomatis)</label>
                    <div style="display:flex; gap:10px; flex-wrap:wrap;">
                        <input type="text" name="latitude" placeholder="Latitude (contoh: -6.2088)" value="<?= htmlspecialchars($_POST['latitude'] ?? '') ?>">
                        <input type="text" name="longitude" placeholder="Longitude (contoh: 106.8456)" value="<?= htmlspecialchars($_POST['longitude'] ?? '') ?>">
                    </div>
                    <p class="hint">Ambil dari Google Maps: klik kanan pada lokasi &rarr; "Apa di sini?"</p>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Daftar</button>
            </form>
            <p style="margin-top:14px; text-align:center;">Sudah punya akun? <a href="login.php">Masuk di sini</a></p>
        </div>
    </main>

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