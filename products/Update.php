<?php
header("Content-Type: application/json; charset=UTF-8");

require_once '../db_connection.php';
require_once 'sell_units_helper.php';

$success = 0;
$status = 200;
$msg = "";

try {
    ensure_sell_units_schema($db_conn);
    $obj = json_decode(file_get_contents('php://input'));
    
    if (isset($obj->id) && isset($obj->name) && !empty(trim($obj->name)) && isset($obj->stock)) {
        $id = intval($obj->id);
        $sku = isset($obj->sku) && trim((string)$obj->sku) !== ''
            ? "'" . mysqli_real_escape_string($db_conn, trim($obj->sku)) . "'"
            : "NULL";
        $name = mysqli_real_escape_string($db_conn, trim($obj->name));
        $stock = intval($obj->stock);
        $alert_stock = isset($obj->alert_stock) ? max(0, intval($obj->alert_stock)) : 5;
        $category_id = (isset($obj->category_id) && $obj->category_id !== null) ? intval($obj->category_id) : "NULL";
        $image_path = isset($obj->image_path) && $obj->image_path !== null && trim((string)$obj->image_path) !== ''
            ? "'" . mysqli_real_escape_string($db_conn, trim($obj->image_path)) . "'"
            : "NULL";
        $unit = isset($obj->unit) && !empty(trim($obj->unit)) ? mysqli_real_escape_string($db_conn, trim($obj->unit)) : 'pcs';
        $base_unit = isset($obj->base_unit) && !empty(trim($obj->base_unit))
            ? mysqli_real_escape_string($db_conn, trim($obj->base_unit))
            : $unit;

        $price = isset($obj->price) ? floatval($obj->price) : 0;
        $hpp = isset($obj->hpp) ? floatval($obj->hpp) : 0;
        if (isset($obj->sell_units) && is_array($obj->sell_units) && count($obj->sell_units) > 0) {
            foreach ($obj->sell_units as $su) {
                if (!empty($su->is_default)) {
                    $price = floatval($su->price);
                    $hpp = floatval($su->hpp);
                    if (!empty($su->name)) $unit = mysqli_real_escape_string($db_conn, trim($su->name));
                    break;
                }
            }
            if ($price == 0 && isset($obj->sell_units[0]->price)) {
                $price = floatval($obj->sell_units[0]->price);
                $hpp = floatval($obj->sell_units[0]->hpp);
            }
        }
        
        mysqli_begin_transaction($db_conn);

        $update = mysqli_query($db_conn, "
            UPDATE `products` 
            SET `sku` = $sku, 
                `name` = '$name', 
                `hpp` = $hpp, 
                `price` = $price, 
                `stock` = $stock, 
                `alert_stock` = $alert_stock,
                `category_id` = $category_id, 
                `image_path` = $image_path,
                `unit` = '$unit',
                `base_unit` = '$base_unit'
            WHERE `id` = $id
        ");
        
        if (!$update) {
            throw new Exception("Gagal mengupdate produk: " . mysqli_error($db_conn));
        }

        $fallbackBarcode = isset($obj->sku) ? trim((string)$obj->sku) : null;
        save_sell_units_for_product(
            $db_conn,
            $id,
            isset($obj->sell_units) ? $obj->sell_units : [],
            $price,
            $hpp,
            $fallbackBarcode,
            $unit
        );

        mysqli_commit($db_conn);
        $msg = "Berhasil mengupdate produk";
        $success = 1;
        $status = 200;
    } else {
        $success = 0;
        $msg = "Mohon lengkapi data wajib (id, nama, stok)";
        $status = 400;
    }
} catch (Exception $e) {
    if (isset($db_conn) && $db_conn) {
        mysqli_rollback($db_conn);
    }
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
