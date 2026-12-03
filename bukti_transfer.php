<?php
require_once __DIR__ . '/config/koneksi.php';

$idPesanan = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$idPelanggan = (int)($_SESSION['id_pelanggan'] ?? 0);
$isAdmin = isset($_SESSION['id_admin']);

if (!$idPesanan || $idPesanan <= 0 || (!$isAdmin && $idPelanggan <= 0)) {
    http_response_code(404);
    exit('Bukti tidak ditemukan.');
}

if ($isAdmin) {
    $stmt = $conn->prepare('SELECT bukti_transfer FROM pesanan WHERE id_pesanan = ?');
    $stmt->bind_param('i', $idPesanan);
} else {
    $stmt = $conn->prepare('SELECT bukti_transfer FROM pesanan WHERE id_pesanan = ? AND id_pelanggan = ?');
    $stmt->bind_param('ii', $idPesanan, $idPelanggan);
}
$stmt->execute();
$order = $stmt->get_result()->fetch_assoc();

if (
    !$order ||
    !is_string($order['bukti_transfer']) ||
    !preg_match('/\A(?:[a-f0-9]{32}|\d+_[a-f0-9]{12}|\d+_\d+)\.(?:jpg|jpeg|png)\z/', $order['bukti_transfer'])
) {
    http_response_code(404);
    exit('Bukti tidak ditemukan.');
}

$filePath = __DIR__ . '/uploads/bukti/' . basename($order['bukti_transfer']);
if (!is_file($filePath)) {
    http_response_code(404);
    exit('Bukti tidak ditemukan.');
}

$extension = strtolower(pathinfo($filePath, PATHINFO_EXTENSION));
$contentTypes = ['jpg' => 'image/jpeg', 'jpeg' => 'image/jpeg', 'png' => 'image/png'];
header('Content-Type: ' . $contentTypes[$extension]);
header('Content-Disposition: inline; filename="bukti-' . $idPesanan . '.' . $extension . '"');
header('Content-Length: ' . filesize($filePath));
header('X-Content-Type-Options: nosniff');
header('Cache-Control: private, no-store, max-age=0');
readfile($filePath);
