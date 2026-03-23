/**
 * PAYMENT PROCESSING JAVASCRIPT
 * Handles payment method selection and form submission
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // PAYMENT METHOD SELECTION
    // ========================================
    const methodCards = document.querySelectorAll('.method-card');
    const payButton = document.getElementById('payButton');
    const paymentForm = document.getElementById('paymentForm');
    const selectedMethodInput = document.getElementById('selected_method');
    
    let selectedMethod = null;
    
    // Add click event to each payment method card
    if (methodCards.length > 0) {
        methodCards.forEach(card => {
            card.addEventListener('click', function() {
                // Remove selected class from all cards
                methodCards.forEach(c => c.classList.remove('selected'));
                
                // Add selected class to clicked card
                this.classList.add('selected');
                
                // Get selected method from class
                if (this.classList.contains('mtn')) {
                    selectedMethod = 'mtn_momo';
                } else if (this.classList.contains('orange')) {
                    selectedMethod = 'orange_money';
                } else if (this.classList.contains('card')) {
                    selectedMethod = 'card';
                } else if (this.classList.contains('cash')) {
                    selectedMethod = 'cash';
                }
                
                // Update hidden input
                if (selectedMethodInput) {
                    selectedMethodInput.value = selectedMethod;
                }
                
                // Enable pay button
                if (payButton) {
                    payButton.disabled = false;
                }
            });
        });
    }
    
    // ========================================
    // FORM SUBMISSION HANDLING
    // ========================================
    if (paymentForm) {
        paymentForm.addEventListener('submit', function(e) {
            e.preventDefault();
            
            // Validate payment method selected
            if (!selectedMethod) {
                alert('Please select a payment method');
                return;
            }
            
            // Show loading state on button
            if (payButton) {
                const originalText = payButton.innerHTML;
                payButton.innerHTML = '<i class="bi bi-hourglass-split"></i> Processing Payment...';
                payButton.disabled = true;
                
                // Simulate payment processing delay (2 seconds)
                setTimeout(() => {
                    // Submit the form
                    paymentForm.submit();
                }, 2000);
            } else {
                // If no button found, just submit
                paymentForm.submit();
            }
        });
    }
    
    // ========================================
    // BACK BUTTON CONFIRMATION
    // ========================================
    const backLink = document.querySelector('a[href*="booking-confirmation"]');
    if (backLink) {
        backLink.addEventListener('click', function(e) {
            if (!confirm('Are you sure you want to cancel payment? Your booking will still be pending.')) {
                e.preventDefault();
            }
        });
    }
    
    // ========================================
    // LOG SIMULATION MODE
    // ========================================
    console.log('Payment page loaded - SIMULATION MODE: No real money will be transferred');
    
});