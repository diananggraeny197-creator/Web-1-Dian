<?php
require_once __DIR__ . '/config/koneksi.php';

$UNSPLASH_ACCESS_KEY = 'MASUKKAN_ACCESS_KEY_ANDA_DI_SINI';

if ($UNSPLASH_ACCESS_KEY === 'MASUKKAN_ACCESS_KEY_ANDA_DI_SINI') {
    die("❌ Silakan masukkan Unsplash Access Key di baris 4\nDaftar gratis: https://unsplash.com/developers\n");
}

$uploadDir = __DIR__ . '/uploads/produk/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$sql = "SELECT id_produk, nama_produk FROM produk ORDER BY id_produk";
$result = $conn->query($sql);

if (!$result) {
    die("Query gagal: " . $conn->error);
}

$products = [];
while ($row = $result->fetch_assoc()) {
    $products[] = $row;
}

echo "Ditemukan " . count($products) . " produk\n\n";

$context = stream_context_create([
    'http' => [
        'timeout' => 30,
        'user_agent' => 'Mozilla/5.0 (Windows NT 10.0; Win64; x64) AppleWebKit/537.36',
        'follow_location' => 1,
        'max_redirects' => 10,
        'header' => "Authorization: Client-ID $UNSPLASH_ACCESS_KEY"
    ],
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
    ]
]);

$success = 0;
$failed = 0;

foreach ($products as $product) {
    $id = $product['id_produk'];
    $nama = $product['nama_produk'];
    
    $searchUrl = "https://api.unsplash.com/search/photos?query=" . urlencode($nama) . "&per_page=1&orientation=squarish";
    
    echo "🔍 Mencari: $nama ... ";
    
    $searchResult = @file_get_contents($searchUrl, false, $context);
    
    if ($searchResult === false) {
        echo "❌ Gagal request API\n";
        $failed++;
        continue;
    }
    
    $data = json_decode($searchResult, true);
    
    if (empty($data['results'])) {
        echo "❌ Tidak ada hasil\n";
        $failed++;
        continue;
    }
    
    $photoUrl = $data['results'][0]['urls']['regular'] . '&w=600&h=600&fit=crop';
    
    $filename = 'produk_' . $id . '.jpg';
    $filepath = $uploadDir . $filename;
    
    $imageData = @file_get_contents($photoUrl, false, $context);
    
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
        echo "❌ Gagal download gambar\n";
        $failed++;
    }
    
    usleep(300000);
}

echo "\n==========================\n";
echo "Selesai!\n";
echo "Berhasil: $success produk\n";
echo "Gagal: $failed produk\n";

$conn->close();