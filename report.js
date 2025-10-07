/**
 * Report Module - Manages daily report dashboard with charts and analytics
 */
class ReportModule {
    constructor() {
        this.currentDate = new Date().toISOString().split('T')[0];
        this.charts = {};
        this.reportData = null;
        this.init();
    }

    init() {
        this.setupDateInput();
        this.bindEvents();
        this.generateReport();
    }

    setupDateInput() {
        const dateInput = document.getElementById('reportDate');
        if (dateInput) {
            dateInput.value = this.currentDate;
            dateInput.max = this.currentDate;
        }
    }

    bindEvents() {
        const dateInput = document.getElementById('reportDate');
        if (dateInput) {
            dateInput.addEventListener('change', (e) => {
                this.currentDate = e.target.value;
                this.generateReport();
            });
        }
    }

    async generateReport() {
        try {
            this.showLoading();
            
            const response = await fetch(`report.php?date=${this.currentDate}`);
            const data = await response.json();
            
            if (data.success) {
                this.reportData = data;
                this.updateStatistics(data.statistics);
                this.renderCharts(data);
                this.displayTopProducts(data.top_products);
            } else {
                this.showError(data.error || 'Failed to generate report');
            }
        } catch (error) {
            console.error('Error generating report:', error);
            this.showError('Network error while generating report');
        } finally {
            this.hideLoading();
        }
    }

    updateStatistics(stats) {
        // Update statistic cards
        const totalSales = document.getElementById('totalSales');
        const totalCustomers = document.getElementById('totalCustomers');
        const totalProducts = document.getElementById('totalProducts');
        const totalTransactions = document.getElementById('totalTransactions');

        if (totalSales) {
            totalSales.textContent = `₱${stats.daily_sales.toLocaleString('en-US', {minimumFractionDigits: 2})}`;
            
            // Add growth indicator
            const growthIndicator = this.createGrowthIndicator(stats.sales_growth);
            totalSales.parentNode.appendChild(growthIndicator);
        }

        if (totalCustomers) {
            totalCustomers.textContent = stats.total_customers.toLocaleString();
        }

        if (totalProducts) {
            totalProducts.textContent = stats.total_products.toLocaleString();
        }

        if (totalTransactions) {
            totalTransactions.textContent = stats.daily_transactions.toLocaleString();
        }
    }

    createGrowthIndicator(growth) {
        const indicator = document.createElement('div');
        indicator.className = 'growth-indicator';
        indicator.style.cssText = `
            font-size: 0.8rem;
            margin-top: 5px;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 4px;
        `;

        const isPositive = growth >= 0;
        const icon = isPositive ? '▲' : '▼';
        const color = isPositive ? '#4CAF50' : '#f44336';
        
        indicator.innerHTML = `
            <span style="color: ${color};">
                ${icon} ${Math.abs(growth).toFixed(1)}%
            </span>
            <span style="color: #666; font-size: 0.7rem;">vs yesterday</span>
        `;

        return indicator;
    }

    renderCharts(data) {
        this.renderSalesChart(data.top_products);
        this.renderTrendsChart(data.hourly_data);
    }

    renderSalesChart(topProducts) {
        const ctx = document.getElementById('salesChart');
        if (!ctx) return;

        // Clear existing chart
        if (this.charts.salesChart) {
            this.charts.salesChart.destroy();
        }

        // Prepare data
        const labels = topProducts.slice(0, 5).map(p => p.name);
        const data = topProducts.slice(0, 5).map(p => p.revenue);
        const colors = [
            '#FF6384', '#36A2EB', '#FFCE56', '#4BC0C0', '#9966FF'
        ];

        // Create new canvas element
        ctx.innerHTML = '<canvas id="salesChartCanvas"></canvas>';
        const canvas = document.getElementById('salesChartCanvas');

        this.charts.salesChart = new Chart(canvas, {
            type: 'doughnut',
            data: {
                labels: labels,
                datasets: [{
                    data: data,
                    backgroundColor: colors,
                    borderWidth: 2,
                    borderColor: '#fff'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                plugins: {
                    legend: {
                        position: 'bottom',
                        labels: {
                            padding: 15,
                            usePointStyle: true
                        }
                    },
                    tooltip: {
                        callbacks: {
                            label: function(context) {
                                const value = context.parsed;
                                const total = context.dataset.data.reduce((a, b) => a + b, 0);
                                const percentage = ((value / total) * 100).toFixed(1);
                                return `${context.label}: ₱${value.toLocaleString()} (${percentage}%)`;
                            }
                        }
                    }
                }
            }
        });
    }

    renderTrendsChart(hourlyData) {
        const ctx = document.getElementById('trendsChart');
        if (!ctx) return;

        // Clear existing chart
        if (this.charts.trendsChart) {
            this.charts.trendsChart.destroy();
        }

        // Prepare data
        const labels = Array.from({length: 24}, (_, i) => `${i}:00`);
        const salesData = hourlyData.map(h => h.sales);
        const transactionData = hourlyData.map(h => h.transactions);

        // Create new canvas element
        ctx.innerHTML = '<canvas id="trendsChartCanvas"></canvas>';
        const canvas = document.getElementById('trendsChartCanvas');

        this.charts.trendsChart = new Chart(canvas, {
            type: 'line',
            data: {
                labels: labels,
                datasets: [{
                    label: 'Sales (₱)',
                    data: salesData,
                    borderColor: '#36A2EB',
                    backgroundColor: 'rgba(54, 162, 235, 0.1)',
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y'
                }, {
                    label: 'Transactions',
                    data: transactionData,
                    borderColor: '#FF6384',
                    backgroundColor: 'rgba(255, 99, 132, 0.1)',
                    fill: true,
                    tension: 0.4,
                    yAxisID: 'y1'
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                interaction: {
                    mode: 'index',
                    intersect: false,
                },
                scales: {
                    x: {
                        display: true,
                        title: {
                            display: true,
                            text: 'Hour of Day'
                        }
                    },
                    y: {
                        type: 'linear',
                        display: true,
                        position: 'left',
                        title: {
                            display: true,
                            text: 'Sales (₱)'
                        }
                    },
                    y1: {
                        type: 'linear',
                        display: true,
                        position: 'right',
                        title: {
                            display: true,
                            text: 'Transactions'
                        },
                        grid: {
                            drawOnChartArea: false,
                        },
                    }
                },
                plugins: {
                    tooltip: {
                        callbacks: {
                            afterLabel: function(context) {
                                if (context.datasetIndex === 0) {
                                    return `₱${context.parsed.y.toLocaleString()}`;
                                }
                                return `${context.parsed.y} transactions`;
                            }
                        }
                    }
                }
            }
        });
    }

    displayTopProducts(products) {
        const container = document.getElementById('topProductsContent');
        if (!container) return;

        if (products.length === 0) {
            container.innerHTML = `
                <div class="no-data">
                    <i class="fas fa-boxes"></i>
                    <p>No product sales data available for ${this.formatDate(this.currentDate)}</p>
                </div>
            `;
            return;
        }

        container.innerHTML = `
            <table class="products-table">
                <thead>
                    <tr>
                        <th>Product Name</th>
                        <th>Quantity Sold</th>
                        <th>Revenue</th>
                        <th>Transactions</th>
                        <th>Avg. per Transaction</th>
                    </tr>
                </thead>
                <tbody>
                    ${products.map((product, index) => `
                        <tr>
                            <td>
                                <div class="product-name">
                                    <span class="rank">#${index + 1}</span>
                                    ${this.escapeHtml(product.name)}
                                </div>
                            </td>
                            <td>
                                <span class="product-quantity">${product.quantity}</span>
                            </td>
                            <td>
                                <span class="product-revenue">₱${product.revenue.toLocaleString('en-US', {minimumFractionDigits: 2})}</span>
                            </td>
                            <td>${product.transactions}</td>
                            <td>₱${(product.revenue / product.transactions).toLocaleString('en-US', {minimumFractionDigits: 2})}</td>
                        </tr>
                    `).join('')}
                </tbody>
            </table>
        `;
    }

    formatDate(dateString) {
        const date = new Date(dateString);
        return date.toLocaleDateString('en-US', {
            weekday: 'long',
            year: 'numeric',
            month: 'long',
            day: 'numeric'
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

        // Show skeleton loading
        this.showSkeletonCards();
    }

    hideLoading() {
        const loadingOverlay = document.getElementById('loadingOverlay');
        if (loadingOverlay) {
            loadingOverlay.style.display = 'none';
        }
    }

    showSkeletonCards() {
        const statsGrid = document.getElementById('statsGrid');
        if (statsGrid) {
            statsGrid.innerHTML = Array.from({length: 4}, () => `
                <div class="skeleton-card">
                    <div style="height: 60px; background: #ddd; border-radius: 50%; width: 60px; margin: 0 auto 15px;"></div>
                    <div style="height: 30px; background: #ddd; border-radius: 4px; margin-bottom: 10px;"></div>
                    <div style="height: 20px; background: #ddd; border-radius: 4px; width: 70%; margin: 0 auto;"></div>
                </div>
            `).join('');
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
}

// Initialize the module when DOM is loaded
document.addEventListener('DOMContentLoaded', () => {
    window.reportModule = new ReportModule();
});

// Global functions for button clicks
function generateReport() {
    if (window.reportModule) {
        window.reportModule.generateReport();
    }
}