<?php
// Start session
session_start();

// Include database configuration
require_once 'db/config.php';

// Check if user is logged in
$is_logged_in = isset($_SESSION['user_id']);
$redirect = isset($_GET['redirect']) ? $_GET['redirect'] : '';

// If not logged in, redirect to login page
if (!$is_logged_in) {
    header('Location: login.php?redirect=subscription' . ($redirect ? '&next=' . urlencode($redirect) : ''));
    exit;
}

include 'components/header.php';
// Check if user already has an active subscription
$has_active_subscription = false;
$current_plan = null;
$subscription_end_date = null;

try {
    // First check if user has subscription_status = 'active' in users table
    $stmt = $pdo->prepare("SELECT subscription_status, is_premium FROM users WHERE id = ?");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);
    $status = $user['subscription_status'] ?? 'none';
    
    // Make sure session variable matches database status
    $_SESSION['user_premium'] = ($user['is_premium'] == 1);
    
    if ($status === 'active' && $user['is_premium'] == 1) {
        // User has active subscription status in users table
        $has_active_subscription = true;
        
        // Set default plan info if no detailed subscription record exists
        $current_plan = [
            'plan_name' => 'Premium Membership',
            'price' => '999'
        ];
        
        // Set default end date to 1 year from now if not known
        $subscription_end_date = new DateTime();
        $subscription_end_date->modify('+1 year');
    } else {
        // User doesn't have an active subscription
        $has_active_subscription = false;
        $_SESSION['user_premium'] = false;
    }
    
    // Also check the user_subscriptions table for more detailed info
    $stmt = $pdo->prepare("
        SELECT us.*, sp.name as plan_name, sp.price, sp.features
        FROM user_subscriptions us
        JOIN subscription_plans sp ON us.plan_id = sp.id
        WHERE us.user_id = ? AND us.end_date > NOW() AND us.payment_status = 'completed'
        ORDER BY us.end_date DESC
        LIMIT 1
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $subscription = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($subscription) {
        $has_active_subscription = true;
        $current_plan = $subscription;
        $subscription_end_date = new DateTime($subscription['end_date']);
        
        // Update session variable
        $_SESSION['user_premium'] = true;
    } else if (!$has_active_subscription) {
        // Only set to false if we haven't already determined the user has a subscription
        $_SESSION['user_premium'] = false;
    }
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
}

// Get subscription plans
try {
    $stmt = $pdo->query("SELECT * FROM subscription_plans ORDER BY price ASC");
    $plans = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $error = "Database error: " . $e->getMessage();
    $plans = [];
}

// Handle plan selection
$selected_plan_id = isset($_GET['plan']) ? intval($_GET['plan']) : 0;
$selected_plan = null;

if ($selected_plan_id > 0) {
    foreach ($plans as $plan) {
        if ($plan['id'] == $selected_plan_id) {
            $selected_plan = $plan;
            break;
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <script src="js/hide-debug.js"></script>
    <meta charset="utf-8"/>
    <meta content="width=device-width, initial-scale=1.0" name="viewport"/>
    <title>Premium Subscription - Sursawa Khasi</title>
    <link href="data:image/x-icon;base64," rel="icon" type="image/x-icon"/>
    <link crossorigin="" href="https://fonts.gstatic.com/" rel="preconnect"/>
    <link as="style" href="https://fonts.googleapis.com/css2?display=swap&amp;family=Noto+Sans%3Awght%40400%3B500%3B700%3B900&amp;family=Spline+Sans%3Awght%40400%3B500%3B700&amp;family=Poppins:wght@400;600;700" onload="this.rel='stylesheet'" rel="stylesheet"/>
    <link href="https://fonts.googleapis.com/icon?family=Material+Icons" rel="stylesheet"/>
    <script src="https://cdn.tailwindcss.com?plugins=forms,container-queries"></script>
    <style>
        body {
            font-family: 'Noto Sans', sans-serif;
            background-color: #f8f9fa;
            color: #333;
        }
        
        .pricing-card {
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }
        
        .pricing-card:hover {
            transform: translateY(-10px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .pricing-card.popular::before {
            content: 'Most Popular';
            position: absolute;
            top: 12px;
            right: -30px;
            background: linear-gradient(135deg, #FFD700, #FFA500);
            color: white;
            padding: 5px 40px;
            font-size: 12px;
            font-weight: bold;
            transform: rotate(45deg);
        }
        
        .feature-list li {
            margin-bottom: 10px;
            display: flex;
            align-items: center;
        }
        
        .feature-list li .material-icons {
            color: #4EC9D3;
            margin-right: 10px;
            font-size: 18px;
        }
        
        .payment-method-card {
            transition: all 0.3s ease;
            cursor: pointer;
        }
        
        .payment-method-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .payment-method-card.selected {
            border-color: #4EC9D3;
            background-color: rgba(78, 201, 211, 0.05);
        }
        
        /* Animation */
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(20px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        .animate-fade-in {
            animation: fadeIn 0.8s ease-in-out;
        }
        
        .stagger-animation > * {
            opacity: 0;
            animation: fadeIn 0.5s ease-in-out forwards;
        }
        
        .stagger-animation > *:nth-child(1) { animation-delay: 0.1s; }
        .stagger-animation > *:nth-child(2) { animation-delay: 0.2s; }
        .stagger-animation > *:nth-child(3) { animation-delay: 0.3s; }
    </style>
</head>
<body class="bg-[#f8f9fa]">
    
    <!-- Decorative elements -->
    <?php include 'components/decorative-elements.php'; ?>
    
    <!-- Main content -->
    <div class="container mx-auto px-4 py-8">
        <h1 class="text-4xl font-bold text-center mb-2 text-gray-800 animate-fade-in">Premium Membership</h1>
        <p class="text-center text-gray-600 mb-8 animate-fade-in">Unlock exclusive features and connect directly with artists</p>
        
        <?php if ($has_active_subscription): ?>
        <!-- Active subscription info -->
        <div class="bg-white rounded-xl p-6 shadow-lg mb-10 animate-fade-in">
            <div class="flex flex-col md:flex-row items-center justify-between">
                <div class="mb-4 md:mb-0 md:mr-6">
                    <div class="flex items-center mb-2">
                        <span class="material-icons text-yellow-500 mr-2">stars</span>
                        <h2 class="text-2xl font-bold text-gray-800">You're a Premium Member!</h2>
                    </div>
                    <p class="text-gray-600 mb-2">You currently have the <strong><?php echo htmlspecialchars($current_plan['plan_name']); ?></strong> plan.</p>
                    <p class="text-gray-600">Your subscription is active until <strong><?php echo $subscription_end_date->format('F j, Y'); ?></strong>.</p>
                </div>
                <div>
                    <a href="manage-subscription.php" class="bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white font-semibold py-2 px-6 rounded-lg transition duration-300">
                        Manage Subscription
                    </a>
                </div>
            </div>
        </div>
        <?php endif; ?>
        
        <?php if (!$selected_plan): ?>
        <!-- Pricing plans -->
        <div class="grid grid-cols-1 md:grid-cols-3 gap-8 mb-16 stagger-animation">
            <?php foreach ($plans as $index => $plan): 
                $features = json_decode($plan['features'], true);
                $is_popular = $index == 1; // Mark the middle plan as popular
            ?>
            <div class="pricing-card bg-white rounded-xl overflow-hidden shadow-lg <?php echo $is_popular ? 'popular' : ''; ?>">
                <div class="bg-gradient-to-r <?php echo $is_popular ? 'from-yellow-400 to-amber-500' : 'from-[#4EC9D3] to-[#3ab8c4]'; ?> text-white p-6">
                    <h3 class="text-2xl font-bold mb-1"><?php echo htmlspecialchars($plan['name']); ?></h3>
                    <div class="flex items-end">
                        <span class="text-3xl font-bold">₹<?php echo number_format($plan['price'], 0); ?></span>
                        <span class="text-sm ml-1 mb-1">/ <?php echo $plan['duration_days'] == 365 ? 'year' : 'month'; ?></span>
                    </div>
                </div>
                <div class="p-6">
                    <ul class="feature-list mb-6">
                        <?php foreach ($features as $feature): ?>
                        <li>
                            <span class="material-icons">check_circle</span>
                            <?php echo htmlspecialchars($feature); ?>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <?php if ($has_active_subscription): ?>
                    <button disabled class="block w-full text-center py-3 px-4 rounded-lg font-semibold bg-gray-300 text-gray-600 cursor-not-allowed">
                        Already Subscribed
                    </button>
                    <?php else: ?>
                    <a href="subscription.php?plan=<?php echo $plan['id']; ?>" class="block w-full text-center py-3 px-4 rounded-lg font-semibold transition-colors <?php echo $is_popular ? 'bg-gradient-to-r from-yellow-400 to-amber-500 hover:from-yellow-500 hover:to-amber-600 text-white' : 'bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white'; ?>">
                        Select Plan
                    </a>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Premium benefits -->
        <div class="bg-white rounded-xl p-8 shadow-lg animate-fade-in">
            <h2 class="text-2xl font-bold mb-6 text-center">Why Go Premium?</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-8">
                <div class="text-center">
                    <div class="bg-yellow-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                        <span class="material-icons text-yellow-600" style="font-size: 2rem;">chat</span>
                    </div>
                    <h3 class="text-lg font-bold mb-2">Exclusive Artist Access</h3>
                    <p class="text-gray-600">Connect directly with your favorite Khasi artists in premium-only chat rooms.</p>
                </div>
                <div class="text-center">
                    <div class="bg-yellow-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                        <span class="material-icons text-yellow-600" style="font-size: 2rem;">music_note</span>
                    </div>
                    <h3 class="text-lg font-bold mb-2">Early Access</h3>
                    <p class="text-gray-600">Be the first to hear new releases and get exclusive behind-the-scenes content.</p>
                </div>
                <div class="text-center">
                    <div class="bg-yellow-100 rounded-full w-16 h-16 flex items-center justify-center mx-auto mb-4">
                        <span class="material-icons text-yellow-600" style="font-size: 2rem;">star</span>
                    </div>
                    <h3 class="text-lg font-bold mb-2">Ad-Free Experience</h3>
                    <p class="text-gray-600">Enjoy an ad-free experience across the entire Sursawa Khasi platform.</p>
                </div>
            </div>
        </div>
        <?php else: ?>
        <?php if ($has_active_subscription && $selected_plan): ?>
        <div class="max-w-3xl mx-auto">
            <div class="bg-white rounded-xl overflow-hidden shadow-lg mb-8 animate-fade-in">
                <div class="bg-gradient-to-r from-red-400 to-red-600 text-white p-6">
                    <h2 class="text-2xl font-bold mb-2">You Already Have an Active Subscription</h2>
                    <p>You cannot purchase a new plan while you have an active subscription.</p>
                </div>
                <div class="p-6">
                    <p class="text-gray-700 mb-6">Please manage your current subscription before purchasing a new plan.</p>
                    <div class="flex justify-center">
                        <a href="manage-subscription.php" class="bg-[#4EC9D3] hover:bg-[#3ab8c4] text-white font-semibold py-2 px-6 rounded-lg transition duration-300">
                            Manage Current Subscription
                        </a>
                    </div>
                </div>
            </div>
        </div>
        <?php elseif (!$has_active_subscription && $selected_plan): ?>
        <div class="max-w-3xl mx-auto">
            <div class="bg-white rounded-xl overflow-hidden shadow-lg mb-8 animate-fade-in">
                <div class="bg-gradient-to-r from-[#4EC9D3] to-[#3ab8c4] text-white p-6">
                    <h2 class="text-2xl font-bold mb-2">Complete Your Purchase</h2>
                    <p>You're subscribing to the <strong><?php echo htmlspecialchars($selected_plan['name']); ?></strong> plan</p>
                </div>
                <div class="p-6">
                    <div class="flex justify-between items-center border-b border-gray-200 pb-4 mb-4">
                        <div>
                            <h3 class="text-lg font-bold"><?php echo htmlspecialchars($selected_plan['name']); ?></h3>
                            <p class="text-gray-600"><?php echo $selected_plan['duration_days'] == 365 ? 'Annual' : 'Monthly'; ?> subscription</p>
                        </div>
                        <div class="text-xl font-bold">₹<?php echo number_format($selected_plan['price'], 0); ?></div>
                    </div>
                    
                    <h3 class="text-lg font-bold mb-4">Payment Method</h3>
                    <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                        <div class="payment-method-card border border-gray-200 rounded-lg p-4 text-center selected">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/24/Paytm_Logo_%28standalone%29.svg/2560px-Paytm_Logo_%28standalone%29.svg.png" alt="Paytm" class="h-8 mx-auto mb-2">
                            <p class="text-sm font-medium">Paytm</p>
                        </div>
                        <div class="payment-method-card border border-gray-200 rounded-lg p-4 text-center">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/e/e1/UPI-Logo-vector.svg/1200px-UPI-Logo-vector.svg.png" alt="UPI" class="h-8 mx-auto mb-2">
                            <p class="text-sm font-medium">UPI</p>
                        </div>
                        <div class="payment-method-card border border-gray-200 rounded-lg p-4 text-center">
                            <img src="https://upload.wikimedia.org/wikipedia/commons/thumb/2/2a/Mastercard-logo.svg/1280px-Mastercard-logo.svg.png" alt="Credit Card" class="h-8 mx-auto mb-2">
                            <p class="text-sm font-medium">Credit Card</p>
                        </div>
                    </div>
                    
                    <form action="process-payment.php" method="post" class="mb-4">
                        <input type="hidden" name="plan_id" value="<?php echo $selected_plan['id']; ?>">
                        <input type="hidden" name="payment_method" value="paytm" id="payment_method">
                        
                        <div class="mb-4">
                            <label for="phone" class="block text-sm font-medium text-gray-700 mb-1">Mobile Number (for Paytm)</label>
                            <input type="tel" id="phone" name="phone" class="w-full px-4 py-2 border border-gray-300 rounded-md focus:ring-[#4EC9D3] focus:border-[#4EC9D3]" placeholder="Enter your mobile number" required>
                        </div>
                        
                        <div class="mb-6">
                            <label class="flex items-center">
                                <input type="checkbox" name="auto_renew" class="h-4 w-4 text-[#4EC9D3] focus:ring-[#4EC9D3] border-gray-300 rounded" checked>
                                <span class="ml-2 text-sm text-gray-700">Auto-renew my subscription</span>
                            </label>
                        </div>
                        
                        <button type="submit" class="w-full bg-gradient-to-r from-yellow-400 to-amber-500 hover:from-yellow-500 hover:to-amber-600 text-white font-bold py-3 px-4 rounded-lg transition-all duration-300 shadow-md hover:shadow-lg">
                            Pay ₹<?php echo number_format($selected_plan['price'], 0); ?>
                        </button>
                    </form>
                    
                    <p class="text-xs text-gray-500 text-center">By completing this purchase, you agree to our <a href="terms-of-service.php" class="text-[#4EC9D3] hover:underline">Terms of Service</a> and <a href="privacy-policy.php" class="text-[#4EC9D3] hover:underline">Privacy Policy</a>.</p>
                </div>
            </div>
            
            <div class="text-center">
                <a href="subscription.php" class="text-[#4EC9D3] hover:text-[#3ab8c4] font-medium">
                    <span class="material-icons align-middle" style="font-size: 1rem;">arrow_back</span>
                    Back to all plans
                </a>
            </div>
        </div>
        <?php endif; ?>
        <?php endif; ?>
        
        <!-- Testimonials -->
        <div class="mt-16">
            <h2 class="text-2xl font-bold text-center mb-8 text-gray-800">What Our Premium Members Say</h2>
            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="bg-white rounded-lg p-6 shadow-md">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 rounded-full bg-cover bg-center mr-4" style="background-image: url('https://source.unsplash.com/random/100x100?portrait&sig=1');"></div>
                        <div>
                            <h3 class="font-bold">Banjop Kharsati</h3>
                            <div class="text-yellow-500 flex">
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                            </div>
                        </div>
                    </div>
                    <p class="text-gray-600">"Being able to chat directly with Lou Majaw was an incredible experience. The premium membership is worth every rupee!"</p>
                </div>
                <div class="bg-white rounded-lg p-6 shadow-md">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 rounded-full bg-cover bg-center mr-4" style="background-image: url('https://source.unsplash.com/random/100x100?portrait&sig=2');"></div>
                        <div>
                            <h3 class="font-bold">Melarisha Lyndem</h3>
                            <div class="text-yellow-500 flex">
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star_half</span>
                            </div>
                        </div>
                    </div>
                    <p class="text-gray-600">"The exclusive content and early access to new releases has made me fall in love with Khasi music all over again."</p>
                </div>
                <div class="bg-white rounded-lg p-6 shadow-md">
                    <div class="flex items-center mb-4">
                        <div class="w-12 h-12 rounded-full bg-cover bg-center mr-4" style="background-image: url('https://source.unsplash.com/random/100x100?portrait&sig=3');"></div>
                        <div>
                            <h3 class="font-bold">Damanbha Laloo</h3>
                            <div class="text-yellow-500 flex">
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                                <span class="material-icons" style="font-size: 16px;">star</span>
                            </div>
                        </div>
                    </div>
                    <p class="text-gray-600">"As an aspiring musician, getting feedback from established artists in the premium chat rooms has been invaluable for my growth."</p>
                </div>
            </div>
        </div>
        
        <!-- FAQ -->
        <div class="mt-16 max-w-3xl mx-auto">
            <h2 class="text-2xl font-bold text-center mb-8 text-gray-800">Frequently Asked Questions</h2>
            <div class="space-y-4">
                <div class="bg-white rounded-lg p-6 shadow-md">
                    <h3 class="font-bold text-lg mb-2">How does the premium subscription work?</h3>
                    <p class="text-gray-600">When you subscribe to a premium plan, you'll immediately get access to all premium features including exclusive artist chat rooms, ad-free experience, and early access to new content.</p>
                </div>
                <div class="bg-white rounded-lg p-6 shadow-md">
                    <h3 class="font-bold text-lg mb-2">Can I cancel my subscription anytime?</h3>
                    <p class="text-gray-600">Yes, you can cancel your subscription at any time. Your premium access will continue until the end of your current billing period.</p>
                </div>
                <div class="bg-white rounded-lg p-6 shadow-md">
                    <h3 class="font-bold text-lg mb-2">Which payment methods do you accept?</h3>
                    <p class="text-gray-600">We accept payments via Paytm, UPI, and all major credit/debit cards. All transactions are secure and encrypted.</p>
                </div>
                <div class="bg-white rounded-lg p-6 shadow-md">
                    <h3 class="font-bold text-lg mb-2">Will my subscription automatically renew?</h3>
                    <p class="text-gray-600">Yes, subscriptions automatically renew unless you turn off auto-renewal in your account settings. We'll send you a reminder email before charging your next payment.</p>
                </div>
            </div>
        </div>
    </div>
<?php include 'components/footer.php'; ?>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Payment method selection
            const paymentCards = document.querySelectorAll('.payment-method-card');
            const paymentMethodInput = document.getElementById('payment_method');
            
            if (paymentCards.length > 0 && paymentMethodInput) {
                paymentCards.forEach(card => {
                    card.addEventListener('click', function() {
                        // Remove selected class from all cards
                        paymentCards.forEach(c => c.classList.remove('selected'));
                        
                        // Add selected class to clicked card
                        this.classList.add('selected');
                        
                        // Update hidden input value
                        const method = this.querySelector('p').textContent.toLowerCase();
                        paymentMethodInput.value = method;
                    });
                });
            }
        });
    </script>
</body>
</html>
