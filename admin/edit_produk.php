<?php
require_once 'auth_check.php';
require_once '../config/koneksi.php';
require_once '../includes/notifications.php';
require_once '../includes/upload_validation.php';

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

$stmt = $conn->prepare('SELECT * FROM produk WHERE id_produk = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$produk = $stmt->get_result()->fetch_assoc();

if (!$produk) {
    die('Produk tidak ditemukan.');
}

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

    $namaGambar = $produk['gambar'];
    $gambarBaruDipindah = false;
    if (!empty($_FILES['gambar']['name'])) {
        try {
            $extension = validate_uploaded_image(
                $_FILES['gambar'],
                ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png', 'webp' => 'image/webp'],
                2 * 1024 * 1024
            );
            $newImageName = bin2hex(random_bytes(16)) . '.' . $extension;
            $uploadDir = __DIR__ . '/../uploads/produk/';
            if (!is_dir($uploadDir) && !mkdir($uploadDir, 0755, true) && !is_dir($uploadDir)) {
                throw new RuntimeException('Gagal menyiapkan direktori gambar.');
            }
            if (!move_uploaded_file($_FILES['gambar']['tmp_name'], $uploadDir . $newImageName)) {
                throw new RuntimeException('Gagal menyimpan gambar.');
            }
            $namaGambar = $newImageName;
            $gambarBaruDipindah = true;
        } catch (RuntimeException $e) {
            $errors[] = $e->getMessage();
        }
    }

    if (empty($errors)) {
        try {
            $stmt = $conn->prepare('UPDATE produk SET nama_produk = ?, kategori = ?, harga = ?, stok = ?, gambar = ? WHERE id_produk = ?');
            $stmt->bind_param('ssiisi', $nama, $kategori, $harga, $stok, $namaGambar, $id);
            $stmt->execute();
            if ($gambarBaruDipindah && $produk['gambar'] && is_file(__DIR__ . '/../uploads/produk/' . basename($produk['gambar']))) {
                unlink(__DIR__ . '/../uploads/produk/' . basename($produk['gambar']));
            }
            header('Location: produk.php?info=Produk diperbarui.');
            exit;
        } catch (mysqli_sql_exception $e) {
            error_log('Admin product update failed for #' . $id . ': ' . $e->getMessage());
            if ($gambarBaruDipindah && is_file(__DIR__ . '/../uploads/produk/' . $namaGambar)) {
                unlink(__DIR__ . '/../uploads/produk/' . $namaGambar);
            }
            $errors[] = 'Gagal memperbarui produk.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Produk - E-Grocery Admin</title>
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
        <h2>Edit Produk #<?= (int)$produk['id_produk'] ?></h2>

        <?php foreach ($errors as $e): ?>
            <div class="alert alert-error"><?= htmlspecialchars($e) ?></div>
        <?php endforeach; ?>

        <form method="post" enctype="multipart/form-data">
            <?= csrf_field() ?>
            <div class="form-group">
                <label>Nama Produk</label>
                <input type="text" name="nama_produk" value="<?= htmlspecialchars($_POST['nama_produk'] ?? $produk['nama_produk']) ?>" required>
            </div>
            <div class="form-group">
                <label>Kategori</label>
                <select name="kategori">
                    <?php foreach (['Beras','Minyak','Gula','Telur','Roti','Mie','Kecap','Snack','Lainnya'] as $k): ?>
                        <option value="<?= $k ?>" <?= (($_POST['kategori'] ?? $produk['kategori']) === $k) ? 'selected' : '' ?>><?= $k ?></option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="form-group">
                <label>Harga (Rp)</label>
                <input type="number" name="harga" min="1" value="<?= (int)($_POST['harga'] ?? $produk['harga']) ?>" required>
            </div>
            <div class="form-group">
                <label>Stok</label>
                <input type="number" name="stok" min="0" value="<?= (int)($_POST['stok'] ?? $produk['stok']) ?>" required>
            </div>
            <div class="form-group">
                <label>Gambar (kosongkan jika tidak diganti)</label>
                <input type="file" name="gambar" accept=".jpg,.jpeg,.png,.webp">
                <?php if ($produk['gambar']): ?>
                    <p class="hint">Gambar saat ini: <?= htmlspecialchars($produk['gambar']) ?></p>
                <?php endif; ?>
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