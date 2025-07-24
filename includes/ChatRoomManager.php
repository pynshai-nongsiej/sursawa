<?php
class ChatRoomManager {
    private $conn;

    public function __construct($db_connection) {
        $this->conn = $db_connection;
    }

    /**
     * Create a new chat room
     * 
     * @param string $name Room name
     * @param string $description Room description
     * @param int $created_by User ID of the creator
     * @param string $type Room type (public, private, group)
     * @param int $max_members Maximum number of members (0 for unlimited)
     * @return array Result with status and room data or error message
     */
    public function createRoom($name, $description, $created_by, $type = 'public', $max_members = 0) {
        // Map the type to match the database enum
        $join_type = 'open'; // Default to open
        $premium_only = 0;   // Default to not premium only
        
        // Convert type to match database schema
        if ($type === 'private') {
            $join_type = 'invite_only';
        } elseif ($type === 'group') {
            $join_type = 'approval';
        }

        $inTransaction = $this->conn->inTransaction();
        
        try {
            if (!$inTransaction) {
                $this->conn->beginTransaction();
            }
            
            // Insert room - removed created_at as it's auto-set by MySQL
            $sql = "INSERT INTO chat_rooms (name, description, join_type, premium_only, created_by) 
                    VALUES (:name, :description, :join_type, :premium_only, :created_by)";
            
            $stmt = $this->conn->prepare($sql);
            $stmt->execute([
                ':name' => $name,
                ':description' => $description,
                ':join_type' => $join_type,
                ':premium_only' => $premium_only,
                ':created_by' => $created_by
            ]);
            
            $room_id = $this->conn->lastInsertId();
            
            // Add creator as admin (using chat_room_moderators table)
            if (!$this->addRoomModerator($room_id, $created_by)) {
                throw new Exception('Failed to add room moderator');
            }
            
            // Also add as room member
            if (!$this->addRoomMember($room_id, $created_by, 'member')) {
                throw new Exception('Failed to add room member');
            }
            
            if (!$inTransaction) {
                $this->conn->commit();
            }
            
            // Get the created room details
            $room = $this->getRoom($room_id);
            
            if (!$room) {
                throw new Exception('Room was created but could not be retrieved from database');
            }
            
            return [
                'status' => 'success',
                'room' => $room,
                'room_id' => $room_id,
                'message' => 'Room created successfully'
            ];
            
        } catch (Exception $e) {
            if ((!$inTransaction || $this->conn->inTransaction()) && $this->conn->inTransaction()) {
                $this->conn->rollBack();
            }
            
            // Log the error for debugging
            error_log('Error creating room: ' . $e->getMessage());
            error_log('Stack trace: ' . $e->getTraceAsString());
            
            return [
                'status' => 'error',
                'message' => 'Failed to create room: ' . $e->getMessage(),
                'debug' => [
                    'in_transaction' => $this->conn->inTransaction(),
                    'error_info' => $this->conn->errorInfo()
                ]
            ];
        }
    }

    /**
     * Add a member to a room
     * 
     * @param int $room_id Room ID
     * @param int $user_id User ID to add
     * @param string $status Member status (pending, member, admin, blocked)
     * @param int $added_by User ID who is adding the member
     * @return bool True on success, false on failure
     */
    public function addRoomMember($room_id, $user_id, $status = 'member', $added_by = null) {
        $sql = "INSERT INTO chat_room_members (room_id, user_id, status, joined_at) 
                VALUES (:room_id, :user_id, :status, NOW()) 
                ON DUPLICATE KEY UPDATE 
                    status = VALUES(status)";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':room_id' => $room_id,
            ':user_id' => $user_id,
            ':status' => $status
        ]);
    }
    
    /**
     * Add a moderator to a room
     * 
     * @param int $room_id Room ID
     * @param int $user_id User ID to add as moderator
     * @return bool True on success, false on failure
     */
    public function addRoomModerator($room_id, $user_id) {
        $sql = "INSERT IGNORE INTO chat_room_moderators (room_id, user_id) 
                VALUES (:room_id, :user_id)";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([
            ':room_id' => $room_id,
            ':user_id' => $user_id
        ]);
    }

    /**
     * Get room details by ID
     * 
     * @param int $room_id Room ID
     * @return array|null Room data or null if not found
     */
    public function getRoom($room_id) {
        $sql = "SELECT * FROM chat_rooms WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        $stmt->execute([':id' => $room_id]);
        
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    /**
     * Get all rooms with optional filters
     * 
     * @param array $filters Optional filters (type, search, etc.)
     * @param int $limit Maximum number of rooms to return
     * @param int $offset Offset for pagination
     * @return array List of rooms
     */
    public function getRooms($filters = [], $limit = 20, $offset = 0) {
        $where = [];
        $params = [];
        
        // Apply filters
        if (!empty($filters['type'])) {
            $where[] = "type = :type";
            $params[':type'] = $filters['type'];
        }
        
        if (!empty($filters['search'])) {
            $search = "%{$filters['search']}%";
            $where[] = "(name LIKE :search1 OR description LIKE :search2)";
            $params[':search1'] = $search;
            $params[':search2'] = $search;
        }
        
        // Build query
        $sql = "SELECT r.*, 
                       (SELECT COUNT(*) FROM chat_room_members WHERE room_id = r.id AND status != 'blocked') as member_count,
                       u.username as creator_name
                FROM chat_rooms r
                LEFT JOIN users u ON r.created_by = u.id";
        
        if (!empty($where)) {
            $sql .= " WHERE " . implode(" AND ", $where);
        }
        
        $sql .= " ORDER BY r.created_at DESC";
        
        if ($limit > 0) {
            $sql .= " LIMIT :limit OFFSET :offset";
            $params[':limit'] = $limit;
            $params[':offset'] = $offset;
        }
        
        $stmt = $this->conn->prepare($sql);
        
        // Bind parameters with proper types
        foreach ($params as $key => $value) {
            if (is_int($value)) {
                $paramType = PDO::PARAM_INT;
            } else {
                $paramType = PDO::PARAM_STR;
            }
            $stmt->bindValue($key, $value, $paramType);
        }
        
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    /**
     * Update room details
     * 
     * @param int $room_id Room ID
     * @param array $data Array of fields to update
     * @return bool True on success, false on failure
     */
    public function updateRoom($room_id, $data) {
        if (empty($data)) {
            return false;
        }
        
        $updates = [];
        $params = [':id' => $room_id];
        
        // Build update fields
        $i = 0;
        foreach ($data as $field => $value) {
            $param = ":field$i";
            $updates[] = "$field = $param";
            $params[$param] = $value;
            $i++;
        }
        
        $sql = "UPDATE chat_rooms SET " . implode(", ", $updates) . " WHERE id = :id";
        
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute($params);
    }

    /**
     * Delete a room
     * 
     * @param int $room_id Room ID
     * @return bool True on success, false on failure
     */
    public function deleteRoom($room_id) {
        // Note: Foreign key constraints should handle related records
        $sql = "DELETE FROM chat_rooms WHERE id = :id";
        $stmt = $this->conn->prepare($sql);
        return $stmt->execute([':id' => $room_id]);
    }

    /**
     * Get room members
     * 
     * @param int $room_id Room ID
     * @param string $status Filter by member status (optional)
     * @return array List of members
     */
    public function getRoomMembers($room_id, $status = null) {
        $sql = "SELECT m.*, u.username, u.email, u.profile_image
                FROM chat_room_members m
                JOIN users u ON m.user_id = u.id
                WHERE m.room_id = :room_id";
        
        $params = [':room_id' => $room_id];
        
        if ($status !== null) {
            $sql .= " AND m.status = :status";
            $params[':status'] = $status;
        }
        
        $sql .= " ORDER BY 
                    CASE m.status
                        WHEN 'admin' THEN 1
                        WHEN 'member' THEN 2
                        WHEN 'pending' THEN 3
                        ELSE 4
                    END,
                    m.joined_at ASC";
        
        $stmt = $this->conn->prepare($sql);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>
