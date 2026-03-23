/**
 * MECHANIC DASHBOARD JAVASCRIPT
 * Handles all interactive elements for mechanic dashboard
 * CORRECTED VERSION - All syntax errors fixed
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // APPOINTMENT ACTION BUTTONS (Accept/Decline/Start/Complete)
    // These simulate the mechanic's ability to manage appointments
    // ========================================
    const acceptButtons = document.querySelectorAll('.accept-booking');
    const declineButtons = document.querySelectorAll('.decline-booking');
    const startButtons = document.querySelectorAll('.start-service');
    const completeButtons = document.querySelectorAll('.complete-service');
    const viewButtons = document.querySelectorAll('.view-details');
    
    // Handle Accept button click
    acceptButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Get booking ID from data attribute
            const bookingId = this.getAttribute('data-booking-id');
            const row = this.closest('tr');
            
            // Show confirmation dialog
            if (confirm('Accept this appointment request?')) {
                // Simulate AJAX request (in real app, this would send to server)
                showLoading(this, 'Accepting...');
                
                setTimeout(function() {
                    // Update UI to show accepted
                    updateBookingStatus(row, 'confirmed');
                    showNotification('Appointment accepted successfully!', 'success');
                }, 1000);
            }
        });
    });
    
    // Handle Decline button click
    declineButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const bookingId = this.getAttribute('data-booking-id');
            const row = this.closest('tr');
            
            // Ask for reason (optional)
            const reason = prompt('Please provide a reason for declining (optional):');
            
            if (confirm('Decline this appointment request?')) {
                showLoading(this, 'Declining...');
                
                setTimeout(function() {
                    // Remove row or show declined
                    if (row) {
                        row.style.opacity = '0.5';
                    }
                    updateBookingStatus(row, 'cancelled', reason);
                    showNotification('Appointment declined', 'info');
                }, 1000);
            }
        });
    });
    
    // Handle Start Service button click
    startButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (confirm('Start this service now?')) {
                showLoading(this, 'Starting...');
                
                setTimeout(function() {
                    const row = button.closest('tr');
                    updateBookingStatus(row, 'in-progress');
                    showNotification('Service started!', 'success');
                }, 1000);
            }
        });
    });
    
    // Handle Complete Service button click
    completeButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (confirm('Mark this service as completed?')) {
                showLoading(this, 'Completing...');
                
                setTimeout(function() {
                    const row = button.closest('tr');
                    updateBookingStatus(row, 'completed');
                    showNotification('Service completed!', 'success');
                    
                    // Update earnings stat (simulated)
                    updateEarnings();
                }, 1000);
            }
        });
    });
    
    // Handle View Details button click
    viewButtons.forEach(function(button) {
        button.addEventListener('click', function(e) {
            e.preventDefault();
            
            const bookingId = this.getAttribute('data-booking-id');
            // In a real app, this would open a modal or redirect to details page
            showNotification('Viewing booking details - Feature coming soon!', 'info');
        });
    });
    
    // ========================================
    // HELPER FUNCTIONS
    // ========================================
    
    /**
     * Update booking status in the UI
     * @param {HTMLElement} row - The table row containing the booking
     * @param {string} status - New status (confirmed, cancelled, in-progress, completed)
     * @param {string} reason - Optional reason for cancellation
     */
    function updateBookingStatus(row, status, reason) {
        // Check if row exists
        if (!row) {
            console.error('Row is null or undefined');
            return;
        }
        
        // Find status cell
        const statusCell = row.querySelector('.status-badge');
        const actionCell = row.querySelector('td:last-child');
        
        if (statusCell) {
            // Update status badge
            statusCell.className = 'status-badge status-' + status;
            
            // Capitalize first letter of status
            let displayStatus = status.charAt(0).toUpperCase() + status.slice(1);
            if (status === 'in-progress') {
                displayStatus = 'In Progress';
            }
            statusCell.textContent = displayStatus;
        }
        
        if (actionCell) {
            // Update action buttons based on new status
            let actionHtml = '';
            
            if (status === 'confirmed') {
                actionHtml = `
                    <button class="btn-sm btn-primary start-service" data-booking-id="${row.getAttribute('data-booking-id')}">
                        <i class="bi bi-play"></i> Start
                    </button>
                    <button class="btn-sm btn-outline view-details" data-booking-id="${row.getAttribute('data-booking-id')}">
                        <i class="bi bi-eye"></i> Details
                    </button>
                `;
            } else if (status === 'in-progress') {
                actionHtml = `
                    <button class="btn-sm btn-success complete-service" data-booking-id="${row.getAttribute('data-booking-id')}">
                        <i class="bi bi-check"></i> Complete
                    </button>
                    <button class="btn-sm btn-outline view-details" data-booking-id="${row.getAttribute('data-booking-id')}">
                        <i class="bi bi-eye"></i> Details
                    </button>
                `;
            } else if (status === 'completed') {
                actionHtml = `
                    <button class="btn-sm btn-outline view-details" data-booking-id="${row.getAttribute('data-booking-id')}">
                        <i class="bi bi-eye"></i> View
                    </button>
                `;
            } else if (status === 'cancelled') {
                actionHtml = `
                    <span class="text-muted">Cancelled</span>
                    ${reason ? '<br><small>' + reason + '</small>' : ''}
                `;
            }
            
            actionCell.innerHTML = actionHtml;
        }
    }
    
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
     * Simulate updating earnings stat
     */
    function updateEarnings() {
        const earningsElement = document.querySelector('.stat-card .stat-number');
        
        if (earningsElement) {
            // Get current earnings (remove non-numeric characters)
            let currentText = earningsElement.textContent;
            let currentEarnings = parseInt(currentText.replace(/[^0-9]/g, '')) || 0;
            
            // Add 5000 FCFA per job
            let newEarnings = currentEarnings + 5000;
            
            // Format with thousand separator
            earningsElement.textContent = newEarnings.toLocaleString() + ' FCFA';
        }
    }
    
    /**
     * Show notification message
     * @param {string} message - Message to display
     * @param {string} type - Type of notification (success, error, info)
     */
    function showNotification(message, type) {
        // Set default type if not provided
        if (!type) type = 'info';
        
        // Create notification element
        const notification = document.createElement('div');
        notification.className = 'notification notification-' + type;
        
        // Set background color based on type
        let bgColor, textColor, icon;
        if (type === 'success') {
            bgColor = '#d4edda';
            textColor = '#155724';
            icon = 'check-circle';
        } else if (type === 'error') {
            bgColor = '#f8d7da';
            textColor = '#721c24';
            icon = 'exclamation-circle';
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
        `;
        
        notification.innerHTML = `
            <i class="bi bi-${icon}"></i>
            <span>${message}</span>
            <button class="notification-close" style="background:none; border:none; font-size:1.2rem; cursor:pointer; margin-left:auto;">&times;</button>
        `;
        
        document.body.appendChild(notification);
        
        // Close button functionality
        const closeBtn = notification.querySelector('.notification-close');
        if (closeBtn) {
            closeBtn.addEventListener('click', function() {
                notification.remove();
            });
        }
        
        // Auto remove after 3 seconds
        setTimeout(function() {
            if (notification.parentElement) {
                notification.style.animation = 'slideOut 0.3s ease';
                setTimeout(function() {
                    if (notification.parentElement) {
                        notification.remove();
                    }
                }, 300);
            }
        }, 3000);
    }
    
    // ========================================
    // ADD ANIMATION STYLES
    // ========================================
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
    `;
    document.head.appendChild(style);

  // Handle Withdraw Earnings button click
const withdrawBtn = document.querySelector('.action-btn .bi-cash-stack')?.closest('a');
if (withdrawBtn) {
    withdrawBtn.addEventListener('click', function(e) {
        e.preventDefault();
        
        // Get current earnings from the stats
        const earningsElement = document.querySelector('.stat-card .stat-number');
        let currentEarnings = 0;
        if (earningsElement) {
            const earningsText = earningsElement.textContent;
            currentEarnings = parseInt(earningsText.replace(/[^0-9]/g, '')) || 0;
        }
        
        if (currentEarnings === 0) {
            showNotification('No earnings available to withdraw', 'warning');
            return;
        }
        
        // Show withdrawal options - FIXED VERSION
        const maxWithdraw = Math.min(currentEarnings, 50000);
        const withdrawAmount = prompt(
            'Your available balance: ${currentEarnings.toLocaleString()} FCFA\n' +
           'Enter amount to withdraw (minimum 5000 FCFA, max ${maxWithdraw.toLocaleString()} FCFA):',
            maxWithdraw
        );
        
        if (withdrawAmount && !isNaN(withdrawAmount) && withdrawAmount >= 5000 && withdrawAmount <= maxWithdraw) {
            showLoading(this, 'Processing...');
            
            setTimeout(() => {
                showNotification(
                    `Withdrawal request for ${Number(withdrawAmount).toLocaleString()} FCFA submitted successfully! ` +
                    '(Simulated - no real transaction)',
                    'success'
                );
            }, 1500);
        } else if (withdrawAmount) {
            showNotification('Invalid amount. Must be between 5000 and ' + maxWithdraw.toLocaleString(), 'error');
        }
    });
}

// Handle payment row clicks (view details)
document.querySelectorAll('.payments-table tbody tr').forEach(row => {
    row.addEventListener('click', function() {
        const paymentId = this.getAttribute('data-payment-id');
        if (paymentId) {
            showNotification('Viewing payment #${paymentId} - Feature coming soon', 'info');
        }
    });
});

// Calculate total earnings from completed jobs
function calculateTotalEarnings() {
    const rows = document.querySelectorAll('.payments-table tbody tr');
    let total = 0;
    rows.forEach(row => {
        const amountCell = row.querySelector('td:nth-child(4)');
        if (amountCell) {
            const amount = parseInt(amountCell.textContent.replace(/[^0-9]/g, '')) || 0;
            total += amount;
        }
    });
    return total;
}

// Update stats in real-time (simulated)
function refreshEarningsStats() {
    // This would normally be an AJAX call to server
    console.log('Refreshing earnings stats...');
}

// Auto-refresh every 30 seconds (simulated)
setInterval(refreshEarningsStats, 30000);
});