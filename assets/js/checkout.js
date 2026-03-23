/**
 * CHECKOUT PAGE JAVASCRIPT
 * Handles cart display, quantity updates, and payment selection
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // DISPLAY CART ITEMS
    // ========================================
    const cartContainer = document.getElementById('cart-items');
    const subtotalElement = document.getElementById('subtotal');
    const totalElement = document.getElementById('total');
    const cartCountElements = document.querySelectorAll('.cart-count');
    
    let cart = JSON.parse(localStorage.getItem('cart')) || [];
    
    function displayCart() {
        if (!cartContainer) return;
        
        if (cart.length === 0) {
            cartContainer.innerHTML = `
                <tr>
                    <td colspan="5" class="empty-cart">
                        <i class="bi bi-cart-x"></i>
                        <p>Your cart is empty</p>
                        <a href="browse-parts.php" class="btn-primary" style="display: inline-block; padding: 0.75rem 1.5rem;">Browse Parts</a>
                    </td>
                </tr>
            `;
            updateTotals();
            return;
        }
        
        let html = '';
        cart.forEach((item, index) => {
            const itemTotal = item.price * item.quantity;
            html += `
                <tr data-index="${index}">
                    <td>
                        <div class="product-info">
                            <div class="product-icon">
                                <i class="bi bi-gear"></i>
                            </div>
                            <div>
                                <div class="product-name">${escapeHtml(item.name)}</div>
                                <small style="color: var(--text-light);">${item.price.toLocaleString()} FCFA</small>
                            </div>
                        </div>
                    </td>
                    <td>
                        <div class="quantity-control">
                            <button class="qty-btn" data-action="decr" data-index="${index}">-</button>
                            <input type="number" class="qty-input" value="${item.quantity}" min="1" data-index="${index}" style="width: 60px;">
                            <button class="qty-btn" data-action="incr" data-index="${index}">+</button>
                        </div>
                    </td>
                    <td>${itemTotal.toLocaleString()} FCFA</td>
                    <td>
                        <button class="remove-btn" data-index="${index}">
                            <i class="bi bi-trash"></i>
                        </button>
                    </td>
                </tr>
            `;
        });
        
        cartContainer.innerHTML = html;
        updateTotals();
        attachCartEvents();
    }
    
    function updateTotals() {
        const subtotal = cart.reduce((sum, item) => sum + (item.price * item.quantity), 0);
        const delivery = subtotal > 0 ? 2000 : 0;
        const total = subtotal + delivery;
        
        if (subtotalElement) subtotalElement.textContent = subtotal.toLocaleString() + ' FCFA';
        if (totalElement) totalElement.textContent = total.toLocaleString() + ' FCFA';
        
        // Update cart count
        const totalItems = cart.reduce((sum, item) => sum + item.quantity, 0);
        cartCountElements.forEach(el => {
            el.textContent = totalItems;
            if (totalItems === 0) {
                el.style.display = 'none';
            } else {
                el.style.display = 'inline-flex';
            }
        });
    }
    
    function attachCartEvents() {
        // Quantity buttons
        document.querySelectorAll('.qty-btn').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const index = parseInt(this.getAttribute('data-index'));
                const action = this.getAttribute('data-action');
                
                if (action === 'incr') {
                    cart[index].quantity += 1;
                } else if (action === 'decr' && cart[index].quantity > 1) {
                    cart[index].quantity -= 1;
                }
                
                localStorage.setItem('cart', JSON.stringify(cart));
                displayCart();
            });
        });
        
        // Quantity input
        document.querySelectorAll('.qty-input').forEach(input => {
            input.addEventListener('change', function() {
                const index = parseInt(this.getAttribute('data-index'));
                let val = parseInt(this.value);
                if (isNaN(val) || val < 1) val = 1;
                cart[index].quantity = val;
                localStorage.setItem('cart', JSON.stringify(cart));
                displayCart();
            });
        });
        
        // Remove buttons
        document.querySelectorAll('.remove-btn').forEach(btn => {
            btn.addEventListener('click', function() {
                const index = parseInt(this.getAttribute('data-index'));
                cart.splice(index, 1);
                localStorage.setItem('cart', JSON.stringify(cart));
                displayCart();
            });
        });
    }
    
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }
    
    // ========================================
    // PAYMENT METHOD SELECTION
    // ========================================
    const methodCards = document.querySelectorAll('.method-card');
    const selectedMethodInput = document.getElementById('payment_method');
    
    methodCards.forEach(card => {
        card.addEventListener('click', function() {
            methodCards.forEach(c => c.classList.remove('selected'));
            this.classList.add('selected');
            const radio = this.querySelector('input[type="radio"]');
            if (radio) radio.checked = true;
            if (selectedMethodInput) selectedMethodInput.value = radio.value;
        });
    });
    
    // ========================================
    // PLACE ORDER - HTML Form Submit (No JS redirect)
    // ========================================
    // The form action is in the HTML, no need for JS here
    
    // Display cart on load
    displayCart();
});