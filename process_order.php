<?php
session_start();
require_once 'config/database.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $database = new Database();
    $db = $database->getConnection();
    
    if (!$db) {
        $_SESSION['order_error'] = "Database connection failed. Please try again.";
        header('Location: order.php?plan=' . $_POST['plan']);
        exit;
    }

    try {
        // Get form data
        $plan = $_POST['plan'] ?? '';
        $plan_name = $_POST['plan_name'] ?? '';
        $price = $_POST['price'] ?? 0;
        $customer_name = $_POST['customer_name'] ?? '';
        $whatsapp_number = $_POST['whatsapp_number'] ?? '';
        $email = $_POST['email'] ?? '';
        $business_type = $_POST['business_type'] ?? '';
        $special_requirements = $_POST['special_requirements'] ?? '';
        $payment_method = $_POST['payment_method'] ?? '';
        
        // Validasi data
        if (empty($customer_name) || empty($whatsapp_number) || empty($payment_method)) {
            throw new Exception("Please fill all required fields.");
        }

        // Format WhatsApp number
        $whatsapp_number = preg_replace('/[^0-9]/', '', $whatsapp_number);
        if (strlen($whatsapp_number) < 10) {
            throw new Exception("Invalid WhatsApp number.");
        }

        // Generate order ID
        $order_id = 'RS' . date('Ymd') . str_pad(mt_rand(1, 9999), 4, '0', STR_PAD_LEFT);
        
        // Status
        $status = ($price > 0) ? 'pending_payment' : 'processing';
        
        // Insert order into database
        $stmt = $db->prepare("INSERT INTO orders (order_id, plan, plan_name, price, customer_name, whatsapp_number, email, business_type, special_requirements, payment_method, status) 
                             VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)");
        
        $stmt->execute([
            $order_id, 
            $plan, 
            $plan_name, 
            $price, 
            $customer_name, 
            $whatsapp_number, 
            $email, 
            $business_type, 
            $special_requirements, 
            $payment_method, 
            $status
        ]);
        
        // Get the inserted order ID
        $order_insert_id = $db->lastInsertId();
        
        // Log the order creation
        $log_stmt = $db->prepare("INSERT INTO system_logs (action, description, ip_address, user_agent) VALUES (?, ?, ?, ?)");
        $log_stmt->execute([
            'order_created',
            "New order created: $order_id - $customer_name - $plan_name",
            $_SERVER['REMOTE_ADDR'],
            $_SERVER['HTTP_USER_AGENT']
        ]);
        
        // Store in session for success page
        $_SESSION['order_success'] = true;
        $_SESSION['order_id'] = $order_id;
        $_SESSION['customer_name'] = $customer_name;
        $_SESSION['plan_name'] = $plan_name;
        $_SESSION['price'] = $price;
        $_SESSION['whatsapp_number'] = $whatsapp_number;
        
        header('Location: order_success.php');
        exit;
        
    } catch(Exception $e) {
        error_log("Order processing error: " . $e->getMessage());
        $_SESSION['order_error'] = "Terjadi kesalahan: " . $e->getMessage();
        header('Location: order.php?plan=' . ($_POST['plan'] ?? 'free'));
        exit;
    }
} else {
    header('Location: order.php');
    exit;
}
?>