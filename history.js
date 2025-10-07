/**
 * History Module - Manages transaction history display with filtering and statistics
 */
class HistoryModule {
    constructor() {
        this.transactions = [];
        this.currentFilters = {};
        this.init();
    }

    init() {
        this.bindEvents();
        this.loadHistory();
    }

    bindEvents() {
        // Filter form submission
        const filterForm = document.getElementById('filterForm');
        if (filterForm) {
            filterForm.addEventListener('submit', (e) => {
                e.preventDefault();
                this.applyFilters();
            });
        }

        // Filter button click
        const filterBtn = document.getElementById('filterBtn');
        if (filterBtn) {
            filterBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.applyFilters();
            });
        }

        // Clear filters button
        const clearBtn = document.getElementById('clearBtn');
        if (clearBtn) {
            clearBtn.addEventListener('click', (e) => {
                e.preventDefault();
                this.clearFilters();
            });
        }

        // Sort dropdown change
        const sortSelect = document.getElementById('sortOrder');
        if (sortSelect) {
            sortSelect.addEventListener('change', () => {
                this.applyFilters();
            });
        }

        // Date input changes
        const startDate = document.getElementById('startDate');
        const endDate = document.getElementById('endDate');
        
        if (startDate) {
            startDate.addEventListener('change', () => {
                if (endDate && startDate.value > endDate.value) {
                    endDate.value = startDate.value;
                }
            });
        }

        if (endDate) {
            endDate.addEventListener('change', () => {
                if (startDate && endDate.value < startDate.value) {
                    startDate.value = endDate.value;
                }
            });
        }
    }

    async loadHistory(filters = {}) {
        try {
            this.showLoading();
            
            // Build query string
            const params = new URLSearchParams(filters);
            const url = `history.php?${params.toString()}`;
            
            const response = await fetch(url);
            const data = await response.json();
            
            if (data.success) {
                this.transactions = data.transactions;
                this.updateStatistics(data.statistics);
                this.displayTransactions(data.transactions);
            } else {
                this.showError(data.error || 'Failed to load transaction history');
            }
        } catch (error) {
            console.error('Error loading history:', error);
            this.showError('Network error while loading transaction history');
        } finally {
            this.hideLoading();
        }
    }

    applyFilters() {
        const startDate = document.getElementById('startDate')?.value || '';
        const endDate = document.getElementById('endDate')?.value || '';
        const customer = document.getElementById('customerFilter')?.value || '';
        const sortOrder = document.getElementById('sortOrder')?.value || 'date_desc';

        this.currentFilters = {
            start_date: startDate,
            end_date: endDate,
            customer: customer,
            sort: sortOrder
        };

        // Remove empty filters
        Object.keys(this.currentFilters).forEach(key => {
            if (!this.currentFilters[key]) {
                delete this.currentFilters[key];
            }
        });

        this.loadHistory(this.currentFilters);
    }

    clearFilters() {
        document.getElementById('startDate').value = '';
        document.getElementById('endDate').value = '';
        document.getElementById('customerFilter').value = '';
        document.getElementById('sortOrder').value = 'date_desc';
        
        this.currentFilters = {};
        this.loadHistory();
    }

    updateStatistics(stats) {
        // Update statistics cards
        const totalTransactions = document.getElementById('totalTransactions');
        const totalRevenue = document.getElementById('totalRevenue');
        const totalItems = document.getElementById('totalItems');
        const averageTransaction = document.getElementById('averageTransaction');

        if (totalTransactions) totalTransactions.textContent = stats.total_transactions.toLocaleString();
        if (totalRevenue) totalRevenue.textContent = `₱${stats.total_revenue.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
        if (totalItems) totalItems.textContent = stats.total_items_sold.toLocaleString();
        if (averageTransaction) averageTransaction.textContent = `₱${stats.average_transaction.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
    }

    displayTransactions(transactions) {
        const tbody = document.getElementById('transactionsTableBody');
        if (!tbody) return;

        if (transactions.length === 0) {
            tbody.innerHTML = `
                <tr>
                    <td colspan="6" class="no-data">
                        <div>
                            <i class="fas fa-inbox"></i>
                            <p>No transactions found matching your filters.</p>
                        </div>
                    </td>
                </tr>
            `;
            return;
        }

        tbody.innerHTML = transactions.map(transaction => `
            <tr>
                <td>
                    <span class="transaction-id">#${String(transaction.id).padStart(4, '0')}</span>
                </td>
                <td>
                    <div class="customer-info">
                        <i class="fas fa-user"></i>
                        ${this.escapeHtml(transaction.customer_name)}
                    </div>
                </td>
                <td>
                    <div class="product-info">
                        <i class="fas fa-box"></i>
                        ${this.escapeHtml(transaction.product)}
                    </div>
                </td>
                <td>
                    <span class="quantity-badge">${transaction.quantity}</span>
                </td>
                <td>
                    <span class="amount">₱${transaction.total.toLocaleString('en-US', {minimumFractionDigits: 2})}</span>
                </td>
                <td>
                    <div class="date-info">
                        <div class="date">${this.formatDate(transaction.sale_date)}</div>
                        <div class="time">${this.formatTime(transaction.created_at)}</div>
                    </div>
                </td>
            </tr>
        `).join('');
    }

    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            month: 'short',
            day: 'numeric',
            year: 'numeric'
        });
    }

    formatTime(timeString) {
        const time = new Date(timeString);
        return time.toLocaleTimeString('en-US', {
            hour: '2-digit',
            minute: '2-digit'
        });
    }

    escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    showLoading() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        if (loadingOverlay) {
            loadingOverlay.style.display = 'flex';
        }

        // Show skeleton loading in table
        const tbody = document.getElementById('transactionsTableBody');
        if (tbody) {
            tbody.innerHTML = Array.from({length: 5}, () => `
                <tr class="skeleton-row">
                    <td><div class="skeleton-text"></div></td>
                    <td><div class="skeleton-text"></div></td>
                    <td><div class="skeleton-text"></div></td>
                    <td><div class="skeleton-text"></div></td>
                    <td><div class="skeleton-text"></div></td>
                    <td><div class="skeleton-text"></div></td>
                </tr>
            `).join('');
        }
    }

    hideLoading() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        if (loadingOverlay) {
            loadingOverlay.style.display = 'none';
        }
    }

    showError(message) {
        const errorDiv = document.getElementById('errorMessage');
        if (errorDiv) {
            errorDiv.textContent = message;
            errorDiv.style.display = 'block';
            
            // Auto-hide after 5 seconds
            setTimeout(() => {
                errorDiv.style.display = 'none';
            }, 5000);
        } else {
            console.error('Error:', message);
        }
    }

    // Export functionality
    exportToCSV() {
        if (this.transactions.length === 0) {
            alert('No data to export');
            return;
        }

        const headers = ['Transaction ID', 'Customer Name', 'Product', 'Quantity', 'Total Amount', 'Sale Date'];
        const csvData = [headers];

        this.transactions.forEach(transaction => {
            csvData.push([
                transaction.id,
                transaction.customer_name,
                transaction.product,
                transaction.quantity,
                transaction.total,
                transaction.sale_date
            ]);
        });

        const csvContent = csvData.map(row => row.join(',')).join('\n');
        const blob = new Blob([csvContent], { type: 'text/csv' });
        const url = window.URL.createObjectURL(blob);
        
        const a = document.createElement('a');
        a.href = url;
        a.download = `transaction_history_${new Date().toISOString().split('T')[0]}.csv`;
        document.body.appendChild(a);
        a.click();
        document.body.removeChild(a);
        window.URL.revokeObjectURL(url);
    }
}

// Initialize the module when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.historyModule = new HistoryModule();
});

// Export functionality for buttons
function exportTransactions() {
    if (window.historyModule) {
        window.historyModule.exportToCSV();
    }
}