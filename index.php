<?php
require_once 'config/koneksi.php';

$stmt = $conn->prepare('SELECT * FROM produk ORDER BY id_produk DESC LIMIT 8');
$stmt->execute();
$produkTerbaru = $stmt->get_result();
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>E-Grocery - Toko Sembako Online</title>
    <link rel="manifest" href="manifest.json">
    <meta name="theme-color" content="#2e7d32">
    <meta name="apple-mobile-web-app-capable" content="yes">
    <meta name="apple-mobile-web-app-status-bar-style" content="default">
    <meta name="apple-mobile-web-app-title" content="E-Grocery">
    <link rel="apple-touch-icon" href="images/icon-192.png">
    <link rel="stylesheet" href="css/style.css">
    <script src="js/notifications.js"></script>
    <style>
        .welcome-banner {
            width: 100%;
            min-height: 60vh;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            text-align: center;
            background: linear-gradient(135deg, #e8f5e9 0%, #c8e6c9 100%);
            padding: 3rem 1rem;
            margin: 0 0 2rem;
            border-radius: 0 0 40px 40px;
        }
        .welcome-banner .logo {
            font-size: 5rem;
            margin-bottom: 1rem;
            animation: bounce 2s infinite;
        }
        @keyframes bounce {
            0%, 20%, 50%, 80%, 100% { transform: translateY(0); }
            40% { transform: translateY(-15px); }
            60% { transform: translateY(-8px); }
        }
        .welcome-banner h1 {
            color: #1b5e20;
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            font-weight: 700;
        }
        .welcome-banner .subtitle {
            color: #2e7d32;
            font-size: 1.2rem;
            margin-bottom: 2rem;
            font-weight: 500;
        }
        .welcome-banner .btn {
            display: inline-block;
            padding: 1rem 3rem;
            background: #2e7d32;
            color: white;
            text-decoration: none;
            border-radius: 50px;
            font-size: 1.2rem;
            font-weight: 600;
            transition: all 0.3s ease;
            box-shadow: 0 6px 20px rgba(46, 125, 50, 0.4);
        }
        .welcome-banner .btn:hover {
            background: #1b5e20;
            transform: translateY(-3px);
            box-shadow: 0 8px 25px rgba(46, 125, 50, 0.5);
        }
        .welcome-banner .btn:active {
            transform: translateY(0);
        }
        .features {
            margin-top: 2.5rem;
            display: flex;
            justify-content: center;
            gap: 2rem;
            flex-wrap: wrap;
            color: #555;
            font-size: 0.95rem;
        }
        .feature {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.4rem;
        }
        .feature-icon {
            font-size: 2rem;
        }
        @media (max-width: 600px) {
            .welcome-banner h1 { font-size: 2rem; }
            .welcome-banner .logo { font-size: 4rem; }
            .welcome-banner .btn { padding: 0.9rem 2rem; font-size: 1.1rem; }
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

    <section class="welcome-banner">
        <div class="logo">🛒</div>
        <h1>Selamat Datang di E-Grocery</h1>
        <p class="subtitle">Toko Sembako Online Terpercaya</p>
        <a href="produk.php" class="btn">Mulai Belanja</a>
        
        <div class="features">
            <div class="feature">
                <span class="feature-icon">💰</span>
                <span>Harga Grosir & Eceran</span>
            </div>
            <div class="feature">
                <span class="feature-icon">💳</span>
                <span>COD & Transfer</span>
            </div>
            <div class="feature">
                <span class="feature-icon">⚡</span>
                <span>Cepat & Aman</span>
            </div>
        </div>
    </section>

    <main class="container">
        <h2>Produk Terbaru</h2>
        <div class="grid produk-grid">
            <?php while ($p = $produkTerbaru->fetch_assoc()): ?>
                <div class="card produk-card" data-id="<?= (int)$p['id_produk'] ?>">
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
                        <a href="detail_produk.php?id=<?= (int)$p['id_produk'] ?>" class="btn btn-primary btn-sm">Detail</a>
                    </div>
                </div>
            <?php endwhile; ?>
        </div>
    </main>

    <footer class="footer">
        <div class="container">© <?= date('Y') ?> E-Grocery - Toko Sembako Online</div>
    </footer>

    <div id="produkModal" class="modal" role="dialog" aria-labelledby="modalTitle" aria-modal="true">
        <div class="modal-overlay" tabindex="-1"></div>
        <div class="modal-content" role="document">
            <button class="modal-close" aria-label="Tutup">&times;</button>
            <div class="modal-body"></div>
        </div>
    </div>

    <style>
        .modal {
            display: none;
            position: fixed;
            top: 0; left: 0; right: 0; bottom: 0;
            z-index: 1000;
            align-items: center;
            justify-content: center;
            padding: 1rem;
        }
        .modal.active { display: flex; }
        .modal-overlay {
            position: absolute;
            inset: 0;
            background: rgba(0,0,0,0.6);
            backdrop-filter: blur(4px);
            animation: fadeIn 0.3s ease;
        }
        @keyframes fadeIn { from { opacity: 0; } to { opacity: 1; } }
        .modal-content {
            position: relative;
            background: white;
            border-radius: 20px;
            max-width: 420px;
            width: 100%;
            max-height: 90vh;
            overflow-y: auto;
            box-shadow: 0 20px 60px rgba(0,0,0,0.3);
            animation: popIn 0.3s cubic-bezier(0.34, 1.56, 0.64, 1);
            transform-origin: center;
        }
        @keyframes popIn {
            from { opacity: 0; transform: scale(0.8) translateY(20px); }
            to { opacity: 1; transform: scale(1) translateY(0); }
        }
        .modal-close {
            position: absolute;
            top: 12px; right: 16px;
            width: 36px; height: 36px;
            border: none;
            background: #f0f0f0;
            border-radius: 50%;
            font-size: 1.5rem;
            cursor: pointer;
            display: flex; align-items: center; justify-content: center;
            transition: all 0.2s;
            z-index: 10;
        }
        .modal-close:hover { background: #e0e0e0; transform: rotate(90deg); }
        .modal-body { padding: 1.5rem; }
        .modal-gambar {
            width: 100%; aspect-ratio: 1;
            border-radius: 16px;
            object-fit: cover;
            background: #f5f5f5;
        }
        .modal-placeholder {
            width: 100%; aspect-ratio: 1;
            border-radius: 16px;
            background: linear-gradient(135deg, #e8f5e9, #c8e6c9);
            display: flex; align-items: center; justify-content: center;
            font-size: 5rem;
        }
        .modal-kategori {
            display: inline-block;
            margin-top: 1rem;
            padding: 0.3rem 1rem;
            background: #e8f5e9;
            color: #2e7d32;
            border-radius: 20px;
            font-size: 0.85rem;
            font-weight: 600;
        }
        .modal-nama { margin-top: 0.5rem; font-size: 1.4rem; color: #1b5e20; }
        .modal-harga { margin-top: 0.5rem; font-size: 1.6rem; font-weight: 700; color: #2e7d32; }
        .modal-stok { margin-top: 0.3rem; color: #666; font-size: 0.9rem; }
        .modal-desc { margin-top: 1rem; color: #444; line-height: 1.6; }
        .modal-actions { margin-top: 1.5rem; display: flex; gap: 0.75rem; }
        .modal-btn {
            flex: 1;
            padding: 0.9rem;
            border: none;
            border-radius: 12px;
            font-size: 1rem;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.2s;
        }
        .modal-btn-primary {
            background: #2e7d32; color: white;
        }
        .modal-btn-primary:hover { background: #1b5e20; transform: translateY(-2px); }
        .modal-btn-secondary {
            background: #f0f0f0; color: #333;
        }
        .modal-btn-secondary:hover { background: #e0e0e0; }
        .produk-card { cursor: pointer; transition: transform 0.2s, box-shadow 0.2s; }
        .produk-card:hover { transform: translateY(-4px); box-shadow: 0 12px 30px rgba(0,0,0,0.15); }
        @media (max-width: 480px) {
            .modal-content { border-radius: 16px; }
            .modal-body { padding: 1rem; }
        }
    </style>

    <script>
        if ('serviceWorker' in navigator) {
            window.addEventListener('load', () => {
                navigator.serviceWorker.register('sw.js')
                    .then(reg => console.log('Service Worker registered:', reg.scope))
                    .catch(err => console.log('Service Worker registration failed:', err));
            });
        }

        const modal = document.getElementById('produkModal');
        const modalBody = modal.querySelector('.modal-body');
        const modalClose = modal.querySelector('.modal-close');
        const modalOverlay = modal.querySelector('.modal-overlay');

        function escapeHtml(s){var d=document.createElement(`div`);d.textContent=(s==null?``:s);return d.innerHTML.split(String.fromCharCode(34)).join(`&quot;`).split(String.fromCharCode(39)).join(`&#39;`);}
        function openModal(produk) {
            modalBody.innerHTML = `
                ${produk.gambar && produk.gambar_exists
                    ? `<img src="uploads/produk/${encodeURIComponent(produk.gambar)}" alt="${escapeHtml(produk.nama_produk)}" class="modal-gambar">`
                    : `<div class="modal-placeholder">📦</div>`
                }
                <span class="modal-kategori">${escapeHtml(produk.kategori)}</span>
                <h2 class="modal-nama">${escapeHtml(produk.nama_produk)}</h2>
                <div class="modal-harga">${produk.harga_format}</div>
                <div class="modal-stok">Stok: ${produk.stok} ${escapeHtml(produk.satuan || 'pcs')}</div>
                <p class="modal-desc">${escapeHtml(produk.deskripsi) || 'Produk berkualitas tinggi dengan harga terjangkau. Cocok untuk kebutuhan sehari-hari.'}</p>
                <div class="modal-actions">
                    <button class="modal-btn modal-btn-secondary" onclick="closeModal()">Tutup</button>
                    <a href="detail_produk.php?id=${produk.id_produk}" class="modal-btn modal-btn-primary">Detail & Beli</a>
                </div>
            `;
            modal.classList.add('active');
            document.body.style.overflow = 'hidden';
        }

        function closeModal() {
            modal.classList.remove('active');
            document.body.style.overflow = '';
        }

        modalClose.addEventListener('click', closeModal);
        modalOverlay.addEventListener('click', closeModal);
        document.addEventListener('keydown', e => {
            if (e.key === 'Escape' && modal.classList.contains('active')) closeModal();
        });

        document.querySelectorAll('.produk-card').forEach(card => {
            card.addEventListener('click', async () => {
                const id = card.dataset.id;
                try {
                    const res = await fetch(`ajax_get_produk.php?id=${id}`);
                    const produk = await res.json();
                    if (produk.success) openModal(produk.data);
                } catch (err) {
                    window.location.href = `detail_produk.php?id=${id}`;
                }
            });
        });
    </script>
<?php
require_once 'includes/notifications.php';
$notifData = $GLOBALS['unreadData'] ?? ['chat'=>0,'orders'=>0,'is_admin'=>false,'is_customer'=>false,'user_id'=>0];
?>
</body>
</html>
<script>
    // Initialize global notifications
    document.addEventListener('DOMContentLoaded', function() {
        if (window.EGroceryNotifications) {
            window.EGroceryNotifications.init(<?= json_encode($notifData) ?>);
        }
    });
</script>