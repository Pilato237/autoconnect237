<?php
/**
 * VENDOR DASHBOARD
 * Main dashboard for spare parts vendors
 * Shows inventory stats, recent orders, and low stock alerts
 */

// Include database connection and helper functions
require_once '../includes/config.php';
require_once '../includes/functions.php';


// SECURITY CHECK
// Only allow logged-in vendors to access this page

if (!isLoggedIn() || $_SESSION['user_type'] != 'vendor') {
    redirect('../login.php');
}


// GET VENDOR DATA
// Fetch user information along with their vendor profile

$stmt = $pdo->prepare("
    SELECT u.*, v.*
    FROM users u 
    LEFT JOIN vendors v ON u.user_id = v.user_id 
    WHERE u.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();


// CREATE VENDOR PROFILE IF IT DOESN'T EXIST
// If a vendor logs in but doesn't have a profile yet,
// create one automatically with default values

if (!$user || !isset($user['vendor_id'])) {
    // Insert new vendor profile
    $stmt = $pdo->prepare("
        INSERT INTO vendors (user_id, shop_name) 
        VALUES (?, 'Pending Setup')
    ");
    $stmt->execute([$_SESSION['user_id']]);
    
    // Refresh the data
    $stmt = $pdo->prepare("
        SELECT u., v. 
        FROM users u 
        LEFT JOIN vendors v ON u.user_id = v.user_id 
        WHERE u.user_id = ?
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $user = $stmt->fetch();
}


// GET INVENTORY STATISTICS
// Count total parts, low stock items, out of stock items


// Total parts count
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM parts 
    WHERE vendor_id = ?
");
$stmt->execute([$user['vendor_id']]);
$total_parts = $stmt->fetchColumn();

// Low stock items (less than 10 but more than 0)
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM parts 
    WHERE vendor_id = ? AND stock_quantity < 10 AND stock_quantity > 0
");
$stmt->execute([$user['vendor_id']]);
$low_stock = $stmt->fetchColumn();

// Out of stock items
$stmt = $pdo->prepare("
    SELECT COUNT(*) 
    FROM parts 
    WHERE vendor_id = ? AND stock_quantity = 0
");
$stmt->execute([$user['vendor_id']]);
$out_of_stock = $stmt->fetchColumn();

// Total revenue from completed orders
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0)
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    JOIN parts p ON oi.part_id = p.part_id
    WHERE p.vendor_id = ? AND o.status = 'completed'
");
$stmt->execute([$user['vendor_id']]);
$total_revenue = $stmt->fetchColumn();


// GET LOW STOCK PARTS LIST
// Fetch parts that need attention (stock < 10)

$stmt = $pdo->prepare("
    SELECT * 
    FROM parts 
    WHERE vendor_id = ? AND stock_quantity < 10
    ORDER BY stock_quantity ASC
    LIMIT 10
");
$stmt->execute([$user['vendor_id']]);
$low_stock_parts = $stmt->fetchAll();

// GET RECENT ORDERS
// Fetch the 5 most recent orders containing vendor's parts

$stmt = $pdo->prepare("
    SELECT DISTINCT o.*, u.full_name as customer_name
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN parts p ON oi.part_id = p.part_id
    JOIN users u ON o.customer_id = u.user_id
    WHERE p.vendor_id = ?
    ORDER BY o.order_date DESC
    LIMIT 5
");
$stmt->execute([$user['vendor_id']]);
$recent_orders = $stmt->fetchAll();


// GET TOP SELLING PARTS
// Parts with most orders

$stmt = $pdo->prepare("
    SELECT p.part_id, p.part_name, p.price, SUM(oi.quantity) as total_sold
    FROM parts p
    LEFT JOIN order_items oi ON p.part_id = oi.part_id
    WHERE p.vendor_id = ?
    GROUP BY p.part_id
    ORDER BY total_sold DESC
    LIMIT 5
");
$stmt->execute([$user['vendor_id']]);
$top_parts = $stmt->fetchAll();

// ========================================
// GET PAYMENT AND SALES STATS
// Calculate total revenue, pending payments, etc.
// ========================================

// Get total revenue from completed orders
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0)
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    JOIN parts p ON oi.part_id = p.part_id
    WHERE p.vendor_id = ? AND o.status = 'completed'
");
$stmt->execute([$user['vendor_id']]);
$total_revenue = $stmt->fetchColumn();

// Get pending payments (orders with pending status)
$stmt = $pdo->prepare("
    SELECT COUNT(DISTINCT o.order_id)
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN parts p ON oi.part_id = p.part_id
    WHERE p.vendor_id = ? AND o.status = 'pending'
");
$stmt->execute([$user['vendor_id']]);
$pending_orders_count = $stmt->fetchColumn();

// Calculate pending payment amount
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0)
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    JOIN parts p ON oi.part_id = p.part_id
    WHERE p.vendor_id = ? AND o.status = 'pending'
");
$stmt->execute([$user['vendor_id']]);
$pending_amount = $stmt->fetchColumn();

// Get this month's sales
$stmt = $pdo->prepare("
    SELECT COALESCE(SUM(oi.quantity * oi.unit_price), 0)
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.order_id
    JOIN parts p ON oi.part_id = p.part_id
    WHERE p.vendor_id = ? 
    AND o.status = 'completed'
    AND MONTH(o.order_date) = MONTH(CURDATE())
    AND YEAR(o.order_date) = YEAR(CURDATE())
");
$stmt->execute([$user['vendor_id']]);
$this_month_sales = $stmt->fetchColumn();

// Get last payment date
$stmt = $pdo->prepare("
    SELECT MAX(o.order_date) as last_sale
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN parts p ON oi.part_id = p.part_id
    WHERE p.vendor_id = ? AND o.status = 'completed'
");
$stmt->execute([$user['vendor_id']]);
$last_sale_date = $stmt->fetchColumn();

// Get payment method breakdown
$stmt = $pdo->prepare("
    SELECT o.payment_method, COUNT(*) as count, SUM(o.total_amount) as total
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN parts p ON oi.part_id = p.part_id
    WHERE p.vendor_id = ? AND o.payment_method IS NOT NULL
    GROUP BY o.payment_method
");
$stmt->execute([$user['vendor_id']]);
$payment_methods = $stmt->fetchAll();

// Calculate average order value
$stmt = $pdo->prepare("
    SELECT AVG(o.total_amount)
    FROM orders o
    JOIN order_items oi ON o.order_id = oi.order_id
    JOIN parts p ON oi.part_id = p.part_id
    WHERE p.vendor_id = ? AND o.status = 'completed'
");
$stmt->execute([$user['vendor_id']]);
$avg_order_value = $stmt->fetchColumn() ?: 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vendor Dashboard - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/vendordashboard.css">
</head>
<body>
    <!-- 
         NAVIGATION BAR
         Simplified navbar for dashboard-->
    <nav class="dashboard-navbar">
        <div class="logo">
            <i class="bi bi-gear-wide-connected"></i>
            <a href="../index.php">AutoConnect237</a>
        </div>
        
        <div class="user-menu">
            <!-- Notification bell (future feature) -->
            <i class="bi bi-bell"></i>
            
            <!-- User profile dropdown -->
            <div class="user-profile">
                <i class="bi bi-person-circle"></i>
                <span><?php echo htmlspecialchars($user['full_name']); ?></span>
            </div>
            
            <!-- Logout button -->
            <a href="../logout.php" style="color: var(--danger-color);">
                <i class="bi bi-box-arrow-right"></i>
            </a>
        </div>
    </nav>
    
    <!-- 
         MAIN DASHBOARD LAYOUT
         Split into sidebar and main content-->
    <div class="vendor-dashboard">
        <!-- 
             SIDEBAR NAVIGATION
             All vendor-specific pages will be linked here-->
        <aside class="vendor-sidebar">
            <div class="sidebar-header">
                <h3><?php echo htmlspecialchars($user['shop_name'] ?: 'Vendor Shop'); ?></h3>
                <p>Vendor Dashboard</p>
            </div>
            
            <ul class="sidebar-menu">
                <li><a href="dashboard.php" class="active"><i class="bi bi-speedometer2"></i> Dashboard</a></li>
                <li><a href="#"><i class="bi bi-box"></i> My Parts</a></li>
                <li><a href="#"><i class="bi bi-plus-circle"></i> Add New Part</a></li>
                <li><a href="#"><i class="bi bi-truck"></i> Orders</a></li>
                <li><a href="#"><i class="bi bi-bar-chart"></i> Analytics</a></li>
                <li><a href="#"><i class="bi bi-person"></i> Profile</a></li>
                <li><a href="#"><i class="bi bi-shop"></i> Shop Settings</a></li>
            </ul>
        </aside>
        
        <!-- 
             MAIN CONTENT AREA
             All dashboard widgets and data go here-->
        <main class="vendor-main">
            <!-- 
                 WELCOME CARD
                 Shows greeting and shop verification status-->
            <div class="welcome-card">
                <div class="welcome-text">
                    <h1>Welcome back, <?php echo htmlspecialchars($user['full_name']); ?>! 🛒</h1>
                    <p><?php echo htmlspecialchars($user['shop_name'] ?: 'Your Parts Shop'); ?></p>
                </div>
                <div class="shop-status <?php echo $user['is_verified'] ? 'status-verified' : 'status-pending'; ?>">
                    <i class="bi bi-<?php echo $user['is_verified'] ? 'check-circle' : 'clock-history'; ?>"></i>
                    <?php echo $user['is_verified'] ? 'Verified Vendor' : 'Pending Verification'; ?>
                </div>
            </div>
            
            <!-- ========================================
     STATISTICS CARDS - UPDATED WITH PAYMENTS
======================================== -->
<div class="stats-grid">
    <!-- Total Parts Card (existing) -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-box"></i>
        </div>
        <div class="stat-info">
            <h3>Total Parts</h3>
            <div class="stat-number"><?php echo $total_parts ?? 0; ?></div>
        </div>
    </div>
    
    <!-- Total Revenue Card - UPDATED -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-cash-stack"></i>
        </div>
        <div class="stat-info">
            <h3>Total Revenue</h3>
            <div class="stat-number"><?php echo number_format($total_revenue ?? 0, 0); ?> <small>FCFA</small></div>
            <div class="stat-label">Lifetime sales</div>
        </div>
    </div>
    
    <!-- Pending Payments Card - NEW -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-clock-history"></i>
        </div>
        <div class="stat-info">
            <h3>Pending Orders</h3>
            <div class="stat-number"><?php echo $pending_orders_count ?? 0; ?></div>
            <div class="stat-label"><?php echo number_format($pending_amount ?? 0, 0); ?> FCFA</div>
        </div>
    </div>
    
    <!-- This Month's Sales Card - NEW -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-graph-up"></i>
        </div>
        <div class="stat-info">
            <h3>This Month</h3>
            <div class="stat-number"><?php echo number_format($this_month_sales ?? 0, 0); ?> <small>FCFA</small></div>
            <div class="stat-label"><?php echo $last_sale_date ? 'Last: ' . date('d M', strtotime($last_sale_date)) : 'No sales'; ?></div>
        </div>
    </div>
</div>

<!-- Optional: Second row of stats -->
<div class="stats-grid" style="margin-top: 0.5rem;">
    <!-- Average Order Value Card -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-bar-chart"></i>
        </div>
        <div class="stat-info">
            <h3>Average Order</h3>
            <div class="stat-number"><?php echo number_format($avg_order_value ?? 0, 0); ?> <small>FCFA</small></div>
        </div>
    </div>
    
    <!-- Low Stock Card (existing) -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-exclamation-triangle"></i>
        </div>
        <div class="stat-info">
            <h3>Low Stock</h3>
            <div class="stat-number"><?php echo $low_stock ?? 0; ?></div>
        </div>
    </div>
    
    <!-- Out of Stock Card (existing) -->
    <div class="stat-card">
        <div class="stat-icon">
            <i class="bi bi-x-circle"></i>
        </div>
        <div class="stat-info">
            <h3>Out of Stock</h3>
            <div class="stat-number"><?php echo $out_of_stock ?? 0; ?></div>
        </div>
    </div>
</div>
            
            <!-- 
                 QUICK ACTION BUTTONS
                 Common tasks vendors need to do-->
            <div class="quick-actions">
                <a href="#" class="action-btn">
                    <i class="bi bi-plus-circle"></i>
                    <div>
                        <span>Add New Part</span><br>
                        <small>List a new product</small>
                    </div>
                </a>
                <a href="#" class="action-btn">
                    <i class="bi bi-box"></i>
                    <div>
                        <span>Manage Inventory</span>
                        <small>Update stock levels</small>
                    </div>
                </a>
                <a href="#" class="action-btn">
                    <i class="bi bi-truck"></i>
                    <div>
                        <span>View Orders</span><br>
                        <small>Process customer orders</small>
                    </div>
                </a>
                <a href="#" class="action-btn">
                    <i class="bi bi-bar-chart"></i>
                    <div>
                        <span>Analytics</span>
                        <small>View sales reports</small>
                    </div>
                </a>
            </div>
            
            <!-- 
                 LOW STOCK ALERTS SECTION
                 Shows parts that need restocking-->
            <div class="section-header">
                <h2><i class="bi bi-exclamation-triangle"></i> Low Stock Alerts</h2>
                <a href="#">Manage Inventory <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="table-wrapper">
                <?php if (count($low_stock_parts) > 0): ?>
                    <table>
                        <thead>
                            <tr>
                                <th>Part Name</th>
                                <th>Category</th>
                                <th>Price</th>
                                <th>Stock</th>
                                <th>Status</th>
                                <th>Action</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach($low_stock_parts as $part): ?>
                            <tr>
                                <td>
                                    <strong><?php echo htmlspecialchars($part['part_name']); ?></strong>
                                </td>
                                <td><?php echo htmlspecialchars($part['category'] ?: 'Uncategorized'); ?></td>
                                <td><?php echo number_format($part['price'], 0); ?> FCFA</td>
                                <td>
                                    <?php 
                                    // Determine stock level class based on quantity
                                    $stockClass = 'stock-normal';
                                    $stockText = $part['stock_quantity'] . ' units';
                                    
                                    if ($part['stock_quantity'] == 0) {
                                        $stockClass = 'stock-out';
                                        $stockText = 'OUT OF STOCK';
                                    } elseif ($part['stock_quantity'] < 5) {
                                        $stockClass = 'stock-critical';
                                    } elseif ($part['stock_quantity'] < 10) {
                                        $stockClass = 'stock-low';
                                    }
                                    ?>
                                    <span class="stock-level <?php echo $stockClass; ?>">
                                        <?php echo $stockText; ?>
                                    </span>
                                </td>
                                <td>
                                    <?php if ($part['stock_quantity'] == 0): ?>
                                        <span class="badge badge-danger">Critical</span>
                                    <?php elseif ($part['stock_quantity'] < 5): ?>
                                        <span class="badge badge-warning">Very Low</span>
                                    <?php else: ?>
                                        <span class="badge badge-warning">Low</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <button class="btn-sm btn-primary edit-stock" 
                                            data-part-id="<?php echo $part['part_id']; ?>"
                                            data-part-name="<?php echo htmlspecialchars($part['part_name']); ?>"
                                            data-current-stock="<?php echo $part['stock_quantity']; ?>">
                                        <i class="bi bi-pencil"></i> Edit
                                    </button>
                                    <button class="btn-sm btn-success restock" 
                                            data-part-id="<?php echo $part['part_id']; ?>"
                                            data-part-name="<?php echo htmlspecialchars($part['part_name']); ?>">
                                        <i class="bi bi-plus"></i> Restock
                                    </button>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                <?php else: ?>
                    <!-- Empty state when no low stock items -->
                    <div class="empty-state">
                        <i class="bi bi-check-circle" style="color: var(--success-color);"></i>
                        <p>All parts are well stocked! Great job!</p>
                    </div>
                <?php endif; ?>
            </div>

                   <!-- ========================================
                 PAYMENT METHODS BREAKDOWN - NEW
            ======================================== -->
            <div class="section-header">
                <h2><i class="bi bi-pie-chart"></i> Payment Methods</h2>
                <a href="#">View Report <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(200px, 1fr)); gap: 1rem; margin-bottom: 2rem;">
                <?php
                $method_colors = [
                    'mtn_momo' => '#ffcc00',
                    'orange_money' => '#ff6600',
                    'card' => '#1a73e8',
                    'cash' => '#27ae60'
                ];
                
                $method_names = [
                    'mtn_momo' => 'MTN MoMo',
                    'orange_money' => 'Orange Money',
                    'card' => 'Card',
                    'cash' => 'Cash'
                ];
                
                $total_payment_amount = array_sum(array_column($payment_methods, 'total'));
                
                foreach ($payment_methods as $method): 
                    $percentage = $total_payment_amount > 0 ? round(($method['total'] / $total_payment_amount) * 100) : 0;
                ?>
                <div style="background: white; padding: 1.5rem; border-radius: 10px; box-shadow: var(--shadow);">
                    <div style="display: flex; align-items: center; gap: 1rem; margin-bottom: 1rem;">
                        <div style="width: 40px; height: 40px; background: <?php echo $method_colors[$method['payment_method']] ?? '#ccc'; ?>; border-radius: 8px; display: flex; align-items: center; justify-content: center;">
                            <i class="bi bi-phone" style="color: white;"></i>
                        </div>
                        <div>
                            <h4 style="margin: 0; color: var(--secondary-color);"><?php echo $method_names[$method['payment_method']] ?? $method['payment_method']; ?></h4>
                            <small style="color: var(--text-light);"><?php echo $method['count']; ?> orders</small>
                        </div>
                    </div>
                    <div style="font-size: 1.3rem; font-weight: bold; color: var(--primary-color); margin-bottom: 0.5rem;">
                        <?php echo number_format($method['total'], 0); ?> FCFA
                    </div>
                    <div style="height: 6px; background: #f0f0f0; border-radius: 3px;">
                        <div style="height: 100%; width: <?php echo $percentage; ?>%; background: <?php echo $method_colors[$method['payment_method']] ?? '#e67e22'; ?>; border-radius: 3px;"></div>
                    </div>
                    <div style="margin-top: 0.5rem; font-size: 0.8rem; color: var(--text-light);"><?php echo $percentage; ?>% of sales</div>
                </div>
                <?php endforeach; ?>
                
                <?php if (count($payment_methods) == 0): ?>
                <div style="grid-column: 1 / -1; text-align: center; padding: 2rem; background: white; border-radius: 10px;">
                    <i class="bi bi-credit-card" style="font-size: 3rem; color: var(--border-color);"></i>
                    <p>No payment data yet</p>
                </div>
                <?php endif; ?>
            </div>
            
           <!-- ========================================
                 RECENT ORDERS SECTION - UPDATED
            ======================================== -->
            <div class="section-header">
                <h2><i class="bi bi-clock-history"></i> Recent Orders</h2>
                <a href="#">View All Orders <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="orders-list">
                <?php if (count($recent_orders) > 0): ?>
                    <?php foreach($recent_orders as $order): ?>
                    <div class="order-item" data-order-id="<?php echo $order['order_id']; ?>">
                        <div class="order-info">
                            <h4>
                                Order #<?php echo $order['order_id']; ?> - <?php echo htmlspecialchars($order['customer_name']); ?>
                                <?php if ($order['payment_method']): ?>
                                    <span style="margin-left: 0.5rem; font-size: 0.8rem; padding: 0.2rem 0.5rem; background: #f0f0f0; border-radius: 3px;">
                                        <?php 
                                        $method_icons = [
                                            'mtn_momo' => '📱 MTN',
                                            'orange_money' => '📱 Orange',
                                            'card' => '💳 Card',
                                            'cash' => '💵 Cash'
                                        ];
                                        echo $method_icons[$order['payment_method']] ?? $order['payment_method'];
                                        ?>
                                    </span>
                                <?php endif; ?>
                            </h4>
                            <p>
                                <i class="bi bi-calendar"></i> <?php echo date('d M Y H:i', strtotime($order['order_date'])); ?>
                                <br>
                                <i class="bi bi-cash"></i> <strong><?php echo number_format($order['total_amount'], 0); ?> FCFA</strong>
                            </p>
                        </div>
                        <div>
                            <?php
                            // Determine status class
                            $statusClass = 'order-pending';
                            $statusIcon = 'bi bi-hourglass-split';
                            if ($order['status'] == 'processing') {
                                $statusClass = 'order-processing';
                                $statusIcon = 'bi bi-gear';
                            } elseif ($order['status'] == 'completed') {
                                $statusClass = 'order-completed';
                                $statusIcon = 'bi bi-check-circle';
                            }
                            ?>
                            <span class="order-status <?php echo $statusClass; ?>">
                                <i class="<?php echo $statusIcon; ?>"></i> <?php echo ucfirst($order['status']); ?>
                            </span>
                        </div>
                        <div class="order-actions">
                            <?php if ($order['status'] == 'pending'): ?>
                                <a href="../process-payment.php?order_id=<?php echo $order['order_id']; ?>&amount=<?php echo $order['total_amount']; ?>&method=process" class="btn-sm btn-primary process-order" data-order-id="<?php echo $order['order_id']; ?>">
                                    <i class="bi bi-check"></i> Process
                                </a>
                            <?php elseif ($order['status'] == 'processing'): ?>
                                <a href="#" class="btn-sm btn-success mark-shipped" data-order-id="<?php echo $order['order_id']; ?>">
                                    <i class="bi bi-truck"></i> Mark Shipped
                                </a>
                            <?php elseif ($order['status'] == 'completed'): ?>
                                <span class="btn-sm btn-outline disabled">
                                    <i class="bi bi-check-circle"></i> Completed
                                </span>
                            <?php endif; ?>
                            
                            <button class="btn-sm btn-outline view-order" data-order-id="<?php echo $order['order_id']; ?>">
                                <i class="bi bi-eye"></i> View
                            </button>
                            
                            <?php if ($order['payment_method'] && $order['status'] == 'completed'): ?>
                                <a href="../receipt.php?order_id=<?php echo $order['order_id']; ?>" class="btn-sm btn-outline" target="_blank">
                                    <i class="bi bi-file-text"></i> Receipt
                                </a>
                            <?php endif; ?>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="bi bi-truck"></i>
                        <p>No orders yet. When customers order your parts, they'll appear here.</p>
                    </div>
                <?php endif; ?>
            </div>

                        <!-- ========================================
                 SALES SUMMARY - NEW
            ======================================== -->
            <div style="display: grid; grid-template-columns: repeat(4, 1fr); gap: 1rem; margin: 2rem 0;">
                <div style="background: white; padding: 1rem; border-radius: 8px; text-align: center; box-shadow: var(--shadow);">
                    <div style="font-size: 0.8rem; color: var(--text-light);">Total Orders</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: var(--secondary-color);"><?php echo count($recent_orders) + 5; ?></div>
                </div>
                <div style="background: white; padding: 1rem; border-radius: 8px; text-align: center; box-shadow: var(--shadow);">
                    <div style="font-size: 0.8rem; color: var(--text-light);">Completed</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: var(--success-color);"><?php echo count(array_filter($recent_orders, function($o) { return $o['status'] == 'completed'; })); ?></div>
                </div>
                <div style="background: white; padding: 1rem; border-radius: 8px; text-align: center; box-shadow: var(--shadow);">
                    <div style="font-size: 0.8rem; color: var(--text-light);">Pending</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: var(--warning-color);"><?php echo count(array_filter($recent_orders, function($o) { return $o['status'] == 'pending'; })); ?></div>
                </div>
                <div style="background: white; padding: 1rem; border-radius: 8px; text-align: center; box-shadow: var(--shadow);">
                    <div style="font-size: 0.8rem; color: var(--text-light);">Avg. Value</div>
                    <div style="font-size: 1.5rem; font-weight: bold; color: var(--primary-color);"><?php echo number_format($avg_order_value, 0); ?> FCFA</div>
                </div>
            </div>
            
            <!-- 
                 TOP SELLING PARTS SECTION
                 Shows best performing parts-->
            <?php if (count($top_parts) > 0): ?>
            <div class="section-header">
                <h2><i class="bi bi-star"></i> Top Selling Parts</h2>
                <a href="#">View All <i class="bi bi-arrow-right"></i></a>
            </div>
            
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Part Name</th>
                            <th>Price</th>
                            <th>Total Sold</th>
                            <th>Revenue</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach($top_parts as $part): ?>
                        <tr>
                            <td><?php echo htmlspecialchars($part['part_name']); ?></td>
                            <td><?php echo number_format($part['price'], 0); ?> FCFA</td>
                            <td><?php echo $part['total_sold'] ?: 0; ?> units</td>
                            <td><?php echo number_format(($part['total_sold'] ?? 0) * $part['price'], 0); ?> FCFA</td>
                            <td>
                                <button class="btn-sm btn-outline" data-part-id="<?php echo $part['part_id']; ?>">
                                    <i class="bi bi-eye"></i> View
                                </button>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </div>
            <?php endif; ?>
            
            <!-- 
                 SHOP INFORMATION SECTION
                 Displays vendor's profile details -->
            <div class="shop-info">
                <h3><i class="bi bi-shop"></i> Shop Information</h3>
                <div class="info-grid">
                    <div class="info-item">
                        <strong>Shop Name</strong>
                        <p><?php echo htmlspecialchars($user['shop_name'] ?: 'Not set'); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Location</strong>
                        <p><?php echo htmlspecialchars($user['location_area'] ?: 'Not set'); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Business Phone</strong>
                        <p><?php echo htmlspecialchars($user['business_phone'] ?: $user['phone']); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Member Since</strong>
                        <p><?php echo date('M Y', strtotime($user['created_at'])); ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Total Products</strong>
                        <p><?php echo $total_parts; ?></p>
                    </div>
                    <div class="info-item">
                        <strong>Verification</strong>
                        <p>
                            <?php if ($user['is_verified']): ?>
                                <span style="color: var(--success-color);">✓ Verified</span>
                            <?php else: ?>
                                <span style="color: var(--warning-color);">⏳ Pending</span>
                            <?php endif; ?>
                        </p>
                    </div>
                </div>
                <div style="margin-top: 1.5rem;">
                    <a href="#" class="btn-sm btn-primary">
                        <i class="bi bi-pencil"></i> Edit Profile
                    </a>
                    <a href="#" class="btn-sm btn-outline" style="margin-left: 0.5rem;">
                        <i class="bi bi-plus-circle"></i> Add New Part
                    </a>
                </div>
            </div>
        </main>
    </div>
    
    <!-- JavaScript files -->
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/vendor-dashboard.js"></script>
</body>
</html>