<?php
// Include database configuration
require_once __DIR__ . '/../db/config.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in, if not redirect to login page
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

// Check if user has admin role
$stmt = $pdo->prepare("SELECT role FROM users WHERE id = ?");
$stmt->execute([$_SESSION['user_id']]);
$userRole = $stmt->fetchColumn();

if ($userRole !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Process report generation
$reportData = [];
$reportTitle = '';
$reportType = isset($_GET['type']) ? $_GET['type'] : '';
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-d', strtotime('-30 days'));
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d');

if ($reportType) {
    try {
        switch ($reportType) {
            case 'user_registrations':
                $reportTitle = 'User Registration Report';
                $stmt = $pdo->prepare("SELECT DATE(created_at) as date, COUNT(*) as count 
                                      FROM users 
                                      WHERE created_at BETWEEN ? AND ? 
                                      GROUP BY DATE(created_at) 
                                      ORDER BY date ASC");
                $stmt->execute([$startDate, $endDate . ' 23:59:59']);
                $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;
                
            case 'popular_lyrics':
                $reportTitle = 'Popular Lyrics Report';
                // Check if views table exists
                $tableExists = false;
                try {
                    $checkTable = $pdo->query("SHOW TABLES LIKE 'views'");
                    $tableExists = ($checkTable->rowCount() > 0);
                } catch (PDOException $e) {
                    // Table doesn't exist or can't check
                    $tableExists = false;
                }
                
                if ($tableExists) {
                    // If views table exists, use it
                    $stmt = $pdo->prepare("SELECT l.id, l.title, a.name as artist_name, l.language, COUNT(v.id) as view_count 
                                          FROM lyrics l 
                                          LEFT JOIN artists a ON l.artist_id = a.id 
                                          LEFT JOIN views v ON v.entity_id = l.id AND v.entity_type = 'lyrics' AND v.viewed_at BETWEEN ? AND ? 
                                          GROUP BY l.id 
                                          ORDER BY view_count DESC 
                                          LIMIT 20");
                    $stmt->execute([$startDate, $endDate . ' 23:59:59']);
                } else {
                    // Fallback to just showing lyrics without view counts
                    $stmt = $pdo->prepare("SELECT l.id, l.title, a.name as artist_name, l.language, 0 as view_count 
                                          FROM lyrics l 
                                          LEFT JOIN artists a ON l.artist_id = a.id 
                                          GROUP BY l.id 
                                          ORDER BY l.created_at DESC 
                                          LIMIT 20");
                    $stmt->execute();
                }
                $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;
                
            case 'revenue':
                $reportTitle = 'Revenue Report';
                // Try with transactions table first
                try {
                    $stmt = $pdo->prepare("SELECT DATE(created_at) as date, SUM(amount) as revenue 
                                          FROM transactions 
                                          WHERE status = 'completed' AND created_at BETWEEN ? AND ? 
                                          GROUP BY DATE(created_at) 
                                          ORDER BY date ASC");
                    $stmt->execute([$startDate, $endDate . ' 23:59:59']);
                    $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
                } catch (PDOException $e) {
                    // If transactions table doesn't exist, try payment_transactions
                    $stmt = $pdo->prepare("SELECT DATE(payment_date) as date, SUM(amount) as revenue 
                                          FROM payment_transactions 
                                          WHERE status = 'completed' AND payment_date BETWEEN ? AND ? 
                                          GROUP BY DATE(payment_date) 
                                          ORDER BY date ASC");
                    $stmt->execute([$startDate, $endDate . ' 23:59:59']);
                    $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
                }
                break;
                
            case 'artist_activity':
                $reportTitle = 'Artist Activity Report';
                // Check if views table exists
                $tableExists = false;
                try {
                    $checkTable = $pdo->query("SHOW TABLES LIKE 'views'");
                    $tableExists = ($checkTable->rowCount() > 0);
                } catch (PDOException $e) {
                    // Table doesn't exist or can't check
                    $tableExists = false;
                }
                
                if ($tableExists) {
                    // If views table exists, use it
                    $stmt = $pdo->prepare("SELECT a.id, a.name, COUNT(l.id) as lyrics_count, 
                                          (SELECT COUNT(*) FROM views v WHERE v.entity_id = a.id AND v.entity_type = 'artist' AND v.viewed_at BETWEEN ? AND ?) as view_count 
                                          FROM artists a 
                                          LEFT JOIN lyrics l ON l.artist_id = a.id 
                                          GROUP BY a.id 
                                          ORDER BY view_count DESC, lyrics_count DESC");
                    $stmt->execute([$startDate, $endDate . ' 23:59:59']);
                } else {
                    // Fallback to just showing artist activity without view counts
                    $stmt = $pdo->prepare("SELECT a.id, a.name, COUNT(l.id) as lyrics_count, 0 as view_count 
                                          FROM artists a 
                                          LEFT JOIN lyrics l ON l.artist_id = a.id 
                                          GROUP BY a.id 
                                          ORDER BY lyrics_count DESC");
                    $stmt->execute();
                }
                $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;
                
            case 'subscription_status':
                $reportTitle = 'Subscription Status Report';
                $stmt = $pdo->prepare("SELECT subscription_status, COUNT(*) as count 
                                      FROM users 
                                      WHERE created_at <= ? 
                                      GROUP BY subscription_status");
                $stmt->execute([$endDate . ' 23:59:59']);
                $reportData = $stmt->fetchAll(PDO::FETCH_ASSOC);
                break;
        }
    } catch (PDOException $e) {
        $errorMessage = "Error generating report: " . $e->getMessage();
    }
}

// Include header
include 'includes/header.php';
?>

<!-- Reports Content -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Generate Reports</h1>
    </div>
    
    <!-- Display Messages -->
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $errorMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <div class="row">
        <div class="col-md-4">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Report Options</h6>
                </div>
                <div class="card-body">
                    <form method="GET" id="reportForm">
                        <div class="mb-3">
                            <label for="type" class="form-label">Report Type</label>
                            <select class="form-select" id="type" name="type" required>
                                <option value="">Select Report Type</option>
                                <option value="user_registrations" <?php echo $reportType === 'user_registrations' ? 'selected' : ''; ?>>User Registrations</option>
                                <option value="popular_lyrics" <?php echo $reportType === 'popular_lyrics' ? 'selected' : ''; ?>>Popular Lyrics</option>
                                <option value="revenue" <?php echo $reportType === 'revenue' ? 'selected' : ''; ?>>Revenue</option>
                                <option value="artist_activity" <?php echo $reportType === 'artist_activity' ? 'selected' : ''; ?>>Artist Activity</option>
                                <option value="subscription_status" <?php echo $reportType === 'subscription_status' ? 'selected' : ''; ?>>Subscription Status</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="start_date" class="form-label">Start Date</label>
                            <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $startDate; ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="end_date" class="form-label">End Date</label>
                            <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $endDate; ?>" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary w-100">
                            <i class="fas fa-chart-bar me-2"></i> Generate Report
                        </button>
                    </form>
                    
                    <?php if ($reportType && !empty($reportData)): ?>
                    <div class="mt-3">
                        <button type="button" class="btn btn-success w-100" id="exportCSV">
                            <i class="fas fa-file-csv me-2"></i> Export to CSV
                        </button>
                    </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <div class="col-md-8">
            <?php if ($reportType): ?>
            <div class="card shadow mb-4">
                <div class="card-header py-3 d-flex justify-content-between align-items-center">
                    <h6 class="m-0 font-weight-bold text-primary"><?php echo $reportTitle; ?></h6>
                    <span class="text-muted small">
                        <?php echo date('M d, Y', strtotime($startDate)); ?> - <?php echo date('M d, Y', strtotime($endDate)); ?>
                    </span>
                </div>
                <div class="card-body">
                    <?php if (empty($reportData)): ?>
                        <div class="alert alert-info">
                            No data available for the selected period.
                        </div>
                    <?php else: ?>
                        <?php if ($reportType === 'user_registrations'): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="reportTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Registrations</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData as $row): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                                            <td><?php echo $row['count']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-4">
                                <canvas id="reportChart"></canvas>
                            </div>
                            
                        <?php elseif ($reportType === 'popular_lyrics'): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="reportTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Title</th>
                                            <th>Artist</th>
                                            <th>Language</th>
                                            <th>Views</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData as $row): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['title'] ?? ''); ?></td>
                                            <td><?php echo htmlspecialchars($row['artist_name'] ?? ''); ?></td>
                                            <td><?php echo ucfirst($row['language'] ?? ''); ?></td>
                                            <td><?php echo $row['view_count']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                        <?php elseif ($reportType === 'revenue'): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="reportTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Date</th>
                                            <th>Revenue</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData as $row): ?>
                                        <tr>
                                            <td><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                                            <td>₹<?php echo number_format($row['revenue'], 2); ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-4">
                                <canvas id="reportChart"></canvas>
                            </div>
                            
                        <?php elseif ($reportType === 'artist_activity'): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="reportTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Artist</th>
                                            <th>Lyrics Count</th>
                                            <th>Profile Views</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData as $row): ?>
                                        <tr>
                                            <td><?php echo htmlspecialchars($row['name'] ?? ''); ?></td>
                                            <td><?php echo $row['lyrics_count']; ?></td>
                                            <td><?php echo $row['view_count']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                        <?php elseif ($reportType === 'subscription_status'): ?>
                            <div class="table-responsive">
                                <table class="table table-bordered" id="reportTable" width="100%" cellspacing="0">
                                    <thead>
                                        <tr>
                                            <th>Status</th>
                                            <th>Count</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php foreach ($reportData as $row): ?>
                                        <tr>
                                            <td><?php echo ucfirst($row['subscription_status'] ?? 'None'); ?></td>
                                            <td><?php echo $row['count']; ?></td>
                                        </tr>
                                        <?php endforeach; ?>
                                    </tbody>
                                </table>
                            </div>
                            
                            <div class="mt-4">
                                <canvas id="reportChart"></canvas>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            </div>
            <?php else: ?>
            <div class="card shadow mb-4">
                <div class="card-body text-center py-5">
                    <i class="fas fa-chart-line fa-4x text-gray-300 mb-3"></i>
                    <h4 class="text-gray-800 mb-3">Select a Report Type</h4>
                    <p class="text-gray-600">
                        Choose a report type and date range from the options on the left to generate a report.
                    </p>
                </div>
            </div>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php if ($reportType && !empty($reportData)): ?>
<!-- Chart.js for Reports -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
<script>
document.addEventListener('DOMContentLoaded', function() {
    <?php if (in_array($reportType, ['user_registrations', 'revenue', 'subscription_status'])): ?>
    const ctx = document.getElementById('reportChart').getContext('2d');
    
    <?php if ($reportType === 'user_registrations'): ?>
    const labels = [<?php echo implode(', ', array_map(function($row) { return "'" . date('M d', strtotime($row['date'])) . "'"; }, $reportData)); ?>];
    const data = [<?php echo implode(', ', array_map(function($row) { return $row['count']; }, $reportData)); ?>];
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'User Registrations',
                data: data,
                borderColor: 'rgb(75, 192, 192)',
                tension: 0.1,
                fill: false
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        precision: 0
                    }
                }
            }
        }
    });
    <?php elseif ($reportType === 'revenue'): ?>
    const labels = [<?php echo implode(', ', array_map(function($row) { return "'" . date('M d', strtotime($row['date'])) . "'"; }, $reportData)); ?>];
    const data = [<?php echo implode(', ', array_map(function($row) { return $row['revenue']; }, $reportData)); ?>];
    
    new Chart(ctx, {
        type: 'line',
        data: {
            labels: labels,
            datasets: [{
                label: 'Revenue (₹)',
                data: data,
                borderColor: 'rgb(54, 162, 235)',
                backgroundColor: 'rgba(54, 162, 235, 0.2)',
                tension: 0.1,
                fill: true
            }]
        },
        options: {
            responsive: true,
            scales: {
                y: {
                    beginAtZero: true
                }
            }
        }
    });
    <?php elseif ($reportType === 'subscription_status'): ?>
    const labels = [<?php echo implode(', ', array_map(function($row) { return "'" . ucfirst($row['subscription_status'] ?? 'None') . "'"; }, $reportData)); ?>];
    const data = [<?php echo implode(', ', array_map(function($row) { return $row['count']; }, $reportData)); ?>];
    
    new Chart(ctx, {
        type: 'pie',
        data: {
            labels: labels,
            datasets: [{
                data: data,
                backgroundColor: [
                    'rgba(75, 192, 192, 0.6)',
                    'rgba(255, 159, 64, 0.6)',
                    'rgba(255, 99, 132, 0.6)',
                    'rgba(54, 162, 235, 0.6)'
                ],
                borderColor: [
                    'rgb(75, 192, 192)',
                    'rgb(255, 159, 64)',
                    'rgb(255, 99, 132)',
                    'rgb(54, 162, 235)'
                ],
                borderWidth: 1
            }]
        },
        options: {
            responsive: true
        }
    });
    <?php endif; ?>
    <?php endif; ?>
    
    // Export to CSV functionality
    document.getElementById('exportCSV').addEventListener('click', function() {
        // Get table data
        const table = document.getElementById('reportTable');
        let csv = [];
        
        // Get headers
        let headers = [];
        const headerCells = table.querySelectorAll('thead th');
        headerCells.forEach(cell => {
            headers.push(cell.textContent.trim());
        });
        csv.push(headers.join(','));
        
        // Get rows
        const rows = table.querySelectorAll('tbody tr');
        rows.forEach(row => {
            const cells = row.querySelectorAll('td');
            let rowData = [];
            cells.forEach(cell => {
                // Replace commas with spaces to avoid CSV issues
                rowData.push('"' + cell.textContent.trim().replace(/,/g, ' ') + '"');
            });
            csv.push(rowData.join(','));
        });
        
        // Create CSV file
        const csvContent = 'data:text/csv;charset=utf-8,' + csv.join('\n');
        const encodedUri = encodeURI(csvContent);
        
        // Download CSV
        const link = document.createElement('a');
        link.setAttribute('href', encodedUri);
        link.setAttribute('download', '<?php echo strtolower(str_replace(' ', '_', $reportTitle)); ?>_<?php echo date('Y-m-d'); ?>.csv');
        document.body.appendChild(link);
        link.click();
        document.body.removeChild(link);
    });
});
</script>
<?php endif; ?>

<?php
// Include footer
include 'includes/footer.php';
?>
