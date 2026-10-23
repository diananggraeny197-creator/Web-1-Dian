<?php
// Global notification helper - include this in pages to get unread counts
require_once __DIR__ . '/../config/koneksi.php';

$unreadData = [
    'chat' => 0,
    'orders' => 0,
    'is_admin' => false,
    'is_customer' => false,
    'user_id' => 0
];

if (isset($_SESSION['id_admin'])) {
    $unreadData['is_admin'] = true;
    $unreadData['user_id'] = (int)$_SESSION['id_admin'];
    
    // Admin: count unread customer messages
    $stmt = $conn->query("SELECT COUNT(*) AS total FROM pesan WHERE pengirim = 'pelanggan' AND dibaca = 0");
    $unreadData['chat'] = (int)$stmt->fetch_assoc()['total'];
    
    $stmt = $conn->query("SELECT COUNT(DISTINCT id_pesanan) AS total FROM pesan WHERE pengirim = 'pelanggan' AND dibaca = 0");
    $unreadData['orders'] = (int)$stmt->fetch_assoc()['total'];
    
} elseif (isset($_SESSION['id_pelanggan'])) {
    $unreadData['is_customer'] = true;
    $unreadData['user_id'] = (int)$_SESSION['id_pelanggan'];
    $idPelanggan = $unreadData['user_id'];
    
    // Customer: count unread admin messages for their orders
    $stmt = $conn->prepare("SELECT COUNT(*) AS total FROM pesan p JOIN pesanan o ON p.id_pesanan = o.id_pesanan WHERE p.pengirim = 'admin' AND p.dibaca = 0 AND o.id_pelanggan = ?");
    $stmt->bind_param('i', $idPelanggan);
    $stmt->execute();
    $unreadData['chat'] = (int)$stmt->get_result()->fetch_assoc()['total'];
    
    $stmt = $conn->prepare("SELECT COUNT(DISTINCT p.id_pesanan) AS total FROM pesan p JOIN pesanan o ON p.id_pesanan = o.id_pesanan WHERE p.pengirim = 'admin' AND p.dibaca = 0 AND o.id_pelanggan = ?");
    $stmt->bind_param('i', $idPelanggan);
    $stmt->execute();
    $unreadData['orders'] = (int)$stmt->get_result()->fetch_assoc()['total'];
}

$GLOBALS['unreadData'] = $unreadData;