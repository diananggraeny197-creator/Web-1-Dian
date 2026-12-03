<?php
require_once 'config/koneksi.php';
require_once 'includes/wa.php';

header('Content-Type: application/json');
header('Cache-Control: no-cache, no-store, must-revalidate');

$idPelanggan = isset($_SESSION['id_pelanggan']) ? (int)$_SESSION['id_pelanggan'] : 0;
$idAdmin = isset($_SESSION['id_admin']) ? (int)$_SESSION['id_admin'] : 0;

$scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '/ajax_notifications.php';
$basePath = rtrim(dirname($scriptName), '/');

$notifications = [];
$newNotificationCount = 0;
$chatUnread = 0;
$ordersUnread = 0;
$activeOrdersCount = 0;

if ($idPelanggan > 0) {
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM pesanan WHERE id_pelanggan = ? AND status_pesanan IN ('Menunggu', 'Diproses', 'Dikirim')");
    $stmt->bind_param('i', $idPelanggan);
    $stmt->execute();
    $activeOrdersCount = (int)$stmt->get_result()->fetch_assoc()['total'];

    // Total pesan admin yang belum dibaca pelanggan.
    $stmt = $conn->prepare("SELECT COUNT(*) AS total, COUNT(DISTINCT p.id_pesanan) AS orders_total FROM pesan p JOIN pesanan o ON p.id_pesanan = o.id_pesanan WHERE p.pengirim = 'admin' AND p.dibaca = 0 AND o.id_pelanggan = ?");
    $stmt->bind_param('i', $idPelanggan);
    $stmt->execute();
    $totals = $stmt->get_result()->fetch_assoc();
    $chatUnread = (int)$totals['total'];
    $ordersUnread = (int)$totals['orders_total'];

    $stmt = $conn->prepare('
        SELECT
            p.id_pesanan,
            p.status_pesanan,
            p.tanggal,
            COALESCE((
                SELECT MAX(id_pesan) FROM pesan
                WHERE id_pesanan = p.id_pesanan AND pengirim = "admin"
            ), 0) AS last_admin_msg_id,
            COALESCE((
                SELECT COUNT(*) FROM pesan
                WHERE id_pesanan = p.id_pesanan AND pengirim = "admin" AND dibaca = 0
            ), 0) AS unread_messages
        FROM pesanan p
        WHERE p.id_pelanggan = ?
        ORDER BY p.id_pesanan DESC
        LIMIT 20
    ');
    $stmt->bind_param('i', $idPelanggan);
    $stmt->execute();
    $result = $stmt->get_result();

    $lastStatusKey = 'last_status_' . $idPelanggan;
    $lastMsgIdKey = 'last_admin_msg_id_' . $idPelanggan;

    $lastStatuses = isset($_SESSION[$lastStatusKey]) ? $_SESSION[$lastStatusKey] : [];
    $lastMsgIds = isset($_SESSION[$lastMsgIdKey]) ? $_SESSION[$lastMsgIdKey] : [];

    $newLastStatuses = [];
    $newLastMsgIds = [];

    while ($row = $result->fetch_assoc()) {
        $idPesanan = (int)$row['id_pesanan'];
        $lastAdminMsgId = (int)$row['last_admin_msg_id'];
        $unreadMessages = (int)$row['unread_messages'];

        $statusChanged = isset($lastStatuses[$idPesanan]) && $lastStatuses[$idPesanan] !== $row['status_pesanan'];
        $hasNewMessage = isset($lastMsgIds[$idPesanan])
            && $lastAdminMsgId > (int)$lastMsgIds[$idPesanan]
            && $unreadMessages > 0;

        if ($statusChanged || $hasNewMessage) {
            $type = $statusChanged ? 'status_change' : 'new_message';
            $notifications[] = [
                'id_pesanan' => $idPesanan,
                'status_pesanan' => $row['status_pesanan'],
                'tanggal' => $row['tanggal'],
                'unread_messages' => $unreadMessages,
                'type' => $type,
                'message' => $statusChanged
                    ? "Status pesanan #$idPesanan berubah menjadi: {$row['status_pesanan']}"
                    : "Pesan baru dari admin di pesanan #$idPesanan",
                'link' => $statusChanged
                    ? $basePath . '/detail_pesanan.php?id=' . $idPesanan
                    : ($appConfig['whatsapp_phone'] !== ''
                        ? build_wa_link($appConfig['whatsapp_phone'], 'Halo admin, saya ingin menanyakan pesanan #' . $idPesanan . '.')
                        : $basePath . '/detail_pesanan.php?id=' . $idPesanan)
            ];
            $newNotificationCount++;
        }

        $newLastStatuses[$idPesanan] = $row['status_pesanan'];
        $newLastMsgIds[$idPesanan] = $lastAdminMsgId;
    }

    $_SESSION[$lastStatusKey] = $newLastStatuses;
    $_SESSION[$lastMsgIdKey] = $newLastMsgIds;
}

if ($idAdmin > 0) {
    // Total pesan pelanggan yang belum dibaca admin.
    $stmt = $conn->query("SELECT COUNT(*) AS total, COUNT(DISTINCT id_pesanan) AS orders_total FROM pesan WHERE pengirim = 'pelanggan' AND dibaca = 0");
    $totals = $stmt->fetch_assoc();
    $chatUnread = (int)$totals['total'];
    $ordersUnread = (int)$totals['orders_total'];

    // Baseline ID pesan pelanggan terakhir. Setelah itu, hanya pesan baru
    // (id_pesan > baseline) yang diproses sehingga query tetap ringan dan
    // notifikasi tidak tertahan oleh filter pesanan/status apa pun.
    $lastMsgIdKey = 'admin_last_customer_msg_id_global';
    if (!isset($_SESSION[$lastMsgIdKey])) {
        $baseline = $conn->query("SELECT COALESCE(MAX(id_pesan), 0) AS max_id FROM pesan WHERE pengirim = 'pelanggan'");
        $_SESSION[$lastMsgIdKey] = (int)$baseline->fetch_assoc()['max_id'];
    }
    $lastCustomerMsgId = (int)$_SESSION[$lastMsgIdKey];

    $stmt = $conn->prepare('
        SELECT
            p.id_pesanan,
            p.status_pesanan,
            p.tanggal,
            pel.nama AS pelanggan_nama,
            MAX(m.id_pesan) AS last_customer_msg_id,
            SUM(CASE WHEN m.dibaca = 0 THEN 1 ELSE 0 END) AS unread_messages
        FROM pesan m
        JOIN pesanan p ON m.id_pesanan = p.id_pesanan
        JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
        WHERE m.pengirim = "pelanggan" AND m.id_pesan > ?
        GROUP BY p.id_pesanan, p.status_pesanan, p.tanggal, pel.nama
        ORDER BY last_customer_msg_id ASC
    ');
    $stmt->bind_param('i', $lastCustomerMsgId);
    $stmt->execute();
    $result = $stmt->get_result();

    $maxSeenId = $lastCustomerMsgId;

    while ($row = $result->fetch_assoc()) {
        $idPesanan = (int)$row['id_pesanan'];
        $rowLastCustomerMsgId = (int)$row['last_customer_msg_id'];
        $unreadMessages = (int)$row['unread_messages'];

        if ($unreadMessages > 0) {
            $notifications[] = [
                'id_pesanan' => $idPesanan,
                'status_pesanan' => $row['status_pesanan'],
                'tanggal' => $row['tanggal'],
                'pelanggan_nama' => $row['pelanggan_nama'],
                'unread_messages' => $unreadMessages,
                'type' => 'new_message',
                'message' => "Pesan baru dari {$row['pelanggan_nama']} (Pesanan #$idPesanan)",
                'link' => $basePath . '/admin/chat_admin.php?id=' . $idPesanan
            ];
            $newNotificationCount++;
        }

        if ($rowLastCustomerMsgId > $maxSeenId) {
            $maxSeenId = $rowLastCustomerMsgId;
        }
    }

    $_SESSION[$lastMsgIdKey] = $maxSeenId;
}

echo json_encode([
    'notifications' => $notifications,
    'unread_count' => $newNotificationCount,
    'chat_unread' => $chatUnread,
    'orders_unread' => $ordersUnread,
    'active_orders_count' => $activeOrdersCount,
    'is_admin' => $idAdmin > 0,
    'is_customer' => $idPelanggan > 0,
    'user_id' => $idPelanggan > 0 ? $idPelanggan : $idAdmin
]);
