<?php
/**
 * BOOK MECHANIC PAGE
 * Allows owners to book a mechanic service
 * REAL DATABASE SUBMISSION - No simulation
 */

ob_start(); // ← ADD THIS LINE RIGHT HERE
require_once '../includes/config.php';
require_once '../includes/functions.php';

// require_once '../includes/config.php';
// require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    $_SESSION['error'] = 'Please login to book a mechanic';
    redirect('../login.php');
}

// Check if user is an owner
if ($_SESSION['user_type'] != 'owner') {
    $_SESSION['error'] = 'Only vehicle owners can book mechanics';
    redirect('../index.php');
}

$error = '';
$success = '';
$mechanic = null;

// Get mechanic ID from URL
$mechanic_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($mechanic_id === 0) {
    $_SESSION['error'] = 'No mechanic selected';
    redirect('find-mechanics.php');
}

// Fetch mechanic details
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name, u.phone, u.email
    FROM mechanics m
    JOIN users u ON m.user_id = u.user_id
    WHERE m.mechanic_id = ? AND m.is_verified = 1
");
$stmt->execute([$mechanic_id]);
$mechanic = $stmt->fetch();

if (!$mechanic) {
    $_SESSION['error'] = 'Mechanic not found or not verified';
    redirect('find-mechanics.php');
}

// ========================================
// PROCESS BOOKING FORM SUBMISSION
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get form data
    $booking_date = $_POST['booking_date'] ?? '';
    $booking_time = $_POST['booking_time'] ?? '';
    $vehicle_make = sanitize($_POST['vehicle_make'] ?? '');
    $vehicle_model = sanitize($_POST['vehicle_model'] ?? '');
    $vehicle_year = !empty($_POST['vehicle_year']) ? (int)$_POST['vehicle_year'] : null;
    $issue_description = sanitize($_POST['issue_description'] ?? '');
    $estimated_hours = isset($_POST['estimated_hours']) ? (float)$_POST['estimated_hours'] : 1;
    
    // Calculate estimated cost
    $estimated_cost = $estimated_hours * $mechanic['hourly_rate'];
    
    $errors = [];
    
    // Validate required fields
    if (empty($booking_date)) {
        $errors[] = 'Booking date is required';
    }
    
    if (empty($booking_time)) {
        $errors[] = 'Booking time is required';
    }
    
    if (empty($vehicle_make)) {
        $errors[] = 'Vehicle make is required';
    }
    
    if (empty($vehicle_model)) {
        $errors[] = 'Vehicle model is required';
    }
    
    // Validate date is not in past
    if (!empty($booking_date)) {
        $today = date('Y-m-d');
        if ($booking_date < $today) {
            $errors[] = 'Booking date cannot be in the past';
        }
    }
    
    // If no errors, insert into database
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                INSERT INTO bookings (
                    customer_id, 
                    mechanic_id, 
                    booking_date, 
                    booking_time, 
                    vehicle_make, 
                    vehicle_model, 
                    vehicle_year, 
                    issue_description, 
                    status,
                    estimated_cost,
                    created_at
                ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, 'pending', ?, NOW())
            ");
            
            $stmt->execute([
                $_SESSION['user_id'],
                $mechanic_id,
                $booking_date,
                $booking_time,
                $vehicle_make,
                $vehicle_model,
                $vehicle_year,
                $issue_description,
                $estimated_cost
            ]);
            
            $booking_id = $pdo->lastInsertId();
            
            // Set success message and redirect to booking confirmation
            $_SESSION['success'] = 'Booking request sent successfully!';
            redirect("owner/bookingconfirmation.php?id=" . $booking_id);
            
        } catch (PDOException $e) {
            $error = "Booking failed: " . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// Get current date for min attribute
$today = date('Y-m-d');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Book <?php echo htmlspecialchars($mechanic['shop_name']); ?> - AutoConnect237</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/booking.css">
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
    
    <main class="booking-container">
        <!-- Back Navigation -->
        <div class="back-nav">
            <a href="mechanic-profile.php?id=<?php echo $mechanic_id; ?>" class="back-link">
                <i class="bi bi-arrow-left"></i>
                Back to Mechanic Profile
            </a>
        </div>
        
        <!-- Booking Card -->
        <div class="booking-card">
            <div class="booking-header">
                <h1><i class="bi bi-calendar-check"></i> Book a Service</h1>
                <p>Schedule your appointment with <?php echo htmlspecialchars($mechanic['shop_name']); ?></p>
            </div>
            
            <!-- Mechanic Summary -->
            <div class="mechanic-summary">
                <div class="mechanic-avatar">
                    <i class="bi bi-person-circle"></i>
                </div>
                <div class="mechanic-info">
                    <h2><?php echo htmlspecialchars($mechanic['shop_name']); ?></h2>
                    <div class="specialty"><?php echo htmlspecialchars($mechanic['specialization']); ?></div>
                    <div class="location">
                        <i class="bi bi-geo-alt"></i>
                        <?php echo htmlspecialchars($mechanic['location_area'] ?: 'Location not specified'); ?>
                    </div>
                </div>
            </div>
            
            <!-- Error/Success Messages -->
            <?php if ($error): ?>
                <div style="padding: 0 2rem;">
                    <div class="alert alert-error">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <?php echo $error; ?>
                    </div>
                </div>
            <?php endif; ?>
            
            <!-- Booking Form -->
            <form method="POST" class="booking-form" id="bookingForm">
                
                <!-- Vehicle Information Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-truck"></i>
                        Vehicle Information
                    </h3>
                    
                    <div class="vehicle-grid">
                        <div class="form-group">
                            <label for="vehicle_make">
                                <i class="bi bi-car-front"></i>
                                Make *
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="vehicle_make" 
                                   name="vehicle_make" 
                                   placeholder="e.g., Toyota"
                                   value="<?php echo isset($_POST['vehicle_make']) ? htmlspecialchars($_POST['vehicle_make']) : ''; ?>"
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="vehicle_model">
                                <i class="bi bi-car-front"></i>
                                Model *
                            </label>
                            <input type="text" 
                                   class="form-control" 
                                   id="vehicle_model" 
                                   name="vehicle_model" 
                                   placeholder="e.g., Camry"
                                   value="<?php echo isset($_POST['vehicle_model']) ? htmlspecialchars($_POST['vehicle_model']) : ''; ?>"
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="vehicle_year">
                                <i class="bi bi-calendar"></i>
                                Year
                            </label>
                            <input type="number" 
                                   class="form-control" 
                                   id="vehicle_year" 
                                   name="vehicle_year" 
                                   placeholder="2020"
                                   min="1900" 
                                   max="<?php echo date('Y') + 1; ?>"
                                   value="<?php echo isset($_POST['vehicle_year']) ? htmlspecialchars($_POST['vehicle_year']) : ''; ?>">
                        </div>
                    </div>
                </div>
                
                <!-- Schedule Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-clock"></i>
                        Schedule Appointment
                    </h3>
                    
                    <div class="datetime-grid">
                        <div class="form-group">
                            <label for="booking_date">
                                <i class="bi bi-calendar-date"></i>
                                Date *
                            </label>
                            <input type="date" 
                                   class="form-control" 
                                   id="booking_date" 
                                   name="booking_date" 
                                   min="<?php echo $today; ?>"
                                   value="<?php echo isset($_POST['booking_date']) ? htmlspecialchars($_POST['booking_date']) : ''; ?>"
                                   required>
                        </div>
                        
                        <div class="form-group">
                            <label for="booking_time">
                                <i class="bi bi-clock"></i>
                                Time *
                            </label>
                            <input type="time" 
                                   class="form-control" 
                                   id="booking_time" 
                                   name="booking_time" 
                                   value="<?php echo isset($_POST['booking_time']) ? htmlspecialchars($_POST['booking_time']) : ''; ?>"
                                   required>
                        </div>
                    </div>
                </div>
                
                <!-- Service Details Section -->
                <div class="form-section">
                    <h3 class="section-title">
                        <i class="bi bi-tools"></i>
                        Service Details
                    </h3>
                    
                    <div class="form-group">
                        <label for="issue_description">
                            <i class="bi bi-chat-text"></i>
                            Describe the issue
                        </label>
                        <textarea class="form-control" 
                                  id="issue_description" 
                                  name="issue_description" 
                                  placeholder="Please describe the problem with your vehicle..."><?php echo isset($_POST['issue_description']) ? htmlspecialchars($_POST['issue_description']) : ''; ?></textarea>
                    </div>
                    
                    <div class="form-group">
                        <label for="estimated_hours">
                            <i class="bi bi-clock-history"></i>
                            Estimated hours of work
                        </label>
                        <input type="number" 
                               class="form-control" 
                               id="estimated_hours" 
                               name="estimated_hours" 
                               min="0.5" 
                               step="0.5" 
                               value="<?php echo isset($_POST['estimated_hours']) ? htmlspecialchars($_POST['estimated_hours']) : '1'; ?>">
                        <small style="color: var(--text-light);">Rate: <?php echo number_format($mechanic['hourly_rate'], 0); ?> FCFA/hour</small>
                    </div>
                </div>
                
                <!-- Price Summary -->
                <div class="price-summary">
                    <div class="price-row">
                        <span>Hourly Rate:</span>
                        <span><?php echo number_format($mechanic['hourly_rate'], 0); ?> FCFA</span>
                    </div>
                    <div class="price-row">
                        <span>Estimated Hours:</span>
                        <span id="estimatedHours">1</span>
                    </div>
                    <div class="price-row">
                        <span>Total Estimated Cost:</span>
                        <span id="totalPrice"><?php echo number_format($mechanic['hourly_rate'], 0); ?> FCFA</span>
                    </div>
                </div>
                
                <!-- Hidden input for hourly rate (for JavaScript) -->
                <input type="hidden" id="hourlyRate" value="<?php echo $mechanic['hourly_rate']; ?>">
                
                <!-- Terms and Conditions -->
                <div class="terms-group">
                    <label class="checkbox-label">
                        <input type="checkbox" id="terms" name="terms" required>
                        <span>I agree to the <a href="#">terms and conditions</a> and confirm that the information provided is accurate.</span>
                    </label>
                </div>
                
                <!-- Submit Button -->
                <button type="submit" class="btn-submit">
                    <i class="bi bi-calendar-check"></i>
                    Confirm Booking
                </button>
            </form>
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

    <!-- Hidden PHP variables for JavaScript -->
    <script>
        const mechanicId = <?php echo $mechanic_id; ?>;
    </script>
    
    <!-- JavaScript -->
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/booking.js"></script>
</body>
</html>