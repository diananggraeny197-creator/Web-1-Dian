<?php
require_once __DIR__ . '/../includes/cli_only.php';
require_once __DIR__ . '/../config/koneksi.php';

$produk = [
    ['Beras Super 5kg', 'Beras', 85000, 25, 'produk_12.jpg'],
    ['Beras Organik 5kg', 'Beras', 95000, 15, 'produk_13.jpg'],
    ['Minyak Kelapa 1L', 'Minyak', 22000, 30, 'produk_14.jpg'],
    ['Minyak Zaitun 500ml', 'Minyak', 45000, 10, 'produk_15.jpg'],
    ['Gula Aren 500g', 'Gula', 25000, 20, 'produk_16.jpg'],
    ['Gula Merah 250g', 'Gula', 15000, 35, 'produk_17.jpg'],
    ['Telur Omega-3 1kg', 'Telur', 32000, 40, 'produk_18.jpg'],
    ['Telur Bebek 1kg', 'Telur', 38000, 20, 'produk_19.jpg'],
    ['Roti Gandum', 'Roti', 18000, 12, 'produk_20.jpg'],
    ['Roti Manis', 'Roti', 16000, 18, 'produk_21.jpg'],
    ['Mie Telor 1 Dus', 'Mie', 110000, 15, 'produk_22.jpg'],
    ['Mie Goreng Instan 40pcs', 'Mie', 55000, 25, 'produk_23.jpg'],
    ['Kecap Asin 600ml', 'Kecap', 14000, 30, 'produk_24.jpg'],
    ['Saus Sambal 340g', 'Kecap', 18000, 22, 'produk_25.jpg'],
    ['Saus Tomat 340g', 'Kecap', 17000, 25, 'produk_26.jpg'],
    ['Keripik Tempe 100g', 'Snack', 10000, 40, 'produk_27.jpg'],
    ['Keripik Singkong 100g', 'Snack', 10000, 38, '1791965833_4946.jpg'],
    ['Kacang Garuda 200g', 'Snack', 15000, 30, '1791965741_2348.jpg'],
    ['Wafer Coklat 12pcs', 'Snack', 14000, 28, '1791965658_6109.jpg'],
    ['Biskuit Marie 250g', 'Snack', 13000, 35, '1791965598_1303.jpeg'],
    ['Teh Celup 25 Kantong', 'Lainnya', 12000, 50, '1791965550_8923.png'],
    ['Kopi Instan 20 Sachet', 'Lainnya', 28000, 40, '1791965475_7401.png'],
    ['Susu UHT 1L', 'Lainnya', 18000, 30, '1791965322_6130.jpg'],
    ['Yogurt Drink 5 Botol', 'Lainnya', 22000, 25, '1791516631_8993.jpg'],
    ['Sarden Kaleng 425g', 'Lainnya', 16000, 35, '1791516566_8546.webp'],
];

echo "Memulai seeding produk...\n\n";

$inserted = 0;
$skipped = 0;
$imagesUpdated = 0;

$cek = $conn->prepare('SELECT gambar FROM produk WHERE nama_produk = ?');
$ins = $conn->prepare('INSERT INTO produk (nama_produk, kategori, harga, stok, gambar) VALUES (?, ?, ?, ?, ?)');
$upd = $conn->prepare("UPDATE produk SET gambar = ? WHERE nama_produk = ? AND (gambar IS NULL OR TRIM(gambar) = '')");

foreach ($produk as $p) {
    $nama = (string)$p[0];
    $kategori = (string)$p[1];
    $harga = (int)$p[2];
    $stok = (int)$p[3];
    $gambar = ($p[4] !== null && $p[4] !== '') ? (string)$p[4] : null;

    $cek->bind_param('s', $nama);
    $cek->execute();
    $existing = $cek->get_result()->fetch_assoc();

    if ($existing) {
        if ($gambar !== null && ($existing['gambar'] === null || trim($existing['gambar']) === '')) {
            $upd->bind_param('ss', $gambar, $nama);
            $upd->execute();
            if ($upd->affected_rows > 0) {
                echo "🖼️  Gambar diperbarui: $nama ($gambar)\n";
                $imagesUpdated += $upd->affected_rows;
            }
        }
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
echo "Gambar dilengkapi: $imagesUpdated produk\n";
echo "Dilewati: $skipped produk\n";
echo "Total produk di DB: " . $total . "\n";

$cek->close();
$ins->close();
$upd->close();
$conn->close();