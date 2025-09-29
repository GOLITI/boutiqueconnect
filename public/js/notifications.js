/**
 * Système de notifications en temps réel
 */
class NotificationSystem {
    constructor() {
        this.updateInterval = 30000; // 30 secondes
        this.intervalId = null;
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.startPolling();
        this.updateNotificationCount();
    }

    setupEventListeners() {
        // Marquer une notification comme lue
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('mark-notification-read')) {
                e.preventDefault();
                const notificationId = e.target.dataset.notificationId;
                this.markAsRead(notificationId);
            }
        });

        // Marquer toutes les notifications comme lues
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('mark-all-notifications-read')) {
                e.preventDefault();
                this.markAllAsRead();
            }
        });

        // Actualiser les notifications
        document.addEventListener('click', (e) => {
            if (e.target.classList.contains('refresh-notifications')) {
                e.preventDefault();
                this.refreshNotifications();
            }
        });
    }

    startPolling() {
        this.intervalId = setInterval(() => {
            this.updateNotificationCount();
        }, this.updateInterval);
    }

    stopPolling() {
        if (this.intervalId) {
            clearInterval(this.intervalId);
            this.intervalId = null;
        }
    }

    async updateNotificationCount() {
        try {
            const response = await fetch('/notifications/api/count', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.updateNotificationBadge(data.count);
            }
        } catch (error) {
            console.error('Erreur lors de la mise à jour du compteur de notifications:', error);
        }
    }

    async refreshNotifications() {
        try {
            const response = await fetch('/notifications/api/unread', {
                method: 'GET',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (response.ok) {
                const data = await response.json();
                this.displayNotifications(data.notifications);
                this.updateNotificationBadge(data.count);
            }
        } catch (error) {
            console.error('Erreur lors du rafraîchissement des notifications:', error);
        }
    }

    async markAsRead(notificationId) {
        try {
            const response = await fetch(`/notifications/api/${notificationId}/read`, {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (response.ok) {
                this.updateNotificationCount();
                // Marquer visuellement la notification comme lue
                const notificationElement = document.querySelector(`[data-notification-id="${notificationId}"]`);
                if (notificationElement) {
                    notificationElement.style.opacity = '0.6';
                    notificationElement.querySelector('.mark-notification-read')?.remove();
                }
                this.showToast('Notification marquée comme lue', 'success');
            }
        } catch (error) {
            console.error('Erreur lors du marquage de la notification:', error);
            this.showToast('Erreur lors du marquage de la notification', 'error');
        }
    }

    async markAllAsRead() {
        try {
            const response = await fetch('/notifications/api/read-all', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || ''
                }
            });

            if (response.ok) {
                this.updateNotificationCount();
                // Marquer toutes les notifications visibles comme lues
                document.querySelectorAll('.notification-item').forEach(item => {
                    item.style.opacity = '0.6';
                    item.querySelector('.mark-notification-read')?.remove();
                });
                this.showToast('Toutes les notifications ont été marquées comme lues', 'success');
            }
        } catch (error) {
            console.error('Erreur lors du marquage de toutes les notifications:', error);
            this.showToast('Erreur lors du marquage des notifications', 'error');
        }
    }

    updateNotificationBadge(count) {
        const badges = document.querySelectorAll('.notification-badge, .notification-count');
        badges.forEach(badge => {
            if (count > 0) {
                badge.textContent = count;
                badge.style.display = 'inline-block';
                badge.classList.add('has-notifications');
            } else {
                badge.style.display = 'none';
                badge.classList.remove('has-notifications');
            }
        });

        // Mettre à jour le titre de la page si il y a des notifications
        this.updatePageTitle(count);
    }

    updatePageTitle(count) {
        const originalTitle = document.title.replace(/^\(\d+\) /, '');
        if (count > 0) {
            document.title = `(${count}) ${originalTitle}`;
        } else {
            document.title = originalTitle;
        }
    }

    displayNotifications(notifications) {
        const container = document.getElementById('notifications-container');
        if (!container) return;

        if (notifications.length === 0) {
            container.innerHTML = '<div class="no-notifications">Aucune nouvelle notification</div>';
            return;
        }

        container.innerHTML = notifications.map(notification => `
            <div class="notification-item" data-notification-id="${notification.id}">
                <div class="notification-content">
                    <div class="notification-message">${notification.message}</div>
                    <div class="notification-time">${notification.created_at}</div>
                </div>
                <button class="mark-notification-read btn-small" data-notification-id="${notification.id}">
                    Marquer comme lu
                </button>
            </div>
        `).join('');
    }

    showToast(message, type = 'info') {
        // Créer un toast simple
        const toast = document.createElement('div');
        toast.className = `toast toast-${type}`;
        toast.textContent = message;
        toast.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 12px 20px;
            border-radius: 4px;
            color: white;
            font-weight: bold;
            z-index: 10000;
            animation: slideIn 0.3s ease-out;
        `;

        if (type === 'success') {
            toast.style.backgroundColor = '#4CAF50';
        } else if (type === 'error') {
            toast.style.backgroundColor = '#f44336';
        } else {
            toast.style.backgroundColor = '#2196F3';
        }

        document.body.appendChild(toast);

        // Supprimer le toast après 3 secondes
        setTimeout(() => {
            toast.style.animation = 'slideOut 0.3s ease-out';
            setTimeout(() => {
                document.body.removeChild(toast);
            }, 300);
        }, 3000);
    }
}

// Initialiser le système de notifications lorsque la page est chargée
document.addEventListener('DOMContentLoaded', () => {
    window.notificationSystem = new NotificationSystem();
});

// Styles CSS pour les animations
const style = document.createElement('style');
style.textContent = `
    @keyframes slideIn {
        from {
            transform: translateX(100%);
            opacity: 0;
        }
        to {
            transform: translateX(0);
            opacity: 1;
        }
    }

    @keyframes slideOut {
        from {
            transform: translateX(0);
            opacity: 1;
        }
        to {
            transform: translateX(100%);
            opacity: 0;
        }
    }

    .notification-badge {
        background-color: #ff4757;
        color: white;
        border-radius: 50%;
        padding: 2px 6px;
        font-size: 12px;
        font-weight: bold;
        min-width: 18px;
        text-align: center;
        display: none;
    }

    .notification-badge.has-notifications {
        display: inline-block;
        animation: pulse 2s infinite;
    }

    @keyframes pulse {
        0% {
            transform: scale(1);
        }
        50% {
            transform: scale(1.1);
        }
        100% {
            transform: scale(1);
        }
    }

    .notification-item {
        display: flex;
        justify-content: space-between;
        align-items: center;
        padding: 10px;
        border-bottom: 1px solid #eee;
        transition: opacity 0.3s ease;
    }

    .notification-item:hover {
        background-color: #f8f9fa;
    }

    .notification-content {
        flex: 1;
    }

    .notification-message {
        font-weight: 500;
        margin-bottom: 4px;
    }

    .notification-time {
        font-size: 12px;
        color: #666;
    }

    .btn-small {
        padding: 4px 8px;
        font-size: 12px;
        border: none;
        border-radius: 4px;
        background-color: #007bff;
        color: white;
        cursor: pointer;
        transition: background-color 0.2s ease;
    }

    .btn-small:hover {
        background-color: #0056b3;
    }

    .no-notifications {
        text-align: center;
        color: #666;
        padding: 20px;
        font-style: italic;
    }
`;

document.head.appendChild(style);