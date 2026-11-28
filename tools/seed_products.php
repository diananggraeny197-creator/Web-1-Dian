<?php
require_once __DIR__ . '/../includes/cli_only.php';
require_once __DIR__ . '/../config/koneksi.php';

$produk = [
    ['Beras Super 5kg', 'Beras', 85000, 25, NULL],
    ['Beras Organik 5kg', 'Beras', 95000, 15, NULL],
    ['Minyak Kelapa 1L', 'Minyak', 22000, 30, NULL],
    ['Minyak Zaitun 500ml', 'Minyak', 45000, 10, NULL],
    ['Gula Aren 500g', 'Gula', 25000, 20, NULL],
    ['Gula Merah 250g', 'Gula', 15000, 35, NULL],
    ['Telur Omega-3 1kg', 'Telur', 32000, 40, NULL],
    ['Telur Bebek 1kg', 'Telur', 38000, 20, NULL],
    ['Roti Gandum', 'Roti', 18000, 12, NULL],
    ['Roti Manis', 'Roti', 16000, 18, NULL],
    ['Mie Telor 1 Dus', 'Mie', 110000, 15, NULL],
    ['Mie Goreng Instan 40pcs', 'Mie', 55000, 25, NULL],
    ['Kecap Asin 600ml', 'Kecap', 14000, 30, NULL],
    ['Saus Sambal 340g', 'Kecap', 18000, 22, NULL],
    ['Saus Tomat 340g', 'Kecap', 17000, 25, NULL],
    ['Keripik Tempe 100g', 'Snack', 10000, 40, NULL],
    ['Keripik Singkong 100g', 'Snack', 10000, 38, NULL],
    ['Kacang Garuda 200g', 'Snack', 15000, 30, NULL],
    ['Wafer Coklat 12pcs', 'Snack', 14000, 28, NULL],
    ['Biskuit Marie 250g', 'Snack', 13000, 35, NULL],
    ['Teh Celup 25 Kantong', 'Lainnya', 12000, 50, NULL],
    ['Kopi Instan 20 Sachet', 'Lainnya', 28000, 40, NULL],
    ['Susu UHT 1L', 'Lainnya', 18000, 30, NULL],
    ['Yogurt Drink 5 Botol', 'Lainnya', 22000, 25, NULL],
    ['Sarden Kaleng 425g', 'Lainnya', 16000, 35, NULL],
];

echo "Memulai seeding produk...\n\n";

$inserted = 0;
$skipped = 0;

$cek = $conn->prepare('SELECT 1 FROM produk WHERE nama_produk = ?');
$ins = $conn->prepare('INSERT INTO produk (nama_produk, kategori, harga, stok, gambar) VALUES (?, ?, ?, ?, ?)');

foreach ($produk as $p) {
    $nama = (string)$p[0];
    $kategori = (string)$p[1];
    $harga = (int)$p[2];
    $stok = (int)$p[3];
    $gambar = ($p[4] !== null && $p[4] !== '') ? (string)$p[4] : null;

    $cek->bind_param('s', $nama);
    $cek->execute();
    $cek->store_result();

    if ($cek->num_rows > 0) {
        echo "⏭  Skip (sudah ada): $nama\n";
        $skipped++;
        continue;
    }

    $ins->bind_param('ssiis', $nama, $kategori, $harga, $stok, $gambar);

    if ($ins->execute()) {
        echo "✅  Berhasil: $nama (Rp " . number_format($harga, 0, ',', '.') . ", Stok: $stok)\n";
        $inserted++;
    } else {
        echo "❌  Gagal: $nama - " . $ins->error . "\n";
    }
}

$total = $conn->query('SELECT COUNT(*) AS c FROM produk')->fetch_assoc()['c'];

echo "\n==========================\n";
echo "Selesai!\n";
echo "Ditambahkan: $inserted produk\n";
echo "Dilewati: $skipped produk\n";
echo "Total produk di DB: " . $total . "\n";

$cek->close();
$ins->close();
$conn->close();