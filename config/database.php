<?php
class Database {
    private $host = 'localhost';
    private $dbname = 'rakanashistudio';
    private $username = 'root';
    private $password = '';
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->dbname, $this->username, $this->password);
            $this->conn->exec("set names utf8");
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            $this->conn->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
        } catch(PDOException $exception) {
            error_log("Database connection error: " . $exception->getMessage());
            // Return false instead of echoing to avoid breaking the application
            return false;
        }
        return $this->conn;
    }

    // Method untuk membuat database dan tables jika belum ada
    public function initializeDatabase() {
        try {
            // Connect tanpa memilih database dulu
            $pdo = new PDO("mysql:host=" . $this->host, $this->username, $this->password);
            $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

            // Buat database jika belum ada
            $pdo->exec("CREATE DATABASE IF NOT EXISTS `$this->dbname` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci");
            $pdo->exec("USE `$this->dbname`");

            // Buat tables
            $this->createTables($pdo);
            
            return true;
        } catch(PDOException $exception) {
            error_log("Database initialization error: " . $exception->getMessage());
            return false;
        }
    }

    private function createTables($pdo) {
        // Table orders
        $pdo->exec("CREATE TABLE IF NOT EXISTS `orders` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `order_id` VARCHAR(20) UNIQUE NOT NULL,
            `plan` VARCHAR(50) NOT NULL,
            `plan_name` VARCHAR(100) NOT NULL,
            `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
            `customer_name` VARCHAR(100) NOT NULL,
            `whatsapp_number` VARCHAR(20) NOT NULL,
            `email` VARCHAR(100),
            `business_type` VARCHAR(50),
            `special_requirements` TEXT,
            `payment_method` VARCHAR(50) NOT NULL,
            `status` ENUM('pending_payment', 'processing', 'completed', 'cancelled') DEFAULT 'pending_payment',
            `payment_proof` VARCHAR(255),
            `admin_notes` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_status` (`status`),
            INDEX `idx_created_at` (`created_at`),
            INDEX `idx_whatsapp` (`whatsapp_number`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Table contacts
        $pdo->exec("CREATE TABLE IF NOT EXISTS `contacts` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `email` VARCHAR(100) NOT NULL,
            `phone` VARCHAR(20),
            `subject` VARCHAR(200),
            `message` TEXT NOT NULL,
            `status` ENUM('unread', 'read', 'replied') DEFAULT 'unread',
            `admin_notes` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_status` (`status`),
            INDEX `idx_created_at` (`created_at`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Table users (untuk admin dan user lain)
        $pdo->exec("CREATE TABLE IF NOT EXISTS `users` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `username` VARCHAR(50) UNIQUE NOT NULL,
            `email` VARCHAR(100) UNIQUE NOT NULL,
            `password_hash` VARCHAR(255) NOT NULL,
            `full_name` VARCHAR(100) NOT NULL,
            `role` ENUM('admin', 'moderator') DEFAULT 'moderator',
            `is_active` BOOLEAN DEFAULT TRUE,
            `last_login` TIMESTAMP NULL,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_username` (`username`),
            INDEX `idx_role` (`role`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Table settings
        $pdo->exec("CREATE TABLE IF NOT EXISTS `settings` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `setting_key` VARCHAR(100) UNIQUE NOT NULL,
            `setting_value` TEXT,
            `setting_type` ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
            `description` TEXT,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Table payment_methods
        $pdo->exec("CREATE TABLE IF NOT EXISTS `payment_methods` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `name` VARCHAR(100) NOT NULL,
            `account_number` VARCHAR(100),
            `account_name` VARCHAR(100),
            `is_active` BOOLEAN DEFAULT TRUE,
            `instructions` TEXT,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX `idx_active` (`is_active`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Table bot_plans
        $pdo->exec("CREATE TABLE IF NOT EXISTS `bot_plans` (
            `id` INT AUTO_INCREMENT PRIMARY KEY,
            `plan_code` VARCHAR(50) UNIQUE NOT NULL,
            `plan_name` VARCHAR(100) NOT NULL,
            `description` TEXT,
            `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
            `period` VARCHAR(20) DEFAULT 'month',
            `features` JSON,
            `is_active` BOOLEAN DEFAULT TRUE,
            `sort_order` INT DEFAULT 0,
            `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX `idx_active` (`is_active`),
            INDEX `idx_order` (`sort_order`)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Insert default data
        $this->insertDefaultData($pdo);
    }

    private function insertDefaultData($pdo) {
        // Insert default admin user
        $stmt = $pdo->prepare("SELECT COUNT(*) FROM `users` WHERE username = 'admin'");
        $stmt->execute();
        if ($stmt->fetchColumn() == 0) {
            $password_hash = password_hash('rakanashi2024', PASSWORD_DEFAULT);
            $pdo->prepare("INSERT INTO `users` (username, email, password_hash, full_name, role) VALUES (?, ?, ?, ?, ?)")
                ->execute(['admin', 'admin@rakanashistudio.com', $password_hash, 'Administrator', 'admin']);
        }

        // Insert default bot plans
        $plans = [
            [
                'free', 'Basic WhatsApp Bot', 'Perfect for personal use and small businesses', 0, 'forever',
                '["Auto Reply Message", "Basic Welcome Message", "5 Custom Commands", "Simple Media Support"]'
            ],
            [
                'business', 'Business Bot', 'Ideal for growing businesses and online stores', 10000, 'month',
                '["All Free Features", "Unlimited Auto Reply", "20+ Custom Commands", "Media & Document Support", "Broadcast to 100 Contacts", "Basic Database"]'
            ],
            [
                'enterprise', 'Enterprise Bot', 'Complete solution for large businesses and agencies', 20000, 'month',
                '["All Business Features", "Unlimited Broadcast", "50+ Custom Commands", "Advanced Media Handling", "Full Database Integration", "API & Webhook Integration"]'
            ]
        ];

        foreach ($plans as $plan) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `bot_plans` WHERE plan_code = ?");
            $stmt->execute([$plan[0]]);
            if ($stmt->fetchColumn() == 0) {
                $pdo->prepare("INSERT INTO `bot_plans` (plan_code, plan_name, description, price, period, features) VALUES (?, ?, ?, ?, ?, ?)")
                    ->execute($plan);
            }
        }

        // Insert default payment methods
        $paymentMethods = [
            ['Transfer Bank BCA', '123-456-7890', 'Rakanashi Studio', 'Transfer ke rekening BCA berikut:'],
            ['QRIS', '', 'Rakanashi Studio', 'Scan QRIS untuk pembayaran instant'],
            ['DANA', '0812-3456-7890', 'Rakanashi Studio', 'Transfer ke DANA berikut:'],
            ['OVO', '0812-3456-7890', 'Rakanashi Studio', 'Transfer ke OVO berikut:'],
            ['GoPay', '0812-3456-7890', 'Rakanashi Studio', 'Transfer ke GoPay berikut:']
        ];

        foreach ($paymentMethods as $method) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `payment_methods` WHERE name = ?");
            $stmt->execute([$method[0]]);
            if ($stmt->fetchColumn() == 0) {
                $pdo->prepare("INSERT INTO `payment_methods` (name, account_number, account_name, instructions) VALUES (?, ?, ?, ?)")
                    ->execute($method);
            }
        }

        // Insert default settings
        $settings = [
            ['site_name', 'RakanashiStudio', 'string', 'Nama website'],
            ['site_email', 'hello@rakanashistudio.com', 'string', 'Email utama'],
            ['whatsapp_number', '6281234567890', 'string', 'Nomor WhatsApp untuk customer service'],
            ['currency', 'IDR', 'string', 'Mata uang'],
            ['currency_symbol', 'Rp', 'string', 'Simbol mata uang'],
            ['order_notification', '1', 'boolean', 'Notifikasi order baru'],
            ['auto_backup', '0', 'boolean', 'Backup otomatis database']
        ];

        foreach ($settings as $setting) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM `settings` WHERE setting_key = ?");
            $stmt->execute([$setting[0]]);
            if ($stmt->fetchColumn() == 0) {
                $pdo->prepare("INSERT INTO `settings` (setting_key, setting_value, setting_type, description) VALUES (?, ?, ?, ?)")
                    ->execute($setting);
            }
        }
    }
}
?>