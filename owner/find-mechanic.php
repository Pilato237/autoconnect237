<?php
/**
 * MECHANIC SEARCH PAGE
 * Allows vehicle owners to search and filter mechanics
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

// Get search parameters from URL
$location = isset($_GET['location']) ? sanitize($_GET['location']) : '';
$specialty = isset($_GET['specialty']) ? sanitize($_GET['specialty']) : '';
$rating = isset($_GET['rating']) ? (int)$_GET['rating'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'rating';

// Build the base query
$sql = "SELECT 
            m.*, 
            u.full_name,
            u.phone,
            u.email,
            COALESCE(AVG(t.rating), 0) as avg_rating,
            COUNT(t.testimonial_id) as review_count
        FROM mechanics m
        JOIN users u ON m.user_id = u.user_id
        LEFT JOIN testimonials t ON m.mechanic_id = t.mechanic_id
        WHERE m.is_verified = 1";

$params = [];

// Add location filter
if (!empty($location)) {
    $sql .= " AND (m.location_area LIKE ? OR m.workshop_address LIKE ?)";
    $params[] = "%$location%";
    $params[] = "%$location%";
}

// Add specialty filter
if (!empty($specialty)) {
    $sql .= " AND m.specialization LIKE ?";
    $params[] = "%$specialty%";
}

// Group by mechanic for aggregates
$sql .= " GROUP BY m.mechanic_id";

// Add rating filter (HAVING clause because it uses aggregate)
if ($rating > 0) {
    $sql .= " HAVING avg_rating >= ?";
    $params[] = $rating;
}

// Add sorting
switch ($sort) {
    case 'rating':
        $sql .= " ORDER BY avg_rating DESC";
        break;
    case 'experience':
        $sql .= " ORDER BY m.experience_years DESC";
        break;
    case 'price_low':
        $sql .= " ORDER BY m.hourly_rate ASC";
        break;
    case 'price_high':
        $sql .= " ORDER BY m.hourly_rate DESC";
        break;
    case 'reviews':
        $sql .= " ORDER BY review_count DESC";
        break;
    default:
        $sql .= " ORDER BY avg_rating DESC";
}

// Execute query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$mechanics = $stmt->fetchAll();

// Get unique locations for filter dropdown (optional)
$locations = $pdo->query("SELECT DISTINCT location_area FROM mechanics WHERE is_verified = 1 AND location_area IS NOT NULL ORDER BY location_area")->fetchAll();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Find Mechanics - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/mechanicsearch.css">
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
    <li><a href="/autoconnect/index.php">Home</a></li>
    <li><a href="#about">About</a></li>
    <li><a href="#features">How it Works</a></li>
    <li><a href="#testimonials">Reviews</a></li>
    <li><a href="#contact">Contact</a></li>
    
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
    
    <main class="search-page">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="bi bi-wrench"></i>
                Find a Trusted Mechanic
            </h1>
            <p>Search through verified mechanics in Yaoundé. Filter by location, specialty, or rating to find the perfect match for your vehicle.</p>
        </div>
        
        <!-- Filter Section -->
        <section class="filter-section">
            <form method="GET" action="" id="searchForm" class="filter-form">
                <!-- Location Filter -->
                <div class="filter-group">
                    <label for="location">
                        <i class="bi bi-geo-alt"></i>
                        Location
                    </label>
                    <input type="text" 
                           id="location" 
                           name="location" 
                           value="<?php echo htmlspecialchars($location); ?>"
                           placeholder="e.g., Bastos, Mvan, Nlongkak"
                           data-tooltip="Enter neighborhood or area">
                </div>
                
                <!-- Specialty Filter -->
                <div class="filter-group">
                    <label for="specialty">
                        <i class="bi bi-tools"></i>
                        Specialty
                    </label>
                    <input type="text" 
                           id="specialty" 
                           name="specialty" 
                           value="<?php echo htmlspecialchars($specialty); ?>"
                           placeholder="e.g., Engine, Electrical, AC"
                           data-tooltip="Mechanic's area of expertise">
                </div>
                
                <!-- Rating Filter -->
                <div class="filter-group">
                    <label for="rating">
                        <i class="bi bi-star"></i>
                        Minimum Rating
                    </label>
                    <select id="rating" name="rating">
                        <option value="0">Any Rating</option>
                        <option value="4" <?php echo $rating == 4 ? 'selected' : ''; ?>>4+ Stars</option>
                        <option value="3" <?php echo $rating == 3 ? 'selected' : ''; ?>>3+ Stars</option>
                        <option value="2" <?php echo $rating == 2 ? 'selected' : ''; ?>>2+ Stars</option>
                    </select>
                </div>
                
                <!-- Hidden Sort Field (will be updated by JS) -->
                <input type="hidden" name="sort" id="sortField" value="<?php echo htmlspecialchars($sort); ?>">
                
                <!-- Search Button -->
                <div class="filter-group">
                    <button type="submit">
                        <i class="bi bi-search"></i>
                        Search Mechanics
                    </button>
                </div>
            </form>
        </section>
        
        <!-- Results Header -->
        <div class="results-header">
            <div class="results-count">
                <strong><?php echo count($mechanics); ?></strong> 
                mechanic<?php echo count($mechanics) != 1 ? 's' : ''; ?> found
            </div>
            
            <div class="sort-section">
                <select id="sort" name="sort" class="sort-dropdown" form="searchForm">
                    <option value="rating" <?php echo $sort == 'rating' ? 'selected' : ''; ?>>Sort by: Top Rated</option>
                    <option value="reviews" <?php echo $sort == 'reviews' ? 'selected' : ''; ?>>Sort by: Most Reviews</option>
                    <option value="experience" <?php echo $sort == 'experience' ? 'selected' : ''; ?>>Sort by: Most Experienced</option>
                    <option value="price_low" <?php echo $sort == 'price_low' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_high" <?php echo $sort == 'price_high' ? 'selected' : ''; ?>>Price: High to Low</option>
                </select>
            </div>
        </div>
        
        <!-- Mechanics Grid -->
        <?php if (count($mechanics) > 0): ?>
        <div class="mechanics-grid">
            <?php foreach($mechanics as $mechanic): ?>
            <article class="mechanic-card">
                <!-- Card Header -->
                <div class="card-header">
                    <h2 class="shop-name"><?php echo htmlspecialchars($mechanic['shop_name']); ?></h2>
                    <p class="specialty">
                        <i class="bi bi-gear"></i>
                        <?php echo htmlspecialchars($mechanic['specialization']); ?>
                    </p>
                    <?php if($mechanic['is_verified']): ?>
                    <span class="verified-badge">
                        <i class="bi bi-patch-check-fill"></i>
                        Verified
                    </span>
                    <?php endif; ?>
                </div>
                
                <!-- Card Body -->
                <div class="card-body">
                    <div class="details-grid">
                        <div class="detail-item">
                            <i class="bi bi-geo-alt"></i>
                            <span><?php echo htmlspecialchars($mechanic['location_area'] ?: 'Location not specified'); ?></span>
                        </div>
                        <div class="detail-item">
                            <i class="bi bi-briefcase"></i>
                            <span><?php echo $mechanic['experience_years']; ?> years exp.</span>
                        </div>
                        <div class="detail-item">
                            <i class="bi bi-cash"></i>
                            <span><?php echo number_format($mechanic['hourly_rate'], 0); ?> FCFA/hr</span>
                        </div>
                        <div class="detail-item">
                            <i class="bi bi-telephone"></i>
                            <span><?php echo htmlspecialchars($mechanic['phone']); ?></span>
                        </div>
                    </div>
                    
                    <!-- Rating Section -->
                    <div class="rating-section">
                        <div class="stars">
                            <?php 
                            $avg_rating = round($mechanic['avg_rating'] * 2) / 2; // Round to nearest 0.5
                            for($i = 1; $i <= 5; $i++): 
                                if($i <= $avg_rating):
                            ?>
                                <i class="bi bi-star-fill"></i>
                            <?php elseif($i - 0.5 <= $avg_rating): ?>
                                <i class="bi bi-star-half"></i>
                            <?php else: ?>
                                <i class="bi bi-star"></i>
                            <?php endif; endfor; ?>
                        </div>
                        <div class="review-count">
                            <strong><?php echo $mechanic['review_count']; ?></strong> 
                            review<?php echo $mechanic['review_count'] != 1 ? 's' : ''; ?>
                        </div>
                    </div>
                </div>
                
                <!-- Card Footer -->
                <div class="card-footer">
                    <a href="mechanic-profile.php?id=<?php echo $mechanic['mechanic_id']; ?>" class="btn-view">
                        <i class="bi bi-person"></i>
                        View Profile
                    </a>
                    <a href="book-mechanic.php?id=<?php echo $mechanic['mechanic_id']; ?>" class="btn-book">
                        <i class="bi bi-calendar-check"></i>
                        Book Now
                    </a>
                </div>
            </article>
            <?php endforeach; ?>
        </div>
        <?php else: ?>
        <!-- No Results State -->
        <div class="no-results">
            <i class="bi bi-search"></i>
            <h3>No Mechanics Found</h3>
            <p>We couldn't find any mechanics matching your criteria. Try adjusting your filters or browse all mechanics.</p>
            <a href="find-mechanics.php" class="clear-btn">
                <i class="bi bi-x-circle"></i>
                Clear All Filters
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
    <script src="../assets/js/mechanicsearch.js"></script>
</body>
</html>