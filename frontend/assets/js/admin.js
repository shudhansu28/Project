// Admin Dashboard JavaScript

document.addEventListener('DOMContentLoaded', () => {
    // Check authentication and role
    if (!Auth.isLoggedIn()) {
        window.location.href = 'login.html?redirect=admin.html';
        return;
    }

    const user = Auth.getUser();
    if (!user || user.role !== 'admin') {
        window.location.href = 'dashboard.html';
        return;
    }

    // Initialize Admin Dashboard
    initAdmin();

    // Section switching logic
    const sidebarLinks = document.querySelectorAll('.sidebar-link[data-section]');
    const sections = document.querySelectorAll('.admin-section');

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

            // Load section data
            loadSectionData(sectionId);

            // Update hash without scrolling
            history.pushState(null, null, `#${sectionId}`);
        });
    });

    // Handle initial hash
    const hash = window.location.hash.substring(1);
    if (hash) {
        const link = document.querySelector(`.sidebar-link[data-section="${hash}"]`);
        if (link) link.click();
    } else {
        loadSectionData('overview');
    }

    // Logout
    document.getElementById('logoutBtn').addEventListener('click', (e) => {
        e.preventDefault();
        if (confirm('Are you sure you want to logout?')) {
            Auth.logout();
        }
    });
});

async function initAdmin() {
    // Basic setup
    console.log('Admin Dashboard Initialized');
    initAddProductModal();

    // Preload categories for modals
    await loadCategoriesForSelect();
}

let currentEditId = null;

function initAddProductModal() {
    const modal = document.getElementById('addProductModal');
    const addBtn = document.getElementById('addProductBtn');
    const closeBtn = document.getElementById('closeProductModal');
    const cancelBtn = document.getElementById('cancelProductBtn');
    const form = document.getElementById('addProductForm');
    const modalTitle = modal.querySelector('.modal-title');
    const submitBtn = form.querySelector('button[type="submit"]');

    if (!modal || !addBtn) return;

    // Open modal for Adding
    addBtn.addEventListener('click', () => {
        currentEditId = null;
        modalTitle.textContent = 'Add New Product';
        submitBtn.textContent = 'Create Product';
        form.reset();
        modal.classList.add('active');
        loadCategoriesForSelect();
    });

    // Close modal
    const closeModal = () => {
        modal.classList.remove('active');
        form.reset();
        currentEditId = null;
    };

    closeBtn.addEventListener('click', closeModal);
    cancelBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    // Handle form submission
    form.addEventListener('submit', async (e) => {
        e.preventDefault();

        const originalBtnText = submitBtn.textContent;
        submitBtn.disabled = true;
        submitBtn.textContent = currentEditId ? 'Updating...' : 'Creating...';

        const productData = {
            name: document.getElementById('prodName').value,
            category_id: parseInt(document.getElementById('prodCategory').value),
            price: parseFloat(document.getElementById('prodPrice').value),
            stock_quantity: parseInt(document.getElementById('prodStock').value),
            images: document.getElementById('prodImage').value ? [document.getElementById('prodImage').value] : [],
            short_description: document.getElementById('prodShortDesc').value,
            description: document.getElementById('prodFullDesc').value,
            is_active: 1
        };

        try {
            let response;
            if (currentEditId) {
                response = await API.put(`/api/products/${currentEditId}`, productData);
            } else {
                response = await API.post('/api/products', productData);
            }

            if (response.success) {
                showToast(currentEditId ? 'Product updated successfully!' : 'Product created successfully!', 'success');
                closeModal();
                // Refresh data
                if (document.getElementById('products').classList.contains('active')) {
                    loadProductsData();
                }
                if (document.getElementById('overview').classList.contains('active')) {
                    loadOverviewData();
                }
            }
        } catch (error) {
            console.error('Failed to save product:', error);
            showToast(error.message || 'Failed to save product', 'error');
        } finally {
            submitBtn.disabled = false;
            submitBtn.textContent = originalBtnText;
        }
    });
}

async function editProduct(id) {
    const modal = document.getElementById('addProductModal');
    const modalTitle = modal.querySelector('.modal-title');
    const submitBtn = modal.querySelector('button[type="submit"]');
    const form = document.getElementById('addProductForm');

    try {
        const response = await API.get(`/api/products/${id}`);
        if (response.success) {
            const product = response.data.product;
            currentEditId = id;

            // Populate form
            document.getElementById('prodName').value = product.name;
            document.getElementById('prodPrice').value = product.price;
            document.getElementById('prodStock').value = product.stock_quantity;
            document.getElementById('prodImage').value = (product.images && product.images.length > 0) ? product.images[0] : '';
            document.getElementById('prodShortDesc').value = product.short_description || '';
            document.getElementById('prodFullDesc').value = product.description || '';

            // Load categories and then set value
            await loadCategoriesForSelect();
            document.getElementById('prodCategory').value = product.category_id;

            modalTitle.textContent = 'Edit Product';
            submitBtn.textContent = 'Update Product';
            modal.classList.add('active');
        }
    } catch (error) {
        console.error('Failed to load product details:', error);
        showToast('Failed to load product details', 'error');
    }
}

async function loadCategoriesForSelect() {
    const select = document.getElementById('prodCategory');
    if (!select) return;

    // Clear except placeholder if we need to reload or if it's empty
    if (select.options.length > 1) return; // Already loaded

    try {
        const response = await API.get('/api/products/categories');
        if (response.success) {
            const categories = response.data || [];
            // Preserve the first "Select Category" option
            select.innerHTML = '<option value="">Select Category</option>';
            categories.forEach(cat => {
                const option = document.createElement('option');
                option.value = cat.id;
                option.textContent = cat.name;
                select.appendChild(option);
            });
            console.log('Categories loaded successfully');
        }
    } catch (error) {
        console.error('Failed to load categories:', error);
    }
}

async function loadSectionData(sectionId) {
    switch (sectionId) {
        case 'overview':
            await loadOverviewData();
            break;
        case 'orders':
            await loadOrdersData();
            break;
        case 'users':
            await loadUsersData();
            break;
        case 'products':
            await loadProductsData();
            break;
    }
}

async function loadOverviewData() {
    try {
        const statsResponse = await API.get('/api/admin/dashboard');
        if (statsResponse.success) {
            updateStatsUI(statsResponse.data);
        }

        // Fetch recent orders separately as AdminController doesn't include them in dashboard stats
        const ordersResponse = await API.get('/api/admin/orders?limit=5');
        if (ordersResponse.success) {
            renderRecentOrders(ordersResponse.data || []);
        }
    } catch (error) {
        console.error('Failed to load overview data:', error);
        showToast('Failed to load dashboard statistics', 'error');
    }
}

function updateStatsUI(data) {
    document.getElementById('statSales').textContent = formatCurrency(data.revenue?.total || 0);
    document.getElementById('statOrders').textContent = data.orders?.total || 0;
    document.getElementById('statUsers').textContent = data.users?.total || 0;
    document.getElementById('statProducts').textContent = data.products?.total || 0;
}

function renderRecentOrders(orders) {
    const tbody = document.getElementById('recentOrdersTable');
    if (orders.length === 0) {
        tbody.innerHTML = '<tr><td colspan="6" class="text-center py-lg">No recent orders found.</td></tr>';
        return;
    }

    tbody.innerHTML = orders.slice(0, 5).map(order => `
        <tr>
            <td>#${order.order_number}</td>
            <td>${order.user_name}</td>
            <td>${formatDate(order.created_at)}</td>
            <td>${formatCurrency(order.total_amount)}</td>
            <td><span class="status-badge status-${order.order_status.toLowerCase()}">${order.order_status}</span></td>
            <td>
                <button class="btn btn-secondary btn-sm" onclick="viewOrder(${order.id})">View</button>
            </td>
        </tr>
    `).join('');
}

async function loadOrdersData() {
    const tbody = document.getElementById('allOrdersTable');
    try {
        const response = await API.get('/api/admin/orders');
        if (response.success) {
            const orders = response.data || [];
            if (orders.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-lg">No orders found.</td></tr>';
                return;
            }
            tbody.innerHTML = orders.map(order => `
                <tr>
                    <td>#${order.order_number}</td>
                    <td>${order.user_name}</td>
                    <td>${formatDate(order.created_at)}</td>
                    <td>${formatCurrency(order.total_amount)}</td>
                    <td><span class="status-badge status-${order.order_status.toLowerCase()}">${order.order_status}</span></td>
                    <td><span class="status-badge status-${order.payment_status.toLowerCase()}">${order.payment_status}</span></td>
                    <td>
                        <button class="btn btn-secondary btn-sm" onclick="viewOrder(${order.id})">Edit</button>
                    </td>
                </tr>
            `).join('');
        }
    } catch (error) {
        console.error('Failed to load orders:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-lg text-error">Error loading orders.</td></tr>';
    }
}

async function loadUsersData() {
    const tbody = document.getElementById('usersTable');
    try {
        const response = await API.get('/api/admin/users');
        if (response.success) {
            const users = response.data.users || [];
            if (users.length === 0) {
                tbody.innerHTML = '<tr><td colspan="7" class="text-center py-lg">No users found.</td></tr>';
                return;
            }
            tbody.innerHTML = users.map(user => `
                <tr>
                    <td>${user.id}</td>
                    <td>${user.name}</td>
                    <td>${user.email}</td>
                    <td><span class="role-badge role-${user.role}">${user.role}</span></td>
                    <td>${formatDate(user.created_at)}</td>
                    <td>${user.is_active ? '<span class="text-success">Active</span>' : '<span class="text-error">Inactive</span>'}</td>
                    <td>
                        <button class="btn btn-secondary btn-sm" onclick="editUser(${user.id})">Edit</button>
                    </td>
                </tr>
            `).join('');
        }
    } catch (error) {
        console.error('Failed to load users:', error);
        tbody.innerHTML = '<tr><td colspan="7" class="text-center py-lg text-error">Error loading users.</td></tr>';
    }
}

async function loadProductsData() {
    const tbody = document.getElementById('adminProductsTable');
    try {
        const response = await API.get('/api/products');
        if (response.success) {
            const products = response.data.products || [];
            if (products.length === 0) {
                tbody.innerHTML = '<tr><td colspan="8" class="text-center py-lg">No products found.</td></tr>';
                return;
            }
            tbody.innerHTML = products.map(product => `
                <tr>
                    <td>${product.id}</td>
                    <td><img src="${product.image || 'assets/img/placeholder.png'}" alt="${product.name}" style="width: 40px; height: 40px; object-fit: cover; border-radius: 4px;" onerror="this.src='assets/img/placeholder.png'"></td>
                    <td>${product.name}</td>
                    <td>${product.category_name || 'N/A'}</td>
                    <td>${formatCurrency(product.price)}</td>
                    <td>${product.stock_quantity}</td>
                    <td>${product.is_active ? '<span class="text-success">Active</span>' : '<span class="text-error">Inactive</span>'}</td>
                    <td>
                        <div class="flex gap-xs">
                            <button class="btn btn-secondary btn-sm" onclick="editProduct(${product.id})"><i class="fas fa-edit"></i></button>
                            <button class="btn btn-secondary btn-sm" style="color: var(--error);" onclick="deleteProduct(${product.id})"><i class="fas fa-trash"></i></button>
                        </div>
                    </td>
                </tr>
            `).join('');
        }
    } catch (error) {
        console.error('Failed to load products:', error);
        tbody.innerHTML = '<tr><td colspan="8" class="text-center py-lg text-error">Error loading products.</td></tr>';
    }
}

// Action Placeholders
// Order Management
let currentOrderId = null;

function initOrderModal() {
    const modal = document.getElementById('orderDetailsModal');
    const closeBtn = document.getElementById('closeOrderModal');
    const updateBtn = document.getElementById('updateStatusBtn');

    if (!modal) return;

    // Close modal
    const closeModal = () => {
        modal.classList.remove('active');
        currentOrderId = null;
    };

    closeBtn.addEventListener('click', closeModal);
    modal.addEventListener('click', (e) => {
        if (e.target === modal) closeModal();
    });

    // Update status
    updateBtn.addEventListener('click', async () => {
        if (!currentOrderId) return;

        const newStatus = document.getElementById('updateStatusSelect').value;
        const originalText = updateBtn.textContent;
        updateBtn.disabled = true;
        updateBtn.textContent = 'Updating...';

        try {
            const response = await API.put(`/api/admin/orders/${currentOrderId}/status`, {
                status: newStatus,
                comment: 'Status updated by admin'
            });

            if (response.success) {
                showToast('Order status updated successfully', 'success');
                document.getElementById('viewOrderStatus').textContent = newStatus;
                document.getElementById('viewOrderStatus').className = `text-sm text-muted mb-xs`;
                // Note: The span inside the p tag should be updated? 
                // Wait, previous implementation was: <span id="viewOrderStatus"></span>
                // Let's just update text. The color styling is usually on the badge in the list.
                // In modal, it's plain text in the HTML structure I added: <p ...>Status: <span ...></span></p>

                // Also update the list if it's visible
                if (document.getElementById('orders').classList.contains('active')) {
                    loadOrdersData();
                }
                if (document.getElementById('overview').classList.contains('active')) {
                    loadOverviewData();
                }
                closeModal();
            }
        } catch (error) {
            console.error('Failed to update status:', error);
            showToast(error.message || 'Failed to update status', 'error');
        } finally {
            updateBtn.disabled = false;
            updateBtn.textContent = originalText;
        }
    });
}

// Initialize order modal listeners
document.addEventListener('DOMContentLoaded', initOrderModal);

async function viewOrder(id) {
    const modal = document.getElementById('orderDetailsModal');
    if (!modal) return;

    try {
        showToast('Loading order details...', 'info');
        const response = await API.get(`/api/admin/orders/${id}`);

        if (response.success) {
            const order = response.data;
            currentOrderId = id;

            // Populate Modal
            document.getElementById('viewOrderId').textContent = '#' + order.order_number;
            document.getElementById('viewOrderDate').textContent = formatDate(order.created_at);
            document.getElementById('viewOrderStatus').textContent = order.order_status;
            document.getElementById('viewPaymentStatus').textContent = order.payment_status;

            document.getElementById('viewCustomerName').textContent = order.user_name || 'N/A';
            document.getElementById('viewCustomerEmail').textContent = order.user_email || 'N/A';
            document.getElementById('viewCustomerPhone').textContent = order.shipping_address?.phone || 'N/A';

            // Address
            const addr = order.shipping_address;
            const addressStr = addr ?
                `${addr.address_line1}, ${addr.city}, ${addr.state} ${addr.postal_code}` :
                'N/A';
            document.getElementById('viewShippingAddress').textContent = addressStr;

            // Items
            const itemsTbody = document.getElementById('viewOrderItems');
            itemsTbody.innerHTML = (order.items || []).map(item => `
                <tr>
                    <td>
                        <div class="font-bold">${item.product_name}</div>
                        ${item.variant_details ? `<div class="text-xs text-muted">${item.variant_details}</div>` : ''}
                    </td>
                    <td>${formatCurrency(item.price)}</td>
                    <td>${item.quantity}</td>
                    <td>${formatCurrency(item.subtotal)}</td>
                </tr>
            `).join('');

            // Totals
            document.getElementById('viewOrderSubtotal').textContent = formatCurrency(order.subtotal);
            document.getElementById('viewOrderShipping').textContent = formatCurrency(order.shipping_charge);
            document.getElementById('viewOrderTotal').textContent = formatCurrency(order.total_amount);

            // Pre-select current status
            document.getElementById('updateStatusSelect').value = order.order_status;

            modal.classList.add('active');
        }
    } catch (error) {
        console.error('Failed to load order:', error);
        showToast('Failed to load order details', 'error');
    }
}
function editUser(id) { showToast('User editing for #' + id + ' coming soon!', 'info'); }
async function deleteProduct(id) {
    if (confirm('Are you sure you want to delete this product? This action cannot be undone.')) {
        try {
            const response = await API.delete(`/api/products/${id}`);
            if (response.success) {
                showToast('Product deleted successfully', 'success');
                // Refresh product list
                loadProductsData();
                // Refresh stats
                if (document.getElementById('overview').classList.contains('active')) {
                    loadOverviewData();
                }
            }
        } catch (error) {
            console.error('Failed to delete product:', error);
            showToast(error.message || 'Failed to delete product', 'error');
        }
    }
}
