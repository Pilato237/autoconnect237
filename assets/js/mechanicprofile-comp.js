/**
 * MECHANIC PROFILE COMPLETION JAVASCRIPT
 * Handles form validation, preview, and interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // FORM VALIDATION
    // ========================================
    const profileForm = document.getElementById('profileForm');
    
    if (profileForm) {
        profileForm.addEventListener('submit', function(e) {
            const hourlyRate = document.getElementById('hourly_rate');
            const experience = document.getElementById('experience_years');
            
            let errors = [];
            
            // Validate hourly rate
            if (hourlyRate && (hourlyRate.value < 500 || hourlyRate.value > 100000)) {
                errors.push('Hourly rate must be between 500 and 100,000 FCFA');
            }
            
            // Validate experience
            if (experience && experience.value < 0) {
                errors.push('Experience years cannot be negative');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                alert('Please fix the following errors:\n\n- ' + errors.join('\n- '));
            } else {
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                if (submitBtn) {
                    submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Saving...';
                    submitBtn.disabled = true;
                }
            }
        });
    }
    
    // ========================================
    // LIVE PREVIEW UPDATE
    // ========================================
    const formInputs = document.querySelectorAll('.form-control');
    const previewFields = {
        'shop_name': 'preview_shop',
        'specialization': 'preview_specialty',
        'hourly_rate': 'preview_rate',
        'location_area': 'preview_location'
    };
    
    formInputs.forEach(input => {
        input.addEventListener('input', function() {
            const fieldName = this.name;
            const previewId = previewFields[fieldName];
            
            if (previewId) {
                const previewElement = document.getElementById(previewId);
                if (previewElement) {
                    if (fieldName === 'hourly_rate') {
                        previewElement.textContent = Number(this.value).toLocaleString() + ' FCFA';
                    } else {
                        previewElement.textContent = this.value || 'Not set';
                    }
                }
            }
        });
    });
    
    // ========================================
    // AUTO-FILL LOCATION COORDINATES (optional)
    // ========================================
    const locationSelect = document.getElementById('location_area');
    if (locationSelect) {
        locationSelect.addEventListener('change', function() {
            const location = this.value;
            // You could auto-fill latitude/longitude based on location
            console.log('Selected location:', location);
        });
    }
    
    // ========================================
    // DISCARD CHANGES CONFIRMATION
    // ========================================
    const discardBtn = document.getElementById('discardBtn');
    if (discardBtn) {
        discardBtn.addEventListener('click', function(e) {
            e.preventDefault();
            if (confirm('Discard all changes and go back to dashboard?')) {
                window.location.href = 'dashboard.php';
            }
        });
    }
    
    // ========================================
    // CHARACTER COUNTER FOR DESCRIPTION
    // ========================================
    const description = document.getElementById('description');
    const charCount = document.getElementById('charCount');
    
    if (description && charCount) {
        description.addEventListener('input', function() {
            const count = this.value.length;
            charCount.textContent = count;
            
            if (count > 500) {
                charCount.style.color = 'var(--danger-color)';
            } else {
                charCount.style.color = 'var(--text-light)';
            }
        });
    }
    
    // ========================================
    // TOOLTIP INITIALIZATION
    // ========================================
    const tooltips = document.querySelectorAll('[data-tooltip]');
    tooltips.forEach(el => {
        el.addEventListener('mouseenter', function(e) {
            const tooltip = document.createElement('div');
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
    
});