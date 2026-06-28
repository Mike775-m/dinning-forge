/**
 * Dining Forge - M-Pesa Integration Module
 * Handles M-Pesa STK Push, payment processing, and transaction management
 */

class MpesaAPI {
    constructor() {
        this.baseUrl = window.location.origin;
        this.environment = 'sandbox'; // sandbox or production
        this.shortcode = '174379'; // Sandbox shortcode
        this.callbackUrl = `${this.baseUrl}/api/mpesa_callback.php`;
        this.init();
    }
    
    init() {
        // Check for pending payments on page load
        this.checkPendingPayments();
    }
    
    /**
     * Initiate STK Push payment
     * @param {Object} paymentData - Payment details
     * @returns {Promise} - STK Push result
     */
    async stkPush(paymentData) {
        try {
            // Validate payment data
            this.validatePaymentData(paymentData);
            
            // Format phone number
            const phone = this.formatPhoneNumber(paymentData.phone);
            
            const response = await fetch(`${this.baseUrl}/api/stk_push.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-Session-Token': auth.sessionToken
                },
                body: JSON.stringify({
                    phone: phone,
                    amount: paymentData.amount,
                    reference: paymentData.reference,
                    description: paymentData.description,
                    type: paymentData.type // 'order' or 'booking'
                })
            });
            
            const data = await response.json();
            
            if (data.success) {
                // Store pending payment
                this.storePendingPayment({
                    merchantRequestID: data.data.MerchantRequestID,
                    checkoutRequestID: data.data.CheckoutRequestID,
                    ...paymentData
                });
                
                // Start polling for payment status
                this.startPolling(data.data.CheckoutRequestID);
                
                return {
                    success: true,
                    message: 'STK Push sent successfully',
                    data: data.data
                };
            } else {
                throw new Error(data.error || 'STK Push failed');
            }
        } catch (error) {
            console.error('STK Push error:', error);
            throw error;
        }
    }
    
    /**
     * Query transaction status
     * @param {string} checkoutRequestID - Checkout request ID
     * @returns {Promise} - Transaction status
     */
    async queryStatus(checkoutRequestID) {
        try {
            const response = await fetch(`${this.baseUrl}/api/query_status.php`, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-Requested-With': 'XMLHttpRequest'
                },
                body: JSON.stringify({
                    checkoutRequestID: checkoutRequestID
                })
            });
            
            return await response.json();
        } catch (error) {
            console.error('Status query error:', error);
            throw error;
        }
    }
    
    /**
     * Validate payment data
     * @param {Object} data - Payment data to validate
     */
    validatePaymentData(data) {
        if (!data.phone) {
            throw new Error('Phone number is required');
        }
        
        if (!data.amount || data.amount <= 0) {
            throw new Error('Valid amount is required');
        }
        
        if (!data.reference) {
            throw new Error('Payment reference is required');
        }
        
        if (!data.type || !['order', 'booking'].includes(data.type)) {
            throw new Error('Valid payment type is required');
        }
    }
    
    /**
     * Format phone number to international format
     * @param {string} phone - Phone number to format
     * @returns {string} - Formatted phone number
     */
    formatPhoneNumber(phone) {
        // Remove all non-numeric characters
        let cleaned = phone.replace(/\D/g, '');
        
        // Handle different formats
        if (cleaned.startsWith('0')) {
            // 0712345678 -> 254712345678
            return '254' + cleaned.substring(1);
        } else if (cleaned.startsWith('7')) {
            // 712345678 -> 254712345678
            return '254' + cleaned;
        } else if (cleaned.startsWith('254')) {
            // 254712345678 -> keep as is
            return cleaned;
        } else if (cleaned.startsWith('+254')) {
            // +254712345678 -> 254712345678
            return cleaned.substring(1);
        } else {
            throw new Error('Invalid phone number format');
        }
    }
    
    /**
     * Store pending payment in localStorage
     * @param {Object} payment - Payment data
     */
    storePendingPayment(payment) {
        let pending = JSON.parse(localStorage.getItem('pending_payments')) || [];
        pending.push({
            ...payment,
            timestamp: new Date().toISOString(),
            status: 'pending'
        });
        localStorage.setItem('pending_payments', JSON.stringify(pending));
    }
    
    /**
     * Update pending payment status
     * @param {string} checkoutRequestID - Checkout request ID
     * @param {string} status - New status
     * @param {Object} data - Additional data
     */
    updatePendingPayment(checkoutRequestID, status, data = {}) {
        let pending = JSON.parse(localStorage.getItem('pending_payments')) || [];
        const index = pending.findIndex(p => p.checkoutRequestID === checkoutRequestID);
        
        if (index !== -1) {
            pending[index] = {
                ...pending[index],
                status: status,
                ...data,
                updatedAt: new Date().toISOString()
            };
            localStorage.setItem('pending_payments', JSON.stringify(pending));
        }
    }
    
    /**
     * Check for pending payments
     */
    checkPendingPayments() {
        const pending = JSON.parse(localStorage.getItem('pending_payments')) || [];
        const now = new Date();
        
        pending.forEach(payment => {
            // Check if payment is less than 1 hour old
            const paymentTime = new Date(payment.timestamp);
            const hoursDiff = (now - paymentTime) / (1000 * 60 * 60);
            
            if (hoursDiff < 1 && payment.status === 'pending' && payment.checkoutRequestID) {
                this.startPolling(payment.checkoutRequestID);
            }
        });
    }
    
    /**
     * Start polling for payment status
     * @param {string} checkoutRequestID - Checkout request ID
     */
    startPolling(checkoutRequestID) {
        let attempts = 0;
        const maxAttempts = 30; // Poll for 30 seconds
        
        const poll = setInterval(async () => {
            attempts++;
            
            try {
                const result = await this.queryStatus(checkoutRequestID);
                
                if (result.status === 'completed') {
                    clearInterval(poll);
                    this.handlePaymentSuccess(checkoutRequestID, result);
                } else if (result.status === 'failed' || attempts >= maxAttempts) {
                    clearInterval(poll);
                    this.handlePaymentFailure(checkoutRequestID, result);
                }
            } catch (error) {
                console.error('Polling error:', error);
                if (attempts >= maxAttempts) {
                    clearInterval(poll);
                }
            }
        }, 1000); // Poll every second
    }
    
    /**
     * Handle successful payment
     * @param {string} checkoutRequestID - Checkout request ID
     * @param {Object} data - Transaction data
     */
    handlePaymentSuccess(checkoutRequestID, data) {
        this.updatePendingPayment(checkoutRequestID, 'completed', {
            receipt: data.receipt,
            completedAt: new Date().toISOString()
        });
        
        // Show success notification
        const notification = new Notifications();
        notification.show(
            'Payment Successful!',
            `Transaction completed. Receipt: ${data.receipt}`,
            'success'
        );
        
        // Dispatch event for other parts of the app
        window.dispatchEvent(new CustomEvent('mpesa:payment-completed', {
            detail: { checkoutRequestID, data }
        }));
        
        // Redirect if on payment page
        if (window.location.pathname.includes('payment.php')) {
            setTimeout(() => {
                window.location.href = `${this.baseUrl}/payment-success.php?ref=${data.receipt}`;
            }, 2000);
        }
    }
    
    /**
     * Handle payment failure
     * @param {string} checkoutRequestID - Checkout request ID
     * @param {Object} data - Error data
     */
    handlePaymentFailure(checkoutRequestID, data) {
        this.updatePendingPayment(checkoutRequestID, 'failed', {
            error: data.error || 'Payment failed',
            failedAt: new Date().toISOString()
        });
        
        // Show error notification
        const notification = new Notifications();
        notification.show(
            'Payment Failed',
            data.error || 'Transaction failed. Please try again.',
            'error'
        );
        
        // Dispatch event
        window.dispatchEvent(new CustomEvent('mpesa:payment-failed', {
            detail: { checkoutRequestID, error: data.error }
        }));
    }
    
    /**
     * Get transaction history
     * @param {Object} filters - Filter options
     * @returns {Promise} - Transaction history
     */
    async getTransactionHistory(filters = {}) {
        try {
            const queryParams = new URLSearchParams(filters).toString();
            const response = await fetch(`${this.baseUrl}/api/transactions.php?${queryParams}`, {
                headers: auth.getAuthHeaders()
            });
            
            return await response.json();
        } catch (error) {
            console.error('Transaction history error:', error);
            throw error;
        }
    }
    
    /**
     * Generate payment form
     * @param {Object} paymentData - Payment data
     * @returns {string} - HTML form
     */
    generatePaymentForm(paymentData) {
        return `
            <div class="mpesa-payment-form">
                <div class="mpesa-header">
                    <i class="bi bi-phone"></i>
                    <h4>Lipa Na M-Pesa</h4>
                </div>
                
                <div class="payment-details">
                    <div class="detail-item">
                        <span class="label">Amount:</span>
                        <span class="value">KES ${paymentData.amount}</span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Reference:</span>
                        <span class="value">${paymentData.reference}</span>
                    </div>
                    <div class="detail-item">
                        <span class="label">Description:</span>
                        <span class="value">${paymentData.description}</span>
                    </div>
                </div>
                
                <form id="mpesaPaymentForm" class="mpesa-form">
                    <div class="form-group">
                        <label>M-Pesa Phone Number</label>
                        <div class="input-group">
                            <span class="input-group-text">+254</span>
                            <input type="tel" 
                                   id="mpesaPhone" 
                                   class="form-control" 
                                   placeholder="712345678"
                                   pattern="[0-9]{9}"
                                   maxlength="9"
                                   required>
                        </div>
                        <small class="form-text">Enter the 9-digit M-Pesa registered number</small>
                    </div>
                    
                    <button type="submit" class="btn btn-mpesa btn-block">
                        <i class="bi bi-send"></i> Send STK Push
                    </button>
                </form>
                
                <div class="mpesa-instructions">
                    <p><i class="bi bi-info-circle"></i> You will receive a prompt on your phone to enter your M-Pesa PIN</p>
                </div>
            </div>
        `;
    }
    
    /**
     * Validate STK Push response
     * @param {Object} response - API response
     * @returns {boolean} - Validation result
     */
    validateSTKResponse(response) {
        if (!response) return false;
        
        // Check for success response code
        if (response.ResponseCode === '0') {
            return true;
        }
        
        // Check for common error codes
        const errorCodes = {
            '1': 'Insufficient balance',
            '2': 'Wrong PIN',
            '3': 'Transaction cancelled',
            '4': 'Transaction declined',
            '1037': 'Timeout - Please try again'
        };
        
        if (response.ResponseCode in errorCodes) {
            throw new Error(errorCodes[response.ResponseCode]);
        }
        
        return false;
    }
    
    /**
     * Get payment status display
     * @param {string} status - Payment status
     * @returns {Object} - Status display info
     */
    getStatusDisplay(status) {
        const displays = {
            'pending': {
                text: 'Pending',
                class: 'warning',
                icon: 'bi-hourglass'
            },
            'completed': {
                text: 'Completed',
                class: 'success',
                icon: 'bi-check-circle'
            },
            'failed': {
                text: 'Failed',
                class: 'danger',
                icon: 'bi-x-circle'
            },
            'cancelled': {
                text: 'Cancelled',
                class: 'secondary',
                icon: 'bi-slash-circle'
            }
        };
        
        return displays[status] || displays.pending;
    }
    
    /**
     * Cancel pending payment
     * @param {string} checkoutRequestID - Checkout request ID
     */
    cancelPayment(checkoutRequestID) {
        this.updatePendingPayment(checkoutRequestID, 'cancelled');
        
        // Dispatch event
        window.dispatchEvent(new CustomEvent('mpesa:payment-cancelled', {
            detail: { checkoutRequestID }
        }));
    }
    
    /**
     * Clear all pending payments
     */
    clearPendingPayments() {
        localStorage.removeItem('pending_payments');
    }
}

// Initialize M-Pesa instance
const mpesa = new MpesaAPI();

// Export for use in other modules
window.mpesa = mpesa;

// M-Pesa UI Components
class MpesaUI {
    constructor() {
        this.mpesa = mpesa;
    }
    
    /**
     * Create payment button
     * @param {Object} paymentData - Payment data
     * @returns {HTMLElement} - Payment button
     */
    createPaymentButton(paymentData) {
        const button = document.createElement('button');
        button.className = 'btn btn-mpesa';
        button.innerHTML = '<i class="bi bi-phone"></i> Pay with M-Pesa';
        
        button.addEventListener('click', async (e) => {
            e.preventDefault();
            await this.showPaymentModal(paymentData);
        });
        
        return button;
    }
    
    /**
     * Show payment modal
     * @param {Object} paymentData - Payment data
     */
    async showPaymentModal(paymentData) {
        // Create modal
        const modal = document.createElement('div');
        modal.className = 'modal show';
        modal.style.display = 'block';
        modal.innerHTML = `
            <div class="modal-dialog">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title">M-Pesa Payment</h5>
                        <button type="button" class="btn-close" onclick="this.closest('.modal').remove()"></button>
                    </div>
                    <div class="modal-body">
                        ${this.mpesa.generatePaymentForm(paymentData)}
                    </div>
                </div>
            </div>
        `;
        
        document.body.appendChild(modal);
        
        // Handle form submission
        const form = document.getElementById('mpesaPaymentForm');
        form.addEventListener('submit', async (e) => {
            e.preventDefault();
            
            const phone = document.getElementById('mpesaPhone').value;
            const submitBtn = form.querySelector('button[type="submit"]');
            
            try {
                submitBtn.disabled = true;
                submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Sending...';
                
                const result = await this.mpesa.stkPush({
                    ...paymentData,
                    phone: phone
                });
                
                if (result.success) {
                    // Show success message
                    const messageDiv = document.createElement('div');
                    messageDiv.className = 'alert alert-success mt-3';
                    messageDiv.innerHTML = `
                        <i class="bi bi-check-circle"></i>
                        STK Push sent! Check your phone to complete the payment.
                    `;
                    form.appendChild(messageDiv);
                    
                    // Close modal after delay
                    setTimeout(() => {
                        modal.remove();
                    }, 5000);
                }
            } catch (error) {
                alert(error.message);
                submitBtn.disabled = false;
                submitBtn.innerHTML = '<i class="bi bi-send"></i> Send STK Push';
            }
        });
    }
}

// Initialize M-Pesa UI
window.mpesaUI = new MpesaUI();

// Export modules
export { MpesaAPI, MpesaUI };