<?php

/**
 * CHECKOUT PAGE
 * Combined cart + checkout with order placement
 */

require_once '../includes/config.php';
require_once '../includes/functions.php';

// Check if user is logged in
if (!isLoggedIn()) {
    redirect('../login.php');
}

// Get user info for pre-filling form
$stmt = $pdo->prepare("SELECT full_name, email, phone FROM users WHERE user_id = ?");
$stmt->execute([$_SESSION['user_id']]);
$user = $stmt->fetch();

$error = '';
$success = '';

// ========================================
// PROCESS ORDER SUBMISSION
// ========================================
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    
    $full_name = sanitize($_POST['full_name']);
    $phone = sanitize($_POST['phone']);
    $address = sanitize($_POST['address']);
    $payment_method = sanitize($_POST['payment_method']);
    
    // Get cart from localStorage (passed via hidden input or AJAX)
    $cart_json = $_POST['cart_data'] ?? '';
    $cart = json_decode($cart_json, true);
    
    if (empty($cart)) {
        $error = 'Your cart is empty';
    } elseif (empty($full_name) || empty($phone) || empty($address)) {
        $error = 'Please fill in all delivery details';
    } elseif (empty($payment_method)) {
        $error = 'Please select a payment method';
    } else {
        
        // Calculate total
        $subtotal = 0;
        foreach ($cart as $item) {
            $subtotal += $item['price'] * $item['quantity'];
        }
        $delivery_fee = 2000;
        $total = $subtotal + $delivery_fee;
        
        try {
            $pdo->beginTransaction();
            
            // Create order
            $stmt = $pdo->prepare("
                INSERT INTO orders (customer_id, total_amount, status, delivery_address, phone_contact) 
                VALUES (?, ?, 'pending', ?, ?)
            ");
            $stmt->execute([$_SESSION['user_id'], $total, $address, $phone]);
            $order_id = $pdo->lastInsertId();
            
            // Add order items
            foreach ($cart as $item) {
                $stmt = $pdo->prepare("
                    INSERT INTO order_items (order_id, part_id, quantity, unit_price) 
                    VALUES (?, ?, ?, ?)
                ");
                $stmt->execute([$order_id, $item['id'], $item['quantity'], $item['price']]);
                
                // Update stock
                $stmt = $pdo->prepare("UPDATE parts SET stock_quantity = stock_quantity - ? WHERE part_id = ?");
                $stmt->execute([$item['quantity'], $item['id']]);
            }
            
            $pdo->commit();
            
            // Store order info in session for receipt
            $_SESSION['last_order_id'] = $order_id;
            $_SESSION['last_order_total'] = $total;
            
            // Clear cart (will be done by JS after redirect)
            // Redirect to payment
            header("Location: http://localhost/autoconnect/process-payment.php?order_id=$order_id&amount=$total&method=$payment_method");
exit;
            
        } catch (Exception $e) {
            $pdo->rollBack();
            $error = 'Order failed: ' . $e->getMessage();
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout - AutoConnect237</title>
    
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css">
    <link rel="stylesheet" href="../assets/css/style.css">
    <link rel="stylesheet" href="../assets/css/checkout.css">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="logo">
                <i class="bi bi-gear-wide-connected"></i>
                <a href="../index.php">AutoConnect237</a>
            </div>
            <div class="menu-toggle"><i class="bi bi-list"></i></div>
            <ul class="nav-links">
                <li><a href="../index.php">Home</a></li>
                <li><a href="dashboard.php">Dashboard</a></li>
                <li><a href="find-mechanics.php">Find Mechanics</a></li>
                <li><a href="my-bookings.php">My Bookings</a></li>
                <li><a href="browse-parts.php">Parts</a></li>
                <li><a href="checkout.php" class="active">Checkout</a></li>
                <li><a href="../logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>
    
    <main class="checkout-container">
        
        <?php if ($error): ?>
            <div style="background: #f8d7da; color: #721c24; padding: 1rem; border-radius: 8px; margin-bottom: 1rem;">
                <i class="bi bi-exclamation-triangle"></i> <?php echo $error; ?>
            </div>
        <?php endif; ?>
        
        <form method="POST" action="" id="checkoutForm">
            <div class="checkout-grid">
                
                <!-- Left Column: Cart Items -->
                <div class="cart-section">
                    <h2>
                        <i class="bi bi-cart"></i>
                        Your Cart
                    </h2>
                    
                    <table class="cart-table">
                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Quantity</th>
                                <th>Subtotal</th>
                                <th></th>
                            </tr>
                        </thead>
                        <tbody id="cart-items">
                            <tr>
                                <td colspan="4" class="empty-cart">
                                    <i class="bi bi-hourglass-split"></i>
                                    <p>Loading cart...</p>
                                </td>
                            </tr>
                        </tbody>
                    </table>
                    
                    <div class="continue-shopping">
                        <a href="browse-parts.php">
                            <i class="bi bi-arrow-left"></i>
                            Continue Shopping
                        </a>
                    </div>
                </div>
                
                <!-- Right Column: Order Summary + Delivery + Payment -->
                <div class="order-summary">
                    <h2>
                        <i class="bi bi-receipt"></i>
                        Order Summary
                    </h2>
                    
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span id="subtotal">0 FCFA</span>
                    </div>
                    <div class="summary-row">
                        <span>Delivery Fee</span>
                        <span>2,000 FCFA</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total</span>
                        <span id="total">0 FCFA</span>
                    </div>
                    
                    <!-- Hidden field for cart data -->
                    <input type="hidden" name="cart_data" id="cart_data">
                    
                    <!-- Delivery Information -->
                    <div class="delivery-section">
                        <h3><i class="bi bi-truck"></i> Delivery Information</h3>
                        
                        <div class="form-group">
                            <label>Full Name *</label>
                            <input type="text" name="full_name" value="<?php echo htmlspecialchars($user['full_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Phone Number *</label>
                            <input type="tel" name="phone" value="<?php echo htmlspecialchars($user['phone']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label>Delivery Address *</label>
                            <textarea name="address" rows="3" required></textarea>
                        </div>
                    </div>
                    
                    <!-- Payment Methods -->
                    <div class="payment-methods">
                        <h3><i class="bi bi-credit-card"></i> Payment Method</h3>
                        
                        <div class="methods-grid">
                            <div class="method-card mtn">
                                <i class="bi bi-phone"></i>
                                <span>MTN MoMo</span>
                                <input type="radio" name="payment_method" value="mtn_momo">
                            </div>
                            <div class="method-card orange">
                                <i class="bi bi-phone"></i>
                                <span>Orange Money</span>
                                <input type="radio" name="payment_method" value="orange_money">
                            </div>
                            <div class="method-card card">
                                <i class="bi bi-credit-card"></i>
                                <span>Card Payment</span>
                                <input type="radio" name="payment_method" value="card">
                            </div>
                            <div class="method-card cash">
                                <i class="bi bi-cash"></i>
                                <span>Cash on Delivery</span>
                                <input type="radio" name="payment_method" value="cash">
                            </div>
                        </div>
                    </div>
                    
                    <button type="submit" name="place_order" class="btn-place-order">
                        <i class="bi bi-lock"></i>
                        Place Order
                    </button>
                </div>
            </div>
        </form>
    </main>
    
    <footer class="footer">
        <div class="footer-container">
            <div class="footer-section">
                <h4>AutoConnect237</h4>
                <p>&copy; <?php echo date('Y'); ?> AutoConnect237. All rights reserved.</p>
            </div>
        </div>
    </footer>
    
    <script src="../assets/js/main.js"></script>
    <script src="../assets/js/checkout.js"></script>
    
    <script>
    // Add cart data to form before submit
    document.getElementById('checkoutForm').addEventListener('submit', function() {
        const cart = JSON.parse(localStorage.getItem('cart')) || [];
        document.getElementById('cart_data').value = JSON.stringify(cart);
    });
    </script>
</body>
</html>