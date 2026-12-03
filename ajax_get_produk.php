<?php
require_once 'config/koneksi.php';

header('Content-Type: application/json');

$id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($id <= 0) {
    echo json_encode(['success' => false, 'message' => 'ID tidak valid']);
    exit;
}

$stmt = $conn->prepare('SELECT * FROM produk WHERE id_produk = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$result = $stmt->get_result();

if ($row = $result->fetch_assoc()) {
    $gambarExists = $row['gambar'] && is_file(__DIR__ . '/uploads/produk/' . basename($row['gambar']));
    echo json_encode([
        'success' => true,
        'data' => [
            'id_produk' => (int)$row['id_produk'],
            'nama_produk' => htmlspecialchars($row['nama_produk']),
            'kategori' => htmlspecialchars($row['kategori']),
            'harga' => (int)$row['harga'],
            'harga_format' => 'Rp ' . number_format($row['harga'], 0, ',', '.'),
            'stok' => (int)$row['stok'],
            'satuan' => htmlspecialchars($row['satuan'] ?? 'pcs'),
            'deskripsi' => htmlspecialchars($row['deskripsi'] ?? ''),
            'gambar' => htmlspecialchars($row['gambar'] ?? ''),
            'gambar_exists' => $gambarExists
        ]
    ]);
} else {
    echo json_encode(['success' => false, 'message' => 'Produk tidak ditemukan']);
}