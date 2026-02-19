// Products Page JavaScript

let currentFilters = {
    page: 1,
    limit: 12,
    category: null,
    brand: null,
    min_price: null,
    max_price: null,
    sort: 'newest',
    q: null,
    featured: null
};

let totalPages = 1;

// Initialize from URL parameters
function initializeFromURL() {
    const params = new URLSearchParams(window.location.search);

    currentFilters.category = params.get('category');
    currentFilters.q = params.get('q');
    currentFilters.featured = params.get('featured');
    currentFilters.sort = params.get('sort') || 'newest';
    currentFilters.page = parseInt(params.get('page')) || 1;

    // Update page title
    updatePageTitle();

    // Set sort select
    document.getElementById('sortSelect').value = currentFilters.sort;
}

// Update page title based on filters
function updatePageTitle() {
    const titleEl = document.getElementById('pageTitle');
    const breadcrumbEl = document.getElementById('breadcrumbCurrent');

    if (currentFilters.q) {
        titleEl.textContent = `Search: "${currentFilters.q}"`;
        breadcrumbEl.textContent = 'Search Results';
    } else if (currentFilters.featured) {
        titleEl.textContent = 'Featured Deals';
        breadcrumbEl.textContent = 'Deals';
    } else if (currentFilters.category) {
        const categoryName = currentFilters.category.replace(/-/g, ' ')
            .replace(/\b\w/g, l => l.toUpperCase());
        titleEl.textContent = categoryName;
        breadcrumbEl.textContent = categoryName;
    } else {
        titleEl.textContent = 'All Products';
        breadcrumbEl.textContent = 'Products';
    }
}

// Load categories for filter
async function loadCategories() {
    try {
        const response = await API.get('/api/products/categories');

        if (response.success && response.data) {
            const container = document.getElementById('categoryFilters');
            const categories = response.data.filter(cat => !cat.parent_id);

            const html = `
                <label class="filter-option">
                    <input type="radio" name="category" value="" ${!currentFilters.category ? 'checked' : ''}>
                    <span>All Categories</span>
                </label>
                ${categories.map(cat => `
                    <label class="filter-option">
                        <input type="radio" name="category" value="${cat.slug}" ${currentFilters.category === cat.slug ? 'checked' : ''}>
                        <span>${cat.name} (${cat.product_count || 0})</span>
                    </label>
                `).join('')}
            `;

            container.innerHTML = html;

            // Add event listeners
            container.querySelectorAll('input[name="category"]').forEach(input => {
                input.addEventListener('change', (e) => {
                    currentFilters.category = e.target.value || null;
                    currentFilters.page = 1;
                    loadProducts();
                    updateURL();
                });
            });
        }
    } catch (error) {
        console.error('Failed to load categories:', error);
    }
}

// Load products
async function loadProducts() {
    const grid = document.getElementById('productsGrid');

    // Build query string
    const params = new URLSearchParams();
    Object.keys(currentFilters).forEach(key => {
        if (currentFilters[key] !== null && currentFilters[key] !== '') {
            params.append(key, currentFilters[key]);
        }
    });

    try {
        let endpoint = '/api/products';

        if (currentFilters.q) {
            endpoint = '/api/products/search';
        } else if (currentFilters.featured) {
            endpoint = '/api/products/featured';
        }

        const response = await API.get(`${endpoint}?${params.toString()}`);

        if (response.success) {
            const products = response.data.products || response.data;
            const pagination = response.data.pagination;

            if (products.length === 0) {
                grid.innerHTML = `
                    <div class="no-products" style="grid-column: 1 / -1;">
                        <i class="fas fa-box-open"></i>
                        <h3>No products found</h3>
                        <p>Try adjusting your filters or search query</p>
                    </div>
                `;
                document.getElementById('resultsCount').textContent = '0';
                return;
            }

            grid.innerHTML = products.map(product => createProductCard(product)).join('');

            // Update results count
            const total = pagination ? pagination.total : products.length;
            document.getElementById('resultsCount').textContent = total;

            // Update pagination
            if (pagination) {
                totalPages = pagination.total_pages;
                renderPagination(pagination.current_page, totalPages);
            } else {
                // If no pagination object (e.g. search fallback), handle basic case
                container.innerHTML = '';
            }
        }
    } catch (error) {
        console.error('Failed to load products:', error);
        grid.innerHTML = `
            <div class="no-products" style="grid-column: 1 / -1;">
                <i class="fas fa-exclamation-circle"></i>
                <h3>Failed to load products</h3>
                <p>Please try again later</p>
            </div>
        `;
    }
}

// Create product card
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

// Render pagination
function renderPagination(currentPage, totalPages) {
    const container = document.getElementById('pagination');

    if (totalPages <= 1) {
        container.innerHTML = '';
        return;
    }

    let html = `
        <button class="page-btn" ${currentPage === 1 ? 'disabled' : ''} onclick="goToPage(${currentPage - 1})">
            <i class="fas fa-chevron-left"></i>
        </button>
    `;

    // Show max 5 page numbers
    let startPage = Math.max(1, currentPage - 2);
    let endPage = Math.min(totalPages, startPage + 4);

    if (endPage - startPage < 4) {
        startPage = Math.max(1, endPage - 4);
    }

    for (let i = startPage; i <= endPage; i++) {
        html += `
            <button class="page-btn ${i === currentPage ? 'active' : ''}" onclick="goToPage(${i})">
                ${i}
            </button>
        `;
    }

    html += `
        <button class="page-btn" ${currentPage === totalPages ? 'disabled' : ''} onclick="goToPage(${currentPage + 1})">
            <i class="fas fa-chevron-right"></i>
        </button>
    `;

    container.innerHTML = html;
}

// Go to page
function goToPage(page) {
    currentFilters.page = page;
    loadProducts();
    updateURL();
    window.scrollTo({ top: 0, behavior: 'smooth' });
}

// Update URL without reload
function updateURL() {
    const params = new URLSearchParams();

    Object.keys(currentFilters).forEach(key => {
        if (currentFilters[key] !== null && currentFilters[key] !== '' && key !== 'limit') {
            params.append(key, currentFilters[key]);
        }
    });

    const newURL = `${window.location.pathname}?${params.toString()}`;
    window.history.pushState({}, '', newURL);
    updatePageTitle();
}

// Add to cart
async function addToCartFromCard(productId) {
    await Cart.addToCart(productId, 1);
}

// Toggle wishlist
async function toggleWishlist(productId) {
    await Wishlist.addToWishlist(productId);
}

// Event Listeners
document.addEventListener('DOMContentLoaded', () => {
    initializeFromURL();
    loadCategories();
    loadProducts();

    // Sort change
    document.getElementById('sortSelect').addEventListener('change', (e) => {
        currentFilters.sort = e.target.value;
        currentFilters.page = 1;
        loadProducts();
        updateURL();
    });

    // Price filter
    document.getElementById('applyPriceBtn').addEventListener('click', () => {
        currentFilters.min_price = document.getElementById('minPrice').value || null;
        currentFilters.max_price = document.getElementById('maxPrice').value || null;
        currentFilters.page = 1;
        loadProducts();
        updateURL();
    });

    // Clear filters
    document.getElementById('clearFiltersBtn').addEventListener('click', () => {
        currentFilters = {
            page: 1,
            limit: 12,
            category: null,
            brand: null,
            min_price: null,
            max_price: null,
            sort: 'newest',
            q: null,
            featured: null
        };

        document.getElementById('minPrice').value = '';
        document.getElementById('maxPrice').value = '';
        document.getElementById('sortSelect').value = 'newest';
        document.querySelectorAll('input[name="category"]')[0].checked = true;

        loadProducts();
        updateURL();
    });

    // View toggle
    document.querySelectorAll('.view-btn').forEach(btn => {
        btn.addEventListener('click', () => {
            document.querySelectorAll('.view-btn').forEach(b => b.classList.remove('active'));
            btn.classList.add('active');

            const grid = document.getElementById('productsGrid');
            if (btn.dataset.view === 'list') {
                grid.classList.add('list-view');
            } else {
                grid.classList.remove('list-view');
            }
        });
    });

    // Mobile filter toggle
    const mobileFilterBtn = document.getElementById('mobileFilterBtn');
    const sidebar = document.getElementById('sidebar');

    if (mobileFilterBtn) {
        mobileFilterBtn.addEventListener('click', () => {
            sidebar.classList.toggle('mobile-active');
        });
    }
});
