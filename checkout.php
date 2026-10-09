<?php
require_once 'config/koneksi.php';

$keranjang = isset($_SESSION['keranjang']) ? $_SESSION['keranjang'] : [];

if (!$keranjang) {
    header('Location: keranjang.php');
    exit;
}

$errors = [];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $nama   = trim($_POST['nama'] ?? '');
    $no_hp  = trim($_POST['no_hp'] ?? '');
    $alamat = trim($_POST['alamat'] ?? '');
    $metode = $_POST['metode'] ?? '';

    if ($nama === '')   $errors[] = 'Nama wajib diisi.';
    if ($no_hp === '')  $errors[] = 'Nomor HP wajib diisi.';
    if ($alamat === '') $errors[] = 'Alamat wajib diisi.';
    if (!in_array($metode, ['COD', 'Transfer'], true)) $errors[] = 'Pilih metode pembayaran.';
    if (empty($_FILES['bukti']['name']) && $metode === 'Transfer') {
        $errors[] = 'Unggah bukti transfer terlebih dahulu.';
    }

    $namaBukti = null;
    if (empty($errors) && !empty($_FILES['bukti']['name'])) {
        $file = $_FILES['bukti'];
        $ekstensi = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
        $tipeDiizinkan = ['jpg', 'jpeg', 'png', 'webp'];
        if (!in_array($ekstensi, $tipeDiizinkan, true)) {
            $errors[] = 'Tipe file tidak diizinkan (jpg/jpeg/png/webp).';
        } elseif ($file['size'] > 2 * 1024 * 1024) {
            $errors[] = 'Ukuran file maksimal 2 MB.';
        } elseif ($file['error'] !== UPLOAD_ERR_OK) {
            $errors[] = 'Upload bukti gagal.';
        } else {
            $namaBukti = time() . '_' . rand(1000, 9999) . '.' . $ekstensi;
        }
    } elseif (!empty($errors) && !empty($_FILES['bukti']['name'])) {
        // file hadir tapi ada error lain, tetap cek bisa diabaikan
    }

    // Validasi stok
    if (empty($errors)) {
        foreach ($keranjang as $item) {
            $q = $conn->prepare('SELECT stok FROM produk WHERE id_produk = ?');
            $q->bind_param('i', $item['id_produk']);
            $q->execute();
            $stokDb = (int)$q->get_result()->fetch_assoc()['stok'];
            if ($item['jumlah'] > $stokDb) {
                $errors[] = 'Stok "' . $item['nama'] . '" hanya tersisa ' . $stokDb . ' buah.';
            }
        }
    }

    if (empty($errors)) {
        $targetDir = 'uploads/bukti/';
        if ($namaBukti && !move_uploaded_file($_FILES['bukti']['tmp_name'], $targetDir . $namaBukti)) {
            $errors[] = 'Gagal menyimpan bukti transfer.';
            $namaBukti = null;
        }
    }

    if (empty($errors)) {
        $total = 0;
        foreach ($keranjang as $item) {
            $total += $item['harga'] * $item['jumlah'];
        }

        mysqli_begin_transaction($conn);
        try {
            $stmt = $conn->prepare('INSERT INTO pelanggan (nama, no_hp, alamat) VALUES (?, ?, ?)');
            $stmt->bind_param('sss', $nama, $no_hp, $alamat);
            $stmt->execute();
            $idPelanggan = $conn->insert_id;

            $stmt = $conn->prepare('INSERT INTO pesanan (id_pelanggan, total, metode_pembayaran, bukti_transfer, status_pesanan) VALUES (?, ?, ?, ?, "Menunggu")');
            $stmt->bind_param('iiss', $idPelanggan, $total, $metode, $namaBukti);
            $stmt->execute();
            $idPesanan = $conn->insert_id;

            $stmt = $conn->prepare('INSERT INTO detail_pesanan (id_pesanan, id_produk, jumlah, harga) VALUES (?, ?, ?, ?)');
            $stmt2 = $conn->prepare('UPDATE produk SET stok = stok - ? WHERE id_produk = ?');
            foreach ($keranjang as $item) {
                $stmt->bind_param('iiii', $idPesanan, $item['id_produk'], $item['jumlah'], $item['harga']);
                $stmt->execute();
                $stmt2->bind_param('ii', $item['jumlah'], $item['id_produk']);
                $stmt2->execute();
            }

            mysqli_commit($conn);

            $_SESSION['id_pelanggan'] = $idPelanggan;
            unset($_SESSION['keranjang']);

            header('Location: pesanan.php?baru=1');
            exit;
        } catch (Exception $e) {
            mysqli_rollback($conn);
            $errors[] = 'Terjadi kesalahan saat menyimpan pesanan: ' . $e->getMessage();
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
</head>
<body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="logo">🛒 E-Grocery</a>
            <nav>
                <a href="index.php">Beranda</a>
                <a href="produk.php">Produk</a>
                <a href="keranjang.php">Keranjang</a>
                <a href="pesanan.php">Pesanan</a>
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
                <div class="form-group">
                    <label>Nama</label>
                    <input type="text" name="nama" value="<?= htmlspecialchars($_POST['nama'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Nomor HP</label>
                    <input type="text" name="no_hp" value="<?= htmlspecialchars($_POST['no_hp'] ?? '') ?>" required>
                </div>
                <div class="form-group">
                    <label>Alamat</label>
                    <textarea name="alamat" rows="3" required><?= htmlspecialchars($_POST['alamat'] ?? '') ?></textarea>
                </div>

                <div class="form-group">
                    <label>Metode Pembayaran</label>
                    <label class="radio"><input type="radio" name="metode" value="COD" <?= (($_POST['metode'] ?? '') === 'COD') ? 'checked' : '' ?> required> COD (bayar saat barang datang)</label>
                    <label class="radio"><input type="radio" name="metode" value="Transfer" <?= (($_POST['metode'] ?? '') === 'Transfer') ? 'checked' : '' ?>> Transfer (upload bukti)</label>
                </div>

                <div class="form-group" id="group-bukti" style="display:none">
                    <label>Bukti Transfer (maks 2MB, jpg/png/webp)</label>
                    <input type="file" name="bukti" accept=".jpg,.jpeg,.png,.webp">
                </div>

                <button type="submit" class="btn btn-primary">Buat Pesanan</button>
            </form>

            <div class="checkout-ringkasan">
                <h3>Ringkasan Pesanan</h3>
                <table class="table">
                    <thead><tr><th>Produk</th><th>Jml</th><th>Subtotal</th></tr></thead>
                    <tbody>
                        <?php
                        $total = 0;
                        foreach ($keranjang as $item): $total += $item['harga'] * $item['jumlah']; ?>
                            <tr>
                                <td><?= htmlspecialchars($item['nama']) ?></td>
                                <td><?= (int)$item['jumlah'] ?></td>
                                <td><?= rupiah($item['harga'] * $item['jumlah']) ?></td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                    <tfoot><tr><th colspan="2" class="text-right">Total</th><th><?= rupiah($total) ?></th></tr></tfoot>
                </table>
            </div>
        </div>
    </main>

    <script src="js/script.js"></script>
    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>
</body>
</html>