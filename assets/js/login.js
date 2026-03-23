/*
      Login Page JavaScript
     Handles password toggle and form validation
      */

document.addEventListener('DOMContentLoaded', function() {
    
    // PASSWORD VISIBILITY TOGGLE //
    const togglePassword = document.getElementById('togglePassword');
    const password = document.getElementById('password');
    
    if (togglePassword && password) {
        togglePassword.addEventListener('click', function() {
            const type = password.type === 'password' ? 'text' : 'password';
            password.type = type;
            this.classList.toggle('bi-eye');
            this.classList.toggle('bi-eye-slash');
        });
    }
    
    //  FORM VALIDATION //
    const loginForm = document.getElementById('loginForm');
    
    if (loginForm) {
        loginForm.addEventListener('submit', function(e) {
            const email = document.querySelector('input[name="email"]').value.trim();
            const password = document.getElementById('password').value;
            
            let errors = [];
            
            // Validate email //
            const emailRegex = /^[^\s@]+@[^\s@]+\.[^\s@]+$/;
            if (!email || !emailRegex.test(email)) {
                errors.push('Valid email address is required');
            }
            
            // Validate password //
            if (!password) {
                errors.push('Password is required');
            }
            
            if (errors.length > 0) {
                e.preventDefault();
                alert('Please fix the following errors:\n\n- ' + errors.join('\n- '));
            }
        });
    }
    
             //  REMEMBER ME FUNCTIONALITY  //
    const rememberCheckbox = document.getElementById('remember');
    const emailInput = document.querySelector('input[name="email"]');
    
            // Check if email was saved //
    const savedEmail = localStorage.getItem('rememberedEmail');
    if (savedEmail && emailInput) {
        emailInput.value = savedEmail;
        if (rememberCheckbox) {
            rememberCheckbox.checked = true;
        }
    }
    
    // Save email when form is submitted with remember me checked //
    if (loginForm && rememberCheckbox && emailInput) {
        loginForm.addEventListener('submit', function() {
            if (rememberCheckbox.checked) {
                localStorage.setItem('rememberedEmail', emailInput.value.trim());
            } else {
                localStorage.removeItem('rememberedEmail');
            }
        });
    }
})