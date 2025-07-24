<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header('Location: login.php?redirect=subscription');
    exit;
}

// Check if form was submitted
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: subscription.php');
    exit;
}

// Get form data
$plan_id = isset($_POST['plan_id']) ? intval($_POST['plan_id']) : 0;
$payment_method = isset($_POST['payment_method']) ? trim($_POST['payment_method']) : '';
$phone = isset($_POST['phone']) ? trim($_POST['phone']) : '';
$auto_renew = isset($_POST['auto_renew']) ? true : false;

// Validate data
if ($plan_id <= 0 || empty($payment_method) || empty($phone)) {
    $_SESSION['payment_error'] = 'Invalid payment information. Please try again.';
    header('Location: subscription.php?plan=' . $plan_id);
    exit;
}

// Get plan details
try {
    $stmt = $pdo->prepare("SELECT * FROM subscription_plans WHERE id = ?");
    $stmt->execute([$plan_id]);
    $plan = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$plan) {
        $_SESSION['payment_error'] = 'Selected plan does not exist.';
        header('Location: subscription.php');
        exit;
    }
} catch (PDOException $e) {
    $_SESSION['payment_error'] = 'Database error: ' . $e->getMessage();
    header('Location: subscription.php?plan=' . $plan_id);
    exit;
}

// In a real application, you would integrate with a payment gateway here
// For this demo, we'll simulate a successful payment

// Generate a transaction ID
$transaction_id = 'TXN' . time() . rand(1000, 9999);

// Calculate subscription dates
$start_date = new DateTime();
$end_date = clone $start_date;
$end_date->modify('+' . $plan['duration_days'] . ' days');

try {
    // Begin transaction
    $pdo->beginTransaction();
    
    // Insert subscription record
    $stmt = $pdo->prepare("
        INSERT INTO user_subscriptions 
        (user_id, plan_id, start_date, end_date, payment_id, payment_status, auto_renew, created_at) 
        VALUES (?, ?, ?, ?, ?, 'completed', ?, NOW())
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        $plan_id,
        $start_date->format('Y-m-d H:i:s'),
        $end_date->format('Y-m-d H:i:s'),
        $transaction_id,
        $auto_renew ? 1 : 0
    ]);
    
    $subscription_id = $pdo->lastInsertId();
    
    // Insert payment transaction record
    $stmt = $pdo->prepare("
        INSERT INTO payment_transactions 
        (user_id, subscription_id, amount, payment_method, transaction_id, status, created_at) 
        VALUES (?, ?, ?, ?, ?, 'completed', NOW())
    ");
    $stmt->execute([
        $_SESSION['user_id'],
        $subscription_id,
        $plan['price'],
        $payment_method,
        $transaction_id
    ]);
    
    // Update user's premium status in session
    $_SESSION['user_premium'] = true;
    
    // Log acceptance of Terms and Privacy Policy
    $stmt = $pdo->prepare("INSERT INTO user_agreements (user_id, agreement_type, accepted_at, ip_address) VALUES (?, 'terms_and_privacy', NOW(), ?)");
    $stmt->execute([$_SESSION['user_id'], $_SERVER['REMOTE_ADDR']]);
    
    // Commit transaction
    $pdo->commit();
    
    // Set success message
    $_SESSION['payment_success'] = true;
    $_SESSION['transaction_id'] = $transaction_id;
    $_SESSION['plan_name'] = $plan['name'];
    $_SESSION['subscription_end'] = $end_date->format('F j, Y');
    
    // Redirect to success page
    header('Location: payment-success.php');
    exit;
    
} catch (PDOException $e) {
    // Rollback transaction on error
    $pdo->rollBack();
    
    $_SESSION['payment_error'] = 'Payment processing failed: ' . $e->getMessage();
    header('Location: subscription.php?plan=' . $plan_id);
    exit;
}
?>
