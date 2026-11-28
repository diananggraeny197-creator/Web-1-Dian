<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';
require_once 'includes/store_location.php';

$id_pesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if (!$id_pesanan) {
    die('ID pesanan tidak valid.');
}

if (!isset($_SESSION['id_pelanggan'])) {
    header('Location: login.php');
    exit;
}

$idPelanggan = (int)$_SESSION['id_pelanggan'];
$lokasiToko = getStoreLocation($conn);

$stmt = $conn->prepare('
    SELECT p.*, pl.nama as nama_pelanggan, pl.no_hp, pl.alamat,
           p.latitude_pengiriman as latitude_pelanggan,
           p.longitude_pengiriman as longitude_pelanggan
    FROM pesanan p
    JOIN pelanggan pl ON p.id_pelanggan = pl.id_pelanggan
    WHERE p.id_pesanan = ? AND p.id_pelanggan = ?
');
$stmt->bind_param('ii', $id_pesanan, $idPelanggan);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    die('Pesanan tidak ditemukan.');
}

$lokasiPelangganLat = is_numeric($pesanan['latitude_pelanggan'] ?? null) ? (float)$pesanan['latitude_pelanggan'] : null;
$lokasiPelangganLng = is_numeric($pesanan['longitude_pelanggan'] ?? null) ? (float)$pesanan['longitude_pelanggan'] : null;
if (
    $lokasiPelangganLat !== null && ($lokasiPelangganLat < -90 || $lokasiPelangganLat > 90) ||
    $lokasiPelangganLng !== null && ($lokasiPelangganLng < -180 || $lokasiPelangganLng > 180)
) {
    $lokasiPelangganLat = null;
    $lokasiPelangganLng = null;
}
$lokasiTokoLat = $lokasiToko['latitude'];
$lokasiTokoLng = $lokasiToko['longitude'];
$mapEmbedUrl = null;
$mapDirectionsUrl = null;
if ($lokasiPelangganLat !== null && $lokasiPelangganLng !== null) {
    $lokasiToko = $lokasiTokoLat . ',' . $lokasiTokoLng;
    $lokasiPelanggan = $lokasiPelangganLat . ',' . $lokasiPelangganLng;
    $mapEmbedUrl = 'https://maps.google.com/maps?saddr=' . rawurlencode($lokasiToko)
        . '&daddr=' . rawurlencode($lokasiPelanggan) . '&z=17&output=embed';
    $mapDirectionsUrl = 'https://www.google.com/maps/dir/?api=1&origin='
        . rawurlencode($lokasiToko) . '&destination=' . rawurlencode($lokasiPelanggan);
}

$stmtDetail = $conn->prepare('
    SELECT dp.*, pr.nama_produk
    FROM detail_pesanan dp
    JOIN produk pr ON dp.id_produk = pr.id_produk
    WHERE dp.id_pesanan = ?
');
$stmtDetail->bind_param('i', $id_pesanan);
$stmtDetail->execute();
$detail = $stmtDetail->get_result()->fetch_all(MYSQLI_ASSOC);

// Treat the database DATETIME as local WIB time and calculate all stage windows
// from the original order time so the ETA stays stable across page refreshes.
$jarakKm = $pesanan['jarak_km'] !== null ? (float)$pesanan['jarak_km'] : null;
$zonaWib = new DateTimeZone('Asia/Jakarta');
$waktuPesan = new DateTimeImmutable($pesanan['tanggal'], $zonaWib);
$estimasiTotalMenit = $jarakKm === null ? null : ($jarakKm < 5 ? 60 : 120);
$estimasiTotalJam = $estimasiTotalMenit === null ? null : intdiv($estimasiTotalMenit, 60);
$waktuTibaMaksimal = $estimasiTotalMenit === null
    ? null
    : $waktuPesan->modify("+{$estimasiTotalMenit} minutes");

$menitDurasiDiproses = 10;
$sisaMenitEstimasi = $estimasiTotalMenit === null ? null : $estimasiTotalMenit - $menitDurasiDiproses;
$menitDurasiDiterima = $sisaMenitEstimasi === null
    ? null
    : (int)(round(($sisaMenitEstimasi * 0.2) / 10) * 10);
$menitMulaiKurir = $menitDurasiDiterima === null
    ? null
    : $menitDurasiDiterima + $menitDurasiDiproses;
$menitDurasiDibawa = $estimasiTotalMenit === null
    ? null
    : $estimasiTotalMenit - $menitMulaiKurir;
$waktuTahap = $estimasiTotalMenit === null ? [] : [
    'Diterima' => [0, $menitDurasiDiterima],
    'Diproses' => [$menitDurasiDiterima, $menitMulaiKurir],
    'Dibawa' => [$menitMulaiKurir, $estimasiTotalMenit],
    'Sampai' => [$estimasiTotalMenit, $estimasiTotalMenit]
];

// Subtotal produk dihitung ulang dari detail pesanan.
// Kolom pesanan.total sudah berisi (subtotal + ongkir), jadi jangan menambahkan ongkir lagi.
$subtotalProduk = 0;
foreach ($detail as $item) {
    $subtotalProduk += $item['harga'] * $item['jumlah'];
}
$totalBayar = $subtotalProduk + (int)($pesanan['ongkir'] ?? 0);

$statusTimeline = [
    'Diterima' => [
        'label' => 'Diterima',
        'desc' => 'Pesanan diterima oleh toko',
        'icon' => '📥',
        'color' => '#1f7a4d',
        'estimated' => $estimasiTotalMenit === null ? 'Belum tersedia' : "{$menitDurasiDiterima} menit",
        'db_status' => 'Menunggu'
    ],
    'Diproses' => [
        'label' => 'Diproses',
        'desc' => 'Pesanan diproses & dikemas',
        'icon' => '📦',
        'color' => '#2b9a63',
        'estimated' => $estimasiTotalMenit === null ? 'Belum tersedia' : "{$menitDurasiDiproses} menit",
        'db_status' => 'Diproses'
    ],
    'Dibawa' => [
        'label' => 'Dibawa Kurir Toko',
        'desc' => 'Kurir internal mengambil & mengantar',
        'icon' => '🚚',
        'color' => '#e67e22',
        'estimated' => $estimasiTotalMenit === null ? 'Belum tersedia' : "{$menitDurasiDibawa} menit",
        'db_status' => 'Dikirim'
    ],
    'Sampai' => [
        'label' => 'Sampai',
        'desc' => 'Pesanan sampai di tangan pelanggan',
        'icon' => '✅',
        'color' => '#27ae60',
        'estimated' => $estimasiTotalMenit === null ? 'Belum tersedia' : "Maks. {$estimasiTotalJam} jam",
        'db_status' => 'Selesai'
    ]
];

foreach ($statusTimeline as $key => &$step) {
    if ($estimasiTotalMenit !== null) {
        [$mulaiMenit, $selesaiMenit] = $waktuTahap[$key];
        $waktuMulai = $waktuPesan->modify("+{$mulaiMenit} minutes");
        $waktuSelesai = $waktuPesan->modify("+{$selesaiMenit} minutes");
        $rentangWaktu = $waktuMulai->format('H:i');
        if ($mulaiMenit !== $selesaiMenit) {
            $rentangWaktu .= ' - ' . $waktuSelesai->format('H:i');
        }
        $step['time_range'] = $rentangWaktu;
    } else {
        $step['time_range'] = null;
    }
}
unset($step);

$currentStatus = $pesanan['status_pesanan'];
$statusOrder = ['Menunggu', 'Diproses', 'Dikirim', 'Selesai'];
$currentIndex = array_search($currentStatus, $statusOrder);
if ($currentIndex === false) $currentIndex = -1;

function getStatusClass($stepKey, $currentIndex, $statusOrder, $statusTimeline) {
    $stepDbStatus = $statusTimeline[$stepKey]['db_status'];
    $stepIndex = array_search($stepDbStatus, $statusOrder);
    if ($stepIndex === false) return 'pending';
    if ($stepIndex < $currentIndex) return 'completed';
    if ($stepIndex === $currentIndex) return 'active';
    return 'pending';
}
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lacak Pesanan #<?= $id_pesanan ?> - E-Grocery</title>
    <link rel="stylesheet" href="css/style.css">
    <script src="js/notifications.js"></script>
    <style>
        .tracking-container {
            max-width: 700px;
            margin: 0 auto;
            padding: 24px 16px;
        }
        .tracking-header {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            margin-bottom: 20px;
            box-shadow: 0 1px 4px rgba(0,0,0,.08);
        }
        .tracking-header h1 {
            font-size: 1.4rem;
            margin-bottom: 8px;
            color: #1f7a4d;
        }
        .tracking-header .meta {
            display: flex;
            gap: 16px;
            flex-wrap: wrap;
            font-size: 0.9rem;
            color: #666;
        }
        .tracking-header .meta span {
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .timeline {
            position: relative;
            padding-left: 28px;
        }
        .timeline::before {
            content: '';
            position: absolute;
            left: 10px;
            top: 0;
            bottom: 0;
            width: 2px;
            background: #eef0ee;
            z-index: 0;
        }
        .timeline-item {
            position: relative;
            padding-bottom: 32px;
            z-index: 1;
        }
        .timeline-item:last-child {
            padding-bottom: 0;
        }
        .timeline-dot {
            position: absolute;
            left: -28px;
            top: 4px;
            width: 22px;
            height: 22px;
            border-radius: 50%;
            border: 3px solid #fff;
            box-shadow: 0 0 0 2px var(--dot-color, #eef0ee);
            background: var(--dot-bg, #fff);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            transition: all 0.3s ease;
        }
        .timeline-item.completed .timeline-dot {
            --dot-color: var(--step-color);
            --dot-bg: var(--step-color);
        }
        .timeline-item.active .timeline-dot {
            --dot-color: var(--step-color);
            --dot-bg: var(--step-color);
            animation: pulse 2s infinite;
        }
        .timeline-item.pending .timeline-dot {
            --dot-color: #eef0ee;
            --dot-bg: #fff;
        }
        @keyframes pulse {
            0%, 100% { box-shadow: 0 0 0 2px var(--step-color), 0 0 0 4px rgba(var(--step-rgb), 0.2); }
            50% { box-shadow: 0 0 0 2px var(--step-color), 0 0 0 8px rgba(var(--step-rgb), 0.1); }
        }
        .timeline-content {
            background: #fff;
            border-radius: 10px;
            padding: 16px 18px;
            box-shadow: 0 1px 4px rgba(0,0,0,.06);
            border-left: 4px solid var(--step-color, #eef0ee);
        }
        .timeline-item.completed .timeline-content {
            border-left-color: var(--step-color);
        }
        .timeline-item.active .timeline-content {
            border-left-color: var(--step-color);
            background: #fafbfa;
        }
        .timeline-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            gap: 12px;
            margin-bottom: 6px;
            flex-wrap: wrap;
        }
        .timeline-title {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        .timeline-title h3 {
            font-size: 1.05rem;
            margin: 0;
            color: #222;
        }
        .timeline-badge {
            font-size: 0.7rem;
            padding: 3px 8px;
            border-radius: 999px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.3px;
        }
        .badge-completed { background: #d4edda; color: #155724; }
        .badge-active { background: #fff3cd; color: #856404; animation: blink 1.5s infinite; }
        .badge-pending { background: #f0f0f0; color: #999; }
        @keyframes blink { 0%, 100% { opacity: 1; } 50% { opacity: 0.6; } }
        .timeline-estimated {
            font-size: 0.8rem;
            color: #888;
            white-space: nowrap;
            background: #f5f5f5;
            padding: 3px 10px;
            border-radius: 999px;
        }
        .timeline-desc {
            font-size: 0.9rem;
            color: #555;
            margin: 0;
        }
        .timeline-time {
            font-size: 0.8rem;
            color: #888;
            margin-top: 8px;
            display: flex;
            align-items: center;
            gap: 6px;
        }
        .order-summary {
            background: #fff;
            border-radius: 12px;
            padding: 20px;
            margin-top: 24px;
            box-shadow: 0 1px 4px rgba(0,0,0,.08);
        }
        .order-summary h2 {
            font-size: 1.1rem;
            margin-bottom: 14px;
            color: #1f7a4d;
        }
        .order-items {
            border-top: 1px solid #eef0ee;
            padding-top: 14px;
        }
        .order-item {
            display: flex;
            justify-content: space-between;
            padding: 8px 0;
            border-bottom: 1px solid #f5f5f5;
        }
        .order-item:last-child {
            border-bottom: none;
        }
        .order-item-info {
            display: flex;
            flex-direction: column;
            gap: 2px;
        }
        .order-item-name {
            font-weight: 500;
            font-size: 0.95rem;
        }
        .order-item-qty {
            font-size: 0.8rem;
            color: #888;
        }
        .order-item-price {
            color: #c0392b;
            font-weight: 600;
            font-size: 0.95rem;
        }
        .order-total {
            display: flex;
            justify-content: space-between;
            margin-top: 14px;
            padding-top: 14px;
            border-top: 1px solid #eef0ee;
            font-size: 1.05rem;
            font-weight: bold;
            color: #c0392b;
        }
        .back-btn {
            display: inline-flex;
            align-items: center;
            gap: 6px;
            margin-bottom: 16px;
            color: #1f7a4d;
            text-decoration: none;
            font-weight: 500;
        }
        .back-btn:hover {
            text-decoration: underline;
        }
        .tracking-map-card {
            margin: 20px 0;
        }
        .status-banner {
            padding: 14px 18px;
            border-radius: 10px;
            margin-bottom: 20px;
            display: flex;
            align-items: center;
            gap: 12px;
            flex-wrap: wrap;
        }
        .status-banner.info { background: #e8f5e9; color: #1b5e20; border: 1px solid #c8e6c9; }
        .status-banner.warning { background: #fff8e1; color: #f57f17; border: 1px solid #ffe082; }
        .status-banner.success { background: #e8f5e9; color: #1b5e20; border: 1px solid #c8e6c9; }
        .status-banner.danger { background: #fdecea; color: #c62828; border: 1px solid #f5c6cb; }
        .status-banner .icon { font-size: 1.3rem; }
        @media (max-width: 500px) {
            .timeline { padding-left: 22px; }
            .timeline::before { left: 7px; }
            .timeline-dot { left: -22px; width: 18px; height: 18px; }
            .tracking-header { padding: 16px; }
            .timeline-content { padding: 14px; }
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
        <a href="pesanan.php" class="back-btn">&larr; Kembali ke Pesanan</a>

        <div class="tracking-container">
            <div class="tracking-header">
                <h1>Lacak Pesanan <span style="color:#666; font-weight:400;">#<?= $id_pesanan ?></span></h1>
                <div class="meta">
                    <span>📅 <?= $waktuPesan->format('d M Y H:i') ?> WIB</span>
                    <span>👤 <?= htmlspecialchars($pesanan['nama_pelanggan']) ?></span>
                    <span>📱 <?= htmlspecialchars($pesanan['no_hp']) ?></span>
                </div>
            </div>

            <?php if ($currentStatus === 'Dibatalkan'): ?>
                <div class="status-banner danger">
                    <span class="icon">❌</span>
                    <div>
                        <strong>Pesanan Dibatalkan</strong>
                        <div style="font-size:.9rem; margin-top:2px;">Pesanan ini telah dibatalkan dan tidak dapat dilacak.</div>
                    </div>
                </div>
            <?php elseif ($currentStatus === 'Selesai'): ?>
                <div class="status-banner success">
                    <span class="icon">✅</span>
                    <div>
                        <strong>Pesanan Telah Sampai</strong>
                        <div style="font-size:.9rem; margin-top:2px;">Terima kasih telah berbelanja di E-Grocery!</div>
                    </div>
                </div>
            <?php elseif ($currentStatus === 'Dikirim'): ?>
                <div class="status-banner warning">
                    <span class="icon">🚚</span>
                    <div>
                        <strong>Sedang Dikirim</strong>
                        <div style="font-size:.9rem; margin-top:2px;">
                            Kurir internal toko sedang mengantarkan pesanan Anda.
                            <?php if ($waktuTibaMaksimal): ?>
                                Estimasi maksimal tiba pukul <?= $waktuTibaMaksimal->format('H:i') ?> WIB.
                            <?php else: ?>
                                Estimasi waktu belum tersedia karena jarak pengiriman belum tercatat.
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php else: ?>
                <div class="status-banner info">
                    <span class="icon">📋</span>
                    <div>
                        <strong><?= htmlspecialchars($currentStatus) ?></strong>
                        <div style="font-size:.9rem; margin-top:2px;">
                            Pesanan Anda sedang diproses.
                            <?php if ($waktuTibaMaksimal): ?>
                                Estimasi maksimal tiba pukul <?= $waktuTibaMaksimal->format('H:i') ?> WIB
                                (<?= $jarakKm < 5 ? '< 5' : '≥ 5' ?> km: maksimal <?= $estimasiTotalJam ?> jam sejak pemesanan).
                            <?php else: ?>
                                Estimasi waktu belum tersedia karena jarak pengiriman belum tercatat.
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
            <?php endif; ?>

            <section class="delivery-map-card tracking-map-card" aria-labelledby="tracking-map-title">
                <h2 id="tracking-map-title">Peta Lokasi Pengiriman</h2>
                <?php if ($lokasiPelangganLat !== null && $lokasiPelangganLng !== null): ?>
                    <div class="delivery-map-legend">
                        <span><i class="delivery-map-legend-pin delivery-map-legend-pin--store"></i>Toko E-Grocery</span>
                        <span><i class="delivery-map-legend-pin delivery-map-legend-pin--customer"></i>Alamat Pelanggan</span>
                    </div>
                    <iframe id="tracking-delivery-map" class="delivery-map-canvas" style="height: 300px; width: 100%; display: block;" src="<?= htmlspecialchars($mapEmbedUrl, ENT_QUOTES, 'UTF-8') ?>" title="Google Maps rute dari Toko E-Grocery ke alamat pelanggan" loading="lazy" referrerpolicy="no-referrer-when-downgrade" allowfullscreen></iframe>
                    <p class="delivery-map-note">
                        Peta menampilkan rute Google Maps dari toko ke alamat pengiriman.<?php if ($jarakKm !== null): ?>
                            Jarak perkiraan ongkir: <?= number_format($jarakKm, 1, ',', '.') ?> km.
                        <?php endif; ?>
                    </p>
                    <p><a class="btn btn-outline btn-sm" href="<?= htmlspecialchars($mapDirectionsUrl, ENT_QUOTES, 'UTF-8') ?>" target="_blank" rel="noopener noreferrer">Buka Rute di Google Maps</a></p>
                <?php else: ?>
                    <p class="hint">Peta belum tersedia karena titik lokasi pengiriman belum diatur pada profil pelanggan.</p>
                <?php endif; ?>
            </section>

            <div class="timeline">
                <?php foreach ($statusTimeline as $key => $step): 
                    $stepColor = $step['color'];
                    $stepRgb = implode(',', sscanf($stepColor, '#%02x%02x%02x'));
                    $cls = getStatusClass($key, $currentIndex, $statusOrder, $statusTimeline);
                ?>
                <div class="timeline-item <?= $cls ?>" style="--step-color: <?= $stepColor ?>; --step-rgb: <?= $stepRgb ?>;">
                    <div class="timeline-dot"><?= $step['icon'] ?></div>
                    <div class="timeline-content">
                        <div class="timeline-header">
                            <div class="timeline-title">
                                <h3><?= $step['label'] ?></h3>
                                <span class="timeline-badge badge-<?= $cls === 'completed' ? 'completed' : ($cls === 'active' ? 'active' : 'pending') ?>">
                                    <?= $cls === 'completed' ? 'Selesai' : ($cls === 'active' ? 'Sedang Berlangsung' : 'Menunggu') ?>
                                </span>
                            </div>
                            <span class="timeline-estimated">⏱ Est. <?= $step['estimated'] ?></span>
                        </div>
                        <p class="timeline-desc"><?= $step['desc'] ?></p>
                        <div class="timeline-time">
                            <?php if ($step['time_range'] !== null): ?>
                                <?= $cls === 'pending' ? '⏳' : '⏰' ?> Perkiraan: <?= $step['time_range'] ?> WIB
                            <?php else: ?>
                                ⏳ Estimasi jam tersedia setelah jarak tercatat.
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                <?php endforeach; ?>
            </div>

            <?php if (in_array($currentStatus, ['Diproses', 'Dikirim'])): ?>
            <div class="status-banner warning" style="margin-top: 16px;">
                <span class="icon">⚠️</span>
                <div>
                    <strong>Catatan Estimasi Waktu</strong>
                    <div style="font-size:.85rem; margin-top:4px;">
                        Catatan: Jika kondisi toko sedang ramai, waktu pengiriman dapat memakan waktu lebih lama dan akan dikonfirmasi terlebih dahulu oleh admin/kurir.
                    </div>
                </div>
            </div>
            <?php endif; ?>

            <div class="order-summary">
                <h2>📋 Ringkasan Pesanan</h2>
                <div class="order-items">
                    <?php foreach ($detail as $item): ?>
                    <div class="order-item">
                        <div class="order-item-info">
                            <span class="order-item-name"><?= htmlspecialchars($item['nama_produk']) ?></span>
                            <span class="order-item-qty">Qty: <?= $item['jumlah'] ?> × <?= rupiah($item['harga']) ?></span>
                        </div>
                        <span class="order-item-price"><?= rupiah($item['harga'] * $item['jumlah']) ?></span>
                    </div>
                    <?php endforeach; ?>
                </div>
                <div class="order-total">
                    <span>Total Bayar</span>
                    <span><?= rupiah($totalBayar) ?></span>
                </div>
                <div style="margin-top: 10px; font-size: .85rem; color: #666;">
                    Subtotal produk: <?= rupiah($subtotalProduk) ?>
                    <?php if ((int)$pesanan['ongkir'] > 0): ?>· Ongkir: <?= rupiah($pesanan['ongkir']) ?><?php endif; ?>
                    <?php if ($pesanan['jarak_km']): ?>· Jarak: <?= number_format($pesanan['jarak_km'], 1) ?> km<?php endif; ?>
                </div>
                <div style="margin-top: 8px; font-size: .85rem; color: #666;">
                    Alamat pengiriman: <?= htmlspecialchars($pesanan['alamat']) ?>
                </div>
                <div style="margin-top: 8px; font-size: .85rem; color: #666;">
                    Metode pembayaran: <?= htmlspecialchars($pesanan['metode_pembayaran']) ?>
                    <?php if ($pesanan['metode_pembayaran'] === 'Transfer' && $pesanan['bukti_transfer']): ?>
                        · <a href="bukti_transfer.php?id=<?= (int)$pesanan['id_pesanan'] ?>" target="_blank" rel="noopener" style="color:#1f7a4d;">Lihat bukti</a>
                    <?php endif; ?>
                </div>
            </div>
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