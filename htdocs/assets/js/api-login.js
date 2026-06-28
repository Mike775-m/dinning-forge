// API-based login for AJAX requests
class AuthAPI {
    static async login(username, password, remember = false) {
        try {
            const response = await fetch('../api/login.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    username: username,
                    password: password,
                    remember: remember
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                if (data.requires_otp) {
                    // Redirect to OTP verification
                    window.location.href = 'verify-otp.php?user_id=' + data.user_id;
                } else {
                    // Store session token
                    if (data.session_token) {
                        localStorage.setItem('session_token', data.session_token);
                        localStorage.setItem('user', JSON.stringify(data.user));
                    }
                    
                    // Redirect to dashboard
                    window.location.href = data.redirect || 'dashboard.php';
                }
            } else {
                throw new Error(data.error || 'Login failed');
            }
            
            return data;
        } catch (error) {
            console.error('Login error:', error);
            throw error;
        }
    }
    
    static async logout() {
        try {
            const response = await fetch('../api/logout.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const data = await response.json();
            
            // Clear local storage
            localStorage.removeItem('session_token');
            localStorage.removeItem('user');
            
            return data;
        } catch (error) {
            console.error('Logout error:', error);
            throw error;
        }
    }
    
    static getCurrentUser() {
        const userStr = localStorage.getItem('user');
        return userStr ? JSON.parse(userStr) : null;
    }
    
    static isAuthenticated() {
        return !!localStorage.getItem('session_token');
    }
    
    static async verifyOTP(userId, otp) {
        try {
            const response = await fetch('../api/verify-otp-api.php', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    user_id: userId,
                    otp: otp
                })
            });
            
            return await response.json();
        } catch (error) {
            console.error('OTP verification error:', error);
            throw error;
        }
    }
}

// Example usage in login form
document.addEventListener('DOMContentLoaded', function() {
    const loginForm = document.getElementById('apiLoginForm');
    if (loginForm) {
        loginForm.addEventListener('submit', async function(e) {
            e.preventDefault();
            
            const username = this.querySelector('[name="username"]').value;
            const password = this.querySelector('[name="password"]').value;
            const remember = this.querySelector('[name="remember"]')?.checked || false;
            const submitBtn = this.querySelector('button[type="submit"]');
            
            try {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Logging in...';
                
                await AuthAPI.login(username, password, remember);
                
            } catch (error) {
                alert(error.message);
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Login';
            }
        });
    }
});