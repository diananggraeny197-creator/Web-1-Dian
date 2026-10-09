<?php
require_once 'config/koneksi.php';

header('Content-Type: application/json');

$idPelanggan = isset($_SESSION['id_pelanggan']) ? (int)$_SESSION['id_pelanggan'] : 0;
$idAdmin = isset($_SESSION['id_admin']) ? (int)$_SESSION['id_admin'] : 0;

if ($idPelanggan === 0 && $idAdmin === 0) {
    echo json_encode(['messages' => []]);
    exit;
}

$idPesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$lastId = isset($_GET['last']) ? (int)$_GET['last'] : 0;

if ($idPesanan <= 0) {
    echo json_encode(['messages' => []]);
    exit;
}

if ($idPelanggan > 0) {
    $stmt = $conn->prepare('SELECT id_pesanan FROM pesanan WHERE id_pesanan = ? AND id_pelanggan = ?');
    $stmt->bind_param('ii', $idPesanan, $idPelanggan);
} else {
    $stmt = $conn->prepare('SELECT id_pesanan FROM pesanan WHERE id_pesanan = ?');
    $stmt->bind_param('i', $idPesanan);
}
$stmt->execute();
if ($stmt->get_result()->num_rows === 0) {
    echo json_encode(['messages' => []]);
    exit;
}

$stmt = $conn->prepare('SELECT id_pesan, pengirim, isi, dibaca, created_at FROM pesan WHERE id_pesanan = ? AND id_pesan > ? ORDER BY created_at ASC');
$stmt->bind_param('ii', $idPesanan, $lastId);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

echo json_encode(['messages' => $messages]);