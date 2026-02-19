// Shopping Cart JavaScript

let cartData = null;

// Load cart
async function loadCart() {
    if (!Auth.isLoggedIn()) {
        showEmptyCart('Please login to view your cart', true);
        return;
    }

    const container = document.getElementById('cartContent');

    try {
        const response = await API.get('/api/cart');

        if (response.success) {
            cartData = response.data;

            if (!cartData.items || cartData.items.length === 0) {
                showEmptyCart();
                return;
            }

            renderCart();
        }
    } catch (error) {
        console.error('Failed to load cart:', error);
        container.innerHTML = `
            <div class="empty-cart">
                <i class="fas fa-exclamation-circle"></i>
                <h2>Failed to load cart</h2>
                <p class="text-muted mb-lg">Please try again later</p>
                <a href="products.html" class="btn btn-primary">Continue Shopping</a>
            </div>
        `;
    }
}

// Show empty cart
function showEmptyCart(message = 'Your cart is empty', showLogin = false) {
    const container = document.getElementById('cartContent');

    container.innerHTML = `
        <div class="empty-cart">
            <i class="fas fa-shopping-cart"></i>
            <h2>${message}</h2>
            <p class="text-muted mb-lg">Start adding products to your cart</p>
            ${showLogin ? `
                <a href="login.html?redirect=cart.html" class="btn btn-primary mb-md">
                    <i class="fas fa-sign-in-alt"></i>
                    Login
                </a>
            ` : ''}
            <a href="products.html" class="btn ${showLogin ? 'btn-secondary' : 'btn-primary'}">
                <i class="fas fa-shopping-bag"></i>
                Continue Shopping
            </a>
        </div>
    `;
}

// Render cart
function renderCart() {
    const container = document.getElementById('cartContent');

    const cartHTML = `
        <div class="cart-layout">
            <div class="cart-items">
                ${cartData.items.map(item => createCartItem(item)).join('')}
            </div>

            <div class="cart-summary">
                <div class="card">
                    <h3 class="mb-md">Order Summary</h3>
                    
                    <div class="summary-row">
                        <span>Subtotal (${cartData.item_count} items)</span>
                        <span>${formatCurrency(cartData.subtotal)}</span>
                    </div>
                    
                    <div class="summary-row">
                        <span>Shipping</span>
                        <span>${cartData.shipping_cost > 0 ? formatCurrency(cartData.shipping_cost) : 'FREE'}</span>
                    </div>
                    
                    ${cartData.discount > 0 ? `
                        <div class="summary-row" style="color: var(--success);">
                            <span>Discount</span>
                            <span>-${formatCurrency(cartData.discount)}</span>
                        </div>
                    ` : ''}
                    
                    <div class="summary-row total">
                        <span>Total</span>
                        <span>${formatCurrency(cartData.total)}</span>
                    </div>

                    <div class="coupon-input">
                        <input type="text" class="input" id="couponCode" placeholder="Coupon code">
                        <button class="btn btn-secondary" id="applyCouponBtn">Apply</button>
                    </div>

                    ${cartData.subtotal < 5000 ? `
                        <div class="alert alert-info" style="font-size: 0.875rem;">
                            Add ${formatCurrency(5000 - cartData.subtotal)} more for FREE shipping!
                        </div>
                    ` : ''}

                    <button class="btn btn-primary btn-lg" id="checkoutBtn" style="width: 100%;">
                        <i class="fas fa-lock"></i>
                        Proceed to Checkout
                    </button>

                    <a href="products.html" class="btn btn-secondary mt-sm" style="width: 100%; text-align: center;">
                        <i class="fas fa-arrow-left"></i>
                        Continue Shopping
                    </a>
                </div>

                <div class="card mt-md" style="padding: var(--spacing-md);">
                    <div class="flex items-center gap-sm mb-sm" style="font-size: 0.875rem;">
                        <i class="fas fa-shield-alt" style="color: var(--success);"></i>
                        <div>
                            <strong>Secure Checkout</strong>
                        </div>
                    </div>
                    <div class="flex items-center gap-sm" style="font-size: 0.75rem; color: var(--text-muted);">
                        <span>Supported Payment:</span>
                        <div style="background: white; padding: 2px 6px; border-radius: 4px; display: flex; align-items: center; gap: 4px; border: 1px solid var(--border-color);">
                            <i class="fas fa-wallet" style="color: #60bb46; font-size: 0.875rem;"></i>
                            <span style="font-weight: 700; color: #60bb46;">eSewa</span>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    `;

    container.innerHTML = cartHTML;

    // Add event listeners
    document.getElementById('checkoutBtn').addEventListener('click', proceedToCheckout);
    document.getElementById('applyCouponBtn').addEventListener('click', applyCoupon);
}

// Create cart item HTML
function createCartItem(item) {
    const image = item.product_image || 'https://via.placeholder.com/120x120/1a1a2e/8b5cf6?text=No+Image';
    const price = item.price;

    return `
        <div class="cart-item" data-item-id="${item.id}">
            <div class="cart-item-image">
                <img src="${image}" alt="${item.product_name}">
            </div>

            <div class="cart-item-details">
                <h3 class="cart-item-title">${item.product_name}</h3>
                <div class="cart-item-price">${formatCurrency(price)}</div>
                
                <div class="quantity-control">
                    <button class="quantity-btn" onclick="updateQuantity(${item.id}, ${item.quantity - 1})" ${item.quantity <= 1 ? 'disabled' : ''}>
                        <i class="fas fa-minus"></i>
                    </button>
                    <span class="quantity-value">${item.quantity}</span>
                    <button class="quantity-btn" onclick="updateQuantity(${item.id}, ${item.quantity + 1})">
                        <i class="fas fa-plus"></i>
                    </button>
                </div>
            </div>

            <div class="cart-item-actions">
                <button class="remove-btn" onclick="removeItem(${item.id})" title="Remove">
                    <i class="fas fa-trash"></i>
                </button>
                <div class="cart-item-price" style="font-size: 1.5rem;">
                    ${formatCurrency(price * item.quantity)}
                </div>
            </div>
        </div>
    `;
}

// Update quantity
async function updateQuantity(itemId, newQuantity) {
    if (newQuantity < 1) return;

    try {
        const response = await API.put('/api/cart/update', {
            cart_id: itemId,
            quantity: newQuantity
        });

        if (response.success) {
            cartData = response.data;
            renderCart();
            Cart.setCartCount(cartData.item_count);
            showToast('Cart updated', 'success');
        }
    } catch (error) {
        showToast(error.message || 'Failed to update cart', 'error');
    }
}

// Remove item
async function removeItem(itemId) {
    if (!confirm('Remove this item from cart?')) return;

    try {
        const response = await API.delete('/api/cart/remove', {
            cart_id: itemId
        });

        if (response.success) {
            cartData = response.data;

            if (!cartData.items || cartData.items.length === 0) {
                showEmptyCart();
            } else {
                renderCart();
            }

            Cart.setCartCount(cartData.item_count);
            showToast('Item removed from cart', 'success');
        }
    } catch (error) {
        showToast(error.message || 'Failed to remove item', 'error');
    }
}

// Apply coupon
async function applyCoupon() {
    const code = document.getElementById('couponCode').value.trim();

    if (!code) {
        showToast('Please enter a coupon code', 'error');
        return;
    }

    showToast('Coupon feature coming soon!', 'info');
}

// Proceed to checkout - Open Modal
async function proceedToCheckout() {
    if (!cartData || !cartData.items || cartData.items.length === 0) {
        showToast('Your cart is empty', 'error');
        return;
    }

    const modal = document.getElementById('checkoutModal');
    modal.classList.add('active');

    // Pre-fill user data if available
    const user = Auth.getUser();
    if (user) {
        document.getElementById('shippingName').value = user.name || '';
        document.getElementById('shippingPhone').value = user.phone || '';
    }
}

// Handle Order Submission
async function handleOrderSubmission(e) {
    e.preventDefault();

    const paymentMethod = document.getElementById('paymentMethod').value;
    if (paymentMethod !== 'esewa' && paymentMethod !== 'cod') {
        showToast('Please select eSewa or Cash on Delivery.', 'error');
        return;
    }

    const orderData = {
        payment_method: paymentMethod,
        notes: document.getElementById('orderNotes').value,
        shipping_address: {
            full_name: document.getElementById('shippingName').value,
            phone: document.getElementById('shippingPhone').value,
            address_line1: document.getElementById('shippingAddress').value,
            city: document.getElementById('shippingCity').value,
            state: document.getElementById('shippingState').value,
            postal_code: document.getElementById('shippingZip').value,
            country: 'Nepal'
        }
    };

    const placeOrderBtn = document.getElementById('placeOrderBtn');
    const originalBtnText = placeOrderBtn.innerHTML;

    try {
        placeOrderBtn.disabled = true;
        placeOrderBtn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Processing...';

        const response = await API.post('/api/orders', orderData);

        if (response.success) {
            const orderId = response.data.id || response.data;

            // Initiate Payment based on method
            if (paymentMethod === 'cod') {
                showToast('Order placed! Pay on delivery.', 'success');
                setTimeout(() => window.location.href = 'order-confirmation.html?order_id=' + orderId + '&status=success&gateway=cod', 1500);
                return;
            } else if (paymentMethod === 'esewa') {
                try {
                    const esewaRes = await API.post('/api/esewa/initiate', { order_id: orderId });
                    if (esewaRes.success) {
                        const esewaData = esewaRes.data;

                        const form = document.createElement('form');
                        form.setAttribute('method', 'POST');
                        form.setAttribute('action', esewaData.esewa_url);

                        for (const key in esewaData) {
                            if (key !== 'esewa_url') {
                                const input = document.createElement('input');
                                input.setAttribute('type', 'hidden');
                                input.setAttribute('name', key);
                                input.setAttribute('value', esewaData[key]);
                                form.appendChild(input);
                            }
                        }

                        document.body.appendChild(form);
                        form.submit();
                        return;
                    }
                } catch (error) {
                    showToast('Order placed but failed to initiate eSewa. Please pay from your dashboard.', 'error');
                    setTimeout(() => window.location.href = 'dashboard.html', 2000);
                    return;
                }
            }
        } else {
            showToast(response.message || 'Failed to place order', 'error');
        }
    } catch (error) {
        showToast(error.message || 'Failed to place order', 'error');
    } finally {
        placeOrderBtn.disabled = false;
        placeOrderBtn.innerHTML = originalBtnText;
    }
}

// Initialize
document.addEventListener('DOMContentLoaded', () => {
    loadCart();

    // Modal Close
    const modal = document.getElementById('checkoutModal');
    const closeBtn = document.getElementById('closeCheckoutModal');

    if (closeBtn) {
        closeBtn.addEventListener('click', () => {
            modal.classList.remove('active');
        });
    }

    // Close on outside click
    window.addEventListener('click', (e) => {
        if (e.target === modal) {
            modal.classList.remove('active');
        }
    });

    // Form Submission
    const checkoutForm = document.getElementById('checkoutForm');
    if (checkoutForm) {
        checkoutForm.addEventListener('submit', handleOrderSubmission);
    }

    // Payment Selection Toggle (Daraz-style)
    const paymentCards = document.querySelectorAll('.payment-card:not(.disabled)');
    const paymentMethodInput = document.getElementById('paymentMethod');

    paymentCards.forEach(card => {
        card.addEventListener('click', () => {
            // Remove selection from all
            paymentCards.forEach(c => c.classList.remove('selected'));

            // Add to current
            card.classList.add('selected');

            // Update hidden input
            const value = card.dataset.value;
            paymentMethodInput.value = value;
        });
    });
});
