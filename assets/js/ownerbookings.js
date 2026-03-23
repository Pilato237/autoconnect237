/**
 * OWNER MY BOOKINGS PAGE JAVASCRIPT
 * Handles filtering, search, and payment redirects
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // FILTER TABS
    // ========================================
    const filterTabs = document.querySelectorAll('.filter-tab');
    const bookingCards = document.querySelectorAll('.booking-card');
    
    if (filterTabs.length > 0) {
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
            });
        });
    }
    
    // ========================================
    // SEARCH FUNCTIONALITY
    // ========================================
    const searchInput = document.getElementById('searchBookings');
    const searchBtn = document.getElementById('searchBtn');
    
    function filterBySearch() {
        if (!searchInput) return;
        
        const searchTerm = searchInput.value.toLowerCase().trim();
        
        bookingCards.forEach(card => {
            const mechanicName = card.querySelector('.mechanic-details h3')?.textContent.toLowerCase() || '';
            const specialty = card.querySelector('.specialty')?.textContent.toLowerCase() || '';
            const vehicle = card.querySelector('.detail-value')?.textContent.toLowerCase() || '';
            
            if (mechanicName.includes(searchTerm) || 
                specialty.includes(searchTerm) || 
                vehicle.includes(searchTerm) ||
                searchTerm === '') {
                const activeTab = document.querySelector('.filter-tab.active');
                const activeFilter = activeTab ? activeTab.getAttribute('data-filter') : 'all';
                
                if (activeFilter === 'all' || card.classList.contains(activeFilter)) {
                    card.style.display = 'block';
                }
            } else {
                card.style.display = 'none';
            }
        });
    }
    
    if (searchInput) {
        searchInput.addEventListener('input', filterBySearch);
    }
    
    if (searchBtn) {
        searchBtn.addEventListener('click', function(e) {
            e.preventDefault();
            filterBySearch();
        });
    }
    
    // ========================================
    // PAY NOW BUTTON - FIXED VERSION
    // ========================================
    document.querySelectorAll('.pay-now').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const bookingId = this.getAttribute('data-booking-id');
            const amount = this.getAttribute('data-amount');
            
            // Debug - check if values are being captured
            console.log('Pay Now clicked - Booking ID:', bookingId, 'Amount:', amount);
            
            // Show loading state
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="bi bi-hourglass-split"></i> Redirecting...';
            this.disabled = true;
            
            // Redirect to payment page - FIXED PATH
            const paymentUrl = '../process-payment.php?booking_id=${bookingId}&amount=${amount}';
            console.log('Redirecting to:', paymentUrl);
            
            window.location.href = paymentUrl;
        });
    });
    
    // ========================================
    // CANCEL BOOKING
    // ========================================
    document.querySelectorAll('.cancel-booking').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const bookingId = this.getAttribute('data-booking-id');
            
            if (confirm('Are you sure you want to cancel this booking? This action cannot be undone.')) {
                // Show loading
                const originalText = this.innerHTML;
                this.innerHTML = '<i class="bi bi-hourglass-split"></i> Cancelling...';
                this.disabled = true;
                
                // Redirect to cancel handler (will create later)
                setTimeout(() => {
                    window.location.href = 'cancel-booking.php?id=${bookingId}';
                }, 500);
            }
        });
    });
    
    // ========================================
    // VIEW DETAILS BUTTON
    // ========================================
    document.querySelectorAll('.view-details').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            const bookingId = this.getAttribute('data-booking-id');
            window.location.href =' booking-details.php?id=${bookingId}';
        });
    });
    
    // ========================================
    // GET RECEIPT BUTTON
    // ========================================
    document.querySelectorAll('.get-receipt').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const paymentId = this.getAttribute('data-payment-id');
            const ref = this.getAttribute('data-ref');
            
            if (paymentId && ref) {
                window.open('../receipt.php?payment_id=${paymentId}&ref=${ref}', '_blank');
            } else {
                alert('Receipt not available');
            }
        });
    });
    
    // ========================================
    // WRITE REVIEW BUTTON
    // ========================================
    document.querySelectorAll('.write-review').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const mechanicId = this.getAttribute('data-mechanic-id');
            const bookingId = this.getAttribute('data-booking-id');
            
            alert('Write review for mechanic (coming soon!)');
        });
    });
    
    // ========================================
    // CHECK EMPTY STATE
    // ========================================
    function updateEmptyState() {
        const visibleCards = Array.from(bookingCards).filter(card => 
            card.style.display !== 'none'
        ).length;
        
        const emptyState = document.querySelector('.empty-state');
        const bookingsList = document.querySelector('.bookings-list');
        
        if (visibleCards === 0) {
            if (emptyState) emptyState.style.display = 'block';
            if (bookingsList) bookingsList.style.display = 'none';
        } else {
            if (emptyState) emptyState.style.display = 'none';
            if (bookingsList) bookingsList.style.display = 'block';
        }
    }
    
    // Initial check
    setTimeout(updateEmptyState, 100);
    
    // ========================================
    // SORT FUNCTIONALITY (placeholder)
    // ========================================
    const sortSelect = document.getElementById('sortBookings');
    if (sortSelect) {
        sortSelect.addEventListener('change', function() {
            console.log('Sort by:', this.value);
            // In real app, would reload with sort parameter
        });
    }
    
    console.log('Owner bookings page initialized');
});