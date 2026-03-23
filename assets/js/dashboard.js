/**
 * Dashboard JavaScript
 * Handles interactive elements on dashboards
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ===== MOBILE SIDEBAR TOGGLE =====
    const menuToggle = document.querySelector('.menu-toggle');
    const sidebar = document.querySelector('.dashboard-sidebar');
    
    if (menuToggle && sidebar) {
        menuToggle.addEventListener('click', function() {
            sidebar.classList.toggle('show');
        });
    }
    
    // ===== PAYMENT BUTTON SIMULATION =====
    const payButtons = document.querySelectorAll('.pay-btn');
    
    payButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Get payment info
            const method = this.classList.contains('mtn') ? 'MTN Mobile Money' :
                          this.classList.contains('orange') ? 'Orange Money' : 'Cash on Delivery';
            
            const orderInfo = this.closest('.payment-card');
            let orderId = '';
            let amount = '';
            
            if (orderInfo) {
                orderId = orderInfo.querySelector('h4')?.textContent || 'Unknown Order';
                amount = orderInfo.querySelector('.payment-amount')?.textContent || 'Unknown Amount';
            }
            
            // Simulate payment processing
            this.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';
            this.disabled = true;
            
            setTimeout(() => {
                alert(🔔 SIMULATION MODE\n\nPayment of ${amount} for ${orderId}\nvia ${method}\n\nThis is a simulated payment. No real money was charged.);
                
                this.innerHTML = this.classList.contains('mtn') ? '<i class="bi bi-phone"></i> MTN' :
                                this.classList.contains('orange') ? '<i class="bi bi-phone"></i> Orange' : '<i class="bi bi-cash"></i> Cash';
                this.disabled = false;
                
                // Optional: Show success message
                showNotification('Payment simulated successfully!', 'success');
            }, 1500);
        });
    });
    
    // ===== QUICK ACTION BUTTONS =====
    const actionButtons = document.querySelectorAll('.action-btn');
    
    actionButtons.forEach(button => {
        button.addEventListener('click', function(e) {
            // For links, we don't prevent default
            // Just add a visual effect
            this.style.transform = 'scale(0.98)';
            setTimeout(() => {
                this.style.transform = '';
            }, 200);
        });
    });
    
    // ===== NOTIFICATION SYSTEM =====
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.className = notification notification-${type};
        notification.innerHTML = `
            <i class="bi bi-${type === 'success' ? 'check-circle' : 'info-circle'}"></i>
            <span>${message}</span>
            <button class="notification-close"><i class="bi bi-x"></i></button>
        `;
        
        // Add styles dynamically
        notification.style.cssText = `
            position: fixed;
            top: 20px;
            right: 20px;
            background: ${type === 'success' ? '#d4edda' : '#cce5ff'};
            color: ${type === 'success' ? '#155724' : '#004085'};
            padding: 1rem 1.5rem;
            border-radius: 8px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            display: flex;
            align-items: center;
            gap: 1rem;
            z-index: 9999;
            animation: slideIn 0.3s ease;
        `;
        
        document.body.appendChild(notification);
        
        // Close button
        notification.querySelector('.notification-close').addEventListener('click', function() {
            notification.remove();
        });
        
        // Auto remove after 5 seconds
        setTimeout(() => {
            if (notification.parentElement) {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }
        }, 5000);
    }
    
    // Add animations
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from {
                transform: translateX(100%);
                opacity: 0;
            }
            to {
                transform: translateX(0);
                opacity: 1;
            }
        }
        
        @keyframes slideOut {
            from {
                transform: translateX(0);
                opacity: 1;
            }
            to {
                transform: translateX(100%);
                opacity: 0;
            }
        }
        
        .notification-close {
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            margin-left: auto;
            opacity: 0.5;
            transition: opacity 0.3s;
        }
        
        .notification-close:hover {
            opacity: 1;
        }
    `;
    document.head.appendChild(style);
    
    // ===== LOADING STATE FOR TABLES =====
    // This is just for demo - remove in production
    if (window.location.href.includes('demo')) {
        simulateLoading();
    }
    
    function simulateLoading() {
        const tables = document.querySelectorAll('table');
        tables.forEach(table => {
            table.style.opacity = '0.5';
            setTimeout(() => {
                table.style.opacity = '1';
            }, 1000);
        });
    }

    // ========================================
// PAYMENT HISTORY INTERACTIONS
// Handle receipt viewing and payment status
// ========================================

// Handle receipt view clicks
document.querySelectorAll('.view-receipt').forEach(function(button) {
    button.addEventListener('click', function(e) {
        e.preventDefault();
        const paymentId = this.getAttribute('data-payment-id');
        const ref = this.getAttribute('data-ref');
        
        // Show loading state
        const originalText = this.innerHTML;
        this.innerHTML = '<i class="bi bi-hourglass-split"></i> Loading...';
        this.disabled = true;
        
        // Simulate loading
        setTimeout(function() {
            window.open('../receipt.php?payment_id=${paymentId}&ref=${ref}', '_blank');
            button.innerHTML = originalText;
            button.disabled = false;
        }, 500);
    });
});

// Auto-refresh payment status (simulated)
function checkPaymentStatus(paymentId) {
    // In a real app, this would AJAX to server
    console.log('Checking status for payment:', paymentId);
}

// Highlight new payments
function highlightNewPayments() {
    const rows = document.querySelectorAll('tbody tr');
    rows.forEach(function(row) {
        const dateCell = row.querySelector('td:first-child');
        if (dateCell) {
            const paymentDate = new Date(dateCell.textContent);
            const today = new Date();
            const diffTime = today - paymentDate;
            const diffDays = diffTime / (1000 * 60 * 60 * 24);
            
            if (diffDays < 1) {
                row.style.backgroundColor = 'rgba(230, 126, 34, 0.05)';
            }
        }
    });
}

// Call highlight function when page loads
setTimeout(highlightNewPayments, 500);
});