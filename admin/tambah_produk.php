<?php
require_once 'auth_check.php';
require_once '../config/koneksi.php';
require_once '../includes/notifications.php';
require_once '../includes/upload_validation.php';

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    require_valid_csrf_token();
    $nama  = trim($_POST['nama_produk'] ?? '');
    $kategori = $_POST['kategori'] ?? '';
    $harga = (int)($_POST['harga'] ?? 0);
    $stok  = (int)($_POST['stok'] ?? 0);

    if ($nama === '')   $errors[] = 'Nama produk wajib diisi.';
    if ($harga <= 0)    $errors[] = 'Harga harus lebih dari 0.';
    if ($stok < 0)      $errors[] = 'Stok tidak boleh negatif.';

    $daftarKategori = ['Beras','Minyak','Gula','Telur','Roti','Mie','Kecap','Snack','Lainnya'];
    if (!in_array($kategori, $daftarKategori, true)) $errors[] = 'Kategori tidak valid.';

    $namaGambar = null;
    if (!empty($_FILES['gambar']['name'])) {
        try {
            $extension = validate_uploaded_image(
                $_FILES['gambar'],
                ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'],
                2 * 1024 * 1024
            );
            $namaGambar = bin2hex(random_bytes(16)) . '.' . $extension;
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        $uploadDir = __DIR__ . '/../uploads/produk/';
        if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
            $errors[] = 'Gagal menyiapkan direktori gambar.';
        }
        if (empty($errors) && $namaGambar && !move_uploaded_file($_FILES['gambar']['tmp_name'], $uploadDir . $namaGambar)) {
            $errors[] = 'Gagal menyimpan gambar.';
            $namaGambar = null;
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare('INSERT INTO produk (nama_produk, kategori, harga, stok, gambar) VALUES (?, ?, ?, ?, ?)');
            $stmt->bind_param('ssiis', $nama, $kategori, $harga, $stok, $namaGambar);
            $stmt->execute();
            header('Location: produk.php?info=Produk ditambahkan.');
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log('Admin product insert failed: ' . $e->getMessage());
            if ($namaGambar && is_file(__DIR__ . '/../uploads/produk/' . $namaGambar)) {
                unlink(__DIR__ . '/../uploads/produk/' . $namaGambar);
            }
            $errors[] = 'Gagal menyimpan produk.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Tambah Produk - E-Grocery Admin</title>
    <link rel="stylesheet" href="../css/style.css">
    <script src="../js/notifications.js"></script>
</head>
<body>
    <header class="navbar navbar-admin">
        <div class="container nav-inner">
            <a href="index.php" class="logo">🛒 E-Grocery Admin</a>
            <nav>
                <a href="index.php">Dashboard <span class="badge" data-notif-badge="chat" style="margin-left:4px; display:none;"></span></a>
                <a href="produk.php">Produk</a>
                <a href="pesanan.php">Pesanan <span class="badge" data-notif-badge="orders" style="margin-left:4px; display:none;"></span></a>
                <a href="logout.php" onclick="return confirm('Logout?');">Logout</a>
            </nav>
        </div>
    </header>

    <main class="container form-page">
        <h2>Tambah Produk</h2>

        <?php foreach ($errors as $e): ?>
            <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Nama Produk</label>
                <input type="text" name="nama_produk" value="<?= htmlspecialchars($_POST['nama_produk'] ?? '') ?>" required>
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori">
                    <?php foreach (['Beras','Minyak','Gula','Telur','Roti','Mie','Kecap','Snack','Lainnya'] as $k): ?>
                        <option value="<?= $k ?>" <?= (($_POST['kategori'] ?? '') === $k) ? 'selected' : '' ?>><?= $k ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Harga (Rp)</label>
                <input type="number" name="harga" min="1" value="<?= (int)($_POST['harga'] ?? 0) ?>" required>
            </div>
            <div class="form-group">
                <label>Stok</label>
                <input type="number" name="stok" min="0" value="<?= (int)($_POST['stok'] ?? 0) ?>" required>
            </div>
            <div class="form-group">
                <label>Gambar (jpg/png/webp, maks 2MB)</label>
                <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp">
            </div>
            <button type="submit" class="btn btn-primary">Simpan</button>
            <a href="produk.php" class="btn btn-outline">Batal</a>
        </form>
    </main>
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            if (window.EGroceryNotifications) {
                window.EGroceryNotifications.init(<?= json_encode($GLOBALS['unreadData'] ?? ['chat'=>0,'orders'=>0,'is_admin'=>false,'is_customer'=>false,'user_id'=>0]) ?>);
            }
        });
    </script>
</body>
</html>