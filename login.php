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

// Check if just registered
if (isset($_GET['registered'])) {
    $success = "Registration successful! Please login.";
}

// Process login form
if ($_SERVER['REQUEST_METHOD'] == 'POST') {
    $email = sanitize($_POST['email']);
    $password = $_POST['password'];
    $remember = isset($_POST['remember']) ? true : false;
    
    if (empty($email) || empty($password)) {
        $error = "Email and password are required";
    } else {
        // Get user from database
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ? AND is_active = 1");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if ($user && password_verify($password, $user['password_hash'])) {
            // Login successful
            $_SESSION['user_id'] = $user['user_id'];
            $_SESSION['user_name'] = $user['full_name'];
            $_SESSION['user_type'] = $user['user_type'];
            
            // Update last login
            $stmt = $pdo->prepare("UPDATE users SET last_login = NOW() WHERE user_id = ?");
            $stmt->execute([$user['user_id']]);
            
            // Set remember me cookie (30 days)
            if ($remember) {
                $token = bin2hex(random_bytes(32));
                // In a real app, store token in database
                setcookie('remember_token', $token, time() + (86400 * 30), '/');
            }
            
            $_SESSION['success'] = "Welcome back, " . $user['full_name'] . "!";
            redirect($user['user_type'] . '/dashboard.php');
            
        } else {
            $error = "Invalid email or password";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="/autoconnect/assets/css/style.css">
    <link rel="stylesheet" href="/autoconnect/assets/css/login.css">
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

    <!-- Login Section -->
    <div class="login-container">
        <div class="login-card">
            <div class="login-header">
                <h2><i class="bi bi-box-arrow-in-right"></i> Welcome Back</h2>
                <p>Login to your AutoConnect237 account</p>
            </div>
            
            <div class="login-body">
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
                
                <form method="POST" action="" id="loginForm">
                    <!-- Email -->
                    <div class="form-group">
                        <label><i class="bi bi-envelope"></i> Email Address</label>
                        <div class="input-wrapper">
                            <!-- <i class="bi bi-envelope"></i> -->
                            <input type="email" name="email" placeholder=" Enter your email:you@example.com" required>
                        </div>
                    </div>
                    
                    <!-- Password -->
                    <div class="form-group">
                        <label><i class="bi bi-lock"></i> Password</label>
                        <div class="input-wrapper">
                            <!-- <i class="bi bi-lock"></i> -->
                            <input type="password" name="password" id="password" placeholder="Enter your password" required>
                            <i class="bi bi-eye toggle-password" id="togglePassword"></i>
                        </div>
                    </div>
                    
                    <!-- Remember Me & Forgot Password -->
                    <div class="form-options">
                        <div class="remember-me">
                            <input type="checkbox" id="remember" name="remember">
                            <label for="remember">Remember me</label>
                        </div>
                        
                        <div class="forgot-password">
                            <a href="#">Forgot Password?</a>
                        </div>
                    </div>
                    
                    <!-- Login Button -->
                    <button type="submit" class="btn-login">
                        <i class="bi bi-box-arrow-in-right"></i> Login
                    </button>
                    
                    <!-- Register Link -->
                    <div class="register-link">
                        Don't have an account? <a href="register.php">Create one now</a>
                    </div>
                </form>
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
    <script src="/autoconnect/assets/js/main.js"></script>
    <script src="/autoconnect/assets/js/login.js"></script>
</body>
</html>