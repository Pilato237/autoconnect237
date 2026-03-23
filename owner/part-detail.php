<?php
/**
 * PART DETAIL PAGE
 * Shows detailed information about a specific spare part
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

// Get part ID from URL
$part_id = isset($_GET['id']) ? (int)$_GET['id'] : 0;

if ($part_id === 0) {
    redirect('browse-parts.php');
}

// Fetch part details
$stmt = $pdo->prepare("
    SELECT p.*, v.shop_name, v.location_area, v.business_phone
    FROM parts p
    JOIN vendors v ON p.vendor_id = v.vendor_id
    WHERE p.part_id = ? AND p.is_active = 1
");
$stmt->execute([$part_id]);
$part = $stmt->fetch();

if (!$part) {
    redirect('browse-parts.php');
}

// Fetch related parts (same category, different part)
$stmt = $pdo->prepare("
    SELECT part_id, part_name, price, stock_quantity
    FROM parts
    WHERE category = ? AND part_id != ? AND is_active = 1
    LIMIT 4
");
$stmt->execute([$part['category'], $part_id]);
$related_parts = $stmt->fetchAll();

// Determine stock status
$stock_status = '';
$stock_class = '';
if ($part['stock_quantity'] <= 0) {
    $stock_status = 'Out of Stock';
    $stock_class = 'stock-out';
} elseif ($part['stock_quantity'] < 5) {
    $stock_status = 'Low Stock - Only ' . $part['stock_quantity'] . ' left';
    $stock_class = 'stock-low';
} else {
    $stock_status = 'In Stock';
    $stock_class = 'stock-in';
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($part['part_name']); ?> - AutoConnect237</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/part-detail.css">
</head>
<body>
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
    <main class="detail-container">
        <!-- Back Navigation -->
        <div class="back-nav">
            <a href="browse-parts.php" class="back-link">
                <i class="bi bi-arrow-left"></i>
                Back to Catalog
            </a>
        </div>
        
        <!-- Main Detail Grid -->
        <div class="detail-grid">
            <!-- Image Section -->
            <div class="part-image-section">
                <div class="part-image">
                    <i class="bi bi-gear"></i>
                </div>
                <span class="stock-badge <?php echo $stock_class; ?>">
                    <i class="bi bi-<?php echo $stock_class == 'stock-in' ? 'check-circle' : ($stock_class == 'stock-low' ? 'exclamation-triangle' : 'x-circle'); ?>"></i>
                    <?php echo $stock_status; ?>
                </span>
            </div>
            
            <!-- Info Section -->
            <div class="part-info-section">
                <h1 class="part-title"><?php echo htmlspecialchars($part['part_name']); ?></h1>
                
                <div class="part-brand">
                    <i class="bi bi-tag"></i>
                    <?php echo htmlspecialchars($part['brand'] ?: 'Generic Brand'); ?>
                </div>
                
                <div class="details-list">
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-box"></i> Category</span>
                        <span class="detail-value"><?php echo htmlspecialchars($part['category']); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-car-front"></i> Compatible Vehicles</span>
                        <span class="detail-value"><?php echo htmlspecialchars($part['compatible_vehicles'] ?: 'Various models'); ?></span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-cash"></i> Price</span>
                        <span class="detail-value price"><?php echo number_format($part['price'], 0); ?> FCFA</span>
                    </div>
                    <div class="detail-row">
                        <span class="detail-label"><i class="bi bi-pie-chart"></i> Available Stock</span>
                        <span class="detail-value"><?php echo $part['stock_quantity']; ?> units</span>
                    </div>
                </div>
                
                <!-- Quantity Selector -->
                <div class="quantity-selector">
                    <span class="quantity-label">Quantity:</span>
                    <div class="quantity-control">
                        <button class="qty-btn" id="qtyMinus">-</button>
                        <input type="number" id="quantity" class="qty-input" value="1" min="1" max="<?php echo $part['stock_quantity']; ?>" <?php echo $part['stock_quantity'] <= 0 ? 'disabled' : ''; ?>>
                        <button class="qty-btn" id="qtyPlus">+</button>
                    </div>
                </div>
                
                <!-- Action Buttons -->
                <div class="action-buttons">
                    <?php if ($part['stock_quantity'] > 0): ?>
                        <button class="btn-add-cart" 
                                id="addToCartBtn"
                                data-part-id="<?php echo $part['part_id']; ?>"
                                data-part-name="<?php echo htmlspecialchars($part['part_name']); ?>"
                                data-part-price="<?php echo $part['price']; ?>"
                                data-stock="<?php echo $part['stock_quantity']; ?>">
                            <i class="bi bi-cart-plus"></i>
                            Add to Cart
                        </button>
                        <button class="btn-buy-now" 
                                id="buyNowBtn"
                                data-part-id="<?php echo $part['part_id']; ?>"
                                data-part-name="<?php echo htmlspecialchars($part['part_name']); ?>"
                                data-part-price="<?php echo $part['price']; ?>"
                                data-stock="<?php echo $part['stock_quantity']; ?>">
                            <i class="bi bi-lightning"></i>
                            Buy Now
                        </button>
                    <?php else: ?>
                        <button class="btn-add-cart" disabled style="background: var(--border-color); cursor: not-allowed;">
                            <i class="bi bi-x-circle"></i>
                            Out of Stock
                        </button>
                    <?php endif; ?>
                </div>
            </div>
        </div>
        
        <!-- Description Section -->
        <?php if (!empty($part['description'])): ?>
        <div class="description-section">
            <h3>
                <i class="bi bi-chat-text"></i>
                Product Description
            </h3>
            <div class="description-text">
                <?php echo nl2br(htmlspecialchars($part['description'])); ?>
            </div>
        </div>
        <?php endif; ?>
        
        <!-- Vendor Section -->
        <div class="vendor-section">
            <h3>
                <i class="bi bi-shop"></i>
                Sold By
            </h3>
            <div class="vendor-info">
                <div class="vendor-details">
                    <div class="vendor-name"><?php echo htmlspecialchars($part['shop_name']); ?></div>
                    <div class="vendor-location">
                        <i class="bi bi-geo-alt"></i>
                        <?php echo htmlspecialchars($part['location_area'] ?: 'Location not specified'); ?>
                    </div>
                </div>
                <div class="vendor-contact">
                    <a href="#" class="btn-contact" onclick="alert('Contact vendor: <?php echo htmlspecialchars($part['business_phone'] ?: 'Not available'); ?>'); return false;">
                        <i class="bi bi-envelope"></i> Contact Vendor
                    </a>
                    <a href="find-mechanics.php?vendor=<?php echo $part['vendor_id']; ?>" class="btn-contact">
                        <i class="bi bi-box"></i> View All Parts
                    </a>
                </div>
            </div>
        </div>
        
        <!-- Related Parts Section -->
        <?php if (count($related_parts) > 0): ?>
        <div class="related-section">
            <h3>
                <i class="bi bi-shuffle"></i>
                You Might Also Like
            </h3>
            <div class="related-grid">
                <?php foreach ($related_parts as $related): ?>
                <a href="part-detail.php?id=<?php echo $related['part_id']; ?>" class="related-card">
                    <i class="bi bi-gear"></i>
                    <h4><?php echo htmlspecialchars($related['part_name']); ?></h4>
                    <div class="price"><?php echo number_format($related['price'], 0); ?> FCFA</div>
                    <small><?php echo $related['stock_quantity'] > 0 ? 'In Stock' : 'Out of Stock'; ?></small>
                </a>
                <?php endforeach; ?>
            </div>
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
    
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/part-detail.js"></script>
</body>
</html>