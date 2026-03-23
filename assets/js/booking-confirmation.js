/**
 * BOOKING CONFIRMATION PAGE JAVASCRIPT
 * Handles payment option selection and processing
 */

document.addEventListener('DOMContentLoaded', function() {
    
    const paymentOptions = document.querySelectorAll('.payment-option');
    const payButton = document.getElementById('payNowBtn');
    const bookingId = document.getElementById('bookingId')?.value;
    const amount = document.getElementById('bookingAmount')?.value;
    
    let selectedMethod = null;
    
    // ========================================
    // PAYMENT OPTION SELECTION
    // ========================================
    paymentOptions.forEach(option => {
        option.addEventListener('click', function() {
            // Remove selected class from all options
            paymentOptions.forEach(opt => opt.classList.remove('selected'));
            
            // Add selected class to clicked option
            this.classList.add('selected');
            
            // Get selected payment method
            if (this.classList.contains('mtn')) {
                selectedMethod = 'mtn_momo';
            } else if (this.classList.contains('orange')) {
                selectedMethod = 'orange_money';
            } else if (this.classList.contains('card')) {
                selectedMethod = 'card';
            } else if (this.classList.contains('cash')) {
                selectedMethod = 'cash';
            }
            
            // Enable pay button
            if (payButton) {
                payButton.disabled = false;
            }
        });
    });
    
    // ========================================
    // PAY NOW BUTTON HANDLER
    // ========================================
    if (payButton) {
        payButton.addEventListener('click', function(e) {
            e.preventDefault();
            
            if (!selectedMethod) {
                alert('Please select a payment method');
                return;
            }
            
            // Show loading state
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing...';
            this.disabled = true;
            
            // Redirect to payment page (will be built later)
            setTimeout(() => {
                'window.location.href = ../process-payment.php?booking_id=${bookingId}&amount=${amount}&method=${selectedMethod}';
            }, 1000);
        });
    }
    
    // ========================================
    // PRINT CONFIRMATION (optional)
    // ========================================
    const printBtn = document.getElementById('printBtn');
    if (printBtn) {
        printBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.print();
        });
    }
    
});