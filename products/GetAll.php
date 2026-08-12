<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$res = array();
$success = 0;
$status = 200;
$msg = "";

try {
    $q = mysqli_query($db_conn, "
        SELECT p.id, p.sku, p.name, p.hpp, p.price, p.stock, p.category_id, p.image_path, p.unit, c.name AS category_name 
        FROM products p 
        LEFT JOIN categories c ON p.category_id = c.id 
        ORDER BY p.name ASC
    ");
    
    if (mysqli_num_rows($q) > 0) {
        $res = mysqli_fetch_all($q, MYSQLI_ASSOC);
        
        // Cast numerical columns to correct types
        foreach ($res as $key => $val) {
            $res[$key]['id'] = intval($val['id']);
            $res[$key]['hpp'] = floatval($val['hpp']);
            $res[$key]['price'] = floatval($val['price']);
            $res[$key]['stock'] = intval($val['stock']);
            $res[$key]['category_id'] = $val['category_id'] !== null ? intval($val['category_id']) : null;
        }
        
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
