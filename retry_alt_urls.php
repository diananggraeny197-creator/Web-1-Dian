<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';

$altUrls = [
    3  => 'https://images.unsplash.com/photo-1516684732162-798a0062be99?w=600&h=600&fit=crop', // cooking oil
    4  => 'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?w=600&h=600&fit=crop', // cooking oil bottle
    8  => 'https://images.unsplash.com/photo-1581833971358-2c8b550f87b3?w=600&h=600&fit=crop', // soy sauce
    11 => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&h=600&fit=crop', // bread/banana
    14 => 'https://images.unsplash.com/photo-1508563496428-7b60b8f2e453?w=600&h=600&fit=crop', // coconut oil
    15 => 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop', // olive oil
    24 => 'https://images.unsplash.com/photo-1581833971358-2c8b550f87b3?w=600&h=600&fit=crop', // soy sauce salty
    30 => 'https://images.unsplash.com/photo-1565958011703-44f9829ba187?w=600&h=600&fit=crop', // chocolate wafer
    31 => 'https://images.unsplash.com/photo-1586985289687-2f6b2a5c0c5b?w=600&h=600&fit=crop', // biscuit
    32 => 'https://images.unsplash.com/photo-1544787219-7f47ccb76574?w=600&h=600&fit=crop', // tea
];

echo "Coba URL alternatif untuk " . count($altUrls) . " produk...\n\n";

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

$success = 0;
$failed = 0;

foreach ($altUrls as $id => $url) {
    $filename = 'produk_' . $id . '.jpg';
    $filepath = $uploadDir . $filename;
    
    echo "🔄 ID $id ... ";
    
    $imageData = @file_get_contents($url, false, $context);
    
    if ($imageData !== false && strlen($imageData) > 5000) {
        if (file_put_contents($filepath, $imageData)) {
            $stmt = $conn->prepare("UPDATE produk SET gambar = ? WHERE id_produk = ?");
            $stmt->bind_param('si', $filename, $id);
            $stmt->execute();
            $stmt->close();
            
            echo "✅ " . number_format(strlen($imageData)/1024, 1) . " KB\n";
            $success++;
        } else {
            echo "❌ Gagal simpan file\n";
            $failed++;
        }
    } else {
        echo "❌ Gagal download (ukuran: " . strlen($imageData) . " bytes)\n";
        $failed++;
    }
    
    usleep(500000);
}

echo "\nSelesai: $success berhasil, $failed gagal\n";
$conn->close();