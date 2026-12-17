<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../db_connection.php';
require_once 'schema_helper.php';

$success = 0;
$status = 200;
$msg = "";
$idInsert = null;

try {
    ensure_operational_costs_schema($db_conn);
    $obj = json_decode(file_get_contents('php://input'));

    if (isset($obj->name) && trim($obj->name) !== '' && isset($obj->amount)) {
        $name = mysqli_real_escape_string($db_conn, trim($obj->name));
        $amount = floatval($obj->amount);
        $billing_day = isset($obj->billing_day) ? max(1, min(31, intval($obj->billing_day))) : 1;
        $is_active = isset($obj->is_active) ? (intval($obj->is_active) ? 1 : 0) : 1;

        $ok = mysqli_query($db_conn, "
            INSERT INTO operational_cost_fixed (name, amount, billing_day, is_active)
            VALUES ('$name', $amount, $billing_day, $is_active)
        ");
        if (!$ok) throw new Exception(mysqli_error($db_conn));
        $idInsert = mysqli_insert_id($db_conn);
        $success = 1;
        $msg = "Biaya tetap ditambahkan";
    } else {
        $status = 400;
        $msg = "Nama dan jumlah wajib diisi";
    }
} catch (Exception $e) {
    $status = 500;
    $msg = "Error: " . $e->getMessage();
}

http_response_code($status);
echo json_encode(["success" => $success, "status" => $status, "msg" => $msg, "id" => $idInsert]);
?>
