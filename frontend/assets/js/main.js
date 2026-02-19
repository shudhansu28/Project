// API Configuration
const API_URL = 'http://localhost:8080/E-commerce1/backend/index.php';

// API Service
class API {
    static async request(endpoint, options = {}) {
        const url = `${API_URL}${endpoint}`;
        const token = localStorage.getItem('token');

        const config = {
            headers: {
                'Content-Type': 'application/json',
                ...(token && { 'Authorization': `Bearer ${token}` }),
                ...options.headers
            },
            ...options
        };

        try {
            const response = await fetch(url, config);
            const data = await response.json();

            if (!response.ok) {
                // Global handle session expiry
                if (response.status === 401 && data.message === 'Invalid or expired token') {
                    Auth.logout('login.html?message=session_expired');
                }
                throw new Error(data.message || 'Request failed');
            }

            return data;
        } catch (error) {
            console.error('API Error:', error);
            throw error;
        }
    }

    static get(endpoint) {
        return this.request(endpoint, { method: 'GET' });
    }

    static post(endpoint, body) {
        return this.request(endpoint, {
            method: 'POST',
            body: JSON.stringify(body)
        });
    }

    static put(endpoint, body) {
        return this.request(endpoint, {
            method: 'PUT',
            body: JSON.stringify(body)
        });
    }

    static delete(endpoint, body = null) {
        return this.request(endpoint, {
            method: 'DELETE',
            ...(body && { body: JSON.stringify(body) })
        });
    }
}

// Auth Service
class Auth {
    static isLoggedIn() {
        return !!localStorage.getItem('token');
    }

    static getUser() {
        const userStr = localStorage.getItem('user');
        return userStr ? JSON.parse(userStr) : null;
    }

    static setAuth(token, user) {
        localStorage.setItem('token', token);
        localStorage.setItem('user', JSON.stringify(user));
    }

    static logout(redirectUrl = 'index.html') {
        localStorage.removeItem('token');
        localStorage.removeItem('user');
        window.location.href = redirectUrl;
    }

    static async getCurrentUser() {
        try {
            const response = await API.get('/api/auth/me');
            if (response.success) {
                localStorage.setItem('user', JSON.stringify(response.data));
                return response.data;
            }
        } catch (error) {
            this.logout();
        }
        return null;
    }
}

// Cart Service
class Cart {
    static getCartCount() {
        const count = localStorage.getItem('cartCount') || '0';
        return parseInt(count);
    }

    static setCartCount(count) {
        localStorage.setItem('cartCount', count.toString());
        this.updateCartBadge();
    }

    static updateCartBadge() {
        const badge = document.getElementById('cartCount');
        if (badge) {
            badge.textContent = this.getCartCount();
        }
    }

    static async fetchCart() {
        if (!Auth.isLoggedIn()) return;

        try {
            const response = await API.get('/api/cart');
            if (response.success) {
                this.setCartCount(response.data.item_count || 0);
            }
        } catch (error) {
            console.error('Failed to fetch cart:', error);
        }
    }

    static async addToCart(productId, quantity = 1) {
        if (!Auth.isLoggedIn()) {
            showToast('Please login to add items to cart', 'error');
            setTimeout(() => window.location.href = 'login.html', 1500);
            return;
        }

        try {
            const response = await API.post('/api/cart', {
                product_id: productId,
                quantity: quantity
            });

            if (response.success) {
                this.setCartCount(response.data.item_count || 0);
                showToast('Added to cart!', 'success');
                return true;
            }
        } catch (error) {
            showToast(error.message || 'Failed to add to cart', 'error');
            return false;
        }
    }
}

// Wishlist Service
class Wishlist {
    static getWishlistCount() {
        const count = localStorage.getItem('wishlistCount') || '0';
        return parseInt(count);
    }

    static setWishlistCount(count) {
        localStorage.setItem('wishlistCount', count.toString());
        this.updateWishlistBadge();
    }

    static updateWishlistBadge() {
        const badge = document.getElementById('wishlistCount');
        if (badge) {
            badge.textContent = this.getWishlistCount();
        }
    }

    static async fetchWishlist() {
        if (!Auth.isLoggedIn()) return;

        try {
            const response = await API.get('/api/wishlist');
            if (response.success) {
                this.setWishlistCount(response.data.count || 0);
            }
        } catch (error) {
            console.error('Failed to fetch wishlist:', error);
        }
    }

    static async addToWishlist(productId) {
        if (!Auth.isLoggedIn()) {
            showToast('Please login to add to wishlist', 'error');
            setTimeout(() => window.location.href = 'login.html', 1500);
            return;
        }

        try {
            const response = await API.post('/api/wishlist', {
                product_id: productId
            });

            if (response.success) {
                this.setWishlistCount(response.data.count || 0);
                showToast('Item added to wishlist!', 'success');
                return true;
            }
        } catch (error) {
            showToast(error.message || 'Failed to add to wishlist', 'error');
            return false;
        }
    }

    static async removeFromWishlist(productId) {
        if (!Auth.isLoggedIn()) return;

        try {
            const response = await API.delete('/api/wishlist/remove', {
                product_id: productId
            });

            if (response.success) {
                this.setWishlistCount(response.data.count || 0);
                showToast('Item removed from wishlist', 'info');
                return true;
            }
        } catch (error) {
            showToast(error.message || 'Failed to remove from wishlist', 'error');
            return false;
        }
    }
}

// Toast Notification
function showToast(message, type = 'info') {
    const toast = document.createElement('div');
    toast.className = `alert alert-${type}`;
    toast.style.cssText = `
        position: fixed;
        top: 20px;
        right: 20px;
        z-index: 10000;
        min-width: 300px;
        animation: slideIn 0.3s ease-out;
    `;
    toast.textContent = message;

    document.body.appendChild(toast);

    setTimeout(() => {
        toast.style.animation = 'fadeOut 0.3s ease-out';
        setTimeout(() => toast.remove(), 300);
    }, 3000);
}

// Custom Confirm Modal
function showConfirm(title, message, onConfirm) {
    const modalId = 'confirmModal-' + Date.now();
    const modalHTML = `
        <div class="modal-overlay" id="${modalId}">
            <div class="modal scale-in" style="max-width: 400px;">
                <div class="modal-header">
                    <h3>${title}</h3>
                    <button class="modal-close" onclick="closeModal('${modalId}')">&times;</button>
                </div>
                <div class="modal-body">
                    <p>${message}</p>
                    <div class="flex gap-sm mt-lg" style="justify-content: flex-end; margin-top: 1.5rem;">
                        <button class="btn btn-outline" onclick="closeModal('${modalId}')">Cancel</button>
                        <button class="btn btn-primary" id="${modalId}-confirm">Confirm</button>
                    </div>
                </div>
            </div>
        </div>
    `;

    document.body.insertAdjacentHTML('beforeend', modalHTML);
    const modal = document.getElementById(modalId);

    // Small timeout to trigger CSS transition
    setTimeout(() => {
        modal.classList.add('active');
    }, 10);

    const confirmBtn = document.getElementById(`${modalId}-confirm`);
    confirmBtn.addEventListener('click', () => {
        onConfirm();
        closeModal(modalId);
    });

    // Global helper for closing
    window.closeModal = (id) => {
        const m = document.getElementById(id);
        if (m) {
            m.classList.remove('active');
            setTimeout(() => m.remove(), 250);
        }
    };
}

// Format Currency
function formatCurrency(amount) {
    return `NPR ${parseFloat(amount).toLocaleString('en-NP', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2
    })}`;
}

// Format Date
function formatDate(dateString) {
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {
        year: 'numeric',
        month: 'long',
        day: 'numeric'
    });
}

// Generate Star Rating HTML
function generateStars(rating) {
    const fullStars = Math.floor(rating);
    const hasHalfStar = rating % 1 >= 0.5;
    let html = '';

    for (let i = 0; i < fullStars; i++) {
        html += '<i class="fas fa-star"></i>';
    }

    if (hasHalfStar) {
        html += '<i class="fas fa-star-half-alt"></i>';
    }

    const emptyStars = 5 - fullStars - (hasHalfStar ? 1 : 0);
    for (let i = 0; i < emptyStars; i++) {
        html += '<i class="far fa-star"></i>';
    }

    return html;
}

// Mobile Menu Toggle
document.addEventListener('DOMContentLoaded', () => {
    const mobileMenuBtn = document.getElementById('mobileMenuBtn');
    const navMenu = document.getElementById('navMenu');

    if (mobileMenuBtn && navMenu) {
        mobileMenuBtn.addEventListener('click', () => {
            navMenu.classList.toggle('active');
        });

        // Close menu when clicking outside
        document.addEventListener('click', (e) => {
            if (!navMenu.contains(e.target) && !mobileMenuBtn.contains(e.target)) {
                navMenu.classList.remove('active');
            }
        });
    }

    // Update cart and wishlist count on page load
    Cart.updateCartBadge();
    Wishlist.updateWishlistBadge();
    if (Auth.isLoggedIn()) {
        Cart.fetchCart();
        Wishlist.fetchWishlist();
    }

    // User button and Logout integration
    const headerActions = document.querySelector('.header-actions');
    if (headerActions && Auth.isLoggedIn()) {
        const logoutBtnHeader = document.createElement('button');
        logoutBtnHeader.className = 'icon-btn';
        logoutBtnHeader.id = 'headerLogoutBtn';
        logoutBtnHeader.title = 'Logout';
        logoutBtnHeader.innerHTML = '<i class="fas fa-sign-out-alt"></i>';
        logoutBtnHeader.style.color = 'var(--error)';

        // Add before user button
        const userBtn = document.getElementById('userBtn');
        if (userBtn) {
            headerActions.insertBefore(logoutBtnHeader, userBtn);
        } else {
            headerActions.appendChild(logoutBtnHeader);
        }

        logoutBtnHeader.addEventListener('click', () => {
            showConfirm('Logout', 'Are you sure you want to logout?', () => {
                Auth.logout();
            });
        });
    }

    const userBtn = document.getElementById('userBtn');
    if (userBtn) {
        userBtn.addEventListener('click', () => {
            if (Auth.isLoggedIn()) {
                window.location.href = 'dashboard.html';
            } else {
                window.location.href = 'login.html';
            }
        });
    }

    // Cart button
    const cartBtn = document.getElementById('cartBtn');
    if (cartBtn) {
        cartBtn.addEventListener('click', () => {
            window.location.href = 'cart.html';
        });
    }

    // Wishlist button
    const wishlistBtnHeader = document.getElementById('wishlistBtn');
    if (wishlistBtnHeader) {
        wishlistBtnHeader.addEventListener('click', () => {
            window.location.href = 'wishlist.html';
        });
    }

    // Search functionality
    const searchBtn = document.getElementById('searchBtn');
    const searchInput = document.getElementById('searchInput');

    if (searchBtn && searchInput) {
        const performSearch = () => {
            const query = searchInput.value.trim();
            if (query) {
                window.location.href = `products.html?q=${encodeURIComponent(query)}`;
            }
        };

        searchBtn.addEventListener('click', performSearch);
        searchInput.addEventListener('keypress', (e) => {
            if (e.key === 'Enter') {
                performSearch();
            }
        });
    }
    // Active Link Highlighting
    const setActiveLink = () => {
        const currentPath = window.location.pathname;
        const currentSearch = window.location.search;
        const currentPageFile = currentPath.split('/').pop();
        const navLinks = document.querySelectorAll('.nav-link');

        // First pass: check if any link with query params is an exact match
        let hasExactMatch = false;
        navLinks.forEach(link => {
            const href = link.getAttribute('href');
            if (href && href.includes('?')) {
                const [hrefPath, hrefQuery] = href.split('?');
                const hrefFile = hrefPath.split('/').pop();
                if (hrefFile === currentPageFile && ('?' + hrefQuery) === currentSearch) {
                    hasExactMatch = true;
                }
            }
        });

        navLinks.forEach(link => {
            const href = link.getAttribute('href');
            link.classList.remove('active');

            if (!href) return;

            if (href === 'index.html' && (currentPath.endsWith('index.html') || currentPath.endsWith('/'))) {
                link.classList.add('active');
            } else if (href.includes('?')) {
                // Link has query params: only active if both path and query match exactly
                const [hrefPath, hrefQuery] = href.split('?');
                const hrefFile = hrefPath.split('/').pop();
                if (hrefFile === currentPageFile && ('?' + hrefQuery) === currentSearch) {
                    link.classList.add('active');
                }
            } else if (!href.includes('#')) {
                // Link has no query params: only active if path matches AND no more-specific link matched
                const hrefFile = href.split('/').pop();
                if (hrefFile === currentPageFile && !hasExactMatch) {
                    link.classList.add('active');
                }
            }
        });
    };
    setActiveLink();
});

// Smooth scroll for anchor links
document.querySelectorAll('a[href^="#"]').forEach(anchor => {
    anchor.addEventListener('click', function (e) {
        const href = this.getAttribute('href');
        if (href === '#') return; // Ignore empty links

        const target = document.querySelector(href);
        if (target) {
            e.preventDefault();
            target.scrollIntoView({
                behavior: 'smooth',
                block: 'start'
            });
        }
    });
});
