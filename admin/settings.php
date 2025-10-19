<?php
session_start();
include '../config/database.php';

if (!isset($_SESSION['admin_logged_in']) || $_SESSION['admin_logged_in'] !== true) {
    header('Location: login.php');
    exit;
}

$database = new Database();
$db = $database->getConnection();

// Handle form submissions
$message = '';
$message_type = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['update_settings'])) {
        // Update general settings
        try {
            $stmt = $db->prepare("UPDATE settings SET setting_value = ?, updated_at = NOW() WHERE setting_key = ?");
            
            foreach ($_POST['settings'] as $key => $value) {
                $stmt->execute([$value, $key]);
            }
            
            $message = "Settings updated successfully!";
            $message_type = "success";
            
            // Log the action
            $log_stmt = $db->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
            $log_stmt->execute([1, 'settings_updated', 'General settings updated', $_SERVER['REMOTE_ADDR']]);
            
        } catch (Exception $e) {
            $message = "Error updating settings: " . $e->getMessage();
            $message_type = "error";
        }
    }
    
    if (isset($_POST['update_payment_methods'])) {
        // Update payment methods
        try {
            $stmt = $db->prepare("UPDATE payment_methods SET name = ?, account_number = ?, account_name = ?, instructions = ?, is_active = ? WHERE id = ?");
            
            foreach ($_POST['payment_methods'] as $id => $method) {
                $is_active = isset($_POST['payment_active'][$id]) ? 1 : 0;
                $stmt->execute([
                    $method['name'],
                    $method['account_number'],
                    $method['account_name'],
                    $method['instructions'],
                    $is_active,
                    $id
                ]);
            }
            
            $message = "Payment methods updated successfully!";
            $message_type = "success";
            
            // Log the action
            $log_stmt = $db->prepare("INSERT INTO system_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
            $log_stmt->execute([1, 'payment_methods_updated', 'Payment methods updated', $_SERVER['REMOTE_ADDR']]);
            
        } catch (Exception $e) {
            $message = "Error updating payment methods: " . $e->getMessage();
            $message_type = "error";
        }
    }
    
    if (isset($_POST['add_payment_method'])) {
        // Add new payment method
        try {
            $stmt = $db->prepare("INSERT INTO payment_methods (name, account_number, account_name, instructions, is_active) VALUES (?, ?, ?, ?, ?)");
            $stmt->execute([
                $_POST['new_method_name'],
                $_POST['new_account_number'],
                $_POST['new_account_name'],
                $_POST['new_instructions'],
                1
            ]);
            
            $message = "Payment method added successfully!";
            $message_type = "success";
            
        } catch (Exception $e) {
            $message = "Error adding payment method: " . $e->getMessage();
            $message_type = "error";
        }
    }
    
    if (isset($_POST['update_bot_plans'])) {
        // Update bot plans
        try {
            $stmt = $db->prepare("UPDATE bot_plans SET plan_name = ?, description = ?, price = ?, features = ?, is_active = ?, sort_order = ? WHERE id = ?");
            
            foreach ($_POST['bot_plans'] as $id => $plan) {
                $is_active = isset($_POST['plan_active'][$id]) ? 1 : 0;
                $features = json_encode(explode("\n", $plan['features']));
                $stmt->execute([
                    $plan['plan_name'],
                    $plan['description'],
                    $plan['price'],
                    $features,
                    $is_active,
                    $plan['sort_order'],
                    $id
                ]);
            }
            
            $message = "Bot plans updated successfully!";
            $message_type = "success";
            
        } catch (Exception $e) {
            $message = "Error updating bot plans: " . $e->getMessage();
            $message_type = "error";
        }
    }
}

// Get current settings
$settings = [];
$stmt = $db->query("SELECT setting_key, setting_value, setting_type, description FROM settings");
while ($row = $stmt->fetch()) {
    $settings[$row['setting_key']] = $row;
}

// Get payment methods
$payment_methods = $db->query("SELECT * FROM payment_methods ORDER BY id")->fetchAll();

// Get bot plans
$bot_plans = $db->query("SELECT * FROM bot_plans ORDER BY sort_order")->fetchAll();

// Format features for display
foreach ($bot_plans as &$plan) {
    $features = json_decode($plan['features'], true);
    $plan['features_display'] = is_array($features) ? implode("\n", $features) : $plan['features'];
}
unset($plan);
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Settings - Admin RakanashiStudio</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        <?php include 'assets/css/admin.css'; ?>
        
        .settings-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .settings-tabs {
            display: flex;
            background: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 5px;
            margin-bottom: 30px;
            border: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .tab-button {
            flex: 1;
            padding: 15px 20px;
            background: none;
            border: none;
            color: var(--gray);
            font-weight: 500;
            cursor: pointer;
            border-radius: 10px;
            transition: all 0.3s ease;
        }
        
        .tab-button.active {
            background: rgba(139, 92, 246, 0.2);
            color: var(--primary);
            box-shadow: 0 2px 10px rgba(139, 92, 246, 0.2);
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
            animation: fadeIn 0.5s ease;
        }
        
        .settings-form {
            background: rgba(255, 255, 255, 0.03);
            border-radius: 15px;
            padding: 30px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            margin-bottom: 25px;
        }
        
        .form-section {
            margin-bottom: 30px;
        }
        
        .form-section h3 {
            color: var(--light);
            margin-bottom: 20px;
            padding-bottom: 10px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1);
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
        }
        
        .form-group {
            margin-bottom: 20px;
        }
        
        .form-group label {
            display: block;
            color: var(--light);
            margin-bottom: 8px;
            font-weight: 500;
        }
        
        .form-group input,
        .form-group textarea,
        .form-group select {
            width: 100%;
            padding: 12px 15px;
            background: rgba(255, 255, 255, 0.05);
            border: 1px solid rgba(255, 255, 255, 0.1);
            border-radius: 8px;
            color: var(--light);
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .form-group input:focus,
        .form-group textarea:focus,
        .form-group select:focus {
            outline: none;
            border-color: var(--primary);
            background: rgba(255, 255, 255, 0.08);
            box-shadow: 0 0 0 3px rgba(139, 92, 246, 0.1);
        }
        
        .form-group textarea {
            resize: vertical;
            min-height: 100px;
        }
        
        .checkbox-group {
            display: flex;
            align-items: center;
            gap: 10px;
        }
        
        .checkbox-group input[type="checkbox"] {
            width: auto;
        }
        
        .payment-method-item,
        .bot-plan-item {
            background: rgba(255, 255, 255, 0.02);
            border: 1px solid rgba(255, 255, 255, 0.05);
            border-radius: 10px;
            padding: 20px;
            margin-bottom: 15px;
        }
        
        .payment-method-header,
        .bot-plan-header {
            display: flex;
            justify-content: between;
            align-items: center;
            margin-bottom: 15px;
        }
        
        .payment-method-header h4,
        .bot-plan-header h4 {
            color: var(--light);
            margin: 0;
        }
        
        .active-toggle {
            display: flex;
            align-items: center;
            gap: 8px;
            color: var(--gray);
            font-size: 0.9rem;
        }
        
        .add-new-form {
            background: rgba(139, 92, 246, 0.1);
            border: 2px dashed rgba(139, 92, 246, 0.3);
            border-radius: 10px;
            padding: 25px;
            text-align: center;
            margin-top: 20px;
        }
        
        .add-new-btn {
            background: none;
            border: none;
            color: var(--primary);
            font-size: 1rem;
            cursor: pointer;
            display: flex;
            align-items: center;
            gap: 8px;
            margin: 0 auto;
        }
        
        .add-new-btn:hover {
            color: var(--secondary);
        }
        
        .hidden-form {
            display: none;
            margin-top: 20px;
        }
        
        .form-actions {
            display: flex;
            gap: 15px;
            margin-top: 30px;
            padding-top: 20px;
            border-top: 1px solid rgba(255, 255, 255, 0.1);
        }
        
        .alert {
            padding: 15px 20px;
            border-radius: 10px;
            margin-bottom: 25px;
            display: flex;
            align-items: center;
            gap: 12px;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.2);
            color: #10B981;
            border: 1px solid rgba(16, 185, 129, 0.3);
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.2);
            color: #EF4444;
            border: 1px solid rgba(239, 68, 68, 0.3);
        }
        
        .feature-count {
            color: var(--gray);
            font-size: 0.8rem;
            margin-top: 5px;
        }
    </style>
</head>
<body>
    <?php include 'includes/header.php'; ?>
    <?php include 'includes/sidebar.php'; ?>
    
    <div class="main-content">
        <div class="page-header">
            <h1><i class="fas fa-cog"></i> Settings</h1>
            <p>Kelola pengaturan website dan sistem</p>
        </div>
        
        <?php if ($message): ?>
            <div class="alert alert-<?php echo $message_type; ?>">
                <i class="fas fa-<?php echo $message_type === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                <?php echo $message; ?>
            </div>
        <?php endif; ?>
        
        <div class="settings-container">
            <div class="settings-tabs">
                <button class="tab-button active" onclick="openTab('general')">
                    <i class="fas fa-sliders-h"></i> General
                </button>
                <button class="tab-button" onclick="openTab('payment')">
                    <i class="fas fa-credit-card"></i> Payment Methods
                </button>
                <button class="tab-button" onclick="openTab('plans')">
                    <i class="fas fa-robot"></i> Bot Plans
                </button>
                <button class="tab-button" onclick="openTab('system')">
                    <i class="fas fa-server"></i> System
                </button>
            </div>
            
            <!-- General Settings Tab -->
            <div id="general" class="tab-content active">
                <form method="POST" class="settings-form">
                    <input type="hidden" name="update_settings" value="1">
                    
                    <div class="form-section">
                        <h3><i class="fas fa-globe"></i> Website Settings</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label for="site_name">Site Name</label>
                                <input type="text" id="site_name" name="settings[site_name]" 
                                       value="<?php echo htmlspecialchars($settings['site_name']['setting_value'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="site_email">Site Email</label>
                                <input type="email" id="site_email" name="settings[site_email]" 
                                       value="<?php echo htmlspecialchars($settings['site_email']['setting_value'] ?? ''); ?>" required>
                            </div>
                            
                            <div class="form-group">
                                <label for="whatsapp_number">WhatsApp Number</label>
                                <input type="text" id="whatsapp_number" name="settings[whatsapp_number]" 
                                       value="<?php echo htmlspecialchars($settings['whatsapp_number']['setting_value'] ?? ''); ?>" required>
                                <small>Format: 6281234567890</small>
                            </div>
                            
                            <div class="form-group">
                                <label for="currency">Currency</label>
                                <select id="currency" name="settings[currency]">
                                    <option value="IDR" <?php echo ($settings['currency']['setting_value'] ?? '') === 'IDR' ? 'selected' : ''; ?>>IDR - Indonesian Rupiah</option>
                                    <option value="USD" <?php echo ($settings['currency']['setting_value'] ?? '') === 'USD' ? 'selected' : ''; ?>>USD - US Dollar</option>
                                </select>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-bell"></i> Notification Settings</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="order_notification" name="settings[order_notification]" value="1" 
                                           <?php echo ($settings['order_notification']['setting_value'] ?? '1') === '1' ? 'checked' : ''; ?>>
                                    <label for="order_notification">Enable Order Notifications</label>
                                </div>
                                <small>Receive notifications for new orders</small>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="auto_backup" name="settings[auto_backup]" value="1" 
                                           <?php echo ($settings['auto_backup']['setting_value'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                    <label for="auto_backup">Auto Backup Database</label>
                                </div>
                                <small>Automatically backup database daily</small>
                            </div>
                            
                            <div class="form-group">
                                <div class="checkbox-group">
                                    <input type="checkbox" id="maintenance_mode" name="settings[maintenance_mode]" value="1" 
                                           <?php echo ($settings['maintenance_mode']['setting_value'] ?? '0') === '1' ? 'checked' : ''; ?>>
                                    <label for="maintenance_mode">Maintenance Mode</label>
                                </div>
                                <small>Put website in maintenance mode</small>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Settings
                        </button>
                        <button type="reset" class="btn btn-secondary">
                            <i class="fas fa-undo"></i> Reset
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Payment Methods Tab -->
            <div id="payment" class="tab-content">
                <form method="POST" class="settings-form">
                    <input type="hidden" name="update_payment_methods" value="1">
                    
                    <div class="form-section">
                        <h3><i class="fas fa-wallet"></i> Payment Methods</h3>
                        
                        <?php foreach ($payment_methods as $method): ?>
                        <div class="payment-method-item">
                            <div class="payment-method-header">
                                <h4><?php echo htmlspecialchars($method['name']); ?></h4>
                                <div class="active-toggle">
                                    <input type="checkbox" id="payment_active_<?php echo $method['id']; ?>" 
                                           name="payment_active[<?php echo $method['id']; ?>]" value="1"
                                           <?php echo $method['is_active'] ? 'checked' : ''; ?>>
                                    <label for="payment_active_<?php echo $method['id']; ?>">Active</label>
                                </div>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Method Name</label>
                                    <input type="text" name="payment_methods[<?php echo $method['id']; ?>][name]" 
                                           value="<?php echo htmlspecialchars($method['name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Account Number</label>
                                    <input type="text" name="payment_methods[<?php echo $method['id']; ?>][account_number]" 
                                           value="<?php echo htmlspecialchars($method['account_number']); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Account Name</label>
                                    <input type="text" name="payment_methods[<?php echo $method['id']; ?>][account_name]" 
                                           value="<?php echo htmlspecialchars($method['account_name']); ?>">
                                </div>
                                
                                <div class="form-group">
                                    <label>Instructions</label>
                                    <textarea name="payment_methods[<?php echo $method['id']; ?>][instructions]" 
                                              rows="3"><?php echo htmlspecialchars($method['instructions']); ?></textarea>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                        
                        <div class="add-new-form">
                            <button type="button" class="add-new-btn" onclick="toggleNewPaymentForm()">
                                <i class="fas fa-plus"></i> Add New Payment Method
                            </button>
                            
                            <div id="newPaymentForm" class="hidden-form">
                                <div class="form-grid">
                                    <div class="form-group">
                                        <label for="new_method_name">Method Name</label>
                                        <input type="text" id="new_method_name" name="new_method_name" required>
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="new_account_number">Account Number</label>
                                        <input type="text" id="new_account_number" name="new_account_number">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="new_account_name">Account Name</label>
                                        <input type="text" id="new_account_name" name="new_account_name">
                                    </div>
                                    
                                    <div class="form-group">
                                        <label for="new_instructions">Instructions</label>
                                        <textarea id="new_instructions" name="new_instructions" rows="3"></textarea>
                                    </div>
                                </div>
                                
                                <div class="form-actions">
                                    <button type="submit" name="add_payment_method" class="btn btn-primary">
                                        <i class="fas fa-plus"></i> Add Payment Method
                                    </button>
                                    <button type="button" class="btn btn-secondary" onclick="toggleNewPaymentForm()">
                                        <i class="fas fa-times"></i> Cancel
                                    </button>
                                </div>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Payment Methods
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- Bot Plans Tab -->
            <div id="plans" class="tab-content">
                <form method="POST" class="settings-form">
                    <input type="hidden" name="update_bot_plans" value="1">
                    
                    <div class="form-section">
                        <h3><i class="fas fa-robot"></i> Bot Plans Management</h3>
                        
                        <?php foreach ($bot_plans as $plan): ?>
                        <div class="bot-plan-item">
                            <div class="bot-plan-header">
                                <h4><?php echo htmlspecialchars($plan['plan_name']); ?> (<?php echo $plan['plan_code']; ?>)</h4>
                                <div class="active-toggle">
                                    <input type="checkbox" id="plan_active_<?php echo $plan['id']; ?>" 
                                           name="plan_active[<?php echo $plan['id']; ?>]" value="1"
                                           <?php echo $plan['is_active'] ? 'checked' : ''; ?>>
                                    <label for="plan_active_<?php echo $plan['id']; ?>">Active</label>
                                </div>
                            </div>
                            
                            <div class="form-grid">
                                <div class="form-group">
                                    <label>Plan Name</label>
                                    <input type="text" name="bot_plans[<?php echo $plan['id']; ?>][plan_name]" 
                                           value="<?php echo htmlspecialchars($plan['plan_name']); ?>" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Price (IDR)</label>
                                    <input type="number" name="bot_plans[<?php echo $plan['id']; ?>][price]" 
                                           value="<?php echo $plan['price']; ?>" step="1000" min="0" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Sort Order</label>
                                    <input type="number" name="bot_plans[<?php echo $plan['id']; ?>][sort_order]" 
                                           value="<?php echo $plan['sort_order']; ?>" min="0" required>
                                </div>
                                
                                <div class="form-group">
                                    <label>Description</label>
                                    <textarea name="bot_plans[<?php echo $plan['id']; ?>][description]" 
                                              rows="2"><?php echo htmlspecialchars($plan['description']); ?></textarea>
                                </div>
                                
                                <div class="form-group" style="grid-column: 1 / -1;">
                                    <label>Features (one per line)</label>
                                    <textarea name="bot_plans[<?php echo $plan['id']; ?>][features]" 
                                              rows="6"><?php echo htmlspecialchars($plan['features_display']); ?></textarea>
                                    <div class="feature-count">
                                        <?php 
                                        $featureCount = count(explode("\n", $plan['features_display']));
                                        echo $featureCount . ' features';
                                        ?>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <?php endforeach; ?>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            <i class="fas fa-save"></i> Save Bot Plans
                        </button>
                    </div>
                </form>
            </div>
            
            <!-- System Tab -->
            <div id="system" class="tab-content">
                <div class="settings-form">
                    <div class="form-section">
                        <h3><i class="fas fa-info-circle"></i> System Information</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <label>PHP Version</label>
                                <input type="text" value="<?php echo phpversion(); ?>" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label>Database Version</label>
                                <input type="text" value="MySQL" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label>Server Software</label>
                                <input type="text" value="<?php echo $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown'; ?>" readonly>
                            </div>
                            
                            <div class="form-group">
                                <label>Total Orders</label>
                                <?php
                                $total_orders = $db->query("SELECT COUNT(*) FROM orders")->fetchColumn();
                                ?>
                                <input type="text" value="<?php echo $total_orders; ?> orders" readonly>
                            </div>
                        </div>
                    </div>
                    
                    <div class="form-section">
                        <h3><i class="fas fa-tools"></i> System Actions</h3>
                        <div class="form-grid">
                            <div class="form-group">
                                <button type="button" class="btn btn-secondary" style="width: 100%;" onclick="clearCache()">
                                    <i class="fas fa-broom"></i> Clear Cache
                                </button>
                            </div>
                            
                            <div class="form-group">
                                <button type="button" class="btn btn-secondary" style="width: 100%;" onclick="backupDatabase()">
                                    <i class="fas fa-download"></i> Backup Database
                                </button>
                            </div>
                            
                            <div class="form-group">
                                <button type="button" class="btn btn-warning" style="width: 100%;" onclick="showMaintenanceModal()">
                                    <i class="fas fa-tools"></i> Maintenance Mode
                                </button>
                            </div>
                            
                            <div class="form-group">
                                <button type="button" class="btn btn-danger" style="width: 100%;" onclick="showResetModal()">
                                    <i class="fas fa-trash"></i> Reset Demo Data
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <?php include 'includes/footer.php'; ?>
    
    <script>
        function openTab(tabName) {
            // Hide all tab contents
            document.querySelectorAll('.tab-content').forEach(tab => {
                tab.classList.remove('active');
            });
            
            // Remove active class from all buttons
            document.querySelectorAll('.tab-button').forEach(button => {
                button.classList.remove('active');
            });
            
            // Show the selected tab
            document.getElementById(tabName).classList.add('active');
            event.currentTarget.classList.add('active');
        }
        
        function toggleNewPaymentForm() {
            const form = document.getElementById('newPaymentForm');
            form.style.display = form.style.display === 'none' ? 'block' : 'none';
        }
        
        function clearCache() {
            if (confirm('Are you sure you want to clear the cache?')) {
                // Simulate cache clearing
                alert('Cache cleared successfully!');
            }
        }
        
        function backupDatabase() {
            if (confirm('Create a database backup?')) {
                // In a real application, this would trigger a backup process
                alert('Backup process started. You will be notified when complete.');
            }
        }
        
        function showMaintenanceModal() {
            if (confirm('Enable maintenance mode? This will make the website unavailable to visitors.')) {
                // Toggle maintenance mode
                alert('Maintenance mode settings updated.');
            }
        }
        
        function showResetModal() {
            if (confirm('WARNING: This will reset all demo data. This action cannot be undone. Continue?')) {
                if (confirm('Are you absolutely sure? All demo orders and contacts will be deleted.')) {
                    alert('Demo data reset completed.');
                }
            }
        }
        
        // Auto-save feature for settings
        let autoSaveTimeout;
        document.querySelectorAll('input, textarea, select').forEach(element => {
            element.addEventListener('input', function() {
                clearTimeout(autoSaveTimeout);
                autoSaveTimeout = setTimeout(() => {
                    // Show saving indicator
                    const button = document.querySelector('.btn-primary');
                    const originalText = button.innerHTML;
                    button.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';
                    button.disabled = true;
                    
                    setTimeout(() => {
                        button.innerHTML = originalText;
                        button.disabled = false;
                        // In real application, this would trigger an auto-save
                    }, 1000);
                }, 2000);
            });
        });
    </script>
</body>
</html>