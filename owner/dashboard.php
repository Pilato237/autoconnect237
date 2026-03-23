<?php
require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and is an owner
if (!isLoggedIn() || $_SESSION['user_type'] != 'owner') {
    redirect('../login.php');
}

// Get user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

// Get total bookings count
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$total_bookings = $stmt->fetchColumn();

// Get active bookings (pending or confirmed)
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND status IN ('pending', 'confirmed')");
$stmt->execute([$_SESSION['user_id']]);
$active_bookings = $stmt->fetchColumn();

// Get completed bookings
$stmt = $pdo->prepare("SELECT COUNT(*) FROM bookings WHERE customer_id = ? AND status = 'completed'");
$stmt->execute([$_SESSION['user_id']]);
$completed_bookings = $stmt->fetchColumn();

// Get total spent on orders
$stmt = $pdo->prepare("SELECT SUM(total_amount) FROM orders WHERE customer_id = ? AND status != 'cancelled'");
$stmt->execute([$_SESSION['user_id']]);
$total_spent = $stmt->fetchColumn() ?: 0;

// Get recent bookings
$stmt = $pdo->prepare("SELECT b.*, m.shop_name, m.location_area 
                       FROM bookings b 
                       LEFT JOIN mechanics m ON b.mechanic_id = m.mechanic_id 
                       WHERE b.customer_id = ? 
                       ORDER BY b.booking_date DESC, b.booking_time DESC 
                       LIMIT 5");
$stmt->execute([$_SESSION['user_id']]);
$recent_bookings = $stmt->fetchAll();

// Get pending payments (orders with pending status)
$stmt = $pdo->prepare("SELECT * FROM orders 
                       WHERE customer_id = ? AND status = 'pending' 
                       ORDER BY order_date DESC 
                       LIMIT 3");
$stmt->execute([$_SESSION['user_id']]);
$pending_orders = $stmt->fetchAll();

// Get recently viewed parts (from session or database - simplified)
// For now, we'll use static data or you can implement a "recently viewed" feature later
$recent_parts = [
    ['name' => 'Brake Pads', 'price' => 25000, 'icon' => 'bi bi-brake-pads'],
    ['name' => 'Oil Filter', 'price' => 5000, 'icon' => 'bi bi-droplet'],
    ['name' => 'Air Filter', 'price' => 8000, 'icon' => 'bi bi-fan'],
    ['name' => 'Battery', 'price' => 50000, 'icon' => 'bi bi-battery']
];

// ========================================
// GET PAYMENT HISTORY
// Fetch recent payments for this user
// ========================================
$stmt = $pdo->prepare("
    SELECT p.*, 
           CASE 
               WHEN p.order_id IS NOT NULL THEN CONCAT('Order #', p.order_id)
               WHEN p.booking_id IS NOT NULL THEN CONCAT('Booking #', p.booking_id)
               ELSE 'Payment'
           END as payment_for
    FROM payments p
    WHERE p.user_id = ?
    ORDER BY p.payment_date DESC
    LIMIT 5
");
$stmt->execute([$_SESSION['user_id']]);
$recent_payments = $stmt->fetchAll();

// Get total spent (all time)
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(amount), 0) as total_spent
    FROM payments
    WHERE user_id = ? AND status = 'success'
");
$stmt->execute([$_SESSION['user_id']]);
$total_spent_all = $stmt->fetchColumn();

// Get pending payments count
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM payments 
    WHERE user_id = ? AND status = 'pending'
");
$stmt->execute([$_SESSION['user_id']]);
$pending_payments_count = $stmt->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Dashboard - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/dashboard.css">
</head>
<body>
    <!-- Navbar -->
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
    
    <!-- Dashboard Container -->
    <div class="dashboard-container">
        <!-- Sidebar -->
        <aside class="dashboard-sidebar">
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i>  User Dashboard</a></li>
                <li><a href="find-mechanic.php"><i class="bi bi-wrench"></i> Find Mechanics</a></li>
                <li><a href="my-bookings.php"><i class="bi bi-calendar-check"></i> My Bookings</a></li>
                <li><a href="browse-parts.php"><i class="bi bi-box"></i> Browse Parts</a></li>
                <li><a href="#"><i class="bi bi-credit-card"></i> Payments</a></li>
                <li><a href="#"><i class="bi bi-person"></i> Profile</a></li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="dashboard-main">
            <!-- Welcome Card -->
            <div class="welcome-card">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>! 👋</h1>
                    <p>Here's what's happening with your vehicles today.</p>
                </div>
                <div class="welcome-date">
                    <i class="bi bi-calendar"></i>
                    <?php echo date('l, F j, Y'); ?>
                </div>
            </div>
            
            <!-- Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-calendar-check"></i>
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
                        <h3>Active Bookings</h3>
                        <div class="stat-number"><?php echo $active_bookings; ?></div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-check-circle"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Completed</h3>
                        <div class="stat-number"><?php echo $completed_bookings; ?></div>
                    </div>
                </div>
                
                <!-- Total Spent Card (updated) -->
<div class="stat-card">
    <div class="stat-icon">
        <i class="bi bi-wallet2"></i>
    </div>
    <div class="stat-info">
        <h3>Total Spent</h3>
        <div class="stat-number"><?php echo number_format($total_spent_all, 0); ?> <small>FCFA</small></div>
        <div class="stat-label"><?php echo $pending_payments_count; ?> pending payments</div>
    </div>
</div>
            </div>
            
            <!-- Quick Actions -->
            <div class="quick-actions">
                <a href="find-mechanic.php" class="action-btn">
                    <i class="bi bi-plus-circle"></i>
                    <div>
                        <span>Book a Mechanic</span>
                        <small>Find trusted mechanics near you</small>
                    </div>
                </a>
                <a href="browse-parts.php" class="action-btn">
                    <i class="bi bi-cart"></i>
                    <div>
                        <span>Browse Parts</span><br>
                        <small>Shop for genuine spare parts</small>
                    </div>
                </a>
                <a href="#" class="action-btn">
                    <i class="bi bi-clock-history"></i>
                    <div>
                        <span>Track Bookings</span>
                        <small>View your service history</small>
                    </div>
                </a>
            </div>
           <!-- Recent Bookings Section -->
<div class="section-header">
    <h2><i class="bi bi-calendar-week"></i> Recent Bookings</h2>
    <a href="my-bookings.php" class="view-all">View All <i class="bi bi-arrow-right"></i></a>
</div>

<div class="table-wrapper">
    <?php if (count($recent_bookings) > 0): ?>
        <table>
            <thead>
                <tr>
                    <th>Mechanic</th>
                    <th>Date & Time</th>
                    <th>Location</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($recent_bookings as $booking): ?>
                <tr>
                    <td><?php echo htmlspecialchars($booking['shop_name'] ?: 'Pending Assignment'); ?></td>
                    <td><?php echo date('d M, Y', strtotime($booking['booking_date'])); ?> at <?php echo date('H:i', strtotime($booking['booking_time'])); ?></td>
                    <td><?php echo htmlspecialchars($booking['location_area'] ?: '—'); ?></td>
                    <td>
                        <span class="status-badge status-<?php echo $booking['status']; ?>">
                            <?php echo ucfirst($booking['status']); ?>
                        </span>
                    </td>
                    <td>
                        <?php if($booking['status'] == 'pending'): ?>
                   <a href="process-payment.php" class="btn-sm btn-primary">
    <i class="bi bi-credit-card"></i> Pay Now
</a>
                        <?php else: ?>
                            <a href="my-booking.php" class="btn-sm btn-outline">View</a>
                        <?php endif; ?>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-calendar-x"></i>
            <p>No bookings yet.</p>
            <a href="book-mechanic.php" class="btn-sm btn-primary" style="margin-top: 1rem;">Book a Mechanic</a>
        </div>
    <?php endif; ?>
    </div>
            
            <!-- Pending Payments Section -->
            <?php if (count($pending_orders) > 0): ?>
            <div class="section-header">
                <h2><i class="bi bi-credit-card"></i> Pending Payments</h2>
            </div>
            
            <div class="payment-list">
                <?php foreach($pending_orders as $order): ?>
                <div class="payment-card">
                    <div class="payment-info">
                        <h4>Order #<?php echo $order['order_id']; ?></h4>
                        <p><?php echo htmlspecialchars($order['delivery_address'] ?: 'No address specified'); ?></p>
                    </div>
                    <div class="payment-amount">
                        <?php echo number_format($order['total_amount'], 0); ?> FCFA
                    </div>
                    <div class="payment-actions">
    <a href="../process-payment.php" class="pay-btn mtn">
        <i class="bi bi-phone"></i> Pay with MTN
    </a>
    <a href="../checkout.php?order_id=<?php echo $order['order_id']; ?>&amount=<?php echo $order['total_amount']; ?>&method=orange_money" class="pay-btn orange">
        <i class="bi bi-phone"></i> Pay with Orange
    </a>
    <a href="../checkout.php?order_id=<?php echo $order['order_id']; ?>&amount=<?php echo $order['total_amount']; ?>&method=cash" class="pay-btn cash">
        <i class="bi bi-cash"></i> Pay on Delivery
    </a>
</div>
                </div>
                <?php endforeach; ?>
            </div>
            <?php endif; ?>
            
            <!-- Recently Viewed Parts -->
            <div class="section-header">
                <h2><i class="bi bi-clock-history"></i> Recently Viewed Parts</h2>
                <a href="#">Browse All <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="parts-grid">
                <?php foreach($recent_parts as $part): ?>
                <div class="part-card">
                    <i class="<?php echo $part['icon']; ?>"></i>
                    <h4><?php echo $part['name']; ?></h4>
                    <div class="price"><?php echo number_format($part['price'], 0); ?> FCFA</div>
                    <a href="#" class="btn-sm btn-outline">Buy Again</a>
                </div>
                <?php endforeach; ?>
            </div>
<!-- //added// -->
            <!-- ========================================
                 PAYMENT HISTORY SECTION - ADD THIS
                 Shows recent payments made by the owner
            ======================================== -->
            <div class="section-header">
                <h2><i class="bi bi-credit-card"></i> Recent Payments</h2>
                <a href="payments.php">View All <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="table-wrapper">
                <?php
                // Get recent payments for this user
                $stmt = $pdo->prepare("
                    SELECT p.*, 
                           CASE 
                               WHEN p.order_id IS NOT NULL THEN CONCAT('Order #', p.order_id)
                               WHEN p.booking_id IS NOT NULL THEN CONCAT('Booking #', p.booking_id)
                               ELSE 'Payment'
                           END as payment_for
                    FROM payments p
                    WHERE p.user_id = ?
                    ORDER BY p.payment_date DESC
                    LIMIT 5
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $recent_payments = $stmt->fetchAll();
                ?>
                
                <?php if (count($recent_payments) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Date</th>
                                <th>Reference</th>
                                <th>For</th>
                                <th>Amount</th>
                                <th>Method</th>
                                <th>Status</th>
                                <th>Receipt</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($recent_payments as $payment): ?>
                            <tr>
                                <td><?php echo date('d M Y', strtotime($payment['payment_date'])); ?></td>
                                <td><small><?php echo htmlspecialchars($payment['transaction_reference']); ?></small></td>
                                <td><?php echo htmlspecialchars($payment['payment_for']); ?></td>
                                <td><strong><?php echo number_format($payment['amount'], 0); ?> FCFA</strong></td>
                                <td>
                                    <?php 
                                    $method_icons = [
                                        'mtn_momo' => '<span style="color: #ffcc00;"><i class="bi bi-phone"></i> MTN</span>',
                                        'orange_money' => '<span style="color: #ff6600;"><i class="bi bi-phone"></i> Orange</span>',
                                        'card' => '<span style="color: #1a73e8;"><i class="bi bi-credit-card"></i> Card</span>',
                                        'cash' => '<span style="color: #27ae60;"><i class="bi bi-cash"></i> Cash</span>'
                                    ];
                                    echo $method_icons[$payment['payment_method']] ?? $payment['payment_method'];
                                    ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $payment['status']; ?>">
                                        <?php echo ucfirst($payment['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <a href="../receipt.php?payment_id=<?php echo $payment['payment_id']; ?>&ref=<?php echo $payment['transaction_reference']; ?>" class="btn-sm btn-outline" target="_blank">
                                        <i class="bi bi-file-text"></i> View
                                    </a>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-credit-card" style="font-size: 3rem; color: var(--border-color);"></i>
                        <p>No payment history yet. Your payments will appear here.</p>
                    </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    
    <!-- JavaScript -->
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/dashboard.js"></script>
</body>
</html>