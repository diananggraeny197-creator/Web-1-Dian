<?php
require_once __DIR__ . '/config/koneksi.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-cache, no-store, must-revalidate');
header('Pragma: no-cache');

$idAdmin = isset($_SESSION['id_admin']) ? (int)$_SESSION['id_admin'] : 0;

$scriptName = isset($_SERVER['SCRIPT_NAME']) ? str_replace('\\', '/', $_SERVER['SCRIPT_NAME']) : '/check_admin_notifications.php';
$basePath = rtrim(dirname($scriptName), '/');
if ($basePath === '.' || strpos($basePath, ':') !== false) {
    $basePath = '';
}

$emptyResponse = [
    'notifications' => [],
    'unread_count' => 0,
    'new_count' => 0,
    'chat_unread' => 0,
    'orders_unread' => 0,
    'last_message_id' => 0,
    'is_admin' => false,
    'is_customer' => false,
    'user_id' => 0
];

if ($idAdmin <= 0) {
    echo json_encode($emptyResponse);
    exit;
}

// Padanan skema aplikasi ini:
//   sender_role = 'customer' -> pengirim = 'pelanggan'
//   is_read = 0              -> dibaca = 0
//   receiver_id = admin      -> semua pesan pelanggan (admin adalah penerima global)
// Tabel pesan tidak memiliki kolom receiver_id terpisah.
$totals = $conn->query("
    SELECT COUNT(*) AS total, COUNT(DISTINCT id_pesanan) AS orders_total
    FROM pesan
    WHERE pengirim = 'pelanggan' AND dibaca = 0
")->fetch_assoc();

$chatUnread = (int)$totals['total'];
$ordersUnread = (int)$totals['orders_total'];

// Baseline agar pesan lama tidak dianggap baru saat admin pertama kali membuka
// halaman. Setelah baseline tersimpan, notifikasi hanya dihitung dari pesan
// pelanggan yang benar-benar baru (id_pesan lebih besar).
$baselineKey = 'admin_check_last_customer_msg_id';
if (!isset($_SESSION[$baselineKey])) {
    $maxRow = $conn->query("SELECT COALESCE(MAX(id_pesan), 0) AS max_id FROM pesan WHERE pengirim = 'pelanggan'")->fetch_assoc();
    $_SESSION[$baselineKey] = (int)$maxRow['max_id'];
}
$lastCustomerMsgId = (int)$_SESSION[$baselineKey];

$stmt = $conn->prepare('
    SELECT
        m.id_pesan,
        m.id_pesanan,
        m.isi,
        m.created_at,
        p.status_pesanan,
        p.tanggal,
        pel.nama AS pelanggan_nama
    FROM pesan m
    JOIN pesanan p ON m.id_pesanan = p.id_pesanan
    JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan
    WHERE m.pengirim = "pelanggan"
      AND m.dibaca = 0
      AND m.id_pesan > ?
    ORDER BY m.id_pesan ASC
');
$stmt->bind_param('i', $lastCustomerMsgId);
$stmt->execute();
$result = $stmt->get_result();

$grouped = [];
$maxSeenId = $lastCustomerMsgId;

while ($row = $result->fetch_assoc()) {
    $idPesanan = (int)$row['id_pesanan'];
    $msgId = (int)$row['id_pesan'];

    if (!isset($grouped[$idPesanan])) {
        $grouped[$idPesanan] = [
            'id_pesanan' => $idPesanan,
            'status_pesanan' => $row['status_pesanan'],
            'tanggal' => $row['tanggal'],
            'pelanggan_nama' => $row['pelanggan_nama'],
            'unread_messages' => 0,
            'preview' => ''
        ];
    }

    $grouped[$idPesanan]['unread_messages']++;
    $preview = trim($row['isi']);
    $grouped[$idPesanan]['preview'] = function_exists('mb_substr')
        ? mb_substr($preview, 0, 120)
        : substr($preview, 0, 120);

    if ($msgId > $maxSeenId) {
        $maxSeenId = $msgId;
    }
}

$_SESSION[$baselineKey] = $maxSeenId;

$notifications = [];
foreach ($grouped as $item) {
    $notifications[] = [
        'id_pesanan' => $item['id_pesanan'],
        'status_pesanan' => $item['status_pesanan'],
        'tanggal' => $item['tanggal'],
        'pelanggan_nama' => $item['pelanggan_nama'],
        'unread_messages' => $item['unread_messages'],
        'preview' => $item['preview'],
        'type' => 'new_message',
        'message' => 'Pesan baru dari ' . $item['pelanggan_nama'] . ' (Pesanan #' . $item['id_pesanan'] . ')',
        'link' => $basePath . '/admin/chat_admin.php?id=' . $item['id_pesanan']
    ];
}

echo json_encode([
    'notifications' => $notifications,
    'unread_count' => $chatUnread,
    'new_count' => count($notifications),
    'chat_unread' => $chatUnread,
    'orders_unread' => $ordersUnread,
    'last_message_id' => $maxSeenId,
    'is_admin' => true,
    'is_customer' => false,
    'user_id' => $idAdmin
]);
