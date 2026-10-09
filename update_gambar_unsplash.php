<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$produkImages = [
    1  => ['Beras Premium 5kg', 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=600&h=600&fit=crop'],
    2  => ['Beras Medium 5kg', 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=600&h=600&fit=crop'],
    3  => ['Minyak Goreng 1L', 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop'],
    4  => ['Minyak Goreng 2L', 'https://images.unsplash.com/photo-1508563496428-7b60b8f2e453?w=600&h=600&fit=crop'],
    5  => ['Gula Pasir 1kg', 'https://images.unsplash.com/photo-1559181567-c3190ca9959b?w=600&h=600&fit=crop'],
    6  => ['Telur Ayam 1kg', 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?w=600&h=600&fit=crop'],
    7  => ['Mie Instan 1 Dus', 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=600&h=600&fit=crop'],
    8  => ['Kecap Manis 600ml', 'https://images.unsplash.com/photo-1600333372731-7b5b8b5b6a2a?w=600&h=600&fit=crop'],
    9  => ['Snack Keripik 200g', 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?w=600&h=600&fit=crop'],
    10 => ['Roti Tawar', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&h=600&fit=crop'],
    11 => ['Banana Milk Bites', 'https://images.unsplash.com/photo-1586985289071-0c9b6b8e4f4e?w=600&h=600&fit=crop'],
    12 => ['Beras Super 5kg', 'https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?w=600&h=600&fit=crop'],
    13 => ['Beras Organik 5kg', 'https://images.unsplash.com/photo-1618897996318-5a901fa6ca71?w=600&h=600&fit=crop'],
    14 => ['Minyak Kelapa 1L', 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop'],
    15 => ['Minyak Zaitun 500ml', 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop'],
    16 => ['Gula Aren 500g', 'https://images.unsplash.com/photo-1559181567-c3190ca9959b?w=600&h=600&fit=crop'],
    17 => ['Gula Merah 250g', 'https://images.unsplash.com/photo-1559181567-c3190ca9959b?w=600&h=600&fit=crop'],
    18 => ['Telur Omega-3 1kg', 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?w=600&h=600&fit=crop'],
    19 => ['Telur Bebek 1kg', 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?w=600&h=600&fit=crop'],
    20 => ['Roti Gandum', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&h=600&fit=crop'],
    21 => ['Roti Manis', 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&h=600&fit=crop'],
    22 => ['Mie Telor 1 Dus', 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=600&h=600&fit=crop'],
    23 => ['Mie Goreng Instan 40pcs', 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=600&h=600&fit=crop'],
    24 => ['Kecap Asin 600ml', 'https://images.unsplash.com/photo-1600333372731-7b5b8b5b6a2a?w=600&h=600&fit=crop'],
    25 => ['Saus Sambal 340g', 'https://images.unsplash.com/photo-1581833971358-2c8b550f87b3?w=600&h=600&fit=crop'],
    26 => ['Saus Tomat 340g', 'https://images.unsplash.com/photo-1581833971358-2c8b550f87b3?w=600&h=600&fit=crop'],
    27 => ['Keripik Tempe 100g', 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?w=600&h=600&fit=crop'],
    28 => ['Keripik Singkong 100g', 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?w=600&h=600&fit=crop'],
    29 => ['Kacang Garuda 200g', 'https://images.unsplash.com/photo-1599487488170-d11ec9c172f0?w=600&h=600&fit=crop'],
    30 => ['Wafer Coklat 12pcs', 'https://images.unsplash.com/photo-1586985289071-0c9b6b8e4f4e?w=600&h=600&fit=crop'],
    31 => ['Biskuit Marie 250g', 'https://images.unsplash.com/photo-1586985289071-0c9b6b8e4f4e?w=600&h=600&fit=crop'],
    32 => ['Teh Celup 25 Kantong', 'https://images.unsplash.com/photo-1556881286-0e6fba03d0c1?w=600&h=600&fit=crop'],
    33 => ['Kopi Instan 20 Sachet', 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=600&h=600&fit=crop'],
    34 => ['Susu UHT 1L', 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=600&h=600&fit=crop'],
    35 => ['Yogurt Drink 5 Botol', 'https://images.unsplash.com/photo-1488477181946-6428a0291777?w=600&h=600&fit=crop'],
    36 => ['Sarden Kaleng 425g', 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=600&h=600&fit=crop'],
];

echo "Memulai download gambar dari Unsplash...\n\n";

$success = 0;
$failed = 0;

$context = stream_context_create([
    'http' => [
        'timeout' => 30,
        'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        'follow_location' => 1,
        'max_redirects' => 10,
    ],
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
    ]
]);

foreach ($produkImages as $id => [$nama, $url]) {
    $filename = 'produk_' . $id . '.jpg';
    $filepath = $uploadDir . $filename;
    
    $imageData = @file_get_contents($url, false, $context);
    
    if ($imageData !== false && strlen($imageData) > 5000) {
        if (file_put_contents($filepath, $imageData)) {
            $sql = "UPDATE produk SET gambar = ? WHERE id_produk = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('si', $filename, $id);
            $stmt->execute();
            $stmt->close();
            
            echo "✅  ID $id: $nama -> $filename (" . number_format(strlen($imageData)/1024, 1) . " KB)\n";
            $success++;
        } else {
            echo "❌  ID $id: $nama - Gagal simpan file\n";
            $failed++;
        }
    } else {
        echo "❌  ID $id: $nama - Gagal download (ukuran: " . strlen($imageData) . " bytes)\n";
        $failed++;
    }
    
    usleep(200000);
}

echo "\n==========================\n";
echo "Selesai!\n";
echo "Berhasil: $success produk\n";
echo "Gagal: $failed produk\n";

$conn->close();