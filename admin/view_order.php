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

// Get order ID from URL
$order_id = $_GET['id'] ?? 0;

// Fetch order details
$stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: orders.php');
    exit;
}

// Status labels
$status_labels = [
    'pending_payment' => 'Pending Payment',
    'processing' => 'Processing',
    'completed' => 'Completed',
    'cancelled' => 'Cancelled'
];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>View Order - Admin RakanashiStudio</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-eye"></i> View Order</h1>
            <div class="header-actions">
                <a href="orders.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
                <a href="update_order.php?id=<?php echo $order['id']; ?>" class="btn btn-primary">
                    <i class="fas fa-edit"></i> Edit Order
                </a>
            </div>
        </div>
        
        <div class="content-grid">
            <!-- Order Details -->
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-info-circle"></i> Informasi Order</h3>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Order ID:</label>
                            <span><?php echo $order['order_id']; ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Status:</label>
                            <span class="status-badge status-<?php echo $order['status']; ?>">
                                <?php echo $status_labels[$order['status']]; ?>
                            </span>
                        </div>
                        <div class="detail-item">
                            <label>Paket:</label>
                            <span><?php echo $order['plan_name']; ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Harga:</label>
                            <span class="price">Rp <?php echo number_format($order['price'], 0, ',', '.'); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Tanggal Order:</label>
                            <span><?php echo date('d F Y H:i', strtotime($order['created_at'])); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Terakhir Diupdate:</label>
                            <span><?php echo date('d F Y H:i', strtotime($order['updated_at'])); ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Customer Information -->
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-user"></i> Informasi Customer</h3>
                </div>
                <div class="card-body">
                    <div class="detail-grid">
                        <div class="detail-item">
                            <label>Nama Lengkap:</label>
                            <span><?php echo htmlspecialchars($order['customer_name']); ?></span>
                        </div>
                        <div class="detail-item">
                            <label>WhatsApp:</label>
                            <span>
                                <a href="https://wa.me/<?php echo $order['whatsapp_number']; ?>" target="_blank" class="whatsapp-link">
                                    <i class="fab fa-whatsapp"></i> <?php echo $order['whatsapp_number']; ?>
                                </a>
                            </span>
                        </div>
                        <div class="detail-item">
                            <label>Email:</label>
                            <span><?php echo $order['email'] ?: '-'; ?></span>
                        </div>
                        <div class="detail-item">
                            <label>Jenis Bisnis:</label>
                            <span><?php echo $order['business_type'] ?: '-'; ?></span>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Additional Information -->
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-file-alt"></i> Informasi Tambahan</h3>
                </div>
                <div class="card-body">
                    <div class="detail-item full-width">
                        <label>Metode Pembayaran:</label>
                        <span><?php echo $order['payment_method']; ?></span>
                    </div>
                    <div class="detail-item full-width">
                        <label>Kebutuhan Khusus:</label>
                        <div class="requirements-box">
                            <?php echo $order['special_requirements'] ? nl2br(htmlspecialchars($order['special_requirements'])) : 'Tidak ada kebutuhan khusus'; ?>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <div class="content-card">
                <div class="card-header">
                    <h3><i class="fas fa-bolt"></i> Quick Actions</h3>
                </div>
                <div class="card-body">
                    <div class="action-buttons-grid">
                        <a href="https://wa.me/<?php echo $order['whatsapp_number']; ?>?text=Halo%20<?php echo urlencode($order['customer_name']); ?>%2C%20terima%20kasih%20telah%20order%20di%20RakanashiStudio.%20Order%20ID%3A%20<?php echo $order['order_id']; ?>" 
                           target="_blank" class="btn btn-whatsapp">
                            <i class="fab fa-whatsapp"></i> Chat via WhatsApp
                        </a>
                        
                        <?php if ($order['status'] === 'pending_payment'): ?>
                            <a href="update_order.php?action=update_status&id=<?php echo $order['id']; ?>&status=processing" 
                               class="btn btn-primary">
                                <i class="fas fa-cog"></i> Set Processing
                            </a>
                        <?php endif; ?>
                        
                        <?php if ($order['status'] === 'processing'): ?>
                            <a href="update_order.php?action=update_status&id=<?php echo $order['id']; ?>&status=completed" 
                               class="btn btn-success">
                                <i class="fas fa-check"></i> Set Completed
                            </a>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>