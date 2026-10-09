<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';

$url = 'https://images.unsplash.com/photo-1608848461950-0fe51dfc41cb?w=600&h=600&fit=crop';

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

$imageData = @file_get_contents($url, false, $context);

if ($imageData !== false && strlen($imageData) > 5000) {
    $filename = 'produk_15.jpg';
    $filepath = $uploadDir . $filename;
    if (file_put_contents($filepath, $imageData)) {
        $sql = "UPDATE produk SET gambar = ? WHERE id_produk = ?";
        $stmt = $conn->prepare($sql);
        $id = 15;
        $stmt->bind_param('si', $filename, $id);
        $stmt->execute();
        $stmt->close();
        echo "✅  ID 15: Minyak Zaitun 500ml -> $filename (" . number_format(strlen($imageData)/1024, 1) . " KB)\n";
    } else {
        echo "❌  Gagal simpan file\n";
    }
} else {
    echo "❌  Gagal download (ukuran: " . strlen($imageData) . " bytes)\n";
}

$conn->close();