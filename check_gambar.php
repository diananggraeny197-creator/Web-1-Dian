<?php
require_once __DIR__ . '/config/koneksi.php';

$r = $conn->query('SELECT id_produk, nama_produk, gambar FROM produk');
while($row = $r->fetch_assoc()) {
    echo $row['id_produk'] . ' | ' . $row['nama_produk'] . ' | ' . ($row['gambar'] ?? 'NULL') . PHP_EOL;
}
$conn->close();