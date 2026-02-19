// Wishlist Page JavaScript

document.addEventListener('DOMContentLoaded', () => {
    if (!Auth.isLoggedIn()) {
        window.location.href = 'login.html?redirect=wishlist.html';
        return;
    }

    loadWishlist();

    const clearBtn = document.getElementById('clearWishlist');
    if (clearBtn) {
        clearBtn.addEventListener('click', async () => {
            if (confirm('Are you sure you want to clear your entire wishlist?')) {
                try {
                    const response = await API.delete('/api/wishlist/clear');
                    if (response.success) {
                        showToast('Wishlist cleared', 'success');
                        Wishlist.setWishlistCount(0);
                        renderEmptyWishlist();
                    }
                } catch (error) {
                    showToast('Failed to clear wishlist', 'error');
                }
            }
        });
    }
});

async function loadWishlist() {
    const container = document.getElementById('wishlistContent');

    try {
        const response = await API.get('/api/wishlist');

        if (response.success) {
            const items = response.data.items;

            if (items.length === 0) {
                renderEmptyWishlist();
                return;
            }

            renderWishlistItems(items);
        }
    } catch (error) {
        console.error('Failed to load wishlist:', error);
        container.innerHTML = `
            <div class="alert alert-error">
                Failed to load wishlist. Please try again later.
            </div>
        `;
    }
}

function renderWishlistItems(items) {
    const container = document.getElementById('wishlistContent');

    container.innerHTML = `
        <div class="wishlist-grid">
            ${items.map(item => `
                <div class="wishlist-item" id="wishlist-item-${item.product_id}">
                    <button class="remove-wishlist" onclick="removeProduct(${item.product_id})" title="Remove item">
                        <i class="fas fa-times"></i>
                    </button>
                    <div class="wishlist-img" onclick="window.location.href='product-detail.html?id=${item.product_id}'" style="cursor: pointer;">
                        <img src="${item.product_image || 'https://via.placeholder.com/400x400/1a1a2e/8b5cf6?text=No+Image'}" alt="${item.product_name}">
                    </div>
                    <div class="wishlist-content">
                        <h3 class="wishlist-title">${item.product_name}</h3>
                        <div class="wishlist-price">${formatCurrency(item.discount_price || item.price)}</div>
                        <div class="text-sm ${item.stock_quantity > 0 ? 'text-success' : 'text-error'}">
                            ${item.stock_quantity > 0 ? 'In Stock' : 'Out of Stock'}
                        </div>
                    </div>
                    <div class="wishlist-actions">
                        <button class="btn btn-primary btn-sm" style="flex: 1;" 
                            onclick="moveToCart(${item.product_id})" 
                            ${item.stock_quantity <= 0 ? 'disabled' : ''}>
                            <i class="fas fa-cart-plus"></i> Add to Cart
                        </button>
                    </div>
                </div>
            `).join('')}
        </div>
    `;
}

function renderEmptyWishlist() {
    const container = document.getElementById('wishlistContent');
    container.innerHTML = `
        <div class="flex-center flex-column py-2xl text-center">
            <i class="far fa-heart mb-lg" style="font-size: 4rem; opacity: 0.3;"></i>
            <h2>Your wishlist is empty</h2>
            <p class="text-muted mb-xl">Save items you like to view them later!</p>
            <a href="products.html" class="btn btn-primary">Start Shopping</a>
        </div>
    `;
}

async function removeProduct(productId) {
    const success = await Wishlist.removeFromWishlist(productId);
    if (success) {
        const item = document.getElementById(`wishlist-item-${productId}`);
        if (item) {
            item.style.opacity = '0';
            item.style.transform = 'scale(0.9)';
            setTimeout(() => {
                item.remove();
                if (document.querySelectorAll('.wishlist-item').length === 0) {
                    renderEmptyWishlist();
                }
            }, 300);
        }
    }
}

async function moveToCart(productId) {
    const success = await Cart.addToCart(productId, 1);
    // Optionally remove from wishlist after adding to cart
    // if (success) removeProduct(productId);
}
