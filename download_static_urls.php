<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$produkImages = [
    1  => 'https://images.unsplash.com/photo-1586201375761-83865001e31c?w=600&h=600&fit=crop',
    2  => 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=600&h=600&fit=crop',
    3  => 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop',
    4  => 'https://images.unsplash.com/photo-1508563496428-7b60b8f2e453?w=600&h=600&fit=crop',
    5  => 'https://images.unsplash.com/photo-1559181567-c3190ca9959b?w=600&h=600&fit=crop',
    6  => 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?w=600&h=600&fit=crop',
    7  => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=600&h=600&fit=crop',
    8  => 'https://images.unsplash.com/photo-1600333372731-7b5b8b5b6a2a?w=600&h=600&fit=crop',
    9  => 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?w=600&h=600&fit=crop',
    10 => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&h=600&fit=crop',
    11 => 'https://images.unsplash.com/photo-1586985289071-0c9b6b8e4f4e?w=600&h=600&fit=crop',
    12 => 'https://images.unsplash.com/photo-1536304993881-ff6e9eefa2a6?w=600&h=600&fit=crop',
    13 => 'https://images.unsplash.com/photo-1618897996318-5a901fa6ca71?w=600&h=600&fit=crop',
    14 => 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop',
    15 => 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop',
    16 => 'https://images.unsplash.com/photo-1559181567-c3190ca9959b?w=600&h=600&fit=crop',
    17 => 'https://images.unsplash.com/photo-1559181567-c3190ca9959b?w=600&h=600&fit=crop',
    18 => 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?w=600&h=600&fit=crop',
    19 => 'https://images.unsplash.com/photo-1582722872445-44dc5f7e3c8f?w=600&h=600&fit=crop',
    20 => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&h=600&fit=crop',
    21 => 'https://images.unsplash.com/photo-1509440159596-0249088772ff?w=600&h=600&fit=crop',
    22 => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=600&h=600&fit=crop',
    23 => 'https://images.unsplash.com/photo-1569718212165-3a8278d5f624?w=600&h=600&fit=crop',
    24 => 'https://images.unsplash.com/photo-1600333372731-7b5b8b5b6a2a?w=600&h=600&fit=crop',
    25 => 'https://images.unsplash.com/photo-1581833971358-2c8b550f87b3?w=600&h=600&fit=crop',
    26 => 'https://images.unsplash.com/photo-1581833971358-2c8b550f87b3?w=600&h=600&fit=crop',
    27 => 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?w=600&h=600&fit=crop',
    28 => 'https://images.unsplash.com/photo-1566478989037-eec170784d0b?w=600&h=600&fit=crop',
    29 => 'https://images.unsplash.com/photo-1599487488170-d11ec9c172f0?w=600&h=600&fit=crop',
    30 => 'https://images.unsplash.com/photo-1586985289071-0c9b6b8e4f4e?w=600&h=600&fit=crop',
    31 => 'https://images.unsplash.com/photo-1586985289071-0c9b6b8e4f4e?w=600&h=600&fit=crop',
    32 => 'https://images.unsplash.com/photo-1556881286-0e6fba03d0c1?w=600&h=600&fit=crop',
    33 => 'https://images.unsplash.com/photo-1495474472287-4d71bcdd2085?w=600&h=600&fit=crop',
    34 => 'https://images.unsplash.com/photo-1550583724-b2692b85b150?w=600&h=600&fit=crop',
    35 => 'https://images.unsplash.com/photo-1488477181946-6428a0291777?w=600&h=600&fit=crop',
    36 => 'https://images.unsplash.com/photo-1603133872878-684f208fb84b?w=600&h=600&fit=crop',
];

echo "Memulai download " . count($produkImages) . " gambar dari Unsplash CDN...\n\n";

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

foreach ($produkImages as $id => $url) {
    $filename = 'produk_' . $id . '.jpg';
    $filepath = $uploadDir . $filename;
    
    echo "📥 ID $id ... ";
    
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
    
    usleep(300000);
}

echo "\n==========================\n";
echo "Selesai!\n";
echo "Berhasil: $success produk\n";
echo "Gagal: $failed produk\n";

$conn->close();