// Product Detail Page JavaScript

document.addEventListener('DOMContentLoaded', () => {
    const params = new URLSearchParams(window.location.search);
    const productId = params.get('id');

    if (!productId) {
        showToast('Product ID is missing', 'error');
        setTimeout(() => window.location.href = 'products.html', 1500);
        return;
    }

    loadProductDetail(productId);
    initTabs();
    initQuantitySelector();
    checkWishlistStatus(productId);
});

// Check if product is in wishlist
async function checkWishlistStatus(productId) {
    if (!Auth.isLoggedIn()) return;

    try {
        const response = await API.get(`/api/wishlist/check?product_id=${productId}`);
        if (response.success) {
            updateWishlistButton(response.data.is_in_wishlist);
        }
    } catch (error) {
        console.error('Failed to check wishlist status:', error);
    }
}

function updateWishlistButton(isInWishlist) {
    const btn = document.getElementById('wishlistBtn');
    const icon = btn.querySelector('i');

    if (isInWishlist) {
        icon.className = 'fas fa-heart text-error';
        btn.onclick = () => removeFromWishlist();
    } else {
        icon.className = 'far fa-heart';
        btn.onclick = () => addToWishlist();
    }
}

// Load Product data
async function loadProductDetail(id) {
    try {
        const response = await API.get(`/api/products/${id}`);

        if (response.success && response.data) {
            const { product, related_products } = response.data;
            renderProductInfo(product);
            renderGallery(product.images, product.name);
            renderSpecifications(product.specifications);
            renderRelatedProducts(related_products);

            // Update breadcrumbs
            document.getElementById('breadcrumbTitle').textContent = product.name;
            if (product.category_name) {
                const bcCat = document.getElementById('breadcrumbCategory');
                bcCat.textContent = product.category_name;
                bcCat.href = `products.html?category=${product.category_slug}`;
            }
        }
    } catch (error) {
        console.error('Failed to load product:', error);
        showToast('Failed to load product details', 'error');
    }
}

// Render Main Info
function renderProductInfo(product) {
    document.title = `${product.name} - ShopHub`;
    document.getElementById('productTitle').textContent = product.name;
    document.getElementById('productCategory').textContent = product.category_name || 'Uncategorized';
    document.getElementById('shortDescription').textContent = product.short_description || '';
    document.getElementById('fullDescription').textContent = product.description || 'No detailed description available.';

    // Price
    const price = product.discount_price || product.price;
    document.getElementById('currentPrice').textContent = formatCurrency(price);

    if (product.discount_price && product.discount_price < product.price) {
        const originalPriceEl = document.getElementById('originalPrice');
        const discountTag = document.getElementById('discountPercent');

        originalPriceEl.textContent = formatCurrency(product.price);
        const percent = Math.round(((product.price - product.discount_price) / product.price) * 100);
        discountTag.textContent = `-${percent}%`;
        discountTag.style.display = 'inline-block';
    }

    // Meta
    document.getElementById('stockStatus').textContent = product.stock_quantity > 0
        ? `In Stock (${product.stock_quantity})`
        : 'Out of Stock';
    document.getElementById('stockStatus').className = `meta-value ${product.stock_quantity > 0 ? 'text-success' : 'text-error'}`;
    document.getElementById('productSku').textContent = product.sku || 'N/A';
    document.getElementById('categoryName').textContent = product.category_name || 'N/A';
    document.getElementById('brandName').textContent = product.brand_name || 'N/A';

    // Rating
    if (product.avg_rating) {
        document.getElementById('productRatingContainer').innerHTML = `
            <div class="stars">${generateStars(product.avg_rating)}</div>
            <span class="rating-count">(${product.review_count} reviews)</span>
        `;
    }

    // Add to Cart Action
    document.getElementById('addToCartBtn').onclick = async () => {
        const qty = parseInt(document.getElementById('quantityInput').value);
        await Cart.addToCart(product.id, qty);
    };

    // Wishlist Action
    // Initialized by updateWishlistButton
}

async function addToWishlist() {
    const params = new URLSearchParams(window.location.search);
    const productId = params.get('id');
    const success = await Wishlist.addToWishlist(productId);
    if (success) updateWishlistButton(true);
}

async function removeFromWishlist() {
    const params = new URLSearchParams(window.location.search);
    const productId = params.get('id');
    const success = await Wishlist.removeFromWishlist(productId);
    if (success) updateWishlistButton(false);
}

// Render Gallery
function renderGallery(images, productName) {
    const mainImg = document.getElementById('mainProductImage');
    const thumbGrid = document.getElementById('thumbnailGrid');

    const fallbackImage = 'https://via.placeholder.com/600x600/1a1a2e/8b5cf6?text=No+Image';
    const galleryImages = (images && images.length > 0) ? images : [fallbackImage];

    // Set first image
    mainImg.src = galleryImages[0];
    mainImg.alt = productName;

    // Render thumbnails
    thumbGrid.innerHTML = galleryImages.map((img, index) => `
        <div class="thumb-item ${index === 0 ? 'active' : ''}" onclick="updateGallery(this, '${img}')">
            <img src="${img}" alt="${productName} thumbnail">
        </div>
    `).join('');
}

window.updateGallery = (thumb, imgSrc) => {
    document.getElementById('mainProductImage').src = imgSrc;
    document.querySelectorAll('.thumb-item').forEach(item => item.classList.remove('active'));
    thumb.classList.add('active');
};

// Render Specs
function renderSpecifications(specs) {
    const table = document.getElementById('specsTable');
    if (!specs || Object.keys(specs).length === 0) {
        table.innerHTML = '<tr><td class="text-muted">No specifications available</td></tr>';
        return;
    }

    table.innerHTML = Object.entries(specs).map(([key, value]) => `
        <tr>
            <td style="width: 30%; font-weight: 600; color: var(--text-secondary);">${key}</td>
            <td>${value}</td>
        </tr>
    `).join('');
}

// Render Related Products
function renderRelatedProducts(products) {
    const grid = document.getElementById('relatedProductsGrid');
    if (!products || products.length === 0) {
        grid.innerHTML = '<p class="text-center text-muted" style="grid-column: 1/-1;">No related products found.</p>';
        return;
    }

    grid.innerHTML = products.map(product => `
        <div class="product-card" onclick="window.location.href='product-detail.html?id=${product.id}'">
            <div class="product-image">
                <img src="${(product.images && product.images[0]) || 'https://via.placeholder.com/400x400/1a1a2e/8b5cf6?text=No+Image'}" alt="${product.name}">
            </div>
            <div class="product-info">
                <div class="product-category">${product.category_name || 'Uncategorized'}</div>
                <h3 class="product-title">${product.name}</h3>
                <div class="product-price">
                    <span class="price-current">${formatCurrency(product.discount_price || product.price)}</span>
                </div>
            </div>
        </div>
    `).join('');
}

// Tabs Logic
function initTabs() {
    const tabBtns = document.querySelectorAll('.tab-btn');
    const tabContents = document.querySelectorAll('.tab-content');

    tabBtns.forEach(btn => {
        btn.addEventListener('click', () => {
            const tabId = btn.dataset.tab;

            tabBtns.forEach(b => b.classList.remove('active'));
            tabContents.forEach(c => c.classList.remove('active'));

            btn.classList.add('active');
            document.getElementById(`${tabId}Tab`).classList.add('active');
        });
    });
}

// Quantity Selector Logic
function initQuantitySelector() {
    const input = document.getElementById('quantityInput');
    const decreaseBtn = document.getElementById('decreaseQty');
    const increaseBtn = document.getElementById('increaseQty');

    decreaseBtn.onclick = () => {
        if (input.value > 1) {
            input.value = parseInt(input.value) - 1;
        }
    };

    increaseBtn.onclick = () => {
        input.value = parseInt(input.value) + 1;
    };

    input.onchange = () => {
        if (input.value < 1) input.value = 1;
    };
}
