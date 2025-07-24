<?php
/**
 * Support system functions for Sursawa Khasi
 * Handles support ticket submission, retrieval, and management
 */

/**
 * Submit a new support ticket
 * 
 * @param PDO $pdo Database connection
 * @param array $data Ticket data (name, email, issue_type, message)
 * @param int|null $user_id User ID if logged in
 * @return array Status and message
 */
function submitSupportTicket($pdo, $data, $user_id = null) {
    try {
        // Validate required fields
        $required_fields = ['name', 'email', 'issue_type', 'message'];
        foreach ($required_fields as $field) {
            if (empty($data[$field])) {
                return [
                    'success' => false,
                    'message' => 'Please fill in all required fields.'
                ];
            }
        }
        
        // Validate email
        if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
            return [
                'success' => false,
                'message' => 'Please enter a valid email address.'
            ];
        }
        
        // Prepare and execute the query
        $stmt = $pdo->prepare("
            INSERT INTO support_tickets (user_id, name, email, issue_type, message)
            VALUES (:user_id, :name, :email, :issue_type, :message)
        ");
        
        $stmt->execute([
            'user_id' => $user_id,
            'name' => $data['name'],
            'email' => $data['email'],
            'issue_type' => $data['issue_type'],
            'message' => $data['message']
        ]);
        
        $ticket_id = $pdo->lastInsertId();
        
        // Send email notification (in a production environment)
        // sendSupportTicketNotification($data, $ticket_id);
        
        return [
            'success' => true,
            'message' => 'Your support request has been submitted successfully. Our team will get back to you soon.',
            'ticket_id' => $ticket_id
        ];
    } catch (PDOException $e) {
        // Log the error (in a production environment)
        error_log("Support ticket submission error: " . $e->getMessage());
        
        return [
            'success' => false,
            'message' => 'An error occurred while submitting your request. Please try again later.'
        ];
    }
}

/**
 * Get support tickets for a specific user
 * 
 * @param PDO $pdo Database connection
 * @param int $user_id User ID
 * @param string $status Optional status filter
 * @return array Tickets
 */
function getUserSupportTickets($pdo, $user_id, $status = null) {
    try {
        $query = "
            SELECT id, issue_type, message, status, created_at, updated_at
            FROM support_tickets
            WHERE user_id = :user_id
        ";
        
        $params = ['user_id' => $user_id];
        
        if ($status) {
            $query .= " AND status = :status";
            $params['status'] = $status;
        }
        
        $query .= " ORDER BY created_at DESC";
        
        $stmt = $pdo->prepare($query);
        $stmt->execute($params);
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching user support tickets: " . $e->getMessage());
        return [];
    }
}

/**
 * Get support ticket details including responses
 * 
 * @param PDO $pdo Database connection
 * @param int $ticket_id Ticket ID
 * @param int|null $user_id Optional user ID for verification
 * @return array|false Ticket details or false if not found/not authorized
 */
function getSupportTicketDetails($pdo, $ticket_id, $user_id = null) {
    try {
        // Get ticket details
        $query = "
            SELECT id, user_id, name, email, issue_type, message, status, created_at, updated_at
            FROM support_tickets
            WHERE id = :ticket_id
        ";
        
        if ($user_id) {
            $query .= " AND user_id = :user_id";
        }
        
        $stmt = $pdo->prepare($query);
        $params = ['ticket_id' => $ticket_id];
        
        if ($user_id) {
            $params['user_id'] = $user_id;
        }
        
        $stmt->execute($params);
        $ticket = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$ticket) {
            return false;
        }
        
        // Get responses
        $stmt = $pdo->prepare("
            SELECT sr.id, sr.response, sr.created_at, u.username as responder_name
            FROM support_responses sr
            LEFT JOIN users u ON sr.responder_id = u.id
            WHERE sr.ticket_id = :ticket_id
            ORDER BY sr.created_at ASC
        ");
        
        $stmt->execute(['ticket_id' => $ticket_id]);
        $responses = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $ticket['responses'] = $responses;
        
        return $ticket;
    } catch (PDOException $e) {
        error_log("Error fetching support ticket details: " . $e->getMessage());
        return false;
    }
}

/**
 * Add a response to a support ticket
 * 
 * @param PDO $pdo Database connection
 * @param int $ticket_id Ticket ID
 * @param string $response Response message
 * @param int|null $responder_id Responder user ID (admin/support staff)
 * @return bool Success status
 */
function addSupportTicketResponse($pdo, $ticket_id, $response, $responder_id = null) {
    try {
        // Add response
        $stmt = $pdo->prepare("
            INSERT INTO support_responses (ticket_id, responder_id, response)
            VALUES (:ticket_id, :responder_id, :response)
        ");
        
        $stmt->execute([
            'ticket_id' => $ticket_id,
            'responder_id' => $responder_id,
            'response' => $response
        ]);
        
        // Update ticket status to in_progress if it was open
        $stmt = $pdo->prepare("
            UPDATE support_tickets
            SET status = CASE WHEN status = 'open' THEN 'in_progress' ELSE status END
            WHERE id = :ticket_id
        ");
        
        $stmt->execute(['ticket_id' => $ticket_id]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Error adding support ticket response: " . $e->getMessage());
        return false;
    }
}

/**
 * Update support ticket status
 * 
 * @param PDO $pdo Database connection
 * @param int $ticket_id Ticket ID
 * @param string $status New status
 * @return bool Success status
 */
function updateSupportTicketStatus($pdo, $ticket_id, $status) {
    try {
        $valid_statuses = ['open', 'in_progress', 'resolved', 'closed'];
        
        if (!in_array($status, $valid_statuses)) {
            return false;
        }
        
        $stmt = $pdo->prepare("
            UPDATE support_tickets
            SET status = :status
            WHERE id = :ticket_id
        ");
        
        $stmt->execute([
            'ticket_id' => $ticket_id,
            'status' => $status
        ]);
        
        return true;
    } catch (PDOException $e) {
        error_log("Error updating support ticket status: " . $e->getMessage());
        return false;
    }
}

/**
 * Get all support tickets (admin function)
 * 
 * @param PDO $pdo Database connection
 * @param string $status Optional status filter
 * @param int $limit Limit results
 * @param int $offset Pagination offset
 * @return array Tickets
 */
function getAllSupportTickets($pdo, $status = null, $limit = 20, $offset = 0) {
    try {
        $query = "
            SELECT id, user_id, name, email, issue_type, message, status, created_at, updated_at
            FROM support_tickets
        ";
        
        $params = [];
        
        if ($status) {
            $query .= " WHERE status = :status";
            $params['status'] = $status;
        }
        
        $query .= " ORDER BY created_at DESC LIMIT :limit OFFSET :offset";
        
        $stmt = $pdo->prepare($query);
        
        if ($status) {
            $stmt->bindParam(':status', $status, PDO::PARAM_STR);
        }
        
        $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
        
        $stmt->execute();
        
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        error_log("Error fetching all support tickets: " . $e->getMessage());
        return [];
    }
}
?>
