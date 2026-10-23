<?php
require_once 'config/koneksi.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

$idPelanggan = isset($_SESSION['id_pelanggan']) ? (int)$_SESSION['id_pelanggan'] : 0;
$idAdmin = isset($_SESSION['id_admin']) ? (int)$_SESSION['id_admin'] : 0;

$notifications = [];
$unreadCount = 0;

if ($idPelanggan > 0) {
    $stmt = $conn->prepare('
        SELECT 
            p.id_pesanan,
            p.status_pesanan,
            p.tanggal,
            COALESCE((
                SELECT COUNT(*) FROM pesan 
                WHERE id_pesanan = p.id_pesanan 
                AND pengirim = "admin" 
                AND dibaca = 0
            ), 0) as unread_messages
        FROM pesanan p
        WHERE p.id_pelanggan = ?
        ORDER BY p.id_pesanan DESC
        LIMIT 20
    ');
    $stmt->bind_param('i', $idPelanggan);
    $stmt->execute();
    $result = $stmt->get_result();

    $lastStatusKey = 'last_status_' . $idPelanggan;
    $lastMsgKey = 'last_msg_count_' . $idPelanggan;

    $lastStatuses = isset($_SESSION[$lastStatusKey]) ? $_SESSION[$lastStatusKey] : [];
    $lastMsgCounts = isset($_SESSION[$lastMsgKey]) ? $_SESSION[$lastMsgKey] : [];

    $newLastStatuses = [];
    $newLastMsgCounts = [];

    while ($row = $result->fetch_assoc()) {
        $idPesanan = $row['id_pesanan'];
        $hasNewMessage = $row['unread_messages'] > 0;
        $statusChanged = false;

        if (isset($lastStatuses[$idPesanan]) && $lastStatuses[$idPesanan] !== $row['status_pesanan']) {
            $statusChanged = true;
        }

        $lastMsgCount = $lastMsgCounts[$idPesanan] ?? 0;
        $hasNewMessageSinceLastCheck = $row['unread_messages'] > $lastMsgCount;

        if ($statusChanged || $hasNewMessageSinceLastCheck) {
            $notifications[] = [
                'id_pesanan' => $idPesanan,
                'status_pesanan' => $row['status_pesanan'],
                'tanggal' => $row['tanggal'],
                'unread_messages' => $row['unread_messages'],
                'type' => $statusChanged ? 'status_change' : 'new_message',
                'message' => $statusChanged
                    ? "Status pesanan #$idPesanan berubah menjadi: {$row['status_pesanan']}"
                    : "Pesan baru dari admin di pesanan #$idPesanan"
            ];
            $unreadCount++;
        }

        $newLastStatuses[$idPesanan] = $row['status_pesanan'];
        $newLastMsgCounts[$idPesanan] = $row['unread_messages'];
    }

    $_SESSION[$lastStatusKey] = $newLastStatuses;
    $_SESSION[$lastMsgKey] = $newLastMsgCounts;
}

if ($idAdmin > 0) {
    $stmt = $conn->prepare('
        SELECT 
            p.id_pesanan,
            p.status_pesanan,
            p.tanggal,
            pel.nama as pelanggan_nama,
            COALESCE((
                SELECT COUNT(*) FROM pesan 
                WHERE id_pesanan = p.id_pesanan 
                AND pengirim = "pelanggan" 
                AND dibaca = 0
            ), 0) as unread_messages
        FROM pesanan p
        JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
        WHERE p.status_pesanan NOT IN ("Selesai", "Dibatalkan")
        ORDER BY p.id_pesanan DESC
        LIMIT 30
    ');
    $stmt->execute();
    $result = $stmt->get_result();

    $lastMsgKey = 'admin_last_msg_count';
    $lastMsgCounts = isset($_SESSION[$lastMsgKey]) ? $_SESSION[$lastMsgKey] : [];
    $newLastMsgCounts = [];

    while ($row = $result->fetch_assoc()) {
        $idPesanan = $row['id_pesanan'];
        $lastMsgCount = $lastMsgCounts[$idPesanan] ?? 0;
        $hasNewMessage = $row['unread_messages'] > $lastMsgCount;

        if ($hasNewMessage) {
            $notifications[] = [
                'id_pesanan' => $idPesanan,
                'status_pesanan' => $row['status_pesanan'],
                'tanggal' => $row['tanggal'],
                'pelanggan_nama' => $row['pelanggan_nama'],
                'unread_messages' => $row['unread_messages'],
                'type' => 'new_message',
                'message' => "Pesan baru dari {$row['pelanggan_nama']} (Pesanan #$idPesanan)"
            ];
            $unreadCount++;
        }

        $newLastMsgCounts[$idPesanan] = $row['unread_messages'];
    }

    $_SESSION[$lastMsgKey] = $newLastMsgCounts;
}

echo json_encode([
    'notifications' => $notifications,
    'unread_count' => $unreadCount,
    'is_admin' => $idAdmin > 0,
    'is_customer' => $idPelanggan > 0,
    'user_id' => $idPelanggan > 0 ? $idPelanggan : $idAdmin
]);