<?php
/**
 * PROCESS PAYMENT PAGE
 * Handles payment processing for bookings
 * 
 * This is a SIMULATION - no real money is transferred
 * But all data is saved to database for record keeping
 */

require_once 'includes/config.php';
require_once 'includes/functions.php';

// ========================================
// CHECK USER LOGIN
// ========================================
if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to make a payment';
    redirect('login.php');
}

// ========================================
// GET PAYMENT DETAILS
// ========================================
$booking_id = 0;
$amount = 0;
$method = '';

// Check if this is POST request (form submission)
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    $amount = isset($_POST['amount']) ? (float)$_POST['amount'] : 0;
    $method = isset($_POST['payment_method']) ? $_POST['payment_method'] : '';
} 
// Check if this is GET request (initial page load)
elseif (isset($_GET['booking_id']) && isset($_GET['amount'])) {
    $booking_id = (int)$_GET['booking_id'];
    $amount = (float)$_GET['amount'];
    $method = isset($_GET['method']) ? $_GET['method'] : '';
}

// ========================================
// VALIDATE INPUT
// ========================================
if ($booking_id === 0) {
    $_SESSION['error'] = 'Invalid booking ID';
    redirect('owner/dashboard.php');
}

if ($amount <= 0) {
    $_SESSION['error'] = 'Invalid amount';
    redirect("owner/booking-confirmation.php?id=$booking_id");
}

// ========================================
// VERIFY BOOKING BELONGS TO LOGGED-IN USER
// ========================================
$stmt = $pdo->prepare("
    SELECT b.*, m.shop_name, m.specialization 
    FROM bookings b
    JOIN mechanics m ON b.mechanic_id = m.mechanic_id
    WHERE b.booking_id = ? AND b.customer_id = ?
");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['error'] = 'Booking not found or access denied';
    redirect('owner/dashboard.php');
}

// Check if booking already paid
if ($booking['payment_status'] === 'paid') {
    $_SESSION['info'] = 'This booking has already been paid';
    redirect("receipt.php?booking_id=$booking_id");
}

// ========================================
// IF FORM SUBMITTED (POST) - PROCESS PAYMENT
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Validate payment method
    $valid_methods = ['mtn_momo', 'orange_money', 'card', 'cash'];
    if (!in_array($method, $valid_methods)) {
        $_SESSION['error'] = 'Please select a valid payment method';
        redirect("process-payment.php?booking_id=$booking_id&amount=$amount");
    }
    
    // Generate unique transaction reference
    $transaction_ref = 'TXN-' . date('Ymd') . '-' . strtoupper(uniqid());
    
    // Start database transaction
    $pdo->beginTransaction();
    
    try {
        
        // ========================================
        // 1. INSERT PAYMENT RECORD
        // ========================================
        $stmt = $pdo->prepare("
            INSERT INTO payments (
                booking_id, 
                user_id, 
                amount, 
                payment_method, 
                transaction_reference, 
                status
            ) VALUES (?, ?, ?, ?, ?, 'success')
        ");
        
        $stmt->execute([
            $booking_id,
            $_SESSION['user_id'],
            $amount,
            $method,
            $transaction_ref
        ]);
        
        $payment_id = $pdo->lastInsertId();
        
        // ========================================
        // 2. UPDATE BOOKING PAYMENT STATUS
        // ========================================
        $stmt = $pdo->prepare("
            UPDATE bookings 
            SET payment_status = 'paid' 
            WHERE booking_id = ?
        ");
        $stmt->execute([$booking_id]);
        
        // Commit transaction
        $pdo->commit();
        
        // ========================================
        // 3. REDIRECT TO RECEIPT PAGE
        // ========================================
        $_SESSION['success'] = 'Payment completed successfully!';
        redirect("receipt.php?payment_id=$payment_id&ref=$transaction_ref");
        
    } catch (Exception $e) {
        // Rollback on error
        $pdo->rollBack();
        
        // Log error
        error_log("Payment error: " . $e->getMessage());
        
        // Show error to user
        $_SESSION['error'] = 'Payment processing failed. Please try again.';
        redirect("owner/booking-confirmation.php?id=$booking_id");
    }
}

// ========================================
// DISPLAY PAYMENT PAGE (GET request)
// ========================================
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Process Payment - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/payment.css">
</head>
<body>
    <!-- NAVIGATION BAR -->
    <nav class="navbar">
        <div class="container">
            <div class="logo">
                <i class="bi bi-gear-wide-connected"></i>
                <a href="index.php">AutoConnect237</a>
            </div>
            
            <div class="menu-toggle">
                <i class="bi bi-list"></i>
            </div>
            
           <ul class="nav-links">
    <li><a href="index.php">Home</a></li>
    <li><a href="#about">About</a></li>
    <li><a href="#features">How it Works</a></li>
    <li><a href="#testimonials">Reviews</a></li>
    <li><a href="#contact">Contact</a></li>
    
    <?php if(isLoggedIn()): ?>
        <!-- Show these when logged in -->
        <li><a href="<?php echo getUserType(); ?>/dashboard.php" class="dashboard-link">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a></li>
        <li><a href="logout.php" class="logout-link">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a></li>
    <?php else: ?>
        <!-- Show these when not logged in -->
        <li><a href="login.php" class="login-btn">Login</a></li>
        <li><a href="register.php" class="register-btn">Register</a></li>
    <?php endif; ?>
</ul>
        </div>
    </nav>
    
    <main class="payment-container">
        <div class="payment-card">
            <div class="payment-header">
                <h1>
                    <i class="bi bi-credit-card"></i>
                    Complete Payment
                </h1>
                <p>Secure payment processing</p>
            </div>
            
            <div class="payment-body">
                
                <!-- SIMULATION NOTICE - Clearly indicates this is a demo -->
                <div class="simulation-notice">
                    <i class="bi bi-info-circle-fill"></i>
                    <p>
                        <strong>🔔 SIMULATION MODE</strong><br>
                        This is a demonstration. No real money will be transferred.
                        All transactions are recorded for testing purposes.
                    </p>
                </div>
                
                <!-- Booking Summary -->
                <div class="booking-summary">
                    <h3 class="summary-title">
                        <i class="bi bi-receipt"></i>
                        Payment Summary
                    </h3>
                    
                    <div class="summary-row">
                        <span class="summary-label">Booking ID:</span>
                        <span class="summary-value">#<?php echo $booking_id; ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Mechanic:</span>
                        <span class="summary-value"><?php echo htmlspecialchars($booking['shop_name']); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Specialty:</span>
                        <span class="summary-value"><?php echo htmlspecialchars($booking['specialization']); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Date:</span>
                        <span class="summary-value"><?php echo date('d M Y', strtotime($booking['booking_date'])); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Time:</span>
                        <span class="summary-value"><?php echo date('H:i', strtotime($booking['booking_time'])); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Vehicle:</span>
                        <span class="summary-value"><?php echo htmlspecialchars($booking['vehicle_make'] . ' ' . $booking['vehicle_model']); ?></span>
                    </div>
                    
                    <div class="summary-row">
                        <span class="summary-label">Total Amount:</span>
                        <span class="summary-value amount"><?php echo number_format($amount, 0); ?> FCFA</span>
                    </div>
                </div>
                
                <!-- Payment Form -->
                <form method="POST" action="process-payment.php" id="paymentForm">
                    
                    <!-- Hidden fields -->
                    <input type="hidden" name="booking_id" value="<?php echo $booking_id; ?>">
                    <input type="hidden" name="amount" value="<?php echo $amount; ?>">
                    <input type="hidden" name="payment_method" id="selected_method" value="">
                    
                    <!-- Payment Methods -->
                    <div class="payment-methods">
                        <h3 class="methods-title">Select Payment Method</h3>
                        
                        <div class="methods-grid">
                            
                            <!-- MTN Mobile Money -->
                            <div class="method-card mtn">
                                <i class="bi bi-phone"></i>
                                <span>MTN MoMo</span>
                                <small>Mobile Money</small>
                                <input type="radio" name="method_radio" value="mtn_momo">
                            </div>
                            
                            <!-- Orange Money -->
                            <div class="method-card orange">
                                <i class="bi bi-phone"></i>
                                <span>Orange Money</span>
                                <small>Mobile Money</small>
                                <input type="radio" name="method_radio" value="orange_money">
                            </div>
                            
                            <!-- Card Payment -->
                            <div class="method-card card">
                                <i class="bi bi-credit-card"></i>
                                <span>Card Payment</span>
                                <small>Visa/Mastercard</small>
                                <input type="radio" name="method_radio" value="card">
                            </div>
                            
                            <!-- Cash on Arrival -->
                            <div class="method-card cash">
                                <i class="bi bi-cash"></i>
                                <span>Cash on Arrival</span>
                                <small>Pay at service</small>
                                <input type="radio" name="method_radio" value="cash">
                            </div>
                            
                        </div>
                    </div>
                    
                    <!-- Pay Button -->
                    <button type="submit" class="btn-pay" id="payButton" disabled>
                        <i class="bi bi-lock"></i>
                        Pay <?php echo number_format($amount, 0); ?> FCFA
                    </button>
                    
                    <!-- Security Notice -->
                    <div class="security-notice">
                        <i class="bi bi-shield-check"></i>
                        <span>Your payment information is secure. This is a demonstration.</span>
                    </div>
                    
                </form>
                
                <!-- Back Link -->
                <div style="text-align: center; margin-top: 1.5rem;">
                    <a href="owner/booking-confirmation.php?id=<?php echo $booking_id; ?>" style="color: var(--text-light); text-decoration: none;">
                        <i class="bi bi-arrow-left"></i> Back to Confirmation
                    </a>
                </div>
                
            </div>
        </div>
    </main>
    
    <!-- Footer -->
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h4>AutoConnect237</h4>
                <p>&copy; <?php echo date('Y'); ?> AutoConnect237. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    <script src="assets/js/payment.js"></script>
</body>
</html>
