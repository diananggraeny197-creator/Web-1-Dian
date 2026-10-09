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
    'Beras' => 'Rice',
    'Minyak' => 'Cooking_oil',
    'Gula' => 'Sugar',
    'Telur' => 'Egg',
    'Mie' => 'Noodles',
    'Kecap' => 'Soy_sauce',
    'Snack' => 'Snack',
    'Roti' => 'Bread',
    'Saus' => 'Sauce',
    'Keripik' => 'Chips',
    'Kacang' => 'Peanut',
    'Wafer' => 'Wafer',
    'Biskuit' => 'Biscuit',
    'Teh' => 'Tea',
    'Kopi' => 'Coffee',
    'Susu' => 'Milk',
    'Yogurt' => 'Yogurt',
    'Sarden' => 'Sardine',
    'Banana' => 'Banana',
    'Organik' => 'Organic_food',
    'Omega' => 'Omega-3',
    'Bebek' => 'Duck_egg',
    'Gandum' => 'Whole_wheat',
    'Manis' => 'Sweet_bread',
    'Telor' => 'Egg_noodles',
    'Goreng' => 'Fried_noodles',
    'Instan' => 'Instant_noodles',
    'Asin' => 'Salty',
    'Sambal' => 'Sambal',
    'Tomat' => 'Tomato',
    'Tempe' => 'Tempeh',
    'Singkong' => 'Cassava',
    'Garuda' => 'Peanut',
    'Coklat' => 'Chocolate',
    'Marie' => 'Marie_biscuit',
    'Celup' => 'Tea_bag',
    'Sachet' => 'Sachet',
    'UHT' => 'UHT_milk',
    'Drink' => 'Drink',
    'Kaleng' => 'Canned_food',
    'Premium' => 'Premium',
    'Medium' => 'Medium',
    'Super' => 'Super',
    'Aren' => 'Palm_sugar',
    'Merah' => 'Brown_sugar',
    'Kelapa' => 'Coconut_oil',
    'Zaitun' => 'Olive_oil',
];

$success = 0;
$failed = 0;

foreach ($products as $product) {
    $id = $product['id_produk'];
    $nama = $product['nama_produk'];
    
    $keyword = 'Food';
    foreach ($keywordMap as $indo => $eng) {
        if (stripos($nama, $indo) !== false) {
            $keyword = $eng;
            break;
        }
    }
    
    $searchUrl = "https://commons.wikimedia.org/w/api.php?action=query&list=search&srsearch=" . urlencode($keyword) . "&srlimit=1&format=json";
    
    echo "🔍 ID $id: $nama [$keyword] ... ";
    
    $searchResult = @file_get_contents($searchUrl, false, $context);
    
    if ($searchResult === false) {
        echo "❌ Gagal search API\n";
        $failed++;
        continue;
    }
    
    $data = json_decode($searchResult, true);
    
    if (empty($data['query']['search'])) {
        echo "❌ Tidak ada hasil\n";
        $failed++;
        continue;
    }
    
    $pageTitle = $data['query']['search'][0]['title'];
    $imageUrl = "https://commons.wikimedia.org/w/api.php?action=query&titles=" . urlencode($pageTitle) . "&prop=imageinfo&iiprop=url&iiurlwidth=600&format=json";
    
    $imageResult = @file_get_contents($imageUrl, false, $context);
    
    if ($imageResult === false) {
        echo "❌ Gagal get image URL\n";
        $failed++;
        continue;
    }
    
    $imgData = json_decode($imageResult, true);
    $pages = $imgData['query']['pages'] ?? [];
    $imageUrlFinal = null;
    
    foreach ($pages as $page) {
        if (isset($page['imageinfo'][0]['thumburl'])) {
            $imageUrlFinal = $page['imageinfo'][0]['thumburl'];
            break;
        } elseif (isset($page['imageinfo'][0]['url'])) {
            $imageUrlFinal = $page['imageinfo'][0]['url'];
            break;
        }
    }
    
    if (!$imageUrlFinal) {
        echo "❌ Tidak ada URL gambar\n";
        $failed++;
        continue;
    }
    
    $filename = 'produk_' . $id . '.jpg';
    $filepath = $uploadDir . $filename;
    
    $imageData = @file_get_contents($imageUrlFinal, false, $context);
    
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
    
    usleep(500000);
}

echo "\n==========================\n";
echo "Selesai!\n";
echo "Berhasil: $success produk\n";
echo "Gagal: $failed produk\n";

$conn->close();