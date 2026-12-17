-- Create Database
CREATE DATABASE IF NOT EXISTS `pos_twins`;
USE `pos_twins`;

-- 1. Categories Table
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Products Table (stock = qty in base_unit)
CREATE TABLE IF NOT EXISTS `products` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `sku` VARCHAR(255) NULL,
  `name` VARCHAR(255) NOT NULL,
  `hpp` DOUBLE NOT NULL,
  `price` DOUBLE NOT NULL,
  `stock` INT NOT NULL,
  `alert_stock` INT NOT NULL DEFAULT 5,
  `category_id` INT NULL,
  `image_path` VARCHAR(255) NULL,
  `unit` VARCHAR(50) NOT NULL DEFAULT 'pcs',
  `base_unit` VARCHAR(50) NOT NULL DEFAULT 'pcs',
  FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2b. Product sell units (multi-capacity pricing)
CREATE TABLE IF NOT EXISTS `product_sell_units` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `product_id` INT NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `barcode` VARCHAR(255) NULL,
  `conversion_to_base` DOUBLE NOT NULL DEFAULT 1,
  `price` DOUBLE NOT NULL,
  `hpp` DOUBLE NOT NULL,
  `is_default` TINYINT NOT NULL DEFAULT 0,
  `sort_order` INT NOT NULL DEFAULT 0,
  UNIQUE KEY `uniq_sell_unit_barcode` (`barcode`),
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Transactions Table
CREATE TABLE IF NOT EXISTS `transactions` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `invoice_no` VARCHAR(255) NOT NULL UNIQUE,
  `subtotal` DOUBLE NOT NULL,
  `discount` DOUBLE NOT NULL,
  `tax` DOUBLE NOT NULL DEFAULT 0,
  `rounding` DOUBLE NOT NULL DEFAULT 0,
  `total` DOUBLE NOT NULL,
  `paid_amount` DOUBLE NOT NULL,
  `change_amount` DOUBLE NOT NULL,
  `payment_method` VARCHAR(50) NOT NULL DEFAULT 'Cash',
  `status` INT NOT NULL DEFAULT 2,
  `customer_name` VARCHAR(255) NULL,
  `created_at` DATETIME NOT NULL,
  `payment_time` DATETIME NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4. Transaction Details Table
CREATE TABLE IF NOT EXISTS `transaction_details` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `transaction_id` INT NOT NULL,
  `product_id` INT NOT NULL,
  `sell_unit_id` INT NULL,
  `sell_unit_name` VARCHAR(100) NULL,
  `conversion_to_base` DOUBLE NOT NULL DEFAULT 1,
  `product_name` VARCHAR(255) NOT NULL,
  `hpp` DOUBLE NOT NULL,
  `price` DOUBLE NOT NULL,
  `qty` INT NOT NULL,
  `total` DOUBLE NOT NULL,
  FOREIGN KEY (`transaction_id`) REFERENCES `transactions` (`id`) ON DELETE CASCADE,
  FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE RESTRICT
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default categories
INSERT INTO `categories` (`id`, `name`) VALUES
(1, 'Makanan'),
(2, 'Minuman'),
(3, 'Sembako'),
(4, 'Lain-lain')
ON DUPLICATE KEY UPDATE `name` = VALUES(`name`);

-- 5. Operational costs — biaya tetap bulanan (listrik, air, sewa)
CREATE TABLE IF NOT EXISTS `operational_cost_fixed` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `amount` DOUBLE NOT NULL,
  `billing_day` INT NOT NULL DEFAULT 1,
  `is_active` TINYINT NOT NULL DEFAULT 1,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5b. Operational costs — pengeluaran dadakan / harian
CREATE TABLE IF NOT EXISTS `operational_cost_entries` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `amount` DOUBLE NOT NULL,
  `expense_date` DATE NOT NULL,
  `notes` TEXT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 6. Settings Table
CREATE TABLE IF NOT EXISTS `settings` (
  `key_name` VARCHAR(255) PRIMARY KEY,
  `key_value` TEXT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert default settings
INSERT INTO `settings` (`key_name`, `key_value`) VALUES
('store_name', 'Warung Twins'),
('store_address', 'Jl. Raya Kebon Jeruk No. 12, Jakarta'),
('store_phone', '081234567890'),
('logo_path', ''),
('is_tax_enabled', '1'),
('tax_rate', '11.0'),
('currency', 'Rp'),
('payment_method_cash', '1'),
('payment_method_qris', '1'),
('payment_method_transfer', '0'),
('payment_method_debit', '0'),
('is_cash_rounding_enabled', '0'),
('cash_rounding_type', '00 - Ratusan'),
('cash_rounding_value', '60'),
('printer_type', 'none'),
('printer_bt_name', ''),
('printer_bt_address', ''),
('printer_lan_ip', ''),
('printer_lan_port', '9100')
ON DUPLICATE KEY UPDATE `key_value` = VALUES(`key_value`);
