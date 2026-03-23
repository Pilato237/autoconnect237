/**
 * MECHANIC PROFILE PAGE JAVASCRIPT
 * Simple, clean, error-free version
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // Book Now button
    const bookNowBtn = document.getElementById('bookNowBtn');
    if (bookNowBtn) {
        bookNowBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const mechanicId = this.getAttribute('data-mechanic-id');
            window.location.href = 'book-mechanic.php?id=' + mechanicId;
        });
    }
    
    // Contact button
    const contactBtn = document.getElementById('contactBtn');
    if (contactBtn) {
        contactBtn.addEventListener('click', function(e) {
            e.preventDefault();
            const phone = this.getAttribute('data-phone');
            alert('Contact mechanic at: ' + phone + ' (simulated)');
        });
    }
    
    // Write Review button
    const writeReviewBtn = document.getElementById('writeReviewBtn');
    if (writeReviewBtn) {
        writeReviewBtn.addEventListener('click', function(e) {
            e.preventDefault();
            
            // Check if user is logged in (variable from PHP)
            if (typeof isLoggedIn !== 'undefined' && isLoggedIn) {
                showReviewForm();
            } else {
                alert('Please login to write a review');
                window.location.href = '../login.php';
            }
        });
    }
    
    // Map placeholder
    const mapPlaceholder = document.querySelector('.map-placeholder');
    if (mapPlaceholder) {
        mapPlaceholder.addEventListener('click', function() {
            alert('Map feature coming soon!');
        });
    }
    
    // Review form function
    function showReviewForm() {
        const rating = prompt('Rate this mechanic (1-5 stars):', '5');
        
        if (rating && !isNaN(rating) && rating >= 1 && rating <= 5) {
            const comment = prompt('Write your review:', '');
            
            if (comment) {
                const reviewBtn = document.getElementById('writeReviewBtn');
                const originalText = reviewBtn.innerHTML;
                reviewBtn.innerHTML = 'Submitting...';
                reviewBtn.disabled = true;
                
                // Simple fetch request
                fetch('submit-review.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/x-www-form-urlencoded',
                    },
                    body: 'mechanic_id=' + mechanicId + '&rating=' + rating + '&comment=' + encodeURIComponent(comment)
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        alert('Review submitted successfully!');
                        location.reload();
                    } else {
                        alert('Error: ' + data.message);
                        reviewBtn.innerHTML = originalText;
                        reviewBtn.disabled = false;
                    }
                })
                .catch(error => {
                    alert('Failed to submit review');
                    reviewBtn.innerHTML = originalText;
                    reviewBtn.disabled = false;
                });
            }
        } else if (rating) {
            alert('Please enter a valid rating between 1 and 5');
        }
    }
    
}); 