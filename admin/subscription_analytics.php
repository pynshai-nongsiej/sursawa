<?php
// Enable error reporting for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

// Include database configuration
require_once __DIR__ . '/../db/config.php';

// Start session if not already started
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: index.php");
    exit;
}

// Check if transactions table exists
$hasTransactionsTable = false;
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'transactions'");
    $hasTransactionsTable = ($stmt->rowCount() > 0);
} catch (PDOException $e) {
    // Table doesn't exist
    $hasTransactionsTable = false;
}

// Date range filter
$startDate = isset($_GET['start_date']) ? $_GET['start_date'] : date('Y-m-01'); // First day of current month
$endDate = isset($_GET['end_date']) ? $_GET['end_date'] : date('Y-m-d'); // Today

// Get subscription plans
try {
    $stmt = $pdo->query("SHOW TABLES LIKE 'subscription_plans'");
    $hasSubscriptionPlansTable = ($stmt->rowCount() > 0);
    
    if ($hasSubscriptionPlansTable) {
        $stmt = $pdo->query("SELECT * FROM subscription_plans ORDER BY price ASC");
        $subscriptionPlans = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Default plans if table doesn't exist
        $subscriptionPlans = [
            ['id' => 1, 'name' => 'Basic', 'price' => 99],
            ['id' => 2, 'name' => 'Premium', 'price' => 199],
            ['id' => 3, 'name' => 'Annual Premium', 'price' => 1999]
        ];
    }
} catch (PDOException $e) {
    $errorMessage = "Error fetching subscription plans: " . $e->getMessage();
    $subscriptionPlans = [
        ['id' => 1, 'name' => 'Basic', 'price' => 99],
        ['id' => 2, 'name' => 'Premium', 'price' => 199],
        ['id' => 3, 'name' => 'Annual Premium', 'price' => 1999]
    ];
}

// Define price ranges for categorization
$priceRanges = [];
foreach ($subscriptionPlans as $plan) {
    // Create a range of +/- 5 around the plan price to account for slight variations
    $priceRanges[] = [
        'name' => $plan['name'],
        'min' => $plan['price'] - 5,
        'max' => $plan['price'] + 5,
        'count' => 0,
        'revenue' => 0,
        'color' => sprintf('#%06X', mt_rand(0, 0xFFFFFF)) // Random color for the chart
    ];
}

// Add a catch-all category for other amounts
$priceRanges[] = [
    'name' => 'Other Amounts',
    'min' => null,
    'max' => null,
    'count' => 0,
    'revenue' => 0,
    'color' => '#808080' // Gray color for "Other"
];

// Get transaction data categorized by subscription plan price
$transactionsByPlan = [];
$monthlyRevenue = [];
$dateColumn = 'created_at'; // Default column name

if ($hasTransactionsTable) {
    try {
        // Check if transactions table has transaction_date or created_at column
        $columnsResult = $pdo->query("SHOW COLUMNS FROM transactions");
        while ($column = $columnsResult->fetch(PDO::FETCH_ASSOC)) {
            if ($column['Field'] === 'transaction_date') {
                $dateColumn = 'transaction_date';
                break;
            }
        }
        
        // Get all transactions within the date range
        $stmt = $pdo->prepare("SELECT * FROM transactions 
                              WHERE $dateColumn BETWEEN ? AND ? 
                              AND status = 'completed' 
                              ORDER BY $dateColumn ASC");
        $stmt->execute([$startDate . ' 00:00:00', $endDate . ' 23:59:59']);
        $transactions = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Categorize transactions by plan price and description
        foreach ($transactions as $transaction) {
            $amount = $transaction['amount'];
            $description = isset($transaction['description']) ? strtolower($transaction['description']) : '';
            $date = date('Y-m', strtotime($transaction[$dateColumn]));
            
            // Initialize month in monthly revenue if not exists
            if (!isset($monthlyRevenue[$date])) {
                $monthlyRevenue[$date] = 0;
            }
            
            // Add to monthly revenue
            $monthlyRevenue[$date] += $amount;
            
            // First try to categorize by description
            $categorized = false;
            
            // Check if the description contains plan names
            if (strpos($description, 'basic') !== false && abs($amount - 99) < 10) {
                // Basic plan
                $priceRanges[0]['count']++;
                $priceRanges[0]['revenue'] += $amount;
                $categorized = true;
            } elseif (strpos($description, 'premium') !== false && !strpos($description, 'annual') && abs($amount - 199) < 10) {
                // Premium plan
                $priceRanges[1]['count']++;
                $priceRanges[1]['revenue'] += $amount;
                $categorized = true;
            } elseif ((strpos($description, 'annual') !== false || strpos($description, 'yearly') !== false) && abs($amount - 1999) < 20) {
                // Annual Premium plan
                $priceRanges[2]['count']++;
                $priceRanges[2]['revenue'] += $amount;
                $categorized = true;
            }
            
            // If not categorized by description, try by amount
            if (!$categorized) {
                foreach ($priceRanges as &$range) {
                    if ($range['min'] === null || ($amount >= $range['min'] && $amount <= $range['max'])) {
                        $range['count']++;
                        $range['revenue'] += $amount;
                        $categorized = true;
                        break;
                    }
                }
            }
            
            // If still not categorized, add to "Other"
            if (!$categorized) {
                $priceRanges[count($priceRanges) - 1]['count']++;
                $priceRanges[count($priceRanges) - 1]['revenue'] += $amount;
            }
        }
        
        // Sort months chronologically
        ksort($monthlyRevenue);
        
    } catch (PDOException $e) {
        $errorMessage = "Error fetching transaction data: " . $e->getMessage();
    }
}

// Include header
include 'includes/header.php';
?>

<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Subscription Analytics</h1>
        <div>
            <a href="subscription_management.php" class="btn btn-outline-primary me-2">
                <i class="fas fa-crown me-2"></i> Subscription Management
            </a>
            <a href="transactions.php" class="btn btn-outline-secondary">
                <i class="fas fa-list me-2"></i> All Transactions
            </a>
        </div>
    </div>
    
    <!-- Display Messages -->
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $errorMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <!-- Date Range Filter -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Date Range Filter</h6>
        </div>
        <div class="card-body">
            <form method="GET" class="row g-3">
                <div class="col-md-4">
                    <label for="start_date" class="form-label">Start Date</label>
                    <input type="date" class="form-control" id="start_date" name="start_date" value="<?php echo $startDate; ?>">
                </div>
                <div class="col-md-4">
                    <label for="end_date" class="form-label">End Date</label>
                    <input type="date" class="form-control" id="end_date" name="end_date" value="<?php echo $endDate; ?>">
                </div>
                <div class="col-md-4 d-flex align-items-end">
                    <button type="submit" class="btn btn-primary me-2">Apply Filter</button>
                    <a href="subscription_analytics.php" class="btn btn-secondary">Reset</a>
                </div>
            </form>
        </div>
    </div>
    
    <!-- Subscription Plan Distribution -->
    <div class="row">
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Subscription Plan Distribution</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height:300px;">
                        <canvas id="planDistributionChart"></canvas>
                    </div>
                    <div class="mt-4">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Plan</th>
                                        <th>Transactions</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($priceRanges as $range): ?>
                                        <?php if ($range['count'] > 0): ?>
                                        <tr>
                                            <td>
                                                <span class="badge" style="background-color: <?php echo $range['color']; ?>">■</span>
                                                <?php echo $range['name']; ?>
                                            </td>
                                            <td><?php echo $range['count']; ?></td>
                                            <td>₹<?php echo number_format($range['revenue'], 2); ?></td>
                                        </tr>
                                        <?php endif; ?>
                                    <?php endforeach; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <div class="col-xl-6 col-lg-6">
            <div class="card shadow mb-4">
                <div class="card-header py-3">
                    <h6 class="m-0 font-weight-bold text-primary">Monthly Revenue Trend</h6>
                </div>
                <div class="card-body">
                    <div class="chart-container" style="position: relative; height:300px;">
                        <canvas id="monthlyRevenueChart"></canvas>
                    </div>
                    <div class="mt-4">
                        <div class="table-responsive">
                            <table class="table table-bordered">
                                <thead>
                                    <tr>
                                        <th>Month</th>
                                        <th>Revenue</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    <?php foreach ($monthlyRevenue as $month => $revenue): ?>
                                    <tr>
                                        <td><?php echo date('F Y', strtotime($month . '-01')); ?></td>
                                        <td>₹<?php echo number_format($revenue, 2); ?></td>
                                    </tr>
                                    <?php endforeach; ?>
                                    <?php if (empty($monthlyRevenue)): ?>
                                    <tr>
                                        <td colspan="2" class="text-center">No data available</td>
                                    </tr>
                                    <?php endif; ?>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <!-- Subscription Plans Reference -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <h6 class="m-0 font-weight-bold text-primary">Subscription Plans Reference</h6>
        </div>
        <div class="card-body">
            <div class="table-responsive">
                <table class="table table-bordered">
                    <thead>
                        <tr>
                            <th>Plan Name</th>
                            <th>Price (₹)</th>
                            <th>Description</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($subscriptionPlans as $plan): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($plan['name']); ?></td>
                            <td>₹<?php echo number_format($plan['price'], 2); ?></td>
                            <td><?php echo htmlspecialchars($plan['description'] ?? ''); ?></td>
                        </tr>
                        <?php endforeach; ?>
                        <?php if (empty($subscriptionPlans)): ?>
                        <tr>
                            <td colspan="3" class="text-center">No subscription plans defined</td>
                        </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<!-- Include Chart.js -->
<script src="https://cdn.jsdelivr.net/npm/chart.js"></script>

<script>
document.addEventListener('DOMContentLoaded', function() {
    // Plan Distribution Chart
    const planCtx = document.getElementById('planDistributionChart').getContext('2d');
    const planData = {
        labels: [
            <?php 
            foreach ($priceRanges as $range) {
                if ($range['count'] > 0) {
                    echo "'" . $range['name'] . "', ";
                }
            }
            ?>
        ],
        datasets: [
            {
                label: 'Transactions',
                data: [
                    <?php 
                    foreach ($priceRanges as $range) {
                        if ($range['count'] > 0) {
                            echo $range['count'] . ", ";
                        }
                    }
                    ?>
                ],
                backgroundColor: [
                    <?php 
                    foreach ($priceRanges as $range) {
                        if ($range['count'] > 0) {
                            echo "'" . $range['color'] . "', ";
                        }
                    }
                    ?>
                ]
            }
        ]
    };
    
    new Chart(planCtx, {
        type: 'pie',
        data: planData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'right',
                }
            }
        }
    });
    
    // Monthly Revenue Chart
    const monthlyCtx = document.getElementById('monthlyRevenueChart').getContext('2d');
    const monthlyData = {
        labels: [
            <?php 
            foreach ($monthlyRevenue as $month => $revenue) {
                echo "'" . date('M Y', strtotime($month . '-01')) . "', ";
            }
            ?>
        ],
        datasets: [
            {
                label: 'Monthly Revenue',
                data: [
                    <?php 
                    foreach ($monthlyRevenue as $revenue) {
                        echo $revenue . ", ";
                    }
                    ?>
                ],
                backgroundColor: 'rgba(78, 115, 223, 0.2)',
                borderColor: 'rgba(78, 115, 223, 1)',
                borderWidth: 1
            }
        ]
    };
    
    new Chart(monthlyCtx, {
        type: 'bar',
        data: monthlyData,
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: {
                        callback: function(value) {
                            return '₹' + value;
                        }
                    }
                }
            }
        }
    });
});
</script>

<?php include 'includes/footer.php'; ?>
