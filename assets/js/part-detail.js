/**
 * PART DETAIL PAGE JAVASCRIPT
 * Handles quantity selector and add to cart
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // QUANTITY SELECTOR
    // ========================================
    const qtyInput = document.getElementById('quantity');
    const qtyMinus = document.getElementById('qtyMinus');
    const qtyPlus = document.getElementById('qtyPlus');
    
    if (qtyMinus && qtyPlus && qtyInput) {
        qtyMinus.addEventListener('click', function() {
            let val = parseInt(qtyInput.value);
            if (val > 1) {
                qtyInput.value = val - 1;
            }
        });
        
        qtyPlus.addEventListener('click', function() {
            let val = parseInt(qtyInput.value);
            let max = parseInt(qtyInput.getAttribute('max')) || 99;
            if (val < max) {
                qtyInput.value = val + 1;
            }
        });
        
        qtyInput.addEventListener('change', function() {
            let val = parseInt(this.value);
            let min = parseInt(this.getAttribute('min')) || 1;
            let max = parseInt(this.getAttribute('max')) || 99;
            
            if (isNaN(val) || val < min) {
                this.value = min;
            } else if (val > max) {
                this.value = max;
            }
        });
    }
    
    // ========================================
    // ADD TO CART
    // ========================================
    const addToCartBtn = document.getElementById('addToCartBtn');
    
    if (addToCartBtn) {
        addToCartBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const partId = this.getAttribute('data-part-id');
            const partName = this.getAttribute('data-part-name');
            const partPrice = parseFloat(this.getAttribute('data-part-price'));
            const quantity = parseInt(document.getElementById('quantity').value);
            const stock = parseInt(this.getAttribute('data-stock'));
            
            if (stock === 0) {
                alert('This part is out of stock');
                return;
            }
            
            if (quantity > stock) {
                alert('Only ${stock} units available in stock');
                return;
            }
            
            // Get existing cart from localStorage
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            
            // Check if item already in cart
            const existingItem = cart.find(item => item.id == partId);
            
            if (existingItem) {
                existingItem.quantity += quantity;
            } else {
                cart.push({
                    id: partId,
                    name: partName,
                    price: partPrice,
                    quantity: quantity,
                    image: 'assets/images/part-placeholder.png'
                });
            }
            
            // Save to localStorage
            localStorage.setItem('cart', JSON.stringify(cart));
            
            // Update cart count
            updateCartCount();
            
            // Show notification
            showNotification('${quantity} x ${partName} added to cart!', 'success');
        });
    }
    
    // ========================================
    // BUY NOW
    // ========================================
    const buyNowBtn = document.getElementById('buyNowBtn');
    
    if (buyNowBtn) {
        buyNowBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const partId = this.getAttribute('data-part-id');
            const partName = this.getAttribute('data-part-name');
            const partPrice = parseFloat(this.getAttribute('data-part-price'));
            const quantity = parseInt(document.getElementById('quantity').value);
            const stock = parseInt(this.getAttribute('data-stock'));
            
            if (stock === 0) {
                alert('This part is out of stock');
                return;
            }
            
            if (quantity > stock) {
                alert('Only ${stock} units available in stock');
                return;
            }
            
            // Clear cart and add this item
            let cart = [{
                id: partId,
                name: partName,
                price: partPrice,
                quantity: quantity,
                image: 'assets/images/part-placeholder.png'
            }];
            
            localStorage.setItem('cart', JSON.stringify(cart));
            updateCartCount();
            
            // Redirect to checkout
            window.location.href = 'checkout.php';
        });
    }
    
    // ========================================
    // UPDATE CART COUNT
    // ========================================
    function updateCartCount() {
        const cart = JSON.parse(localStorage.getItem('cart')) || [];
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        
        const cartCountElements = document.querySelectorAll('.cart-count');
        cartCountElements.forEach(el => {
            el.textContent = totalItems;
            if (totalItems === 0) {
                el.style.display = 'none';
            } else {
                el.style.display = 'inline-flex';
            }
        });
    }
    
    // ========================================
    // SHOW NOTIFICATION
    // ========================================
    function showNotification(message, type) {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            bottom: 20px;
            right: 20px;
            background: ${type === 'success' ? '#d4edda' : '#cce5ff'};
            color: ${type === 'success' ? '#155724' : '#004085'};
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            z-index: 9999;
            animation: slideIn 0.3s ease;
        `;
        notification.innerHTML = `
            <i class="bi bi-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
            ${message}
        `;
        document.body.appendChild(notification);
        setTimeout(() => notification.remove(), 3000);
    }
    
    // Initialize cart count
    updateCartCount();
    
    // Add animation style
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
});