<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');

require_once '../config/database.php';

$database = new Database();
$db = $database->getConnection();

$last_order_id = $_GET['last_id'] ?? 0;

try {
    // Check for new orders
    $stmt = $db->prepare("
        SELECT o.*, 
               (SELECT COUNT(*) FROM orders WHERE DATE(created_at) = CURDATE()) as total_today
        FROM orders o 
        WHERE o.id > ? 
        ORDER BY o.created_at DESC 
        LIMIT 1
    ");
    $stmt->execute([$last_order_id]);
    $new_order = $stmt->fetch();
    
    $response = [
        'success' => true,
        'new_orders' => $new_order ? 1 : 0,
        'last_order' => $new_order ? [
            'customer_name' => $new_order['customer_name'],
            'plan_name' => $new_order['plan_name'],
            'price' => (float)$new_order['price']
        ] : null,
        'last_order_id' => $new_order ? $new_order['id'] : $last_order_id,
        'total_today' => $new_order ? $new_order['total_today'] : 0
    ];
    
    // Get real-time stats
    $stats_stmt = $db->query("
        SELECT 
            (SELECT COUNT(*) FROM orders) as total_orders,
            (SELECT COUNT(DISTINCT whatsapp_number) FROM orders WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)) as active_users,
            (SELECT ROUND((COUNT(*) / (SELECT COUNT(*) FROM orders WHERE status != 'cancelled')) * 100) 
             FROM orders WHERE status = 'completed') as success_rate
    ");
    $stats = $stats_stmt->fetch();
    
    $response['stats'] = [
        'total_orders' => (int)$stats['total_orders'],
        'active_users' => (int)$stats['active_users'],
        'success_rate' => (int)$stats['success_rate']
    ];
    
} catch (Exception $e) {
    $response = [
        'success' => false,
        'error' => 'Database error'
    ];
}

echo json_encode($response);
?>