<?php
require_once 'config/koneksi.php';
require_once 'includes/notifications.php';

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
    require_valid_csrf_token();
    $isi = trim($_POST['isi']);
    if ($isi !== '') {
        $stmt = $conn->prepare('INSERT INTO pesan (id_pesanan, pengirim, isi) VALUES (?, "pelanggan", ?)');
        $stmt->bind_param('is', $idPesanan, $isi);
        $stmt->execute();
        
        if (!empty($_SERVER['HTTP_X_REQUESTED_WITH']) && strtolower($_SERVER['HTTP_X_REQUESTED_WITH']) == 'xmlhttprequest') {
            header('Content-Type: application/json; charset=utf-8');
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
    <script src="js/notifications.js"></script>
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
        .message .msg-status { margin-left: 4px; font-weight: 700; font-size: .75rem; }
        .message .msg-status.sent { color: rgba(255,255,255,.75); }
        .message .msg-status.read { color: #4fc3f7; }
        .chat-form { padding: 12px 16px; border-top: 1px solid #eef0ee; display: flex; gap: 8px; }
        .chat-form input { flex: 1; padding: 10px 14px; border: 1px solid #ccc; border-radius: 20px; font-size: .95rem; }
        .chat-form button { padding: 10px 18px; border-radius: 20px; }
        #chatSendStatus { min-height: 1.2em; padding: 0 16px 8px; color: #a33; font-size: .85rem; }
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
                <a href="logout.php" class="btn btn-sm btn-logout">Keluar</a>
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
                <div style="display:flex; align-items:center; gap:8px;">
                    <span id="notifStatus" class="badge" style="font-size:.7rem; padding:3px 8px;"></span>
                    <button type="button" id="btnNotification" class="btn btn-outline btn-sm" style="color: #fff; border-color: #fff; font-size: 0.8rem;">🔔 Aktifkan Notif</button>
                </div>
            </div>
            <div class="chat-messages chat-box-container" id="chatMessages">
                <?php if ($pesanList->num_rows === 0): ?>
                    <div class="empty-chat">Belum ada percakapan. Mulai kirim pesan di bawah.</div>
                <?php else: ?>
                    <?php while ($msg = $pesanList->fetch_assoc()): ?>
                        <?php
                            $lastId = max($lastId, (int)$msg['id_pesan']);
                            $isOwn = $msg['pengirim'] === 'pelanggan';
                            $isRead = (int)$msg['dibaca'] === 1;
                        ?>
                        <div class="message <?= $isOwn ? 'sent' : 'received' ?>" data-msg-id="<?= (int)$msg['id_pesan'] ?>" data-pengirim="<?= $msg['pengirim'] ?>" data-dibaca="<?= $isRead ? 1 : 0 ?>">
                            <?= nl2br(htmlspecialchars($msg['isi'])) ?>
                            <div class="meta">
                                <span class="msg-time"><?= date('d M H:i', strtotime($msg['created_at'])) ?></span>
                                <?php if ($isOwn): ?>
                                    <span class="msg-status <?= $isRead ? 'read' : 'sent' ?>" title="<?= $isRead ? 'Dibaca' : 'Terkirim' ?>"><?= $isRead ? '✓✓' : '✓' ?></span>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endwhile; ?>
                <?php endif; ?>
            </div>
            <form method="post" class="chat-form" id="chatForm">
                <?= csrf_field() ?>
                <input type="text" name="isi" id="chatInput" placeholder="Ketik pesan..." required autocomplete="off">
                <button type="submit" class="btn btn-primary">Kirim</button>
            </form>
            <p id="chatSendStatus" role="status" aria-live="polite"></p>
        </div>
    </main>

    <script>
        const chatMessages = document.getElementById('chatMessages');
        const chatForm = document.getElementById('chatForm');
        const chatInput = document.getElementById('chatInput');
        const chatSendStatus = document.getElementById('chatSendStatus');
        const btnNotification = document.getElementById('btnNotification');
        const notifStatus = document.getElementById('notifStatus');
        const idPesanan = <?= $idPesanan ?>;
        const csrfToken = <?= json_encode(csrf_token()) ?>;
        let lastMessageId = <?= $lastId ?>;
        let isLoadingMessages = false;
        let pendingReload = false;

        // Tandai room chat ini sebagai aktif agar notifikasi global untuk room
        // ini di-mute (notifikasi chat ditangani oleh halaman chat itu sendiri).
        if (window.EGroceryNotifications) {
            window.EGroceryNotifications.setActiveChat(idPesanan);
        }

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

        function updateNotifUI() {
            if (!('Notification' in window)) {
                notifStatus.textContent = '❌ Tidak didukung';
                notifStatus.style.background = '#fdecea';
                notifStatus.style.color = '#a33';
                btnNotification.style.display = 'none';
                return;
            }
            switch (Notification.permission) {
                case 'granted':
                    notifStatus.textContent = '✅ Aktif';
                    notifStatus.style.background = '#eaf7ee';
                    notifStatus.style.color = '#1f7a4d';
                    btnNotification.textContent = '🔔 Uji Notif';
                    break;
                case 'denied':
                    notifStatus.textContent = '🚫 Diblokir';
                    notifStatus.style.background = '#fdecea';
                    notifStatus.style.color = '#a33';
                    btnNotification.textContent = '🔔 Buka Setelan Browser';
                    break;
                default:
                    notifStatus.textContent = '⏳ Menunggu izin';
                    notifStatus.style.background = '#fff8e1';
                    notifStatus.style.color = '#7a5c00';
                    btnNotification.textContent = '🔔 Aktifkan Notif';
                    break;
            }
        }

        btnNotification.addEventListener('click', function() {
            if (window.EGroceryNotifications && typeof window.EGroceryNotifications.playSound === 'function') {
                window.EGroceryNotifications.playSound();
            } else {
                playNotificationSound();
            }
            if (!('Notification' in window)) {
                alert('Browser tidak mendukung notifikasi desktop.');
                return;
            }
            if (Notification.permission === 'granted') {
                new Notification('E-Grocery', { body: 'Notifikasi chat aktif!' });
            } else if (Notification.permission !== 'denied') {
                Notification.requestPermission().then(permission => {
                    updateNotifUI();
                    if (permission === 'granted') {
                        new Notification('E-Grocery', { body: 'Notifikasi chat aktif!' });
                    }
                });
            } else {
                alert('Notifikasi diblokir. Silakan izinkan di pengaturan browser (ikon gembok di address bar).');
            }
        });

        function triggerNotification(msg) {
            if (window.EGroceryNotifications && typeof window.EGroceryNotifications.playSound === 'function') {
                window.EGroceryNotifications.playSound();
            } else {
                playNotificationSound();
            }
            if ('Notification' in window && Notification.permission === 'granted') {
                new Notification('Pesan Baru dari Admin', {
                    body: msg.isi,
                    icon: 'images/icon-192.png',
                    tag: 'chat-' + msg.id_pesan
                });
            }
        }

        function scrollChatToBottom() {
            const chatContainer = document.querySelector('.chat-box-container');
            if (!chatContainer) return;

            chatContainer.scrollTop = chatContainer.scrollHeight;
            // Ulangi setelah layout/paint agar pesan terbaru benar-benar terlihat.
            requestAnimationFrame(function() {
                chatContainer.scrollTop = chatContainer.scrollHeight;
            });
        }

        // Store message elements by ID for real-time checkmark updates
        const messageElements = new Map();

        function renderStatus(isOwn, isRead) {
            if (!isOwn) return '';
            return '<span class="msg-status ' + (isRead ? 'read' : 'sent') + '" title="' +
                (isRead ? 'Dibaca' : 'Terkirim') + '">' + (isRead ? '✓✓' : '✓') + '</span>';
        }

        function escapeHtml(text) {
            const div = document.createElement('div');
            div.textContent = (text === null || text === undefined) ? '' : String(text);
            return div.innerHTML;
        }

        function formatMessage(msg) {
            const div = document.createElement('div');
            const msgId = parseInt(msg.id_pesan, 10);
            const isOwn = msg.pengirim === 'pelanggan';
            const isRead = Number(msg.dibaca) === 1;
            div.className = 'message ' + (isOwn ? 'sent' : 'received');
            div.dataset.msgId = msgId;
            div.dataset.pengirim = msg.pengirim;
            div.dataset.dibaca = isRead ? '1' : '0';
            const dateStr = msg.created_at ? new Date(msg.created_at).toLocaleString('id-ID', {day:'2-digit',month:'short',hour:'2-digit',minute:'2-digit'}) : 'Baru saja';
            div.innerHTML = escapeHtml(msg.isi).replace(/\n/g, '<br>') +
                '<div class="meta"><span class="msg-time">' + dateStr + '</span>' + renderStatus(isOwn, isRead) + '</div>';
            
            // Store reference for real-time updates
            messageElements.set(msgId, div);
            return div;
        }

        function updateCheckmarks(msgId, dibaca) {
            const el = messageElements.get(msgId);
            if (!el) return;
            const status = el.querySelector('.msg-status');
            if (!status) return;

            const isRead = Number(dibaca) === 1;
            status.textContent = isRead ? '✓✓' : '✓';
            status.classList.toggle('read', isRead);
            status.classList.toggle('sent', !isRead);
            status.title = isRead ? 'Dibaca' : 'Terkirim';
            el.dataset.dibaca = isRead ? '1' : '0';
        }

        function markRoomAsRead() {
            fetch('ajax_chat.php?id=' + idPesanan, {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: new URLSearchParams({ mark_read: '1', csrf_token: csrfToken }),
                credentials: 'same-origin',
                cache: 'no-store'
            })
            .then(r => {
                if (!r.ok) throw new Error('Mark-read request failed: HTTP ' + r.status);
                return r.json();
            })
            .then(data => {
                if (!data || data.status !== 'success') throw new Error('Invalid mark-read response');
                loadMessages();
            })
            .catch(err => console.error('Mark read error:', err));
        }

        function applyReadReceipts(receipts) {
            if (!receipts) return;
            receipts.forEach(receipt => {
                updateCheckmarks(parseInt(receipt.id_pesan, 10), receipt.dibaca);
            });
        }

        function loadMessages() {
            if (isLoadingMessages) {
                pendingReload = true;
                return;
            }
            isLoadingMessages = true;

            const controller = typeof AbortController !== 'undefined' ? new AbortController() : null;
            const timeoutId = controller ? setTimeout(() => controller.abort(), 5000) : null;
            fetch('ajax_chat.php?id=' + idPesanan + '&last=' + lastMessageId, {
                credentials: 'same-origin',
                cache: 'no-store',
                ...(controller ? { signal: controller.signal } : {})
            })
                .then(response => {
                    if (!response.ok) throw new Error('Chat request failed: HTTP ' + response.status);
                    return response.json();
                })
                .then(data => {
                    if (!Array.isArray(data.messages)) throw new Error('Invalid chat response');
                    let hasNewMessage = false;

                    if (data.messages && data.messages.length > 0) {
                        data.messages.forEach(msg => {
                            const msgId = parseInt(msg.id_pesan);

                            // Abaikan jika pesan sudah pernah dirender.
                            if (msgId <= lastMessageId) return;

                            chatMessages.appendChild(formatMessage(msg));
                            hasNewMessage = true;
                            lastMessageId = msgId;

                            // Jika pesan dari admin/sistem status, bunyikan & beri notif
                            if (msg.pengirim === 'admin') {
                                triggerNotification(msg);
                            }
                        });

                        if (document.querySelector('.empty-chat')) {
                            document.querySelector('.empty-chat').remove();
                        }
                    }

                    // Setiap ada pesan baru: kunci scroll ke paling bawah.
                    // Tidak pernah reset ke atas saat polling berjalan.
                    if (hasNewMessage) {
                        scrollChatToBottom();
                    }

                    // Perbarui centang baca pesan sendiri secara live.
                    applyReadReceipts(data.read_receipts);
                })
                .catch(err => console.error(err))
                .finally(() => {
                    if (timeoutId !== null) clearTimeout(timeoutId);
                    isLoadingMessages = false;
                    if (pendingReload) {
                        pendingReload = false;
                        loadMessages();
                    }
                });
        }

        chatForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const isi = chatInput.value.trim();
            if (!isi) return;

            const formData = new FormData(chatForm);
            formData.set('isi', isi);
            const submitButton = chatForm.querySelector('button[type="submit"]');
            submitButton.disabled = true;
            chatSendStatus.textContent = '';
            scrollChatToBottom();

            fetch('chat.php?id=' + encodeURIComponent(idPesanan), {
                method: 'POST', 
                body: formData,
                credentials: 'same-origin',
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
            })
            .then(response => {
                if (!response.ok) throw new Error('Send message failed: HTTP ' + response.status);
                return response.json();
            })
            .then(data => {
                if (!data || data.status !== 'success') throw new Error('Invalid send-message response');
                chatInput.value = '';
                chatSendStatus.textContent = '';
                loadMessages();
                scrollChatToBottom();
            })
            .catch(err => {
                chatSendStatus.textContent = 'Pesan gagal dikirim. Coba lagi; teks pesan tetap tersedia.';
                console.error(err);
            })
            .finally(() => {
                submitButton.disabled = false;
            });
        });

        // Initialize notification UI on load
        updateNotifUI();
        
        // Auto-request permission if default
        if ('Notification' in window && Notification.permission === 'default') {
            Notification.requestPermission().then(updateNotifUI);
        }

        // Initialize messageElements map with PHP-rendered messages
        document.querySelectorAll('#chatMessages .message[data-msg-id]').forEach(el => {
            const msgId = parseInt(el.dataset.msgId);
            if (msgId) messageElements.set(msgId, el);
        });

        scrollChatToBottom();
        window.addEventListener('load', scrollChatToBottom);
        // Tandai room ini terbaca via AJAX saat halaman dibuka.
        markRoomAsRead();
        // Cek pesan baru + status centang baca setiap 1 detik.
        setInterval(loadMessages, 5000);
    </script>
<?php
$notifData = $GLOBALS['unreadData'] ?? ['chat'=>0,'orders'=>0,'is_admin'=>false,'is_customer'=>false,'user_id'=>0];
?>
<script>
    document.addEventListener('DOMContentLoaded', function() {
        if (window.EGroceryNotifications) {
            window.EGroceryNotifications.init(<?= json_encode($notifData) ?>);
        }
    });
</script>
</body>
</html>