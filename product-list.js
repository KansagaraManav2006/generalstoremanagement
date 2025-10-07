// Simple diagnostic script for product-list
console.log('Product List JavaScript Loading...');

class ProductCatalog {
    constructor() {
        this.products = [];
        this.filteredProducts = [];
        this.categories = [];
        console.log('ProductCatalog initialized');
    }

    async loadProducts() {
        try {
            console.log('Loading products from buy-product.php...');
            this.showLoading();
            
            const response = await fetch('buy-product.php');
            console.log('Response status:', response.status);
            
            if (!response.ok) {
                throw new Error(`HTTP error! status: ${response.status}`);
            }
            
            const data = await response.json();
            console.log('Data received:', data);
            
            if (data.success) {
                this.products = data.products || [];
                console.log(`Loaded ${this.products.length} products`);
                this.extractCategories();
                this.populateCategoryFilter();
                this.filterProducts();
                this.updateStatistics();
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
        console.log('Categories extracted:', this.categories);
    }

    populateCategoryFilter() {
        const categoryFilter = document.getElementById('categoryFilter');
        if (categoryFilter) {
            categoryFilter.innerHTML = '<option value="">All Categories</option>';
            this.categories.forEach(category => {
                const option = document.createElement('option');
                option.value = category;
                option.textContent = category;
                categoryFilter.appendChild(option);
            });
            console.log('Category filter populated');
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

        console.log(`Filtered ${this.filteredProducts.length} products from ${this.products.length} total`);
        this.displayProducts();
        this.updateStatistics();
    }

    displayProducts() {
        const grid = document.getElementById('productsGrid');
        console.log('Products grid element:', grid);
        
        if (!grid) {
            console.error('Products grid element not found!');
            return;
        }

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

        console.log('Creating product cards...');
        const cardsHTML = this.filteredProducts.map(product => this.createProductCard(product)).join('');
        console.log('Cards HTML generated, length:', cardsHTML.length);
        
        grid.innerHTML = cardsHTML;
        this.updateProductCount(this.filteredProducts.length);
        
        console.log('Products displayed successfully');
    }

    createProductCard(product) {
        const stock = parseInt(product.quantity) || 0;
        const isOutOfStock = stock === 0;
        const price = parseFloat(product.price) || 0;
        const categoryEmoji = this.getCategoryEmoji(product.category);

        const cardHTML = `
            <div class="product-card ${isOutOfStock ? 'out-of-stock' : ''}" data-product-id="${product.id}" onclick="showProductDetails(${product.id})">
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
                </div>
            </div>
        `;
        
        console.log(`Created card for ${product.name}:`, cardHTML.substring(0, 100) + '...');
        return cardHTML;
    }

    getCategoryEmoji(category) {
        const categoryLower = (category || '').toLowerCase();
        const emojiMap = {
            'groceries': '🌾', 'grocery': '🌾', 'dairy': '🥛', 'milk': '🥛',
            'bakery': '🍞', 'bread': '🍞', 'snacks': '🍪', 'snack': '🍪',
            'biscuits': '🍪', 'beverages': '☕', 'coffee': '☕', 'tea': '🍵',
            'household': '🧽', 'cleaning': '🧽', 'rice': '🍚', 'sugar': '🍯',
            'oil': '🫒', 'spices': '🌶️', 'fruits': '🍎', 'vegetables': '🥕',
            'meat': '🥩', 'fish': '🐟', 'default': '🛒'
        };
        
        for (const [key, emoji] of Object.entries(emojiMap)) {
            if (categoryLower.includes(key)) {
                return emoji;
            }
        }
        return emojiMap.default;
    }

    updateStatistics() {
        const totalProductsEl = document.getElementById('total-products');
        if (totalProductsEl) {
            totalProductsEl.textContent = this.products.length;
        }

        const categories = [...new Set(this.products.map(p => p.category))];
        const totalCategoriesEl = document.getElementById('total-categories');
        if (totalCategoriesEl) {
            totalCategoriesEl.textContent = categories.length;
        }

        const avgPrice = this.products.length > 0 
            ? this.products.reduce((sum, product) => sum + (parseFloat(product.price) || 0), 0) / this.products.length
            : 0;
        const avgPriceEl = document.getElementById('avg-price');
        if (avgPriceEl) {
            avgPriceEl.textContent = `₹${avgPrice.toFixed(0)}`;
        }

        this.updateProductCount(this.products.length);
        console.log('Statistics updated');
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
}

// Global function for product details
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

// Global functions
function applyFilters() {
    if (window.catalog) {
        window.catalog.filterProducts();
    }
}

function clearFilters() {
    const searchInput = document.getElementById('searchInput');
    const categoryFilter = document.getElementById('categoryFilter');
    const priceFilter = document.getElementById('priceFilter');

    if (searchInput) searchInput.value = '';
    if (categoryFilter) categoryFilter.value = '';
    if (priceFilter) priceFilter.value = '';

    if (window.catalog) {
        window.catalog.filterProducts();
    }
}

// Initialize when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    console.log('DOM loaded, initializing catalog...');
    window.catalog = new ProductCatalog();
    window.catalog.loadProducts();
});

console.log('Product List JavaScript loaded successfully');