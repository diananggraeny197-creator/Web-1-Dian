<?php
require_once 'config/koneksi.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');

$idPelanggan = isset($_SESSION['id_pelanggan']) ? (int)$_SESSION['id_pelanggan'] : 0;
$idAdmin = isset($_SESSION['id_admin']) ? (int)$_SESSION['id_admin'] : 0;

if ($idPelanggan === 0 && $idAdmin === 0) {
    echo json_encode(['messages' => []]);
    exit;
}

$idPesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;
$lastId = isset($_GET['last']) ? (int)$_GET['last'] : 0;
$readReceipts = isset($_GET['read_receipts']) && $_GET['read_receipts'] == '1';
$markRead = $_SERVER['REQUEST_METHOD'] === 'POST'
    && isset($_POST['mark_read'])
    && $_POST['mark_read'] === '1';
if ($markRead) {
    require_valid_csrf_token();
}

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

if (isset($_GET['unread_count']) && $_GET['unread_count'] === '1') {
    $pengirimLawan = $idPelanggan > 0 ? 'admin' : 'pelanggan';
    $stmtUnread = $conn->prepare('SELECT COUNT(*) AS total FROM pesan WHERE id_pesanan = ? AND pengirim = ? AND dibaca = 0');
    $stmtUnread->bind_param('is', $idPesanan, $pengirimLawan);
    $stmtUnread->execute();
    $unreadCount = (int)$stmtUnread->get_result()->fetch_assoc()['total'];

    echo json_encode(['unread_count' => $unreadCount]);
    exit;
}

// Tandai semua pesan dari lawan bicara sebagai sudah dibaca. Dipanggil
// otomatis oleh AJAX saat admin/pelanggan membuka room chat.
if ($markRead) {
    $pengirimLawan = $idPelanggan > 0 ? 'admin' : 'pelanggan';
    $stmtRead = $conn->prepare('UPDATE pesan SET dibaca = 1 WHERE id_pesanan = ? AND pengirim = ? AND dibaca = 0');
    $stmtRead->bind_param('is', $idPesanan, $pengirimLawan);
    $stmtRead->execute();

    header('Content-Type: application/json; charset=utf-8');
    echo json_encode([
        'status' => 'success',
        'marked' => (int)$stmtRead->affected_rows
    ]);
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

$stmt = $conn->prepare('SELECT id_pesan, pengirim, isi, dibaca, created_at FROM pesan WHERE id_pesanan = ? AND id_pesan > ? ORDER BY id_pesan ASC');
$stmt->bind_param('ii', $idPesanan, $lastId);
$stmt->execute();
$result = $stmt->get_result();

$messages = [];
while ($row = $result->fetch_assoc()) {
    $messages[] = $row;
}

$pengirimSendiri = $idPelanggan > 0 ? 'pelanggan' : 'admin';
$pengirimLawan = $idPelanggan > 0 ? 'admin' : 'pelanggan';

// Room chat sedang dibuka oleh penerima, jadi pesan dari lawan bicara
// otomatis ditandai sudah dibaca (read receipt).
if (count($messages) > 0) {
    $stmtRead = $conn->prepare('UPDATE pesan SET dibaca = 1 WHERE id_pesanan = ? AND pengirim = ? AND dibaca = 0');
    $stmtRead->bind_param('is', $idPesanan, $pengirimLawan);
    $stmtRead->execute();
}

// Kirim status baca pesan milik pengirim agar centang bisa berubah
// menjadi centang dua secara real-time tanpa refresh.
$stmtReceipt = $conn->prepare('SELECT id_pesan, dibaca FROM pesan WHERE id_pesanan = ? AND pengirim = ? ORDER BY id_pesan ASC');
$stmtReceipt->bind_param('is', $idPesanan, $pengirimSendiri);
$stmtReceipt->execute();
$resultReceipt = $stmtReceipt->get_result();

$read_receipts = [];
while ($row = $resultReceipt->fetch_assoc()) {
    $read_receipts[] = [
        'id_pesan' => (int)$row['id_pesan'],
        'dibaca' => (int)$row['dibaca']
    ];
}

echo json_encode([
    'messages' => $messages,
    'read_receipts' => $read_receipts
]);