<?php
header("Content-Type: application/json; charset=UTF-8");

require_once '../db_connection.php';
require_once 'sell_units_helper.php';

$res = array();
$success = 0;
$status = 200;
$msg = "";

try {
    ensure_sell_units_schema($db_conn);

    $q = mysqli_query($db_conn, "
        SELECT p.id, p.sku, p.name, p.hpp, p.price, p.stock, p.alert_stock, p.category_id, p.image_path, p.unit, p.base_unit, c.name AS category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.name ASC
    ");
    
    if ($q && mysqli_num_rows($q) > 0) {
        $rows = mysqli_fetch_all($q, MYSQLI_ASSOC);
        
        foreach ($rows as $key => $val) {
            $rows[$key]['id'] = intval($val['id']);
            $rows[$key]['hpp'] = floatval($val['hpp']);
            $rows[$key]['price'] = floatval($val['price']);
            $rows[$key]['stock'] = intval($val['stock']);
            $rows[$key]['alert_stock'] = isset($val['alert_stock']) ? intval($val['alert_stock']) : 5;
            $rows[$key]['category_id'] = $val['category_id'] !== null ? intval($val['category_id']) : null;
            $rows[$key]['base_unit'] = isset($val['base_unit']) && $val['base_unit'] !== null && $val['base_unit'] !== ''
                ? $val['base_unit']
                : 'pcs';
            $rows[$key]['sell_units'] = ensure_default_sell_unit_from_product($db_conn, $rows[$key]);

            // Prefer default sell unit price/hpp for list summary
            foreach ($rows[$key]['sell_units'] as $su) {
                if (!empty($su['is_default'])) {
                    $rows[$key]['price'] = $su['price'];
                    $rows[$key]['hpp'] = $su['hpp'];
                    $rows[$key]['unit'] = $su['name'];
                    if (!empty($su['barcode'])) $rows[$key]['sku'] = $su['barcode'];
                    break;
                }
            }
        }
        
        $res = $rows;
        $success = 1;
        $status = 200;
        $msg = "Success";
    } else {
        $success = 0;
        $status = 204;
        $msg = "Data Not Found";
    }
} catch (Exception $e) {
    $success = 0;
    $status = 500;
    $msg = "Error: " . $e->getMessage();
}

http_response_code($status);
echo json_encode([
    "success" => $success,
    "status" => $status,
    "msg" => $msg,
    "products" => $res
]);
?>
