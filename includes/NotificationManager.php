<?php
/**
 * News Notification Manager
 * 
 * Handles all news notification-related database operations using PDO
 */
class NotificationManager {
    /**
     * @var PDO Database connection
     */
    private $pdo;

    /**
     * Constructor
     * 
     * @param PDO $pdo PDO database connection
     * @throws InvalidArgumentException If $pdo is not a valid PDO instance
     */
    public function __construct(PDO $pdo) {
        if (!($pdo instanceof PDO)) {
            throw new InvalidArgumentException('Expected a PDO instance');
        }
        $this->pdo = $pdo;
    }

    /**
     * Get active news notifications
     * 
     * @param int $limit Maximum number of notifications to return
     * @param bool $stickyOnly Whether to return only sticky notifications
     * @param int $offset Offset for pagination
     * @param bool $includeNonSticky Whether to include non-sticky notifications
     * @return array Array of notification data
     * @throws PDOException If database error occurs
     */
    public function getActiveNotifications(int $limit = 10, bool $stickyOnly = false, int $offset = 0, bool $includeNonSticky = true): array {
        error_log("Fetching active notifications with limit: $limit, stickyOnly: " . ($stickyOnly ? 'true' : 'false') . ", offset: $offset");
        
        try {
            $sql = "SELECT * FROM news_notifications 
                    WHERE is_active = 1 
                    AND (start_date IS NULL OR start_date <= NOW()) 
                    AND (end_date IS NULL OR end_date >= NOW())";
            
            $params = [];
            
            // Add sticky filter if needed
            if ($stickyOnly) {
                $sql .= " AND is_sticky = 1";
            } else if (!$includeNonSticky) {
                // If not sticky only but includeNonSticky is false, only get non-sticky
                $sql .= " AND is_sticky = 0";
            }
            
            $sql .= " ORDER BY is_sticky DESC, created_at DESC LIMIT :limit OFFSET :offset";
            
            $stmt = $this->pdo->prepare($sql);
            $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
            $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
            $stmt->execute();
            
            $notifications = $stmt->fetchAll(PDO::FETCH_ASSOC);
            error_log("Found " . count($notifications) . " active notifications");
            
            return $notifications;
            
        } catch (PDOException $e) {
            error_log("Error in getActiveNotifications: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get a single notification by ID
     * 
     * @param int $id Notification ID
     * @return array|null Notification data or null if not found
     * @throws PDOException If database error occurs
     */
    public function getNotification(int $id): ?array {
        $sql = "SELECT * FROM news_notifications WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute([':id' => $id]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
    }
    
    /**
     * Create a news notification (convenience method for news articles)
     * 
     * @param string $title Notification title (will be prefixed with 'New Article: ' if not already)
     * @param string $message Notification message (first 150 chars of content)
     * @param int $news_id Related news article ID
     * @param bool $isActive Whether the notification is active
     * @param bool $isSticky Whether the notification should stick to the top
     * @param int $daysActive Number of days to keep the notification active (0 for no end date)
     * @return int|bool The ID of the created notification or false on failure
     */
    public function createNewsNotification(
        string $title,
        string $message,
        int $news_id,
        bool $isActive = true,
        bool $isSticky = true,
        int $daysActive = 7
    ) {
        error_log("createNewsNotification called with title: $title, news_id: $news_id");
        
        // Add prefix if not already present
        if (strpos($title, 'New Article:') !== 0) {
            $title = "New Article: $title";
            error_log("Added prefix to title: $title");
        }
        
        // Set end date if daysActive is specified
        $endDate = null;
        if ($daysActive > 0) {
            $endDate = date('Y-m-d H:i:s', strtotime("+{$daysActive} days"));
            error_log("Set end date to: $endDate");
        }
            
        return $this->createNotification(
            $title,
            $message,
            $news_id,
            $isActive,
            $isSticky,
            null, // start now
            $endDate
        );
    }
    
    /**
     * Create a new notification
     * 
     * @param string $title Notification title
     * @param string $message Notification message
     * @param int|null $news_id Related news article ID (optional)
     * @param bool $isActive Whether the notification is active
     * @param bool $isSticky Whether the notification is sticky
     * @param string|null $startDate When to start showing (null for immediately)
     * @param string|null $endDate When to stop showing (null for no end)
     * @return int|bool The ID of the created notification or false on failure
     * @throws PDOException If database error occurs
     */
    public function createNotification(
        string $title, 
        string $message, 
        ?int $news_id = null, 
        bool $isActive = true, 
        bool $isSticky = false,
        ?string $startDate = null,
        ?string $endDate = null
    ) {
        error_log("createNotification - Preparing to insert notification");
        error_log("Title: $title");
        error_log("Message: " . substr($message, 0, 50) . (strlen($message) > 50 ? '...' : ''));
        error_log("News ID: " . ($news_id ?? 'null'));
        
        $sql = "INSERT INTO news_notifications 
                (title, message, news_id, is_active, is_sticky, start_date, end_date, created_at) 
                VALUES (:title, :message, :news_id, :is_active, :is_sticky, :start_date, :end_date, NOW())";
                
        try {
            $stmt = $this->pdo->prepare($sql);
            $params = [
                ':title' => $title,
                ':message' => $message,
                ':news_id' => $news_id,
                ':is_active' => (int)$isActive,
                ':is_sticky' => (int)$isSticky,
                ':start_date' => $startDate,
                ':end_date' => $endDate
            ];
            
            error_log("SQL Params: " . print_r($params, true));
            
            $result = $stmt->execute($params);
            
            if ($result) {
                $newId = (int)$this->pdo->lastInsertId();
                error_log("Notification created successfully with ID: $newId");
                return $newId;
            } else {
                $error = $stmt->errorInfo();
                error_log("Failed to create notification. Error: " . print_r($error, true));
                return false;
            }
        } catch (PDOException $e) {
            error_log("PDO Exception in createNotification: " . $e->getMessage());
            error_log("SQL: $sql");
            throw $e;
        }
    }
    
    /**
     * Update an existing notification
     * 
     * @param int $id Notification ID
     * @param array $data Associative array of fields to update
     * @return bool True on success, false on failure
     * @throws PDOException If database error occurs
     */
    public function updateNotification(int $id, array $data): bool {
        $allowedFields = ['title', 'message', 'news_id', 'is_active', 'is_sticky', 'start_date', 'end_date'];
        $updates = [];
        $params = [':id' => $id];
        
        foreach ($data as $field => $value) {
            if (in_array($field, $allowedFields)) {
                $updates[] = "$field = :$field";
                $params[":$field"] = $value;
            }
        }
        
        if (empty($updates)) {
            return false;
        }
        
        $sql = "UPDATE news_notifications SET " . implode(', ', $updates) . " WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        
        return $stmt->execute($params);
    }
    
    /**
     * Delete a notification
     * 
     * @param int $id Notification ID
     * @return bool True on success, false on failure
     * @throws PDOException If database error occurs
     */
    public function deleteNotification(int $id): bool {
        $sql = "DELETE FROM news_notifications WHERE id = :id";
        $stmt = $this->pdo->prepare($sql);
        return $stmt->execute([':id' => $id]);
    }
    
    /**
     * Delete notifications by news article ID
     * 
     * @param int $newsId The ID of the news article
     * @return int Number of notifications deleted
     * @throws PDOException If database error occurs
     */
    public function deleteNotificationsByNewsId(int $newsId): int {
        $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        try {
            $sql = "DELETE FROM news_notifications WHERE news_id = :news_id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':news_id' => $newsId]);
            return $stmt->rowCount();
        } catch (Exception $e) {
            error_log("Error deleting notifications by news ID: " . $e->getMessage());
            return 0;
        }
    }
    
    /**
     * Get all notifications
     * 
     * @return array Array of notifications
     */
    public function getAllNotifications(): array {
        try {
            $sql = "SELECT * FROM news_notifications ORDER BY created_at DESC";
            $stmt = $this->pdo->query($sql);
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (Exception $e) {
            error_log("Error getting all notifications: " . $e->getMessage());
            return [];
        }
    }
    
    /**
     * Get a single notification by ID
     * 
     * @param int $id Notification ID
     * @return array|null Notification data or null if not found
     */
    public function getNotificationById(int $id): ?array {
        try {
            $sql = "SELECT * FROM news_notifications WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            $stmt->execute([':id' => $id]);
            return $stmt->fetch(PDO::FETCH_ASSOC) ?: null;
        } catch (Exception $e) {
            error_log("Error getting notification by ID: " . $e->getMessage());
            return null;
        }
    }
    
    /**
     * Add a new notification
     * 
     * @param array $data Notification data
     * @return int|bool New notification ID on success, false on failure
     */
    public function addNotification(array $data) {
        try {
            $sql = "INSERT INTO news_notifications (
                title, 
                message, 
                is_active, 
                is_sticky, 
                news_id, 
                start_date, 
                end_date,
                created_at
            ) VALUES (
                :title,
                :message,
                :is_active,
                :is_sticky,
                :news_id,
                :start_date,
                :end_date,
                NOW()
            )";
            
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([
                ':title' => $data['title'],
                ':message' => $data['message'],
                ':is_active' => $data['is_active'] ?? 1,
                ':is_sticky' => $data['is_sticky'] ?? 0,
                ':news_id' => $data['news_id'] ?? null,
                ':start_date' => !empty($data['start_date']) ? $data['start_date'] : null,
                ':end_date' => !empty($data['end_date']) ? $data['end_date'] : null
            ]);
            
            return $result ? $this->pdo->lastInsertId() : false;
            
        } catch (Exception $e) {
            error_log("Error adding notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update an existing notification with full data replacement
     * 
     * @param int $id Notification ID
     * @param array $data Updated notification data
     * @return bool True on success, false on failure
     */
    public function updateNotificationFull(int $id, array $data): bool {
        try {
            $sql = "UPDATE news_notifications SET
                title = :title,
                message = :message,
                is_active = :is_active,
                is_sticky = :is_sticky,
                news_id = :news_id,
                start_date = :start_date,
                end_date = :end_date,
                updated_at = NOW()
                WHERE id = :id";
                
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([
                ':id' => $id,
                ':title' => $data['title'],
                ':message' => $data['message'],
                ':is_active' => $data['is_active'] ?? 1,
                ':is_sticky' => $data['is_sticky'] ?? 0,
                ':news_id' => $data['news_id'] ?? null,
                ':start_date' => !empty($data['start_date']) ? $data['start_date'] : null,
                ':end_date' => !empty($data['end_date']) ? $data['end_date'] : null
            ]);
            
        } catch (Exception $e) {
            error_log("Error updating notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Delete a notification with error handling
     * 
     * @param int $id Notification ID
     * @return bool True on success, false on failure
     */
    public function deleteNotificationSafe(int $id): bool {
        try {
            $sql = "DELETE FROM news_notifications WHERE id = :id";
            $stmt = $this->pdo->prepare($sql);
            return $stmt->execute([':id' => $id]);
        } catch (Exception $e) {
            error_log("Error deleting notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Get all notifications with pagination
     * 
     * @param int $limit Number of notifications per page
     * @param int $page Page number
     * @return array Array containing 'notifications' and 'total' count
     * @throws PDOException If database error occurs
     */
    public function getAllNotificationsPaginated(int $limit = 10, int $page = 1): array {
        $offset = ($page - 1) * $limit;
        
        // Get total count
        $countStmt = $this->pdo->query("SELECT COUNT(*) FROM news_notifications");
        $total = (int)$countStmt->fetchColumn();
        
        // Get paginated results
        $sql = "SELECT * FROM news_notifications ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        $stmt = $this->pdo->prepare($sql);
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        
        return [
            'notifications' => $stmt->fetchAll(PDO::FETCH_ASSOC),
            'total' => $total,
            'total_pages' => ceil($total / $limit)
        ];
    }
    
    /**
     * Toggle notification active status
     * 
     * @param int $id Notification ID
     * @return bool New active status or false on failure
     * @throws PDOException If database error occurs
     */
    public function toggleActive(int $id): bool {
        $this->pdo->beginTransaction();
        
        try {
            // Get current status
            $stmt = $this->pdo->prepare("SELECT is_active FROM news_notifications WHERE id = :id FOR UPDATE");
            $stmt->execute([':id' => $id]);
            $current = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$current) {
                throw new Exception('Notification not found');
            }
            
            $newStatus = $current['is_active'] ? 0 : 1;
            
            // Update status
            $updateStmt = $this->pdo->prepare("UPDATE news_notifications SET is_active = :status WHERE id = :id");
            $updateStmt->execute([
                ':status' => $newStatus,
                ':id' => $id
            ]);
            
            $this->pdo->commit();
            return $newStatus === 1;
            
        } catch (Exception $e) {
            $this->pdo->rollBack();
            throw $e;
        }
    }
    
    /**
     * Deactivate a notification by entity type and ID
     * 
     * @param string $entityType Type of entity (e.g., 'news')
     * @param int $entityId Entity ID
     * @return bool True if deactivation was successful
     */
    public function deactivateNotification(string $entityType, int $entityId): bool {
        try {
            $sql = "UPDATE news_notifications 
                    SET is_active = 0, updated_at = NOW() 
                    WHERE entity_type = :entity_type AND entity_id = :entity_id";
                    
            $stmt = $this->pdo->prepare($sql);
            $result = $stmt->execute([
                ':entity_type' => $entityType,
                ':entity_id' => $entityId
            ]);
            
            return $result && $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            error_log("Error deactivating notification: " . $e->getMessage());
            return false;
        }
    }
    
    /**
     * Update a news notification
     * 
     * @param int $id Notification ID
     * @param string $title Notification title
     * @param string $message Notification message
     * @param bool $isActive Whether the notification is active
     * @param bool $isSticky Whether the notification is sticky
     * @param int $daysActive Number of days to keep the notification active
     * @return bool True on success
     */
    public function updateNewsNotification(
        int $id,
        string $title,
        string $message,
        bool $isActive = true,
        bool $isSticky = true,
        int $daysActive = 7
    ): bool {
        try {
            // Add prefix if not already present
            if (strpos($title, 'New Article:') !== 0) {
                $title = "New Article: $title";
            }
            
            // Calculate end date
            $endDate = $daysActive > 0 
                ? date('Y-m-d H:i:s', strtotime("+{$daysActive} days")) 
                : null;
            
            $data = [
                'title' => $title,
                'message' => $message,
                'is_active' => (int)$isActive,
                'is_sticky' => (int)$isSticky,
                'end_date' => $endDate,
                'updated_at' => date('Y-m-d H:i:s')
            ];
            
            return $this->updateNotificationFull($id, $data);
        } catch (Exception $e) {
            error_log("Error updating news notification: " . $e->getMessage());
            return false;
        }
    }
}
