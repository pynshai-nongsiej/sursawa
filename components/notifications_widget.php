<?php
// Include database and NotificationManager
if (!isset($pdo)) {
    require_once __DIR__ . '/../db/config.php';
}

try {
    require_once __DIR__ . '/../includes/NotificationManager.php';
    $notificationManager = new NotificationManager($pdo);
    
    // Get both sticky and non-sticky notifications
    $stickyNotifications = $notificationManager->getActiveNotifications(5, true);
    $nonStickyNotifications = $notificationManager->getActiveNotifications(5, false, 0, false);
    
    // Combine notifications with stickies first
    $notifications = array_merge($stickyNotifications, $nonStickyNotifications);
    
    // Limit to 10 total notifications
    $notifications = array_slice($notifications, 0, 10);
    
    // Get unread count (both sticky and non-sticky)
    $unreadCount = count($notificationManager->getActiveNotifications(10, false));
    
    error_log("Found " . count($notifications) . " notifications to display");
    error_log("Unread count: $unreadCount");
} catch (Exception $e) {
    error_log("Error in notifications widget: " . $e->getMessage());
    $notifications = [];
    $unreadCount = 0;
}
?>

<style>
/* Floating Action Button */
.notification-fab {
    position: fixed !important;
    bottom: 3rem !important;
    right: 1rem !important;
    width: 3.5rem !important;
    height: 3.5rem !important;
    border-radius: 50% !important;
    background: linear-gradient(135deg, #4EC9D3 0%, #3db8c1 100%) !important;
    color: white !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    box-shadow: 0 4px 20px rgba(78, 201, 211, 0.4) !important;
    z-index: 40 !important;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
    border: 2px solid rgba(255, 255, 255, 0.3) !important;
    cursor: pointer !important;
    opacity: 1 !important;
    visibility: visible !important;
    backdrop-filter: blur(10px);
    -webkit-backdrop-filter: blur(10px);
}

/* Make the bell icon smaller */
.notification-fab svg {
    width: 1.25rem !important;
    height: 1.25rem !important;
}

/* Hover effects for desktop */
@media (hover: hover) and (pointer: fine) {
    .notification-fab {
        width: 3.25rem !important;
        height: 3.25rem !important;
    }
    
    .notification-fab:hover {
        transform: translateY(-3px) scale(1.05) !important;
        box-shadow: 0 8px 30px rgba(78, 201, 211, 0.6) !important;
        border-color: rgba(255, 255, 255, 0.3) !important;
    }
    
    .notification-fab:hover svg {
        transform: scale(1.1);
    }
}

/* Larger screens */
@media (min-width: 768px) {
    .notification-fab {
        bottom: 12rem !important;
        right: 1.5rem !important;
        width: 3.5rem !important;
        height: 3.5rem !important;
    }
    
    .notification-fab svg {
        width: 1.5rem !important;
        height: 1.5rem !important;
    }
}

.notification-fab:active {
    transform: translateY(0);
}

/* Badge styles */
.notification-badge {
    position: absolute;
    top: -5px !important;
    right: -5px !important;
    background-color: #4EC9D3 !important;
    min-width: 20px !important;
    height: 20px !important;
    font-size: 0.7rem !important;
    color: white !important;
    border-radius: 50% !important;
    background: linear-gradient(135deg, #4EC9D3 0%, #3db8c1 100%) !important;
    color: white !important;
    display: flex !important;
    align-items: center !important;
    justify-content: center !important;
    font-weight: 600;
    padding: 0 0.25rem;
    border: 2px solid white;
    pointer-events: none;
}

/* Notification dropdown */
.notification-dropdown {
    display: none;
    position: fixed;
    bottom: 10rem;
    right: 1.5rem;
    width: 24rem;
    max-width: calc(100vw - 3rem);
    background: rgba(255, 255, 255, 0.85) !important;
    border-radius: 1rem !important;
    box-shadow: 0 8px 32px 0 rgba(78, 201, 211, 0.15) !important;
    backdrop-filter: blur(12px) saturate(180%) !important;
    -webkit-backdrop-filter: blur(12px) saturate(180%) !important;
    border: 1px solid rgba(255, 255, 255, 0.2) !important;
    z-index: 50;
    overflow: hidden;
    max-height: 70vh;
    flex-direction: column;
    transform-origin: bottom right;
    transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1) !important;
}

.notification-dropdown.show {
    display: flex;
    animation: slideUp 0.2s ease-out;
}

@keyframes slideUp {
    from {
        opacity: 0;
        transform: translateY(1rem) scale(0.95);
    }
    to {
        opacity: 1;
        transform: translateY(0) scale(1);
    }
}

/* Add smooth scrolling to notification list */
.notification-list {
    scrollbar-width: thin;
    scrollbar-color: rgba(78, 201, 211, 0.3) transparent;
}

.notification-list::-webkit-scrollbar {
    width: 6px;
}

.notification-list::-webkit-scrollbar-track {
    background: rgba(78, 201, 211, 0.05);
    border-radius: 3px;
}

.notification-list::-webkit-scrollbar-thumb {
    background-color: rgba(78, 201, 211, 0.3);
    border-radius: 3px;
}

.notification-list::-webkit-scrollbar-thumb:hover {
    background-color: rgba(78, 201, 211, 0.5);
}

.notification-header {
    padding: 1rem 1.25rem !important;
    border-bottom: 1px solid rgba(78, 201, 211, 0.2) !important;
    background: linear-gradient(135deg, rgba(78, 201, 211, 0.1) 0%, rgba(78, 201, 211, 0.15) 100%) !important;
    border: 1px solid rgba(78, 201, 211, 0.2);
    display: flex;
    justify-content: space-between;
    align-items: center;
    backdrop-filter: blur(5px);
}

.notification-header h3 {
    font-size: 1rem;
    font-weight: 600;
    color: #0f766e;
    margin: 0;
    font-family: 'Poppins', sans-serif;
    letter-spacing: 0.5px;
}

.notification-close {
    background: none;
    border: none;
    color: #6b7280;
    cursor: pointer;
    padding: 0.25rem;
    border-radius: 0.25rem;
    display: flex;
    align-items: center;
    justify-content: center;
}

.notification-close:hover {
    background-color: #f3f4f6;
}

.notification-list {
    overflow-y: auto;
    flex: 1;
}

.notification-item {
    padding: 0.75rem 1.25rem !important;
    border-bottom: 1px solid rgba(78, 201, 211, 0.1) !important;
    transition: background-color 0.2s ease !important;
    background: rgba(255, 255, 255, 0.6);
    position: relative;
    overflow: hidden;
}

.notification-item::before {
    content: '';
    position: absolute;
    top: 0;
    left: 0;
    width: 3px;
    height: 100%;
    background: linear-gradient(to bottom, #0d9488, #0f766e);
    opacity: 0;
    transition: opacity 0.3s ease;
}

.notification-item:hover {
    background-color: rgba(78, 201, 211, 0.05) !important;
    transform: translateX(4px);
    box-shadow: -4px 0 12px rgba(13, 148, 136, 0.1);
}

.notification-item:hover::before {
    opacity: 1;
}

.notification-item-header {
    display: flex;
    justify-content: space-between;
    margin-bottom: 0.25rem;
}

.notification-title {
    font-weight: 600;
    color: #0f766e;
    font-size: 0.9375rem;
    margin: 0 0 0.25rem 0;
    font-family: 'Poppins', sans-serif;
    transition: color 0.2s ease;
}

.notification-time {
    font-size: 0.75rem;
    color: #4EC9D3;
    white-space: nowrap;
    margin-left: 0.5rem;
    font-weight: 500;
    background: rgba(13, 148, 136, 0.1);
    padding: 0.15rem 0.5rem;
    border-radius: 1rem;
    display: inline-flex;
    align-items: center;
}

.notification-message {
    font-size: 0.875rem;
    color: #334155;
    margin: 0;
    line-height: 1.5;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
    overflow: hidden;
    font-family: 'Spline Sans', sans-serif;
}

.notification-footer {
    padding: 0.75rem 1rem;
    border-top: 1px solid #e5e7eb;
    background-color: #f9fafb;
    text-align: center;
}

.view-all-link {
    color: #3b82f6;
    font-size: 0.875rem;
    font-weight: 500;
    text-decoration: none;
    display: inline-flex;
    align-items: center;
    transition: color 0.15s ease;
}

.view-all-link:hover {
    color: #2563eb;
    text-decoration: underline;
}

.view-all-link .material-icons {
    font-size: 1.125rem;
    margin-left: 0.25rem;
}

/* Responsive adjustments */
@media (max-width: 640px) {
    .notification-fab {
        bottom: 5.5rem;
        right: 1rem;
        width: 3rem;
        height: 3rem;
    }
    
    .notification-dropdown {
        right: 0.5rem;
        left: 0.5rem;
        width: auto;
        max-width: none;
    }
}
</style>

<!-- Floating Notification Button -->
<button id="notification-fab" class="notification-fab" aria-label="Notifications" aria-expanded="false">
    <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="notification-icon">
        <path d="M18 8A6 6 0 0 0 6 8c0 7-3 9-3 9h18s-3-2-3-9"></path>
        <path d="M13.73 21a2 2 0 0 1-3.46 0"></path>
    </svg>
    <?php if ($unreadCount > 0): ?>
        <span class="notification-badge"><?php echo $unreadCount > 9 ? '9+' : $unreadCount; ?></span>
    <?php endif; ?>
</button>

<!-- Notification Dropdown -->
<div id="notification-dropdown" class="notification-dropdown">
    <div class="notification-header">
        <h3><i class="fas fa-bell mr-2"></i>Notifications</h3>
        <button class="notification-close" id="notification-close" aria-label="Close notifications">
            <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <line x1="18" y1="6" x2="6" y2="18"></line>
                <line x1="6" y1="6" x2="18" y2="18"></line>
            </svg>
        </button>
    </div>
    
    <div class="notification-list">
        <?php if (!empty($notifications)): ?>
            <?php foreach ($notifications as $notification): ?>
                <a href="notifications.php#notification-<?php echo $notification['id']; ?>" class="notification-item">
                    <div class="notification-item-header">
                        <h4 class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></h4>
                        <span class="notification-time">
                            <?php 
                            $date = new DateTime($notification['created_at']);
                            echo $date->format('M j, g:i a');
                            ?>
                        </span>
                    </div>
                    <p class="notification-message">
                        <?php echo htmlspecialchars($notification['message']); ?>
                    </p>
                </a>
            <?php endforeach; ?>
        <?php else: ?>
            <div class="notification-item">
                <p class="notification-message" style="text-align: center; color: #6b7280;">
                    No new notifications
                </p>
            </div>
        <?php endif; ?>
    </div>
    
    <div class="notification-footer">
        <a href="notifications.php" class="view-all-link">
            View all notifications
            <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-left: 4px;">
                <line x1="5" y1="12" x2="19" y2="12"></line>
                <polyline points="12 5 19 12 12 19"></polyline>
            </svg>
        </a>
    </div>
</div>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const fab = document.getElementById('notification-fab');
    const dropdown = document.getElementById('notification-dropdown');
    const closeBtn = document.getElementById('notification-close');
    
    // Toggle dropdown when FAB is clicked
    if (fab && dropdown) {
        fab.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdown.classList.toggle('show');
        });
    }
    
    // Close dropdown when close button is clicked
    if (closeBtn && dropdown) {
        closeBtn.addEventListener('click', function(e) {
            e.stopPropagation();
            dropdown.classList.remove('show');
        });
    }
    
    // Close dropdown when clicking outside
    document.addEventListener('click', function(e) {
        if (dropdown && fab && !dropdown.contains(e.target) && e.target !== fab) {
            dropdown.classList.remove('show');
        }
    });
    
    // Close dropdown when pressing Escape key
    document.addEventListener('keydown', function(e) {
        if (e.key === 'Escape' && dropdown) {
            dropdown.classList.remove('show');
        }
    });
});
</script>
