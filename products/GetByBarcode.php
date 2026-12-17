<?php
header("Content-Type: application/json; charset=UTF-8");

require_once '../db_connection.php';
require_once 'sell_units_helper.php';

$success = 0;
$status = 200;
$msg = "";
$product = null;
$matched_unit = null;

try {
    ensure_sell_units_schema($db_conn);

    $barcode = null;
    if (isset($_GET['barcode'])) {
        $barcode = trim($_GET['barcode']);
    } else {
        $obj = json_decode(file_get_contents('php://input'));
        if (isset($obj->barcode)) $barcode = trim($obj->barcode);
    }

    if ($barcode === null || $barcode === '') {
        throw new Exception("Parameter barcode wajib diisi", 400);
    }

    $escaped = mysqli_real_escape_string($db_conn, $barcode);

    // 1) Match sell unit barcode
    $q = mysqli_query($db_conn, "
        SELECT su.id AS sell_unit_id, su.product_id, su.name AS sell_unit_name,
               su.barcode, su.conversion_to_base, su.price AS unit_price, su.hpp AS unit_hpp,
               su.is_default, su.sort_order,
               p.id, p.sku, p.name, p.hpp, p.price, p.stock, p.alert_stock, p.category_id, p.image_path, p.unit, p.base_unit,
               c.name AS category_name
        FROM product_sell_units su
        INNER JOIN products p ON p.id = su.product_id
        LEFT JOIN categories c ON p.category_id = c.id
        WHERE su.barcode = '$escaped'
        LIMIT 1
    ");

    if ($q && mysqli_num_rows($q) > 0) {
        $row = mysqli_fetch_assoc($q);
        $matched_unit = [
            'id' => intval($row['sell_unit_id']),
            'product_id' => intval($row['product_id']),
            'name' => $row['sell_unit_name'],
            'barcode' => $row['barcode'],
            'conversion_to_base' => floatval($row['conversion_to_base']),
            'price' => floatval($row['unit_price']),
            'hpp' => floatval($row['unit_hpp']),
            'is_default' => intval($row['is_default']) === 1,
            'sort_order' => intval($row['sort_order']),
        ];
        $product = [
            'id' => intval($row['id']),
            'sku' => $row['sku'],
            'name' => $row['name'],
            'hpp' => floatval($row['hpp']),
            'price' => floatval($row['price']),
            'stock' => intval($row['stock']),
            'alert_stock' => isset($row['alert_stock']) ? intval($row['alert_stock']) : 5,
            'category_id' => $row['category_id'] !== null ? intval($row['category_id']) : null,
            'image_path' => $row['image_path'],
            'unit' => $row['unit'],
            'base_unit' => $row['base_unit'] ?? 'pcs',
            'category_name' => $row['category_name'],
            'sell_units' => fetch_sell_units_for_product($db_conn, intval($row['id'])),
        ];
        $success = 1;
        $msg = "Success";
    } else {
        // 2) Fallback: legacy products.sku
        $q2 = mysqli_query($db_conn, "
            SELECT p.id, p.sku, p.name, p.hpp, p.price, p.stock, p.alert_stock, p.category_id, p.image_path, p.unit, p.base_unit,
                   c.name AS category_name
            FROM products p
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE p.sku = '$escaped'
            LIMIT 1
        ");
        if ($q2 && mysqli_num_rows($q2) > 0) {
            $row = mysqli_fetch_assoc($q2);
            $product = [
                'id' => intval($row['id']),
                'sku' => $row['sku'],
                'name' => $row['name'],
                'hpp' => floatval($row['hpp']),
                'price' => floatval($row['price']),
                'stock' => intval($row['stock']),
                'alert_stock' => isset($row['alert_stock']) ? intval($row['alert_stock']) : 5,
                'category_id' => $row['category_id'] !== null ? intval($row['category_id']) : null,
                'image_path' => $row['image_path'],
                'unit' => $row['unit'],
                'base_unit' => $row['base_unit'] ?? 'pcs',
                'category_name' => $row['category_name'],
                'sell_units' => ensure_default_sell_unit_from_product($db_conn, $row),
            ];
            foreach ($product['sell_units'] as $su) {
                if ($su['is_default'] || $su['barcode'] === $barcode) {
                    $matched_unit = $su;
                    break;
                }
            }
            if ($matched_unit === null && count($product['sell_units']) > 0) {
                $matched_unit = $product['sell_units'][0];
            }
            $success = 1;
            $msg = "Success";
        } else {
            // 200 + success:0 agar client tidak anggap network error
            $success = 0;
            $status = 200;
            $msg = "Barcode tidak ditemukan";
        }
    }
} catch (Exception $e) {
    $success = 0;
    $code = $e->getCode();
    $status = ($code >= 400 && $code < 600) ? $code : 500;
    if ($status == 404) $status = 200;
    $msg = $e->getMessage();
}

http_response_code($status);
echo json_encode([
    "success" => $success,
    "status" => $status,
    "msg" => $msg,
    "product" => $product,
    "matched_sell_unit" => $matched_unit
]);
?>
