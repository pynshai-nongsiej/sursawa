<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);
ini_set('log_errors', 1);
ini_set('error_log', __DIR__ . '/../logs/php_errors.log');

// Create logs directory if it doesn't exist
if (!is_dir(__DIR__ . '/../logs')) {
    mkdir(__DIR__ . '/../logs', 0755, true);
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// Simple error handler
set_exception_handler(function($e) {
    error_log("Uncaught exception: " . $e->getMessage() . " in " . $e->getFile() . " on line " . $e->getLine());
    if (php_sapi_name() === 'cli') {
        echo "Error: " . $e->getMessage() . "\n";
        echo "File: " . $e->getFile() . " on line " . $e->getLine() . "\n";
    } else {
        header('Content-Type: text/html; charset=UTF-8');
        http_response_code(500);
        ?>
        <!DOCTYPE html>
        <html>
        <head>
            <title>Error</title>
            <style>
                body { font-family: Arial, sans-serif; line-height: 1.6; margin: 0; padding: 20px; color: #333; }
                .error-container { max-width: 800px; margin: 50px auto; padding: 20px; border: 1px solid #ddd; border-radius: 5px; background: #f9f9f9; }
                h1 { color: #d32f2f; margin-top: 0; }
                pre { background: #f0f0f0; padding: 10px; border-radius: 3px; overflow-x: auto; }
            </style>
        </head>
        <body>
            <div class="error-container">
                <h1>An error occurred</h1>
                <p><strong>Message:</strong> <?php echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>File:</strong> <?php echo htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8'); ?> on line <?php echo $e->getLine(); ?></p>
                <pre><?php echo htmlspecialchars($e->getTraceAsString(), ENT_QUOTES, 'UTF-8'); ?></pre>
            </div>
        </body>
        </html>
        <?php
    }
    exit(1);
});

// Log start of script execution
error_log("Starting notifications.php execution");

try {
    error_log("Starting database configuration");
    // Include database configuration
    $config_path = __DIR__ . '/db/config.php';
    error_log("Looking for config file at: " . $config_path);
    if (!file_exists($config_path)) {
        throw new Exception('Database configuration file not found at: ' . $config_path);
    }
    require_once $config_path;
    error_log("Config file included successfully");
    
    // Check if PDO connection was established
    if (!isset($pdo)) {
        throw new Exception('$pdo variable is not set');
    }
    if (!($pdo instanceof PDO)) {
        throw new Exception('$pdo is not a valid PDO instance');
    }
    error_log("PDO connection verified");
    
    // Include NotificationManager
    $manager_path = __DIR__ . '/includes/NotificationManager.php';
    error_log("Looking for NotificationManager at: " . $manager_path);
    if (!file_exists($manager_path)) {
        throw new Exception('NotificationManager not found at: ' . $manager_path);
    }
    require_once $manager_path;
    error_log("NotificationManager included successfully");

    // Initialize NotificationManager with the existing PDO connection
    error_log("Initializing NotificationManager");
    try {
        $notificationManager = new NotificationManager($pdo);
        error_log("NotificationManager initialized successfully");
    } catch (Exception $e) {
        error_log("Error initializing NotificationManager: " . $e->getMessage());
        throw new Exception('Failed to initialize NotificationManager: ' . $e->getMessage());
    }
    
    // Verify notification manager was created
    if (!isset($notificationManager)) {
        throw new Exception('NotificationManager variable is not set');
    }
    if (!($notificationManager instanceof NotificationManager)) {
        throw new Exception('NotificationManager is not a valid instance of NotificationManager');
    }

    // Get pagination parameters
    $page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
    $per_page = 10;
    $offset = ($page - 1) * $per_page;
    error_log("Pagination - Page: $page, Per Page: $per_page, Offset: $offset");

    // Debug: Check if methods exist
    error_log("Checking if getActiveNotifications method exists");
    if (!method_exists($notificationManager, 'getActiveNotifications')) {
        throw new Exception('getActiveNotifications method not found in NotificationManager');
    }
    error_log("getActiveNotifications method exists");

    // Get active notifications
    error_log("Fetching active notifications...");
    try {
        $notifications = $notificationManager->getActiveNotifications($per_page, false, $offset);
        error_log("Fetched " . count($notifications) . " notifications");
        
        if ($notifications === false) {
            throw new Exception('getActiveNotifications returned false');
        }
    } catch (Exception $e) {
        error_log("Error fetching notifications: " . $e->getMessage());
        throw new Exception('Failed to fetch notifications: ' . $e->getMessage());
    }

    // Debug: Check if methods exist
    if (!method_exists($notificationManager, 'getAllNotificationsPaginated')) {
        throw new Exception('getAllNotificationsPaginated method not found in NotificationManager');
    }

    // Get total count for pagination
    $result = $notificationManager->getAllNotificationsPaginated($per_page, $page);
    if (!is_array($result)) {
        throw new Exception('Invalid response from getAllNotificationsPaginated: ' . gettype($result));
    }
    
    if (!isset($result['total']) || !isset($result['total_pages'])) {
        throw new Exception('Missing pagination data in response. Got: ' . json_encode($result));
    }
    
    $total_notifications = (int)$result['total'];
    $total_pages = (int)$result['total_pages'];
    
    // Debug output
    error_log('Notifications count: ' . count($notifications));
    error_log('Total notifications: ' . $total_notifications);
    error_log('Total pages: ' . $total_pages);

    // Set page title and additional styles
    $pageTitle = 'Notifications | Sursawa Khasi';
    $additionalStyles = '
        <style>
            /* General Page Styles */
            body {
                background-color: var(--bg-color, #f0f9ff); /* Fallback background color */
                color: var(--text-color, #1e293b); /* Fallback text color */
                font-family: "Inter", -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, "Helvetica Neue", Arial, sans-serif;
                line-height: 1.6;
            }

            /* Main Container for the whole page content */
            .main-page-container { /* Renamed from .main-container to avoid conflict if used elsewhere */
                max-width: 1200px;
                margin: 0 auto;
                padding: 2rem 1rem; /* Add some padding */
            }
            
            .page-header {
                margin-bottom: 2.5rem; /* Increased bottom margin */
                text-align: center;
            }
        
            .page-title {
                font-size: 2.5rem; /* Adjusted for better hierarchy */
                font-weight: 700;
                color: var(--primary-color, #0ea5e9); /* Fallback primary color */
                margin-bottom: 0.75rem; /* Increased bottom margin */
            }
            
            .page-subtitle {
                color: var(--text-muted, #64748b); /* Fallback muted text color */
                font-size: 1.125rem;
                max-width: 600px;
                margin: 0 auto 2rem auto; /* Added bottom margin */
            }
            
            /* Container for the notifications section */
            .notifications-section-container {
                background: rgba(255, 255, 255, 0.7);
                backdrop-filter: blur(12px) saturate(180%);
                -webkit-backdrop-filter: blur(12px) saturate(180%);
                border-radius: 1.5rem;
                box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.15);
                border: 1px solid rgba(255, 255, 255, 0.5);
                max-width: 1200px;
                margin: 3rem auto;
                padding: 3rem;
            }
            
            .notifications-grid {
                display: grid;
                grid-template-columns: 1fr;
                gap: 4rem !important; /* Significantly increased gap */
                padding: 1.5rem; /* Increased padding */
            }
            
            @media (min-width: 768px) {
                .notifications-grid {
                    grid-template-columns: repeat(2, 1fr);
                    gap: 4rem !important; /* Significantly increased gap */
                    padding: 2rem; /* Increased padding */
                }
            }
            
            /* Individual Notification Card */
            .notification-card {
                background: rgba(255, 255, 255, 0.7);
                border-radius: 1rem;
                border: 1px solid rgba(255, 255, 255, 0.3);
                overflow: hidden;
                transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
                box-shadow: 0 8px 32px 0 rgba(31, 38, 135, 0.1);
                backdrop-filter: blur(10px);
                -webkit-backdrop-filter: blur(10px);
                display: flex;
                flex-direction: column;
                cursor: pointer;
                margin-bottom: 4rem !important; /* Significantly increased bottom margin */
                height: 100%;
                position: relative;
                z-index: 1;
            }
            
            .notification-card::before {
                content: "";
                position: absolute;
                top: 0;
                left: 0;
                right: 0;
                bottom: 0;
                background: linear-gradient(135deg, rgba(255, 255, 255, 0.4) 0%, rgba(255, 255, 255, 0.1) 100%);
                z-index: -1;
                border-radius: 1rem;
            }
            
            .notification-card:hover {
                transform: translateY(-5px);
                box-shadow: 0 12px 28px rgba(31, 38, 135, 0.15);
                border-color: rgba(255, 255, 255, 0.5);
                background: rgba(255, 255, 255, 0.85);
            }
            
            .notification-content-wrapper {
                padding: 2rem;
                flex-grow: 1;
                display: flex;
                flex-direction: column;
                gap: 1.25rem;
                position: relative;
                z-index: 2;
            }

            .notification-title {
                font-size: 1.2rem;
                font-weight: 600;
                color: var(--text-color, #1e293b);
                margin: 0;
                line-height: 1.4;
                margin-bottom: 0.5rem;
                letter-spacing: -0.01em;
            }
            
            .notification-body {
                color: var(--text-color-secondary, #334155); /* Fallback secondary text color */
                line-height: 1.7; /* Increased line height for readability */
                flex-grow: 1; /* Allow body to take available space */
                /* No padding here, as its on notification-content-wrapper */
            }

            
            .notification-meta {
                display: flex;
                justify-content: space-between;
                align-items: center;
                padding: 1.5rem 2rem;
                margin: 1rem 0 0;
                border-top: 1px solid rgba(255, 255, 255, 0.5);
                font-size: 0.8125rem;
                color: #4b5563;
                background: rgba(248, 250, 252, 0.7);
                backdrop-filter: blur(8px);
                -webkit-backdrop-filter: blur(8px);
            }
            
            .notification-date {
                display: flex;
                align-items: center;
                gap: 0.5rem;
                color: #64748b;
                font-size: 0.8125rem;
            }
            .notification-date i {
                color: var(--primary-color, #0ea5e9);
            }

            .read-more-badge { /* Styling for the "Read more" part */
                font-weight: 500;
                padding: 0.35em 0.75em;
                border-radius: 6px;
                font-size: 0.8rem;
                background-color: var(--primary-light, #e0f2fe);
                color: var(--primary-color, #0284c7);
                transition: background-color 0.2s ease, color 0.2s ease;
            }
            .read-more-badge:hover {
                background-color: var(--primary-color, #0ea5e9);
                color: white;
            }
            
            .empty-state {
                text-align: center;
                padding: 3rem 1rem;
                grid-column: 1 / -1; /* Span across all columns in grid */
                background-color: #f8fafc; /* Light background for empty state */
                border-radius: 0.75rem;
            }
            
            .empty-state i {
                font-size: 3rem; /* Larger icon */
                color: var(--primary-color, #0ea5e9);
                margin-bottom: 1.5rem; /* Increased margin */
                opacity: 0.7;
            }
            
            .empty-state h5 {
                font-size: 1.35rem; /* Slightly larger heading */
                color: var(--text-color, #1e293b);
                margin-bottom: 0.75rem;
            }
            
            .empty-state p {
                color: var(--text-muted, #64748b);
                margin: 0;
                font-size: 1rem;
            }

            /* Pagination Styles */
            .pagination {
                margin-top: 3rem;
                display: flex; /* Added for proper centering if not already a flex container */
                justify-content: center;
                list-style: none; /* Remove default list styles */
                padding: 0;
            }
            .page-item.active .page-link {
                background-color: var(--primary-color, #0ea5e9);
                border-color: var(--primary-color, #0ea5e9);
                color: white;
            }
            .page-link {
                color: var(--primary-color, #0ea5e9);
                border: 1px solid #e2e8f0;
                padding: 0.5rem 1rem;
                margin: 0 0.25rem;
                border-radius: 6px;
                transition: all 0.2s ease;
                text-decoration: none; /* Ensure no underline */
            }
            .page-link:hover {
                background-color: var(--primary-light, #e0f2fe);
                color: var(--primary-hover, #0284c7); /* Fallback primary hover color */
                border-color: var(--primary-border, #bae6fd); /* Fallback primary border color */
            }
            .page-item.disabled .page-link {
                color: #cbd5e0;
                pointer-events: none;
                background-color: #f8fafc;
                border-color: #e2e8f0;
            }
            
            /* Modal Styles */
            .modal-content {
                border: none;
                border-radius: 12px;
                overflow: hidden;
                box-shadow: 0 10px 40px rgba(0,0,0,0.15);
            }
            .modal-header {
                background: linear-gradient(135deg, var(--primary-color, #0ea5e9) 0%, var(--primary-hover, #0284c7) 100%);
                color: white;
                border: none;
                padding: 1.25rem 1.5rem;
            }
            .modal-header .btn-close {
                filter: brightness(0) invert(1);
                opacity: 0.8;
            }
            .modal-header .btn-close:hover {
                opacity: 1;
            }
            .modal-title {
                font-weight: 600;
                font-size: 1.25rem;
            }
            .modal-body {
                padding: 1.75rem;
                color: var(--text-color, #1e293b);
                line-height: 1.7;
            }
            .modal-body #notificationTime {
                font-size: 0.9rem;
                color: var(--text-muted, #64748b);
            }
            .modal-body #notificationBadge .badge { /* Style badges within modal */
                font-size: 0.75rem;
                padding: 0.4em 0.7em;
            }
            .badge-new {
                background-color: var(--primary-color, #0ea5e9);
                color: white;
            }
            .badge-important {
                background-color: #f59e0b; /* Amber color for important */
                color: #1f2937; /* Dark text for better contrast on amber */
            }
            .modal-footer { /* Optional: if you add a footer to the modal */
                border-top: 1px solid #e2e8f0;
                padding: 1rem 1.5rem;
                background-color: #f8fafc;
            }
            
            /* Responsive adjustments */
            @media (max-width: 768px) {
                .main-page-container {
                    padding: 1.5rem 0.75rem;
                }
                .notifications-section-container {
                    padding: 1.5rem;
                }
                .notifications-grid {
                    grid-template-columns: 1fr; /* Single column on smaller screens */
                    gap: 1.5rem;
                }
                .page-title {
                    font-size: 2rem; /* Adjust page title for mobile */
                }
                .page-subtitle {
                    font-size: 1rem;
                }
                .notification-content-wrapper { /* Adjust padding for mobile */
                    padding: 1rem;
                }
                .notification-title {
                    font-size: 1.1rem; /* Adjust title size for mobile */
                }
                .notification-body {
                    /* No padding here, as its on notification-content-wrapper */
                }
                .modal-dialog { /* Ensure modal is not too wide on small screens */
                    margin: 0.5rem; 
                }
            }
        </style>
    ';

// Include header
    // Include header after setting all variables
    include __DIR__ . '/components/header.php';
    ?>

    <div class="min-h-screen bg-gradient-to-br from-cyan-50 to-blue-50 py-12 px-4 sm:px-6 lg:px-8 main-page-container">
        <div class="page-header mb-12">
            <h1 class="page-title">Latest Updates</h1>
        </div>

        <div class="notifications-section-container"> 
            <?php if (empty($notifications)): ?>
                <div class="empty-state">
                    <i class="far fa-bell-slash"></i> <h5>No notifications yet</h5>
                    <p>When you get notifications, they'll appear here.</p>
                </div>
            <?php else: ?>
                <div class="modal fade" id="notificationModal" tabindex="-1" aria-labelledby="notificationModalLabel" aria-hidden="true">
                    <div class="modal-dialog modal-dialog-centered modal-lg"> <div class="modal-content">
                            <div class="modal-header">
                                <h5 class="modal-title" id="notificationModalLabel"></h5>
                                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
                            </div>
                            <div class="modal-body">
                                <div class="d-flex align-items-center mb-3">
                                    <small id="notificationTime"></small> <span id="notificationBadge" class="ms-auto"></span> </div>
                                <div id="notificationContent" class="mt-2"></div> </div>
                        </div>
                    </div>
                </div>

                <div class="notifications-grid">
                    <?php foreach ($notifications as $notification): 
                        $date = new DateTime($notification['created_at']);
                        $isNew = (time() - $date->getTimestamp()) < (60 * 60 * 24 * 3); // New if less than 3 days old
                        $truncatedMessage = strlen($notification['message']) > 150 ? // Shorter truncation for card view
                            substr($notification['message'], 0, 150) . '...' : $notification['message'];
                    ?>
                        <div class="notification-card" 
                             data-bs-toggle="modal" 
                             data-bs-target="#notificationModal"
                             data-title="<?php echo htmlspecialchars($notification['title'], ENT_QUOTES); ?>"
                             data-content="<?php echo htmlspecialchars($notification['message'], ENT_QUOTES); ?>"
                             data-time="<?php echo $date->format('F j, Y \a\t g:i A'); ?>" /* More readable date format */
                             data-is-new="<?php echo $isNew ? 'true' : 'false'; ?>"
                             data-is-sticky="<?php echo $notification['is_sticky'] ? 'true' : 'false'; ?>">
                            
                            <div class="notification-content-wrapper">
                                <h3 class="notification-title"><?php echo htmlspecialchars($notification['title']); ?></h3>
                                <div class="notification-body">
                                    <?php echo nl2br(htmlspecialchars($truncatedMessage)); ?>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>

                <?php if ($total_pages > 1): ?>
                    <nav aria-label="Page navigation example" class="mt-8 d-flex justify-content-center"> <ul class="pagination">
                            <?php if ($page > 1): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=1" aria-label="First">
                                        <span aria-hidden="true">&laquo;&laquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page - 1; ?>" aria-label="Previous">
                                        <span aria-hidden="true">&laquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>

                            <?php
                            $start = max(1, $page - 2);
                            $end = min($start + 4, $total_pages);
                            if ($total_pages <= 5) { // If 5 or less pages, show all
                                $start = 1;
                                $end = $total_pages;
                            } else { // Complex logic for more pages
                                if ($page <= 3) {
                                    $start = 1;
                                    $end = 5;
                                } elseif ($page >= $total_pages - 2) {
                                    $start = $total_pages - 4;
                                    $end = $total_pages;
                                } else {
                                    $start = $page - 2;
                                    $end = $page + 2;
                                }
                            }
                            
                            if ($start > 1): ?>
                                <li class="page-item"><a class="page-link" href="?page=1">1</a></li>
                                <?php if ($start > 2): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                            <?php endif; ?>

                            <?php for ($i = $start; $i <= $end; $i++): ?>
                                <li class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                                    <a class="page-link" href="?page=<?php echo $i; ?>"><?php echo $i; ?></a>
                                </li>
                            <?php endfor; ?>

                            <?php if ($end < $total_pages): ?>
                                <?php if ($end < $total_pages - 1): ?>
                                    <li class="page-item disabled"><span class="page-link">...</span></li>
                                <?php endif; ?>
                                <li class="page-item"><a class="page-link" href="?page=<?php echo $total_pages; ?>"><?php echo $total_pages; ?></a></li>
                            <?php endif; ?>

                            <?php if ($page < $total_pages): ?>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $page + 1; ?>" aria-label="Next">
                                        <span aria-hidden="true">&raquo;</span>
                                    </a>
                                </li>
                                <li class="page-item">
                                    <a class="page-link" href="?page=<?php echo $total_pages; ?>" aria-label="Last">
                                        <span aria-hidden="true">&raquo;&raquo;</span>
                                    </a>
                                </li>
                            <?php endif; ?>
                        </ul>
                    </nav>
                <?php endif; ?>
            <?php endif; ?>
        </div> </div> <script>
document.addEventListener("DOMContentLoaded", function() {
    const modalElement = document.getElementById('notificationModal');
    if (!modalElement) {
        console.error("Notification modal element not found!");
        return;
    }
    const modal = new bootstrap.Modal(modalElement);
    
    document.querySelectorAll('.notification-card').forEach(card => {
        card.addEventListener('click', function() {
            const title = this.dataset.title || 'Notification Details'; // Use dataset for cleaner access
            const content = this.dataset.content || 'No content available.';
            const time = this.dataset.time || 'Time not specified';
            const isNew = this.dataset.isNew === 'true';
            const isSticky = this.dataset.isSticky === 'true';
            
            // Update modal content
            const modalTitleEl = document.getElementById('notificationModalLabel');
            if (modalTitleEl) modalTitleEl.textContent = title;
            
            const modalContentEl = document.getElementById('notificationContent');
            if (modalContentEl) modalContentEl.innerHTML = content.replace(/\n/g, '<br>'); // nl2br equivalent
            
            const modalTimeEl = document.getElementById('notificationTime');
            if (modalTimeEl) modalTimeEl.textContent = time;
            
            // Update badges
            const badgeContainer = document.getElementById('notificationBadge');
            if (badgeContainer) {
                badgeContainer.innerHTML = ''; // Clear previous badges
                
                if (isSticky) { // Show important badge first if sticky
                    const stickyBadge = document.createElement('span');
                    stickyBadge.className = 'badge badge-important me-2'; // Added me-2 for spacing
                    stickyBadge.innerHTML = '<i class="fas fa-thumbtack me-1"></i> Important'; // Ensure Font Awesome
                    badgeContainer.appendChild(stickyBadge);
                }

                if (isNew) {
                    const newBadge = document.createElement('span');
                    newBadge.className = 'badge badge-new';
                    newBadge.textContent = 'New';
                    badgeContainer.appendChild(newBadge);
                }
            }
            
            // Show modal
            modal.show();
        });
    });
});
</script>

<?php
} catch (Exception $e) {
    // Output error message with proper HTML structure
    // This error handling part remains largely the same, but ensure it's robust.
    // Consider logging errors to a file in a production environment.
    ?>
    <!DOCTYPE html>
    <html lang="en">
    <head>
        <meta charset="UTF-8">
        <meta name="viewport" content="width=device-width, initial-scale=1.0">
        <title>Error - Sursawa Khasi</title>
        <style>
            body { 
                font-family: -apple-system, BlinkMacSystemFont, "Segoe UI", Roboto, sans-serif;
                line-height: 1.6;
                color: #1f2937;
                background-color: #f3f4f6;
                padding: 1rem;
                display: flex;
                align-items: center;
                justify-content: center;
                min-height: 100vh;
                margin: 0;
            }
            .error-container {
                max-width: 800px;
                width: 100%;
                padding: 2rem;
                background: white;
                border-radius: 0.5rem;
                box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
                text-align: left;
            }
            .error-title {
                color: #dc2626; /* Red-600 */
                font-size: 1.5rem;
                font-weight: 600;
                margin-bottom: 1rem;
                border-bottom: 1px solid #e5e7eb; /* Gray-200 */
                padding-bottom: 0.75rem;
            }
            .error-message {
                background: #fef2f2; /* Red-50 */
                color: #991b1b; /* Red-800 */
                padding: 1rem;
                border-radius: 0.375rem;
                border-left: 4px solid #f87171; /* Red-400 */
                margin: 1rem 0;
                font-family: "SFMono-Regular", Consolas, "Liberation Mono", Menlo, Courier, monospace;
                white-space: pre-wrap;
                word-break: break-word;
                font-size: 0.9rem;
            }
            .error-details {
                margin-top: 1.5rem;
                font-size: 0.875rem;
                color: #4b5563; /* Gray-600 */
            }
            .error-details p {
                margin-bottom: 0.5rem;
            }
            .error-details strong {
                color: #1f2937; /* Gray-800 */
            }
        </style>
    </head>
    <body>
        <div class="error-container">
            <h1 class="error-title">An Error Occurred</h1>
            <p>We're sorry, but something went wrong while trying to display this page.</p>
            <div class="error-message">
                <?php echo htmlspecialchars($e->getMessage(), ENT_QUOTES, 'UTF-8'); ?>
            </div>
            <?php if (defined('DEBUG_MODE') && DEBUG_MODE === true): // Only show details if in a debug mode ?>
            <div class="error-details">
                <p><strong>File:</strong> <?php echo htmlspecialchars($e->getFile(), ENT_QUOTES, 'UTF-8'); ?></p>
                <p><strong>Line:</strong> <?php echo htmlspecialchars($e->getLine(), ENT_QUOTES, 'UTF-8'); ?></p>
                </div>
            <?php endif; ?>
            <p style="margin-top: 1.5rem; text-align: center;">
                <a href="/" style="color: var(--primary-color, #0ea5e9); text-decoration: none;">Go back to Homepage</a>
            </p>
        </div>
    </body>
    </html>
    <?php
}

// Always include footer if it exists
$footer_path = __DIR__ . '/components/footer.php';
if (file_exists($footer_path)) {
    include $footer_path;
}
?>