<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';

$altUrls = [
    14 => 'https://images.unsplash.com/photo-1508563496428-7b60b8f2e453?w=600&h=600&fit=crop',
    15 => 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop&auto=format&q=80',
    31 => 'https://images.unsplash.com/photo-1558961363-fa8fdf82db35?w=600&h=600&fit=crop',
];

echo "Final retry untuk 3 produk...\n\n";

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