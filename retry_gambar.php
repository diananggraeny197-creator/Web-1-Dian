<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';

$retryImages = [
    3  => ['Minyak Goreng 1L', 'https://images.unsplash.com/photo-1508563496428-7b60b8f2e453?w=600&h=600&fit=crop'],
    4  => ['Minyak Goreng 2L', 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop'],
    8  => ['Kecap Manis 600ml', 'https://images.unsplash.com/photo-1608848461950-0fe51dfc41cb?w=600&h=600&fit=crop'],
    11 => ['Banana Milk Bites', 'https://images.unsplash.com/photo-1586985289071-0c9b6b8e4f4e?w=600&h=600&fit=crop'],
    14 => ['Minyak Kelapa 1L', 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop'],
    15 => ['Minyak Zaitun 500ml', 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop'],
    24 => ['Kecap Asin 600ml', 'https://images.unsplash.com/photo-1608848461950-0fe51dfc41cb?w=600&h=600&fit=crop'],
    30 => ['Wafer Coklat 12pcs', 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?w=600&h=600&fit=crop'],
    31 => ['Biskuit Marie 250g', 'https://images.unsplash.com/photo-1606313564200-e75d5e30476c?w=600&h=600&fit=crop'],
    32 => ['Teh Celup 25 Kantong', 'https://images.unsplash.com/photo-1556881286-0e6fba03d0c1?w=600&h=600&fit=crop'],
];

echo "Retry download untuk produk yang gagal...\n\n";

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

foreach ($retryImages as $id => [$nama, $url]) {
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
    
    usleep(300000);
}

echo "\n==========================\n";
echo "Retry selesai!\n";
echo "Berhasil: $success produk\n";
echo "Gagal: $failed produk\n";

$conn->close();