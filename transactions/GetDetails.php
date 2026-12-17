<?php
header("Content-Type: application/json; charset=UTF-8");

require_once '../db_connection.php';
require_once '../products/_sell_units_helper.php';

$res = array();
$success = 0;
$status = 200;
$msg = "";

try {
    ensure_sell_units_schema($db_conn);

    if (isset($_GET['transaction_id'])) {
        $transaction_id = intval($_GET['transaction_id']);
        
        $q = mysqli_query($db_conn, "
            SELECT id, transaction_id, product_id, sell_unit_id, sell_unit_name, conversion_to_base,
                   product_name, hpp, price, qty, total 
            FROM transaction_details 
            WHERE transaction_id = $transaction_id
        ");
        
        if ($q && mysqli_num_rows($q) > 0) {
            $res = mysqli_fetch_all($q, MYSQLI_ASSOC);
            
            foreach ($res as $key => $val) {
                $res[$key]['id'] = intval($val['id']);
                $res[$key]['transaction_id'] = intval($val['transaction_id']);
                $res[$key]['product_id'] = intval($val['product_id']);
                $res[$key]['sell_unit_id'] = $val['sell_unit_id'] !== null ? intval($val['sell_unit_id']) : null;
                $res[$key]['sell_unit_name'] = $val['sell_unit_name'];
                $res[$key]['conversion_to_base'] = isset($val['conversion_to_base']) ? floatval($val['conversion_to_base']) : 1.0;
                $res[$key]['hpp'] = floatval($val['hpp']);
                $res[$key]['price'] = floatval($val['price']);
                $res[$key]['qty'] = intval($val['qty']);
                $res[$key]['total'] = floatval($val['total']);
            }
            
            $success = 1;
            $status = 200;
            $msg = "Success";
        } else {
            $success = 1;
            $status = 200;
            $msg = "No details found for this transaction";
        }
    } else {
        $success = 0;
        $status = 400;
        $msg = "Parameter 'transaction_id' is required";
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
    "details" => $res
]);
?>
