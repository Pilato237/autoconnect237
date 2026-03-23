
//   VENDOR DASHBOARD JAVASCRIPT
//   Handles all interactive elements for vendor dashboard
//   CORRECTED VERSION - All syntax errors fixed
 

document.addEventListener('DOMContentLoaded', function() {
    
    
    // STOCK MANAGEMENT BUTTONS
    // Handle edit stock, delete part, and restock actions

    const editStockButtons = document.querySelectorAll('.edit-stock');
    const deletePartButtons = document.querySelectorAll('.delete-part');
    const restockButtons = document.querySelectorAll('.restock');
    
    // Handle Edit Stock button click
    editStockButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const partId = this.getAttribute('data-part-id');
            const partName = this.getAttribute('data-part-name');
            const currentStock = this.getAttribute('data-current-stock');
            
            // Show prompt to enter new stock quantity
            const newStock = prompt('Update stock for ${partName}\nCurrent stock: ${currentStock}', currentStock);
            
            if (newStock !== null && !isNaN(newStock) && newStock >= 0) {
                // Show loading state
                showLoading(this, 'Updating...');
                
                // Simulate AJAX request
                setTimeout(function() {
                    // Find the row and update stock display
                    const row = button.closest('tr');
                    if (row) {
                        const stockCell = row.querySelector('.stock-level');
                        if (stockCell) {
                            // Update stock value
                            stockCell.textContent = newStock + ' units';
                            
                            // Update stock level class based on new quantity
                            stockCell.className = 'stock-level';
                            if (newStock == 0) {
                                stockCell.classList.add('stock-out');
                            } else if (newStock < 5) {
                                stockCell.classList.add('stock-critical');
                            } else if (newStock < 10) {
                                stockCell.classList.add('stock-low');
                            } else {
                                stockCell.classList.add('stock-normal');
                            }
                        }
                    }
                    
                    showNotification('Stock for ${partName} updated to ${newStock} units', 'success');
                }, 1000);
            }
        });
    });
    
    // Handle Delete Part button click
    deletePartButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const partId = this.getAttribute('data-part-id');
            const partName = this.getAttribute('data-part-name');
            
            // Confirm deletion
            if (confirm('Are you sure you want to delete ${partName}? This action cannot be undone.')) {
                // Show loading state
                showLoading(this, 'Deleting...');
                
                // Simulate AJAX request
                setTimeout(function() {
                    // Remove the row from table
                    const row = button.closest('tr');
                    if (row) {
                        row.style.animation = 'fadeOut 0.3s ease';
                        setTimeout(function() {
                            if (row.parentElement) {
                                row.remove();
                                
                                // Update total parts count in stats
                                updateTotalPartsCount();
                            }
                        }, 300);
                    }
                    
                    showNotification('${partName} has been deleted', 'info');
                }, 1000);
            }
        });
    });
    
    // Handle Restock button click
    restockButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const partId = this.getAttribute('data-part-id');
            const partName = this.getAttribute('data-part-name');
            
            // Show prompt for restock quantity
            const addQuantity = prompt('Restock ${partName}\nEnter quantity to add:', '10');
            
            if (addQuantity !== null && !isNaN(addQuantity) && addQuantity > 0) {
                // Show loading state
                showLoading(this, 'Restocking...');
                
                // Simulate AJAX request
                setTimeout(function() {
                    const row = button.closest('tr');
                    if (row) {
                        const stockCell = row.querySelector('.stock-level');
                        if (stockCell) {
                            // Get current stock (extract number from text)
                            let currentText = stockCell.textContent;
                            let currentStock = parseInt(currentText) || 0;
                            
                            // Calculate new stock
                            let newStock = currentStock + parseInt(addQuantity);
                            
                            // Update display
                            stockCell.textContent = newStock + ' units';
                            
                            // Update stock level class
                            stockCell.className = 'stock-level';
                            if (newStock < 5) {
                                stockCell.classList.add('stock-critical');
                            } else if (newStock < 10) {
                                stockCell.classList.add('stock-low');
                            } else {
                                stockCell.classList.add('stock-normal');
                            }
                        }
                    }
                    
                    showNotification('Added ${addQuantity} units to ${partName}', 'success');
                }, 1000);
            }
        });
    });
    
    
    // ORDER MANAGEMENT BUTTONS
    // Handle process order, mark as shipped, complete order

    const processOrderButtons = document.querySelectorAll('.process-order');
    const shipOrderButtons = document.querySelectorAll('.ship-order');
    const completeOrderButtons = document.querySelectorAll('.complete-order');
    const viewOrderButtons = document.querySelectorAll('.view-order');
    
    // Handle Process Order button click
    processOrderButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const orderId = this.getAttribute('data-order-id');
            
            // Show loading state
            showLoading(this, 'Processing...');
            
            setTimeout(function() {
                // Update UI
                const orderItem = button.closest('.order-item');
                if (orderItem) {
                    const statusSpan = orderItem.querySelector('.order-status');
                    if (statusSpan) {
                        statusSpan.className = 'order-status order-processing';
                        statusSpan.textContent = 'Processing';
                    }
                    
                    // Replace buttons with new actions
                    const actionsDiv = orderItem.querySelector('.order-actions');
                    if (actionsDiv) {
                        actionsDiv.innerHTML = `
                            <button class="btn-sm btn-primary ship-order" data-order-id="${orderId}">
                                <i class="bi bi-truck"></i> Mark as Shipped
                            </button>
                            <button class="btn-sm btn-outline view-order" data-order-id="${orderId}">
                                <i class="bi bi-eye"></i> View
                            </button>
                        `;
                    }
                }
                
                showNotification('Order #${orderId} is now being processed', 'success');
            }, 1000);
        });
    });
    
    // Handle Ship Order button click
    shipOrderButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const orderId = this.getAttribute('data-order-id');
            
            // Show loading state
            showLoading(this, 'Shipping...');
            
            setTimeout(function() {
                // Update UI
                const orderItem = button.closest('.order-item');
                if (orderItem) {
                    const statusSpan = orderItem.querySelector('.order-status');
                    if (statusSpan) {
                        statusSpan.className = 'order-status order-completed';
                        statusSpan.textContent = 'Shipped';
                    }
                    
                    // Replace buttons with new actions
                    const actionsDiv = orderItem.querySelector('.order-actions');
                    if (actionsDiv) {
                        actionsDiv.innerHTML = `
                            <span class="btn-sm btn-outline disabled">
                                <i class="bi bi-check-circle"></i> Shipped
                            </span>
                            <button class="btn-sm btn-outline view-order" data-order-id="${orderId}">
                                <i class="bi bi-eye"></i> View
                            </button>
                        `;
                    }
                }
                
                showNotification('Order #${orderId} has been marked as shipped', 'success');
            }, 1000);
        });
    });
    
    // Handle View Order button click
    viewOrderButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const orderId = this.getAttribute('data-order-id');
            showNotification('Viewing order #${orderId} - Feature coming soon!', 'info');
        });
    });
    
    
    // HELPER FUNCTIONS
    
    
    /**
     * Show loading state on button
     * @param {HTMLElement} button - The button to show loading on
     * @param {string} text - Loading text to display
     */
    function showLoading(button, text) {
        // Store original text
        const originalText = button.innerHTML;
        
        // Disable button and show loading
        button.disabled = true;
        button.innerHTML = '<i class="bi bi-hourglass-split"></i> ' + text;
        
        // Store original text to restore later
        button.setAttribute('data-original-text', originalText);
        
        // Restore after 1 second (simulated)
        setTimeout(function() {
            button.disabled = false;
            button.innerHTML = button.getAttribute('data-original-text');
        }, 1000);
    }
    
    /**
     * Update total parts count in stats card
     */
    function updateTotalPartsCount() {
        const totalPartsElement = document.querySelector('.stat-card .stat-number');
        if (totalPartsElement) {
            // Get current count
            let currentText = totalPartsElement.textContent;
            let currentCount = parseInt(currentText) || 0;
            
            // Decrease by 1
            let newCount = currentCount - 1;
            
            // Update display
            totalPartsElement.textContent = newCount;
        }
    }
    
    /**
     * Show notification message
     * @param {string} message - Message to display
     * @param {string} type - Type of notification (success, error, info, warning)
     */
    function showNotification(message, type) {
        // Set default type if not provided
        if (!type) type = 'info';
        
        // Create notification element
        const notification = document.createElement('div');
        notification.className = 'notification notification-' + type;
        
        // Set colors based on type
        let bgColor, textColor, icon;
        if (type === 'success') {
            bgColor = '#d4edda';
            textColor = '#155724';
            icon = 'check-circle';
        } else if (type === 'error') {
            bgColor = '#f8d7da';
            textColor = '#721c24';
            icon = 'exclamation-circle';
        } else if (type === 'warning') {
            bgColor = '#fff3cd';
            textColor = '#856404';
            icon = 'exclamation-triangle';
        } else {
            bgColor = '#cce5ff';
            textColor = '#004085';
            icon = 'info-circle';
        }
        
        // Style the notification
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${bgColor};
            color: ${textColor};
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 1rem;
            z-index: 9999;
            animation: slideIn 0.3s ease;
            max-width: 400px;
        `;
        
        notification.innerHTML = `
            <i class="bi bi-${icon}" style="font-size: 1.2rem;"></i>
            <span style="flex: 1;">${message}</span>
            <button class="notification-close" style="background:none; border:none; font-size:1.2rem; cursor:pointer; margin-left:auto; color:${textColor};">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Close button functionality
        const closeBtn = notification.querySelector('.notification-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                notification.remove();
            });
        }
        
        // Auto remove after 4 seconds
        setTimeout(function() {
            if (notification.parentElement) {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(function() {
                    if (notification.parentElement) {
                        notification.remove();
                    }
                }, 300);
            }
        }, 4000);
    }
    
    // Add animation styles if not already present
    if (!document.querySelector('#dashboard-animations')) {
        const style = document.createElement('style');
        style.id = 'dashboard-animations';
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(100%); opacity: 1; }
                to { transform: translateX(0); opacity: 0; }
            }
            @keyframes fadeOut {
                from { opacity: 1; }
                to { opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }

    // ========================================
// PAYMENT & ORDER INTERACTIONS
// Handle payment processing and order management
// ========================================

// Handle Mark as Shipped button click
const shipButtons = document.querySelectorAll('.mark-shipped');
shipButtons.forEach(button => {
    button.addEventListener('click', function(e) {
        e.preventDefault();
        
        const orderId = this.getAttribute('data-order-id');
        
        if (confirm('Mark order #${orderId} as shipped?')) {
            showLoading(this, 'Updating...');
            
            setTimeout(() => {
                // Update UI
                const orderItem = this.closest('.order-item');
                if (orderItem) {
                    const statusSpan = orderItem.querySelector('.order-status');
                    if (statusSpan) {
                        statusSpan.className = 'order-status order-completed';
                        statusSpan.innerHTML = '<i class="bi bi-check-circle"></i> Shipped';
                    }
                    
                    // Replace buttons
                    const actionsDiv = orderItem.querySelector('.order-actions');
                    if (actionsDiv) {
                        actionsDiv.innerHTML = `
                            <span class="btn-sm btn-outline disabled">
                                <i class="bi bi-check-circle"></i> Shipped
                            </span>
                            <button class="btn-sm btn-outline view-order" data-order-id="${orderId}">
                                <i class="bi bi-eye"></i> View
                            </button>
                            <a href="../receipt.php?order_id=${orderId}" class="btn-sm btn-outline" target="_blank">
                                <i class="bi bi-file-text"></i> Receipt
                            </a>
                        `;
                    }
                }
                
                showNotification('Order #${orderId} marked as shipped', 'success');
            }, 1000);
        }
    });
});

// Handle payment method filter (if you add filters later)
function filterByPaymentMethod(method) {
    const orders = document.querySelectorAll('.order-item');
    orders.forEach(order => {
        const methodSpan = order.querySelector('h4 span');
        if (methodSpan) {
            const orderMethod = methodSpan.textContent.includes('MTN') ? 'mtn' :
                               methodSpan.textContent.includes('Orange') ? 'orange' : 'other';
            
            if (method === 'all' || orderMethod === method) {
                order.style.display = 'flex';
            } else {
                order.style.display = 'none';
            }
        }
    });
}

// Calculate total sales from displayed orders
function calculateDisplayedSales() {
    let total = 0;
    document.querySelectorAll('.order-item').forEach(order => {
        if (order.style.display !== 'none') {
            const amountSpan = order.querySelector('.order-info p strong');
            if (amountSpan) {
                const amount = parseInt(amountSpan.textContent.replace(/[^0-9]/g, '')) || 0;
                total += amount;
            }
        }
    });
    return total;
}

// Export sales data (simulated)
document.querySelector('.section-header a[href="#"]')?.addEventListener('click', function(e) {
    e.preventDefault();
    if (this.textContent.includes('Report')) {
        showNotification('Sales report downloaded (simulated)', 'success');
    }
});

// Auto-refresh payment stats (simulated)
setInterval(() => {
    console.log('Refreshing payment stats...');
    // In real app, would AJAX to server
}, 60000);
});