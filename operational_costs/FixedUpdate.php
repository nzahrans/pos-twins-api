<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../db_connection.php';
require_once 'schema_helper.php';

$success = 0;
$status = 200;
$msg = "";

try {
    ensure_operational_costs_schema($db_conn);
    $obj = json_decode(file_get_contents('php://input'));

    if (isset($obj->id) && isset($obj->name) && trim($obj->name) !== '' && isset($obj->amount)) {
        $id = intval($obj->id);
        $name = mysqli_real_escape_string($db_conn, trim($obj->name));
        $amount = floatval($obj->amount);
        $billing_day = isset($obj->billing_day) ? max(1, min(31, intval($obj->billing_day))) : 1;
        $is_active = isset($obj->is_active) ? (intval($obj->is_active) ? 1 : 0) : 1;

        $ok = mysqli_query($db_conn, "
            UPDATE operational_cost_fixed
            SET name = '$name', amount = $amount, billing_day = $billing_day, is_active = $is_active
            WHERE id = $id
        ");
        if (!$ok) throw new Exception(mysqli_error($db_conn));
        $success = 1;
        $msg = "Biaya tetap diperbarui";
    } else {
        $status = 400;
        $msg = "Data tidak lengkap";
    }
} catch (Exception $e) {
    $status = 500;
    $msg = "Error: " . $e->getMessage();
}

http_response_code($status);
echo json_encode(["success" => $success, "status" => $status, "msg" => $msg]);
?>
