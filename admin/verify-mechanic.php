<?php
/**
 * ADMIN VERIFICATION PAGE
 * Admin reviews and verifies mechanics
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// ========================================
// SECURITY CHECK - Only admins can access
// ========================================
if (!isLoggedIn() || $_SESSION['user_type'] != 'admin') {
    redirect('../login.php');
}

// ========================================
// HANDLE VERIFICATION ACTION
// ========================================
if (isset($_GET['verify']) && isset($_GET['id'])) {
    $mechanic_id = (int)$_GET['id'];
    
    $stmt = $pdo->prepare("UPDATE mechanics SET is_verified = 1 WHERE mechanic_id = ?");
    if ($stmt->execute([$mechanic_id])) {
        $_SESSION['success'] = 'Mechanic verified successfully';
    } else {
        $_SESSION['error'] = 'Failed to verify mechanic';
    }
    redirect('verify-mechanics.php');
}

// ========================================
// HANDLE REJECT ACTION
// ========================================
if (isset($_GET['reject']) && isset($_GET['id'])) {
    $mechanic_id = (int)$_GET['id'];
    $reason = isset($_GET['reason']) ? sanitize($_GET['reason']) : 'No reason provided';
    
    // Start transaction
    $pdo->beginTransaction();
    
    try {
        // Get user_id before deleting
        $stmt = $pdo->prepare("SELECT user_id FROM mechanics WHERE mechanic_id = ?");
        $stmt->execute([$mechanic_id]);
        $user_id = $stmt->fetchColumn();
        
        // Delete mechanic profile
        $stmt = $pdo->prepare("DELETE FROM mechanics WHERE mechanic_id = ?");
        $stmt->execute([$mechanic_id]);
        
        // Optional: Update user to regular owner or delete
        // $stmt = $pdo->prepare("UPDATE users SET user_type = 'owner' WHERE user_id = ?");
        // $stmt->execute([$user_id]);
        
        // Or delete the user entirely
        $stmt = $pdo->prepare("DELETE FROM users WHERE user_id = ?");
        $stmt->execute([$user_id]);
        
        $pdo->commit();
        
        // Log rejection (in a real app, you might email the user)
        $_SESSION['success'] = 'Mechanic application rejected';
        
    } catch (Exception $e) {
        $pdo->rollBack();
        $_SESSION['error'] = 'Failed to reject application: ' . $e->getMessage();
    }
    
    redirect('verify-mechanics.php');
}

// ========================================
// GET STATISTICS
// ========================================
// Total pending mechanics
$stmt = $pdo->query("SELECT COUNT(*) FROM mechanics WHERE is_verified = 0");
$pending_count = $stmt->fetchColumn();

// Total verified mechanics
$stmt = $pdo->query("SELECT COUNT(*) FROM mechanics WHERE is_verified = 1");
$verified_count = $stmt->fetchColumn();

// Pending this week
$stmt = $pdo->query("
    SELECT COUNT(*) FROM mechanics m
    JOIN users u ON m.user_id = u.user_id
    WHERE m.is_verified = 0 AND u.created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
");
$pending_week = $stmt->fetchColumn();

// ========================================
// GET PENDING MECHANICS
// ========================================
$stmt = $pdo->prepare("
    SELECT 
        m.*,
        u.full_name,
        u.email,
        u.phone,
        u.created_at as registered_date
    FROM mechanics m
    JOIN users u ON m.user_id = u.user_id
    WHERE m.is_verified = 0
    ORDER BY u.created_at DESC
");
$stmt->execute();
$mechanics = $stmt->fetchAll();

// Count by type (for filter tabs)
$mechanic_count = count($mechanics);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Verify Mechanics - Admin Dashboard</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/admin-verify.css">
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
    
    <main class="verify-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="bi bi-patch-check"></i>
                Verify Mechanics
            </h1>
            <div class="header-actions">
                <button class="btn-refresh" id="refreshBtn">
                    <i class="bi bi-arrow-repeat"></i>
                    Refresh
                </button>
            </div>
        </div>
        
        <!-- Stats Cards -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-clock-history"></i>
                </div>
                <div class="stat-info">
                    <h3>Pending Verification</h3>
                    <div class="stat-number"><?php echo $pending_count; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-check-circle"></i>
                </div>
                <div class="stat-info">
                    <h3>Verified Mechanics</h3>
                    <div class="stat-number"><?php echo $verified_count; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-calendar-week"></i>
                </div>
                <div class="stat-info">
                    <h3>New This Week</h3>
                    <div class="stat-number"><?php echo $pending_week; ?></div>
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon">
                    <i class="bi bi-people"></i>
                </div>
                <div class="stat-info">
                    <h3>Total Applications</h3>
                    <div class="stat-number"><?php echo $pending_count + $verified_count; ?></div>
                </div>
            </div>
        </div>
        
        <!-- Success/Error Messages -->
        <?php if (isset($_SESSION['success'])): ?>
            <div style="background: #d4edda; color: #155724; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="bi bi-check-circle-fill"></i>
                <?php 
                echo $_SESSION['success'];
                unset($_SESSION['success']);
                ?>
            </div>
        <?php endif; ?>
        
        <?php if (isset($_SESSION['error'])): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem; display: flex; align-items: center; gap: 0.5rem;">
                <i class="bi bi-exclamation-triangle-fill"></i>
                <?php 
                echo $_SESSION['error'];
                unset($_SESSION['error']);
                ?>
            </div>
        <?php endif; ?>
        
        <!-- Filter Tabs -->
        <div class="filter-tabs">
            <button class="filter-tab active" data-filter="all">
                <i class="bi bi-grid"></i>
                All Pending
                <span class="badge"><?php echo $mechanic_count; ?></span>
            </button>
            <button class="filter-tab" data-filter="mechanic">
                <i class="bi bi-wrench"></i>
                Mechanics
                <span class="badge"><?php echo $mechanic_count; ?></span>
            </button>
            <button class="filter-tab" data-filter="vendor">
                <i class="bi bi-shop"></i>
                Vendors
                <span class="badge">0</span>
            </button>
        </div>
        
        <!-- Verification Cards Grid -->
        <?php if (count($mechanics) > 0): ?>
        <div class="verification-grid">
            <?php foreach ($mechanics as $mechanic): ?>
            <div class="verification-card" data-type="mechanic" data-id="<?php echo $mechanic['mechanic_id']; ?>">
                <!-- Card Header -->
                <div class="card-header">
                    <div class="shop-name"><?php echo htmlspecialchars($mechanic['shop_name']); ?></div>
                    <div class="owner-name">
                        <i class="bi bi-person-circle"></i>
                        <?php echo htmlspecialchars($mechanic['full_name']); ?>
                    </div>
                    <div class="pending-badge">
                        <i class="bi bi-clock-history"></i>
                        Pending
                    </div>
                </div>
                
                <!-- Card Body -->
                <div class="card-body">
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-envelope"></i></div>
                        <div class="info-label">Email</div>
                        <div class="info-value"><?php echo htmlspecialchars($mechanic['email']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-telephone"></i></div>
                        <div class="info-label">Phone</div>
                        <div class="info-value"><?php echo htmlspecialchars($mechanic['phone']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-tools"></i></div>
                        <div class="info-label">Specialty</div>
                        <div class="info-value"><?php echo htmlspecialchars($mechanic['specialization']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-geo-alt"></i></div>
                        <div class="info-label">Location</div>
                        <div class="info-value"><?php echo htmlspecialchars($mechanic['location_area']); ?></div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-cash"></i></div>
                        <div class="info-label">Hourly Rate</div>
                        <div class="info-value price"><?php echo number_format($mechanic['hourly_rate'], 0); ?> FCFA</div>
                    </div>
                    
                    <div class="info-row">
                        <div class="info-icon"><i class="bi bi-calendar"></i></div>
                        <div class="info-label">Registered</div>
                        <div class="info-value"><?php echo date('d M Y', strtotime($mechanic['registered_date'])); ?></div>
                    </div>
                    
                    <?php if (!empty($mechanic['profile_description'])): ?>
                    <div class="description-box">
                        <i class="bi bi-quote"></i>
                        <?php echo nl2br(htmlspecialchars(substr($mechanic['profile_description'], 0, 100))); ?>
                        <?php if (strlen($mechanic['profile_description']) > 100): ?>...<?php endif; ?>
                    </div>
                    <?php endif; ?>
                    
                    <!-- Document Preview (simulated) -->
                    <div class="document-preview">
                        <i class="bi bi-file-earmark-pdf"></i>
                        <div class="doc-info">
                            <div class="doc-name">business_license.pdf</div>
                            <div class="doc-size">245 KB</div>
                        </div>
                        <a href="#" class="btn-view" onclick="alert('Document preview coming soon!')">View</a>
                    </div>
                </div>
                
                <!-- Card Footer -->
                <div class="card-footer">
                    <button class="btn-action btn-verify" 
                            data-id="<?php echo $mechanic['mechanic_id']; ?>"
                            data-name="<?php echo htmlspecialchars($mechanic['shop_name']); ?>">
                        <i class="bi bi-check-circle"></i>
                        Verify
                    </button>
                    <button class="btn-action btn-reject" 
                            data-id="<?php echo $mechanic['mechanic_id']; ?>"
                            data-name="<?php echo htmlspecialchars($mechanic['shop_name']); ?>">
                        <i class="bi bi-x-circle"></i>
                        Reject
                    </button>
                    <button class="btn-action btn-view" data-id="<?php echo $mechanic['mechanic_id']; ?>">
                        <i class="bi bi-eye"></i>
                        Details
                    </button>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <!-- Empty State -->
        <div class="empty-state">
            <i class="bi bi-check-circle"></i>
            <h3>All Caught Up!</h3>
            <p>No pending verification requests at the moment.</p>
            <a href="dashboard.php" class="btn-action btn-verify" style="display: inline-block; padding: 0.75rem 2rem;">
                <i class="bi bi-speedometer2"></i>
                Back to Dashboard
            </a>
        </div>
        <?php endif; ?>
    </main>
    
    <!-- Reject Modal -->
    <div class="modal" id="rejectModal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>
                    <i class="bi bi-exclamation-triangle"></i>
                    Reject Application
                </h3>
                <button class="modal-close">&times;</button>
            </div>
            <div class="modal-body">
                <p>You are about to reject <strong id="rejectMechanicName"></strong>'s application.</p>
                <p style="margin-top: 1rem;">Please provide a reason for rejection:</p>
                <textarea id="rejectReason" rows="4" style="width: 100%; padding: 0.75rem; border: 2px solid var(--border-color); border-radius: 8px; margin-top: 0.5rem;" placeholder="e.g., Incomplete information, invalid documents..."></textarea>
            </div>
            <div class="modal-footer">
                <button class="btn-action btn-view" id="cancelReject">Cancel</button>
                <button class="btn-action btn-reject" id="confirmReject">Reject Application</button>
            </div>
        </div>
    </div>
    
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
    <script src="../assets/js/admin-verify.js"></script>
</body>
</html>