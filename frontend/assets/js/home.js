// Home Page JavaScript

// Category icons mapping
const categoryIcons = {
    'electronics': 'fa-laptop',
    'fashion': 'fa-tshirt',
    'home-living': 'fa-couch',
    'books': 'fa-book',
    'sports': 'fa-basketball-ball',
    'default': 'fa-tag'
};

// Load Categories
async function loadCategories() {
    const grid = document.getElementById('categoriesGrid');

    try {
        const response = await API.get('/api/products/categories');

        if (response.success && response.data) {
            const categories = response.data.filter(cat => !cat.parent_id).slice(0, 4);

            grid.innerHTML = categories.map(category => `
                <a href="products.html?category=${category.slug}" class="card text-center" style="padding: 2rem; text-decoration: none;">
                    <div style="font-size: 4rem; margin-bottom: 1rem; color: var(--primary);">
                        <i class="fas ${categoryIcons[category.slug] || categoryIcons.default}"></i>
                    </div>
                    <h3>${category.name}</h3>
                    <p class="text-muted">${category.product_count || 0} Products</p>
                </a>
            `).join('');
        }
    } catch (error) {
        console.error('Failed to load categories:', error);
        grid.innerHTML = '<p class="text-center text-muted">Failed to load categories</p>';
    }
}

// Load Featured Products
async function loadFeaturedProducts() {
    const grid = document.getElementById('featuredProducts');

    try {
        const response = await API.get('/api/products/featured?limit=8');

        if (response.success && response.data) {
            const products = response.data;

            if (products.length === 0) {
                grid.innerHTML = '<p class="text-center text-muted">No featured products available</p>';
                return;
            }

            grid.innerHTML = products.map(product => createProductCard(product)).join('');
        }
    } catch (error) {
        console.error('Failed to load featured products:', error);
        grid.innerHTML = '<p class="text-center text-muted">Failed to load products</p>';
    }
}

// Create Product Card HTML
function createProductCard(product) {
    const image = product.images && product.images.length > 0
        ? product.images[0]
        : 'https://via.placeholder.com/400x400/1a1a2e/8b5cf6?text=No+Image';

    const price = product.discount_price || product.price;
    const hasDiscount = product.discount_price && product.discount_price < product.price;
    const discountPercent = hasDiscount
        ? Math.round(((product.price - product.discount_price) / product.price) * 100)
        : 0;

    return `
        <div class="product-card" onclick="window.location.href='product-detail.html?id=${product.id}'">
            <div class="product-image">
                <img src="${image}" alt="${product.name}" loading="lazy">
                ${hasDiscount ? `<span class="product-badge">-${discountPercent}%</span>` : ''}
            </div>
            <div class="product-info">
                <div class="product-category">${product.category_name || 'Uncategorized'}</div>
                <h3 class="product-title">${product.name}</h3>
                
                ${product.avg_rating ? `
                    <div class="product-rating">
                        <div class="stars">${generateStars(product.avg_rating)}</div>
                        <span class="rating-count">(${product.review_count || 0})</span>
                    </div>
                ` : ''}
                
                <div class="product-price">
                    <span class="price-current">${formatCurrency(price)}</span>
                    ${hasDiscount ? `<span class="price-original">${formatCurrency(product.price)}</span>` : ''}
                </div>
                
                <div class="product-actions">
                    <button class="btn btn-primary" style="flex: 1;" onclick="event.stopPropagation(); addToCartFromCard(${product.id})">
                        <i class="fas fa-cart-plus"></i>
                        Add to Cart
                    </button>
                    <button class="btn btn-icon btn-secondary" onclick="event.stopPropagation(); toggleWishlist(${product.id})" title="Add to Wishlist">
                        <i class="far fa-heart"></i>
                    </button>
                </div>
            </div>
        </div>
    `;
}

// Add to Cart from Product Card
async function addToCartFromCard(productId) {
    await Cart.addToCart(productId, 1);
}

// Toggle Wishlist
async function toggleWishlist(productId) {
    await Wishlist.addToWishlist(productId);
}

// Initialize on page load
document.addEventListener('DOMContentLoaded', () => {
    loadCategories();
    loadFeaturedProducts();
});
