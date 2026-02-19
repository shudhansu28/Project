// Dashboard JavaScript

document.addEventListener('DOMContentLoaded', () => {
    // Check authentication
    if (!Auth.isLoggedIn()) {
        window.location.href = 'login.html?redirect=dashboard.html';
        return;
    }

    // Initialize user data
    initUser();

    // Load data
    loadDashboardData();

    // Section switching
    const sidebarLinks = document.querySelectorAll('.sidebar-link[data-section]');
    const sections = document.querySelectorAll('.dashboard-section');

    sidebarLinks.forEach(link => {
        link.addEventListener('click', (e) => {
            e.preventDefault();
            const sectionId = link.getAttribute('data-section');

            // Update active link
            sidebarLinks.forEach(l => l.classList.remove('active'));
            link.classList.add('active');

            // Show current section
            sections.forEach(s => s.classList.remove('active'));
            document.getElementById(sectionId).classList.add('active');

            // Update hash without scrolling
            history.pushState(null, null, `#${sectionId}`);
        });
    });

    // Handle initial hash
    const hash = window.location.hash.substring(1);
    if (hash) {
        const link = document.querySelector(`.sidebar-link[data-section="${hash}"]`);
        if (link) link.click();
    }

    // Logout
    document.getElementById('logoutBtn').addEventListener('click', (e) => {
        e.preventDefault();
        showConfirm('Logout', 'Are you sure you want to logout?', () => {
            Auth.logout();
        });
    });

    // Profile update
    document.getElementById('profileForm').addEventListener('submit', handleProfileUpdate);

    // Password change
    document.getElementById('passwordForm').addEventListener('submit', handlePasswordChange);

    // Modal close listeners
    const orderDetailsModal = document.getElementById('orderDetailsModal');
    const closeOrderDetailsModal = document.getElementById('closeOrderDetailsModal');

    if (closeOrderDetailsModal) {
        closeOrderDetailsModal.addEventListener('click', () => {
            orderDetailsModal.classList.remove('active');
        });
    }

    // Close on overlay click
    if (orderDetailsModal) {
        orderDetailsModal.addEventListener('click', (e) => {
            if (e.target === orderDetailsModal) {
                orderDetailsModal.classList.remove('active');
            }
        });
    }
});

// Initialize user info in UI
function initUser() {
    const user = Auth.getUser();
    if (!user) return;

    document.getElementById('userNameDisplay').textContent = user.name;
    document.getElementById('userEmailDisplay').textContent = user.email;
    document.getElementById('userInitial').textContent = user.name.charAt(0);

    // Form fields
    document.getElementById('profileName').value = user.name;
    document.getElementById('profileEmail').value = user.email;
    document.getElementById('profilePhone').value = user.phone || '';

    // Admin link visibility
    if (user.role === 'admin') {
        document.getElementById('adminLink').style.display = 'block';
    }
}

// Load dashboard statistics and orders
async function loadDashboardData() {
    try {
        // Load orders
        const response = await API.get('/api/orders');
        if (response.success) {
            const orders = response.data.orders || [];
            renderOrders(orders);
            document.getElementById('statOrders').textContent = orders.length;
        }

        // Load cart count
        const cartCount = Cart.getCartCount();
        document.getElementById('statCart').textContent = cartCount;

        // Load reviews count (mocked for now)
        document.getElementById('statReviews').textContent = '0';

    } catch (error) {
        console.error('Failed to load dashboard data:', error);
    }
}

// Render orders history
function renderOrders(orders) {
    const ordersList = document.getElementById('ordersList');
    const recentOrders = document.getElementById('recentOrders');

    if (orders.length === 0) {
        ordersList.innerHTML = '<p class="text-muted">You haven\'t placed any orders yet.</p>';
        recentOrders.innerHTML = '<p class="text-muted">No recent orders.</p>';
        return;
    }

    const ordersHTML = orders.map(order => createOrderCard(order)).join('');
    ordersList.innerHTML = ordersHTML;

    // Recent orders (top 3)
    const recentHTML = orders.slice(0, 3).map(order => createOrderCard(order)).join('');
    recentOrders.innerHTML = recentHTML;
}

// Create order card HTML
function createOrderCard(order) {
    const date = formatDate(order.created_at);
    const statusClass = `status-${order.order_status.toLowerCase()}`;
    const statusLabel = getStatusLabel(order.order_status, order.payment_status);

    return `
        <div class="order-card">
            <div class="order-header">
                <div>
                    <span class="text-muted" style="font-size: 0.875rem;">Order #${order.id}</span>
                    <div style="font-weight: 600;">Placed on ${date}</div>
                </div>
                <span class="status-badge ${statusClass}">${statusLabel}</span>
            </div>
            <div class="order-body">
                <div class="order-item">
                    <div class="flex-grow">
                        <strong>Order Total: ${formatCurrency(order.total_amount)}</strong>
                        <div class="text-muted" style="font-size: 0.875rem;">
                            Payment: ${order.payment_method.toUpperCase()} (${order.payment_status})
                        </div>
                    </div>
                </div>
            </div>
            <div class="order-footer">
                <a href="#" class="btn btn-secondary btn-sm" onclick="showOrderDetails(${order.id}); return false;">View Details</a>
            </div>
        </div>
    `;
}

// Handle profile update
async function handleProfileUpdate(e) {
    e.preventDefault();
    const btn = document.getElementById('saveProfileBtn');
    const originalText = btn.textContent;

    const name = document.getElementById('profileName').value;
    const phone = document.getElementById('profilePhone').value;

    try {
        btn.textContent = 'Saving...';
        btn.disabled = true;

        const response = await API.put('/api/auth/profile', { name, phone });

        if (response.success) {
            // Update local storage user data
            const currentUser = Auth.getUser();
            const updatedUser = { ...currentUser, ...response.data };
            localStorage.setItem('user', JSON.stringify(updatedUser));

            // Update UI
            initUser();
            showToast('Profile updated successfully!', 'success');
        }
    } catch (error) {
        showToast(error.message || 'Failed to update profile', 'error');
    } finally {
        btn.textContent = originalText;
        btn.disabled = false;
    }
}

// Handle password change
async function handlePasswordChange(e) {
    e.preventDefault();

    const currentPassword = document.getElementById('currentPassword').value;
    const newPassword = document.getElementById('newPassword').value;
    const confirmPassword = document.getElementById('confirmPassword').value;

    if (newPassword !== confirmPassword) {
        showToast('New passwords do not match', 'error');
        return;
    }

    const btn = document.getElementById('changePasswordBtn');
    const originalText = btn.textContent;

    try {
        btn.textContent = 'Updating...';
        btn.disabled = true;

        const response = await API.post('/api/auth/change-password', {
            current_password: currentPassword,
            new_password: newPassword,
            new_password_confirmation: confirmPassword
        });

        if (response.success) {
            showToast('Password updated successfully!', 'success');
            document.getElementById('passwordForm').reset();
        }
    } catch (error) {
        showToast(error.message || 'Failed to update password', 'error');
    } finally {
        btn.textContent = originalText;
        btn.disabled = false;
    }
}

// Show order details in modal
async function showOrderDetails(orderId) {
    const modal = document.getElementById('orderDetailsModal');
    const content = document.getElementById('orderDetailsContent');
    const orderNumHeader = document.getElementById('modalOrderNumber');

    // Show modal with loading state
    modal.classList.add('active');
    content.innerHTML = `
        <div class="flex-center" style="padding: var(--spacing-2xl);">
            <div class="spinner"></div>
        </div>
    `;

    try {
        const response = await API.get(`/api/orders/${orderId}`);
        if (response.success) {
            const order = response.data;
            orderNumHeader.textContent = `Order #${order.order_number}`;
            renderOrderDetailContent(order);
        }
    } catch (error) {
        content.innerHTML = `
            <div class="alert alert-error">
                Failed to load order details: ${error.message}
            </div>
        `;
    }
}

function renderOrderDetailContent(order) {
    const content = document.getElementById('orderDetailsContent');
    const statusClass = `status-${order.order_status.toLowerCase()}`;
    const addr = order.shipping_address;

    content.innerHTML = `
        <div class="order-details-grid">
            <div class="order-info-section">
                <div class="flex justify-between items-center mb-md">
                    <div>
                        <div class="text-muted" style="font-size: 0.875rem;">Placed on</div>
                        <div style="font-weight: 600;">${formatDate(order.created_at)}</div>
                    </div>
                    <span class="status-badge ${statusClass}">${getStatusLabel(order.order_status, order.payment_status)}</span>
                </div>

                <div class="items-list-container mb-lg">
                    <h4 class="mb-sm">Order Items</h4>
                    <div class="detail-items-list">
                        ${order.items.map(item => `
                            <div class="detail-item">
                                <div class="detail-item-info">
                                    <div style="font-weight: 600;">${item.product_name}</div>
                                    ${item.variant_details ? `<div class="text-muted" style="font-size: 0.8125rem;">${item.variant_details}</div>` : ''}
                                    <div class="text-muted" style="font-size: 0.875rem;">${item.quantity} x ${formatCurrency(item.price)}</div>
                                </div>
                                <div style="font-weight: 600;">${formatCurrency(item.subtotal)}</div>
                            </div>
                        `).join('')}
                    </div>
                </div>

                <div class="price-summary-card">
                    <div class="summary-row">
                        <span>Subtotal</span>
                        <span>${formatCurrency(order.subtotal)}</span>
                    </div>
                    ${order.discount_amount > 0 ? `
                        <div class="summary-row text-success">
                            <span>Discount</span>
                            <span>-${formatCurrency(order.discount_amount)}</span>
                        </div>
                    ` : ''}
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span>${formatCurrency(order.shipping_charge)}</span>
                    </div>
                    <div class="summary-row total">
                        <span>Total Amount</span>
                        <span>${formatCurrency(order.total_amount)}</span>
                    </div>
                </div>
            </div>

            <div class="shipping-info-section">
                <div class="info-card mb-md">
                    <h4 class="mb-sm"><i class="fas fa-shipping-fast mr-xs"></i> Shipping Address</h4>
                    <div style="font-weight: 600; margin-bottom: 4px;">${addr.full_name}</div>
                    <div class="text-muted" style="font-size: 0.875rem; line-height: 1.5;">
                        ${addr.address_line1}<br>
                        ${addr.city}, ${addr.state} ${addr.postal_code}<br>
                        Phone: ${addr.phone}
                    </div>
                </div>

                <div class="info-card">
                    <h4 class="mb-sm"><i class="fas fa-credit-card mr-xs"></i> Payment Info</h4>
                    <div class="flex justify-between mb-xs">
                        <span class="text-muted">Method</span>
                        <span style="font-weight: 600;">${order.payment_method.toUpperCase()}</span>
                    </div>
                    <div class="flex justify-between">
                        <span class="text-muted">Status</span>
                        <span class="status-badge" style="padding: 2px 8px; border-radius: 4px; background: ${order.payment_status === 'paid' ? 'rgba(34, 197, 94, 0.1)' : 'rgba(245, 158, 11, 0.1)'}; color: ${order.payment_status === 'paid' ? 'var(--success)' : 'var(--warning)'}; font-size: 0.75rem;">
                            ${order.payment_status.toUpperCase()}
                        </span>
                    </div>
                </div>
            </div>
        </div>
    `;
}
// Password Visibility Toggle
document.querySelectorAll('.password-toggle').forEach(btn => {
    btn.addEventListener('click', () => {
        const targetId = btn.dataset.target;
        const input = document.getElementById(targetId);
        const icon = btn.querySelector('i');

        if (input.type === 'password') {
            input.type = 'text';
            icon.classList.remove('fa-eye');
            icon.classList.add('fa-eye-slash');
        } else {
            input.type = 'password';
            icon.classList.remove('fa-eye-slash');
            icon.classList.add('fa-eye');
        }
    });
});
// Helper to get user-friendly status labels
function getStatusLabel(orderStatus, paymentStatus) {
    const status = orderStatus.toLowerCase();

    if (status === 'pending') {
        return paymentStatus === 'paid' ? 'Confirmed' : 'Payment Pending';
    }

    const labels = {
        'processing': 'Processing',
        'shipped': 'In Transit',
        'delivered': 'Delivered',
        'cancelled': 'Cancelled'
    };

    return labels[status] || orderStatus.toUpperCase();
}
