/**
 * BOOKING PAGE JAVASCRIPT
 * Handles form validation and price calculation
 */

document.addEventListener('DOMContentLoaded', function() {
    
    const bookingForm = document.getElementById('bookingForm');
    const hourlyRate = document.getElementById('hourlyRate')?.value;
    const hoursInput = document.getElementById('hours');
    const totalPrice = document.getElementById('totalPrice');
    
    // ========================================
    // CALCULATE TOTAL PRICE
    // ========================================
    if (hoursInput && totalPrice && hourlyRate) {
        hoursInput.addEventListener('input', function() {
            const hours = parseFloat(this.value) || 0;
            const rate = parseFloat(hourlyRate);
            const total = hours * rate;
            totalPrice.textContent = total.toLocaleString() + ' FCFA';
        });
    }
    
    // ========================================
    // FORM VALIDATION
    // ========================================
    if (bookingForm) {
        bookingForm.addEventListener('submit', function(e) {
            const date = document.getElementById('booking_date');
            const time = document.getElementById('booking_time');
            const make = document.getElementById('vehicle_make');
            const model = document.getElementById('vehicle_model');
            const terms = document.getElementById('terms');
            
            let errors = [];
            
            // Validate date (not in past)
            if (date.value) {
                const selectedDate = new Date(date.value);
                const today = new Date();
                today.setHours(0, 0, 0, 0);
                
                if (selectedDate < today) {
                    errors.push('Booking date cannot be in the past');
                }
            }
            
            // Validate time
            if (!time.value) {
                errors.push('Please select a booking time');
            }
            
            // Validate vehicle make
            if (!make.value.trim()) {
                errors.push('Please enter vehicle make');
            }
            
            // Validate vehicle model
            if (!model.value.trim()) {
                errors.push('Please enter vehicle model');
            }
            
            // Validate terms
            if (!terms.checked) {
                errors.push('You must agree to the terms and conditions');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                alert('Please fix the following errors:\n\n- ' + errors.join('\n- '));
            } else {
                // Show loading state
                const submitBtn = this.querySelector('button[type="submit"]');
                submitBtn.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';
                submitBtn.disabled = true;
            }
        });
    }
    
    // ========================================
    // SET MIN DATE TO TODAY
    // ========================================
    const dateInput = document.getElementById('booking_date');
    if (dateInput) {
        const today = new Date().toISOString().split('T')[0];
        dateInput.setAttribute('min', today);
    }
    
})