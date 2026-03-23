<?php
/**
 * OWNER MY BOOKINGS PAGE
 * Shows all bookings for the logged-in owner
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// ========================================
// SECURITY CHECK - Only owners can access
// ========================================
if (!isLoggedIn() || $_SESSION['user_type'] != 'owner') {
    redirect('../login.php');
}

// ========================================
// GET BOOKING STATISTICS
// ========================================

// Total bookings
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_bookings = $stmt->fetchColumn();

// Pending bookings
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND status = 'pending'");
$stmt->execute([$_SESSION['user_id']]);
$pending_count = $stmt->fetchColumn();

// Confirmed bookings
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND status = 'confirmed'");
$stmt->execute([$_SESSION['user_id']]);
$confirmed_count = $stmt->fetchColumn();

// Completed bookings
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND status = 'completed'");
$stmt->execute([$_SESSION['user_id']]);
$completed_count = $stmt->fetchColumn();

// Cancelled bookings
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND status = 'cancelled'");
$stmt->execute([$_SESSION['user_id']]);
$cancelled_count = $stmt->fetchColumn();

// ========================================
// GET ALL BOOKINGS WITH DETAILS
// ========================================
$stmt = $pdo->prepare("
    SELECT 
        b.*,
        m.shop_name,
        m.specialization,
        m.location_area,
        m.hourly_rate,
        u.phone as mechanic_phone,
        u.email as mechanic_email,
        p.payment_id,
        p.transaction_reference,
        p.payment_method,
        p.status as payment_status
    FROM bookings b
    JOIN mechanics m ON b.mechanic_id = m.mechanic_id
    JOIN users u ON m.user_id = u.user_id
    LEFT JOIN payments p ON b.booking_id = p.booking_id
    WHERE b.customer_id = ?
    ORDER BY 
        FIELD(b.status, 'pending', 'confirmed', 'completed', 'cancelled'),
        b.booking_date DESC,
        b.booking_time DESC
");
$stmt->execute([$_SESSION['user_id']]);
$bookings = $stmt->fetchAll();

// Get current date for comparison
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/ownerbookings.css">
</head>
<body>
   
  <!-- Navigation Bar (copied directly) -->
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
    <li><a href="../#about">About</a></li>
    <li><a href="../#features">How it Works</a></li>
    <li><a href="../#testimonials">Reviews</a></li>
    <li><a href="../#contact">Contact</a></li>
    
    <?php if(isLoggedIn()): ?>
        <!-- Show these when logged in -->
        <li><a href="dashboard.php" class="dashboard-link">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a></li>
        <li><a href="../logout.php" class="logout-link">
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
    
    <main class="bookings-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="bi bi-calendar-check"></i>
                My Bookings
            </h1>
            <div class="header-actions">
                <a href="find-mechanic.php" class="btn-search">
                    <i class="bi bi-plus-circle"></i>
                    Book New Mechanic
                </a>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-calendar"></i>
                </div>
                <div class="stat-info">
                    <h3>Total Bookings</h3>
                    <div class="stat-number"><?php echo $total_bookings; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="stat-info">
                    <h3>Pending</h3>
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3>Confirmed</h3>
                    <div class="stat-number"><?php echo $confirmed_count; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-check2-circle"></i>
                </div>
                <div class="stat-info">
                    <h3>Completed</h3>
                    <div class="stat-number"><?php echo $completed_count; ?></div>
                </div>
            </div>
        </div>
        
        <!-- Filter Section -->
        <div class="filter-section">
            <div class="filter-tabs">
                <button class="filter-tab active" data-filter="all">
                    <i class="bi bi-grid"></i>
                    All
                    <span class="badge"><?php echo $total_bookings; ?></span>
                </button>
                <button class="filter-tab" data-filter="pending">
                    <i class="bi bi-clock-history"></i>
                    Pending
                    <span class="badge"><?php echo $pending_count; ?></span>
                </button>
                <button class="filter-tab" data-filter="confirmed">
                    <i class="bi bi-check-circle"></i>
                    Confirmed
                    <span class="badge"><?php echo $confirmed_count; ?></span>
                </button>
                <button class="filter-tab" data-filter="completed">
                    <i class="bi bi-check2-circle"></i>
                    Completed
                    <span class="badge"><?php echo $completed_count; ?></span>
                </button>
                <button class="filter-tab" data-filter="cancelled">
                    <i class="bi bi-x-circle"></i>
                    Cancelled
                    <span class="badge"><?php echo $cancelled_count; ?></span>
                </button>
            </div>
            
            <div class="filter-search">
                <input type="text" id="searchBookings" placeholder="Search by mechanic or vehicle...">
                <button class="btn-search" id="searchBtn">
                    <i class="bi bi-search"></i>
                </button>
            </div>
        </div>
        
        <!-- Bookings List -->
        <?php if (count($bookings) > 0): ?>
        <div class="bookings-list">
            <?php foreach ($bookings as $booking): 
                // Determine status class
                $status_class = $booking['status'];
                $payment_class = $booking['payment_status'] ?? 'pending';
                
                // Check if booking date is in the past
                $is_past = $booking['booking_date'] < $today;
            ?>
            <div class="booking-card <?php echo $status_class; ?>" data-booking-id="<?php echo $booking['booking_id']; ?>">
                <!-- Card Header -->
                <div class="card-header">
                    <div class="mechanic-info">
                        <div class="mechanic-avatar">
                            <i class="bi bi-shop"></i>
                        </div>
                        <div class="mechanic-details">
                            <h3><?php echo htmlspecialchars($booking['shop_name']); ?></h3>
                            <div class="specialty">
                                <i class="bi bi-tools"></i>
                                <?php echo htmlspecialchars($booking['specialization']); ?>
                            </div>
                        </div>
                    </div>
                    
                    <div class="booking-meta">
                        <div class="meta-item">
                            <i class="bi bi-calendar"></i>
                            <?php echo date('d M Y', strtotime($booking['booking_date'])); ?>
                        </div>
                        <div class="meta-item">
                            <i class="bi bi-clock"></i>
                            <?php echo date('H:i', strtotime($booking['booking_time'])); ?>
                        </div>
                        <div class="meta-item">
                            <i class="bi bi-hash"></i>
                            #<?php echo $booking['booking_id']; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Card Body -->
                <div class="card-body">
                    <div class="booking-details">
                        <!-- Vehicle Details -->
                        <div class="detail-group">
                            <h4>
                                <i class="bi bi-truck"></i>
                                Vehicle
                            </h4>
                            <div class="detail-row">
                                <span class="detail-label">Make:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($booking['vehicle_make']); ?></span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Model:</span>
                                <span class="detail-value"><?php echo htmlspecialchars($booking['vehicle_model']); ?></span>
                            </div>
                            <?php if ($booking['vehicle_year']): ?>
                            <div class="detail-row">
                                <span class="detail-label">Year:</span>
                                <span class="detail-value"><?php echo $booking['vehicle_year']; ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Payment Details -->
                        <div class="detail-group">
                            <h4>
                                <i class="bi bi-credit-card"></i>
                                Payment
                            </h4>
                            <div class="detail-row">
                                <span class="detail-label">Amount:</span>
                                <span class="detail-value amount">
                                    <?php echo number_format($booking['estimated_cost'] ?? ($booking['hourly_rate'] * 2), 0); ?> FCFA
                                </span>
                            </div>
                            <div class="detail-row">
                                <span class="detail-label">Status:</span>
                                <span class="detail-value">
                                    <span class="payment-badge payment-<?php echo $payment_class; ?>">
                                        <i class="bi bi-<?php echo $payment_class == 'paid' ? 'check-circle' : 'clock'; ?>"></i>
                                        <?php echo ucfirst($payment_class); ?>
                                    </span>
                                </span>
                            </div>
                            <?php if ($booking['payment_method']): ?>
                            <div class="detail-row">
                                <span class="detail-label">Method:</span>
                                <span class="detail-value"><?php echo ucfirst(str_replace('_', ' ', $booking['payment_method'])); ?></span>
                            </div>
                            <?php endif; ?>
                        </div>
                        
                        <!-- Status -->
                        <div class="detail-group">
                            <h4>
                                <i class="bi bi-info-circle"></i>
                                Status
                            </h4>
                            <div class="detail-row">
                                <span class="detail-label">Booking:</span>
                                <span class="detail-value">
                                    <span class="status-badge status-<?php echo $status_class; ?>">
                                        <i class="bi bi-<?php 
                                            echo $status_class == 'pending' ? 'clock' : 
                                                ($status_class == 'confirmed' ? 'check-circle' : 
                                                ($status_class == 'completed' ? 'check2-circle' : 'x-circle')); 
                                        ?>"></i>
                                        <?php echo ucfirst($status_class); ?>
                                    </span>
                                </span>
                            </div>
                            <?php if ($booking['payment_id']): ?>
                            <div class="detail-row">
                                <span class="detail-label">Transaction:</span>
                                <span class="detail-value">
                                    <small><?php echo htmlspecialchars($booking['transaction_reference']); ?></small>
                                </span>
                            </div>
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <!-- Issue Description -->
                    <?php if (!empty($booking['issue_description'])): ?>
                    <div class="issue-box">
                        <i class="bi bi-chat-quote"></i>
                        <?php echo nl2br(htmlspecialchars($booking['issue_description'])); ?>
                    </div>
                    <?php endif; ?>
                </div>
                
                <!-- Card Footer - Actions -->
             <!-- Card Footer - Actions -->
<div class="card-footer">
    <?php if ($status_class == 'pending'): ?>
        <?php if ($payment_class != 'paid'): ?>
         <!-- <a href="../process-payment.php" 
           class="btn-action btn-primary">
            <i class="bi bi-credit-card"></i>
            Pay Now
        </a>  -->
        <?php endif; ?>
        
        <a href="cancel-booking.php?id=<?php echo $booking['booking_id']; ?>" 
           class="btn-action btn-danger" 
           onclick="return confirm('Are you sure you want to cancel this booking?')">
            <i class="bi bi-x-circle"></i>
            Cancel
        </a>
        
    <?php elseif ($status_class == 'confirmed'): ?>
        <span class="btn-action btn-success">
            <i class="bi bi-check-circle"></i>
            Confirmed
        </span>
        
    <?php elseif ($status_class == 'completed'): ?>
        <?php if ($payment_class == 'paid' && $booking['payment_id']): ?>
        <a href="../receipt.php?payment_id=<?php echo $booking['payment_id']; ?>&ref=<?php echo $booking['transaction_reference']; ?>" 
           class="btn-action btn-outline" 
           target="_blank">
            <i class="bi bi-file-text"></i>
            Get Receipt
        </a>
        <?php endif; ?>
        
        <a href="write-review.php?mechanic_id=<?php echo $booking['mechanic_id']; ?>&booking_id=<?php echo $booking['booking_id']; ?>" 
           class="btn-action btn-outline">
            <i class="bi bi-star"></i>
            Write Review
        </a>
    <?php endif; ?>
    
    <a href="booking-details.php?id=<?php echo $booking['booking_id']; ?>" 
       class="btn-action btn-secondary">
        <i class="bi bi-eye"></i>
        Details
    </a>
    
    <?php if ($booking['mechanic_phone']): ?>
    <a href="tel:<?php echo $booking['mechanic_phone']; ?>" 
       class="btn-action btn-outline">
        <i class="bi bi-telephone"></i>
        Contact
    </a>
    <?php endif; ?>
</div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination (simplified) -->
        <div class="pagination">
            <a href="#" class="page-item active">1</a>
            <a href="#" class="page-item">2</a>
            <a href="#" class="page-item">3</a>
            <a href="#" class="page-item">»</a>
        </div>
        
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <i class="bi bi-calendar-x"></i>
            <h3>No Bookings Yet</h3>
            <p>You haven't booked any mechanics yet. Find a trusted mechanic and schedule your first service!</p>
            <a href="find-mechanics.php" class="btn-primary btn-action">
                <i class="bi bi-search"></i>
                Find a Mechanic
            </a>
        </div>
        <?php endif; ?>
        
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
                        <li><a href="../index.php">Home</a></li>
                        <li><a href="../#about">About Us</a></li>
                        <li><a href="../#features">How it Works</a></li>
                        <li><a href="../#testimonials">Reviews</a></li>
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
    <script src="../assets/js/ownerbookings.js"></script>
</body>
</html>