/**
 * MECHANIC BOOKINGS PAGE JAVASCRIPT
 * Handles filtering, AJAX actions, and real-time updates
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // FILTER TABS
    // ========================================
    const filterTabs = document.querySelectorAll('.filter-tab');
    const bookingCards = document.querySelectorAll('.booking-card');
    
    filterTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active class from all tabs
            filterTabs.forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Get filter value
            const filter = this.getAttribute('data-filter');
            
            // Filter bookings
            bookingCards.forEach(card => {
                if (filter === 'all') {
                    card.style.display = 'block';
                } else {
                    if (card.classList.contains(filter)) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                }
            });
            
            // Show empty state if no cards visible
            checkEmptyState();
        });
    });
    
    // ========================================
    // AJAX FUNCTIONS - Update booking status
    // ========================================
    
    // Accept booking
    document.querySelectorAll('.btn-accept').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const bookingId = this.getAttribute('data-booking-id');
            updateBookingStatus(bookingId, 'confirmed', this);
        });
    });
    
    // Decline booking
    document.querySelectorAll('.btn-decline').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const bookingId = this.getAttribute('data-booking-id');
            updateBookingStatus(bookingId, 'cancelled', this);
        });
    });
    
    // Start service
    document.querySelectorAll('.btn-start').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const bookingId = this.getAttribute('data-booking-id');
            updateBookingStatus(bookingId, 'in-progress', this);
        });
    });
    
    // Complete service
    document.querySelectorAll('.btn-complete').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const bookingId = this.getAttribute('data-booking-id');
            updateBookingStatus(bookingId, 'completed', this);
        });
    });
    
    /**
     * Update booking status via AJAX
     */
    function updateBookingStatus(bookingId, newStatus, button) {
        // Confirm action
        let actionText = '';
        switch(newStatus) {
            case 'confirmed': actionText = 'accept'; break;
            case 'cancelled': actionText = 'decline'; break;
            case 'in-progress': actionText = 'start'; break;
            case 'completed': actionText = 'complete'; break;
        }
        
        if (!confirm('Are you sure you want to ${actionText} this booking?')) {
            return;
        }
        
        // Show loading state
        const originalText = button.innerHTML;
        button.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';
        button.disabled = true;
        
        // Send AJAX request
        fetch('view-bookings.php', {
            method: 'POST',
            headers: {
                'Content-Type': 'application/x-www-form-urlencoded',
            },
            body: 'action=update_status&booking_id=${bookingId}&status=${newStatus}'
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                // Update UI without reloading
                updateUISuccess(bookingId, newStatus);
                showNotification('Booking updated successfully!', 'success');
            } else {
                // Show error
                alert('Error: ' + data.message);
                button.innerHTML = originalText;
                button.disabled = false;
            }
        })
        .catch(error => {
            console.error('Error:', error);
            alert('Failed to update booking. Please try again.');
            button.innerHTML = originalText;
            button.disabled = false;
        });
    }
    
    /**
     * Update UI after successful status change
     */
    function updateUISuccess(bookingId, newStatus) {
        const card = document.getElementById('booking-${bookingId}');
        const statusBadge = document.getElementById('status-${bookingId}');
        const actionsDiv = document.getElementById('actions-${bookingId}');
        
        if (!card || !statusBadge || !actionsDiv) return;
        
        // Update card class
        'card.className = booking-card ${newStatus}';
        
        // Update status badge
        statusBadge.className = 'status-badge status-${newStatus}';
        statusBadge.textContent = newStatus.replace('-', ' ').charAt(0).toUpperCase() + 
                                  newStatus.replace('-', ' ').slice(1);
        
        // Update action buttons based on new status
        let newActions = '';
        
        if (newStatus === 'confirmed') {
            newActions = `
                <button class="btn-action btn-start" data-booking-id="${bookingId}">
                    <i class="bi bi-play-circle"></i>
                    Start Service
                </button>
                <button class="btn-action btn-contact" data-phone="${getCustomerPhone(bookingId)}">
                    <i class="bi bi-telephone"></i>
                    Contact
                </button>
            `;
        } else if (newStatus === 'in-progress') {
            newActions = `
                <button class="btn-action btn-complete" data-booking-id="${bookingId}">
                    <i class="bi bi-check2-circle"></i>
                    Complete
                </button>
                <button class="btn-action btn-contact" data-phone="${getCustomerPhone(bookingId)}">
                    <i class="bi bi-telephone"></i>
                    Contact
                </button>
            `;
        } else if (newStatus === 'completed') {
            newActions = `
                <button class="btn-action btn-view" onclick="alert('View details coming soon')">
                    <i class="bi bi-eye"></i>
                    View Details
                </button>
            `;
        } else if (newStatus === 'cancelled') {
            newActions = `
                <button class="btn-action btn-view" onclick="alert('Booking cancelled')">
                    <i class="bi bi-info-circle"></i>
                    Details
                </button>
            `;
        }
        
        if (newActions) {
            actionsDiv.innerHTML = newActions;
            
            // Re-attach event listeners to new buttons
            attachEventListeners();
        }
        
        // Update counts in filter tabs
        updateFilterCounts();
    }
    
    /**
     * Helper to get customer phone (from the card)
     */
    function getCustomerPhone(bookingId) {
        const card = document.getElementById('booking-${bookingId}');
        const contactBtn = card.querySelector('.btn-contact');
        return contactBtn ? contactBtn.getAttribute('data-phone') : '';
    }
    
    /**
     * Re-attach event listeners after UI update
     */
    function attachEventListeners() {
        // Re-attach all button listeners
        document.querySelectorAll('.btn-accept').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const bookingId = this.getAttribute('data-booking-id');
                updateBookingStatus(bookingId, 'confirmed', this);
            });
        });
        
        document.querySelectorAll('.btn-decline').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const bookingId = this.getAttribute('data-booking-id');
                updateBookingStatus(bookingId, 'cancelled', this);
            });
        });
        
        document.querySelectorAll('.btn-start').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const bookingId = this.getAttribute('data-booking-id');
                updateBookingStatus(bookingId, 'in-progress', this);
            });
        });
        
        document.querySelectorAll('.btn-complete').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const bookingId = this.getAttribute('data-booking-id');
                updateBookingStatus(bookingId, 'completed', this);
            });
        });
        
        document.querySelectorAll('.btn-contact').forEach(btn => {
            btn.addEventListener('click', function(e) {
                e.preventDefault();
                const phone = this.getAttribute('data-phone');
                'alert(Contact customer at: ${phone})';
            });
        });
    }
    
    /**
     * Update filter tab counts
     */
    function updateFilterCounts() {
        // This would require a server request in real app
        // For now, just reload counts on next page load
    }
    
    // ========================================
    // CHECK EMPTY STATE
    // ========================================
    function checkEmptyState() {
        const visibleCards = Array.from(bookingCards).filter(card => 
            card.style.display !== 'none'
        ).length;
        
        const emptyState = document.querySelector('.empty-state');
        
        if (visibleCards === 0 && emptyState) {
            emptyState.style.display = 'block';
        } else if (emptyState) {
            emptyState.style.display = 'none';
        }
    }
    
    // ========================================
    // REFRESH BUTTON
    // ========================================
    const refreshBtn = document.getElementById('refreshBtn');
    if (refreshBtn) {
        refreshBtn.addEventListener('click', function(e) {
            e.preventDefault();
            this.innerHTML = '<i class="bi bi-arrow-repeat spin"></i> Refreshing...';
            setTimeout(() => {
                location.reload();
            }, 500);
        });
    }
    
    // ========================================
    // NOTIFICATION SYSTEM
    // ========================================
    function showNotification(message, type = 'info') {
        const notification = document.createElement('div');
        notification.style.cssText = `
            position: fixed;
            top: 20px;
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
    
    // Add animation styles
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        .spin {
            animation: spin 1s linear infinite;
            display: inline-block;
        }
        @keyframes spin {
            from { transform: rotate(0deg); }
            to { transform: rotate(360deg); }
        }
    `;
    document.head.appendChild(style);
});