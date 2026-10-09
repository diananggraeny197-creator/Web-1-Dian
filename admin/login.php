<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../config/koneksi.php';

if (isset($_SESSION['id_admin'])) {
    header('Location: index.php');
    exit;
}

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    if (isset($conn) && $conn) {
        // Cuma cek kolom username (biar gak error kolom email missing)
        $stmt = $conn->prepare('SELECT * FROM admin WHERE username = ?');
        if ($stmt) {
            $stmt->bind_param('s', $username);
            $stmt->execute();
            $admin = $stmt->get_result()->fetch_assoc();

            if ($admin) {
                if (
                    password_verify($password, $admin['password']) || 
                    md5($password) === $admin['password'] || 
                    $password === $admin['password']
                ) {
                    session_regenerate_id(true);
                    $_SESSION['id_admin'] = $admin['id_admin'];
                    $_SESSION['username_admin'] = $admin['username'];
                    header('Location: index.php');
                    exit;
                }
            }
        }
    }
    $errors[] = 'Username atau password salah.';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login Admin - E-Grocery</title>
    <link rel="stylesheet" href="../css/style.css">
</head>
<body>
    <main class="container login-page">
        <div class="card login-box">
            <h2>🛒 Login Admin</h2>
            <?php foreach ($errors as $e): ?>
                <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
            <?php endforeach; ?>
            <form method="post" autocomplete="off">
                <div class="form-group">
                    <label>Username Admin</label>
                    <input type="text" name="username" required autocomplete="new-username" placeholder="admin">
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required autocomplete="new-password">
                </div>
                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>
        </div>
    </main>
</body>
</html>