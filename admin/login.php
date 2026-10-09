<?php
session_start();

if (isset($_SESSION['id_admin'])) {
    header('Location: index.php');
    exit;
}

require_once '../config/koneksi.php';

$errors = [];
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username'] ?? '');
    $password = $_POST['password'] ?? '';

    $stmt = $conn->prepare('SELECT id_admin, username, password FROM admin WHERE username = ?');
    $stmt->bind_param('s', $username);
    $stmt->execute();
    $admin = $stmt->get_result()->fetch_assoc();

    if ($admin && password_verify($password, $admin['password'])) {
        session_regenerate_id(true);
        $_SESSION['id_admin'] = $admin['id_admin'];
        $_SESSION['username_admin'] = $admin['username'];
        header('Location: index.php');
        exit;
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
            <form method="post">
                <div class="form-group">
                    <label>Username</label>
                    <input type="text" name="username" required>
                </div>
                <div class="form-group">
                    <label>Password</label>
                    <input type="password" name="password" required>
                </div>
                <button type="submit" class="btn btn-primary btn-block">Masuk</button>
            </form>
        </div>
    </main>
</body>
</html>