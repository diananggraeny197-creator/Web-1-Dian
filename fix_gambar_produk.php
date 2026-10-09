<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';

if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
    echo "Direktori dibuat: $uploadDir\n";
}

$r = $conn->query('SELECT id_produk, nama_produk FROM produk ORDER BY id_produk');

echo "Memulai download dan update gambar produk...\n\n";

$success = 0;
$failed = 0;

while ($row = $r->fetch_assoc()) {
    $id = $row['id_produk'];
    $nama = $row['nama_produk'];
    
    $filename = 'produk_' . $id . '.png';
    $filepath = $uploadDir . $filename;
    $url = 'https://placehold.co/600x600/png?text=' . urlencode($nama);
    
    $context = stream_context_create([
        'http' => [
            'timeout' => 15,
            'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
            'follow_location' => 1,
            'max_redirects' => 5,
        ],
        'ssl' => [
            'verify_peer' => false,
            'verify_peer_name' => false,
        ]
    ]);
    
    $imageData = @file_get_contents($url, false, $context);
    
    if ($imageData !== false && strlen($imageData) > 100) {
        if (file_put_contents($filepath, $imageData)) {
            $sql = "UPDATE produk SET gambar = ? WHERE id_produk = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('si', $filename, $id);
            $stmt->execute();
            $stmt->close();
            
            echo "✅  ID $id: $nama -> $filename\n";
            $success++;
        } else {
            echo "❌  ID $id: $nama - Gagal simpan file\n";
            $failed++;
        }
    } else {
        echo "❌  ID $id: $nama - Gagal download (ukuran: " . strlen($imageData) . " bytes)\n";
        $failed++;
    }
    
    usleep(100000);
}

echo "\n==========================\n";
echo "Selesai!\n";
echo "Berhasil: $success produk\n";
echo "Gagal: $failed produk\n";

$conn->close();