<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';
if (!is_dir($uploadDir)) {
    mkdir($uploadDir, 0755, true);
}

$sql = "SELECT id_produk, nama_produk FROM produk ORDER BY id_produk";
$result = $conn->query($sql);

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
    ],
    'ssl' => [
        'verify_peer' => false,
        'verify_peer_name' => false,
    ]
]);

$keywordMap = [
    'Beras' => 'rice',
    'Minyak' => 'cooking oil',
    'Gula' => 'sugar',
    'Telur' => 'eggs',
    'Mie' => 'noodles',
    'Kecap' => 'soy sauce',
    'Snack' => 'snacks',
    'Roti' => 'bread',
    'Saus' => 'sauce',
    'Keripik' => 'chips',
    'Kacang' => 'peanuts',
    'Wafer' => 'wafer',
    'Biskuit' => 'biscuit',
    'Teh' => 'tea',
    'Kopi' => 'coffee',
    'Susu' => 'milk',
    'Yogurt' => 'yogurt',
    'Sarden' => 'sardines',
    'Banana' => 'banana',
    'Organik' => 'organic',
    'Omega' => 'omega',
    'Bebek' => 'duck',
    'Gandum' => 'whole wheat',
    'Manis' => 'sweet',
    'Telor' => 'egg noodles',
    'Goreng' => 'fried',
    'Instan' => 'instant',
    'Asin' => 'salty',
    'Sambal' => 'chili sauce',
    'Tomat' => 'tomato',
    'Tempe' => 'tempeh',
    'Singkong' => 'cassava',
    'Garuda' => 'peanuts',
    'Coklat' => 'chocolate',
    'Marie' => 'marie biscuit',
    'Celup' => 'tea bags',
    'Sachet' => 'sachet',
    'UHT' => 'milk',
    'Drink' => 'drink',
    'Kaleng' => 'canned',
    'Premium' => 'premium',
    'Medium' => 'medium',
    'Super' => 'super',
    'Aren' => 'palm sugar',
    'Merah' => 'brown sugar',
    'Kelapa' => 'coconut',
    'Zaitun' => 'olive oil',
];

$success = 0;
$failed = 0;

foreach ($products as $product) {
    $id = $product['id_produk'];
    $nama = $product['nama_produk'];
    
    $keyword = $nama;
    foreach ($keywordMap as $indo => $eng) {
        if (stripos($nama, $indo) !== false) {
            $keyword = $eng;
            break;
        }
    }
    
    $keyword = urlencode($keyword);
    $url = "https://source.unsplash.com/random/600x600/?$keyword";
    
    echo "🔍 ID $id: $nama ($keyword) ... ";
    
    $filename = 'produk_' . $id . '.jpg';
    $filepath = $uploadDir . $filename;
    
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
    
    usleep(800000);
}

echo "\n==========================\n";
echo "Selesai!\n";
echo "Berhasil: $success produk\n";
echo "Gagal: $failed produk\n";

$conn->close();