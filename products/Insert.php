<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$success = 0;
$status = 200;
$msg = "";
$idInsert = null;

try {
    $obj = json_decode(file_get_contents('php://input'));
    
    if (isset($obj->name) && !empty(trim($obj->name)) && isset($obj->hpp) && isset($obj->price) && isset($obj->stock)) {
        $sku = isset($obj->sku) ? "'" . mysqli_real_escape_string($db_conn, trim($obj->sku)) . "'" : "NULL";
        $name = mysqli_real_escape_string($db_conn, trim($obj->name));
        $hpp = floatval($obj->hpp);
        $price = floatval($obj->price);
        $stock = intval($obj->stock);
        $category_id = (isset($obj->category_id) && $obj->category_id !== null) ? intval($obj->category_id) : "NULL";
        $image_path = isset($obj->image_path) ? "'" . mysqli_real_escape_string($db_conn, trim($obj->image_path)) . "'" : "NULL";
        $unit = isset($obj->unit) && !empty(trim($obj->unit)) ? mysqli_real_escape_string($db_conn, trim($obj->unit)) : 'pcs';
        
        $insert = mysqli_query($db_conn, "
            INSERT INTO `products` (`sku`, `name`, `hpp`, `price`, `stock`, `category_id`, `image_path`, `unit`) 
            VALUES ($sku, '$name', $hpp, $price, $stock, $category_id, $image_path, '$unit')
        ");
        
        if ($insert) {
            $idInsert = mysqli_insert_id($db_conn);
            $msg = "Berhasil menambahkan produk";
            $success = 1;
            $status = 200;
        } else {
            $msg = "Gagal menambahkan produk: " . mysqli_error($db_conn);
            $success = 0;
            $status = 500;
        }
    } else {
        $success = 0;
        $msg = "Mohon lengkapi data wajib (nama, hpp, harga, stok)";
        $status = 400;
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
    "id" => $idInsert
]);
?>
