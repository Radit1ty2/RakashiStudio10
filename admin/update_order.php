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

// Handle actions
if (isset($_GET['action'])) {
    $action = $_GET['action'];
    $order_id = $_GET['id'] ?? 0;
    
    switch ($action) {
        case 'update_status':
            $new_status = $_GET['status'];
            $stmt = $db->prepare("UPDATE orders SET status = ?, updated_at = NOW() WHERE id = ?");
            $stmt->execute([$new_status, $order_id]);
            $_SESSION['success_message'] = 'Status order berhasil diupdate!';
            break;
            
        case 'delete':
            $stmt = $db->prepare("DELETE FROM orders WHERE id = ?");
            $stmt->execute([$order_id]);
            $_SESSION['success_message'] = 'Order berhasil dihapus!';
            break;
    }
    
    header('Location: orders.php');
    exit;
}

// Handle form submission for editing order
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $order_id = $_POST['order_id'];
    $customer_name = $_POST['customer_name'];
    $whatsapp_number = $_POST['whatsapp_number'];
    $email = $_POST['email'];
    $business_type = $_POST['business_type'];
    $special_requirements = $_POST['special_requirements'];
    $payment_method = $_POST['payment_method'];
    $status = $_POST['status'];
    
    $stmt = $db->prepare("UPDATE orders SET customer_name = ?, whatsapp_number = ?, email = ?, business_type = ?, special_requirements = ?, payment_method = ?, status = ?, updated_at = NOW() WHERE id = ?");
    $stmt->execute([$customer_name, $whatsapp_number, $email, $business_type, $special_requirements, $payment_method, $status, $order_id]);
    
    $_SESSION['success_message'] = 'Order berhasil diupdate!';
    header('Location: view_order.php?id=' . $order_id);
    exit;
}

// Get order details for editing
$order_id = $_GET['id'] ?? 0;
$stmt = $db->prepare("SELECT * FROM orders WHERE id = ?");
$stmt->execute([$order_id]);
$order = $stmt->fetch(PDO::FETCH_ASSOC);

if (!$order) {
    header('Location: orders.php');
    exit;
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Edit Order - Admin RakanashiStudio</title>
    <link rel="stylesheet" href="assets/css/admin.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-edit"></i> Edit Order</h1>
            <div class="header-actions">
                <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Kembali
                </a>
            </div>
        </div>
        
        <div class="content-card">
            <div class="card-body">
                <form method="POST" class="edit-form">
                    <input type="hidden" name="order_id" value="<?php echo $order['id']; ?>">
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="order_id_display">Order ID</label>
                            <input type="text" id="order_id_display" value="<?php echo $order['order_id']; ?>" disabled>
                            <small>Order ID tidak dapat diubah</small>
                        </div>
                        
                        <div class="form-group">
                            <label for="plan_name">Paket</label>
                            <input type="text" id="plan_name" value="<?php echo $order['plan_name']; ?>" disabled>
                        </div>
                        
                        <div class="form-group">
                            <label for="price">Harga</label>
                            <input type="text" id="price" value="Rp <?php echo number_format($order['price'], 0, ',', '.'); ?>" disabled>
                        </div>
                        
                        <div class="form-group">
                            <label for="status">Status *</label>
                            <select id="status" name="status" required>
                                <option value="pending_payment" <?php echo $order['status'] === 'pending_payment' ? 'selected' : ''; ?>>Pending Payment</option>
                                <option value="processing" <?php echo $order['status'] === 'processing' ? 'selected' : ''; ?>>Processing</option>
                                <option value="completed" <?php echo $order['status'] === 'completed' ? 'selected' : ''; ?>>Completed</option>
                                <option value="cancelled" <?php echo $order['status'] === 'cancelled' ? 'selected' : ''; ?>>Cancelled</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="customer_name">Nama Customer *</label>
                            <input type="text" id="customer_name" name="customer_name" value="<?php echo htmlspecialchars($order['customer_name']); ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="whatsapp_number">Nomor WhatsApp *</label>
                            <input type="text" id="whatsapp_number" name="whatsapp_number" value="<?php echo $order['whatsapp_number']; ?>" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" value="<?php echo $order['email']; ?>">
                        </div>
                        
                        <div class="form-group">
                            <label for="business_type">Jenis Bisnis</label>
                            <select id="business_type" name="business_type">
                                <option value="">Pilih jenis bisnis</option>
                                <option value="personal" <?php echo $order['business_type'] === 'personal' ? 'selected' : ''; ?>>Personal Use</option>
                                <option value="toko_online" <?php echo $order['business_type'] === 'toko_online' ? 'selected' : ''; ?>>Toko Online</option>
                                <option value="jasa" <?php echo $order['business_type'] === 'jasa' ? 'selected' : ''; ?>>Jasa</option>
                                <option value="restaurant" <?php echo $order['business_type'] === 'restaurant' ? 'selected' : ''; ?>>Restaurant/Cafe</option>
                                <option value="other" <?php echo $order['business_type'] === 'other' ? 'selected' : ''; ?>>Lainnya</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label for="payment_method">Metode Pembayaran *</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Pilih metode pembayaran</option>
                            <option value="transfer" <?php echo $order['payment_method'] === 'transfer' ? 'selected' : ''; ?>>Transfer Bank</option>
                            <option value="qris" <?php echo $order['payment_method'] === 'qris' ? 'selected' : ''; ?>>QRIS</option>
                            <option value="dana" <?php echo $order['payment_method'] === 'dana' ? 'selected' : ''; ?>>DANA</option>
                            <option value="ovo" <?php echo $order['payment_method'] === 'ovo' ? 'selected' : ''; ?>>OVO</option>
                            <option value="gopay" <?php echo $order['payment_method'] === 'gopay' ? 'selected' : ''; ?>>GoPay</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label for="special_requirements">Kebutuhan Khusus</label>
                        <textarea id="special_requirements" name="special_requirements" rows="4"><?php echo htmlspecialchars($order['special_requirements']); ?></textarea>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Update Order
                        </button>
                        <a href="view_order.php?id=<?php echo $order['id']; ?>" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Batal
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
</body>
</html>