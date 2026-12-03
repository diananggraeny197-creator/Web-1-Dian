<?php
require_once 'auth_check.php';
require_once '../config/koneksi.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: produk.php');
    exit;
}

require_valid_csrf_token();

$id = (int)($_POST['id_produk'] ?? 0);

$stmt = $conn->prepare('SELECT gambar FROM produk WHERE id_produk = ?');
$stmt->bind_param('i', $id);
$stmt->execute();
$produk = $stmt->get_result()->fetch_assoc();

if ($produk) {
    $stmt = $conn->prepare('DELETE FROM produk WHERE id_produk = ?');
    $stmt->bind_param('i', $id);
    $stmt->execute();

    if ($produk['gambar'] && is_file(__DIR__ . '/../uploads/produk/' . basename($produk['gambar']))) {
        unlink(__DIR__ . '/../uploads/produk/' . basename($produk['gambar']));
    }
}

header('Location: produk.php?info=Produk dihapus.');
exit;