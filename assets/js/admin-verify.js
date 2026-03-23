/**
 * ADMIN VERIFICATION PAGE JAVASCRIPT
 * Handles filtering, actions, and modal interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // FILTER TABS
    // ========================================
    const filterTabs = document.querySelectorAll('.filter-tab');
    const verificationCards = document.querySelectorAll('.verification-card');
    
    filterTabs.forEach(tab => {
        tab.addEventListener('click', function() {
            // Remove active class from all tabs
            filterTabs.forEach(t => t.classList.remove('active'));
            
            // Add active class to clicked tab
            this.classList.add('active');
            
            // Get filter value
            const filter = this.getAttribute('data-filter');
            
            // Filter cards
            verificationCards.forEach(card => {
                if (filter === 'all') {
                    card.style.display = 'block';
                } else {
                    const type = card.getAttribute('data-type');
                    if (type === filter) {
                        card.style.display = 'block';
                    } else {
                        card.style.display = 'none';
                    }
                }
            });
            
            checkEmptyState();
        });
    });
    
    // ========================================
    // VERIFY BUTTON
    // ========================================
    document.querySelectorAll('.btn-verify').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const mechanicId = this.getAttribute('data-id');
            const mechanicName = this.getAttribute('data-name');
            
            if (confirm('Verify ${mechanicName}? They will appear in search results immediately.')) {
                showLoading(this, 'Verifying...');
                
                // Simulate AJAX request
                setTimeout(() => {
                    window.location.href = 'verify-mechanics.php?verify=1&id=${mechanicId}';
                }, 1000);
            }
        });
    });
    
    // ========================================
    // REJECT BUTTON
    // ========================================
    document.querySelectorAll('.btn-reject').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const mechanicId = this.getAttribute('data-id');
            const mechanicName = this.getAttribute('data-name');
            
            // Show reject modal
            showRejectModal(mechanicId, mechanicName);
        });
    });
    
    // ========================================
    // VIEW DETAILS BUTTON
    // ========================================
    document.querySelectorAll('.btn-view').forEach(btn => {
        btn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const mechanicId = this.getAttribute('data-id');
            // In a real app, this would open a modal with full details
            alert('View full details for mechanic #${mechanicId} - Feature coming soon!');
        });
    });
    
    // ========================================
    // REJECT MODAL
    // ========================================
    const rejectModal = document.getElementById('rejectModal');
    const modalClose = document.querySelector('.modal-close');
    const cancelReject = document.getElementById('cancelReject');
    const confirmReject = document.getElementById('confirmReject');
    const rejectReason = document.getElementById('rejectReason');
    let currentMechanicId = null;
    
    function showRejectModal(mechanicId, mechanicName) {
        currentMechanicId = mechanicId;
        document.getElementById('rejectMechanicName').textContent = mechanicName;
        if (rejectModal) {
            rejectModal.classList.add('show');
        }
    }
    
    if (modalClose) {
        modalClose.addEventListener('click', function() {
            rejectModal.classList.remove('show');
            if (rejectReason) rejectReason.value = '';
        });
    }
    
    if (cancelReject) {
        cancelReject.addEventListener('click', function() {
            rejectModal.classList.remove('show');
            if (rejectReason) rejectReason.value = '';
        });
    }
    
    if (confirmReject) {
        confirmReject.addEventListener('click', function() {
            const reason = rejectReason ? rejectReason.value : '';
            
            if (reason.trim() === '') {
                alert('Please provide a reason for rejection');
                return;
            }
            
            // Hide modal
            rejectModal.classList.remove('show');
            
            // Show loading and redirect
            window.location.href = 'verify-mechanics.php?reject=1&id=${currentMechanicId}&reason=${encodeURIComponent(reason)}';
        });
    }
    
    // Close modal when clicking outside
    window.addEventListener('click', function(e) {
        if (e.target === rejectModal) {
            rejectModal.classList.remove('show');
            if (rejectReason) rejectReason.value = '';
        }
    });
    
    // ========================================
    // CHECK EMPTY STATE
    // ========================================
    function checkEmptyState() {
        const visibleCards = Array.from(verificationCards).filter(card => 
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
    // HELPER: SHOW LOADING
    // ========================================
    function showLoading(button, text) {
        const originalText = button.innerHTML;
        'button.innerHTML = <i class="bi bi-hourglass-split"></i> ${text}';
        button.disabled = true;
        
        // Store original text to restore (though page will reload)
        button.setAttribute('data-original', originalText);
    }
    
    // Add spin animation
    const style = document.createElement('style');
    style.textContent = `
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