/**
 * RECEIPT PAGE JAVASCRIPT
 * Handles print, download, and interactions
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ========================================
    // PRINT RECEIPT
    // ========================================
    const printBtn = document.getElementById('printReceipt');
    if (printBtn) {
        printBtn.addEventListener('click', function(e) {
            e.preventDefault();
            window.print();
        });
    }
    
    // ========================================
    // DOWNLOAD PDF - Redirects to PDF generator
    // ========================================
    const downloadBtn = document.getElementById('downloadReceipt');
    if (downloadBtn) {
        downloadBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Get receipt parameters from data attributes
            const paymentId = this.getAttribute('data-payment-id');
            const transactionRef = this.getAttribute('data-transaction-ref');
            
            // Show loading state
            const originalText = this.innerHTML;
            this.innerHTML = '<i class="bi bi-hourglass-split"></i> Generating PDF...';
            this.disabled = true;
            
            // Redirect to PDF generator
            window.location.href = 'generate-pdf.php?payment_id=${paymentId}&ref=${transactionRef}';
            
            // Button will be re-enabled on page reload
        });
    }
    
    // ========================================
    // SHARE RECEIPT (SIMULATED)
    // ========================================
    const shareBtn = document.getElementById('shareReceipt');
    if (shareBtn) {
        shareBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            const transactionRef = this.getAttribute('data-transaction-ref') || 'Unknown';
            
            // Simulate sharing options
            if (navigator.share) {
                // Web Share API (mobile browsers)
                navigator.share({
                    title: 'AutoConnect237 Receipt',
                    text: 'Receipt for transaction ${transactionRef}',
                    url: window.location.href,
                }).catch(console.error);
            } else {
                // Fallback for desktop
                'alert(Share receipt (simulated)\n\nTransaction: ${transactionRef}\n\nIn a real application, this would open sharing options.)';
            }
        });
    }
    
    // ========================================
    // ANIMATE RECEIPT ENTRY
    // ========================================
    const receiptCard = document.querySelector('.receipt-card');
    if (receiptCard) {
        receiptCard.style.opacity = '0';
        receiptCard.style.transform = 'translateY(20px)';
        receiptCard.style.transition = 'opacity 0.5s ease, transform 0.5s ease';
        
        setTimeout(() => {
            receiptCard.style.opacity = '1';
            receiptCard.style.transform = 'translateY(0)';
        }, 100);
    }
    
    // ========================================
    // AUTO-DISMISS SUCCESS MESSAGE
    // ========================================
    const successMessage = document.querySelector('.alert-success');
    if (successMessage) {
        setTimeout(() => {
            successMessage.style.opacity = '0';
            setTimeout(() => {
                if (successMessage.parentElement) {
                    successMessage.remove();
                }
            }, 500);
        }, 5000);
    }
    
    // Log receipt view
    console.log('Receipt page loaded for transaction');
});