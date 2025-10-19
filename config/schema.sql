-- Database Schema for RakanashiStudio
-- Created: 2024-01-01

-- Create database
CREATE DATABASE IF NOT EXISTS `rakanashistudio` 
CHARACTER SET utf8mb4 
COLLATE utf8mb4_unicode_ci;

USE `rakanashistudio`;

-- Table: orders
CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` VARCHAR(20) UNIQUE NOT NULL COMMENT 'Format: RSYYYYMMDDXXXX',
    `plan` VARCHAR(50) NOT NULL COMMENT 'free, business, enterprise',
    `plan_name` VARCHAR(100) NOT NULL,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `customer_name` VARCHAR(100) NOT NULL,
    `whatsapp_number` VARCHAR(20) NOT NULL,
    `email` VARCHAR(100),
    `business_type` VARCHAR(50) COMMENT 'personal, toko_online, jasa, restaurant, other',
    `special_requirements` TEXT,
    `payment_method` VARCHAR(50) NOT NULL,
    `status` ENUM('pending_payment', 'processing', 'completed', 'cancelled') DEFAULT 'pending_payment',
    `payment_proof` VARCHAR(255) COMMENT 'Path to payment proof image',
    `admin_notes` TEXT COMMENT 'Internal notes from admin',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes for better performance
    INDEX `idx_status` (`status`),
    INDEX `idx_created_at` (`created_at`),
    INDEX `idx_whatsapp` (`whatsapp_number`),
    INDEX `idx_order_id` (`order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Store customer orders';

-- Table: contacts
CREATE TABLE IF NOT EXISTS `contacts` (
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
    INDEX `idx_created_at` (`created_at`),
    INDEX `idx_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Contact form submissions';

-- Table: users
CREATE TABLE IF NOT EXISTS `users` (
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
    INDEX `idx_role` (`role`),
    INDEX `idx_active` (`is_active`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Admin and moderator users';

-- Table: settings
CREATE TABLE IF NOT EXISTS `settings` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `setting_key` VARCHAR(100) UNIQUE NOT NULL,
    `setting_value` TEXT,
    `setting_type` ENUM('string', 'number', 'boolean', 'json') DEFAULT 'string',
    `description` TEXT,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX `idx_key` (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Application settings';

-- Table: payment_methods
CREATE TABLE IF NOT EXISTS `payment_methods` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL COMMENT 'Transfer Bank, QRIS, DANA, etc',
    `account_number` VARCHAR(100),
    `account_name` VARCHAR(100),
    `is_active` BOOLEAN DEFAULT TRUE,
    `instructions` TEXT COMMENT 'Payment instructions for customers',
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX `idx_active` (`is_active`),
    INDEX `idx_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Available payment methods';

-- Table: bot_plans
CREATE TABLE IF NOT EXISTS `bot_plans` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `plan_code` VARCHAR(50) UNIQUE NOT NULL COMMENT 'free, business, enterprise',
    `plan_name` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `price` DECIMAL(10,2) NOT NULL DEFAULT 0,
    `period` VARCHAR(20) DEFAULT 'month' COMMENT 'month, forever',
    `features` JSON COMMENT 'Array of features in JSON format',
    `is_active` BOOLEAN DEFAULT TRUE,
    `sort_order` INT DEFAULT 0,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    INDEX `idx_active` (`is_active`),
    INDEX `idx_order` (`sort_order`),
    INDEX `idx_code` (`plan_code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Bot subscription plans';

-- Table: order_notes (untuk riwayat catatan order)
CREATE TABLE IF NOT EXISTS `order_notes` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `user_id` INT,
    `note_type` ENUM('internal', 'customer') DEFAULT 'internal',
    `content` TEXT NOT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX `idx_order` (`order_id`),
    INDEX `idx_created` (`created_at`),
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='Order history and notes';

-- Table: system_logs (untuk logging aktivitas)
CREATE TABLE IF NOT EXISTS `system_logs` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT,
    `action` VARCHAR(100) NOT NULL,
    `description` TEXT,
    `ip_address` VARCHAR(45),
    `user_agent` TEXT,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    INDEX `idx_user` (`user_id`),
    INDEX `idx_action` (`action`),
    INDEX `idx_created` (`created_at`),
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci COMMENT='System activity logs';

-- Insert default data
-- Default admin user
INSERT IGNORE INTO `users` (`username`, `email`, `password_hash`, `full_name`, `role`) VALUES
('admin', 'admin@rakanashistudio.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'Administrator', 'admin');

-- Default bot plans
INSERT IGNORE INTO `bot_plans` (`plan_code`, `plan_name`, `description`, `price`, `period`, `features`, `sort_order`) VALUES
('free', 'Basic WhatsApp Bot', 'Perfect for personal use and small businesses', 0.00, 'forever', '[\"Auto Reply Message\", \"Basic Welcome Message\", \"5 Custom Commands\", \"Simple Media Support\"]', 1),
('business', 'Business Bot', 'Ideal for growing businesses and online stores', 10000.00, 'month', '[\"All Free Features\", \"Unlimited Auto Reply\", \"20+ Custom Commands\", \"Media & Document Support\", \"Broadcast to 100 Contacts\", \"Basic Database\"]', 2),
('enterprise', 'Enterprise Bot', 'Complete solution for large businesses and agencies', 20000.00, 'month', '[\"All Business Features\", \"Unlimited Broadcast\", \"50+ Custom Commands\", \"Advanced Media Handling\", \"Full Database Integration\", \"API & Webhook Integration\"]', 3);

-- Default payment methods
INSERT IGNORE INTO `payment_methods` (`name`, `account_number`, `account_name`, `instructions`) VALUES
('Transfer Bank BCA', '123-456-7890', 'Rakanashi Studio', 'Transfer ke rekening BCA di atas. Jangan lupa konfirmasi setelah transfer.'),
('QRIS', '', 'Rakanashi Studio', 'Scan QRIS untuk pembayaran instant. Support semua e-wallet.'),
('DANA', '0812-3456-7890', 'Rakanashi Studio', 'Transfer ke DANA di atas atau gunakan fitur kirim ke nomor.'),
('OVO', '0812-3456-7890', 'Rakanashi Studio', 'Transfer ke OVO di atas. Pastikan saldo mencukupi.'),
('GoPay', '0812-3456-7890', 'Rakanashi Studio', 'Transfer ke GoPay di atas atau scan QRIS.');

-- Default settings
INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`, `setting_type`, `description`) VALUES
('site_name', 'RakanashiStudio', 'string', 'Nama website'),
('site_email', 'hello@rakanashistudio.com', 'string', 'Email utama untuk komunikasi'),
('whatsapp_number', '6281234567890', 'string', 'Nomor WhatsApp customer service'),
('currency', 'IDR', 'string', 'Mata uang default'),
('currency_symbol', 'Rp', 'string', 'Simbol mata uang'),
('order_notification', '1', 'boolean', 'Kirim notifikasi untuk order baru'),
('auto_backup', '0', 'boolean', 'Backup database otomatis'),
('maintenance_mode', '0', 'boolean', 'Mode maintenance website');

-- Sample orders for testing
INSERT IGNORE INTO `orders` (`order_id`, `plan`, `plan_name`, `price`, `customer_name`, `whatsapp_number`, `email`, `business_type`, `payment_method`, `status`) VALUES
('RS202401010001', 'business', 'Business Bot', 10000.00, 'John Doe', '628123456789', 'john@example.com', 'toko_online', 'Transfer Bank BCA', 'completed'),
('RS202401010002', 'free', 'Basic WhatsApp Bot', 0.00, 'Jane Smith', '628987654321', 'jane@example.com', 'personal', 'QRIS', 'processing'),
('RS202401010003', 'enterprise', 'Enterprise Bot', 20000.00, 'Bob Wilson', '628112233445', 'bob@example.com', 'jasa', 'DANA', 'pending_payment');

-- Sample contacts for testing
INSERT IGNORE INTO `contacts` (`name`, `email`, `phone`, `subject`, `message`, `status`) VALUES
('Alice Brown', 'alice@example.com', '628123456789', 'Question about Enterprise Plan', 'Hello, I would like to know more about the enterprise plan features and pricing.', 'read'),
('Charlie Davis', 'charlie@example.com', '628987654321', 'Custom Bot Development', 'Do you offer custom bot development for specific business needs?', 'unread');