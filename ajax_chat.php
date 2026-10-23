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
$readReceipts = isset($_GET['read_receipts']) && $_GET['read_receipts'] == '1';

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

// If requesting read receipts, return all messages with their read status
if ($readReceipts) {
    $stmt = $conn->prepare('SELECT id_pesan, dibaca FROM pesan WHERE id_pesanan = ? ORDER BY id_pesan ASC');
    $stmt->bind_param('i', $idPesanan);
    $stmt->execute();
    $result = $stmt->get_result();
    
    $read_receipts = [];
    while ($row = $result->fetch_assoc()) {
        $read_receipts[] = [
            'id_pesan' => (int)$row['id_pesan'],
            'dibaca' => (int)$row['dibaca']
        ];
    }
    echo json_encode(['read_receipts' => $read_receipts]);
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