<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$success = 0;
$status = 200;
$msg = "";

try {
    $obj = json_decode(file_get_contents('php://input'));
    
    if (isset($obj->id) && isset($obj->name) && !empty(trim($obj->name)) && isset($obj->hpp) && isset($obj->price) && isset($obj->stock)) {
        $id = intval($obj->id);
        $sku = isset($obj->sku) ? "'" . mysqli_real_escape_string($db_conn, trim($obj->sku)) . "'" : "NULL";
        $name = mysqli_real_escape_string($db_conn, trim($obj->name));
        $hpp = floatval($obj->hpp);
        $price = floatval($obj->price);
        $stock = intval($obj->stock);
        $category_id = (isset($obj->category_id) && $obj->category_id !== null) ? intval($obj->category_id) : "NULL";
        $image_path = isset($obj->image_path) ? "'" . mysqli_real_escape_string($db_conn, trim($obj->image_path)) . "'" : "NULL";
        $unit = isset($obj->unit) && !empty(trim($obj->unit)) ? mysqli_real_escape_string($db_conn, trim($obj->unit)) : 'pcs';
        
        $update = mysqli_query($db_conn, "
            UPDATE `products` 
            SET `sku` = $sku, 
                `name` = '$name', 
                `hpp` = $hpp, 
                `price` = $price, 
                `stock` = $stock, 
                `category_id` = $category_id, 
                `image_path` = $image_path,
                `unit` = '$unit' 
            WHERE `id` = $id
        ");
        
        if ($update) {
            $msg = "Berhasil mengupdate produk";
            $success = 1;
            $status = 200;
        } else {
            $msg = "Gagal mengupdate produk: " . mysqli_error($db_conn);
            $success = 0;
            $status = 500;
        }
    } else {
        $success = 0;
        $msg = "Mohon lengkapi data wajib (id, nama, hpp, harga, stok)";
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
    "msg" => $msg
]);
?>
