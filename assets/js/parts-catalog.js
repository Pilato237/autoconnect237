/**
 * PARTS CATALOG JAVASCRIPT
 * Handles filtering, sorting, and add to cart
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // ADD TO CART FUNCTIONALITY
    // ========================================
    document.querySelectorAll('.btn-cart').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const partId = this.getAttribute('data-part-id');
            const partName = this.getAttribute('data-part-name');
            const partPrice = this.getAttribute('data-part-price');
            const stock = this.getAttribute('data-stock');
            
            if (stock == 0) {
                alert('This part is out of stock');
                return;
            }
            
            // Get current cart from localStorage
            let cart = JSON.parse(localStorage.getItem('cart')) || [];
            
            // Check if item already in cart
            const existingItem = cart.find(item => item.id == partId);
            
            if (existingItem) {
                existingItem.quantity += 1;
            } else {
                cart.push({
                    id: partId,
                    name: partName,
                    price: parseFloat(partPrice),
                    quantity: 1,
                    image: 'assets/images/part-placeholder.png'
                });
            }
            
            // Save to localStorage
            localStorage.setItem('cart', JSON.stringify(cart));
            
            // Update cart count
            updateCartCount();
            
            // Show notification
            showNotification('${partName} added to cart!', 'success');
        });
    });
    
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
    
    // ========================================
    // FILTER FORM SUBMIT
    // ========================================
    const filterForm = document.getElementById('filterForm');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('.btn-filter');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Searching...';
                submitBtn.disabled = true;
            }
        });
    }
    
    // ========================================
    // RESET FILTERS
    // ========================================
    const resetBtn = document.querySelector('.btn-reset');
    if (resetBtn) {
        resetBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.location.href = 'browse-parts.php';
        });
    }
    
    // ========================================
    // SORT DROPDOWN
    // ========================================
    const sortDropdown = document.getElementById('sort');
    if (sortDropdown) {
        sortDropdown.addEventListener('change', function() {
            const url = new URL(window.location.href);
            url.searchParams.set('sort', this.value);
            window.location.href = url.toString();
        });
    }
    
    // Initialize cart count on load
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