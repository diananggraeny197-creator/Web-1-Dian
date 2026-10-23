// Global Notification System for E-Grocery
// Include this script in all pages (customer & admin)

(function() {
    'use strict';

    const POLL_INTERVAL = 1000; // 1 second
    const NOTIFICATION_TAG_PREFIX = 'egrocery-';

    let audioContext = null;
    let isInitialized = false;
    let currentUser = null;

    function getAudioContext() {
        if (!audioContext) {
            try {
                audioContext = new (window.AudioContext || window.webkitAudioContext)();
            } catch (e) {
                console.log('AudioContext not supported');
            }
        }
        return audioContext;
    }

    function playNotificationSound() {
        const ctx = getAudioContext();
        if (!ctx) return;
        
        if (ctx.state === 'suspended') {
            ctx.resume().catch(() => {});
        }
        
        try {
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
            console.log('Sound error:', e);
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

    function showNotification(title, body, tag, icon) {
        const permission = getNotificationPermission();
        if (permission !== 'granted') return null;
        
        try {
            const notif = new Notification(title, {
                body: body,
                icon: icon || '/favicon.ico',
                tag: NOTIFICATION_TAG_PREFIX + tag,
                requireInteraction: true,
                silent: false
            });
            
            notif.onclick = function() {
                window.focus();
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
        try {
            const response = await fetch('ajax_notifications.php', {
                method: 'GET',
                credentials: 'same-origin',
                headers: {
                    'Accept': 'application/json',
                    'Cache-Control': 'no-cache'
                }
            });
            
            if (!response.ok) {
                throw new Error('HTTP ' + response.status);
            }
            
            const data = await response.json();
            return data;
        } catch (e) {
            console.log('Notification fetch error:', e);
            return null;
        }
    }

    function updateBadges(data) {
        if (!data) return;
        
        document.querySelectorAll('[data-notif-badge="chat"]').forEach(el => {
            el.textContent = data.unread_count || 0;
            el.style.display = (data.unread_count > 0) ? 'inline-flex' : 'none';
        });
        
        document.querySelectorAll('[data-notif-badge="orders"]').forEach(el => {
            el.textContent = data.unread_count || 0;
            el.style.display = (data.unread_count > 0) ? 'inline-flex' : 'none';
        });
        
        const totalUnread = data.unread_count || 0;
        if (totalUnread > 0 && !document.title.startsWith('(')) {
            document.title = '(' + totalUnread + ') ' + document.title.replace(/^\(\d+\)\s*/, '');
        } else if (totalUnread === 0) {
            document.title = document.title.replace(/^\(\d+\)\s*/, '');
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
            if (!e.target.classList.contains('toast-close') && notification.id_pesanan) {
                window.location.href = 'detail_pesanan.php?id=' + notification.id_pesanan;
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

    async function checkNotifications() {
        const data = await fetchNotifications();
        if (!data) return;
        
        const isFirstRun = !isInitialized;
        isInitialized = true;
        
        if (data.notifications && data.notifications.length > 0) {
            data.notifications.forEach(notification => {
                if (!isFirstRun) {
                    playNotificationSound();
                    
                    if (document.hidden || !document.hasFocus()) {
                        let title = notification.type === 'status_change' ? '📦 Status Pesanan' : '💬 Pesan Baru';
                        let body = notification.message;
                        showNotification(title, body, notification.type + '-' + notification.id_pesanan);
                    } else {
                        showToast(notification);
                    }
                }
            });
        }
        
        updateBadges(data);
    }

    function init(userData) {
        if (typeof userData === 'object') {
            currentUser = userData;
            updateBadges(userData);
        }
        
        if (currentUser?.is_admin) {
            requestNotificationPermission();
        } else if (currentUser?.is_customer) {
            document.addEventListener('click', function requestOnInteraction() {
                requestNotificationPermission();
                document.removeEventListener('click', requestOnInteraction);
            }, { once: true });
        }
        
        document.addEventListener('click', function resumeAudio() {
            const ctx = getAudioContext();
            if (ctx && ctx.state === 'suspended') {
                ctx.resume().catch(() => {});
            }
            document.removeEventListener('click', resumeAudio);
        }, { once: true });
        
        checkNotifications();
        setInterval(checkNotifications, POLL_INTERVAL);
        
        document.addEventListener('visibilitychange', function() {
            if (!document.hidden) {
                checkNotifications();
            }
        });
    }

    window.EGroceryNotifications = {
        init: init,
        checkNow: checkNotifications,
        playSound: playNotificationSound,
        showNotification: showNotification,
        requestPermission: requestNotificationPermission
    };
})();