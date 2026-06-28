/**
 * Dining Forge - Authentication Module
 * Handles user authentication, session management, and 2FA
 */

class Auth {
    constructor() {
        this.baseUrl = window.location.origin + '/DiningForge';
        this.sessionToken = localStorage.getItem('session_token');
        this.currentUser = JSON.parse(localStorage.getItem('user') || 'null');
        this.init();
    }
    
    init() {
        // Check session on page load
        this.checkSession();
        
        // Add auth headers to all fetch requests
        this.interceptFetch();
    }
    
    /**
     * Login user
     * @param {string} username - Username or email
     * @param {string} password - Password
     * @param {boolean} remember - Remember me
     * @returns {Promise} - Login result
     */
    async login(username, password, remember = false) {
        try {
            const response = await fetch(`${this.baseUrl}/api/login.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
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
                    // Store user ID for OTP verification
                    sessionStorage.setItem('2fa_user_id', data.user_id);
                    return {
                        requires_otp: true,
                        user_id: data.user_id
                    };
                } else {
                    // Store session data
                    this.setSession(data.session_token, data.user);
                    this.logActivity('login', 'Login successful');
                    
                    return {
                        success: true,
                        user: data.user,
                        redirect: data.redirect
                    };
                }
            } else {
                throw new Error(data.error || 'Login failed');
            }
        } catch (error) {
            console.error('Login error:', error);
            throw error;
        }
    }
    
    /**
     * Verify OTP for 2FA
     * @param {string} userId - User ID
     * @param {string} otp - OTP code
     * @returns {Promise} - Verification result
     */
    async verifyOTP(userId, otp) {
        try {
            const response = await fetch(`${this.baseUrl}/api/verify-otp.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    user_id: userId,
                    otp: otp
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.setSession(data.session_token, data.user);
                sessionStorage.removeItem('2fa_user_id');
                this.logActivity('2fa_verify', '2FA verification successful');
                
                return {
                    success: true,
                    user: data.user,
                    redirect: data.redirect
                };
            } else {
                throw new Error(data.error || 'OTP verification failed');
            }
        } catch (error) {
            console.error('OTP verification error:', error);
            throw error;
        }
    }
    
    /**
     * Register new user
     * @param {Object} userData - User registration data
     * @returns {Promise} - Registration result
     */
    async register(userData) {
        try {
            const response = await fetch(`${this.baseUrl}/api/register.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify(userData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.logActivity('register', 'User registered successfully');
                return data;
            } else {
                throw new Error(data.error || 'Registration failed');
            }
        } catch (error) {
            console.error('Registration error:', error);
            throw error;
        }
    }
    
    /**
     * Logout user
     * @returns {Promise} - Logout result
     */
    async logout() {
        try {
            const response = await fetch(`${this.baseUrl}/api/logout.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    session_token: this.sessionToken
                })
            });
            
            const data = await response.json();
            
            // Clear local session
            this.clearSession();
            this.logActivity('logout', 'Logout successful');
            
            // Redirect to login page
            window.location.href = `${this.baseUrl}/login.php`;
            
            return data;
        } catch (error) {
            console.error('Logout error:', error);
            // Still clear local session even if API fails
            this.clearSession();
            window.location.href = `${this.baseUrl}/login.php`;
        }
    }
    
    /**
     * Check if user is authenticated
     * @returns {boolean} - Authentication status
     */
    isAuthenticated() {
        return !!this.sessionToken && !!this.currentUser;
    }
    
    /**
     * Get current user
     * @returns {Object|null} - Current user or null
     */
    getCurrentUser() {
        return this.currentUser;
    }
    
    /**
     * Get user role
     * @returns {string|null} - User role or null
     */
    getUserRole() {
        return this.currentUser?.role || null;
    }
    
    /**
     * Check if user has required role
     * @param {string|Array} roles - Required role(s)
     * @returns {boolean} - Authorization status
     */
    hasRole(roles) {
        if (!this.currentUser) return false;
        
        if (Array.isArray(roles)) {
            return roles.includes(this.currentUser.role);
        }
        return this.currentUser.role === roles;
    }
    
    /**
     * Check session validity
     */
    async checkSession() {
        if (!this.isAuthenticated()) return;
        
        try {
            const response = await fetch(`${this.baseUrl}/api/check-session.php`, {
                method: 'POST',
                headers: this.getAuthHeaders()
            });
            
            const data = await response.json();
            
            if (!data.valid) {
                this.clearSession();
                window.location.href = `${this.baseUrl}/login.php?expired=1`;
            }
        } catch (error) {
            console.error('Session check error:', error);
        }
    }
    
    /**
     * Set session data
     * @param {string} token - Session token
     * @param {Object} user - User data
     */
    setSession(token, user) {
        this.sessionToken = token;
        this.currentUser = user;
        localStorage.setItem('session_token', token);
        localStorage.setItem('user', JSON.stringify(user));
        
        // Set cookie for PHP session
        document.cookie = `session_token=${token}; path=/; max-age=${60*60*24}`;
    }
    
    /**
     * Clear session data
     */
    clearSession() {
        this.sessionToken = null;
        this.currentUser = null;
        localStorage.removeItem('session_token');
        localStorage.removeItem('user');
        sessionStorage.clear();
        
        // Clear cookie
        document.cookie = 'session_token=; path=/; expires=Thu, 01 Jan 1970 00:00:01 GMT';
    }
    
    /**
     * Get auth headers for API requests
     * @returns {Object} - Headers object
     */
    getAuthHeaders() {
        return {
            'Content-Type': 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
            'X-Session-Token': this.sessionToken || ''
        };
    }
    
    /**
     * Intercept fetch to add auth headers
     */
    interceptFetch() {
        const originalFetch = window.fetch;
        
        window.fetch = (url, options = {}) => {
            // Add auth headers for API requests
            if (url.includes('/api/') && this.sessionToken) {
                options.headers = {
                    ...options.headers,
                    ...this.getAuthHeaders()
                };
            }
            
            return originalFetch(url, options);
        };
    }
    
    /**
     * Log user activity
     * @param {string} action - Action performed
     * @param {string} details - Additional details
     */
    async logActivity(action, details) {
        if (!this.currentUser) return;
        
        try {
            await fetch(`${this.baseUrl}/api/log-activity.php`, {
                method: 'POST',
                headers: this.getAuthHeaders(),
                body: JSON.stringify({
                    action: action,
                    details: details
                })
            });
        } catch (error) {
            console.error('Activity logging error:', error);
        }
    }
    
    /**
     * Request password reset
     * @param {string} email - User email
     * @returns {Promise} - Reset result
     */
    async requestPasswordReset(email) {
        try {
            const response = await fetch(`${this.baseUrl}/api/forgot-password.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ email: email })
            });
            
            return await response.json();
        } catch (error) {
            console.error('Password reset request error:', error);
            throw error;
        }
    }
    
    /**
     * Reset password with token
     * @param {string} token - Reset token
     * @param {string} password - New password
     * @returns {Promise} - Reset result
     */
    async resetPassword(token, password) {
        try {
            const response = await fetch(`${this.baseUrl}/api/reset-password.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({
                    token: token,
                    password: password
                })
            });
            
            return await response.json();
        } catch (error) {
            console.error('Password reset error:', error);
            throw error;
        }
    }
    
    /**
     * Update user profile
     * @param {Object} profileData - Profile data
     * @returns {Promise} - Update result
     */
    async updateProfile(profileData) {
        try {
            const response = await fetch(`${this.baseUrl}/api/update-profile.php`, {
                method: 'POST',
                headers: this.getAuthHeaders(),
                body: JSON.stringify(profileData)
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Update stored user data
                this.currentUser = {
                    ...this.currentUser,
                    ...data.user
                };
                localStorage.setItem('user', JSON.stringify(this.currentUser));
            }
            
            return data;
        } catch (error) {
            console.error('Profile update error:', error);
            throw error;
        }
    }
    
    /**
     * Change password
     * @param {string} currentPassword - Current password
     * @param {string} newPassword - New password
     * @returns {Promise} - Change result
     */
    async changePassword(currentPassword, newPassword) {
        try {
            const response = await fetch(`${this.baseUrl}/api/change-password.php`, {
                method: 'POST',
                headers: this.getAuthHeaders(),
                body: JSON.stringify({
                    current_password: currentPassword,
                    new_password: newPassword
                })
            });
            
            return await response.json();
        } catch (error) {
            console.error('Password change error:', error);
            throw error;
        }
    }
}

// Initialize Auth instance
const auth = new Auth();

// Export for use in other modules
window.auth = auth;