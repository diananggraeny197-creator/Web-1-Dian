<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

$kategori = isset($_GET['kategori']) ? $_GET['kategori'] : '';
$query = 'SELECT * FROM produk';
$params = [];
$types = '';

if ($kategori !== '' && $kategori !== 'Semua') {
    $query .= ' WHERE kategori = ?';
    $params[] = $kategori;
    $types .= 's';
}
$query .= ' ORDER BY nama_produk ASC';

$stmt = $conn->prepare($query);
if ($params) {
    $stmt->bind_param($types, ...$params);
}
$stmt->execute();
$produk = $stmt->get_result();

$stmtK = $conn->query('SELECT DISTINCT kategori FROM produk ORDER BY kategori');
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Daftar Produk - E-Grocery</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/notifications.js"></script>
    <style>
        .modal-overlay {
            position: fixed;
            inset: 0;
            background: rgba(0, 0, 0, 0.5);
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            z-index: 1000;
            opacity: 0;
            visibility: hidden;
            transition: opacity 0.2s ease, visibility 0.2s ease;
        }
        .modal-overlay.active {
            opacity: 1;
            visibility: visible;
        }
        .modal {
            background: #fff;
            border-radius: 12px;
            padding: 24px;
            max-width: 500px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            transform: scale(0.9);
            transition: transform 0.2s cubic-bezier(0.34, 1.56, 0.64, 1);
        }
        .modal-overlay.active .modal {
            transform: scale(1);
        }
        .modal-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 16px;
            padding-bottom: 12px;
            border-bottom: 1px solid #eef0ee;
        }
        .modal-header h2 {
            font-size: 1.25rem;
            margin: 0;
        }
        .modal-close {
            background: none;
            border: none;
            font-size: 1.5rem;
            cursor: pointer;
            color: #888;
            padding: 4px 8px;
            line-height: 1;
            transition: color 0.15s ease;
        }
        .modal-close:hover {
            color: #222;
        }
        .modal-body {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
        }
        .modal-gambar {
            width: 180px;
            height: 180px;
            border-radius: 8px;
            background: #eef2f0;
            display: flex;
            align-items: center;
            justify-content: center;
            overflow: hidden;
            flex-shrink: 0;
        }
        .modal-gambar img {
            width: 100%;
            height: 100%;
            object-fit: cover;
        }
        .modal-info {
            flex: 1;
            min-width: 200px;
            display: flex;
            flex-direction: column;
            gap: 8px;
        }
        .modal-info .kategori {
            font-size: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: #1f7a4d;
            font-weight: 600;
        }
        .modal-info .harga {
            color: #c0392b;
            font-weight: bold;
            font-size: 1.25rem;
        }
        .modal-info .stok {
            color: #666;
            font-size: 0.9rem;
        }
        .modal-info .deskripsi {
            color: #444;
            line-height: 1.6;
            margin-top: 8px;
        }
        .modal-footer {
            display: flex;
            gap: 10px;
            margin-top: 16px;
            padding-top: 16px;
            border-top: 1px solid #eef0ee;
            flex-wrap: wrap;
        }
        .modal-footer .btn {
            flex: 1;
            text-align: center;
        }
        @media (max-width: 500px) {
            .modal {
                padding: 16px;
            }
            .modal-body {
                flex-direction: column;
            }
            .modal-gambar {
                width: 100%;
                height: 200px;
            }
        }
    </style>
</head>
<body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="logo">🛒 E-Grocery</a>
            <nav>
                <a href="index.php">Beranda</a>
                <a href="produk.php">Produk</a>
                <a href="keranjang.php">Keranjang</a>
                <?php if (isset($_SESSION['id_pelanggan'])): ?>
                    <a href="pesanan.php">Pesanan <span class="badge" data-notif-badge="orders" style="margin-left:4px; display:none;"></span></a>
                    <a href="profil.php">Profil</a>
                    <a href="logout.php" class="btn btn-sm btn-logout">Keluar</a>
                <?php else: ?>
                    <a href="pesanan.php">Pesanan</a>
                    <a href="login.php" class="btn btn-sm btn-nav-login">Masuk</a>
                    <a href="register.php" class="btn btn-sm btn-nav-register">Daftar</a>
                <?php endif; ?>
            </nav>
        </div>
    </header>

    <main class="container">
        <h2>Daftar Produk</h2>

        <div class="filter">
            <a href="produk.php" class="btn <?= ($kategori === '' || $kategori === 'Semua') ? 'btn-primary' : 'btn-outline' ?> btn-sm">Semua</a>
            <?php while ($k = $stmtK->fetch_assoc()): ?>
                <a href="produk.php?kategori=<?= urlencode($k['kategori']) ?>"
                   class="btn <?= ($kategori === $k['kategori']) ? 'btn-primary' : 'btn-outline' ?> btn-sm"><?= htmlspecialchars($k['kategori']) ?></a>
            <?php endwhile; ?>
        </div>

        <?php if ($produk->num_rows === 0): ?>
            <p class="empty">Tidak ada produk.</p>
        <?php else: ?>
        <div class="grid produk-grid">
            <?php while ($p = $produk->fetch_assoc()): 
                    $json = htmlspecialchars(json_encode($p), ENT_QUOTES);
                ?>
                <div class="card produk-card" onclick="openProdukModal(<?= $json ?>)" style="cursor:pointer;">
                    <div class="produk-gambar">
                        <?php if ($p['gambar'] && is_file(__DIR__ . '/uploads/produk/' . basename($p['gambar']))): ?>
                            <img src="uploads/produk/<?= htmlspecialchars($p['gambar']) ?>" alt="<?= htmlspecialchars($p['nama_produk']) ?>">
                        <?php else: ?>
                            <span class="placeholder">📦</span>
                        <?php endif; ?>
                    </div>
                    <div class="produk-info">
                        <span class="kategori"><?= htmlspecialchars($p['kategori']) ?></span>
                        <h3><?= htmlspecialchars($p['nama_produk']) ?></h3>
                        <p class="harga"><?= rupiah($p['harga']) ?></p>
                        <p class="stok">Stok: <?= (int)$p['stok'] ?></p>
                        <a href="detail_produk.php?id=<?= (int)$p['id_produk'] ?>" class="btn btn-primary btn-sm" onclick="event.stopPropagation();">Detail</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
        <?php endif; ?>
    </main>

    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>

    <div class="modal-overlay" id="produkModal" role="dialog" aria-modal="true" aria-labelledby="modalTitle">
        <div class="modal">
            <div class="modal-header">
                <h2 id="modalTitle"></h2>
                <button type="button" class="modal-close" aria-label="Tutup modal" onclick="closeProdukModal()">&times;</button>
            </div>
            <div class="modal-body">
                <div class="modal-gambar" id="modalGambar"></div>
                <div class="modal-info">
                    <span class="kategori" id="modalKategori"></span>
                    <p class="harga" id="modalHarga"></p>
                    <p class="stok" id="modalStok"></p>
                    <p class="deskripsi" id="modalDeskripsi"></p>
                </div>
            </div>
            <div class="modal-footer">
                <a href="#" id="modalDetailLink" class="btn btn-outline">Detail Lengkap</a>
                <button type="button" class="btn btn-primary" id="modalTambahKeranjang">Tambah ke Keranjang</button>
            </div>
        </div>
    </div>

    <script>
        const modalOverlay = document.getElementById('produkModal');
        const modalTitle = document.getElementById('modalTitle');
        const modalGambar = document.getElementById('modalGambar');
        const modalKategori = document.getElementById('modalKategori');
        const modalHarga = document.getElementById('modalHarga');
        const modalStok = document.getElementById('modalStok');
        const modalDeskripsi = document.getElementById('modalDeskripsi');
        const modalDetailLink = document.getElementById('modalDetailLink');
        const modalTambahKeranjang = document.getElementById('modalTambahKeranjang');
        let currentProduk = null;
        const csrfToken = <?= json_encode(csrf_token()) ?>;

        function rupiah(angka) {
            return 'Rp ' + Number(angka).toLocaleString('id-ID');
        }

        window.openProdukModal = function(produk) {
            currentProduk = produk;
            modalTitle.textContent = produk.nama_produk;
            modalKategori.textContent = produk.kategori;
            modalHarga.textContent = rupiah(produk.harga);
            modalStok.textContent = 'Stok tersedia: ' + produk.stok;
            modalDeskripsi.textContent = produk.deskripsi || 'Tidak ada deskripsi.';

            if (produk.gambar && produk.gambar.trim() !== '') {
                const image = document.createElement('img');
                image.src = 'uploads/produk/' + encodeURIComponent(produk.gambar);
                image.alt = produk.nama_produk;
                modalGambar.replaceChildren(image);
            } else {
                const placeholder = document.createElement('span');
                placeholder.className = 'placeholder';
                placeholder.textContent = '📦';
                modalGambar.replaceChildren(placeholder);
            }

            modalDetailLink.href = 'detail_produk.php?id=' + produk.id_produk;

            modalTambahKeranjang.onclick = function() {
                const jumlah = prompt('Masukkan jumlah:', '1');
                if (jumlah === null) return;
                const jml = parseInt(jumlah, 10);
                if (isNaN(jml) || jml < 1) {
                    alert('Jumlah tidak valid.');
                    return;
                }
                if (jml > currentProduk.stok) {
                    alert('Jumlah melebihi stok yang tersedia (' + currentProduk.stok + ').');
                    return;
                }
                const form = document.createElement('form');
                form.method = 'POST';
                form.action = 'detail_produk.php?id=' + currentProduk.id_produk;
                const input = document.createElement('input');
                input.type = 'hidden';
                input.name = 'jumlah';
                input.value = jml;
                form.appendChild(input);
                const csrfInput = document.createElement('input');
                csrfInput.type = 'hidden';
                csrfInput.name = 'csrf_token';
                csrfInput.value = csrfToken;
                form.appendChild(csrfInput);
                document.body.appendChild(form);
                form.submit();
            };

            modalOverlay.classList.add('active');
            document.body.style.overflow = 'hidden';
            modalOverlay.querySelector('.modal-close').focus();
        };

        window.closeProdukModal = function() {
            modalOverlay.classList.remove('active');
            document.body.style.overflow = '';
            currentProduk = null;
        };

        modalOverlay.addEventListener('click', function(e) {
            if (e.target === modalOverlay) closeProdukModal();
        });

        document.addEventListener('keydown', function(e) {
            if (e.key === 'Escape' && modalOverlay.classList.contains('active')) {
                closeProdukModal();
            }
        });
    </script>

<?php
require_once 'includes/notifications.php';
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