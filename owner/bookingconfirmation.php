<?php
/**
 * BOOKING CONFIRMATION PAGE
 * Shows booking details and payment options
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

// $booking_id = $booking['booking_id']; // Get from database
// $amount = $booking['estimated_cost'] ?? 5000; // Default if not set




$booking_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($booking_id === 0) {
    $_SESSION['error'] = 'No booking ID provided';
    redirect('dashboard.php');
}

// Fetch booking details with mechanic info
$stmt = $pdo->prepare("
    SELECT 
        b.*,
        m.shop_name,
        m.specialization,
        m.location_area,
        m.hourly_rate,
        u.full_name as mechanic_name,
        u.phone as mechanic_phone,
        u.email as mechanic_email
    FROM bookings b
    JOIN mechanics m ON b.mechanic_id = m.mechanic_id
    JOIN users u ON m.user_id = u.user_id
    WHERE b.booking_id = ? AND b.customer_id = ?
");
$stmt->execute([$booking_id, $_SESSION['user_id']]);
$booking = $stmt->fetch();

if (!$booking) {
    $_SESSION['error'] = 'Booking not found';
    redirect('dashboard.php');
}

// Calculate amount if not set
$amount = $booking['estimated_cost'] ?? ($booking['hourly_rate'] * 2); // Default 2 hours if not specified
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Booking Confirmation - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/booking-confirmation.css">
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
    <li><a href="../index.php">Home</a></li>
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
    
    <main class="confirmation-container">
        <div class="confirmation-card">
            <!-- Success Icon -->
            <div class="success-icon">
                <i class="bi bi-check-lg"></i>
            </div>
            
            <h1>Booking Confirmed!</h1>
            <p>Your booking request has been sent to <strong><?php echo htmlspecialchars($booking['shop_name']); ?></strong></p>
            
            <!-- Booking Details Card -->
            <div class="booking-details-card">
                <!-- Mechanic Information -->
                <div class="detail-section">
                    <h3>
                        <i class="bi bi-person-badge"></i>
                        Mechanic Details
                    </h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="bi bi-shop"></i>
                                Shop
                            </span>
                            <span class="detail-value"><?php echo htmlspecialchars($booking['shop_name']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="bi bi-tools"></i>
                                Specialty
                            </span>
                            <span class="detail-value"><?php echo htmlspecialchars($booking['specialization']); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="bi bi-geo-alt"></i>
                                Location
                            </span>
                            <span class="detail-value"><?php echo htmlspecialchars($booking['location_area'] ?: 'Not specified'); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="bi bi-telephone"></i>
                                Contact
                            </span>
                            <span class="detail-value"><?php echo htmlspecialchars($booking['mechanic_phone']); ?></span>
                        </div>
                    </div>
                </div>
                
                <!-- Booking Information -->
                <div class="detail-section">
                    <h3>
                        <i class="bi bi-calendar-check"></i>
                        Booking Details
                    </h3>
                    <div class="detail-grid">
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="bi bi-hash"></i>
                                Booking ID
                            </span>
                            <span class="detail-value">#<?php echo $booking['booking_id']; ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="bi bi-calendar"></i>
                                Date
                            </span>
                            <span class="detail-value"><?php echo date('l, d F Y', strtotime($booking['booking_date'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="bi bi-clock"></i>
                                Time
                            </span>
                            <span class="detail-value"><?php echo date('H:i', strtotime($booking['booking_time'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">
                                <i class="bi bi-truck"></i>
                                Vehicle
                            </span>
                            <span class="detail-value">
                                <?php echo htmlspecialchars($booking['vehicle_make'] . ' ' . $booking['vehicle_model']); ?>
                                <?php if($booking['vehicle_year']): ?>(<?php echo $booking['vehicle_year']; ?>)<?php endif; ?>
                            </span>
                        </div>
                    </div>
                </div>
                
                <!-- Status -->
                <div class="detail-section">
                    <div style="display: flex; justify-content: space-between; align-items: center;">
                        <div>
                            <span class="detail-label">Booking Status</span>
                            <div class="status-badge">
                                <i class="bi bi-clock-history"></i>
                                <?php echo ucfirst($booking['status']); ?>
                            </div>
                        </div>
                        <div class="detail-item">
                            <span class="detail-label">Estimated Cost</span>
                            <span class="detail-value price"><?php echo number_format($amount, 0); ?> FCFA</span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Hidden fields for JavaScript -->
            <input type="hidden" id="bookingId" value="<?php echo $booking['booking_id']; ?>">
            <input type="hidden" id="bookingAmount" value="<?php echo $amount; ?>">
            
          <!-- Payment Section -->
<div class="payment-section">
    <h3><i class="bi bi-credit-card"></i> Complete Your Payment</h3>
    <p>Secure your booking by making a payment. You can pay now or later from your dashboard.</p>
    
    <!-- Payment options display (just for visual) -->
    <div style="display: flex; gap: 1rem; margin: 1rem 0; flex-wrap: wrap;">
        <span style="padding: 0.5rem 1rem; background: #fff3cd; border-radius: 30px;">
            <i class="bi bi-phone"></i> MTN MoMo
        </span>
        <span style="padding: 0.5rem 1rem; background: #ffe5d0; border-radius: 30px;">
            <i class="bi bi-phone"></i> Orange Money
        </span>
        <span style="padding: 0.5rem 1rem; background: #cce5ff; border-radius: 30px;">
            <i class="bi bi-credit-card"></i> Card Payment
        </span>
        <span style="padding: 0.5rem 1rem; background: #d4edda; border-radius: 30px;">
            <i class="bi bi-cash"></i> Pay on Arrival
        </span>
    </div>
    
    <!-- Pay Now Button - THIS MUST BE AN ANCHOR TAG -->
    <a href="../process-payment.php?booking_id=<?php echo $booking_id; ?>&amount=<?php echo $amount; ?>" class="btn-pay">
        <i class="bi bi-lock"></i>
        Pay <?php echo number_format($amount, 0); ?> FCFA Now
    </a>
    
    <p style="color: var(--text-light); font-size: 0.85rem; margin-top: 0.5rem;">
        <i class="bi bi-info-circle"></i>
        Payments are secured and processed securely. You can also pay later from your dashboard.
    </p>
</div>
            
            <!-- Action Buttons -->
            <div class="action-buttons">
                <a href="dashboard.php" class="btn btn-primary">
                    <i class="bi bi-speedometer2"></i>
                    Go to Dashboard
                </a>
                <a href="find-mechanics.php" class="btn btn-outline">
                    <i class="bi bi-search"></i>
                    Find Another Mechanic
                </a>
                <a href="#" class="btn btn-outline" id="printBtn">
                    <i class="bi bi-printer"></i>
                    Print
                </a>
            </div>
            
            <p style="color: var(--text-light); font-size: 0.9rem; margin-top: 2rem;">
                <i class="bi bi-envelope"></i>
                A confirmation email has been sent to your registered email address.
            </p>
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
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/booking-confirmation.js"></script>
</body>
</html>