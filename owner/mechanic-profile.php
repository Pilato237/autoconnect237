<?php
/**
 * MECHANIC PROFILE PAGE
 * Displays detailed information about a specific mechanic
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// Get mechanic ID from URL
$mechanic_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

// DEBUG - Remove after testing
echo "<!-- DEBUG: Mechanic ID from URL = " . $mechanic_id . " -->";

if ($mechanic_id === 0) {
    header('Location: find-mechanics.php');
    exit;
}

// Fetch mechanic details
$stmt = $pdo->prepare("
    SELECT 
        m.*,
        u.full_name,
        u.phone,
        u.email,
        u.created_at as member_since,
        COALESCE(AVG(t.rating), 0) as avg_rating,
        COUNT(t.testimonial_id) as review_count
    FROM mechanics m
    JOIN users u ON m.user_id = u.user_id
    LEFT JOIN testimonials t ON m.mechanic_id = t.mechanic_id
    WHERE m.mechanic_id = ?
    GROUP BY m.mechanic_id
");
$stmt->execute([$mechanic_id]);
$mechanic = $stmt->fetch();

if (!$mechanic) {
    header('Location: find-mechanics.php');
    exit;
}

// Fetch recent reviews for this mechanic
$stmt = $pdo->prepare("
    SELECT 
        t.*,
        u.full_name as reviewer_name
    FROM testimonials t
    JOIN users u ON t.user_id = u.user_id
    WHERE t.mechanic_id = ?
    ORDER BY t.created_at DESC
    LIMIT 5
");
$stmt->execute([$mechanic_id]);
$reviews = $stmt->fetchAll();

// Calculate rating distribution
$stmt = $pdo->prepare("
    SELECT rating, COUNT(*) as count
    FROM testimonials
    WHERE mechanic_id = ?
    GROUP BY rating
    ORDER BY rating DESC
");
$stmt->execute([$mechanic_id]);
$rating_distribution = $stmt->fetchAll();

// Sample services (would come from database in real app)
$services = [
    ['name' => 'Engine Diagnostic', 'price' => 5000],
    ['name' => 'Oil Change', 'price' => 3000],
    ['name' => 'Brake Pad Replacement', 'price' => 15000],
    ['name' => 'AC Service', 'price' => 10000],
    ['name' => 'Electrical Repair', 'price' => 8000]
];

// Working hours (sample)
$working_hours = [
    'Monday' => '8:00 AM - 6:00 PM',
    'Tuesday' => '8:00 AM - 6:00 PM',
    'Wednesday' => '8:00 AM - 6:00 PM',
    'Thursday' => '8:00 AM - 6:00 PM',
    'Friday' => '8:00 AM - 6:00 PM',
    'Saturday' => '9:00 AM - 4:00 PM',
    'Sunday' => 'Closed'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($mechanic['shop_name']); ?> - Mechanic Profile</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/mechanic-profile.css">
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
    
    <main class="profile-container">
        <!-- Back Navigation -->
        <div class="back-nav">
            <a href="find-mechanic.php" class="back-link">
                <i class="bi bi-arrow-left"></i>
                Back to Search Results
            </a>
        </div>
        
        <!-- Profile Header -->
        <div class="profile-header">
            <div class="mechanic-info">
                <div class="mechanic-avatar">
                    <i class="bi bi-person-circle"></i>
                </div>
                <div class="mechanic-details">
                    <h1><?php echo htmlspecialchars($mechanic['shop_name']); ?></h1>
                    <div class="shop-name"><?php echo htmlspecialchars($mechanic['specialization']); ?></div>
                    <?php if($mechanic['is_verified']): ?>
                        <div class="verified-badge">
                            <i class="bi bi-patch-check-fill"></i>
                            Verified Mechanic
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="rating-large">
                <div class="stars-large">
                    <?php 
                    $avg_rating = round($mechanic['avg_rating']);
                    for($i = 1; $i <= 5; $i++): 
                        if($i <= $avg_rating):
                    ?>
                        <i class="bi bi-star-fill"></i>
                    <?php else: ?>
                        <i class="bi bi-star"></i>
                    <?php endif; endfor; ?>
                </div>
                <div class="rating-number"><?php echo number_format($mechanic['avg_rating'], 1); ?></div>
                <div class="review-count">(<?php echo $mechanic['review_count']; ?> reviews)</div>
            </div>
            
            <div class="quick-actions">
                <a href="book-mechanic.php?id=<?php echo $mechanic['mechanic_id']; ?>" 
                   class="btn-book-now" 
                   id="bookNowBtn"
                   data-mechanic-id="<?php echo $mechanic['mechanic_id']; ?>"
                   data-shop-name="<?php echo htmlspecialchars($mechanic['shop_name']); ?>">
                    <i class="bi bi-calendar-check"></i>
                    Book Now
                </a>
                <a href="#" class="btn-contact" 
                   id="contactBtn"
                   data-phone="<?php echo htmlspecialchars($mechanic['phone']); ?>">
                    <i class="bi bi-telephone"></i>
                    Contact
                </a>
            </div>
        </div>
        
        <!-- Profile Grid -->
        <div class="profile-grid">
            <!-- Left Column - Main Info -->
            <div class="main-column">
                <!-- About & Info Card -->
                <div class="info-card">
                    <h2 class="card-title">
                        <i class="bi bi-info-circle"></i>
                        About & Contact Information
                    </h2>
                    
                    <div class="info-grid">
                        <div class="info-item">
                            <span class="info-label">
                                <i class="bi bi-person"></i>
                                Owner
                            </span>
                            <span class="info-value"><?php echo htmlspecialchars($mechanic['full_name']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">
                                <i class="bi bi-telephone"></i>
                                Phone
                            </span>
                            <span class="info-value"><?php echo htmlspecialchars($mechanic['phone']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">
                                <i class="bi bi-envelope"></i>
                                Email
                            </span>
                            <span class="info-value"><?php echo htmlspecialchars($mechanic['email']); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">
                                <i class="bi bi-geo-alt"></i>
                                Location
                            </span>
                            <span class="info-value"><?php echo htmlspecialchars($mechanic['location_area'] ?: 'Not specified'); ?></span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">
                                <i class="bi bi-briefcase"></i>
                                Experience
                            </span>
                            <span class="info-value"><?php echo $mechanic['experience_years']; ?> years</span>
                        </div>
                        
                        <div class="info-item">
                            <span class="info-label">
                                <i class="bi bi-cash"></i>
                                Hourly Rate
                            </span>
                            <span class="info-value price"><?php echo number_format($mechanic['hourly_rate'], 0); ?> FCFA</span>
                        </div>
                    </div>
                    
                    <?php if(!empty($mechanic['profile_description'])): ?>
                        <div class="description">
                            <h3 style="margin-bottom: 0.5rem;">About</h3>
                            <p><?php echo nl2br(htmlspecialchars($mechanic['profile_description'])); ?></p>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Services Card -->
                <div class="info-card">
                    <h2 class="card-title">
                        <i class="bi bi-tools"></i>
                        Common Services & Prices
                    </h2>
                    
                    <ul class="services-list">
                        <?php foreach($services as $service): ?>
                        <li class="service-item">
                            <span class="service-name"><?php echo $service['name']; ?></span>
                            <span class="service-price"><?php echo number_format($service['price'], 0); ?> FCFA</span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                    <p style="color: var(--text-light); font-size: 0.9rem; margin-top: 1rem;">
                        *Prices may vary based on vehicle model and specific requirements
                    </p>
                </div>
            </div>
            
            <!-- Right Column - Sidebar -->
            <div class="sidebar-column">
                <!-- Availability Card -->
                <div class="sidebar-card">
                    <h2 class="card-title">
                        <i class="bi bi-clock"></i>
                        Availability
                    </h2>
                    
                    <div class="availability-status">
                        <span class="status-dot available"></span>
                        <span class="status-text">Available Today</span>
                    </div>
                    
                    <h3 style="font-size: 1rem; margin: 1rem 0 0.5rem;">Working Hours</h3>
                    <ul class="hours-list">
                        <?php foreach($working_hours as $day => $hours): ?>
                        <li class="hours-item">
                            <span class="hours-day"><?php echo $day; ?></span>
                            <span class="hours-time"><?php echo $hours; ?></span>
                        </li>
                        <?php endforeach; ?>
                    </ul>
                </div>
                
                <!-- Quick Stats Card -->
                <div class="sidebar-card">
                    <h2 class="card-title">
                        <i class="bi bi-bar-chart"></i>
                        Quick Stats
                    </h2>
                    
                    <div style="display: flex; flex-direction: column; gap: 0.8rem;">
                        <div style="display: flex; justify-content: space-between;">
                            <span>Member Since</span>
                            <strong><?php echo date('M Y', strtotime($mechanic['member_since'])); ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Total Reviews</span>
                            <strong><?php echo $mechanic['review_count']; ?></strong>
                        </div>
                        <div style="display: flex; justify-content: space-between;">
                            <span>Jobs Completed</span>
                            <strong><?php echo $mechanic['completed_jobs'] ?? 0; ?></strong>
                        </div>
                    </div>
                </div>
            </div>
        </div>
        
        <!-- Reviews Section -->
        <div class="reviews-section">
            <div class="reviews-header">
                <h2 class="reviews-title">
                    <i class="bi bi-star"></i>
                    Customer Reviews
                </h2>
                <a href="#" class="write-review-btn" id="writeReviewBtn">
                    <i class="bi bi-pencil"></i>
                    Write a Review
                </a>
            </div>
            
            <?php if(count($reviews) > 0): ?>
                <?php foreach($reviews as $review): ?>
                <div class="review-card">
                    <div class="review-header">
                        <div class="reviewer-info">
                            <div class="reviewer-avatar">
                                <i class="bi bi-person-circle"></i>
                            </div>
                            <div>
                                <div class="reviewer-name"><?php echo htmlspecialchars($review['reviewer_name']); ?></div>
                                <div class="review-date"><?php echo date('d M Y', strtotime($review['created_at'])); ?></div>
                            </div>
                        </div>
                        <div class="review-rating">
                            <?php for($i = 1; $i <= 5; $i++): ?>
                                <?php if($i <= $review['rating']): ?>
                                    <i class="bi bi-star-fill"></i>
                                <?php else: ?>
                                    <i class="bi bi-star"></i>
                                <?php endif; ?>
                            <?php endfor; ?>
                        </div>
                    </div>
                    <div class="review-content">
                        <?php echo nl2br(htmlspecialchars($review['comment'])); ?>
                    </div>
                </div>
                <?php endforeach; ?>
            <?php else: ?>
                <div style="text-align: center; padding: 2rem;">
                    <i class="bi bi-star" style="font-size: 3rem; color: var(--border-color);"></i>
                    <p style="margin-top: 1rem;">No reviews yet. Be the first to review!</p>
                </div>
            <?php endif; ?>
        </div>
        
        <!-- Map Section (Simulated) -->
        <div class="map-section">
            <h2 class="card-title">
                <i class="bi bi-geo-alt"></i>
                Location
            </h2>
            <div class="map-placeholder">
                <i class="bi bi-map"></i>
                <p>Map showing <?php echo htmlspecialchars($mechanic['location_area'] ?: 'mechanic location'); ?></p>
                <small style="color: var(--text-light);">(Google Maps integration coming soon)</small>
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

    

    <!-- Pass PHP variables to JavaScript -->
<script>
    const isLoggedIn = <?php echo isset($_SESSION['user_id']) ? 'true' : 'false'; ?>;
    const mechanicId = <?php echo $mechanic_id; ?>;
    const userId = <?php echo isset($_SESSION['user_id']) ? $_SESSION['user_id'] : 'null'; ?>;
</script>

    <!-- JavaScript -->
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/mechanic-profile.js"></script>
</body>
</html>