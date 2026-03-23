<?php
/**
 * PARTS CATALOG PAGE
 * Allows owners to browse and purchase spare parts
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

// ========================================
// GET FILTER PARAMETERS
// ========================================
$search = isset($_GET['search']) ? sanitize($_GET['search']) : '';
$category = isset($_GET['category']) ? sanitize($_GET['category']) : '';
$min_price = isset($_GET['min_price']) ? (float)$_GET['min_price'] : 0;
$max_price = isset($_GET['max_price']) ? (float)$_GET['max_price'] : 0;
$sort = isset($_GET['sort']) ? $_GET['sort'] : 'name';
$page = isset($_GET['page']) ? (int)$_GET['page'] : 1;
$per_page = 12;
$offset = ($page - 1) * $per_page;

// ========================================
// BUILD QUERY
// ========================================
$sql = "SELECT p.*, v.shop_name as vendor_name 
        FROM parts p
        JOIN vendors v ON p.vendor_id = v.vendor_id
        WHERE p.is_active = 1 AND p.stock_quantity > 0";

$params = [];

if (!empty($search)) {
    $sql .= " AND (p.part_name LIKE ? OR p.category LIKE ? OR p.brand LIKE ?)";
    $search_term = "%$search%";
    $params[] = $search_term;
    $params[] = $search_term;
    $params[] = $search_term;
}

if (!empty($category)) {
    $sql .= " AND p.category = ?";
    $params[] = $category;
}

if ($min_price > 0) {
    $sql .= " AND p.price >= ?";
    $params[] = $min_price;
}

if ($max_price > 0) {
    $sql .= " AND p.price <= ?";
    $params[] = $max_price;
}

// Add sorting
switch ($sort) {
    case 'price_asc':
        $sql .= " ORDER BY p.price ASC";
        break;
    case 'price_desc':
        $sql .= " ORDER BY p.price DESC";
        break;
    case 'name_desc':
        $sql .= " ORDER BY p.part_name DESC";
        break;
    default:
        $sql .= " ORDER BY p.part_name ASC";
}

// Get total count
$count_sql = str_replace("SELECT p., v.shop_name as vendor_name", "SELECT COUNT() as total", $sql);
$stmt = $pdo->prepare($count_sql);
$stmt->execute($params);
$total_parts = $stmt->fetchColumn();
$total_pages = ceil($total_parts / $per_page);

// Add pagination
$sql .= " LIMIT $offset, $per_page";

// Execute main query
$stmt = $pdo->prepare($sql);
$stmt->execute($params);
$parts = $stmt->fetchAll();

// Get categories for filter
$categories = $pdo->query("SELECT DISTINCT category FROM parts WHERE is_active = 1 ORDER BY category")->fetchAll();

// Get min and max prices for filter
$price_range = $pdo->query("SELECT MIN(price) as min_price, MAX(price) as max_price FROM parts WHERE is_active = 1")->fetch();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Spare Parts - AutoConnect237</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/partscatalog.css">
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
    
    <main class="catalog-container">
        <!-- Page Header -->
        <div class="page-header">
            <h1>
                <i class="bi bi-box-seam"></i>
                Spare Parts Catalog
            </h1>
            <a href="checkout.php" class="cart-icon">
                <i class="bi bi-cart"></i>
                Checkout
                <span class="cart-count" style="display: none;">0</span>
            </a>
        </div>
        
        <!-- Filter Sidebar -->
        <div class="filter-sidebar">
            <h3 class="filter-title">
                <i class="bi bi-funnel"></i>
                Filter Parts
            </h3>
            
            <form method="GET" action="" id="filterForm">
                <div class="filter-group">
                    <label>Search</label>
                    <input type="text" name="search" placeholder="Search by name, brand..." value="<?php echo htmlspecialchars($search); ?>">
                </div>
                
                <div class="filter-group">
                    <label>Category</label>
                    <select name="category">
                        <option value="">All Categories</option>
                        <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                <?php echo $category == $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($cat['category']); ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
                
                <div class="filter-group">
                    <label>Price Range (FCFA)</label>
                    <div style="display: flex; gap: 0.5rem;">
                        <input type="number" name="min_price" placeholder="Min" value="<?php echo $min_price ?: ''; ?>" style="width: 50%;">
                        <input type="number" name="max_price" placeholder="Max" value="<?php echo $max_price ?: ''; ?>" style="width: 50%;">
                    </div>
                </div>
                
                <div class="filter-actions">
                    <button type="submit" class="btn-filter">
                        <i class="bi bi-search"></i> Apply Filters
                    </button>
                    <button type="button" class="btn-reset">
                        <i class="bi bi-arrow-repeat"></i> Reset
                    </button>
                </div>
            </form>
        </div>
        
        <!-- Results Header -->
        <div class="results-header">
            <div class="results-count">
                <strong><?php echo $total_parts; ?></strong> parts found
            </div>
            <div>
                <label>Sort by: </label>
                <select id="sort" class="sort-dropdown">
                    <option value="name" <?php echo $sort == 'name' ? 'selected' : ''; ?>>Name A-Z</option>
                    <option value="name_desc" <?php echo $sort == 'name_desc' ? 'selected' : ''; ?>>Name Z-A</option>
                    <option value="price_asc" <?php echo $sort == 'price_asc' ? 'selected' : ''; ?>>Price: Low to High</option>
                    <option value="price_desc" <?php echo $sort == 'price_desc' ? 'selected' : ''; ?>>Price: High to Low</option>
                </select>
            </div>
        </div>
        
        <!-- Parts Grid -->
        <?php if (count($parts) > 0): ?>
        <div class="parts-grid">
            <?php foreach ($parts as $part): ?>
            <div class="part-card">
                <div class="part-image">
                    <i class="bi bi-gear"></i>
                    <?php if ($part['stock_quantity'] <= 0): ?>
                        <span class="stock-badge stock-out">Out of Stock</span>
                    <?php elseif ($part['stock_quantity'] < 5): ?>
                        <span class="stock-badge stock-low">Low Stock</span>
                    <?php else: ?>
                        <span class="stock-badge stock-in">In Stock</span>
                    <?php endif; ?>
                </div>
                
                <div class="part-info">
                    <div class="part-name"><?php echo htmlspecialchars($part['part_name']); ?></div>
                    <div class="part-brand">
                        <i class="bi bi-tag"></i>
                        <?php echo htmlspecialchars($part['brand'] ?: 'Generic'); ?>
                    </div>
                    <div class="part-price">
                        <?php echo number_format($part['price'], 0); ?> FCFA
                    </div>
                    <div class="part-actions">
                        <a href="part-detail.php?id=<?php echo $part['part_id']; ?>" class="btn-view">
                            <i class="bi bi-eye"></i> View
                        </a>
                        <?php if ($part['stock_quantity'] > 0): ?>
                        <button class="btn-cart" 
                                data-part-id="<?php echo $part['part_id']; ?>"
                                data-part-name="<?php echo htmlspecialchars($part['part_name']); ?>"
                                data-part-price="<?php echo $part['price']; ?>"
                                data-stock="<?php echo $part['stock_quantity']; ?>">
                            <i class="bi bi-cart-plus"></i> Add
                        </button>
                        <?php else: ?>
                        <button class="btn-cart disabled" disabled>
                            <i class="bi bi-x-circle"></i> Out of Stock
                        </button>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
            <?php endforeach; ?>
        </div>
        
        <!-- Pagination -->
        <?php if ($total_pages > 1): ?>
        <div class="pagination">
            <?php if ($page > 1): ?>
                <a href="?page=<?php echo $page-1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&min_price=<?php echo $min_price; ?>&max_price=<?php echo $max_price; ?>&sort=<?php echo $sort; ?>" class="page-item">&laquo;</a>
            <?php endif; ?>
            
            <?php for ($i = 1; $i <= $total_pages; $i++): ?>
                <a href="?page=<?php echo $i; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&min_price=<?php echo $min_price; ?>&max_price=<?php echo $max_price; ?>&sort=<?php echo $sort; ?>" 
                   class="page-item <?php echo $i == $page ? 'active' : ''; ?>">
                    <?php echo $i; ?>
                </a>
            <?php endfor; ?>
            
            <?php if ($page < $total_pages): ?>
                <a href="?page=<?php echo $page+1; ?>&search=<?php echo urlencode($search); ?>&category=<?php echo urlencode($category); ?>&min_price=<?php echo $min_price; ?>&max_price=<?php echo $max_price; ?>&sort=<?php echo $sort; ?>" class="page-item">&raquo;</a>
            <?php endif; ?>
        </div>
        <?php endif; ?>
        
        <?php else: ?>
        <div class="empty-state">
            <i class="bi bi-box-seam"></i>
            <h3>No Parts Found</h3>
            <p>Try adjusting your search filters or browse all parts.</p>
            <a href="browse-parts.php" class="btn-filter" style="display: inline-block; margin-top: 1rem;">Clear Filters</a>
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
    <script src="../assets/js/parts-catalog.js"></script>
</body>
</html>