<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

require_once 'includes/config.php';
require_once 'includes/functions.php';

// Redirect if already logged in
if (isLoggedIn()) {
    redirect($_SESSION['user_type'] . '/dashboard.php');
}

$error = '';
$success = '';

// Process registration form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $full_name = sanitize($_POST['full_name']);
    $email = sanitize($_POST['email']);
    $phone = sanitize($_POST['phone']);
    $password = $_POST['password'];
    $user_type = sanitize($_POST['user_type']);
    
    // Remove formatting from phone
    $phone = preg_replace('/[^0-9]/', '', $phone);
    if (strlen($phone) == 9) {
        $phone = '237' . $phone;
    }
    
    $errors = [];
    
    // Validation
    if (empty($full_name)) {
        $errors[] = "Full name is required";
    }
    
    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Valid email is required";
    }
    
    // Check if email exists
    $stmt = $pdo->prepare("SELECT user_id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    if ($stmt->fetch()) {
        $errors[] = "Email already registered";
    }
    
    if (strlen($password) < 6) {
        $errors[] = "Password must be at least 6 characters";
    }
    
    if (strlen($phone) < 9) {
        $errors[] = "Valid phone number is required";
    }
    
    if (!in_array($user_type, ['owner', 'mechanic', 'vendor'])) {
        $errors[] = "Please select a valid account type";
    }
    
    if (empty($errors)) {
        try {
            $pdo->beginTransaction();
            
            // Hash password
            $password_hash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $stmt = $pdo->prepare("INSERT INTO users (full_name, email, password_hash, phone, user_type) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([$full_name, $email, $password_hash, $phone, $user_type]);
            
            $user_id = $pdo->lastInsertId();
            
            // Create role-specific records
            if ($user_type == 'mechanic') {
                $stmt = $pdo->prepare("INSERT INTO mechanics (user_id, shop_name, specialization, location_area, hourly_rate) VALUES (?, ?, ?, ?, ?)");
                $stmt->execute([$user_id, 'Pending Setup', 'Not specified', 'Not specified', 0]);
            } elseif ($user_type == 'vendor') {
                $stmt = $pdo->prepare("INSERT INTO vendors (user_id, shop_name, location_area) VALUES (?, ?, ?)");
                $stmt->execute([$user_id, 'Pending Setup', 'Not specified']);
            }
            
            $pdo->commit();
            
            $_SESSION['success'] = "Registration successful! Please login.";
            redirect('login.php');
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = "Registration failed. Please try again.";
        }
    } else {
        $error = implode("<br>", $errors);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Register - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="assets/css/register.css">
</head>
<body>
    <!-- Navigation Bar (same as homepage) -->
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
    <li><a href="index.php#about">About</a></li>
    <li><a href="index.php#features">How it Works</a></li>
    <li><a href="index.php#testimonials">Reviews</a></li>
    <li><a href="#contact">Contact</a></li>
    
    <?php if(isLoggedIn()): ?>
        <li><a href="<?php echo getUserType(); ?>/dashboard.php" class="dashboard-link">
            <i class="bi bi-speedometer2"></i> Dashboard
        </a></li>
        <li><a href="logout.php" class="logout-link">
            <i class="bi bi-box-arrow-right"></i> Logout
        </a></li>
    <?php else: ?>
        <!-- ⬇️ NOTICE THE "active" CLASS ON LOGIN BUTTON ⬇️ -->
        <li><a href="login.php" class="login-btn active">Login</a></li>
        <li><a href="register.php" class="register-btn">Register</a></li>
    <?php endif; ?>
</ul>
        </div>
    </nav>

    <!-- Register Section -->
    <div class="register-container">
        <div class="register-card">
            <div class="register-header">
                <h2><i class="bi bi-person-plus"></i> Create Account</h2>
                <p>Join AutoConnect237 today</p>
            </div>
            
            <div class="register-body">
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($success): ?>
                    <div class="alert alert-success">
                        <i class="bi bi-check-circle-fill"></i>
                        <?php echo $success; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="registerForm">
                    <!-- Account Type Selection -->
                    <div class="form-group">
                        <label><i class="bi bi-person-badge"></i> I want to join as:</label>
                        <div class="account-types">
                            <label class="account-card" for="type_owner">
                                <input type="radio" name="user_type" id="type_owner" value="owner" checked>
                                <i class="bi bi-person"></i>
                                <h4>Vehicle Owner</h4>
                                <p>Find mechanics & buy parts</p>
                            </label>
                            
                            <label class="account-card" for="type_mechanic">
                                <input type="radio" name="user_type" id="type_mechanic" value="mechanic">
                                <i class="bi bi-wrench"></i>
                                <h4>Mechanic</h4>
                                <p>Offer repair services</p>
                            </label>
                            
                            <label class="account-card" for="type_vendor">
                                <input type="radio" name="user_type" id="type_vendor" value="vendor">
                                <i class="bi bi-shop"></i>
                                <h4>Parts Vendor</h4>
                                <p>Sell spare parts</p>
                            </label>
                        </div>
                    </div>
                    
                    <!-- Full Name -->
                    <div class="form-group">
                        <label><i class="bi bi-person"></i> Full Name</label>
                        <div class="input-wrapper">
                            <!-- <i class="bi bi-person"></i> -->
                            <input type="text" name="full_name" placeholder="Enter your full name" required>
                        </div>
                    </div>
                    
                    <!-- Email -->
                    <div class="form-group">
                        <label><i class="bi bi-envelope"></i> Email Address</label>
                        <div class="input-wrapper">
                            <!-- <i class="bi bi-envelope"></i> -->
                            <input type="email" name="email" placeholder="you@example.com" required>
                        </div>
                    </div>
                    
                    <!-- Phone -->
                    <div class="form-group">
                        <label><i class="bi bi-phone"></i> Phone Number</label>
                        <div class="input-wrapper">
                            <!-- <i class="bi bi-phone"></i> -->
                            <input type="tel" name="phone" placeholder="+237 6XXXXXXXX" required>
                        </div>
                        <!-- <div class="phone-hint">
                            <i class="bi bi-info-circle"></i> Cameroon format: 6XXXXXXXX or 612345678
                        </div> -->
                    </div>
                    
                    <!-- Password Row -->
                    <div class="form-row">
                        <div class="form-group">
                            <label><i class="bi bi-lock"></i> Password</label>
                            <div class="input-wrapper">
                                <!-- <i class="bi bi-lock"></i> -->
                                <input type="password" name="password" id="password" placeholder="Min. 6 characters" required>
                                <i class="bi bi-eye toggle-password" id="togglePassword"></i>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label><i class="bi bi-shield-lock"></i> Confirm Password</label>
                            <div class="input-wrapper">
                                <!-- <i class="bi bi-shield-lock"></i> -->
                                <input type="password" name="confirm_password" id="confirm_password" placeholder="Re-enter password" required>
                                <i class="bi bi-eye toggle-password" id="toggleConfirmPassword"></i>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Terms and Conditions -->
                    <div class="terms">
                        <input type="checkbox" id="terms" name="terms" required>
                        <label for="terms">
                            I agree to the <a href="#">Terms of Service</a> and <a href="#">Privacy Policy</a>
                        </label>
                    </div>
                    
                    <!-- Register Button -->
                    <button type="submit" class="btn-register">
                        <i class="bi bi-person-plus"></i> Create Account
                    </button>
                    
                    <!-- Login Link -->
                    <div class="login-link">
                        Already have an account? <a href="login.php">Sign In</a>
                    </div>
                </form>
            </div>
        </div>
    </div>

    <!-- Footer (same as homepage) -->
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

    <!-- JavaScript Files -->
    <script src="assets/js/main.js"></script>
    <script src="assets/js/register.js"></script>
</body>
</html>