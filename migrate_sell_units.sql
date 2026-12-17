-- Migration: multi-unit sell capacities
USE `pos_twins`;

-- 1. products.base_unit
SET @col_exists := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'products' AND COLUMN_NAME = 'base_unit'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `products` ADD COLUMN `base_unit` VARCHAR(50) NOT NULL DEFAULT ''pcs'' AFTER `unit`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 2. product_sell_units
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

-- 3. transaction_details snapshots
SET @col_exists := (
  SELECT COUNT(*) FROM INFORMATION_SCHEMA.COLUMNS
  WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'transaction_details' AND COLUMN_NAME = 'sell_unit_id'
);
SET @sql := IF(@col_exists = 0,
  'ALTER TABLE `transaction_details`
    ADD COLUMN `sell_unit_id` INT NULL AFTER `product_id`,
    ADD COLUMN `sell_unit_name` VARCHAR(100) NULL AFTER `sell_unit_id`,
    ADD COLUMN `conversion_to_base` DOUBLE NOT NULL DEFAULT 1 AFTER `sell_unit_name`',
  'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- 4. Backfill sell units from legacy product price/hpp/sku/unit
INSERT INTO `product_sell_units`
  (`product_id`, `name`, `barcode`, `conversion_to_base`, `price`, `hpp`, `is_default`, `sort_order`)
SELECT
  p.`id`,
  COALESCE(NULLIF(TRIM(p.`unit`), ''), 'pcs'),
  NULLIF(TRIM(p.`sku`), ''),
  1,
  p.`price`,
  p.`hpp`,
  1,
  0
FROM `products` p
WHERE NOT EXISTS (
  SELECT 1 FROM `product_sell_units` su WHERE su.`product_id` = p.`id`
);

-- Sync base_unit from unit when still default pcs but unit differs
UPDATE `products`
SET `base_unit` = CASE
  WHEN LOWER(`unit`) IN ('kg', 'gr', 'gram') THEN 'gram'
  WHEN LOWER(`unit`) IN ('liter', 'ml') THEN 'ml'
  ELSE COALESCE(NULLIF(TRIM(`unit`), ''), 'pcs')
END
WHERE `base_unit` = 'pcs' OR `base_unit` IS NULL OR `base_unit` = '';
