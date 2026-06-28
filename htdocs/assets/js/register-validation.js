// Real-time validation for registration form
document.addEventListener('DOMContentLoaded', function() {
    const usernameInput = document.getElementById('username');
    const emailInput = document.getElementById('email');
    const phoneInput = document.getElementById('phone');
    const passwordInput = document.getElementById('password');
    const confirmPasswordInput = document.getElementById('confirm_password');
    
    // Username validation
    if (usernameInput) {
        let timeout = null;
        usernameInput.addEventListener('input', function() {
            clearTimeout(timeout);
            const username = this.value;
            const feedback = document.getElementById('username-feedback');
            
            if (username.length < 3) {
                showFeedback('username-feedback', 'Username must be at least 3 characters', 'danger');
                return;
            }
            
            if (!/^[a-zA-Z0-9_]+$/.test(username)) {
                showFeedback('username-feedback', 'Username can only contain letters, numbers, and underscores', 'danger');
                return;
            }
            
            timeout = setTimeout(function() {
                fetch('../api/check_username.php?username=' + encodeURIComponent(username))
                    .then(response => response.json())
                    .then(data => {
                        if (data.available) {
                            showFeedback('username-feedback', 'Username available', 'success');
                        } else {
                            showFeedback('username-feedback', data.error || 'Username not available', 'danger');
                        }
                    });
            }, 500);
        });
    }
    
    // Email validation
    if (emailInput) {
        let timeout = null;
        emailInput.addEventListener('input', function() {
            clearTimeout(timeout);
            const email = this.value;
            
            if (!email.includes('@') || !email.includes('.')) {
                showFeedback('email-feedback', 'Invalid email format', 'danger');
                return;
            }
            
            timeout = setTimeout(function() {
                fetch('../api/check_email.php?email=' + encodeURIComponent(email))
                    .then(response => response.json())
                    .then(data => {
                        if (data.available) {
                            showFeedback('email-feedback', 'Email available', 'success');
                        } else {
                            showFeedback('email-feedback', data.error || 'Email already registered', 'danger');
                        }
                    });
            }, 500);
        });
    }
    
    // Phone validation
    if (phoneInput) {
        let timeout = null;
        phoneInput.addEventListener('input', function() {
            clearTimeout(timeout);
            const phone = this.value.replace(/\D/g, '');
            
            if (phone.length < 9) {
                showFeedback('phone-feedback', 'Phone number must be at least 9 digits', 'danger');
                return;
            }
            
            timeout = setTimeout(function() {
                fetch('../api/check_phone.php?phone=' + encodeURIComponent(phone))
                    .then(response => response.json())
                    .then(data => {
                        if (data.available) {
                            showFeedback('phone-feedback', 'Phone number available', 'success');
                        } else {
                            showFeedback('phone-feedback', data.error || 'Phone number already registered', 'danger');
                        }
                    });
            }, 500);
        });
    }
    
    // Password strength
    if (passwordInput) {
        passwordInput.addEventListener('input', function() {
            const password = this.value;
            const strength = checkPasswordStrength(password);
            
            let message = '';
            let type = 'danger';
            
            if (password.length === 0) {
                message = '';
            } else if (password.length < 6) {
                message = 'Password too short';
            } else if (strength < 2) {
                message = 'Weak password';
                type = 'warning';
            } else if (strength < 3) {
                message = 'Medium password';
                type = 'info';
            } else {
                message = 'Strong password';
                type = 'success';
            }
            
            showFeedback('password-feedback', message, type);
            
            // Check confirm password match
            if (confirmPasswordInput && confirmPasswordInput.value) {
                checkPasswordMatch();
            }
        });
    }
    
    // Confirm password
    if (confirmPasswordInput) {
        confirmPasswordInput.addEventListener('input', checkPasswordMatch);
    }
    
    function checkPasswordMatch() {
        const password = passwordInput.value;
        const confirm = confirmPasswordInput.value;
        
        if (confirm.length === 0) {
            showFeedback('confirm-feedback', '', '');
        } else if (password === confirm) {
            showFeedback('confirm-feedback', 'Passwords match', 'success');
        } else {
            showFeedback('confirm-feedback', 'Passwords do not match', 'danger');
        }
    }
    
    function showFeedback(elementId, message, type) {
        const element = document.getElementById(elementId);
        if (!element) return;
        
        element.textContent = message;
        element.className = 'form-text text-' + type;
    }
    
    function checkPasswordStrength(password) {
        let strength = 0;
        
        if (password.length >= 8) strength++;
        if (password.match(/[a-z]+/)) strength++;
        if (password.match(/[A-Z]+/)) strength++;
        if (password.match(/[0-9]+/)) strength++;
        if (password.match(/[$@#&!]+/)) strength++;
        
        return strength;
    }
});