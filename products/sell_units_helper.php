<?php
/**
 * Shared helpers for product sell units.
 */

function ensure_sell_units_schema($db_conn) {
    static $done = false;
    if ($done) return;
    $done = true;

    $checkBase = mysqli_query($db_conn, "SHOW COLUMNS FROM `products` LIKE 'base_unit'");
    if ($checkBase && mysqli_num_rows($checkBase) == 0) {
        @mysqli_query($db_conn, "ALTER TABLE `products` ADD COLUMN `base_unit` VARCHAR(50) NOT NULL DEFAULT 'pcs' AFTER `unit`");
    }

    $checkAlert = mysqli_query($db_conn, "SHOW COLUMNS FROM `products` LIKE 'alert_stock'");
    if ($checkAlert && mysqli_num_rows($checkAlert) == 0) {
        @mysqli_query($db_conn, "ALTER TABLE `products` ADD COLUMN `alert_stock` INT NOT NULL DEFAULT 5 AFTER `stock`");
    }

    @mysqli_query($db_conn, "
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
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
    ");

    $checkSu = mysqli_query($db_conn, "SHOW COLUMNS FROM `transaction_details` LIKE 'sell_unit_id'");
    if ($checkSu && mysqli_num_rows($checkSu) == 0) {
        @mysqli_query($db_conn, "ALTER TABLE `transaction_details`
            ADD COLUMN `sell_unit_id` INT NULL AFTER `product_id`,
            ADD COLUMN `sell_unit_name` VARCHAR(100) NULL AFTER `sell_unit_id`,
            ADD COLUMN `conversion_to_base` DOUBLE NOT NULL DEFAULT 1 AFTER `sell_unit_name`");
    }
}

function cast_sell_unit_row($row) {
    return [
        'id' => intval($row['id']),
        'product_id' => intval($row['product_id']),
        'name' => $row['name'],
        'barcode' => $row['barcode'],
        'conversion_to_base' => floatval($row['conversion_to_base']),
        'price' => floatval($row['price']),
        'hpp' => floatval($row['hpp']),
        'is_default' => intval($row['is_default']) === 1,
        'sort_order' => intval($row['sort_order']),
    ];
}

function fetch_sell_units_for_product($db_conn, $product_id) {
    $units = [];
    $q = mysqli_query($db_conn, "
        SELECT id, product_id, name, barcode, conversion_to_base, price, hpp, is_default, sort_order
        FROM product_sell_units
        WHERE product_id = " . intval($product_id) . "
        ORDER BY sort_order ASC, id ASC
    ");
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $units[] = cast_sell_unit_row($row);
        }
    }
    return $units;
}

function ensure_default_sell_unit_from_product($db_conn, $product) {
    $units = fetch_sell_units_for_product($db_conn, $product['id']);
    if (count($units) > 0) return $units;

    $name = !empty($product['unit']) ? $product['unit'] : 'pcs';
    $barcode = !empty($product['sku'])
        ? "'" . mysqli_real_escape_string($db_conn, $product['sku']) . "'"
        : "NULL";
    $price = floatval($product['price']);
    $hpp = floatval($product['hpp']);
    $pid = intval($product['id']);

    mysqli_query($db_conn, "
        INSERT INTO product_sell_units
          (product_id, name, barcode, conversion_to_base, price, hpp, is_default, sort_order)
        VALUES ($pid, '" . mysqli_real_escape_string($db_conn, $name) . "', $barcode, 1, $price, $hpp, 1, 0)
    ");

    return fetch_sell_units_for_product($db_conn, $pid);
}

/**
 * Replace all sell units for a product from request array.
 * Each item: name, barcode?, conversion_to_base, price, hpp, is_default?, sort_order?
 */
function save_sell_units_for_product($db_conn, $product_id, $sell_units, $fallback_price, $fallback_hpp, $fallback_barcode = null, $fallback_name = 'pcs') {
    $product_id = intval($product_id);
    mysqli_query($db_conn, "DELETE FROM product_sell_units WHERE product_id = $product_id");

    if (!is_array($sell_units) || count($sell_units) === 0) {
        $sell_units = [[
            'name' => $fallback_name,
            'barcode' => $fallback_barcode,
            'conversion_to_base' => 1,
            'price' => $fallback_price,
            'hpp' => $fallback_hpp,
            'is_default' => true,
            'sort_order' => 0,
        ]];
    }

    $hasDefault = false;
    foreach ($sell_units as $u) {
        if (!empty($u->is_default) || (is_array($u) && !empty($u['is_default']))) {
            $hasDefault = true;
            break;
        }
    }

    $i = 0;
    foreach ($sell_units as $raw) {
        $u = is_object($raw) ? (array)$raw : $raw;
        $name = isset($u['name']) && trim($u['name']) !== '' ? trim($u['name']) : 'pcs';
        $conv = isset($u['conversion_to_base']) ? floatval($u['conversion_to_base']) : 1.0;
        if ($conv <= 0) $conv = 1.0;
        $price = isset($u['price']) ? floatval($u['price']) : floatval($fallback_price);
        $hpp = isset($u['hpp']) ? floatval($u['hpp']) : floatval($fallback_hpp);
        $isDef = !empty($u['is_default']) ? 1 : 0;
        if (!$hasDefault && $i === 0) $isDef = 1;
        $sort = isset($u['sort_order']) ? intval($u['sort_order']) : $i;
        $barcodeVal = null;
        if (isset($u['barcode']) && $u['barcode'] !== null && trim((string)$u['barcode']) !== '') {
            $barcodeVal = trim((string)$u['barcode']);
        }
        $barcodeSql = $barcodeVal !== null
            ? "'" . mysqli_real_escape_string($db_conn, $barcodeVal) . "'"
            : "NULL";

        $ok = mysqli_query($db_conn, "
            INSERT INTO product_sell_units
              (product_id, name, barcode, conversion_to_base, price, hpp, is_default, sort_order)
            VALUES (
              $product_id,
              '" . mysqli_real_escape_string($db_conn, $name) . "',
              $barcodeSql,
              $conv,
              $price,
              $hpp,
              $isDef,
              $sort
            )
        ");
        if (!$ok) {
            throw new Exception("Gagal menyimpan satuan jual '$name': " . mysqli_error($db_conn));
        }
        $i++;
    }

    // Sync legacy product.price/hpp/sku/unit from default sell unit
    $units = fetch_sell_units_for_product($db_conn, $product_id);
    $def = null;
    foreach ($units as $su) {
        if ($su['is_default']) { $def = $su; break; }
    }
    if ($def === null && count($units) > 0) $def = $units[0];
    if ($def !== null) {
        $skuSql = $def['barcode'] !== null && $def['barcode'] !== ''
            ? "'" . mysqli_real_escape_string($db_conn, $def['barcode']) . "'"
            : "NULL";
        mysqli_query($db_conn, "
            UPDATE products SET
              price = " . floatval($def['price']) . ",
              hpp = " . floatval($def['hpp']) . ",
              unit = '" . mysqli_real_escape_string($db_conn, $def['name']) . "',
              sku = $skuSql
            WHERE id = $product_id
        ");
    }

    return $units;
}
?>
