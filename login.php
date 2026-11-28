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
    $email    = trim($_POST['email'] ?? '');
    $password = $_POST['password'] ?? '';

    if ($email === '')    $errors[] = 'Email wajib diisi.';
    if ($password === '') $errors[] = 'Password wajib diisi.';

    if (empty($errors)) {
        $stmt = $conn->prepare('SELECT id_pelanggan, password, nama FROM pelanggan WHERE email = ?');
        $stmt->bind_param('s', $email);
        $stmt->execute();
        $user = $stmt->get_result()->fetch_assoc();

        if ($user && password_verify($password, $user['password'])) {
            session_regenerate_id(true);
            $_SESSION['id_pelanggan'] = (int)$user['id_pelanggan'];
            $_SESSION['nama_pelanggan'] = $user['nama'];
            header('Location: ' . $redirect);
            exit;
        } else {
            $errors[] = 'Email atau password salah.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk - E-Grocery</title>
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
                <a href="register.php" class="btn btn-sm btn-nav-register">Daftar</a>
            </nav>
        </div>
    </header>

    <main class="container login-page">
        <div class="login-box card">
            <h2>Masuk ke Akun</h2>

            <?php foreach ($errors as $e): ?>
                <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>

            <?php if (isset($_GET['reg'])): ?>
                <div class="alert alert-success">Registrasi berhasil! Silakan masuk.</div>
            <?php endif; ?>

            <form method="post" autocomplete="off" novalidate>
                <?= csrf_field() ?>
                <input type="hidden" name="redirect" value="<?= htmlspecialchars($redirect) ?>">
                <div class="form-group">
                    <label>Email</label>
                    <input type="email" name="email" placeholder="Masukkan email" autocomplete="off" value="<?= htmlspecialchars($_POST['email'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" autocomplete="off" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>
            <p style="margin-top:14px; text-align:center;">Belum punya akun? <a href="register.php">Daftar di sini</a></p>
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