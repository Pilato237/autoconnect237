<?php
/**
 * ADMIN DASHBOARD
 * Main dashboard for system administrators
 * Manages users, payments, and platform overview
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// ========================================
// SECURITY CHECK - Only allow admins
// ========================================
if (!isLoggedIn() || $_SESSION['user_type'] != 'admin') {
    redirect('../login.php');
}

// Get admin user data
$stmt = $pdo->prepare("SELECT * FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$admin = $stmt->fetch();

// ========================================
// PLATFORM STATISTICS
// ========================================

// User counts
$total_users = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type != 'admin'")->fetchColumn();
$total_mechanics = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'mechanic'")->fetchColumn();
$total_vendors = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'vendor'")->fetchColumn();
$total_owners = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'owner'")->fetchColumn();

// Pending verifications
$pending_mechanics = $pdo->query("SELECT COUNT(*) FROM mechanics WHERE is_verified = 0")->fetchColumn();
$pending_vendors = $pdo->query("SELECT COUNT(*) FROM vendors WHERE is_verified = 0")->fetchColumn();

// Booking stats
$total_bookings = $pdo->query("SELECT COUNT(*) FROM bookings")->fetchColumn();
$pending_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'pending'")->fetchColumn();
$completed_bookings = $pdo->query("SELECT COUNT(*) FROM bookings WHERE status = 'completed'")->fetchColumn();

// Order stats
$total_orders = $pdo->query("SELECT COUNT(*) FROM orders")->fetchColumn();
$pending_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'pending'")->fetchColumn();
$completed_orders = $pdo->query("SELECT COUNT(*) FROM orders WHERE status = 'completed'")->fetchColumn();

// ========================================
// PAYMENT STATISTICS
// ========================================

// Total revenue
$total_revenue = $pdo->query("SELECT COALESCE(SUM(amount), 0) FROM payments WHERE status = 'success'")->fetchColumn();

// Payment counts by status
$successful_payments = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'success'")->fetchColumn();
$pending_payments = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'pending'")->fetchColumn();
$failed_payments = $pdo->query("SELECT COUNT(*) FROM payments WHERE status = 'failed'")->fetchColumn();

// Payment by method
$stmt = $pdo->query("
    SELECT payment_method, COUNT(*) as count, SUM(amount) as total 
    FROM payments 
    WHERE status = 'success'
    GROUP BY payment_method
");
$payment_methods = $stmt->fetchAll();

// Today's payments
$today_payments = $pdo->query("
    SELECT COALESCE(SUM(amount), 0) 
    FROM payments 
    WHERE DATE(payment_date) = CURDATE() AND status = 'success'
")->fetchColumn();

// This month's payments
$this_month_payments = $pdo->query("
    SELECT COALESCE(SUM(amount), 0) 
    FROM payments 
    WHERE MONTH(payment_date) = MONTH(CURDATE()) 
    AND YEAR(payment_date) = YEAR(CURDATE())
    AND status = 'success'
")->fetchColumn();

// ========================================
// RECENT PAYMENTS
// ========================================
$stmt = $pdo->prepare("
    SELECT p.*, u.full_name, u.email 
    FROM payments p
    JOIN users u ON p.user_id = u.user_id
    ORDER BY p.payment_date DESC
    LIMIT 10
");
$stmt->execute();
$recent_payments = $stmt->fetchAll();

// ========================================
// PENDING VERIFICATIONS
// ========================================

// Pending mechanics
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name, u.email, u.phone 
    FROM mechanics m
    JOIN users u ON m.user_id = u.user_id
    WHERE m.is_verified = 0
    LIMIT 5
");
$stmt->execute();
$pending_mechanics_list = $stmt->fetchAll();

// Pending vendors
$stmt = $pdo->prepare("
    SELECT v.*, u.full_name, u.email, u.phone 
    FROM vendors v
    JOIN users u ON v.user_id = u.user_id
    WHERE v.is_verified = 0
    LIMIT 5
");
$stmt->execute();
$pending_vendors_list = $stmt->fetchAll();

// ========================================
// RECENT USERS
// ========================================
$stmt = $pdo->prepare("
    SELECT * FROM users 
    WHERE user_type != 'admin'
    ORDER BY created_at DESC 
    LIMIT 5
");
$stmt->execute();
$recent_users = $stmt->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-dashboard.css">
</head>
<body>
    <!-- Navigation Bar -->
    <nav class="dashboard-navbar">
        <div class="logo">
            <i class="bi bi-gear-wide-connected"></i>
            <a href="../index.php">AutoConnect237</a>
        </div>
        
        <div class="user-menu">
            <i class="bi bi-bell"></i>
            <div class="user-profile">
                <i class="bi bi-shield-lock"></i>
                <span><?php echo htmlspecialchars($admin['full_name']); ?> (Admin)</span>
            </div>
            <a href="../logout.php" style="color: var(--danger-color);">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </nav>
    
    <!-- Admin Dashboard Layout -->
    <div class="admin-dashboard">
        <!-- Sidebar -->
        <aside class="admin-sidebar">
            <div class="sidebar-header">
                <h3>Admin Panel</h3>
                <p>System Management</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li><a href="users.php"><i class="bi bi-people"></i> Users</a></li>
                <li><a href="verify-mechanic.php"><i class="bi bi-wrench"></i> Mechanics <span class="sidebar-badge"><?php echo $pending_mechanics; ?></span></a></li>
                <li><a href="vendors.php"><i class="bi bi-shop"></i> Vendors <span class="sidebar-badge"><?php echo $pending_vendors; ?></span></a></li>
                <li><a href="payments.php"><i class="bi bi-credit-card"></i> Payments</a></li>
                <li><a href="reports.php"><i class="bi bi-bar-chart"></i> Reports</a></li>
                <li><a href="settings.php"><i class="bi bi-gear"></i> Settings</a></li>
            </ul>
        </aside>
        
        <!-- Main Content -->
        <main class="admin-main">
            <!-- Welcome Card -->
            <div class="welcome-card" style="background: white; border-radius: 12px; padding: 1.5rem; margin-bottom: 2rem; display: flex; justify-content: space-between; align-items: center;">
                <div>
                    <h1 style="color: var(--secondary-color); margin-bottom: 0.3rem;">Welcome, <?php echo htmlspecialchars($admin['full_name']); ?>!</h1>
                    <p style="color: var(--text-light);">Here's what's happening on your platform today.</p>
                </div>
                <div style="background: var(--primary-color); color: white; padding: 0.75rem 1.5rem; border-radius: 30px;">
                    <i class="bi bi-calendar"></i> <?php echo date('l, F j, Y'); ?>
                </div>
            </div>
            
            <!-- Quick Action Cards -->
            <div class="quick-actions">
                <a href="users.php" class="action-card">
                    <i class="bi bi-person-plus"></i>
                    <div>
                        <span>Add New User</span>
                        <small>Create user account</small>
                    </div>
                </a>
                <a href="payments.php" class="action-card">
                    <i class="bi bi-cash-stack"></i>
                    <div>
                        <span>View Payments</span>
                        <small><?php echo number_format($pending_payments); ?> pending</small>
                    </div>
                </a>
                <a href="mechanics.php" class="action-card">
                    <i class="bi bi-check-circle"></i>
                    <div>
                        <span>Verifications</span>
                        <small><?php echo $pending_mechanics + $pending_vendors; ?> pending</small>
                    </div>
                </a>
                <a href="reports.php" class="action-card">
                    <i class="bi bi-file-text"></i>
                    <div>
                        <span>Generate Report</span>
                        <small>Download PDF/Excel</small>
                    </div>
                </a>
            </div>
            
            <!-- Platform Stats Grid -->
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-people"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Total Users</h3>
                        <div class="stat-number"><?php echo $total_users; ?></div>
                        <div class="stat-trend trend-up">
                            <i class="bi bi-arrow-up"></i> Owners: <?php echo $total_owners; ?> | Mech: <?php echo $total_mechanics; ?> | Vend: <?php echo $total_vendors; ?>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-calendar-check"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Bookings</h3>
                        <div class="stat-number"><?php echo $total_bookings; ?></div>
                        <div class="stat-trend">
                            Pending: <?php echo $pending_bookings; ?> | Completed: <?php echo $completed_bookings; ?>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-cart"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Orders</h3>
                        <div class="stat-number"><?php echo $total_orders; ?></div>
                        <div class="stat-trend">
                            Pending: <?php echo $pending_orders; ?> | Completed: <?php echo $completed_orders; ?>
                        </div>
                    </div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon">
                        <i class="bi bi-cash-stack"></i>
                    </div>
                    <div class="stat-info">
                        <h3>Revenue</h3>
                        <div class="stat-number"><?php echo number_format($total_revenue, 0); ?> FCFA</div>
                        <div class="stat-trend trend-up">
                            <i class="bi bi-arrow-up"></i> Today: <?php echo number_format($today_payments, 0); ?> FCFA
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Payment Stats Row -->
            <div class="stats-grid" style="grid-template-columns: repeat(0, 1fr);">
                <div class="stat-card" style="background: #d4edda;">
                    <div class="stat-icon" style="background: #15572420;">
                        <i class="bi bi-check-circle" style="color: #155724;"></i>
                    </div>
                    <div class="stat-info">
                        <h3 style="color: #155724;">Successful</h3>
                        <div class="stat-number" style="color: #155724;"><?php echo $successful_payments; ?></div>
                    </div>
                </div>
                
                <div class="stat-card" style="background: #fff3cd;">
                    <div class="stat-icon" style="background: #85640420;">
                        <i class="bi bi-clock-history" style="color: #856404;"></i>
                    </div>
                    <div class="stat-info">
                        <h3 style="color: #856404;">Pending</h3>
                        <div class="stat-number" style="color: #856404;"><?php echo $pending_payments; ?></div>
                    </div>
                </div>
                
                <div class="stat-card" style="background: #f8d7da;">
                    <div class="stat-icon" style="background: #721c2420;">
                        <i class="bi bi-exclamation-circle" style="color: #721c24;"></i>
                    </div>
                    <div class="stat-info">
                        <h3 style="color: #721c24;">Failed</h3>
                        <div class="stat-number" style="color: #721c24;"><?php echo $failed_payments; ?></div>
                    </div>
                </div>
                
                <div class="stat-card" style="background: #cce5ff;">
                    <div class="stat-icon" style="background: #00408520;">
                        <i class="bi bi-graph-up" style="color: #004085;"></i>
                    </div>
                    <div class="stat-info">
                        <h3 style="color: #004085;">This Month</h3>
                        <div class="stat-number" style="color: #004085;"><?php echo number_format($this_month_payments, 0); ?> FCFA</div>
                    </div>
                </div>
            </div>
            
            <!-- Charts Section -->
            <div class="charts-grid">
                <!-- Payment Methods Chart -->
                <div class="chart-card">
                    <h3><i class="bi bi-pie-chart"></i> Payment Methods</h3>
                    <div class="payment-summary">
                        <?php 
                        $method_names = [
                            'mtn_momo' => 'MTN MoMo',
                            'orange_money' => 'Orange Money',
                            'card' => 'Card',
                            'cash' => 'Cash'
                        ];
                        $method_colors = [
                            'mtn_momo' => '#ffcc00',
                            'orange_money' => '#ff6600',
                            'card' => '#1a73e8',
                            'cash' => '#27ae60'
                        ];
                        
                        foreach($payment_methods as $method): 
                            $percentage = $total_revenue > 0 ? round(($method['total'] / $total_revenue) * 100) : 0;
                        ?>
                        <div class="summary-item">
                            <div class="summary-label" style="color: <?php echo $method_colors[$method['payment_method']]; ?>;">
                                <?php echo $method_names[$method['payment_method']] ?? $method['payment_method']; ?>
                            </div>
                            <div class="summary-value"><?php echo number_format($method['total'], 0); ?> FCFA</div>
                            <small><?php echo $method['count']; ?> transactions (<?php echo $percentage; ?>%)</small>
                        </div>
                        <?php endforeach; ?>
                        
                        <?php if (count($payment_methods) == 0): ?>
                        <div style="grid-column: 1/-1; text-align: center; padding: 2rem;">
                            <i class="bi bi-credit-card" style="font-size: 3rem; color: var(--border-color);"></i>
                            <p>No payment data yet</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Quick Stats Chart -->
                <div class="chart-card">
                    <h3><i class="bi bi-bar-chart"></i> Platform Activity</h3>
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 1rem;">
                        <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                            <div style="font-size: 2rem; font-weight: bold; color: var(--primary-color);"><?php echo $total_bookings; ?></div>
                            <div style="font-size: 0.9rem; color: var(--text-light);">Total Bookings</div>
                        </div>
                        <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                            <div style="font-size: 2rem; font-weight: bold; color: var(--primary-color);"><?php echo $total_orders; ?></div>
                            <div style="font-size: 0.9rem; color: var(--text-light);">Total Orders</div>
                        </div>
                        <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                            <div style="font-size: 2rem; font-weight: bold; color: var(--success-color);"><?php echo $successful_payments; ?></div>
                            <div style="font-size: 0.9rem; color: var(--text-light);">Success Payments</div>
                        </div>
                        <div style="text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 8px;">
                            <div style="font-size: 2rem; font-weight: bold; color: var(--warning-color);"><?php echo $pending_payments + $failed_payments; ?></div>
                            <div style="font-size: 0.9rem; color: var(--text-light);">Issues</div>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Recent Payments Table -->
            <div class="section-header">
                <h2><i class="bi bi-credit-card"></i> Recent Payments</h2>
                <a href="payments.php">View All Payments <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="table-wrapper">
                <?php if (count($recent_payments) > 0): ?>
                <table>
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Transaction Ref</th>
                            <th>Customer</th>
                            <th>Amount</th>
                            <th>Method</th>
                            <th>Status</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($recent_payments as $payment): ?>
                        <tr>
                            <td><?php echo date('d M H:i', strtotime($payment['payment_date'])); ?></td>
                            <td><small><?php echo htmlspecialchars($payment['transaction_reference']); ?></small></td>
                            <td><?php echo htmlspecialchars($payment['full_name']); ?><br><small><?php echo $payment['email']; ?></small></td>
                            <td><strong><?php echo number_format($payment['amount'], 0); ?> FCFA</strong></td>
                            <td>
                                <span class="payment-method method-<?php echo $payment['payment_method']; ?>">
                                    <i class="bi bi-<?php echo $payment['payment_method'] == 'mtn_momo' ? 'phone' : ($payment['payment_method'] == 'card' ? 'credit-card' : 'cash'); ?>"></i>
                                    <?php 
                                    echo $method_names[$payment['payment_method']] ?? $payment['payment_method'];
                                    ?>
                                </span>
                            </td>
                            <td>
                                <span class="status-badge status-<?php echo $payment['status']; ?>">
                                    <?php echo ucfirst($payment['status']); ?>
                                </span>
                            </td>
                            <td>
                                <button class="btn-sm btn-outline view-payment" data-payment-id="<?php echo $payment['payment_id']; ?>">
                                    <i class="bi bi-eye"></i>
                                </button>
                                <?php if ($payment['status'] == 'pending'): ?>
                                <button class="btn-sm btn-success verify-payment" data-payment-id="<?php echo $payment['payment_id']; ?>">
                                    <i class="bi bi-check"></i>
                                </button>
                                <button class="btn-sm btn-danger fail-payment" data-payment-id="<?php echo $payment['payment_id']; ?>">
                                    <i class="bi bi-x"></i>
                                </button>
                                <?php endif; ?>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="empty-state">
                    <i class="bi bi-credit-card"></i>
                    <p>No payments yet</p>
                </div>
                <?php endif; ?>
            </div>
            
            <!-- Two Column Section -->
            <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 2rem;">
                <!-- Pending Verifications -->
                <div>
                    <div class="section-header">
                        <h2><i class="bi bi-clock-history"></i> Pending Mechanics</h2>
                        <a href="mechanics.php">Manage <i class="bi bi-arrow-right"></i></a>
                    </div>
                    
                    <div class="table-wrapper">
                        <?php if (count($pending_mechanics_list) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Shop</th>
                                    <th>Actions</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($pending_mechanics_list as $mech): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($mech['full_name']); ?></td>
                                    <td><?php echo htmlspecialchars($mech['shop_name']); ?></td>
                                    <td>
                                        <button class="btn-sm btn-success">Verify</button>
                                        <button class="btn-sm btn-outline">View</button>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <div style="text-align: center; padding: 2rem;">
                            <i class="bi bi-check-circle" style="font-size: 3rem; color: var(--success-color);"></i>
                            <p>No pending mechanics</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
                
                <!-- Recent Users -->
                <div>
                    <div class="section-header">
                        <h2><i class="bi bi-people"></i> Recent Users</h2>
                        <a href="users.php">View All <i class="bi bi-arrow-right"></i></a>
                    </div>
                    
                    <div class="table-wrapper">
                        <?php if (count($recent_users) > 0): ?>
                        <table>
                            <thead>
                                <tr>
                                    <th>Name</th>
                                    <th>Type</th>
                                    <th>Joined</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach($recent_users as $user): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($user['full_name']); ?></td>
                                    <td><span class="status-badge"><?php echo ucfirst($user['user_type']); ?></span></td>
                                    <td><?php echo date('d M', strtotime($user['created_at'])); ?></td>
                                </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                        <?php else: ?>
                        <div style="text-align: center; padding: 2rem;">
                            <i class="bi bi-people" style="font-size: 3rem; color: var(--border-color);"></i>
                            <p>No users yet</p>
                        </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </main>
    </div>
    
    <!-- JavaScript -->
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/admin-dashboard.js"></script>
</body>
</html>