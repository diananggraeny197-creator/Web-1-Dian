<?php
require_once __DIR__ . '/config/koneksi.php';
$r = $conn->query('SELECT id_produk, nama_produk, gambar FROM produk ORDER BY id_produk');
while ($row = $r->fetch_assoc()) {
    echo $row['id_produk'] . '. ' . substr($row['nama_produk'], 0, 25) . ' => ' . ($row['gambar'] ?? 'NULL') . PHP_EOL;
}