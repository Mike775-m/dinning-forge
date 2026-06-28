/**
 * Dining Forge - Main Application Module
 * Handles core functionality, UI interactions, and global utilities
 */

class DiningForge {
    constructor() {
        this.version = '1.0.0';
        this.baseUrl = window.location.origin + '/DiningForge';
        this.cart = new Cart();
        this.notifications = new Notifications();
        this.init();
    }
    
    init() {
        this.initEventListeners();
        this.initTooltips();
        this.initDropdowns();
        this.initModals();
        this.updateDateTime();
        this.checkNotifications();
        
        // Initialize based on current page
        const page = document.body.dataset.page;
        if (page) {
            this[`init${page}`]?.();
        }
    }
    
    initEventListeners() {
        // Global click handler for dynamic elements
        document.addEventListener('click', (e) => {
            // Handle delete buttons
            if (e.target.matches('.delete-btn') || e.target.closest('.delete-btn')) {
                const btn = e.target.closest('.delete-btn');
                const id = btn.dataset.id;
                const type = btn.dataset.type;
                this.confirmDelete(id, type);
            }
            
            // Handle print buttons
            if (e.target.matches('.print-btn') || e.target.closest('.print-btn')) {
                this.printPage();
            }
            
            // Handle refresh buttons
            if (e.target.matches('.refresh-btn') || e.target.closest('.refresh-btn')) {
                this.refreshData();
            }
        });
        
        // Handle form submissions
        document.addEventListener('submit', (e) => {
            if (e.target.matches('.ajax-form')) {
                e.preventDefault();
                this.handleAjaxForm(e.target);
            }
        });
        
        // Handle input validation
        document.addEventListener('input', (e) => {
            if (e.target.matches('input[pattern]')) {
                this.validateInput(e.target);
            }
        });
    }
    
    initTooltips() {
        const tooltips = document.querySelectorAll('[data-tooltip]');
        tooltips.forEach(element => {
            element.addEventListener('mouseenter', (e) => {
                this.showTooltip(e.target);
            });
            element.addEventListener('mouseleave', (e) => {
                this.hideTooltip(e.target);
            });
        });
    }
    
    showTooltip(element) {
        const text = element.dataset.tooltip;
        const tooltip = document.createElement('div');
        tooltip.className = 'tooltip-custom';
        tooltip.textContent = text;
        tooltip.id = 'temp-tooltip';
        
        const rect = element.getBoundingClientRect();
        tooltip.style.top = `${rect.top - 30}px`;
        tooltip.style.left = `${rect.left + rect.width / 2}px`;
        
        document.body.appendChild(tooltip);
        
        setTimeout(() => {
            tooltip.classList.add('show');
        }, 10);
    }
    
    hideTooltip() {
        const tooltip = document.getElementById('temp-tooltip');
        if (tooltip) {
            tooltip.remove();
        }
    }
    
    initDropdowns() {
        document.querySelectorAll('.dropdown-toggle').forEach(toggle => {
            toggle.addEventListener('click', (e) => {
                e.preventDefault();
                const dropdown = e.target.closest('.dropdown');
                dropdown.classList.toggle('show');
            });
        });
        
        // Close dropdowns when clicking outside
        document.addEventListener('click', (e) => {
            if (!e.target.closest('.dropdown')) {
                document.querySelectorAll('.dropdown.show').forEach(dropdown => {
                    dropdown.classList.remove('show');
                });
            }
        });
    }
    
    initModals() {
        document.querySelectorAll('[data-toggle="modal"]').forEach(button => {
            button.addEventListener('click', (e) => {
                const target = button.dataset.target;
                const modal = document.querySelector(target);
                if (modal) {
                    this.openModal(modal);
                }
            });
        });
        
        // Close modal on backdrop click
        document.querySelectorAll('.modal').forEach(modal => {
            modal.addEventListener('click', (e) => {
                if (e.target === modal) {
                    this.closeModal(modal);
                }
            });
        });
        
        // Close modal on escape key
        document.addEventListener('keydown', (e) => {
            if (e.key === 'Escape') {
                document.querySelectorAll('.modal.show').forEach(modal => {
                    this.closeModal(modal);
                });
            }
        });
    }
    
    openModal(modal) {
        modal.classList.add('show');
        document.body.style.overflow = 'hidden';
        
        // Create backdrop if not exists
        if (!document.querySelector('.modal-backdrop')) {
            const backdrop = document.createElement('div');
            backdrop.className = 'modal-backdrop show';
            document.body.appendChild(backdrop);
        }
    }
    
    closeModal(modal) {
        modal.classList.remove('show');
        document.body.style.overflow = '';
        
        const backdrop = document.querySelector('.modal-backdrop');
        if (backdrop) {
            backdrop.remove();
        }
    }
    
    async handleAjaxForm(form) {
        const formData = new FormData(form);
        const url = form.action || window.location.href;
        const method = form.method || 'POST';
        const submitBtn = form.querySelector('[type="submit"]');
        
        // Disable submit button
        if (submitBtn) {
            submitBtn.disabled = true;
            submitBtn.innerHTML = '<span class="spinner-border spinner-border-sm"></span> Processing...';
        }
        
        try {
            const response = await fetch(url, {
                method: method,
                body: formData,
                headers: {
                    'X-Requested-With': 'XMLHttpRequest'
                }
            });
            
            const data = await response.json();
            
            if (data.success) {
                this.notifications.show('Success!', data.message || 'Operation completed successfully', 'success');
                
                // Refresh data if needed
                if (data.refresh) {
                    this.refreshData();
                }
                
                // Close modal if specified
                if (data.closeModal) {
                    const modal = form.closest('.modal');
                    if (modal) {
                        this.closeModal(modal);
                    }
                }
                
                // Reset form if specified
                if (data.resetForm) {
                    form.reset();
                }
            } else {
                this.notifications.show('Error!', data.error || 'Operation failed', 'error');
            }
        } catch (error) {
            console.error('Form submission error:', error);
            this.notifications.show('Error!', 'An unexpected error occurred', 'error');
        } finally {
            // Re-enable submit button
            if (submitBtn) {
                submitBtn.disabled = false;
                submitBtn.innerHTML = 'Submit';
            }
        }
    }
    
    validateInput(input) {
        const pattern = new RegExp(input.pattern);
        const valid = pattern.test(input.value);
        
        if (valid) {
            input.classList.add('is-valid');
            input.classList.remove('is-invalid');
        } else {
            input.classList.add('is-invalid');
            input.classList.remove('is-valid');
        }
    }
    
    confirmDelete(id, type) {
        if (confirm(`Are you sure you want to delete this ${type}?`)) {
            // Implement delete logic
            console.log(`Deleting ${type} with id: ${id}`);
        }
    }
    
    printPage() {
        window.print();
    }
    
    refreshData() {
        window.location.reload();
    }
    
    updateDateTime() {
        const dateTimeElements = document.querySelectorAll('[data-datetime]');
        if (dateTimeElements.length > 0) {
            const update = () => {
                const now = new Date();
                dateTimeElements.forEach(el => {
                    const format = el.dataset.datetime || 'full';
                    el.textContent = this.formatDateTime(now, format);
                });
            };
            
            update();
            setInterval(update, 1000);
        }
    }
    
    formatDateTime(date, format) {
        switch (format) {
            case 'time':
                return date.toLocaleTimeString();
            case 'date':
                return date.toLocaleDateString('en-US', { 
                    weekday: 'long', 
                    year: 'numeric', 
                    month: 'long', 
                    day: 'numeric' 
                });
            case 'full':
            default:
                return `${date.toLocaleDateString()} ${date.toLocaleTimeString()}`;
        }
    }
    
    checkNotifications() {
        // Check for notifications every 30 seconds
        setInterval(async () => {
            if (auth.isAuthenticated()) {
                try {
                    const response = await fetch(`${this.baseUrl}/api/notifications.php`, {
                        headers: auth.getAuthHeaders()
                    });
                    const data = await response.json();
                    
                    if (data.notifications?.length > 0) {
                        data.notifications.forEach(notification => {
                            this.notifications.show(notification.title, notification.message, notification.type);
                        });
                    }
                } catch (error) {
                    console.error('Notification check error:', error);
                }
            }
        }, 30000);
    }
    
    // Page-specific initializations
    initMenu() {
        // Menu page specific functionality
        console.log('Menu page initialized');
    }
    
    initBooking() {
        // Booking page specific functionality
        console.log('Booking page initialized');
    }
    
    initOrders() {
        // Orders page specific functionality
        console.log('Orders page initialized');
    }
}

// Cart Module
class Cart {
    constructor() {
        this.items = JSON.parse(localStorage.getItem('cart')) || [];
        this.updateCartCount();
    }
    
    addItem(item) {
        const existing = this.items.find(i => i.id === item.id);
        
        if (existing) {
            existing.quantity += item.quantity || 1;
        } else {
            this.items.push({
                id: item.id,
                name: item.name,
                price: item.price,
                quantity: item.quantity || 1
            });
        }
        
        this.save();
        this.showNotification(`${item.name} added to cart`);
    }
    
    removeItem(itemId) {
        const index = this.items.findIndex(i => i.id === itemId);
        if (index !== -1) {
            const item = this.items[index];
            this.items.splice(index, 1);
            this.save();
            this.showNotification(`${item.name} removed from cart`);
        }
    }
    
    updateQuantity(itemId, quantity) {
        const item = this.items.find(i => i.id === itemId);
        if (item) {
            if (quantity <= 0) {
                this.removeItem(itemId);
            } else {
                item.quantity = quantity;
                this.save();
            }
        }
    }
    
    clear() {
        this.items = [];
        this.save();
    }
    
    getTotal() {
        return this.items.reduce((sum, item) => sum + (item.price * item.quantity), 0);
    }
    
    getCount() {
        return this.items.reduce((count, item) => count + item.quantity, 0);
    }
    
    save() {
        localStorage.setItem('cart', JSON.stringify(this.items));
        this.updateCartCount();
    }
    
    updateCartCount() {
        const countElements = document.querySelectorAll('.cart-count');
        const count = this.getCount();
        countElements.forEach(el => {
            el.textContent = count;
            el.style.display = count > 0 ? 'inline' : 'none';
        });
    }
    
    showNotification(message) {
        const notification = new Notifications();
        notification.show('Cart Updated', message, 'info');
    }
}

// Notifications Module
class Notifications {
    constructor() {
        this.container = this.createContainer();
    }
    
    createContainer() {
        let container = document.querySelector('.notification-container');
        if (!container) {
            container = document.createElement('div');
            container.className = 'notification-container';
            container.style.cssText = `
                position: fixed;
                top: 20px;
                right: 20px;
                z-index: 9999;
            `;
            document.body.appendChild(container);
        }
        return container;
    }
    
    show(title, message, type = 'info', duration = 5000) {
        const notification = document.createElement('div');
        notification.className = `notification notification-${type}`;
        notification.style.cssText = `
            background: white;
            border-radius: 8px;
            padding: 15px 20px;
            margin-bottom: 10px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.15);
            animation: slideIn 0.3s ease;
            max-width: 350px;
            border-left: 4px solid ${this.getColor(type)};
        `;
        
        notification.innerHTML = `
            <div style="display: flex; align-items: start;">
                <div style="margin-right: 10px;">${this.getIcon(type)}</div>
                <div style="flex: 1;">
                    <strong style="display: block; margin-bottom: 5px;">${title}</strong>
                    <p style="margin: 0; font-size: 0.9rem; color: #666;">${message}</p>
                </div>
                <button onclick="this.parentElement.parentElement.remove()" style="background: none; border: none; cursor: pointer; color: #999;">
                    &times;
                </button>
            </div>
        `;
        
        this.container.appendChild(notification);
        
        // Auto remove after duration
        setTimeout(() => {
            notification.style.animation = 'slideOut 0.3s ease';
            setTimeout(() => notification.remove(), 300);
        }, duration);
    }
    
    getColor(type) {
        const colors = {
            success: '#48bb78',
            error: '#f56565',
            warning: '#ecc94b',
            info: '#4299e1'
        };
        return colors[type] || colors.info;
    }
    
    getIcon(type) {
        const icons = {
            success: '✓',
            error: '✗',
            warning: '⚠',
            info: 'ℹ'
        };
        return `<span style="color: ${this.getColor(type)}; font-weight: bold;">${icons[type] || icons.info}</span>`;
    }
}

// Initialize application
document.addEventListener('DOMContentLoaded', () => {
    window.app = new DiningForge();
});

// Export for use in other modules
window.DiningForge = DiningForge;