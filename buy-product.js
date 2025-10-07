class ProductCatalog {
    constructor() {
        this.products = [];
        this.filteredProducts = [];
        this.categories = [];
        this.init();
    }

    init() {
        this.setupEventListeners();
        this.loadProducts();
    }

    setupEventListeners() {
        const searchInput = document.getElementById('searchInput');
        const categoryFilter = document.getElementById('categoryFilter');

        if (searchInput) {
            searchInput.addEventListener('input', () => this.filterProducts());
        }

        if (categoryFilter) {
            categoryFilter.addEventListener('change', () => this.filterProducts());
        }
    }

    async loadProducts() {
        try {
            this.showLoading();
            
            const response = await fetch('buy-product.php');
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            
            if (data.success) {
                this.products = data.products || [];
                this.extractCategories();
                this.populateCategoryFilter();
                this.filterProducts();
                this.updateStatistics();
                console.log(`Loaded ${this.products.length} products successfully`);
            } else {
                throw new Error(data.error || 'Failed to load products');
            }
        } catch (error) {
            console.error('Error loading products:', error);
            this.showError(`Failed to load products: ${error.message}`);
        } finally {
            this.hideLoading();
        }
    }

    extractCategories() {
        this.categories = [...new Set(this.products.map(product => product.category))];
    }

    populateCategoryFilter() {
        const categoryFilter = document.getElementById('categoryFilter');
        if (categoryFilter) {
            // Clear existing options except the first one
            categoryFilter.innerHTML = '<option value="">All Categories</option>';
            
            this.categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category;
                option.textContent = category;
                categoryFilter.appendChild(option);
            });
        }
    }

    filterProducts() {
        const searchTerm = document.getElementById('searchInput')?.value.toLowerCase() || '';
        const selectedCategory = document.getElementById('categoryFilter')?.value || '';

        this.filteredProducts = this.products.filter(product => {
            const matchesSearch = !searchTerm || 
                product.name.toLowerCase().includes(searchTerm) ||
                product.category.toLowerCase().includes(searchTerm);

            const matchesCategory = !selectedCategory || product.category === selectedCategory;

            return matchesSearch && matchesCategory;
        });

        this.displayProducts();
        this.updateStatistics();
    }

    displayProducts() {
        const grid = document.getElementById('productsGrid');
        if (!grid) return;

        if (this.filteredProducts.length === 0) {
            grid.innerHTML = `
                <div style="grid-column: 1 / -1; text-align: center; padding: 50px;">
                    <h3 style="color: #666;">No products found</h3>
                    <p style="color: #999;">Try adjusting your search criteria</p>
                </div>
            `;
            this.updateProductCount(0);
            return;
        }

        grid.innerHTML = this.filteredProducts.map(product => this.createProductCard(product)).join('');
        this.updateProductCount(this.filteredProducts.length);
    }

    createProductCard(product) {
        const stock = parseInt(product.quantity) || 0;
        const isOutOfStock = stock === 0;
        const price = parseFloat(product.price) || 0;
        // Get emoji based on category
        const categoryEmoji = this.getCategoryEmoji(product.category);

        // Quantity selector
        const qtySelector = `
            <div class="qty-controls large-qty-controls">
                <button type="button" class="qty-btn large-qty-btn" onclick="changeQty(this, -1, ${stock})">−</button>
                <input type="number" class="qty-input large-qty-input" min="1" max="${stock}" value="1" ${isOutOfStock ? 'disabled' : ''} />
                <button type="button" class="qty-btn large-qty-btn" onclick="changeQty(this, 1, ${stock})">+</button>
            </div>
        `;
        // Add to Cart button (disabled if out of stock)
        const addToCartBtn = `<button class="add-to-cart-btn interactive-btn" ${isOutOfStock ? 'disabled' : ''} onclick="addToCart(${product.id}, this.parentNode.parentNode.querySelector('.qty-input').value);">🛒 Add to Cart</button>`;
        // View Details button
        const viewDetailsBtn = `<button class="view-details-btn interactive-btn" onclick="showProductDetails(${product.id}); event.stopPropagation();">👁️ View Details</button>`;

        const html = `
            <div class="product-card ${isOutOfStock ? 'out-of-stock' : ''}" data-product-id="${product.id}">
                <div class="product-emoji">
                    <span class="emoji-icon">${categoryEmoji}</span>
                </div>
                <div class="product-content">
                    <h3 class="product-name">${this.escapeHtml(product.name)}</h3>
                    <p class="product-category">${this.escapeHtml(product.category || 'General')}</p>
                    <div class="product-info">
                        <div class="product-price">💰 ₹${price.toFixed(2)}</div>
                        <div class="product-stock">
                            <span class="availability ${isOutOfStock ? 'out-of-stock' : 'in-stock'}">
                                ${isOutOfStock ? '❌ Out of Stock' : `✅ ${stock} available`}
                            </span>
                        </div>
                    </div>
                    <div class="product-actions" style="display: flex; flex-direction: column; align-items: stretch; gap: 8px; margin-top: 10px;">
                        ${qtySelector}
                        <div style="display: flex; gap: 8px;">
                            ${addToCartBtn}
                            ${viewDetailsBtn}
                        </div>
                    </div>
                </div>
            </div>
        `;
        return html;
    }

    updateStatistics() {
        // Update total products
        const totalProductsEl = document.getElementById('total-products');
        if (totalProductsEl) {
            totalProductsEl.textContent = this.products.length;
        }

        // Update total categories
        const categories = [...new Set(this.products.map(p => p.category))];
        const totalCategoriesEl = document.getElementById('total-categories');
        if (totalCategoriesEl) {
            totalCategoriesEl.textContent = categories.length;
        }

        // Update average price
        const avgPrice = this.products.length > 0 
            ? this.products.reduce((sum, product) => sum + (parseFloat(product.price) || 0), 0) / this.products.length
            : 0;
        const avgPriceEl = document.getElementById('avg-price');
        if (avgPriceEl) {
            avgPriceEl.textContent = `₹${avgPrice.toFixed(0)}`;
        }

        this.updateProductCount(this.products.length);
    }

    updateProductCount(count) {
        const productCountEl = document.getElementById('product-count');
        if (productCountEl) {
            productCountEl.textContent = `${count} items`;
        }
    }

    showLoading() {
        const loading = document.getElementById('loadingMessage');
        const error = document.getElementById('errorMessage');
        const grid = document.getElementById('productsGrid');

        if (loading) loading.style.display = 'block';
        if (error) error.style.display = 'none';
        if (grid) grid.innerHTML = '';
    }

    hideLoading() {
        const loading = document.getElementById('loadingMessage');
        if (loading) loading.style.display = 'none';
    }

    showError(message) {
        const loading = document.getElementById('loadingMessage');
        const error = document.getElementById('errorMessage');
        const grid = document.getElementById('productsGrid');

        if (loading) loading.style.display = 'none';
        if (error) {
            error.innerHTML = `<p>Error: ${message}</p>`;
            error.style.display = 'block';
        }
        if (grid) grid.innerHTML = '';
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text || '';
        return div.innerHTML;
    }

    getCategoryEmoji(category) {
        const categoryLower = (category || '').toLowerCase();
        const emojiMap = {
            'groceries': '🌾',
            'grocery': '🌾',
            'dairy': '🥛',
            'milk': '🥛',
            'bakery': '🍞',
            'bread': '🍞',
            'snacks': '🍪',
            'snack': '🍪',
            'biscuits': '🍪',
            'beverages': '☕',
            'coffee': '☕',
            'tea': '🍵',
            'household': '🧽',
            'cleaning': '🧽',
            'rice': '🍚',
            'sugar': '🍯',
            'oil': '🫒',
            'spices': '🌶️',
            'fruits': '🍎',
            'vegetables': '🥕',
            'meat': '🥩',
            'fish': '🐟',
            'default': '🛒'
        };
        
        for (const [key, emoji] of Object.entries(emojiMap)) {
            if (categoryLower.includes(key)) {
                return emoji;
            }
        }
        return emojiMap.default;
    }
}

// Global function to show product details
function showProductDetails(productId) {
    const product = window.catalog.products.find(p => p.id == productId);
    if (!product) return;

    const stock = parseInt(product.quantity) || 0;
    const isOutOfStock = stock === 0;
    const price = parseFloat(product.price) || 0;

    const details = `
🛍️ PRODUCT DETAILS

📦 Name: ${product.name}
💰 Price: ₹${price.toFixed(2)}
📂 Category: ${product.category || 'General'}
📦 Stock: ${stock} units
🏷️ Product ID: #${product.id}
${product.supplier ? `🏪 Supplier: ${product.supplier}` : ''}
${product.description ? `📝 Description: ${product.description}` : ''}

Status: ${isOutOfStock ? '❌ Currently Out of Stock' : '✅ Available'}
    `;

    alert(details);
}

// Global function to clear search
function clearSearch() {
    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');

    if (searchInput) searchInput.value = '';
    if (categoryFilter) categoryFilter.value = '';

    if (window.catalog) {
        window.catalog.filterProducts();
    }
}


// --- Simple Cart Implementation ---
window.cart = {
    items: [], // {productId, quantity}
    add(productId) {
        const existing = this.items.find(item => item.productId === productId);
        if (existing) {
            existing.quantity += 1;
        } else {
            this.items.push({ productId, quantity: 1 });
        }
        this.updateCartUI();
    },
    getTotalCount() {
        return this.items.reduce((sum, item) => sum + item.quantity, 0);
    },
    getTotalAmount() {
        if (!window.catalog) return 0;
        return this.items.reduce((sum, item) => {
            const product = window.catalog.products.find(p => p.id == item.productId);
            return sum + ((product ? parseFloat(product.price) : 0) * item.quantity);
        }, 0);
    },
    updateCartUI() {
        // Update cart count
        const cartCount = document.getElementById('cartCount');
        if (cartCount) cartCount.textContent = this.getTotalCount();

        // Update cart items
        const cartItems = document.getElementById('cartItems');
        if (!cartItems) return;
        if (this.items.length === 0) {
            cartItems.innerHTML = `<div class="empty-cart"><i class="fas fa-shopping-cart"></i><p>Your cart is empty</p><small>Add products to get started</small></div>`;
            document.getElementById('cartSummary')?.classList.add('hidden');
            document.getElementById('checkoutBtn')?.setAttribute('disabled', '');
            return;
        }
        cartItems.innerHTML = this.items.map(item => {
            const product = window.catalog.products.find(p => p.id == item.productId);
            if (!product) return '';
            return `<div class="cart-item"><span>${product.name}</span> <span>x${item.quantity}</span> <span>₹${(parseFloat(product.price) * item.quantity).toFixed(2)}</span></div>`;
        }).join('');
        // Show summary
        const totalAmount = document.getElementById('totalAmount');
        if (totalAmount) totalAmount.textContent = `₹${this.getTotalAmount().toFixed(2)}`;
        document.getElementById('cartSummary')?.classList.remove('hidden');
        document.getElementById('checkoutBtn')?.removeAttribute('disabled');
    },
    clear() {
        this.items = [];
        this.updateCartUI();
    }
};

// Quantity change for product card
function changeQty(btn, delta, maxStock) {
    const input = btn.parentNode.querySelector('.qty-input');
    let val = parseInt(input.value) || 1;
    val += delta;
    if (val < 1) val = 1;
    if (val > maxStock) val = maxStock;
    input.value = val;
}

// Global function for Add to Cart button
function addToCart(productId, qty) {
    qty = parseInt(qty) || 1;
    window.cart.add(productId, qty);
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    console.log('Initializing Product Catalog...');
    window.catalog = new ProductCatalog();
    window.catalog.loadProducts();
    window.cart.updateCartUI();
});

// Global functions for HTML onclick events
function applyFilters() {
    if (window.catalog) {
        window.catalog.filterProducts();
    }
}

window.cart = {
    items: [], // {productId, quantity}
    add(productId, qty = 1) {
        qty = parseInt(qty) || 1;
        const existing = this.items.find(item => item.productId === productId);
        if (existing) {
            existing.quantity += qty;
        } else {
            this.items.push({ productId, quantity: qty });
        }
        this.updateCartUI();
    },
    setQuantity(productId, qty) {
        qty = parseInt(qty) || 1;
        const item = this.items.find(item => item.productId === productId);
        if (item) {
            item.quantity = qty;
            if (item.quantity < 1) item.quantity = 1;
        }
        this.updateCartUI();
    },
    remove(productId) {
        this.items = this.items.filter(item => item.productId !== productId);
        this.updateCartUI();
    },
    getTotalCount() {
        return this.items.reduce((sum, item) => sum + item.quantity, 0);
    },
    getTotalAmount() {
        if (!window.catalog) return 0;
        return this.items.reduce((sum, item) => {
            const product = window.catalog.products.find(p => p.id == item.productId);
            return sum + ((product ? parseFloat(product.price) : 0) * item.quantity);
        }, 0);
    },
    updateCartUI() {
        // Update cart count
        const cartCount = document.getElementById('cartCount');
        if (cartCount) cartCount.textContent = this.getTotalCount();

        // Update cart items
        const cartItems = document.getElementById('cartItems');
        if (!cartItems) return;
        if (this.items.length === 0) {
            cartItems.innerHTML = `<div class="empty-cart"><i class="fas fa-shopping-cart"></i><p>Your cart is empty</p><small>Add products to get started</small></div>`;
            document.getElementById('cartSummary')?.classList.add('hidden');
            document.getElementById('checkoutBtn')?.setAttribute('disabled', '');
            return;
        }
        cartItems.innerHTML = this.items.map(item => {
            const product = window.catalog.products.find(p => p.id == item.productId);
            if (!product) return '';
            return `<div class="cart-item">
                <span>${product.name}</span>
                <span style="display: flex; align-items: center; gap: 4px;">
                    <button class="cart-edit-btn" onclick="window.cart.setQuantity(${item.productId}, Math.max(1, this.nextElementSibling.value-1)); this.nextElementSibling.value=Math.max(1, this.nextElementSibling.value-1);">−</button>
                    <input type="number" class="cart-qty-input" min="1" max="${product.quantity}" value="${item.quantity}" onchange="window.cart.setQuantity(${item.productId}, this.value)">
                    <button class="cart-edit-btn" onclick="window.cart.setQuantity(${item.productId}, Math.min(${product.quantity}, parseInt(this.previousElementSibling.value)+1)); this.previousElementSibling.value=Math.min(${product.quantity}, parseInt(this.previousElementSibling.value)+1);">+</button>
                </span>
                <span>₹${(parseFloat(product.price) * item.quantity).toFixed(2)}</span>
                <button class="remove-btn" title="Remove" onclick="window.cart.remove(${item.productId})">&times;</button>
            </div>`;
        }).join('');
        // Show summary
        const totalAmount = document.getElementById('totalAmount');
        if (totalAmount) totalAmount.textContent = `₹${this.getTotalAmount().toFixed(2)}`;
        document.getElementById('cartSummary')?.classList.remove('hidden');
        document.getElementById('checkoutBtn')?.removeAttribute('disabled');
    },
    clear() {
        this.items = [];
        this.updateCartUI();
    }
};