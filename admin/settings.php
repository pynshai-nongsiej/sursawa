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

// Only allow admins to access settings
if ($_SESSION['role'] !== 'admin') {
    header("Location: dashboard.php");
    exit;
}

// Include header
include 'includes/header.php';

// Process form submissions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action'])) {
        switch ($_POST['action']) {
            case 'update_general':
                // Update general settings
                try {
                    $site_name = $_POST['site_name'];
                    $site_description = $_POST['site_description'];
                    $contact_email = $_POST['contact_email'];
                    $support_phone = $_POST['support_phone'];
                    
                    // Check if settings table exists
                    $tableExists = $pdo->query("SHOW TABLES LIKE 'settings'")->rowCount() > 0;
                    
                    if (!$tableExists) {
                        // Create settings table if it doesn't exist
                        $pdo->exec("CREATE TABLE settings (
                            id INT AUTO_INCREMENT PRIMARY KEY,
                            setting_key VARCHAR(100) NOT NULL UNIQUE,
                            setting_value TEXT,
                            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
                            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
                        )");
                    }
                    
                    // Update or insert settings
                    $settings = [
                        'site_name' => $site_name,
                        'site_description' => $site_description,
                        'contact_email' => $contact_email,
                        'support_phone' => $support_phone
                    ];
                    
                    foreach ($settings as $key => $value) {
                        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) 
                                              VALUES (?, ?) 
                                              ON DUPLICATE KEY UPDATE setting_value = ?");
                        $stmt->execute([$key, $value, $value]);
                    }
                    
                    // Log activity
                    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                          VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], 'update', 'settings', 0, "Updated general settings"]);
                    
                    $successMessage = "General settings updated successfully!";
                } catch (Exception $e) {
                    $errorMessage = "Error updating settings: " . $e->getMessage();
                }
                break;
                
            case 'update_subscription':
                // Update subscription settings
                try {
                    $monthly_price = $_POST['monthly_price'];
                    $yearly_price = $_POST['yearly_price'];
                    $trial_days = $_POST['trial_days'];
                    
                    // Check if subscription_plans table exists
                    $tableExists = $pdo->query("SHOW TABLES LIKE 'subscription_plans'")->rowCount() > 0;
                    
                    if ($tableExists) {
                        // Update monthly plan
                        $stmt = $pdo->prepare("UPDATE subscription_plans SET price = ?, updated_at = NOW() WHERE id = 1");
                        $stmt->execute([$monthly_price]);
                        
                        // Update yearly plan
                        $stmt = $pdo->prepare("UPDATE subscription_plans SET price = ?, updated_at = NOW() WHERE id = 2");
                        $stmt->execute([$yearly_price]);
                    } else {
                        // Insert into settings table
                        $settings = [
                            'monthly_price' => $monthly_price,
                            'yearly_price' => $yearly_price,
                            'trial_days' => $trial_days
                        ];
                        
                        foreach ($settings as $key => $value) {
                            $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) 
                                                  VALUES (?, ?) 
                                                  ON DUPLICATE KEY UPDATE setting_value = ?");
                            $stmt->execute([$key, $value, $value]);
                        }
                    }
                    
                    // Log activity
                    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                          VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], 'update', 'settings', 0, "Updated subscription settings"]);
                    
                    $successMessage = "Subscription settings updated successfully!";
                } catch (Exception $e) {
                    $errorMessage = "Error updating subscription settings: " . $e->getMessage();
                }
                break;
                
            case 'update_payment':
                // Update payment settings
                try {
                    $payment_gateway = $_POST['payment_gateway'];
                    $merchant_id = $_POST['merchant_id'];
                    $api_key = $_POST['api_key'];
                    $test_mode = isset($_POST['test_mode']) ? 1 : 0;
                    
                    // Update settings
                    $settings = [
                        'payment_gateway' => $payment_gateway,
                        'merchant_id' => $merchant_id,
                        'api_key' => $api_key,
                        'test_mode' => $test_mode
                    ];
                    
                    foreach ($settings as $key => $value) {
                        $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) 
                                              VALUES (?, ?) 
                                              ON DUPLICATE KEY UPDATE setting_value = ?");
                        $stmt->execute([$key, $value, $value]);
                    }
                    
                    // Log activity
                    $stmt = $pdo->prepare("INSERT INTO activity_log (user_id, action, entity_type, entity_id, details, created_at) 
                                          VALUES (?, ?, ?, ?, ?, NOW())");
                    $stmt->execute([$_SESSION['user_id'], 'update', 'settings', 0, "Updated payment settings"]);
                    
                    $successMessage = "Payment settings updated successfully!";
                } catch (Exception $e) {
                    $errorMessage = "Error updating payment settings: " . $e->getMessage();
                }
                break;
        }
    }
}

// Get current settings
try {
    // Check if settings table exists
    $tableExists = $pdo->query("SHOW TABLES LIKE 'settings'")->rowCount() > 0;
    
    if ($tableExists) {
        $settingsResult = $pdo->query("SELECT setting_key, setting_value FROM settings")->fetchAll(PDO::FETCH_KEY_PAIR);
    } else {
        $settingsResult = [];
    }
    
    // Default values
    $settings = [
        'site_name' => $settingsResult['site_name'] ?? 'Sursawa Khasi',
        'site_description' => $settingsResult['site_description'] ?? 'Your premier source for Khasi music lyrics and exclusive artist connections',
        'contact_email' => $settingsResult['contact_email'] ?? 'contact@sursawakhasi.com',
        'support_phone' => $settingsResult['support_phone'] ?? '+91 9876543210',
        'monthly_price' => $settingsResult['monthly_price'] ?? '199',
        'yearly_price' => $settingsResult['yearly_price'] ?? '1999',
        'trial_days' => $settingsResult['trial_days'] ?? '7',
        'payment_gateway' => $settingsResult['payment_gateway'] ?? 'razorpay',
        'merchant_id' => $settingsResult['merchant_id'] ?? '',
        'api_key' => $settingsResult['api_key'] ?? '',
        'test_mode' => $settingsResult['test_mode'] ?? '1'
    ];
    
    // Check if subscription_plans table exists
    $plansTableExists = $pdo->query("SHOW TABLES LIKE 'subscription_plans'")->rowCount() > 0;
    
    if ($plansTableExists) {
        $plans = $pdo->query("SELECT * FROM subscription_plans")->fetchAll(PDO::FETCH_ASSOC);
        
        foreach ($plans as $plan) {
            if ($plan['name'] === 'Monthly') {
                $settings['monthly_price'] = $plan['price'];
            } elseif ($plan['name'] === 'Yearly') {
                $settings['yearly_price'] = $plan['price'];
            }
        }
    }
} catch (PDOException $e) {
    $errorMessage = "Error fetching settings: " . $e->getMessage();
    $settings = [
        'site_name' => 'Sursawa Khasi',
        'site_description' => 'Your premier source for Khasi music lyrics and exclusive artist connections',
        'contact_email' => 'contact@sursawakhasi.com',
        'support_phone' => '+91 9876543210',
        'monthly_price' => '199',
        'yearly_price' => '1999',
        'trial_days' => '7',
        'payment_gateway' => 'razorpay',
        'merchant_id' => '',
        'api_key' => '',
        'test_mode' => '1'
    ];
}
?>

<!-- Settings Content -->
<div class="container-fluid py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="h3 mb-0 text-gray-800">Settings</h1>
    </div>
    
    <!-- Display Messages -->
    <?php if (isset($successMessage)): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?php echo $successMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <?php if (isset($errorMessage)): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?php echo $errorMessage; ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
    <?php endif; ?>
    
    <!-- Settings Tabs -->
    <div class="card shadow mb-4">
        <div class="card-header py-3">
            <ul class="nav nav-tabs card-header-tabs" id="settingsTabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab" aria-controls="general" aria-selected="true">General</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="subscription-tab" data-bs-toggle="tab" data-bs-target="#subscription" type="button" role="tab" aria-controls="subscription" aria-selected="false">Subscription</button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="payment-tab" data-bs-toggle="tab" data-bs-target="#payment" type="button" role="tab" aria-controls="payment" aria-selected="false">Payment</button>
                </li>
            </ul>
        </div>
        <div class="card-body">
            <div class="tab-content" id="settingsTabsContent">
                <!-- General Settings -->
                <div class="tab-pane fade show active" id="general" role="tabpanel" aria-labelledby="general-tab">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_general">
                        
                        <div class="mb-3">
                            <label for="site_name" class="form-label">Site Name</label>
                            <input type="text" class="form-control" id="site_name" name="site_name" value="<?php echo htmlspecialchars($settings['site_name']); ?>" required>
                        </div>
                        
                        <div class="mb-3">
                            <label for="site_description" class="form-label">Site Description</label>
                            <textarea class="form-control" id="site_description" name="site_description" rows="3"><?php echo htmlspecialchars($settings['site_description']); ?></textarea>
                        </div>
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="contact_email" class="form-label">Contact Email</label>
                                <input type="email" class="form-control" id="contact_email" name="contact_email" value="<?php echo htmlspecialchars($settings['contact_email']); ?>" required>
                            </div>
                            <div class="col-md-6">
                                <label for="support_phone" class="form-label">Support Phone</label>
                                <input type="text" class="form-control" id="support_phone" name="support_phone" value="<?php echo htmlspecialchars($settings['support_phone']); ?>">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Save General Settings</button>
                    </form>
                </div>
                
                <!-- Subscription Settings -->
                <div class="tab-pane fade" id="subscription" role="tabpanel" aria-labelledby="subscription-tab">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_subscription">
                        
                        <div class="row mb-3">
                            <div class="col-md-6">
                                <label for="monthly_price" class="form-label">Monthly Subscription Price (₹)</label>
                                <input type="number" class="form-control" id="monthly_price" name="monthly_price" value="<?php echo htmlspecialchars($settings['monthly_price']); ?>" min="0" step="0.01" required>
                            </div>
                            <div class="col-md-6">
                                <label for="yearly_price" class="form-label">Yearly Subscription Price (₹)</label>
                                <input type="number" class="form-control" id="yearly_price" name="yearly_price" value="<?php echo htmlspecialchars($settings['yearly_price']); ?>" min="0" step="0.01" required>
                            </div>
                        </div>
                        
                        <div class="mb-3">
                            <label for="trial_days" class="form-label">Free Trial Days</label>
                            <input type="number" class="form-control" id="trial_days" name="trial_days" value="<?php echo htmlspecialchars($settings['trial_days']); ?>" min="0" required>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Save Subscription Settings</button>
                    </form>
                </div>
                
                <!-- Payment Settings -->
                <div class="tab-pane fade" id="payment" role="tabpanel" aria-labelledby="payment-tab">
                    <form method="POST">
                        <input type="hidden" name="action" value="update_payment">
                        
                        <div class="mb-3">
                            <label for="payment_gateway" class="form-label">Payment Gateway</label>
                            <select class="form-select" id="payment_gateway" name="payment_gateway" required>
                                <option value="razorpay" <?php echo $settings['payment_gateway'] === 'razorpay' ? 'selected' : ''; ?>>Razorpay</option>
                                <option value="paytm" <?php echo $settings['payment_gateway'] === 'paytm' ? 'selected' : ''; ?>>Paytm</option>
                                <option value="stripe" <?php echo $settings['payment_gateway'] === 'stripe' ? 'selected' : ''; ?>>Stripe</option>
                            </select>
                        </div>
                        
                        <div class="mb-3">
                            <label for="merchant_id" class="form-label">Merchant ID</label>
                            <input type="text" class="form-control" id="merchant_id" name="merchant_id" value="<?php echo htmlspecialchars($settings['merchant_id']); ?>">
                        </div>
                        
                        <div class="mb-3">
                            <label for="api_key" class="form-label">API Key</label>
                            <input type="password" class="form-control" id="api_key" name="api_key" value="<?php echo htmlspecialchars($settings['api_key']); ?>">
                        </div>
                        
                        <div class="mb-3 form-check">
                            <input type="checkbox" class="form-check-input" id="test_mode" name="test_mode" <?php echo $settings['test_mode'] ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="test_mode">Test Mode</label>
                        </div>
                        
                        <button type="submit" class="btn btn-primary">Save Payment Settings</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

<?php
// Include footer
include 'includes/footer.php';
?>
