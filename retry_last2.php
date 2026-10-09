<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';

$altUrls = [
    14 => 'https://images.unsplash.com/photo-1516684732162-798a0062be99?w=600&h=600&fit=crop', // same as ID 3
    15 => 'https://images.unsplash.com/photo-1608248543803-ba4f8c70ae0b?w=600&h=600&fit=crop', // same as ID 4
];

echo "Copy URL working untuk 2 produk minyak...\n\n";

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