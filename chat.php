<?php
require_once 'config/koneksi.php';

if (!isset($_SESSION['id_pelanggan'])) {
    header('Location: login.php');
    exit;
}

$idPelanggan = (int)$_SESSION['id_pelanggan'];
$idPesanan = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($idPesanan <= 0) {
    header('Location: pesanan.php');
    exit;
}

$stmt = $conn->prepare('SELECT p.*, pel.nama FROM pesanan p JOIN pelanggan pel ON p.id_pelanggan = pel.id_pelanggan WHERE p.id_pesanan = ? AND p.id_pelanggan = ?');
$stmt->bind_param('ii', $idPesanan, $idPelanggan);
$stmt->execute();
$pesanan = $stmt->get_result()->fetch_assoc();

if (!$pesanan) {
    header('Location: pesanan.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['isi'])) {
    $isi = trim($_POST['isi']);
    if ($isi !== '') {
        $stmt = $conn->prepare('INSERT INTO pesan (id_pesanan, pengirim, isi) VALUES (?, "pelanggan", ?)');
        $stmt->bind_param('is', $idPesanan, $isi);
        $stmt->execute();
        
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            echo json_encode(['status' => 'success']);
            exit;
        }

        header('Location: chat.php?id=' . $idPesanan);
        exit;
    }
}

$stmt = $conn->prepare('SELECT * FROM pesan WHERE id_pesanan = ? ORDER BY id_pesan ASC');
$stmt->bind_param('i', $idPesanan);
$stmt->execute();
$pesanList = $stmt->get_result();

$stmt = $conn->prepare('UPDATE pesan SET dibaca = 1 WHERE id_pesanan = ? AND pengirim = "admin"');
$stmt->bind_param('i', $idPesanan);
$stmt->execute();

$lastId = 0;
?>
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat Pesanan #<?= $idPesanan ?> - E-Grocery</title>
    <link rel="stylesheet" href="css/style.css">
    <style>
        .chat-container { display: flex; flex-direction: column; height: calc(100vh - 180px); max-height: 600px; background: #fff; border-radius: 10px; box-shadow: 0 1px 4px rgba(0,0,0,.08); overflow: hidden; }
        .chat-header { background: #1f7a4d; color: #fff; padding: 14px 16px; display: flex; justify-content: space-between; align-items: center; }
        .chat-messages { flex: 1; overflow-y: auto; padding: 16px; display: flex; flex-direction: column; gap: 12px; }
        .message { max-width: 75%; padding: 10px 14px; border-radius: 12px; position: relative; animation: fadeIn .2s ease; }
        @keyframes fadeIn { from { opacity: 0; transform: translateY(4px); } to { opacity: 1; transform: none; } }
        .message.sent { align-self: flex-end; background: #1f7a4d; color: #fff; border-bottom-right-radius: 2px; }
        .message.received { align-self: flex-start; background: #f0f4f1; color: #222; border-bottom-left-radius: 2px; }
        .message .meta { font-size: .7rem; opacity: .7; margin-top: 4px; text-align: right; }
        .message.received .meta { text-align: left; }
        .chat-form { padding: 12px 16px; border-top: 1px solid #eef0ee; display: flex; gap: 8px; }
        .chat-form input { flex: 1; padding: 10px 14px; border: 1px solid #ccc; border-radius: 20px; font-size: .95rem; }
        .chat-form button { padding: 10px 18px; border-radius: 20px; }
        .back-link { display: inline-block; margin-bottom: 16px; color: #1f7a4d; text-decoration: none; }
        .back-link:hover { text-decoration: underline; }
        .empty-chat { text-align: center; color: #888; padding: 40px; }
    </style>
</head>
<body>
    <header class="navbar">
        <div class="container nav-inner">
            <a href="index.php" class="logo">🛒 E-Grocery</a>
            <nav>
                <a href="index.php">Beranda</a>
                <a href="produk.php">Produk</a>
                <a href="keranjang.php">Keranjang</a>
                <a href="pesanan.php">Pesanan</a>
                <a href="profil.php">Profil</a>
                <a href="logout.php" class="btn btn-outline btn-sm">Keluar</a>
            </nav>
        </div>
    </header>

    <main class="container">
        <a href="detail_pesanan.php?id=<?= $idPesanan ?>" class="back-link">&larr; Kembali ke Detail Pesanan</a>

        <h2>Chat Pesanan #<?= $idPesanan ?></h2>
        <p class="hint">Kirim pesan ke admin/toko terkait pesanan ini. Balasan akan muncul di sini.</p>

        <div class="chat-container" id="chatContainer">
            <div class="chat-header">
                <div>
                    <strong>Pesanan #<?= $idPesanan ?></strong> — <?= htmlspecialchars($pesanan['nama']) ?>
                    <span class="badge badge-<?= strtolower($pesanan['status_pesanan']) ?>" style="margin-left:10px;"><?= htmlspecialchars($pesanan['status_pesanan']) ?></span>
                </div>
                <button type="button" id="btnNotification" class="btn btn-outline btn-sm" style="color: #fff; border-color: #fff; font-size: 0.8rem;">🔔 Aktifkan Notif</button>
            </div>
            <div class="chat-messages" id="chatMessages">
                <?php if ($pesanList->num_rows === 0): ?>
                    <div class="empty-chat">Belum ada percakapan. Mulai kirim pesan di bawah.</div>
                <?php else: ?>
                    <?php while ($msg = $pesanList->fetch_assoc()): ?>
                        <?php $lastId = max($lastId, (int)$msg['id_pesan']); ?>
                        <div class="message <?= $msg['pengirim'] === 'pelanggan' ? 'sent' : 'received' ?>">
                            <?= nl2br(htmlspecialchars($msg['isi'])) ?>
                            <div class="meta">
                                <?= date('d M H:i', strtotime($msg['created_at'])) ?>
                                <?php if ($msg['pengirim'] === 'pelanggan'): ?>
                                    <?= $msg['dibaca'] ? '✓✓' : '✓' ?>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
            <form method="post" class="chat-form" id="chatForm">
                <input type="text" name="isi" id="chatInput" placeholder="Ketik pesan..." required autocomplete="off">
                <button type="submit" class="btn btn-primary">Kirim</button>
            </form>
        </div>
    </main>

    <script>
        const chatMessages = document.getElementById('chatMessages');
        const chatForm = document.getElementById('chatForm');
        const chatInput = document.getElementById('chatInput');
        const btnNotification = document.getElementById('btnNotification');
        const idPesanan = <?= $idPesanan ?>;
        let lastMessageId = <?= $lastId ?>;

        // Audio Notifikasi
        function playNotificationSound() {
            try {
                const ctx = new (window.AudioContext || window.webkitAudioContext)();
                if (ctx.state === 'suspended') {
                    ctx.resume();
                }
                const osc = ctx.createOscillator();
                const gain = ctx.createGain();
                osc.type = 'sine';
                osc.frequency.setValueAtTime(587.33, ctx.currentTime);
                osc.frequency.setValueAtTime(880, ctx.currentTime + 0.1);
                gain.gain.setValueAtTime(0.3, ctx.currentTime);
                gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.3);
                osc.connect(gain);
                gain.connect(ctx.destination);
                osc.start();
                osc.stop(ctx.currentTime + 0.3);
            } catch (e) {
                console.log('Audio error:', e);
            }
        }

        // Status Izin Notifikasi Browser
        if ('Notification' in window && Notification.permission === 'granted') {
            btnNotification.style.display = 'none';
        }

        btnNotification.addEventListener('click', function() {
            if ('Notification' in window) {
                Notification.requestPermission().then(permission => {
                    if (permission === 'granted') {
                        btnNotification.style.display = 'none';
                        playNotificationSound();
                        new Notification('E-Grocery', { body: 'Notifikasi chat aktif!' });
                    }
                });
            }
        });

        function triggerNotification(msg) {
            playNotificationSound();
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Pesan Baru dari Admin', {
                    body: msg.isi,
                    icon: 'https://cdn-icons-png.flaticon.com/512/732/732200.png'
                });
            }
        }

        function scrollToBottom() {
            chatMessages.scrollTop = chatMessages.scrollHeight;
        }

        function formatMessage(msg) {
            const div = document.createElement('div');
            div.className = 'message ' + (msg.pengirim === 'pelanggan' ? 'sent' : 'received');
            const dateStr = msg.created_at ? new Date(msg.created_at).toLocaleString('id-ID', {day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'}) : 'Baru saja';
            div.innerHTML = msg.isi.replace(/\n/g, '<br>') +
                '<div class="meta">' + dateStr +
                (msg.pengirim === 'pelanggan' ? (msg.dibaca ? ' ✓✓' : ' ✓') : '') +
                '</div>';
            return div;
        }

        function loadMessages() {
            fetch('ajax_chat.php?id=' + idPesanan + '&last=' + lastMessageId)
                .then(r => r.json())
                .then(data => {
                    if (data.messages && data.messages.length > 0) {
                        const wasAtBottom = chatMessages.scrollTop + chatMessages.clientHeight >= chatMessages.scrollHeight - 50;

                        data.messages.forEach(msg => {
                            const msgId = parseInt(msg.id_pesan);

                            // PERBAIKAN BUG: Abaikan jika ID pesan sudah ada / tidak lebih besar dari lastMessageId
                            if (msgId <= lastMessageId) return;

                            chatMessages.appendChild(formatMessage(msg));
                            
                            // Perbarui lastMessageId
                            if (msgId > lastMessageId) {
                                lastMessageId = msgId;
                            }
                            
                            // Jika pesan dari admin/sistem status, bunyikan & beri notif
                            if (msg.pengirim === 'admin') {
                                triggerNotification(msg);
                            }
                        });

                        if (wasAtBottom) scrollToBottom();
                        if (document.querySelector('.empty-chat')) {
                            document.querySelector('.empty-chat').remove();
                        }
                    }
                })
                .catch(err => console.error(err));
        }

        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const isi = chatInput.value.trim();
            if (!isi) return;

            const formData = new FormData();
            formData.append('isi', isi);

            chatInput.value = '';

            fetch('chat.php?id=' + idPesanan, { 
                method: 'POST', 
                body: formData,
                headers: { 'X-Requested-With': 'XMLHttpRequest' }
            })
            .then(() => {
                loadMessages();
            })
            .catch(err => console.error(err));
        });

        scrollToBottom();
        // Cek pesan baru setiap 1 detik
        setInterval(loadMessages, 1000);
    </script>
</body>
</html>