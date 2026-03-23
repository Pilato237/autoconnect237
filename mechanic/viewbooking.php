<?php
/**
 * MECHANIC VIEW BOOKINGS PAGE
 * Shows all bookings for the logged-in mechanic with AJAX support
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in and is a mechanic
if (!isLoggedIn() || $_SESSION['user_type'] != 'mechanic') {
    redirect('../login.php');
}

// Get mechanic ID
$stmt = $pdo->prepare("SELECT mechanic_id FROM mechanics WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$mechanic = $stmt->fetch();

if (!$mechanic) {
    $_SESSION['error'] = "Mechanic profile not found";
    redirect('dashboard.php');
}

$mechanic_id = $mechanic['mechanic_id'];

// ============================================
// AJAX HANDLER - Update booking status
// ============================================
if (isset($_POST['action']) && $_POST['action'] === 'update_status') {
    header('Content-Type: application/json');
    
    $booking_id = isset($_POST['booking_id']) ? (int)$_POST['booking_id'] : 0;
    $status = isset($_POST['status']) ? $_POST['status'] : '';
    
    // Validate status
    $allowed_status = ['pending', 'confirmed', 'in-progress', 'completed', 'cancelled'];
    if (!in_array($status, $allowed_status)) {
        echo json_encode(['success' => false, 'message' => 'Invalid status']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("
            UPDATE bookings 
            SET status = ? 
            WHERE booking_id = ? AND mechanic_id = ?
        ");
        $stmt->execute([$status, $booking_id, $mechanic_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Booking updated successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Booking not found']);
        }
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
    exit;
}

// ============================================
// REGULAR PAGE LOAD - Get all bookings
// ============================================
$stmt = $pdo->prepare("
    SELECT 
        b.*,
        u.full_name,
        u.phone,
        u.email
    FROM bookings b
    JOIN users u ON b.customer_id = u.user_id
    WHERE b.mechanic_id = ?
    ORDER BY 
        CASE b.status
            WHEN 'pending' THEN 1
            WHEN 'confirmed' THEN 2
            WHEN 'in-progress' THEN 3
            WHEN 'completed' THEN 4
            WHEN 'cancelled' THEN 5
        END,
        b.booking_date ASC,
        b.booking_time ASC
");
$stmt->execute([$mechanic_id]);
$bookings = $stmt->fetchAll();

// Count by status
$counts = [
    'pending' => 0,
    'confirmed' => 0,
    'in-progress' => 0,
    'completed' => 0,
    'cancelled' => 0
];

foreach ($bookings as $b) {
    $counts[$b['status']] = ($counts[$b['status']] ?? 0) + 1;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Bookings - Mechanic Dashboard</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/mechanicbookings.css">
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
                My Appointments
            </h1>
            <div class="header-actions">
                <button class="btn-refresh" id="refreshBtn">
                    <i class="bi bi-arrow-repeat"></i>
                    Refresh
                </button>
            </div>
        </div>
        
        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <button class="filter-tab active" data-filter="all">
                <i class="bi bi-grid"></i>
                All
                <span class="badge"><?php echo count($bookings); ?></span>
            </button>
            <button class="filter-tab" data-filter="pending">
                <i class="bi bi-clock-history"></i>
                Pending
                <span class="badge"><?php echo $counts['pending']; ?></span>
            </button>
            <button class="filter-tab" data-filter="confirmed">
                <i class="bi bi-check-circle"></i>
                Confirmed
                <span class="badge"><?php echo $counts['confirmed']; ?></span>
            </button>
            <button class="filter-tab" data-filter="in-progress">
                <i class="bi bi-gear"></i>
                In Progress
                <span class="badge"><?php echo $counts['in-progress']; ?></span>
            </button>
            <button class="filter-tab" data-filter="completed">
                <i class="bi bi-check2-circle"></i>
                Completed
                <span class="badge"><?php echo $counts['completed']; ?></span>
            </button>
            <button class="filter-tab" data-filter="cancelled">
                <i class="bi bi-x-circle"></i>
                Cancelled
                <span class="badge"><?php echo $counts['cancelled']; ?></span>
            </button>
        </div>
        
        <!-- Bookings Grid -->
        <?php if (count($bookings) > 0): ?>
        <div class="bookings-grid" id="bookingsGrid">
            <?php foreach ($bookings as $booking): ?>
            <div class="booking-card <?php echo $booking['status']; ?>" data-booking-id="<?php echo $booking['booking_id']; ?>" id="booking-<?php echo $booking['booking_id']; ?>">
                <!-- Card Header -->
                <div class="card-header">
                    <div class="customer-info">
                        <div class="customer-avatar">
                            <i class="bi bi-person-circle"></i>
                        </div>
                        <div>
                            <div class="customer-name"><?php echo htmlspecialchars($booking['full_name']); ?></div>
                            <div class="customer-phone">
                                <i class="bi bi-telephone"></i>
                                <?php echo htmlspecialchars($booking['phone']); ?>
                            </div>
                        </div>
                    </div>
                    <div class="booking-id">#<?php echo $booking['booking_id']; ?></div>
                </div>
                
                <!-- Card Body -->
                <div class="card-body">
                    <div class="booking-datetime">
                        <div class="datetime-item">
                            <i class="bi bi-calendar"></i>
                            <?php echo date('d M Y', strtotime($booking['booking_date'])); ?>
                        </div>
                        <div class="datetime-item">
                            <i class="bi bi-clock"></i>
                            <?php echo date('H:i', strtotime($booking['booking_time'])); ?>
                        </div>
                    </div>
                    
                    <div class="vehicle-info">
                        <div class="vehicle-make">
                            <?php echo htmlspecialchars($booking['vehicle_make']); ?>
                        </div>
                        <div class="vehicle-model">
                            <i class="bi bi-car-front"></i>
                            <?php echo htmlspecialchars($booking['vehicle_model']); ?>
                            <?php if ($booking['vehicle_year']): ?>
                                (<?php echo $booking['vehicle_year']; ?>)
                            <?php endif; ?>
                        </div>
                    </div>
                    
                    <?php if (!empty($booking['issue_description'])): ?>
                    <div class="issue-description">
                        <i class="bi bi-chat-quote"></i>
                        <?php echo nl2br(htmlspecialchars($booking['issue_description'])); ?>
                    </div>
                    <?php endif; ?>
                    
                    <div style="margin-top: 0.5rem;">
                        <span class="status-badge status-<?php echo $booking['status']; ?>" id="status-<?php echo $booking['booking_id']; ?>">
                            <?php echo ucfirst(str_replace('-', ' ', $booking['status'])); ?>
                        </span>
                    </div>
                </div>
                
                <!-- Card Footer - Actions based on status -->
                <div class="card-footer" id="actions-<?php echo $booking['booking_id']; ?>">
                    <?php if ($booking['status'] == 'pending'): ?>
                        <button class="btn-action btn-accept" data-booking-id="<?php echo $booking['booking_id']; ?>">
                            <i class="bi bi-check-lg"></i>
                            Accept
                        </button>
                        <button class="btn-action btn-decline" data-booking-id="<?php echo $booking['booking_id']; ?>">
                            <i class="bi bi-x-lg"></i>
                            Decline
                        </button>
                        <button class="btn-action btn-contact" data-phone="<?php echo $booking['phone']; ?>">
                            <i class="bi bi-telephone"></i>
                            Contact
                        </button>
                        
                    <?php elseif ($booking['status'] == 'confirmed'): ?>
                        <button class="btn-action btn-start" data-booking-id="<?php echo $booking['booking_id']; ?>">
                            <i class="bi bi-play-circle"></i>
                            Start Service
                        </button>
                        <button class="btn-action btn-contact" data-phone="<?php echo $booking['phone']; ?>">
                            <i class="bi bi-telephone"></i>
                            Contact
                        </button>
                        
                    <?php elseif ($booking['status'] == 'in-progress'): ?>
                        <button class="btn-action btn-complete" data-booking-id="<?php echo $booking['booking_id']; ?>">
                            <i class="bi bi-check2-circle"></i>
                            Complete
                        </button>
                        <button class="btn-action btn-contact" data-phone="<?php echo $booking['phone']; ?>">
                            <i class="bi bi-telephone"></i>
                            Contact
                        </button>
                        
                    <?php elseif ($booking['status'] == 'completed'): ?>
                        <button class="btn-action btn-view" onclick="alert('View details coming soon')">
                            <i class="bi bi-eye"></i>
                            View Details
                        </button>
                        
                    <?php elseif ($booking['status'] == 'cancelled'): ?>
                        <button class="btn-action btn-view" onclick="alert('Booking cancelled')">
                            <i class="bi bi-info-circle"></i>
                            Details
                        </button>
                    <?php endif; ?>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <i class="bi bi-calendar-x"></i>
            <h3>No Bookings Yet</h3>
            <p>When customers book your services, they will appear here.</p>
            <a href="dashboard.php" class="btn-action btn-accept" style="display: inline-block; padding: 0.75rem 2rem;">
                <i class="bi bi-speedometer2"></i>
                Back to Dashboard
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
    <script src="../assets/js/mechanic-bookings.js"></script>
</body>
</html>