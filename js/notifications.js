// Global Notification System for E-Grocery
// Include this script in all pages (customer & admin)

(function() {
    'use strict';

    const POLL_INTERVAL = 5000;
    const NOTIFICATION_TAG_PREFIX = 'egrocery-';

    const scriptElement = document.currentScript;
    const scriptUrl = scriptElement && scriptElement.src ? scriptElement.src : '';

    function resolveUrl(relativePath) {
        try {
            if (scriptUrl) {
                return new URL(relativePath, scriptUrl).href;
            }

            // Fallback jika document.currentScript tidak tersedia: hitung root
            // aplikasi dari URL halaman (mendukung halaman /admin/).
            const pagePath = window.location.pathname;
            const adminIndex = pagePath.indexOf('/admin/');
            const basePath = adminIndex !== -1
                ? pagePath.substring(0, adminIndex + 1)
                : pagePath.substring(0, pagePath.lastIndexOf('/') + 1);

            return basePath + relativePath.replace(/^\.\.\//, '');
        } catch (e) {
            return relativePath;
        }
    }

    const NOTIFICATIONS_ENDPOINT = resolveUrl('../ajax_notifications.php');
    const ADMIN_NOTIFICATIONS_ENDPOINT = resolveUrl('../check_admin_notifications.php');
    const SOUND_FILE = resolveUrl('../assets/sounds/notification.wav');

    // Fallback audio tertanam (WAV). Dipakai jika file suara tidak ditemukan
    // atau gagal dimuat, sehingga audio tidak pernah menghentikan notifikasi.
    const FALLBACK_SOUND_SRC = 'data:audio/wav;base64,UklGRiQFAABXQVZFZm10IBAAAAABAAEAQB8AAEAfAAABAAgAZGF0YQAFAAB/xOrep10jEzV4vubfrGQoFTFxt+PgsWsuFy9rsN7gtXI0GSxlqtrgung6Gypgo9XfvX5AHilbndDewYVGIihWlsvdw4pMJSdRkMbbxpBSKSdNisHZyJVYLSdKhLzXyppeMShGf7bUy59kNSlDebHRzKNpOipBdKzOzKdvPis/b6bLzap0Qy09aqHHzK55SC87ZpzEzLF/TTI6YpbAy7ODUTQ5XpG8yraIVjc5W4y4ybiMWzo5V4i0x7mRYD05VIOvxbuUZEE5Un+rw7yYaUQ6T3qnwbycbkg7TXajvr2fcks8THKevL2idk8+Sm6aub2kelM/SWuWtrynfldBSGiSs7ypglpDR2WOsLuqhl5GR2KKrLqsimJIR1+GqbitjWZKR12CpreukGpNR1t+orWvk21QSFl7n7OwlnFTSVd4m7GwmHVWSlZ1mK+wmnhZS1VylK2wnXtcTFRvkauwnn9fTlNsjqivoIJiT1Jqi6avooVlUVJoh6Ouo4doU1JlhKCtpIprVVJkgZ6spYxuV1Jif5uqpY9xWVNgfJipppF0XFNfeZWnppN3XlRed5OlppV5YFVddJCkppd8Y1Zcco2ipph+ZVdccIugppmBaFlbboiepZuDalpbbIacpJyGbFxba4Oao5yIb11baYGXop2KcV9baH+VoZ6MdGFcZnyToJ6NdmNcZXqRn56PeGRdZXiPnp6QemZdZHaMnJ6SfGheY3WKm56TfmpfY3OImZ6UgGxgYnGGl52Vgm5hYnCElp2WhHBjYm+ClJyWhnJkYm2AkpuXh3RlYmx+kZqXiXZnY2t9j5mYinhoY2p7jZiYjHlqZGp5i5eYjXtrZGl4ipaYepCYjHVman+Tl4hxZW2DlZWDbmZxh5aTf2tndYuXj3tpaHmOlox3aGt9kZaIc2dugpOUhHBncYWUkoBtaHWJlY98a2p5jJWMeGpsfI+UiHVpboCRk4VyaXGEkpGBb2p1h5OOfW1reIqTjHpsbXyNk4h2a29/j5KFdGtyg5CQgnFrdIaRjn5vbHiJkot7bm57i5GJeG1vfo2QhXVscoGPj4JzbHSEkI1/cW13h5CLfG9ueoqQiHlucH2Mj4Z3bnKAjY6DdG51g46NgHJud4aPi31xb3qIj4h6cHF9io6GeG9zf4yNg3ZvdYKNjIF0b3eFjYp+cnB6h42Ie3FxfImNhnlwc3+KjIR3cHWBi4uBdXB3hIyKf3NxeYaMiHxycnyHjIZ6cnN+iYyEeHF1gIqLgnZxd4OLiX91cnmFi4h9dHN7houGe3N0fYiLhHlydYCJioJ3cneCiomAdnN5hIqHfnVze4WKhnx0dH2HioR6c3Z/iImCeHN3gYmIgHdzeYOJh352dHuEiYZ8dXV9homEe3R2foeJgnl0d4CIiIF4dHmCiId/d3V7hIiGfXZ1fIWIhHt1dn6GiIN6dXiAh4eBeXV5gYeGf3d1eoOIhX53dnyEiIR8dnd+hYeDe3Z4f4aHgXl2eYGHhoB4dnqCh4V+d3Z8g4eEfXd3fYSHg3t2eH+FhoF6dnmAhoaAeXd6gYaFfnh3fIOGhH14d32EhoN8d3h+hIaBe3d5gIWFgHp3eoGGhX95d3yChoR+eHh9g4aDfHh5foSFgnt4eX+EhYB6eHqAhYR/eXh7gYWEfnl4fYKFg314eX6DhYJ8eHp/hIWBe3h6gISEf3p4e4GFg355eQ==';

    let audioContext = null;
    let notificationAudio = null;
    let usingFallbackSound = false;
    let userHasInteracted = false;
    let notificationsEndpoint = NOTIFICATIONS_ENDPOINT;
    let currentUser = null;
    let activeChatRoom = null;
    let isChecking = false;
    let isCheckingRoomUnread = false;
    let lastChatUnread = null;
    let initialized = false;

    function getAudioContext() {
        if (!audioContext) {
            try {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            } catch (e) {
                audioContext = null;
            }
        }
        return audioContext;
    }

    function switchToFallbackSound() {
        if (usingFallbackSound || !notificationAudio) return;
        usingFallbackSound = true;
        try {
            notificationAudio.src = FALLBACK_SOUND_SRC;
            notificationAudio.load();
        } catch (e) {
            // Diamkan. Audio tidak boleh menghentikan notifikasi visual.
        }
    }

    function getNotificationAudio() {
        if (notificationAudio) return notificationAudio;

        try {
            notificationAudio = new Audio();
            notificationAudio.preload = 'auto';
            notificationAudio.volume = 0.85;
            notificationAudio.addEventListener('error', switchToFallbackSound);
            notificationAudio.src = SOUND_FILE;
        } catch (e) {
            notificationAudio = null;
        }

        return notificationAudio;
    }

    // Coba "prime" elemen audio dengan pemutaran mute saat halaman dimuat.
    // Ini tidak memicu warning autoplay dan membantu pemutaran suara saat
    // notifikasi pertama masuk. Jika browser menolak, error diabaikan.
    function primeNotificationAudio() {
        const audio = getNotificationAudio();
        if (!audio) return;

        try {
            audio.muted = true;
            const playPromise = audio.play();
            if (playPromise && typeof playPromise.then === 'function') {
                playPromise.then(() => {
                    audio.pause();
                    if (audio.readyState > 0) {
                        audio.currentTime = 0;
                    }
                    audio.muted = false;
                }).catch(() => {
                    audio.muted = false;
                });
            } else {
                audio.muted = false;
            }
        } catch (e) {
            audio.muted = false;
        }
    }

    // Browser modern memblokir audio sebelum ada interaksi user. Fungsi ini
    // hanya dipanggil dari event interaksi untuk membuka kunci suara.
    function unlockNotificationAudio() {
        userHasInteracted = true;
        const audio = getNotificationAudio();
        if (!audio) return;

        try {
            audio.muted = true;
            const playPromise = audio.play();
            if (playPromise && typeof playPromise.then === 'function') {
                playPromise.then(() => {
                    audio.pause();
                    if (audio.readyState > 0) {
                        audio.currentTime = 0;
                    }
                    audio.muted = false;
                }).catch(() => {
                    audio.muted = false;
                });
            } else {
                audio.muted = false;
            }
        } catch (e) {
            audio.muted = false;
        }

        const ctx = getAudioContext();
        if (ctx && ctx.state === 'suspended') {
            ctx.resume().catch(() => {});
        }
    }

    function playToneFallback() {
        const hasActivation = userHasInteracted
            || (navigator.userActivation && navigator.userActivation.hasBeenActive);

        // Jangan membuat AudioContext sebelum ada interaksi: browser akan
        // mencatat warning autoplay dan tidak mengeluarkan suara.
        if (!hasActivation) return;

        const ctx = getAudioContext();
        if (!ctx) return;

        try {
            if (ctx.state === 'suspended') {
                ctx.resume().catch(() => {});
            }

            const osc = ctx.createOscillator();
            const gain = ctx.createGain();
            osc.type = 'sine';
            osc.frequency.setValueAtTime(587.33, ctx.currentTime); // D5
            osc.frequency.setValueAtTime(880, ctx.currentTime + 0.1); // A5
            gain.gain.setValueAtTime(0.25, ctx.currentTime);
            gain.gain.exponentialRampToValueAtTime(0.01, ctx.currentTime + 0.4);
            osc.connect(gain);
            gain.connect(ctx.destination);
            osc.start();
            osc.stop(ctx.currentTime + 0.4);
        } catch (e) {
            // Diamkan. Visual notifikasi tetap harus berjalan.
        }
    }

    function playNotificationSound() {
        try {
            const audio = getNotificationAudio();
            if (!audio) {
                playToneFallback();
                return;
            }

            audio.pause();
            if (audio.readyState > 0) {
                audio.currentTime = 0;
            }
            audio.muted = false;

            const playPromise = audio.play();
            if (playPromise && typeof playPromise.catch === 'function') {
                playPromise.catch(() => {
                    if (!usingFallbackSound) {
                        switchToFallbackSound();
                        try {
                            const retry = audio.play();
                            if (retry && typeof retry.catch === 'function') {
                                retry.catch(playToneFallback);
                            }
                        } catch (e) {
                            playToneFallback();
                        }
                    } else {
                        playToneFallback();
                    }
                });
            }
        } catch (e) {
            playToneFallback();
        }
    }

    function getNotificationPermission() {
        if (!('Notification' in window)) return 'unsupported';
        return Notification.permission;
    }

    function requestNotificationPermission() {
        if (!('Notification' in window)) return Promise.resolve('unsupported');
        if (Notification.permission === 'granted') return Promise.resolve('granted');
        if (Notification.permission === 'denied') return Promise.resolve('denied');
        return Notification.requestPermission();
    }

    function showNotification(title, body, tag, icon, url) {
        const permission = getNotificationPermission();
        if (permission !== 'granted') return null;
        
        try {
            const notif = new Notification(title, {
                body: body,
                icon: icon || resolveUrl('../images/icon-192.png'),
                tag: NOTIFICATION_TAG_PREFIX + tag,
                requireInteraction: true,
                silent: false
            });
            
            notif.onclick = function() {
                window.focus();
                if (url) {
                    window.location.href = url;
                }
                notif.close();
            };
            
            setTimeout(() => notif.close(), 10000);
            
            return notif;
        } catch (e) {
            console.log('Notification error:', e);
        }
        return null;
    }

    async function fetchNotifications() {
        let controller = null;
        let timeoutId = null;
        const options = {
            method: 'GET',
            credentials: 'same-origin',
            cache: 'no-store',
            headers: {
                'Accept': 'application/json',
                'Cache-Control': 'no-cache'
            }
        };

        if (typeof AbortController !== 'undefined') {
            controller = new AbortController();
            timeoutId = setTimeout(() => controller.abort(), 5000);
            options.signal = controller.signal;
        }

        try {
            const response = await fetch(notificationsEndpoint, options);

            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }

            return await response.json();
        } catch (e) {
            // Polling berikutnya tetap berjalan; jangan biarkan error jaringan
            // mematikan interval atau notifikasi visual.
            return null;
        } finally {
            if (timeoutId !== null) {
                clearTimeout(timeoutId);
            }
        }
    }

    function updateBadges(data) {
        if (!data) return;

        const chatUnread = (typeof data.chat_unread === 'number')
            ? data.chat_unread
            : (typeof data.chat === 'number' ? data.chat : null);
        const ordersUnread = (typeof data.orders_unread === 'number')
            ? data.orders_unread
            : (typeof data.orders === 'number' ? data.orders : null);
        const ordersBadgeCount = data.is_customer === true && typeof data.active_orders_count === 'number'
            ? data.active_orders_count
            : ordersUnread;

        if (chatUnread !== null) {
            document.querySelectorAll('[data-notif-badge="chat"]').forEach(el => {
                el.textContent = chatUnread;
                el.style.display = (chatUnread > 0) ? 'inline-flex' : 'none';
            });
        }

        if (ordersBadgeCount !== null) {
            document.querySelectorAll('[data-notif-badge="orders"]').forEach(el => {
                el.textContent = ordersBadgeCount;
                el.style.display = (ordersBadgeCount > 0) ? 'inline-flex' : 'none';
            });
        }

        const totalUnread = chatUnread !== null ? chatUnread : (ordersUnread || 0);
        const cleanTitle = document.title.replace(/^\(\d+\)\s*/, '');
        document.title = totalUnread > 0 ? '(' + totalUnread + ') ' + cleanTitle : cleanTitle;
    }

    async function updateRoomUnreadBadges() {
        const badges = document.querySelectorAll('[data-room-unread-badge]');
        if (badges.length === 0 || isCheckingRoomUnread) return;
        isCheckingRoomUnread = true;

        try {
            await Promise.all(Array.from(badges, async badge => {
                const orderId = parseInt(badge.dataset.roomUnreadBadge, 10);
                if (!Number.isInteger(orderId) || orderId <= 0) return;

                const url = resolveUrl('../ajax_chat.php')
                    + '?id=' + encodeURIComponent(orderId)
                    + '&unread_count=1'
                    + '&_=' + Date.now();
                const response = await fetch(url, {
                    credentials: 'same-origin',
                    cache: 'no-store',
                    headers: { 'Accept': 'application/json' }
                });
                if (!response.ok) {
                    throw new Error('HTTP ' + response.status);
                }

                const data = await response.json();
                const unreadCount = Number(data.unread_count);
                if (!Number.isInteger(unreadCount) || unreadCount < 0) {
                    throw new Error('Invalid unread message count');
                }

                badge.textContent = unreadCount + ' baru';
                badge.style.display = unreadCount > 0 ? 'inline-flex' : 'none';
            }));
        } catch (e) {
            console.error('Room unread badge update failed:', e);
        } finally {
            isCheckingRoomUnread = false;
        }
    }

    function showToast(notification) {
        let container = document.getElementById('notification-toast-container');
        if (!container) {
            container = document.createElement('div');
            container.id = 'notification-toast-container';
            container.style.cssText = `
                position: fixed;
                top: 80px;
                right: 20px;
                z-index: 10000;
                display: flex;
                flex-direction: column;
                gap: 10px;
                pointer-events: none;
                max-width: 400px;
            `;
            document.body.appendChild(container);

            const style = document.createElement('style');
            style.textContent = `
                .notification-toast {
                    pointer-events: auto;
                    background: #fff;
                    border-radius: 10px;
                    box-shadow: 0 4px 20px rgba(0,0,0,.15);
                    padding: 14px 16px;
                    display: flex;
                    align-items: flex-start;
                    gap: 12px;
                    min-width: 300px;
                    max-width: 400px;
                    border-left: 4px solid #1f7a4d;
                    animation: slideIn 0.3s ease;
                }
                .toast-icon { font-size: 1.5rem; flex-shrink: 0; }
                .toast-content { flex: 1; min-width: 0; }
                .toast-title { font-weight: 600; color: #1f7a4d; font-size: .9rem; margin-bottom: 2px; }
                .toast-message { font-size: .85rem; color: #444; line-height: 1.4; }
                .toast-close {
                    background: none; border: none; font-size: 1.2rem; color: #999;
                    cursor: pointer; padding: 0 4px; line-height: 1; flex-shrink: 0;
                }
                .toast-close:hover { color: #333; }
                @keyframes slideIn {
                    from { opacity: 0; transform: translateX(100%); }
                    to { opacity: 1; transform: translateX(0); }
                }
                @keyframes slideOut {
                    from { opacity: 1; transform: translateX(0); }
                    to { opacity: 0; transform: translateX(100%); }
                }
            `;
            document.head.appendChild(style);
        }

        const toast = document.createElement('div');
        toast.className = 'notification-toast';
        const icon = notification.type === 'status_change' ? '📦' : '💬';
        toast.innerHTML = `
            <div class="toast-icon">${icon}</div>
            <div class="toast-content">
                <div class="toast-title">${notification.type === 'status_change' ? 'Status Pesanan' : 'Pesan Baru'}</div>
                <div class="toast-message">${escapeHtml(notification.message)}</div>
            </div>
            <button class="toast-close" onclick="this.parentElement.remove()">×</button>
        `;
        container.appendChild(toast);

        toast.addEventListener('click', (e) => {
            if (e.target.classList.contains('toast-close')) return;

            const target = notification.link
                || (notification.id_pesanan ? 'detail_pesanan.php?id=' + notification.id_pesanan : null);
            if (target) {
                window.location.href = target;
            }
        });

        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease forwards';
            setTimeout(() => toast.remove(), 300);
        }, 8000);
    }

    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    function setActiveChat(roomId) {
        const id = parseInt(roomId, 10);
        activeChatRoom = (id > 0) ? id : null;
    }

    function isActiveChatRoom(notification) {
        if (activeChatRoom === null || !notification) return false;
        return parseInt(notification.id_pesanan, 10) === activeChatRoom;
    }

    async function checkNotifications() {
        if (isChecking) return;
        isChecking = true;

        try {
            const data = await fetchNotifications();
            if (!data) return;

            const currentChatUnread = (typeof data.chat_unread === 'number')
                ? data.chat_unread
                : (typeof data.chat === 'number' ? data.chat : 0);
            const unreadIncreased = lastChatUnread !== null && currentChatUnread > lastChatUnread;
            lastChatUnread = currentChatUnread;

            let soundPlayed = false;

            if (data.notifications && data.notifications.length > 0) {
                data.notifications.forEach(notification => {
                    try {
                        // Room chat yang sedang dibuka sudah menangani notifikasi
                        // sendiri (suara + pop-up), jadi global di-mute untuk room
                        // ini agar tidak muncul dua kali.
                        if (isActiveChatRoom(notification)) return;

                        playNotificationSound();
                        soundPlayed = true;

                        // Toast SELALU ditampilkan. Jangan bergantung pada fokus
                        // tab atau izin desktop notification.
                        showToast(notification);

                        // Desktop notification hanya pelengkap.
                        if ((document.hidden || !document.hasFocus())
                            && getNotificationPermission() === 'granted') {
                            const title = notification.type === 'status_change' ? '📦 Status Pesanan' : '💬 Pesan Baru';
                            showNotification(title, notification.message, notification.type + '-' + notification.id_pesanan, undefined, notification.link);
                        }
                    } catch (e) {
                        // Satu notifikasi gagal tidak boleh menghentikan polling.
                    }
                });
            }

            // Jaring pengaman: jika unread_count bertambah tetapi room aktif
            // tidak memunculkan notifikasi global, tetap bunyikan suara sekali.
            if (unreadIncreased && !soundPlayed && activeChatRoom === null) {
                playNotificationSound();
            }

            updateBadges(data);
        } catch (e) {
            // Error jaringan/parsing tidak boleh mematikan interval polling.
        } finally {
            isChecking = false;
        }
    }

    function init(userData) {
        if (typeof userData === 'object') {
            currentUser = userData;
            updateBadges(userData);
        }

        // Admin memakai endpoint polling khusus admin, pelanggan tetap memakai
        // endpoint notifikasi umum (termasuk perubahan status pesanan).
        notificationsEndpoint = (currentUser && currentUser.is_admin)
            ? ADMIN_NOTIFICATIONS_ENDPOINT
            : NOTIFICATIONS_ENDPOINT;

        if (initialized) {
            return;
        }
        initialized = true;

        // Preload + prime audio (mute). Pemutaran bersuara tetap menunggu
        // interaksi pertama jika browser memblokir autoplay.
        primeNotificationAudio();

        let interactionUnlocked = false;
        function handleFirstInteraction() {
            if (interactionUnlocked) return;
            interactionUnlocked = true;
            unlockNotificationAudio();
            if (getNotificationPermission() === 'default') {
                requestNotificationPermission();
            }
        }

        document.addEventListener('pointerdown', handleFirstInteraction, { once: true, passive: true });
        document.addEventListener('keydown', handleFirstInteraction, { once: true });
        document.addEventListener('click', handleFirstInteraction, { once: true });

        checkNotifications();
        updateRoomUnreadBadges();
        setInterval(checkNotifications, POLL_INTERVAL);
        setInterval(updateRoomUnreadBadges, POLL_INTERVAL);

        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                checkNotifications();
            }
        });

        window.addEventListener('focus', checkNotifications);
        window.addEventListener('online', checkNotifications);
    }

    window.EGroceryNotifications = {
        init: init,
        checkNow: checkNotifications,
        playSound: playNotificationSound,
        showNotification: showNotification,
        requestPermission: requestNotificationPermission,
        setActiveChat: setActiveChat
    };
})();