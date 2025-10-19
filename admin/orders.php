<?php
session_start();
include '../config/database.php';

// Check if admin is logged in
if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle status filter
$status_filter = $_GET['status'] ?? 'all';
$where_clause = '';
if ($status_filter !== 'all') {
    $where_clause = "WHERE status = '$status_filter'";
}

// Get orders
$orders = $db->query("SELECT * FROM orders $where_clause ORDER BY created_at DESC")->fetchAll(PDO::FETCH_ASSOC);

// Status counts for filter
$status_counts = $db->query("SELECT status, COUNT(*) as count FROM orders GROUP BY status")->fetchAll(PDO::FETCH_ASSOC);
$total_count = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Orders - Admin RakanashiStudio</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-shopping-cart"></i> Manage Orders</h1>
            <div class="header-actions">
                <div class="filter-group">
                    <label>Filter Status:</label>
                    <select id="statusFilter" onchange="filterOrders()">
                        <option value="all" <?php echo $status_filter === 'all' ? 'selected' : ''; ?>>All (<?php echo $total_count; ?>)</option>
                        <?php foreach ($status_counts as $status): ?>
                            <option value="<?php echo $status['status']; ?>" <?php echo $status_filter === $status['status'] ? 'selected' : ''; ?>>
                                <?php 
                                $status_labels = [
                                    'pending_payment' => 'Pending Payment',
                                    'processing' => 'Processing',
                                    'completed' => 'Completed',
                                    'cancelled' => 'Cancelled'
                                ];
                                echo $status_labels[$status['status']] . ' (' . $status['count'] . ')';
                                ?>
                            </option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
        </div>
        
        <div class="content-card">
            <div class="card-body">
                <?php if (count($orders) > 0): ?>
                    <div class="table-responsive">
                        <table class="data-table">
                            <thead>
                                <tr>
                                    <th>Order ID</th>
                                    <th>Customer</th>
                                    <th>WhatsApp</th>
                                    <th>Paket</th>
                                    <th>Harga</th>
                                    <th>Status</th>
                                    <th>Tanggal</th>
                                    <th>Aksi</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($orders as $order): ?>
                                    <tr>
                                        <td><strong><?php echo $order['order_id']; ?></strong></td>
                                        <td>
                                            <div class="customer-info">
                                                <strong><?php echo htmlspecialchars($order['customer_name']); ?></strong>
                                                <small><?php echo $order['email']; ?></small>
                                            </div>
                                        </td>
                                        <td>
                                            <a href="https://wa.me/<?php echo $order['whatsapp_number']; ?>" target="_blank" class="whatsapp-link">
                                                <i class="fab fa-whatsapp"></i> <?php echo $order['whatsapp_number']; ?>
                                            </a>
                                        </td>
                                        <td><?php echo $order['plan_name']; ?></td>
                                        <td>Rp <?php echo number_format($order['price'], 0, ',', '.'); ?></td>
                                        <td>
                                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                                <?php 
                                                $status_labels = [
                                                    'pending_payment' => 'Pending Payment',
                                                    'processing' => 'Processing',
                                                    'completed' => 'Completed',
                                                    'cancelled' => 'Cancelled'
                                                ];
                                                echo $status_labels[$order['status']];
                                                ?>
                                            </span>
                                        </td>
                                        <td><?php echo date('d M Y', strtotime($order['created_at'])); ?></td>
                                        <td>
                                            <div class="action-buttons">
                                                <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn-action btn-view" title="View">
                                                    <i class="fas fa-eye"></i>
                                                </a>
                                                <a href="update_order.php?id=<?php echo $order['id']; ?>" class="btn-action btn-edit" title="Edit">
                                                    <i class="fas fa-edit"></i>
                                                </a>
                                                <button onclick="deleteOrder(<?php echo $order['id']; ?>)" class="btn-action btn-delete" title="Delete">
                                                    <i class="fas fa-trash"></i>
                                                </button>
                                            </div>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            </tbody>
                        </table>
                    </div>
                <?php else: ?>
                    <div class="no-data">
                        <i class="fas fa-shopping-cart fa-3x"></i>
                        <h3>Belum ada order</h3>
                        <p>Tidak ada order yang ditemukan dengan filter saat ini.</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    <script src="assets/js/admin.js"></script>
    <script>
    function filterOrders() {
        const status = document.getElementById('statusFilter').value;
        window.location.href = 'orders.php?status=' + status;
    }
    
    function deleteOrder(orderId) {
        if (confirm('Apakah Anda yakin ingin menghapus order ini?')) {
            window.location.href = 'update_order.php?action=delete&id=' + orderId;
        }
    }
    </script>
</body>
</html>