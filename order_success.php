<?php
session_start();

if (!isset($_SESSION['order_success'])) {
    header('Location: order.php');
    exit;
}

$order_id = $_SESSION['order_id'];
$customer_name = $_SESSION['customer_name'];
$plan_name = $_SESSION['plan_name'];
$price = $_SESSION['price'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Success - RakanashiStudio</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="background">
        <div class="gradient-bg"></div>
    </div>

    <div class="container">
        <div class="success-container">
            <div class="success-icon">
                <i class="fas fa-check-circle"></i>
            </div>
            
            <h1>Order Berhasil!</h1>
            <p class="success-message">Terima kasih <strong><?php echo htmlspecialchars($customer_name); ?></strong> telah memesan bot WhatsApp dari RakanashiStudio.</p>
            
            <div class="order-details">
                <h2>Detail Order</h2>
                <div class="detail-item">
                    <span class="label">Order ID:</span>
                    <span class="value"><?php echo $order_id; ?></span>
                </div>
                <div class="detail-item">
                    <span class="label">Paket:</span>
                    <span class="value"><?php echo htmlspecialchars($plan_name); ?></span>
                </div>
                <div class="detail-item">
                    <span class="label">Total:</span>
                    <span class="value">Rp <?php echo number_format($price, 0, ',', '.'); ?></span>
                </div>
            </div>

            <?php if ($price > 0): ?>
            <div class="payment-instructions">
                <h3>Instruksi Pembayaran</h3>
                <p>Silakan transfer ke salah satu rekening berikut:</p>
                <div class="bank-accounts">
                    <div class="bank-account">
                        <strong>BCA</strong>: 123-456-7890 (Rakanashi Studio)
                    </div>
                    <div class="bank-account">
                        <strong>Mandiri</strong>: 098-765-4321 (Rakanashi Studio)
                    </div>
                </div>
                <p class="note">Setelah transfer, konfirmasi via WhatsApp dengan mengirimkan bukti transfer.</p>
            </div>
            <?php else: ?>
            <div class="free-instructions">
                <h3>Instruksi Selanjutnya</h3>
                <p>Tim kami akan menghubungi Anda via WhatsApp dalam 1-2 jam kerja untuk setup bot gratis.</p>
            </div>
            <?php endif; ?>

            <div class="whatsapp-contact">
                <a href="https://wa.me/6281234567890?text=Halo! Saya sudah order bot dengan ID: <?php echo $order_id; ?>" 
                   class="btn btn-whatsapp" target="_blank">
                    <i class="fab fa-whatsapp"></i> Hubungi via WhatsApp
                </a>
            </div>

            <div class="action-buttons">
                <a href="index.php" class="btn btn-secondary">Kembali ke Home</a>
                <a href="order.php" class="btn btn-primary">Order Lagi</a>
            </div>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>

<?php
// Clear session data
unset($_SESSION['order_success']);
unset($_SESSION['order_id']);
unset($_SESSION['customer_name']);
unset($_SESSION['plan_name']);
unset($_SESSION['price']);
?>