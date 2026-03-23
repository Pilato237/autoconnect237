<?php
/**
 * PAYMENT RECEIPT PAGE
 * Displays payment confirmation and receipt details
 * REAL DATA from database - NO SIMULATION
 */

require_once 'includes/config.php';
require_once 'includes/functions.php';

// ========================================
// CHECK USER LOGIN
// ========================================
if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to view receipt';
    redirect('login.php');
}

// ========================================
// GET PAYMENT DETAILS FROM URL
// ========================================
$payment_id = isset($_GET['payment_id']) ? (int)$_GET['payment_id'] : 0;
$transaction_ref = isset($_GET['ref']) ? $_GET['ref'] : '';

if ($payment_id === 0 || empty($transaction_ref)) {
    $_SESSION['error'] = 'Invalid receipt request';
    redirect($_SESSION['user_type'] . '/dashboard.php');
}

// ========================================
// FETCH COMPLETE PAYMENT DETAILS
// ========================================
$stmt = $pdo->prepare("
    SELECT 
        p.*,
        b.booking_id,
        b.booking_date,
        b.booking_time,
        b.vehicle_make,
        b.vehicle_model,
        b.vehicle_year,
        b.issue_description,
        m.shop_name,
        m.specialization,
        m.location_area,
        u.full_name as customer_name,
        u.email as customer_email,
        u.phone as customer_phone,
        u.user_type
    FROM payments p
    JOIN bookings b ON p.booking_id = b.booking_id
    JOIN mechanics m ON b.mechanic_id = m.mechanic_id
    JOIN users u ON p.user_id = u.user_id
    WHERE p.payment_id = ? AND p.user_id = ? AND p.transaction_reference = ?
");
$stmt->execute([$payment_id, $_SESSION['user_id'], $transaction_ref]);
$payment = $stmt->fetch();

if (!$payment) {
    $_SESSION['error'] = 'Receipt not found';
    redirect($_SESSION['user_type'] . '/dashboard.php');
}

// ========================================
// FORMAT DATA FOR DISPLAY
// ========================================
$method_display = [
    'mtn_momo' => ['name' => 'MTN Mobile Money', 'icon' => 'bi-phone', 'class' => 'mtn'],
    'orange_money' => ['name' => 'Orange Money', 'icon' => 'bi-phone', 'class' => 'orange'],
    'card' => ['name' => 'Card Payment', 'icon' => 'bi-credit-card', 'class' => 'card'],
    'cash' => ['name' => 'Cash on Arrival', 'icon' => 'bi-cash', 'class' => 'cash']
];

$method = $method_display[$payment['payment_method']] ?? [
    'name' => ucfirst(str_replace('_', ' ', $payment['payment_method'])),
    'icon' => 'bi-question-circle',
    'class' => ''
];

// Format date
$payment_date = new DateTime($payment['payment_date']);
$formatted_date = $payment_date->format('l, F j, Y \a\t g:i A');

// Get dashboard link based on user type
$dashboard_link = $payment['user_type'] . '/dashboard.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Payment Receipt - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/receipt.css">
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
    
    <main class="receipt-container">
        
        <!-- Success Message (if any) -->
        <?php if (isset($_SESSION['success'])): ?>
            <div class="alert alert-success no-print" style="margin-bottom: 1rem;">
                <i class="bi bi-check-circle-fill"></i>
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        
        <div class="receipt-card">
            <!-- Receipt Header -->
            <div class="receipt-header">
                <h1>
                    <i class="bi bi-receipt"></i>
                    Payment Receipt
                </h1>
                <p>Transaction completed successfully</p>
                <div class="success-badge">
                    <i class="bi bi-check-circle-fill"></i>
                    PAID
                </div>
            </div>
            
            <div class="receipt-body">
                
                <!-- Company Information -->
                <div class="company-info">
                    <h2>AutoConnect237</h2>
                    <p>Your Trusted Mechanic Booking Platform</p>
                    <p style="font-size: 0.85rem;">Yaoundé, Cameroon | support@autoconnect237.cm</p>
                </div>
                
                <!-- Receipt Meta Information -->
                <div class="receipt-meta">
                    <div class="meta-left">
                        <div class="receipt-number">
                            <i class="bi bi-upc-scan"></i>
                            Receipt #: <span><?php echo htmlspecialchars($payment['transaction_reference']); ?></span>
                        </div>
                        <div class="receipt-date">
                            <i class="bi bi-calendar"></i>
                            <?php echo $formatted_date; ?>
                        </div>
                    </div>
                    <div class="meta-right">
                        <i class="bi bi-check-circle"></i>
                        Payment Successful
                    </div>
                </div>
                
                <!-- Customer Information Section -->
                <div class="receipt-section">
                    <div class="section-title">
                        <i class="bi bi-person"></i>
                        Customer Information
                    </div>
                    <div class="section-content">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-person-badge"></i>
                                    Full Name
                                </span>
                                <span class="info-value"><?php echo htmlspecialchars($payment['customer_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-envelope"></i>
                                    Email
                                </span>
                                <span class="info-value"><?php echo htmlspecialchars($payment['customer_email']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-telephone"></i>
                                    Phone
                                </span>
                                <span class="info-value"><?php echo htmlspecialchars($payment['customer_phone']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-person"></i>
                                    Account Type
                                </span>
                                <span class="info-value"><?php echo ucfirst($payment['user_type']); ?></span>
                            </div>
                        </div>
                    </div>
                </div>
                
                <!-- Booking Information Section -->
                <div class="receipt-section">
                    <div class="section-title">
                        <i class="bi bi-calendar-check"></i>
                        Booking Details
                    </div>
                    <div class="section-content">
                        <div class="info-grid">
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-hash"></i>
                                    Booking ID
                                </span>
                                <span class="info-value">#<?php echo $payment['booking_id']; ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-shop"></i>
                                    Mechanic Shop
                                </span>
                                <span class="info-value"><?php echo htmlspecialchars($payment['shop_name']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-tools"></i>
                                    Specialization
                                </span>
                                <span class="info-value"><?php echo htmlspecialchars($payment['specialization']); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-geo-alt"></i>
                                    Location
                                </span>
                                <span class="info-value"><?php echo htmlspecialchars($payment['location_area'] ?: 'Not specified'); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-calendar"></i>
                                    Appointment Date
                                </span>
                                <span class="info-value"><?php echo date('l, F j, Y', strtotime($payment['booking_date'])); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-clock"></i>
                                    Appointment Time
                                </span>
                                <span class="info-value"><?php echo date('g:i A', strtotime($payment['booking_time'])); ?></span>
                            </div>
                            <div class="info-item">
                                <span class="info-label">
                                    <i class="bi bi-truck"></i>
                                    Vehicle
                                </span>
                                <span class="info-value">
                                    <?php echo htmlspecialchars($payment['vehicle_make'] . ' ' . $payment['vehicle_model']); ?>
                                    <?php if ($payment['vehicle_year']): ?>(<?php echo $payment['vehicle_year']; ?>)<?php endif; ?>
                                </span>
                            </div>
                            <?php if (!empty($payment['issue_description'])): ?>
                            <div class="info-item" style="grid-column: 1/-1;">
                                <span class="info-label">
                                    <i class="bi bi-chat-text"></i>
                                    Issue Description
                                </span>
                                <span class="info-value"><?php echo nl2br(htmlspecialchars($payment['issue_description'])); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Payment Summary Section -->
                <div class="receipt-section">
                    <div class="section-title">
                        <i class="bi bi-credit-card"></i>
                        Payment Summary
                    </div>
                    <div class="section-content">
                        <table class="payment-table">
                            <tr>
                                <td class="label">Payment Method</td>
                                <td class="value">
                                    <span class="payment-badge <?php echo $method['class']; ?>">
                                        <i class="bi <?php echo $method['icon']; ?>"></i>
                                        <?php echo $method['name']; ?>
                                    </span>
                                </td>
                            </tr>
                            <tr>
                                <td class="label">Transaction Reference</td>
                                <td class="value"><?php echo htmlspecialchars($payment['transaction_reference']); ?></td>
                            </tr>
                            <tr>
                                <td class="label">Payment Status</td>
                                <td class="value" style="color: #27ae60;">
                                    <i class="bi bi-check-circle-fill"></i>
                                    <?php echo ucfirst($payment['status']); ?>
                                </td>
                            </tr>
                            <tr>
                                <td class="label">Subtotal</td>
                                <td class="value"><?php echo number_format($payment['amount'], 0); ?> FCFA</td>
                            </tr>
                            <tr>
                                <td class="label">Tax</td>
                                <td class="value">0 FCFA</td>
                            </tr>
                            <tr style="border-top: 2px solid var(--border-color);">
                                <td class="label" style="font-weight: 700;">TOTAL PAID</td>
                                <td class="value total"><?php echo number_format($payment['amount'], 0); ?> FCFA</td>
                            </tr>
                        </table>
                    </div>
                </div>
                
                <!-- Action Buttons (no-print) -->
                <div class="action-buttons no-print">
                    <button class="btn btn-primary" id="printReceipt">
                        <i class="bi bi-printer"></i>
                        Print Receipt
                    </button>
                    
                    <button class="btn btn-outline" 
                            id="downloadReceipt"
                            data-payment-id="<?php echo $payment_id; ?>"
                            data-transaction-ref="<?php echo htmlspecialchars($payment['transaction_reference']); ?>">
                        <i class="bi bi-file-pdf"></i>
                        Download PDF
                    </button>
                    
                    <button class="btn btn-secondary" 
                            id="shareReceipt"
                            data-transaction-ref="<?php echo htmlspecialchars($payment['transaction_reference']); ?>">
                        <i class="bi bi-share"></i>
                        Share
                    </button>
                </div>
                
                <!-- Dashboard Link (no-print) -->
                <div class="dashboard-link no-print">
                    <a href="<?php echo $dashboard_link; ?>">
                        <i class="bi bi-arrow-left"></i>
                        Back to Dashboard
                    </a>
                </div>
                
                <!-- Simulation Note (no-print) - Only shown for demo awareness -->
                <div class="simulation-note no-print">
                    <i class="bi bi-info-circle-fill"></i>
                    <div>
                        <strong>🔔 DEMONSTRATION MODE</strong><br>
                        This is a valid receipt for demonstration purposes. All transaction data is real and stored in the database.
                    </div>
                </div>
                
                <!-- Footer for Print Version -->
                <div style="text-align: center; margin-top: 2rem; color: var(--text-light); font-size: 0.8rem; display: none;" class="print-only">
                    <p>AutoConnect237 - Your Trusted Mechanic Booking Platform</p>
                    <p>This is a computer-generated receipt. No signature required.</p>
                    <p>For inquiries, contact support@autoconnect237.cm</p>
                </div>
                
            </div>
        </div>
    </main>
    
     <!-- FOOTER -->
    <footer id="contact" class="footer">
        <div class="container">
            <div class="footer-grid">
                <div class="footer-section">
                    <h4>AutoConnect237</h4>
                    <p>Your trusted auto service partner in Yaoundé.</p>
                </div>
                
                <div class="footer-section">
                    <h4>Quick Links</h4>
                    <ul>
                        <li><a href="index.php">Home</a></li>
                        <li><a href="#about">About Us</a></li>
                        <li><a href="#features">How it Works</a></li>
                        <li><a href="#testimonials">Reviews</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Support</h4>
                    <ul>
                        <li><a href="#">FAQ</a></li>
                        <li><a href="#">Contact Us</a></li>
                        <li><a href="#">Privacy Policy</a></li>
                        <li><a href="#">Terms of Service</a></li>
                    </ul>
                </div>
                
                <div class="footer-section">
                    <h4>Contact</h4>
                    <ul>
                        <li><i class="bi bi-geo-alt"></i> Yaoundé, Cameroon</li>
                        <li><i class="bi bi-envelope"></i> info@autoconnect237.cm</li>
                        <li><i class="bi bi-phone"></i> +237 6XX XXX XXX</li>
                    </ul>
                </div>
            </div>
            
            <div class="footer-bottom">
                <p>&copy; <?php echo date('Y'); ?> AutoConnect237. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <!-- JavaScript -->
    <script src="assets/js/main.js"></script>
    <script src="assets/js/receipt.js"></script>
</body>
</html>