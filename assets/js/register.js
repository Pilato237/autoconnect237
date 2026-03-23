/**
 * Registration Page JavaScript
 * Handles account selection, password toggle, phone formatting, and validation
 */

document.addEventListener('DOMContentLoaded', function() {
    
    // ACCOUNT TYPE SELECTION CARDS //
    const accountCards = document.querySelectorAll('.account-card');
    const radioButtons = document.querySelectorAll('input[name="user_type"]');
    
    // Function to update selected card
    function updateSelectedCard(value) {
        accountCards.forEach(card => {
            const radio = card.querySelector('input[type="radio"]');
            if (radio && radio.value === value) {
                card.classList.add('selected');
            } else {
                card.classList.remove('selected');
            }
        });
    }
    
    // Add click event to each card
    accountCards.forEach(card => {
        card.addEventListener('click', function() {
            const radio = this.querySelector('input[type="radio"]');
            if (radio) {
                radio.checked = true;
                updateSelectedCard(radio.value);
            }
        });
    });
    
    // Set initial selected card
    radioButtons.forEach(radio => {
        if (radio.checked) {
            updateSelectedCard(radio.value);
        }
    });
    
    // PASSWORD VISIBILITY TOGGLE 
    const togglePassword = document.getElementById('togglePassword');
    const toggleConfirm = document.getElementById('toggleConfirmPassword');
    const password = document.getElementById('password');
    const confirmPassword = document.getElementById('confirm_password');
    
    if (togglePassword && password) {
        togglePassword.addEventListener('click', function() {
            const type = password.type === 'password' ? 'text' : 'password';
            password.type = type;
            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });
    }
    
    if (toggleConfirm && confirmPassword) {
        toggleConfirm.addEventListener('click', function() {
            const type = confirmPassword.type === 'password' ? 'text' : 'password';
            confirmPassword.type = type;
            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });
    }
    
    //  PHONE NUMBER FORMATTING (Cameroon) 
    const phoneInput = document.querySelector('input[name="phone"]');
    
    if (phoneInput) {
        phoneInput.addEventListener('input', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            
            if (value.length > 0) {
                if (value.startsWith('237')) {
                    value = value.substring(3);
                }
                
                value = value.substring(0, 9);
                
                if (value.length > 6) {
                    e.target.value = '+237 ' + value.substring(0, 3) + ' ' + value.substring(3, 6) + ' ' + value.substring(6);
                } else if (value.length > 3) {
                    e.target.value = '+237 ' + value.substring(0, 3) + ' ' + value.substring(3);
                } else if (value.length > 0) {
                    e.target.value = '+237 ' + value;
                }
            }
        });
        
        phoneInput.addEventListener('blur', function(e) {
            let value = e.target.value.replace(/\D/g, '');
            if (value && value.length < 9) {
                this.style.borderColor = 'var(--danger-color)';
            } else {
                this.style.borderColor = 'var(--success-color)';
            }
        });
    }
    
    //  PASSWORD MATCH CHECK 
    if (password && confirmPassword) {
        function checkPasswordMatch() {
            if (confirmPassword.value.length > 0) {
                if (password.value !== confirmPassword.value) {
                    confirmPassword.style.borderColor = 'var(--danger-color)';
                } else {
                    confirmPassword.style.borderColor = 'var(--success-color)';
                }
            }
        }
        
        password.addEventListener('keyup', checkPasswordMatch);
        confirmPassword.addEventListener('keyup', checkPasswordMatch);
    }
    
    // FORM VALIDATION BEFORE SUBMIT 
    const registerForm = document.getElementById('registerForm');
    
    if (registerForm) {
        registerForm.addEventListener('submit', function(e) {
            const fullName = document.querySelector('input[name="full_name"]').value.trim();
            const email = document.querySelector('input[name="email"]').value.trim();
            const phone = document.querySelector('input[name="phone"]').value.replace(/\D/g, '');
            const password = document.getElementById('password').value;
            const confirm = document.getElementById('confirm_password').value;
            const terms = document.getElementById('terms').checked;
            
            let errors = [];
            
            // Validate full name
            if (!fullName) {
                errors.push('Full name is required');
            }
            
            // Validate email
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!email || !emailRegex.test(email)) {
                errors.push('Valid email address is required');
            }
            
            // Validate phone (Cameroon: 9 digits after code)
            if (!phone || phone.length < 9) {
                errors.push('Valid Cameroon phone number is required (9 digits)');
            }
            
            // Validate password length
            if (password.length < 6) {
                errors.push('Password must be at least 6 characters');
            }
            
            // Validate password match
            if (password !== confirm) {
                errors.push('Passwords do not match');
            }
            
            // Validate terms
            if (!terms) {
                errors.push('You must agree to the Terms and Conditions');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                alert('Please fix the following errors:\n\n- ' + errors.join('\n- '));
            }
        });
    }
});