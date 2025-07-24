<?php
// Include database configuration
require_once __DIR__ . '/../db/config.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id']) || !isset($_SESSION['username']) || !isset($_SESSION['role'])) {
    header('Location: login.php');
    exit;
}

// Check if user has admin role
if ($_SESSION['role'] !== 'admin') {
    header('Location: ../index.php');
    exit;
}

// Include header
include 'includes/header.php';

// Get statistics from database
try {
    // Chat statistics - check if chat tables exist
    $chatRoomsExist = $pdo->query("SHOW TABLES LIKE 'chat_rooms'")->rowCount() > 0;
    $chatMessagesExist = $pdo->query("SHOW TABLES LIKE 'chat_messages'")->rowCount() > 0;
    
    if ($chatRoomsExist && $chatMessagesExist) {
        // Get chat statistics
        $chatStats = $pdo->query("SELECT 
            (SELECT COUNT(*) FROM chat_rooms) as total_rooms,
            (SELECT COUNT(*) FROM chat_messages) as total_messages,
            (SELECT COUNT(DISTINCT user_id) FROM chat_room_members) as total_users,
            (SELECT COUNT(*) FROM chat_flagged_messages WHERE status = 'pending') as pending_flags,
            (SELECT COUNT(*) FROM chat_room_members WHERE status = 'pending') as pending_requests
        ")->fetch(PDO::FETCH_ASSOC);
    } else {
        $chatStats = [
            'total_rooms' => 0,
            'total_messages' => 0,
            'total_users' => 0,
            'pending_flags' => 0,
            'pending_requests' => 0
        ];
    }
    
    // Artist statistics
    $artistStats = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN featured = 1 THEN 1 ELSE 0 END) as featured,
        SUM(CASE WHEN verified = 1 THEN 1 ELSE 0 END) as verified
        FROM artists")->fetch(PDO::FETCH_ASSOC);
    
    // News statistics
    $newsStats = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
        SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft,
        SUM(CASE WHEN status = 'archived' THEN 1 ELSE 0 END) as archived
        FROM news")->fetch(PDO::FETCH_ASSOC);
    
    // Lyrics statistics - handle both old and new schema
    try {
        // Try with status field (new schema)
        $lyricsStats = $pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN status = 'published' THEN 1 ELSE 0 END) as published,
            SUM(CASE WHEN status = 'draft' THEN 1 ELSE 0 END) as draft
            FROM lyrics")->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // Fallback to old schema without status
        $lyricsStats = $pdo->query("SELECT 
            COUNT(*) as total,
            COUNT(*) as published,
            0 as draft
            FROM lyrics")->fetch(PDO::FETCH_ASSOC);
    }
    
    // User statistics - handle subscription_status safely
    try {
        $userStats = $pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
            SUM(CASE WHEN role = 'artist' THEN 1 ELSE 0 END) as artists,
            SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as regular_users,
            SUM(CASE WHEN subscription_status = 'active' THEN 1 ELSE 0 END) as premium_users
            FROM users")->fetch(PDO::FETCH_ASSOC);
    } catch (PDOException $e) {
        // If subscription_status column doesn't exist
        $userStats = $pdo->query("SELECT 
            COUNT(*) as total,
            SUM(CASE WHEN role = 'admin' THEN 1 ELSE 0 END) as admins,
            SUM(CASE WHEN role = 'artist' THEN 1 ELSE 0 END) as artists,
            SUM(CASE WHEN role = 'user' THEN 1 ELSE 0 END) as regular_users,
            0 as premium_users
            FROM users")->fetch(PDO::FETCH_ASSOC);
    }
    
    // Transaction statistics - check if transactions table exists
    $transactionsTableExists = $pdo->query("SHOW TABLES LIKE 'transactions'")->rowCount() > 0;
    $paymentTransactionsTableExists = $pdo->query("SHOW TABLES LIKE 'payment_transactions'")->rowCount() > 0;
    
    if ($transactionsTableExists) {
        // First check the structure of the transactions table to ensure we use the right column names
        $columns = [];
        $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
        while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
            $columns[] = $column['Field'];
        }
        
        // Build a query based on available columns
        $query = "SELECT 
            COUNT(*) as total_transactions,";
        
        // Check if amount column exists
        if (in_array('amount', $columns)) {
            $query .= "
            SUM(amount) as total_revenue,";
        } else {
            $query .= "
            0 as total_revenue,";
        }
        
        // Check if user_id column exists
        if (in_array('user_id', $columns)) {
            $query .= "
            COUNT(DISTINCT user_id) as unique_customers,";
        } else {
            $query .= "
            0 as unique_customers,";
        }
        
        // Check if status column exists
        if (in_array('status', $columns)) {
            $query .= "
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_transactions,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_transactions,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_transactions";
        } else {
            $query .= "
            0 as completed_transactions,
            0 as pending_transactions,
            0 as failed_transactions";
        }
        
        $query .= "
            FROM transactions";
        
        $transactionStats = $pdo->query($query)->fetch(PDO::FETCH_ASSOC);
    } elseif ($paymentTransactionsTableExists) {
        $transactionStats = $pdo->query("SELECT 
            COUNT(*) as total_transactions,
            SUM(amount) as total_revenue,
            COUNT(DISTINCT user_id) as unique_customers,
            SUM(CASE WHEN status = 'completed' THEN 1 ELSE 0 END) as completed_transactions,
            SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending_transactions,
            SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed_transactions
            FROM payment_transactions")->fetch(PDO::FETCH_ASSOC);
    } else {
        $transactionStats = [
            'total_transactions' => 0,
            'total_revenue' => 0,
            'unique_customers' => 0,
            'completed_transactions' => 0,
            'pending_transactions' => 0,
            'failed_transactions' => 0
        ];
    }
    
    // Recent activity
    $recentActivity = $pdo->query("SELECT al.*, u.username 
        FROM activity_log al
        LEFT JOIN users u ON al.user_id = u.id
        ORDER BY al.created_at DESC
        LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
    // Latest artists
    $latestArtists = $pdo->query("SELECT * FROM artists ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
    // Latest news
    $latestNews = $pdo->query("SELECT * FROM news ORDER BY created_at DESC LIMIT 5")->fetchAll(PDO::FETCH_ASSOC);
    
} catch (PDOException $e) {
    // Log error
    error_log("Database error: " . $e->getMessage());
    
    // Set empty arrays for statistics
    $artistStats = ['total' => 0, 'featured' => 0, 'verified' => 0];
    $newsStats = ['total' => 0, 'published' => 0, 'draft' => 0, 'archived' => 0];
    $lyricsStats = ['total' => 0, 'published' => 0, 'draft' => 0];
    $userStats = ['total' => 0, 'admins' => 0, 'artists' => 0, 'regular_users' => 0, 'premium_users' => 0];
    $transactionStats = ['total_transactions' => 0, 'total_revenue' => 0, 'unique_customers' => 0, 'completed_transactions' => 0, 'pending_transactions' => 0, 'failed_transactions' => 0];
    $recentActivity = [];
    $latestArtists = [];
    $latestNews = [];
}
?>

<!-- Dashboard Content -->
<div class="container-fluid py-4">
    <!-- Statistics Cards - First Row -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Chat Rooms</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo isset($chatStats['total_rooms']) ? $chatStats['total_rooms'] : 0; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-comments fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
                <div class="card-footer py-1">
                    <a href="chat-management.php" class="text-info small">Manage Chat <i class="fas fa-arrow-right"></i></a>
                </div>
            </div>
        </div>
        
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Artists</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $artistStats['total']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-music fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Featured Artists</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $artistStats['featured']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-star fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Total News Articles</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $newsStats['total']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-newspaper fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Published News</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $newsStats['published']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-check-circle fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards - Second Row (Lyrics & Users) -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-purple shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-purple text-uppercase mb-1">
                                Total Lyrics</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $lyricsStats['total']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-microphone fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Published Lyrics</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $lyricsStats['published']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-file-alt fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Total Users</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $userStats['total']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-users fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Premium Users</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $userStats['premium_users']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-crown fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Statistics Cards - Third Row (Transactions) -->
    <div class="row">
        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-success shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-success text-uppercase mb-1">
                                Total Revenue</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800">₹<?php echo number_format($transactionStats['total_revenue'] ?? 0, 2); ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-rupee-sign fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-info shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-info text-uppercase mb-1">
                                Transactions</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $transactionStats['total_transactions']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-credit-card fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-primary shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-primary text-uppercase mb-1">
                                Unique Customers</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $transactionStats['unique_customers']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-user-check fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-xl-3 col-md-6 mb-4">
            <div class="card border-left-warning shadow h-100 py-2">
                <div class="card-body">
                    <div class="row no-gutters align-items-center">
                        <div class="col mr-2">
                            <div class="text-xs font-weight-bold text-warning text-uppercase mb-1">
                                Pending Transactions</div>
                            <div class="h5 mb-0 font-weight-bold text-gray-800"><?php echo $transactionStats['pending_transactions']; ?></div>
                        </div>
                        <div class="col-auto">
                            <i class="fas fa-clock fa-2x text-gray-300"></i>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Content Row -->
    <div class="row">
        <!-- Latest Artists -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Latest Artists</h6>
                    <a href="artists.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Genre</th>
                                    <th>Location</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($latestArtists as $artist): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($artist['name']); ?></td>
                                    <td><?php echo htmlspecialchars($artist['genre']); ?></td>
                                    <td><?php echo htmlspecialchars($artist['location']); ?></td>
                                    <td>
                                        <?php if ($artist['featured']): ?>
                                            <span class="badge bg-success">Featured</span>
                                        <?php endif; ?>
                                        <?php if ($artist['verified']): ?>
                                            <span class="badge bg-primary">Verified</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($latestArtists)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">No artists found</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>

        <!-- Latest News -->
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Latest News</h6>
                    <a href="news.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <div class="table-responsive">
                        <table class="table table-bordered table-striped" width="100%" cellspacing="0">
                            <thead>
                                <tr>
                                    <th>Title</th>
                                    <th>Author</th>
                                    <th>Date</th>
                                    <th>Status</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($latestNews as $news): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($news['title']); ?></td>
                                    <td><?php echo htmlspecialchars($news['author']); ?></td>
                                    <td><?php echo date('M d, Y', strtotime($news['date_published'])); ?></td>
                                    <td>
                                        <?php if ($news['status'] == 'published'): ?>
                                            <span class="badge bg-success">Published</span>
                                        <?php elseif ($news['status'] == 'draft'): ?>
                                            <span class="badge bg-warning">Draft</span>
                                        <?php else: ?>
                                            <span class="badge bg-secondary">Archived</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($latestNews)): ?>
                                <tr>
                                    <td colspan="4" class="text-center">No news articles found</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Chat Moderation Tasks -->
    <div class="row">
        <div class="col-lg-6 mb-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-info">Chat Moderation Tasks</h6>
                    <a href="chat-management.php" class="btn btn-sm btn-info">View All</a>
                </div>
                <div class="card-body">
                    <?php if (isset($chatStats) && ($chatStats['pending_flags'] > 0 || $chatStats['pending_requests'] > 0)): ?>
                        <div class="list-group">
                            <?php if (isset($chatStats['pending_flags']) && $chatStats['pending_flags'] > 0): ?>
                                <a href="chat-messages.php?filter=flagged" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-flag text-danger me-2"></i>
                                        Flagged messages requiring review
                                    </div>
                                    <span class="badge bg-danger rounded-pill"><?php echo $chatStats['pending_flags']; ?></span>
                                </a>
                            <?php endif; ?>
                            
                            <?php if (isset($chatStats['pending_requests']) && $chatStats['pending_requests'] > 0): ?>
                                <a href="chat-users.php?filter=pending" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                    <div>
                                        <i class="fas fa-user-clock text-warning me-2"></i>
                                        Pending join requests
                                    </div>
                                    <span class="badge bg-warning text-dark rounded-pill"><?php echo $chatStats['pending_requests']; ?></span>
                                </a>
                            <?php endif; ?>
                            
                            <a href="chat-banned-words.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-ban text-secondary me-2"></i>
                                    Manage banned words
                                </div>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                            
                            <a href="chat-logs.php" class="list-group-item list-group-item-action d-flex justify-content-between align-items-center">
                                <div>
                                    <i class="fas fa-history text-info me-2"></i>
                                    View moderation logs
                                </div>
                                <i class="fas fa-chevron-right"></i>
                            </a>
                        </div>
                    <?php else: ?>
                        <div class="text-center py-4">
                            <i class="fas fa-check-circle text-success fa-3x mb-3"></i>
                            <p class="mb-0">No pending moderation tasks</p>
                            <a href="chat-management.php" class="btn btn-sm btn-outline-info mt-3">
                                Go to Chat Management
                            </a>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
    <!-- Recent Activity -->
    <div class="row">
        <div class="col-12">
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex flex-row align-items-center justify-content-between">
                    <h6 class="m-0 font-weight-bold text-primary">Recent Activity</h6>
                    <a href="activity_log.php" class="btn btn-sm btn-primary">View All</a>
                </div>
                <div class="card-body">
                    <?php if (!empty($recentActivity)): ?>
                        <div class="activity-list">
                            <?php foreach ($recentActivity as $activity): ?>
                                <div class="activity-item <?php echo $activity['action']; ?>">
                                    <div class="d-flex">
                                        <div class="activity-icon me-3">
                                            <?php if ($activity['action'] == 'create'): ?>
                                                <i class="fas fa-plus-circle text-success"></i>
                                            <?php elseif ($activity['action'] == 'update'): ?>
                                                <i class="fas fa-edit text-primary"></i>
                                            <?php elseif ($activity['action'] == 'delete'): ?>
                                                <i class="fas fa-trash-alt text-danger"></i>
                                            <?php else: ?>
                                                <i class="fas fa-info-circle text-info"></i>
                                            <?php endif; ?>
                                        </div>
                                        <div class="activity-content">
                                            <p class="mb-1">
                                                <strong><?php echo htmlspecialchars($activity['username'] ?? 'System'); ?></strong>
                                                <?php echo htmlspecialchars($activity['action']); ?>d
                                                <?php echo htmlspecialchars($activity['entity_type']); ?>
                                                <?php if ($activity['entity_id']): ?>
                                                    #<?php echo htmlspecialchars($activity['entity_id']); ?>
                                                <?php endif; ?>
                                            </p>
                                            <small class="text-muted"><?php echo date('M d, Y H:i', strtotime($activity['created_at'])); ?></small>
                                            <?php if ($activity['details']): ?>
                                                <p class="mt-1 text-muted"><?php echo htmlspecialchars($activity['details']); ?></p>
                                            <?php endif; ?>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                    <?php else: ?>
                        <p class="text-center">No recent activity</p>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?>
