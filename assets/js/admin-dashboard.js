/**
 * ADMIN DASHBOARD JAVASCRIPT
 * Handles all admin interactions, filters, and data management
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // FILTER HANDLING
    // ========================================
    const filterForm = document.getElementById('filter-form');
    if (filterForm) {
        filterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            applyFilters();
        });
    }
    
    function applyFilters() {
        const status = document.getElementById('filter-status')?.value;
        const method = document.getElementById('filter-method')?.value;
        const dateFrom = document.getElementById('date-from')?.value;
        const dateTo = document.getElementById('date-to')?.value;
        
        // Show loading state
        showNotification('Applying filters...', 'info');
        
        // In real app, this would reload data via AJAX
        setTimeout(() => {
            showNotification('Filters applied', 'success');
        }, 500);
    }
    
    // ========================================
    // PAYMENT ACTION HANDLING
    // ========================================
    
    // View payment details
    document.querySelectorAll('.view-payment').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const paymentId = this.getAttribute('data-payment-id');
            showPaymentDetails(paymentId);
        });
    });
    
    // Verify payment
    document.querySelectorAll('.verify-payment').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const paymentId = this.getAttribute('data-payment-id');
            verifyPayment(paymentId, this);
        });
    });
    
    // Mark as failed
    document.querySelectorAll('.fail-payment').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const paymentId = this.getAttribute('data-payment-id');
            failPayment(paymentId, this);
        });
    });
    
    function showPaymentDetails(paymentId) {
        // In real app, this would open a modal with details
        showNotification(Loading payment #${paymentId} details..., 'info');
        
        setTimeout(() => {
            // Simulated modal
            alert(Payment #${paymentId} details:\nAmount: 25,000 FCFA\nMethod: MTN MoMo\nStatus: Success\nCustomer: John Doe);
        }, 500);
    }
    
    function verifyPayment(paymentId, button) {
        if (confirm(Mark payment #${paymentId} as verified?)) {
            showLoading(button, 'Verifying...');
            
            setTimeout(() => {
                // Update row status
                const row = button.closest('tr');
                if (row) {
                    const statusCell = row.querySelector('.status-badge');
                    if (statusCell) {
                        statusCell.className = 'status-badge status-success';
                        statusCell.textContent = 'Verified';
                    }
                    
                    // Remove action buttons
                    const actionCell = row.querySelector('td:last-child');
                    if (actionCell) {
                        actionCell.innerHTML = '<span class="badge badge-success">Verified</span>';
                    }
                }
                
                showNotification(Payment #${paymentId} verified, 'success');
                updatePaymentStats();
            }, 1000);
        }
    }
    
    function failPayment(paymentId, button) {
        if (confirm(Mark payment #${paymentId} as failed?)) {
            showLoading(button, 'Processing...');
            
            setTimeout(() => {
                const row = button.closest('tr');
                if (row) {
                    const statusCell = row.querySelector('.status-badge');
                    if (statusCell) {
                        statusCell.className = 'status-badge status-failed';
                        statusCell.textContent = 'Failed';
                    }
                }
                
                showNotification(Payment #${paymentId} marked as failed, 'warning');
                updatePaymentStats();
            }, 1000);
        }
    }
    
    // ========================================
    // USER MANAGEMENT
    // ========================================
    
    // Suspend user
    document.querySelectorAll('.suspend-user').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const userId = this.getAttribute('data-user-id');
            suspendUser(userId, this);
        });
    });
    
    // Delete user
    document.querySelectorAll('.delete-user').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            const userId = this.getAttribute('data-user-id');
            deleteUser(userId, this);
        });
    });
    
    function suspendUser(userId, button) {
        if (confirm(Suspend user #${userId}? They will not be able to log in.)) {
            showLoading(button, 'Processing...');
            
            setTimeout(() => {
                const row = button.closest('tr');
                if (row) {
                    row.style.opacity = '0.5';
                    const statusCell = row.querySelector('.status-badge');
                    if (statusCell) {
                        statusCell.className = 'status-badge status-failed';
                        statusCell.textContent = 'Suspended';
                    }
                }
                
                showNotification(User #${userId} suspended, 'warning');
            }, 1000);
        }
    }
    
    function deleteUser(userId, button) {
        if (confirm(⚠️ PERMANENT ACTION: Delete user #${userId}? This cannot be undone.)) {
            showLoading(button, 'Deleting...');
            
            setTimeout(() => {
                const row = button.closest('tr');
                if (row) {
                    row.style.animation = 'fadeOut 0.3s ease';
                    setTimeout(() => row.remove(), 300);
                }
                
                showNotification(User #${userId} deleted, 'error');
                updateUserStats();
            }, 1000);
        }
    }
    
    // ========================================
    // STATS UPDATES
    // ========================================
    
    function updatePaymentStats() {
        // In real app, this would recalculate stats
        console.log('Updating payment statistics...');
    }
    
    function updateUserStats() {
        const userCountElement = document.querySelector('.stat-card .stat-number');
        if (userCountElement) {
            let count = parseInt(userCountElement.textContent) || 0;
            userCountElement.textContent = count - 1;
        }
    }
    
    // ========================================
    // REPORT GENERATION
    // ========================================
    
    document.querySelectorAll('.generate-report').forEach(button => {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            generateReport(this.getAttribute('data-report-type'));
        });
    });
    
    function generateReport(type) {
        showLoading(document.querySelector('.generate-report'), 'Generating...');
        
        setTimeout(() => {
            showNotification(${type} report generated (simulated), 'success');
            
            // Simulate download
            const link = document.createElement('a');
            link.href = '#';
            link.click();
        }, 1500);
    }
    
    // ========================================
    // HELPER FUNCTIONS
    // ========================================
    
    function showLoading(button, text) {
        const originalText = button.innerHTML;
        button.disabled = true;
        button.innerHTML = <i class="bi bi-hourglass-split"></i> ${text};
        button.setAttribute('data-original-text', originalText);
        
        setTimeout(() => {
            button.disabled = false;
            button.innerHTML = button.getAttribute('data-original-text');
        }, 1000);
    }
    
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        
        let bgColor, textColor, icon;
        switch(type) {
            case 'success':
                bgColor = '#d4edda';
                textColor = '#155724';
                icon = 'check-circle';
                break;
            case 'error':
                bgColor = '#f8d7da';
                textColor = '#721c24';
                icon = 'exclamation-circle';
                break;
            case 'warning':
                bgColor = '#fff3cd';
                textColor = '#856404';
                icon = 'exclamation-triangle';
                break;
            default:
                bgColor = '#cce5ff';
                textColor = '#004085';
                icon = 'info-circle';
        }
        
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
            <button class="notification-close" style="background:none; border:none; font-size:1.2rem; cursor:pointer; color:${textColor};">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        notification.querySelector('.notification-close').addEventListener('click', () => notification.remove());
        
        setTimeout(() => {
            if (notification.parentElement) {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(() => notification.remove(), 300);
            }
        }, 4000);
    }
    
    // Add animation styles
    if (!document.getElementById('admin-animations')) {
        const style = document.createElement('style');
        style.id = 'admin-animations';
        style.textContent = `
            @keyframes slideIn {
                from { transform: translateX(100%); opacity: 0; }
                to { transform: translateX(0); opacity: 1; }
            }
            @keyframes slideOut {
                from { transform: translateX(0); opacity: 1; }
                to { transform: translateX(100%); opacity: 0; }
            }
            @keyframes fadeOut {
                from { opacity: 1; }
                to { opacity: 0; }
            }
        `;
        document.head.appendChild(style);
    }
});