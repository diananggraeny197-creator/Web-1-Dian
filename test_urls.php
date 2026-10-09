<?php
require_once __DIR__ . '/config/koneksi.php';

$uploadDir = __DIR__ . '/uploads/produk/';

$retryImages = [
    15 => ['Minyak Zaitun 500ml', 'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop&auto=format&q=80'],
];

echo "Trying a different URL pattern for Minyak Zaitun...\n\n";

// Let's try a completely different photo ID for olive oil
$urls = [
    'https://images.unsplash.com/photo-1608848461950-0fe51dfc41cb?w=600&h=600&fit=crop',
    'https://images.unsplash.com/photo-1508563496428-7b60b8f2e453?w=600&h=600&fit=crop',
    'https://images.unsplash.com/photo-1474979266404-7eaacb587c3f?w=600&h=600&fit=crop',
];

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

foreach ($urls as $url) {
    echo "Trying: $url\n";
    $imageData = @file_get_contents($url, false, $context);
    echo "  Size: " . strlen($imageData) . " bytes\n";
    if ($imageData !== false && strlen($imageData) > 5000) {
        $filename = 'produk_15.jpg';
        $filepath = $uploadDir . $filename;
        if (file_put_contents($filepath, $imageData)) {
            $sql = "UPDATE produk SET gambar = ? WHERE id_produk = ?";
            $stmt = $conn->prepare($sql);
            $stmt->bind_param('si', $filename, 15);
            $stmt->execute();
            $stmt->close();
            echo "✅  SUCCESS!\n";
            break;
        }
    }
    usleep(500000);
}

$conn->close();