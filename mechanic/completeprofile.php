<?php
/**
 * MECHANIC PROFILE COMPLETION PAGE
 * Mechanics complete their profile after registration
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// ========================================
// SECURITY CHECK - Only mechanics can access
// ========================================
if (!isLoggedIn() || $_SESSION['user_type'] != 'mechanic') {
    redirect('../login.php');
}

// ========================================
// GET EXISTING MECHANIC DATA
// ========================================
$stmt = $pdo->prepare("
    SELECT m.*, u.full_name, u.email, u.phone 
    FROM mechanics m
    JOIN users u ON m.user_id = u.user_id
    WHERE m.user_id = ?
");
$stmt->execute([$_SESSION['user_id']]);
$mechanic = $stmt->fetch();

// If no mechanic profile exists, create one
if (!$mechanic) {
    $stmt = $pdo->prepare("INSERT INTO mechanics (user_id, shop_name) VALUES (?, 'Pending Setup')");
    $stmt->execute([$_SESSION['user_id']]);
    
    // Refresh data
    $stmt->execute([$_SESSION['user_id']]);
    $mechanic = $stmt->fetch();
}

// ========================================
// PROCESS FORM SUBMISSION
// ========================================
$success = '';
$error = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Get and sanitize form data
    $shop_name = sanitize($_POST['shop_name'] ?? '');
    $specialization = sanitize($_POST['specialization'] ?? '');
    $experience_years = isset($_POST['experience_years']) ? (int)$_POST['experience_years'] : 0;
    $workshop_address = sanitize($_POST['workshop_address'] ?? '');
    $location_area = sanitize($_POST['location_area'] ?? '');
    $hourly_rate = isset($_POST['hourly_rate']) ? (float)$_POST['hourly_rate'] : 0;
    $description = sanitize($_POST['description'] ?? '');
    
    // Validation
    $errors = [];
    
    if (empty($shop_name)) {
        $errors[] = 'Shop name is required';
    }
    
    if (empty($specialization)) {
        $errors[] = 'Specialization is required';
    }
    
    if ($experience_years < 0) {
        $errors[] = 'Experience years cannot be negative';
    }
    
    if (empty($workshop_address)) {
        $errors[] = 'Workshop address is required';
    }
    
    if (empty($location_area)) {
        $errors[] = 'Please select your location area';
    }
    
    if ($hourly_rate < 500 || $hourly_rate > 100000) {
        $errors[] = 'Hourly rate must be between 500 and 100,000 FCFA';
    }
    
    // If no errors, update database
    if (empty($errors)) {
        try {
            $stmt = $pdo->prepare("
                UPDATE mechanics SET 
                    shop_name = ?,
                    specialization = ?,
                    experience_years = ?,
                    workshop_address = ?,
                    location_area = ?,
                    hourly_rate = ?,
                    profile_description = ?
                WHERE user_id = ?
            ");
            
            $stmt->execute([
                $shop_name,
                $specialization,
                $experience_years,
                $workshop_address,
                $location_area,
                $hourly_rate,
                $description,
                $_SESSION['user_id']
            ]);
            
            $_SESSION['success'] = 'Profile completed successfully! Your information is pending admin verification.';
            redirect('mechanic/dashboard.php');
            
        } catch (PDOException $e) {
            $error = 'Database error: ' . $e->getMessage();
        }
    } else {
        $error = implode('<br>', $errors);
    }
}

// List of Yaoundé neighborhoods
$locations = [
    'Bastos',
    'Mvan',
    'Nlongkak',
    'Mokolo',
    'Centre Ville',
    'Ekounou',
    'Mendong',
    'Obili',
    'Essos',
    'Biyem-Assi',
    'Nsimeyong',
    'Elig-Essono',
    'Mvog-Mbi',
    'Messa',
    'Dakar'
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Complete Your Profile - Mechanic</title>
    
    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    
    <!-- Custom CSS -->
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/mechanicprofile-comp.css">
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
    
    <main class="profile-container">
        <div class="profile-card">
            <!-- Header -->
            <div class="profile-header">
                <h1>
                    <i class="bi bi-person-badge"></i>
                    Complete Your Profile
                </h1>
                <p>Tell customers about your workshop and services</p>
                
                <?php if ($mechanic['is_verified']): ?>
                    <div class="status-badge" style="background: #d4edda; color: #155724;">
                        <i class="bi bi-patch-check-fill"></i>
                        Verified Mechanic
                    </div>
                <?php else: ?>
                    <div class="status-badge">
                        <i class="bi bi-clock-history"></i>
                        Pending Verification
                    </div>
                <?php endif; ?>
            </div>
            
            <div class="profile-body">
                
                <!-- Progress Steps -->
                <div class="progress-steps">
                    <div class="step completed">
                        <div class="step-icon">
                            <i class="bi bi-person"></i>
                        </div>
                        <div class="step-label">Account Created</div>
                    </div>
                    <div class="step active">
                        <div class="step-icon">
                            <i class="bi bi-shop"></i>
                        </div>
                        <div class="step-label">Profile Details</div>
                    </div>
                    <div class="step">
                        <div class="step-icon">
                            <i class="bi bi-patch-check"></i>
                        </div>
                        <div class="step-label">Verification</div>
                    </div>
                </div>
                
                <!-- Info Box -->
                <div class="info-box">
                    <i class="bi bi-info-circle"></i>
                    <div>
                        <strong>Complete your profile to get verified!</strong><br>
                        Fill in all details accurately. Verified mechanics appear in search results and can receive bookings.
                    </div>
                </div>
                
                <!-- Error/Success Messages -->
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <?php if (isset($_SESSION['error'])): ?>
                    <div class="alert alert-error">
                        <i class="bi bi-exclamation-triangle-fill"></i>
                        <?php 
                        echo $_SESSION['error'];
                        unset($_SESSION['error']);
                        ?>
                    </div>
                <?php endif; ?>
                
                <!-- Profile Form -->
                <form method="POST" action="" id="profileForm">
                    
                    <!-- Basic Information Section -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <i class="bi bi-shop"></i>
                            Shop Information
                        </h2>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="shop_name">
                                    <i class="bi bi-building"></i>
                                    Shop/Business Name *
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="shop_name" 
                                       name="shop_name" 
                                       value="<?php echo htmlspecialchars($mechanic['shop_name'] ?? ''); ?>"
                                       placeholder="e.g., Garage Central"
                                       data-tooltip="Your workshop name as customers will see it"
                                       required>
                            </div>
                            
                            <div class="form-group">
                                <label for="specialization">
                                    <i class="bi bi-tools"></i>
                                    Specialization *
                                </label>
                                <input type="text" 
                                       class="form-control" 
                                       id="specialization" 
                                       name="specialization" 
                                       value="<?php echo htmlspecialchars($mechanic['specialization'] ?? ''); ?>"
                                       placeholder="e.g., Engine Specialist"
                                       data-tooltip="Your main area of expertise"
                                       required>
                            </div>
                        </div>
                        
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="experience_years">
                                    <i class="bi bi-briefcase"></i>
                                    Years of Experience
                                </label>
                                <input type="number" 
                                       class="form-control" 
                                       id="experience_years" 
                                       name="experience_years" 
                                       value="<?php echo htmlspecialchars($mechanic['experience_years'] ?? 0); ?>"
                                       min="0"
                                       data-tooltip="Total years working as a mechanic">
                            </div>
                            
                            <div class="form-group">
                                <label for="hourly_rate">
                                    <i class="bi bi-cash"></i>
                                    Hourly Rate (FCFA) *
                                </label>
                                <div class="input-icon-wrapper">
                                    <span class="input-icon">FCFA</span>
                                    <input type="number" 
                                           class="form-control" 
                                           id="hourly_rate" 
                                           name="hourly_rate" 
                                           value="<?php echo htmlspecialchars($mechanic['hourly_rate'] ?? 5000); ?>"
                                           min="500"
                                           max="100000"
                                           data-tooltip="Your service rate per hour"
                                           required>
                                </div>
                                <div class="helper-text">
                                    <i class="bi bi-info-circle"></i>
                                    Recommended: 3000 - 10000 FCFA/hour
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Location Section -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <i class="bi bi-geo-alt"></i>
                            Location Details
                        </h2>
                        
                        <div class="form-grid">
                            <div class="form-group full-width">
                                <label for="workshop_address">
                                    <i class="bi bi-pin-map"></i>
                                    Workshop Address *
                                </label>
                                <textarea class="form-control" 
                                          id="workshop_address" 
                                          name="workshop_address" 
                                          rows="3"
                                          data-tooltip="Full address with landmarks"
                                          required><?php echo htmlspecialchars($mechanic['workshop_address'] ?? ''); ?></textarea>
                                <div class="helper-text">
                                    <i class="bi bi-info-circle"></i>
                                    Include neighborhood, street name, and nearby landmarks
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label for="location_area">
                                    <i class="bi bi-building"></i>
                                    Neighborhood *
                                </label>
                                <select class="form-control" 
                                        id="location_area" 
                                        name="location_area" 
                                        data-tooltip="Select your location in Yaoundé"
                                        required>
                                    <option value="">Select neighborhood</option>
                                    <?php foreach ($locations as $loc): ?>
                                        <option value="<?php echo $loc; ?>" 
                                            <?php echo ($mechanic['location_area'] ?? '') == $loc ? 'selected' : ''; ?>>
                                            <?php echo $loc; ?>
                                        </option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label>
                                    <i class="bi bi-geo"></i>
                                    Map Location
                                </label>
                                <div style="background: var(--light-bg); padding: 1rem; border-radius: 8px; text-align: center; color: var(--text-light);">
                                    <i class="bi bi-map"></i>
                                    Map integration coming soon
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- About Section -->
                    <div class="form-section">
                        <h2 class="section-title">
                            <i class="bi bi-chat-text"></i>
                            About Your Workshop
                        </h2>
                        
                        <div class="form-group">
                            <label for="description">
                                <i class="bi bi-pencil"></i>
                                Description / Bio
                            </label>
                            <textarea class="form-control" 
                                      id="description" 
                                      name="description" 
                                      rows="5"
                                      placeholder="Tell customers about your experience, specialties, and what makes your workshop unique..."
                                      data-tooltip="Describe your services and experience"><?php echo htmlspecialchars($mechanic['profile_description'] ?? ''); ?></textarea>
                            <div class="helper-text">
                                <i class="bi bi-text-paragraph"></i>
                                <span id="charCount">0</span>/500 characters
                            </div>
                        </div>
                    </div>
                    
                    <!-- Preview Section (Optional) -->
                    <div class="preview-card">
                        <h3 class="preview-title">
                            <i class="bi bi-eye"></i>
                            Profile Preview
                        </h3>
                        <div class="preview-grid">
                            <div class="preview-item">
                                <div class="preview-label">Shop Name</div>
                                <div class="preview-value" id="preview_shop">
                                    <?php echo htmlspecialchars($mechanic['shop_name'] ?? 'Not set'); ?>
                                </div>
                            </div>
                            <div class="preview-item">
                                <div class="preview-label">Specialty</div>
                                <div class="preview-value" id="preview_specialty">
                                    <?php echo htmlspecialchars($mechanic['specialization'] ?? 'Not set'); ?>
                                </div>
                            </div>
                            <div class="preview-item">
                                <div class="preview-label">Location</div>
                                <div class="preview-value" id="preview_location">
                                    <?php echo htmlspecialchars($mechanic['location_area'] ?? 'Not set'); ?>
                                </div>
                            </div>
                            <div class="preview-item">
                                <div class="preview-label">Hourly Rate</div>
                                <div class="preview-value" id="preview_rate">
                                    <?php echo isset($mechanic['hourly_rate']) ? number_format($mechanic['hourly_rate'], 0) . ' FCFA' : 'Not set'; ?>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <!-- Form Actions -->
                    <div class="form-actions">
                        <button type="submit" class="btn-primary">
                            <i class="bi bi-check-circle"></i>
                            Save Profile
                        </button>
                        <a href="dashboard.php" class="btn-secondary" id="discardBtn">
                            <i class="bi bi-x-circle"></i>
                            Cancel
                        </a>
                    </div>
                    
                </form>
                
                <p style="text-align: center; margin-top: 2rem; color: var(--text-light); font-size: 0.85rem;">
                    <i class="bi bi-shield-check"></i>
                    Your information is secure and will only be shared with customers when they book your services.
                </p>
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
    <script src="../assets/js/mechanicprofile-comp.js"></script>
</body>
</html>