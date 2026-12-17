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

    if (isset($obj->id) && isset($obj->name) && trim($obj->name) !== '' && isset($obj->amount) && isset($obj->expense_date)) {
        $id = intval($obj->id);
        $name = mysqli_real_escape_string($db_conn, trim($obj->name));
        $amount = floatval($obj->amount);
        $expense_date = mysqli_real_escape_string($db_conn, substr(trim($obj->expense_date), 0, 10));
        $notes = isset($obj->notes) && trim((string)$obj->notes) !== ''
            ? "'" . mysqli_real_escape_string($db_conn, trim($obj->notes)) . "'"
            : "NULL";

        $ok = mysqli_query($db_conn, "
            UPDATE operational_cost_entries
            SET name = '$name', amount = $amount, expense_date = '$expense_date', notes = $notes
            WHERE id = $id
        ");
        if (!$ok) throw new Exception(mysqli_error($db_conn));
        $success = 1;
        $msg = "Pengeluaran diperbarui";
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
