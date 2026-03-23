<?php
/**
 * MECHANIC DASHBOARD
 * This is the main dashboard for mechanics/workshop owners
 * They can see their appointments, manage requests, and view shop stats
 */

// Include database connection and helper functions
require_once '../includes/config.php';
require_once '../includes/functions.php';


// SECURITY CHECK
// Only allow logged-in mechanics to access this page
// If not logged in or not a mechanic, redirect to login

if (!isLoggedIn() || $_SESSION['user_type'] != 'mechanic') {
    redirect('../login.php');
}

// GET MECHANIC DATA
// Fetch user information along with their mechanic profile
// Uses LEFT JOIN to get data even if profile is incomplete
$stmt = $pdo->prepare("
    SELECT u.*, m.* 
    FROM users u 
    LEFT JOIN mechanics m ON u.user_id = m.user_id 
    WHERE u.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();


// CREATE MECHANIC PROFILE IF IT DOESN'T EXIST
// If a mechanic logs in but doesn't have a profile yet,
// create one automatically with default values

if (!$user['mechanic_id']) {
    $stmt = $pdo->prepare("
        INSERT INTO mechanics (user_id, shop_name, specialization) 
        VALUES (?, 'Pending Setup', 'Not specified')
    ");
    $stmt->execute([$_SESSION['user_id']]);
    
    // Refresh the data after insert
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}


// GET TODAY'S APPOINTMENTS COUNT
// Count bookings scheduled for today

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM bookings 
    WHERE mechanic_id = ? AND booking_date = CURDATE()
");
$stmt->execute([$user['mechanic_id']]);
$today_appointments = $stmt->fetchColumn();


// GET PENDING REQUESTS COUNT
// Count bookings that are waiting for mechanic response

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM bookings 
    WHERE mechanic_id = ? AND status = 'pending'
");
$stmt->execute([$user['mechanic_id']]);
$pending_requests = $stmt->fetchColumn();


// GET COMPLETED JOBS COUNT
// Count all completed services

$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM bookings 
    WHERE mechanic_id = ? AND status = 'completed'
");
$stmt->execute([$user['mechanic_id']]);
$completed_jobs = $stmt->fetchColumn();


// CALCULATE TOTAL EARNINGS
// Simple calculation: 5000 FCFA per completed job
// In real app, this would come from actual service prices

$total_earnings = $completed_jobs * 5000;


// GET RECENT APPOINTMENT REQUESTS
// Fetch the 5 most recent bookings for this mechanic
// Includes customer name and vehicle details

$stmt = $pdo->prepare("
    SELECT b.*, u.full_name, u.phone 
    FROM bookings b 
    JOIN users u ON b.customer_id = u.user_id 
    WHERE b.mechanic_id = ? 
    ORDER BY b.booking_date DESC, b.booking_time DESC 
    LIMIT 5
");
$stmt->execute([$user['mechanic_id']]);
$recent_bookings = $stmt->fetchAll();

// 
// GET SHOP PERFORMANCE STATS
// Calculate average rating and total reviews
// 
// 
// GET SHOP PERFORMANCE STATS
// Calculate average rating and total reviews
// 
$stmt = $pdo->prepare("
    SELECT 
        AVG(rating) as avg_rating,
        COUNT(*) as total_reviews
    FROM testimonials 
    WHERE mechanic_id = ?
");
$stmt->execute([$user['mechanic_id']]);
$reviews = $stmt->fetch();

// Fix: Use avg_rating with proper rounding
$avg_rating = $reviews['avg_rating'] ? round($reviews['avg_rating'], 1) : 0;

// This line is correct
$total_reviews = $reviews['total_reviews'] ?: 0;

// ========================================
// GET EARNINGS AND PAYMENT STATS
// Calculate total earnings and pending payments
// ========================================

// Get total completed jobs (you might already have this)
// If you don't have it, add this:
if (!isset($completed_jobs)) {
    $stmt = $pdo->prepare("
        SELECT COUNT(*) 
        FROM bookings 
        WHERE mechanic_id = ? AND status = 'completed'
    ");
    $stmt->execute([$user['mechanic_id']]);
    $completed_jobs = $stmt->fetchColumn();
}

// Calculate total earnings (assuming 5000 FCFA per job - adjust as needed)
$earnings_per_job = 5000; // You can change this
$total_earnings = $completed_jobs * $earnings_per_job;

// Get pending payments (completed jobs that haven't been paid yet)
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM bookings b
    LEFT JOIN payments p ON b.booking_id = p.booking_id
    WHERE b.mechanic_id = ? AND b.status = 'completed' AND p.payment_id IS NULL
");
$stmt->execute([$user['mechanic_id']]);
$pending_payments = $stmt->fetchColumn();

// Get last payment date
$stmt = $pdo->prepare("
    SELECT MAX(p.payment_date) as last_payment
    FROM payments p
    JOIN bookings b ON p.booking_id = b.booking_id
    WHERE b.mechanic_id = ?
");
$stmt->execute([$user['mechanic_id']]);
$last_payment = $stmt->fetchColumn();

// Get this month's earnings
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM bookings 
    WHERE mechanic_id = ? 
    AND status = 'completed'
    AND MONTH(booking_date) = MONTH(CURDATE())
    AND YEAR(booking_date) = YEAR(CURDATE())
");
$stmt->execute([$user['mechanic_id']]);
$this_month_jobs = $stmt->fetchColumn();
$this_month_earnings = $this_month_jobs * $earnings_per_job;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mechanic Dashboard - AutoConnect237</title>
    
    <!-- Bootstrap Icons for all icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Main stylesheet with root colors -->
    <link rel="stylesheet" href="../assets/css/style.css">
    
    <!-- Mechanic dashboard specific styles -->
    <link rel="stylesheet" href="../assets/css/mechanicdashboard.css">
</head>
<body>
   
         <!-- NAVIGATION BAR -->
        
   <nav class="dashboard-navbar">
        <div class="logo">
            <i class="bi bi-gear-wide-connected"></i>
            <a href="../index.php">AutoConnect237</a>
        </div>
        
        <div class="user-menu">
            <i class="bi bi-bell"></i>
            <div class="user-profile">
                <i class="bi bi-person-circle"></i>
                <span><?php echo htmlspecialchars($user['full_name']); ?></span>
            </div>
            <a href="../logout.php" style="color: var(--danger-color);">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </nav>
    
    
    <!-- 
         MAIN DASHBOARD LAYOUT
         Split into sidebar (navigation) and main content-->
    <div class="mechanic-dashboard">
        <!-- 
             SIDEBAR NAVIGATION
             All mechanic-specific pages will be linked here -->
        <aside class="mechanic-sidebar">
            <div class="sidebar-header">
                <h3><?php echo htmlspecialchars($user['shop_name']); ?></h3>
                <p>Mechanic Dashboard</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li><a href="viewbooking.php"><i class="bi bi-calendar-check"></i> Appointments</a></li>
                <li><a href="#"><i class="bi bi-clock-history"></i> Requests</a></li>
                <li><a href="#"><i class="bi bi-gear"></i> Services</a></li>
                <li><a href="#"><i class="bi bi-wallet2"></i> Earnings</a></li>
                <li><a href="completeprofile.php"><i class="bi bi-person"></i> Profile</a></li>
                <li><a href="#"><i class="bi bi-shop"></i> Shop Settings</a></li>
            </ul>
        </aside>
        
        <!--
             MAIN CONTENT AREA
             All dashboard widgets and data go here -->
        <main class="mechanic-main">
            <!-- 
                 WELCOME CARD
                 Shows greeting and shop verification status-->
            <div class="welcome-card">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>! 🔧</h1>
                    <p><?php echo htmlspecialchars($user['shop_name']); ?></p>
                </div>
                <div class="shop-status <?php echo $user['is_verified'] ? 'status-verified' : 'status-pending'; ?>">
                    <i class="bi bi-<?php echo $user['is_verified'] ? 'check-circle' : 'clock-history'; ?>"></i>
                    <?php echo $user['is_verified'] ? 'Verified Mechanic' : 'Pending Verification'; ?>
                </div>
            </div>
            
          <!-- ========================================
     STATISTICS CARDS - UPDATED WITH PAYMENTS
======================================== -->
<div class="stats-grid">
    <!-- Today's Appointments Card -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-calendar-day"></i>
        </div>
        <div class="stat-info">
            <h3>Today's Appointments</h3>
            <div class="stat-number"><?php echo $today_appointments ?? 0; ?></div>
        </div>
    </div>
    
    <!-- Pending Requests Card -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-clock-history"></i>
        </div>
        <div class="stat-info">
            <h3>Pending Requests</h3>
            <div class="stat-number"><?php echo $pending_requests ?? 0; ?></div>
        </div>
    </div>
    
    <!-- Completed Jobs Card (with earnings) -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-check-circle"></i>
        </div>
        <div class="stat-info">
            <h3>Completed Jobs</h3>
            <div class="stat-number"><?php echo $completed_jobs ?? 0; ?></div>
            <div class="stat-label"><?php echo number_format($total_earnings ?? 0, 0); ?> FCFA total</div>
        </div>
    </div>
    
    <!-- Pending Payments Card - NEW -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-cash-stack"></i>
        </div>
        <div class="stat-info">
            <h3>Pending Payments</h3>
            <div class="stat-number"><?php echo $pending_payments ?? 0; ?></div>
            <div class="stat-label">Awaiting payout</div>
        </div>
    </div>
</div>

<!-- Optional: Add a second row of stats if you want -->
<div class="stats-grid" style="margin-top: 0.5rem;">
    <!-- This Month's Earnings Card -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-graph-up"></i>
        </div>
        <div class="stat-info">
            <h3>This Month</h3>
            <div class="stat-number"><?php echo number_format($this_month_earnings ?? 0, 0); ?> FCFA</div>
            <div class="stat-label"><?php echo $this_month_jobs ?? 0; ?> jobs</div>
        </div>
    </div>
    
    <!-- Last Payment Card -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-clock"></i>
        </div>
        <div class="stat-info">
            <h3>Last Payment</h3>
            <div class="stat-number"><?php echo $last_payment ? date('d M', strtotime($last_payment)) : 'Never'; ?></div>
        </div>
    </div>
</div>
            
            <!-- 
                 QUICK ACTION BUTTONS
                 Common tasks mechanics need to do -->
            <div class="quick-actions">
                <a href="#" class="action-btn">
                    <i class="bi bi-plus-circle"></i>
                    <div>
                        <span>Update Availability</span>
                        <small>Set your working hours</small>
                    </div>
                </a>
                <a href="#" class="action-btn">
                    <i class="bi bi-gear"></i>
                    <div>
                        <span>Manage Services</span>
                        <small>Add/update services offered</small>
                    </div>
                </a>

                  <!-- ADD THIS NEW BUTTON -->
    <a href="#" class="action-btn">
        <i class="bi bi-cash-stack"></i>
        <div>
            <span>Withdraw Earnings</span>
            <small>Request payout</small>
        </div>
    </a>
                <a href="#" class="action-btn">
                    <i class="bi bi-wallet2"></i>
                    <div>
                        <span>View Earnings</span><br>
                        <small>Track your income</small>
                    </div>
                </a>
            </div>
            
             
                 <!-- RECENT APPOINTMENT REQUESTS SECTION
                 Shows latest bookings waiting for action -->
            <div class="section-header">
                <h2><i class="bi bi-clock-history"></i> Recent Appointment Requests</h2>
                <a href="#">View All <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="table-wrapper">
                <?php if (count($recent_bookings) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Customer</th>
                                <th>Date & Time</th>
                                <th>Vehicle</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_bookings as $booking): ?>
                            <tr data-booking-id="<?php echo $booking['booking_id']; ?>">
                                <td>
                                    <strong><?php echo htmlspecialchars($booking['full_name']); ?></strong>
                                    <br>
                                    <small><?php echo htmlspecialchars($booking['phone']); ?></small>
                                </td>
                                <td>
                                    <?php echo date('d M, Y', strtotime($booking['booking_date'])); ?>
                                    <br>
                                    <small><?php echo date('H:i', strtotime($booking['booking_time'])); ?></small>
                                </td>
                                <td>
                                    <?php echo htmlspecialchars($booking['vehicle_make'] . ' ' . $booking['vehicle_model']); ?>
                                    <?php if($booking['vehicle_year']): ?>
                                        <br>
                                        <small><?php echo $booking['vehicle_year']; ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $booking['status']; ?>">
                                        <?php echo ucfirst($booking['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if($booking['status'] == 'pending'): ?>
                                        <!-- Pending requests need acceptance -->
                                        <button class="btn-sm btn-success accept-booking" data-booking-id="<?php echo $booking['booking_id']; ?>">
                                            <i class="bi bi-check"></i> Accept
                                        </button>
                                        <button class="btn-sm btn-danger decline-booking" data-booking-id="<?php echo $booking['booking_id']; ?>">
                                            <i class="bi bi-x"></i> Decline
                                        </button>
                                    <?php elseif($booking['status'] == 'confirmed'): ?>
                                        <!-- Confirmed bookings can be started -->
                                        <button class="btn-sm btn-primary start-service" data-booking-id="<?php echo $booking['booking_id']; ?>">
                                            <i class="bi bi-play"></i> Start
                                        </button>
                                    <?php elseif($booking['status'] == 'in-progress'): ?>
                                        <!-- In-progress services can be completed -->
                                        <button class="btn-sm btn-success complete-service" data-booking-id="<?php echo $booking['booking_id']; ?>">
                                            <i class="bi bi-check"></i> Complete
                                        </button>
                                    <?php elseif($booking['status'] == 'completed'): ?>
                                        <!-- Completed jobs - view only -->
                                        <button class="btn-sm btn-outline view-details" data-booking-id="<?php echo $booking['booking_id']; ?>">
                                            <i class="bi bi-eye"></i> View
                                        </button>
                                    <?php endif; ?>
                                    
                                    <!-- Always show view details button -->
                                    <button class="btn-sm btn-outline view-details" data-booking-id="<?php echo $booking['booking_id']; ?>">
                                        <i class="bi bi-info-circle"></i>
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <!-- Empty state when no bookings exist -->
                    <div class="empty-state">
                        <i class="bi bi-calendar-x"></i>
                        <p>No appointment requests yet.</p>
                        <p style="font-size: 0.9rem; color: var(--text-light);">
                            When customers book your services, they'll appear here.
                        </p>
                    </div>
                <?php endif; ?>
            </div>

            
                 <!-- EARNINGS & PAYMENTS SECTION - NEW -->
            
            <div class="section-header">
                <h2><i class="bi bi-cash-stack"></i> Earnings Overview</h2>
                <a href="#">View Details <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="earnings-summary" style="display: grid; grid-template-columns: repeat(3, 1fr); gap: 1rem; margin-bottom: 2rem;">
                <div style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: var(--shadow); text-align: center;">
                    <div style="font-size: 0.9rem; color: var(--text-light); margin-bottom: 0.5rem;">Total Earnings</div>
                    <div style="font-size: 1.8rem; font-weight: bold; color: var(--primary-color);"><?php echo number_format($total_earnings ?? 0, 0); ?> FCFA</div>
                </div>
                
                <div style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: var(--shadow); text-align: center;">
                    <div style="font-size: 0.9rem; color: var(--text-light); margin-bottom: 0.5rem;">Pending Payout</div>
                    <div style="font-size: 1.8rem; font-weight: bold; color: var(--warning-color);"><?php echo number_format(($pending_payments ?? 0) * $earnings_per_job, 0); ?> FCFA</div>
                </div>
                
                <div style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: var(--shadow); text-align: center;">
                    <div style="font-size: 0.9rem; color: var(--text-light); margin-bottom: 0.5rem;">This Month</div>
                    <div style="font-size: 1.8rem; font-weight: bold; color: var(--success-color);"><?php echo number_format($this_month_earnings ?? 0, 0); ?> FCFA</div>
                </div>
            </div>
            
            <!-- Recent Payments Table -->
            <div style="background: white; border-radius: 10px; padding: 1.5rem; box-shadow: var(--shadow); margin-bottom: 2rem;">
                <h3 style="margin-bottom: 1rem; color: var(--secondary-color);">Recent Payments</h3>
                <?php
                // Get recent payments for this mechanic
                $stmt = $pdo->prepare("
                    SELECT p.*, b.booking_id, b.customer_id, u.full_name as customer_name
                    FROM payments p
                    JOIN bookings b ON p.booking_id = b.booking_id
                    JOIN users u ON b.customer_id = u.user_id
                    WHERE b.mechanic_id = ?
                    ORDER BY p.payment_date DESC
                    LIMIT 5
                ");
                $stmt->execute([$user['mechanic_id']]);
                $mechanic_payments = $stmt->fetchAll();
                ?>
                
                <?php if (count($mechanic_payments) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Customer</th>
                                <th>Booking</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($mechanic_payments as $payment): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                <td><?php echo htmlspecialchars($payment['customer_name']); ?></td>
                                <td>#<?php echo $payment['booking_id']; ?></td>
                                <td><strong><?php echo number_format($payment['amount'], 0); ?> FCFA</strong></td>
                                <td>
                                    <?php 
                                    $method_icons = [
                                        'mtn_momo' => '<span style="color: #ffcc00;">MTN</span>',
                                        'orange_money' => '<span style="color: #ff6600;">Orange</span>',
                                        'card' => '<span style="color: #1a73e8;">Card</span>',
                                        'cash' => '<span style="color: #27ae60;">Cash</span>'
                                    ];
                                    echo $method_icons[$payment['payment_method']] ?? $payment['payment_method'];
                                    ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-cash-stack"></i>
                        <p>No payments received yet.</p>
                    </div>
                <?php endif; ?>
            </div>
            
           
            <!-- 
                 SHOP INFORMATION SECTION
                 Displays mechanic's profile details-->
            <div class="shop-info">
                <h3><i class="bi bi-shop"></i> Shop Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <strong>Shop Name</strong>
                        <p><?php echo htmlspecialchars($user['shop_name']); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Specialization</strong>
                        <p><?php echo htmlspecialchars($user['specialization']); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Experience</strong>
                        <p><?php echo $user['experience_years'] ?: 0; ?> years</p>
                    </div>
                    <div class="info-item">
                        <strong>Hourly Rate</strong>
                        <p><?php echo number_format($user['hourly_rate'] ?: 0, 0); ?> FCFA</p>
                    </div>
                    <div class="info-item">
                        <strong>Location</strong>
                        <p><?php echo htmlspecialchars($user['location_area'] ?: 'Not set'); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Rating</strong>
                        <p>
                            <span class="stars">
                                <?php 
                                // Display star rating based on average
                                for($i = 1; $i <= 5; $i++): 
                                    if($i <= $avg_rating):
                                ?>
                                    <i class="bi bi-star-fill"></i>
                                <?php elseif($i - 0.5 <= $avg_rating): ?>
                                    <i class="bi bi-star-half"></i>
                                <?php else: ?>
                                    <i class="bi bi-star"></i>
                                <?php 
                                    endif;
                                endfor; 
                                ?>
                            </span>
                            (<?php echo $avg_rating; ?> / 5 from <?php echo $total_reviews; ?> reviews)
                        </p>
                    </div>
                </div>
                <div style="margin-top: 1.5rem;">
                    <a href="completeprofile.php" class="btn-sm btn-primary">
                        <i class="bi bi-pencil"></i> Edit Profile
                    </a>
                    <a href="#" class="btn-sm btn-outline" style="margin-left: 0.5rem;">
                        <i class="bi bi-geo-alt"></i> Update Location
                    </a>
                </div>
            </div>
            
            <!--
                 HIDDEN FORM FOR BOOKING ACTIONS
                 Will be used when connecting to back-->
            <form id="booking-action-form" method="POST" style="display: none;">
                <input type="hidden" name="booking_id" id="action-booking-id">
                <input type="hidden" name="action" id="action-type">
                <input type="hidden" name="reason" id="decline-reason">
            </form>
        </main>
    </div>
    
    <!-- JavaScript files -->
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/mechanic-dashboard.js"></script>
</body>
</html>