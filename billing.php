<?php
header('Content-Type: application/json');
require 'db.php';

if ($_SERVER["REQUEST_METHOD"] === "POST") {
    try {
        // Get customer information
        $customer_name = $_POST['customerName'] ?? '';
        $customer_email = $_POST['customerEmail'] ?? '';
        $customer_phone = $_POST['customerPhone'] ?? '';
        $customer_address = $_POST['customerAddress'] ?? '';
        
        // Get cart data and totals
        $cart_data = $_POST['cart'] ?? '';
        $subtotal = $_POST['subtotal'] ?? 0;
        $tax = $_POST['tax'] ?? 0;
        $delivery_fee = $_POST['deliveryFee'] ?? 0;
        $total = $_POST['total'] ?? 0;
        
        // Validate required fields
        if (empty($customer_name) || empty($customer_email) || empty($customer_phone) || empty($customer_address)) {
            echo json_encode(['success' => false, 'error' => 'All customer information is required']);
            exit;
        }
        
        if (empty($cart_data)) {
            echo json_encode(['success' => false, 'error' => 'Cart data is missing']);
            exit;
        }
        
        $cart = json_decode($cart_data, true);
        if (empty($cart)) {
            echo json_encode(['success' => false, 'error' => 'Cart is empty']);
            exit;
        }
        
        // Start transaction
        $conn->autocommit(false);
        
        // Handle customer data
        $customer_id = null;
        
        // Check if customer already exists
        $check_customer = $conn->prepare("SELECT id FROM customers WHERE email = ?");
        $check_customer->bind_param("s", $customer_email);
        $check_customer->execute();
        $result = $check_customer->get_result();
        
        if ($result->num_rows > 0) {
            // Update existing customer
            $customer_row = $result->fetch_assoc();
            $customer_id = $customer_row['id'];
            
            $update_customer = $conn->prepare("UPDATE customers SET name = ?, phone = ?, address = ?, updated_at = NOW() WHERE id = ?");
            $update_customer->bind_param("sssi", $customer_name, $customer_phone, $customer_address, $customer_id);
            $update_customer->execute();
            $update_customer->close();
        } else {
            // Insert new customer
            $insert_customer = $conn->prepare("INSERT INTO customers (name, email, phone, address, created_at) VALUES (?, ?, ?, ?, NOW())");
            $insert_customer->bind_param("ssss", $customer_name, $customer_email, $customer_phone, $customer_address);
            $insert_customer->execute();
            $customer_id = $conn->insert_id;
            $insert_customer->close();
        }
        $check_customer->close();
        
        // Create a master order record
        $order_id = 'ORD-' . date('Ymd') . '-' . str_pad($customer_id, 4, '0', STR_PAD_LEFT) . '-' . time();
        
        // Process each item in the cart
        foreach ($cart as $item) {
            $product_name = $item['name'];
            $quantity = $item['quantity'];
            $unit_price = $item['price'];
            $item_total = $unit_price * $quantity;
            
            // Check product stock
            $stock_check = $conn->prepare("SELECT id, quantity FROM products WHERE name = ?");
            $stock_check->bind_param("s", $product_name);
            $stock_check->execute();
            $stock_result = $stock_check->get_result();
            
            if ($stock_result->num_rows === 0) {
                throw new Exception("Product not found: " . $product_name);
            }
            
            $product_data = $stock_result->fetch_assoc();
            $product_id = $product_data['id'];
            $available_stock = $product_data['quantity'];
            
            if ($quantity > $available_stock) {
                throw new Exception("Insufficient stock for " . $product_name . ". Available: " . $available_stock . ", Requested: " . $quantity);
            }
            
            // Update product stock
            $new_stock = $available_stock - $quantity;
            $update_stock = $conn->prepare("UPDATE products SET quantity = ? WHERE id = ?");
            $update_stock->bind_param("ii", $new_stock, $product_id);
            $update_stock->execute();
            $update_stock->close();
            
            // Log stock transaction
            $log_stock = $conn->prepare("INSERT INTO stock_transactions (product_id, product_name, action, quantity_change, old_stock, new_stock, transaction_date, notes) VALUES (?, ?, 'SALE', ?, ?, ?, NOW(), ?)");
            $transaction_note = "Sale to customer: " . $customer_name . " (Order: " . $order_id . ")";
            $log_stock->bind_param("isiis", $product_id, $product_name, $quantity, $available_stock, $new_stock, $transaction_note);
            $log_stock->execute();
            $log_stock->close();
            
            // Insert sale record
            $insert_sale = $conn->prepare("INSERT INTO sales (customer_name, product, quantity, total, sale_date) VALUES (?, ?, ?, ?, NOW())");
            $insert_sale->bind_param("ssid", $customer_name, $product_name, $quantity, $item_total);
            $insert_sale->execute();
            $insert_sale->close();
            
            $stock_check->close();
        }
        
        // Create order summary record (if you have an orders table)
        // You might want to create an orders table to store order summaries
        /*
        $insert_order = $conn->prepare("INSERT INTO orders (order_id, customer_id, subtotal, tax, delivery_fee, total, created_at) VALUES (?, ?, ?, ?, ?, ?, NOW())");
        $insert_order->bind_param("sidddd", $order_id, $customer_id, $subtotal, $tax, $delivery_fee, $total);
        $insert_order->execute();
        $insert_order->close();
        */
        
        // Commit transaction
        $conn->commit();
        
        // Return success response
        echo json_encode([
            'success' => true,
            'order_id' => $order_id,
            'message' => 'Order placed successfully!',
            'customer_id' => $customer_id,
            'total' => $total
        ]);
        
    } catch (Exception $e) {
        // Rollback transaction on error
        $conn->rollback();
        
        echo json_encode([
            'success' => false,
            'error' => $e->getMessage()
        ]);
    }
    
    // Reset autocommit
    $conn->autocommit(true);
} else {
    echo json_encode(['success' => false, 'error' => 'Invalid request method']);
}

$conn->close();
?>
