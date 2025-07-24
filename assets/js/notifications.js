// Notification system for Sursawa Khasi
class NotificationSystem {
    constructor() {
        this.notificationBell = document.getElementById('notification-bell');
        this.notificationDropdown = document.getElementById('notification-dropdown');
        this.notificationCount = document.getElementById('notification-count');
        this.notificationList = document.getElementById('notification-list');
        this.pollingInterval = 300000; // 5 minutes
        this.lastCheck = localStorage.getItem('lastNotificationCheck') || new Date().toISOString();
        
        this.init();
    }
    
    async init() {
        // Load initial notifications
        await this.loadNotifications();
        
        // Set up event listeners
        if (this.notificationBell) {
            this.notificationBell.addEventListener('click', (e) => {
                e.preventDefault();
                this.toggleDropdown();
            });
        }
        
        // Set up polling for new notifications
        setInterval(() => this.checkForNewNotifications(), this.pollingInterval);
        
        // Close dropdown when clicking outside
        document.addEventListener('click', (e) => {
            if (this.notificationDropdown && !this.notificationDropdown.contains(e.target) && 
                this.notificationBell && !this.notificationBell.contains(e.target)) {
                this.closeDropdown();
            }
        });
    }
    
    async loadNotifications() {
        try {
            const response = await fetch('/api/get_news_notifications.php');
            const data = await response.json();
            
            if (data.success && data.notifications) {
                this.renderNotifications(data.notifications);
                this.updateBadge(data.hasNew ? data.notifications.length : 0);
                
                // Store the latest notification time
                if (data.notifications.length > 0) {
                    this.lastCheck = new Date().toISOString();
                    localStorage.setItem('lastNotificationCheck', this.lastCheck);
                }
            }
        } catch (error) {
            console.error('Error loading notifications:', error);
        }
    }
    
    async checkForNewNotifications() {
        try {
            const response = await fetch(`/api/check_new_notifications.php?since=${encodeURIComponent(this.lastCheck)}`);
            const data = await response.json();
            
            if (data.hasNew) {
                // Show a toast notification for new notifications
                this.showNewNotificationToast(data.latestNotification);
                // Update the notification list
                this.loadNotifications();
            }
        } catch (error) {
            console.error('Error checking for new notifications:', error);
        }
    }
    
    renderNotifications(notifications) {
        if (!this.notificationList) return;
        
        if (notifications.length === 0) {
            this.notificationList.innerHTML = `
                <div class="p-4 text-center text-gray-500">
                    <p class="text-sm">No new notifications</p>
                </div>
            `;
            return;
        }
        
        this.notificationList.innerHTML = notifications.map(notification => `
            <a href="${notification.news_id ? `view_news.php?id=${notification.news_id}` : '#'}" 
               class="block px-4 py-3 hover:bg-gray-50 border-b border-gray-100 last:border-0 notification-item"
               data-id="${notification.id}">
                <div class="flex items-start">
                    <div class="flex-shrink-0 pt-0.5">
                        <span class="material-icons text-sky-600">notifications</span>
                    </div>
                    <div class="ml-3">
                        <p class="text-sm font-medium text-gray-900">${this.escapeHtml(notification.title)}</p>
                        <p class="mt-1 text-sm text-gray-500">${this.escapeHtml(notification.message)}</p>
                        <p class="mt-1 text-xs text-gray-400">${this.formatDate(notification.created_at)}</p>
                    </div>
                </div>
            </a>
        `).join('');
    }
    
    updateBadge(count) {
        if (this.notificationCount) {
            if (count > 0) {
                this.notificationCount.textContent = count > 9 ? '9+' : count;
                this.notificationCount.classList.remove('hidden');
            } else {
                this.notificationCount.classList.add('hidden');
            }
        }
    }
    
    toggleDropdown() {
        if (this.notificationDropdown) {
            this.notificationDropdown.classList.toggle('hidden');
        }
    }
    
    closeDropdown() {
        if (this.notificationDropdown && !this.notificationDropdown.classList.contains('hidden')) {
            this.notificationDropdown.classList.add('hidden');
        }
    }
    
    showNewNotificationToast(notification) {
        // Create toast element
        const toast = document.createElement('div');
        toast.className = 'fixed bottom-4 right-4 bg-white rounded-lg shadow-lg p-4 max-w-xs transform transition-transform duration-300 translate-y-0';
        toast.innerHTML = `
            <div class="flex items-start">
                <div class="flex-shrink-0 pt-0.5">
                    <span class="material-icons text-sky-600">notifications</span>
                </div>
                <div class="ml-3">
                    <p class="text-sm font-medium text-gray-900">${this.escapeHtml(notification.title)}</p>
                    <p class="mt-1 text-sm text-gray-500">${this.escapeHtml(notification.message)}</p>
                </div>
                <button type="button" class="ml-4 flex-shrink-0 text-gray-400 hover:text-gray-500" onclick="this.parentElement.parentElement.remove()">
                    <span class="material-icons text-sm">close</span>
                </button>
            </div>
        `;
        
        // Add to the page
        document.body.appendChild(toast);
        
        // Auto-remove after 5 seconds
        setTimeout(() => {
            toast.classList.add('translate-y-4', 'opacity-0');
            setTimeout(() => toast.remove(), 300);
        }, 5000);
    }
    
    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleString(undefined, {
            year: 'numeric',
            month: 'short',
            day: 'numeric',
            hour: '2-digit',
            minute: '2-digit'
        });
    }
    
    escapeHtml(unsafe) {
        if (!unsafe) return '';
        return unsafe
            .replace(/&/g, "&amp;")
            .replace(/</g, "&lt;")
            .replace(/>/g, "&gt;")
            .replace(/"/g, "&quot;")
            .replace(/'/g, "&#039;");
    }
}

// Initialize the notification system when the DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    // Only initialize if the notification bell exists on the page
    if (document.getElementById('notification-bell')) {
        window.notificationSystem = new NotificationSystem();
    }
});
