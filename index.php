<?php
// Include database connection and functions
require_once 'includes/config.php';
require_once 'includes/functions.php';

// Fetch testimonials from database
$stmt = $pdo->query("SELECT t.*, u.full_name FROM testimonials t JOIN users u ON t.user_id = u.user_id ORDER BY t.created_at DESC LIMIT 3");
$testimonials = $stmt->fetchAll();

// Get stats for about section
$mechanics_count = $pdo->query("SELECT COUNT(*) FROM users WHERE user_type = 'mechanic' AND is_active = 1")->fetchColumn();
$users_count = $pdo->query("SELECT COUNT(*) FROM users WHERE is_active = 1")->fetchColumn();
$reviews_count = $pdo->query("SELECT COUNT(*) FROM testimonials")->fetchColumn();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoConnect237 - Find Trusted Mechanics in Yaoundé</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <!-- <link rel="stylesheet" href="../assets/css/bootstrap-icons.min.css"> -->
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/register.css">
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
    <li><a href="index.php">Home</a></li>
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

    <!-- Display logout success message -->
<?php if (isset($_GET['logout']) && $_GET['logout'] == 'success'): ?>
    <div class="logout-message">
        <div class="container">
            <div class="alert alert-success">
                <i class="bi bi-check-circle-fill"></i>
                <span>You have been successfully logged out. See you again soon!</span>
                <button class="close-btn" onclick="this.parentElement.style.display='none'">&times;</button>
            </div>
        </div>
    </div>
<?php endif; ?>

    <!-- HERO SECTION -->
    <section class="hero">
        <div class="container">
            <h1>Find Trusted Mechanics & Genuine Parts in Yaoundé</h1>
            <p class="subtitle">Your reliable auto service partner</p>
            
            <div class="search-box">
                <i class="bi bi-search"></i>
                <input type="text" placeholder="Search for a mechanic, problem, or spare part...">
                <button>Search</button>
            </div>
            
            <div class="trust-badges">
                <div class="badge">
                    <i class="bi bi-patch-check-fill"></i>
                    <span>Verified Professionals</span>
                </div>
                <div class="badge">
                    <i class="bi bi-gear-wide-connected"></i>
                    <span>Genuine Spare Parts</span>
                </div>
                <div class="badge">
                    <i class="bi bi-cash-stack"></i>
                    <span>Fair & Transparent Prices</span>
                </div>
            </div>
        </div>
    </section>

    <!-- ABOUT US SECTION -->
    <section id="about" class="about">
        <div class="container">
            <h2>About AutoConnect237</h2>
            <div class="about-content">
                <p>AutoConnect237 is Yaoundé's premier platform connecting vehicle owners with trusted mechanics and genuine spare parts vendors. We're on a mission to make auto care accessible, transparent, and hassle-free for everyone in Cameroon.</p>
                
                <div class="stats">
                    <div class="stat-item">
                        <div class="stat-number" data-target="<?php echo $mechanics_count ?: 50; ?>"><?php echo $mechanics_count ?: 50; ?>+</div>
                        <div class="stat-label">Trusted Mechanics</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number" data-target="<?php echo $users_count ?: 1000; ?>"><?php echo $users_count ?: 1000; ?>+</div>
                        <div class="stat-label">Happy Customers</div>
                    </div>
                    <div class="stat-item">
                        <div class="stat-number" data-target="<?php echo $reviews_count ?: 200; ?>"><?php echo $reviews_count ?: 200; ?>+</div>
                        <div class="stat-label">5-Star Reviews</div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- FEATURES SECTION -->
    <section id="features" class="features">
        <div class="container">
            <h2>How It Works</h2>
            <div class="features-grid">
                <div class="feature-card">
                    <i class="bi bi-search"></i>
                    <h3>Search</h3>
                    <p>Find local verified mechanics or browse genuine spare parts</p>
                </div>
                <div class="feature-card">
                    <i class="bi bi-calendar-check"></i>
                    <h3>Book</h3>
                    <p>Schedule repair appointments at your convenience</p>
                </div>
                <div class="feature-card">
                    <i class="bi bi-tools"></i>
                    <h3>Repair</h3>
                    <p>Get your vehicle fixed by trusted professionals</p>
                </div>
            </div>
        </div>
    </section>

    <!-- TESTIMONIALS SECTION -->
    <section id="testimonials" class="testimonials">
        <div class="container">
            <h2>What Our Users Say</h2>
            <div class="testimonials-grid">
                <?php if (!empty($testimonials)): ?>
                    <?php foreach ($testimonials as $testimonial): ?>
                        <div class="testimonial-card">
                            <div class="testimonial-header">
                                <i class="bi bi-person-circle"></i>
                                <h4><?php echo htmlspecialchars($testimonial['full_name']); ?></h4>
                            </div>
                            <div class="rating">
                                <?php for($i = 1; $i <= 5; $i++): ?>
                                    <?php if($i <= $testimonial['rating']): ?>
                                        <i class="bi bi-star-fill"></i>
                                    <?php else: ?>
                                        <i class="bi bi-star"></i>
                                    <?php endif; ?>
                                <?php endfor; ?>
                            </div>
                            <p class="testimonial-text">"<?php echo htmlspecialchars($testimonial['comment']); ?>"</p>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <!-- Sample testimonials if database is empty -->
                    <div class="testimonial-card">
                        <div class="testimonial-header">
                            <i class="bi bi-person-circle"></i>
                            <h4>Mike N.</h4>
                        </div>
                        <div class="rating">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <p class="testimonial-text">"AutoConnect237 made finding a reliable mechanic so easy and quick! Highly recommend."</p>
                    </div>
                    
                    <div class="testimonial-card">
                        <div class="testimonial-header">
                            <i class="bi bi-person-circle"></i>
                            <h4>Anita T.</h4>
                        </div>
                        <div class="rating">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star"></i>
                        </div>
                        <p class="testimonial-text">"Great service. The mechanic was punctual and transparent about the repair."</p>
                    </div>
                    
                    <div class="testimonial-card">
                        <div class="testimonial-header">
                            <i class="bi bi-person-circle"></i>
                            <h4>Daniel L.</h4>
                        </div>
                        <div class="rating">
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                            <i class="bi bi-star-fill"></i>
                        </div>
                        <p class="testimonial-text">"I got my car fixed fast and the price was fair."</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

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
    <script src="assets/js/main.js"></script>
    
</body>
</html>