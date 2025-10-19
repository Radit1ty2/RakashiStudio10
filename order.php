<?php
session_start();

// Plan details
$plans = [
    'free' => [
        'name' => 'Basic WhatsApp Bot',
        'price' => 0,
        'period' => 'selamanya',
        'features' => [
            'Auto Reply Message',
            'Basic Welcome Message',
            '5 Custom Commands',
            'Simple Media Support'
        ]
    ],
    'business' => [
        'name' => 'Business Bot',
        'price' => 10000,
        'period' => 'bulan',
        'features' => [
            'All Free Features',
            'Unlimited Auto Reply',
            '20+ Custom Commands',
            'Media & Document Support',
            'Broadcast to 100 Contacts',
            'Basic Database'
        ]
    ],
    'enterprise' => [
        'name' => 'Enterprise Bot',
        'price' => 20000,
        'period' => 'bulan',
        'features' => [
            'All Business Features',
            'Unlimited Broadcast',
            '50+ Custom Commands',
            'Advanced Media Handling',
            'Full Database Integration',
            'API & Webhook Integration'
        ]
    ]
];

// Get selected plan from URL
$selected_plan = $_GET['plan'] ?? 'free';
$plan = $plans[$selected_plan] ?? $plans['free'];
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Order Bot - RakanashiStudio</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <div class="background">
        <div class="gradient-bg"></div>
        <div class="floating-shapes">
            <div class="shape"></div>
            <div class="shape"></div>
        </div>
    </div>

    <div class="container">
        <header style="padding: 40px 0 20px;">
            <h1 class="logo">RakanashiStudio</h1>
            <p class="tagline">Order WhatsApp Bot</p>
        </header>

        <div class="order-container">
            <div class="order-summary">
                <h2>Order Summary</h2>
                <div class="selected-plan">
                    <h3><?php echo $plan['name']; ?></h3>
                    <div class="price">
                        Rp <?php echo number_format($plan['price'], 0, ',', '.'); ?>
                        <span class="period">/<?php echo $plan['period']; ?></span>
                    </div>
                    <ul class="features">
                        <?php foreach($plan['features'] as $feature): ?>
                            <li>✓ <?php echo $feature; ?></li>
                        <?php endforeach; ?>
                    </ul>
                </div>
            </div>

            <div class="order-form-container">
                <h2>Customer Information</h2>
                <form action="process_order.php" method="POST" class="order-form">
                    <input type="hidden" name="plan" value="<?php echo $selected_plan; ?>">
                    <input type="hidden" name="plan_name" value="<?php echo $plan['name']; ?>">
                    <input type="hidden" name="price" value="<?php echo $plan['price']; ?>">
                    
                    <div class="form-group">
                        <label for="customer_name">Nama Lengkap *</label>
                        <input type="text" id="customer_name" name="customer_name" required>
                    </div>

                    <div class="form-group">
                        <label for="whatsapp_number">Nomor WhatsApp *</label>
                        <input type="tel" id="whatsapp_number" name="whatsapp_number" required placeholder="contoh: 628123456789">
                    </div>

                    <div class="form-group">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email">
                    </div>

                    <div class="form-group">
                        <label for="business_type">Jenis Bisnis</label>
                        <select id="business_type" name="business_type">
                            <option value="">Pilih jenis bisnis</option>
                            <option value="personal">Personal Use</option>
                            <option value="toko_online">Toko Online</option>
                            <option value="jasa">Jasa</option>
                            <option value="restaurant">Restaurant/Cafe</option>
                            <option value="other">Lainnya</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="special_requirements">Kebutuhan Khusus</label>
                        <textarea id="special_requirements" name="special_requirements" placeholder="Jelaskan kebutuhan khusus untuk bot Anda..."></textarea>
                    </div>

                    <div class="form-group">
                        <label for="payment_method">Metode Pembayaran *</label>
                        <select id="payment_method" name="payment_method" required>
                            <option value="">Pilih metode pembayaran</option>
                            <option value="transfer">Transfer Bank</option>
                            <option value="qris">QRIS</option>
                            <option value="dana">DANA</option>
                            <option value="ovo">OVO</option>
                            <option value="gopay">GoPay</option>
                        </select>
                    </div>

                    <div class="form-group checkbox-group">
                        <input type="checkbox" id="agree_terms" name="agree_terms" required>
                        <label for="agree_terms">Saya setuju dengan <a href="#" class="terms-link">Syarat dan Ketentuan</a></label>
                    </div>

                    <button type="submit" class="btn btn-primary btn-order-submit">
                        <i class="fas fa-shopping-cart"></i> 
                        <?php echo $plan['price'] > 0 ? 'Order Sekarang - Rp ' . number_format($plan['price'], 0, ',', '.') : 'Dapatkan Bot Gratis'; ?>
                    </button>
                </form>
            </div>
        </div>

        <div class="back-home">
            <a href="index.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Kembali ke Home
            </a>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>