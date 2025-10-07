<?php
require 'db.php';
header('Content-Type: application/json');

// Create tables if they don't exist
$conn->query("CREATE TABLE IF NOT EXISTS sales (
    id INT AUTO_INCREMENT PRIMARY KEY,
    customer_name VARCHAR(255) NOT NULL,
    product VARCHAR(255) NOT NULL,
    quantity INT NOT NULL,
    total DECIMAL(10,2) NOT NULL,
    sale_date DATE NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS products (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    quantity INT NOT NULL DEFAULT 0,
    category VARCHAR(100) DEFAULT 'General',
    supplier VARCHAR(255) DEFAULT '',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

$conn->query("CREATE TABLE IF NOT EXISTS customers (
    id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(255) NOT NULL,
    email VARCHAR(255),
    phone VARCHAR(20),
    address TEXT,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4");

try {
    $selected_date = isset($_GET['date']) ? $_GET['date'] : date('Y-m-d');
    
    // Validate date format
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $selected_date)) {
        throw new Exception('Invalid date format');
    }
    
    // Get daily sales data
    $salesQuery = "SELECT 
        COALESCE(SUM(total), 0) as daily_sales,
        COALESCE(COUNT(*), 0) as daily_transactions,
        COALESCE(SUM(quantity), 0) as daily_items_sold
        FROM sales 
        WHERE sale_date = ?";
    
    $stmt = $conn->prepare($salesQuery);
    $stmt->bind_param('s', $selected_date);
    $stmt->execute();
    $salesResult = $stmt->get_result()->fetch_assoc();
    
    // Get total customers
    $customersQuery = "SELECT COUNT(*) as total_customers FROM customers";
    $customersResult = $conn->query($customersQuery)->fetch_assoc();
    
    // Get total products
    $productsQuery = "SELECT COUNT(*) as total_products FROM products";
    $productsResult = $conn->query($productsQuery)->fetch_assoc();
    
    // Get top products for the selected date
    $topProductsQuery = "SELECT 
        product,
        SUM(quantity) as total_quantity,
        SUM(total) as total_revenue,
        COUNT(*) as transaction_count
        FROM sales 
        WHERE sale_date = ?
        GROUP BY product 
        ORDER BY total_revenue DESC 
        LIMIT 10";
    
    $topStmt = $conn->prepare($topProductsQuery);
    $topStmt->bind_param('s', $selected_date);
    $topStmt->execute();
    $topProductsResult = $topStmt->get_result();
    
    $topProducts = [];
    while ($row = $topProductsResult->fetch_assoc()) {
        $topProducts[] = [
            'name' => $row['product'],
            'quantity' => intval($row['total_quantity']),
            'revenue' => floatval($row['total_revenue']),
            'transactions' => intval($row['transaction_count'])
        ];
    }
    
    // Get hourly sales data for trends
    $hourlyQuery = "SELECT 
        HOUR(created_at) as hour,
        SUM(total) as hourly_sales,
        COUNT(*) as hourly_transactions
        FROM sales 
        WHERE sale_date = ?
        GROUP BY HOUR(created_at)
        ORDER BY hour";
    
    $hourlyStmt = $conn->prepare($hourlyQuery);
    $hourlyStmt->bind_param('s', $selected_date);
    $hourlyStmt->execute();
    $hourlyResult = $hourlyStmt->get_result();
    
    $hourlyData = [];
    for ($i = 0; $i < 24; $i++) {
        $hourlyData[$i] = ['sales' => 0, 'transactions' => 0];
    }
    
    while ($row = $hourlyResult->fetch_assoc()) {
        $hour = intval($row['hour']);
        $hourlyData[$hour] = [
            'sales' => floatval($row['hourly_sales']),
            'transactions' => intval($row['hourly_transactions'])
        ];
    }
    
    // Get weekly comparison data
    $weekStartDate = date('Y-m-d', strtotime($selected_date . ' -6 days'));
    $weeklyQuery = "SELECT 
        sale_date,
        SUM(total) as daily_sales,
        COUNT(*) as daily_transactions
        FROM sales 
        WHERE sale_date BETWEEN ? AND ?
        GROUP BY sale_date
        ORDER BY sale_date";
    
    $weeklyStmt = $conn->prepare($weeklyQuery);
    $weeklyStmt->bind_param('ss', $weekStartDate, $selected_date);
    $weeklyStmt->execute();
    $weeklyResult = $weeklyStmt->get_result();
    
    $weeklyData = [];
    while ($row = $weeklyResult->fetch_assoc()) {
        $weeklyData[] = [
            'date' => $row['sale_date'],
            'sales' => floatval($row['daily_sales']),
            'transactions' => intval($row['daily_transactions'])
        ];
    }
    
    // Calculate comparisons
    $yesterdayDate = date('Y-m-d', strtotime($selected_date . ' -1 day'));
    $yesterdayQuery = "SELECT COALESCE(SUM(total), 0) as yesterday_sales FROM sales WHERE sale_date = ?";
    $yesterdayStmt = $conn->prepare($yesterdayQuery);
    $yesterdayStmt->bind_param('s', $yesterdayDate);
    $yesterdayStmt->execute();
    $yesterdayResult = $yesterdayStmt->get_result()->fetch_assoc();
    
    $salesGrowth = 0;
    if ($yesterdayResult['yesterday_sales'] > 0) {
        $salesGrowth = (($salesResult['daily_sales'] - $yesterdayResult['yesterday_sales']) / $yesterdayResult['yesterday_sales']) * 100;
    }
    
    // Close prepared statements
    $stmt->close();
    $topStmt->close();
    $hourlyStmt->close();
    $weeklyStmt->close();
    $yesterdayStmt->close();
    
    // Prepare response
    $response = [
        'success' => true,
        'date' => $selected_date,
        'statistics' => [
            'daily_sales' => floatval($salesResult['daily_sales']),
            'daily_transactions' => intval($salesResult['daily_transactions']),
            'daily_items_sold' => intval($salesResult['daily_items_sold']),
            'total_customers' => intval($customersResult['total_customers']),
            'total_products' => intval($productsResult['total_products']),
            'sales_growth' => round($salesGrowth, 2),
            'yesterday_sales' => floatval($yesterdayResult['yesterday_sales'])
        ],
        'top_products' => $topProducts,
        'hourly_data' => array_values($hourlyData),
        'weekly_data' => $weeklyData,
        'charts' => [
            'sales_distribution' => $topProducts,
            'hourly_trends' => array_values($hourlyData)
        ]
    ];
    
    echo json_encode($response);
    
} catch (Exception $e) {
    echo json_encode([
        'success' => false,
        'error' => 'Failed to generate report: ' . $e->getMessage()
    ]);
}
