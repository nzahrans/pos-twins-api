<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$res = array();
$success = 0;
$status = 200;
$msg = "";

try {
    $where = "";
    if (isset($_GET['start_date']) && isset($_GET['end_date']) && !empty($_GET['start_date']) && !empty($_GET['end_date'])) {
        $start_date = mysqli_real_escape_string($db_conn, $_GET['start_date']);
        $end_date = mysqli_real_escape_string($db_conn, $_GET['end_date']);
        
        // Clean ISO 'T' and timezone modifiers
        $start_date = str_replace('T', ' ', $start_date);
        $end_date = str_replace('T', ' ', $end_date);
        if (($dotPos = strpos($start_date, '.')) !== false) $start_date = substr($start_date, 0, $dotPos);
        if (($dotPos = strpos($end_date, '.')) !== false) $end_date = substr($end_date, 0, $dotPos);
        
        $where = " WHERE created_at BETWEEN '$start_date' AND '$end_date'";
    }

    $q = mysqli_query($db_conn, "
        SELECT id, invoice_no, subtotal, discount, tax, rounding, total, paid_amount, change_amount, payment_method, created_at 
        FROM transactions 
        $where 
        ORDER BY id DESC, created_at DESC
    ");
    
    if (mysqli_num_rows($q) > 0) {
        $res = mysqli_fetch_all($q, MYSQLI_ASSOC);
        
        // Cast numerical columns
        foreach ($res as $key => $val) {
            $res[$key]['id'] = intval($val['id']);
            $res[$key]['subtotal'] = floatval($val['subtotal']);
            $res[$key]['discount'] = floatval($val['discount']);
            $res[$key]['tax'] = isset($val['tax']) ? floatval($val['tax']) : 0.0;
            $res[$key]['rounding'] = isset($val['rounding']) ? floatval($val['rounding']) : 0.0;
            $res[$key]['total'] = floatval($val['total']);
            $res[$key]['paid_amount'] = floatval($val['paid_amount']);
            $res[$key]['change_amount'] = floatval($val['change_amount']);
            
            // Format created_at to ISO string so Dart's DateTime.parse works out of the box
            $res[$key]['created_at'] = str_replace(' ', 'T', $val['created_at']);
        }
        
        $success = 1;
        $status = 200;
        $msg = "Success";
    } else {
        $success = 1; // Return success but empty array
        $status = 200;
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
    "transactions" => $res
]);
?>
