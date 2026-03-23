/**
 * MECHANIC SEARCH PAGE JAVASCRIPT
 * Handles form interactions, loading states, and UI enhancements
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // SEARCH FORM HANDLING
    // ========================================
    const searchForm = document.getElementById('searchForm');
    const searchInputs = document.querySelectorAll('.filter-group input, .filter-group select');
    
    if (searchForm) {
        // Show loading state on form submit
        searchForm.addEventListener('submit', function(e) {
            const submitBtn = this.querySelector('button[type="submit"]');
            if (submitBtn) {
                submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Searching...';
                submitBtn.disabled = true;
            }
        });
        
        // Real-time validation (optional)
        searchInputs.forEach(input => {
            input.addEventListener('input', function() {
                if (this.value.length > 0) {
                    this.style.borderColor = 'var(--success-color)';
                } else {
                    this.style.borderColor = 'var(--border-color)';
                }
            });
        });
    }
    
    // ========================================
    // SORT DROPDOWN AUTO-SUBMIT
    // ========================================
    const sortDropdown = document.getElementById('sort');
    if (sortDropdown) {
        sortDropdown.addEventListener('change', function() {
            // Create form and submit with current filters
            const form = document.getElementById('searchForm');
            if (form) {
                // Add sort value to form
                const sortInput = document.createElement('input');
                sortInput.type = 'hidden';
                sortInput.name = 'sort';
                sortInput.value = this.value;
                form.appendChild(sortInput);
                form.submit();
            }
        });
    }
    
    // ========================================
    // CLEAR ALL FILTERS
    // ========================================
    const clearBtn = document.querySelector('.clear-btn');
    if (clearBtn) {
        clearBtn.addEventListener('click', function(e) {
            // Optional: Add confirmation or tracking
            console.log('Filters cleared');
        });
    }
    
    // ========================================
    // MECHANIC CARD INTERACTIONS
    // ========================================
    const mechanicCards = document.querySelectorAll('.mechanic-card');
    
    mechanicCards.forEach(card => {
        // Add hover effect enhancement
        card.addEventListener('mouseenter', function() {
            this.style.transform = 'translateY(-5px)';
        });
        
        card.addEventListener('mouseleave', function() {
            this.style.transform = 'translateY(0)';
        });
        
        // Quick view button (optional)
        const viewBtn = card.querySelector('.btn-view');
        if (viewBtn) {
            viewBtn.addEventListener('click', function(e) {
                // Optional tracking
                console.log('View profile clicked');
            });
        }
        
        // Quick book button (optional)
        const bookBtn = card.querySelector('.btn-book');
        if (bookBtn) {
            bookBtn.addEventListener('click', function(e) {
                // Optional tracking
                console.log('Book now clicked');
            });
        }
    });
    
    // ========================================
    // LOADING STATE SIMULATION
    // ========================================
    function showLoading() {
        const grid = document.querySelector('.mechanics-grid');
        if (grid) {
            grid.innerHTML = `
                <div class="loading-spinner" style="grid-column: 1/-1;">
                    <div class="spinner"></div>
                    <p>Loading mechanics...</p>
                </div>
            `;
        }
    }
    
    // ========================================
    // TOOLTIP INITIALIZATION (if needed)
    // ========================================
    const tooltipElements = document.querySelectorAll('[data-tooltip]');
    tooltipElements.forEach(el => {
        el.addEventListener('mouseenter', function(e) {
            const tooltip = document.createElement('div');
            tooltip.className = 'tooltip';
            tooltip.textContent = this.dataset.tooltip;
            tooltip.style.cssText = `
                position: absolute;
                background: var(--secondary-color);
                color: white;
                padding: 0.5rem 1rem;
                border-radius: 5px;
                font-size: 0.8rem;
                z-index: 1000;
                pointer-events: none;
            `;
            
            document.body.appendChild(tooltip);
            
            const rect = this.getBoundingClientRect();
            tooltip.style.top = rect.top - tooltip.offsetHeight - 5 + 'px';
            tooltip.style.left = rect.left + (rect.width / 2) - (tooltip.offsetWidth / 2) + 'px';
            
            this.addEventListener('mouseleave', function() {
                tooltip.remove();
            }, { once: true });
        });
    });
})