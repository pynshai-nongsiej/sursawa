<?php
// Enable error reporting
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Start session
session_start();

// Include database configuration and ChatRoomManager
require_once '../db/config.php';
require_once '../includes/ChatRoomManager.php';

// Set a test user ID (you can change this to an existing user ID in your database)
$_SESSION['user_id'] = 1; // Assuming user with ID 1 exists
$_SESSION['role'] = 'admin';

// Initialize ChatRoomManager
$chatRoomManager = new ChatRoomManager($pdo);

// Generate CSRF token for testing if not exists
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrf_token = $_SESSION['csrf_token'];

// Bypass CSRF for this test script
$bypass_csrf = true; // Set to false to test with CSRF

// Test data
$test_room = [
    'name' => 'Test Room ' . time(),
    'description' => 'This is a test room created by the test script',
    'type' => 'public',
    'max_members' => 10,
    'csrf_token' => $csrf_token,
    'session_id' => session_id()
];

// Function to display test results
function displayResult($title, $result) {
    echo "<h3>$title</h3>";
    echo "<pre>";
    print_r($result);
    echo "</pre>";
    echo "<hr>";
}

// Test 1: Verify database connection
try {
    $pdo->query("SELECT 1");
    displayResult("Database Connection Test", [
        'status' => 'success',
        'message' => 'Successfully connected to the database',
        'database' => $pdo->getAttribute(PDO::ATTR_DRIVER_NAME) . ' ' . $pdo->getAttribute(PDO::ATTR_SERVER_VERSION)
    ]);
} catch (PDOException $e) {
    displayResult("Database Connection Test", [
        'status' => 'error',
        'message' => 'Database connection failed: ' . $e->getMessage()
    ]);
    die();
}

// Test 2: Check if chat_rooms table exists
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'chat_rooms'");
    $tableExists = $stmt->rowCount() > 0;
    
    if ($tableExists) {
        displayResult("Table Check", [
            'status' => 'success',
            'message' => 'chat_rooms table exists',
            'columns' => $pdo->query("DESCRIBE chat_rooms")->fetchAll(PDO::FETCH_COLUMN)
        ]);
    } else {
        displayResult("Table Check", [
            'status' => 'error',
            'message' => 'chat_rooms table does not exist'
        ]);
    }
} catch (PDOException $e) {
    displayResult("Table Check", [
        'status' => 'error',
        'message' => 'Error checking tables: ' . $e->getMessage()
    ]);
}

// Test 3: Create a test room
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['test_create_room'])) {
    // Bypass CSRF check for testing
    if (!$bypass_csrf && (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token'])) {
        $result = [
            'status' => 'error',
            'message' => 'Invalid CSRF token',
            'session_token' => $_SESSION['csrf_token'] ?? 'Not set',
            'post_token' => $_POST['csrf_token'] ?? 'Not set'
        ];
    } else {
        try {
            // Test 3.1: Check if user exists
            $stmt = $pdo->prepare("SELECT id, username FROM users WHERE id = ?");
            $stmt->execute([$_SESSION['user_id']]);
            $user = $stmt->fetch(PDO::FETCH_ASSOC);
            
            if (!$user) {
                throw new Exception("User with ID {$_SESSION['user_id']} not found in database");
            }
            
            // Test 3.2: Check chat_rooms table structure
            $stmt = $pdo->query("DESCRIBE chat_rooms");
            $table_structure = $stmt->fetchAll(PDO::FETCH_COLUMN);
            
            // Test 3.3: Create the room
            $room_created = $chatRoomManager->createRoom(
                $test_room['name'],
                $test_room['description'],
                $_SESSION['user_id'],
                $test_room['type'],
                $test_room['max_members']
            );
            
            if ($room_created['status'] !== 'success') {
                throw new Exception('Failed to create room: ' . 
                    ($room_created['message'] ?? 'Unknown error') . 
                    (isset($room_created['debug']) ? ' ' . json_encode($room_created['debug']) : '')
                );
            }
            
            $room_id = $room_created['room_id'] ?? null;
            
            if (!$room_id) {
                throw new Exception("Room was reported as created but no room ID was returned");
            }
            
            // Start transaction for our verification
            $pdo->beginTransaction();
            
            try {
                
                $room_id = $room_created['room_id'] ?? null;
                
                if (!$room_id) {
                    throw new Exception("Room was reported as created but no room ID was returned");
                }
                
                // Test 3.4: Verify room was created in database
                $stmt = $pdo->prepare("SELECT * FROM chat_rooms WHERE id = ?");
                $stmt->execute([$room_id]);
                $db_room = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$db_room) {
                    // Check if the table exists
                    $tableExists = $pdo->query("SHOW TABLES LIKE 'chat_rooms'")->rowCount() > 0;
                    
                    if (!$tableExists) {
                        throw new Exception("chat_rooms table does not exist in the database");
                    }
                    
                    // Get the last error
                    $error = $pdo->errorInfo();
                    throw new Exception(sprintf(
                        "Room with ID %d not found in database. Error: %s",
                        $room_id,
                        $error[2] ?? 'No error info'
                    ));
                }
                
                // Test 3.5: Verify moderator was added
                $stmt = $pdo->prepare("SELECT * FROM chat_room_moderators WHERE room_id = ? AND user_id = ?");
                $stmt->execute([$room_id, $_SESSION['user_id']]);
                $moderator = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$moderator) {
                    throw new Exception("User was not added as a moderator to the room");
                }
                
                // Test 3.6: Verify member was added
                $stmt = $pdo->prepare("SELECT * FROM chat_room_members WHERE room_id = ? AND user_id = ?");
                $stmt->execute([$room_id, $_SESSION['user_id']]);
                $member = $stmt->fetch(PDO::FETCH_ASSOC);
                
                if (!$member) {
                    throw new Exception("User was not added as a member to the room");
                }
                
                // If we got here, everything worked!
                $pdo->commit();
                
                $result = [
                    'status' => 'success',
                    'message' => 'Test room created successfully!',
                    'room' => $db_room,
                    'database_verification' => [
                        'room_exists' => true,
                        'is_moderator' => true,
                        'is_member' => true,
                        'table_structure' => $table_structure,
                        'user' => $user,
                        'room_data' => $db_room,
                        'moderator_data' => $moderator,
                        'member_data' => $member
                    ]
                ];
                
            } catch (Exception $e) {
                $pdo->rollBack();
                throw $e;
            }
                        // All database checks are now handled in the try-catch block above
        } catch (Exception $e) {
            $result = [
                'status' => 'error',
                'message' => 'Error creating room: ' . $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ];
        }
    }
    
    displayResult("Create Room Test", $result);
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Test Room Creation</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">
    <style>
        body { padding: 20px; }
        .test-result { margin-bottom: 30px; padding: 15px; border-radius: 5px; }
        .success { background-color: #d4edda; border: 1px solid #c3e6cb; }
        .error { background-color: #f8d7da; border: 1px solid #f5c6cb; }
        pre { background-color: #f8f9fa; padding: 10px; border-radius: 5px; }
    </style>
</head>
<body>
    <div class="container mt-5">
    <h1 class="mb-4">Chat Room Creation Test</h1>
    
    <?php if (isset($result)): ?>
        <div class="card mb-4">
            <div class="card-header bg-<?= $result['status'] === 'success' ? 'success' : 'danger' ?> text-white">
                <h4 class="mb-0"><?= ucfirst($result['status']) ?>: <?= $result['message'] ?></h4>
            </div>
            <div class="card-body">
                <?php if (isset($result['database_verification'])): ?>
                    <div class="mb-4">
                        <h5>Database Verification</h5>
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <tr>
                                    <th>Check</th>
                                    <th>Status</th>
                                    <th>Details</th>
                                </tr>
                                <tr>
                                    <td>Room Exists in Database</td>
                                    <td><span class="badge bg-<?= $result['database_verification']['room_exists'] ? 'success' : 'danger' ?>">
                                        <?= $result['database_verification']['room_exists'] ? 'Yes' : 'No' ?>
                                    </span></td>
                                    <td>Verifies if room was inserted into chat_rooms table</td>
                                </tr>
                                <tr>
                                    <td>User is Moderator</td>
                                    <td><span class="badge bg-<?= $result['database_verification']['is_moderator'] ? 'success' : 'danger' ?>">
                                        <?= $result['database_verification']['is_moderator'] ? 'Yes' : 'No' ?>
                                    </span></td>
                                    <td>Checks chat_room_moderators table</td>
                                </tr>
                                <tr>
                                    <td>User is Member</td>
                                    <td><span class="badge bg-<?= $result['database_verification']['is_member'] ? 'success' : 'danger' ?>">
                                        <?= $result['database_verification']['is_member'] ? 'Yes' : 'No' ?>
                                    </span></td>
                                    <td>Checks chat_room_members table</td>
                                </tr>
                            </table>
                        </div>
                    </div>
                    
                    <div class="mb-4">
                        <h5>Table Structure</h5>
                        <pre class="bg-light p-3"><?= htmlspecialchars(print_r($result['database_verification']['table_structure'], true)) ?></pre>
                    </div>
                    
                    <div class="mb-4">
                        <h5>User Information</h5>
                        <pre class="bg-light p-3"><?= htmlspecialchars(print_r($result['database_verification']['user'], true)) ?></pre>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($result['room'])): ?>
                    <div class="mb-4">
                        <h5>Room Information</h5>
                        <pre class="bg-light p-3"><?= htmlspecialchars(print_r($result['room'], true)) ?></pre>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($result['trace'])): ?>
                    <div class="mb-4">
                        <h5>Error Trace</h5>
                        <pre class="bg-light p-3 text-danger"><?= htmlspecialchars($result['trace']) ?></pre>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    <?php endif; ?>
    
    <div class="card mb-4">
        <div class="card-header">
            <h2>Test Data</h2>
        </div>
        <div class="card-body">
            <pre class="bg-light p-3"><?= htmlspecialchars(print_r($test_room, true)) ?></pre>
        </div>
    </div>
    
    <div class="d-flex gap-2">
        <form method="post" class="d-inline">
            <input type="hidden" name="csrf_token" value="<?= $csrf_token ?>">
            <input type="hidden" name="test_create_room" value="1">
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Create Test Room
            </button>
        </form>
        <a href="chat-room.php" class="btn btn-secondary">
            <i class="bi bi-arrow-left"></i> Back to Chat Rooms
        </a>
    </div>
</div>        
        <div class="card">
            <div class="card-header">
                <h2>Existing Rooms</h2>
            </div>
            <div class="card-body">
                <?php
                try {
                    $stmt = $pdo->query("SELECT id, name, description, join_type, created_at FROM chat_rooms ORDER BY created_at DESC LIMIT 10");
                    $rooms = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    
                    if (count($rooms) > 0) {
                        echo '<table class="table table-striped">';
                        echo '<thead><tr><th>ID</th><th>Name</th><th>Type</th><th>Created At</th></tr></thead>';
                        echo '<tbody>';
                        foreach ($rooms as $room) {
                            echo sprintf(
                                '<tr><td>%s</td><td>%s</td><td>%s</td><td>%s</td></tr>',
                                htmlspecialchars($room['id']),
                                htmlspecialchars($room['name']),
                                htmlspecialchars($room['join_type']),
                                htmlspecialchars($room['created_at'])
                            );
                        }
                        echo '</tbody></table>';
                    } else {
                        echo '<p>No rooms found in the database.</p>';
                    }
                } catch (PDOException $e) {
                    echo '<div class="alert alert-danger">Error fetching rooms: ' . htmlspecialchars($e->getMessage()) . '</div>';
                }
                ?>
            </div>
        </div>
    </div>
    
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.1.3/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
