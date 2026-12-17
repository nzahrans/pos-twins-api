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

    if (isset($obj->name) && trim($obj->name) !== '' && isset($obj->amount) && isset($obj->expense_date)) {
        $name = mysqli_real_escape_string($db_conn, trim($obj->name));
        $amount = floatval($obj->amount);
        $expense_date = mysqli_real_escape_string($db_conn, substr(trim($obj->expense_date), 0, 10));
        $notes = isset($obj->notes) && trim((string)$obj->notes) !== ''
            ? "'" . mysqli_real_escape_string($db_conn, trim($obj->notes)) . "'"
            : "NULL";

        $ok = mysqli_query($db_conn, "
            INSERT INTO operational_cost_entries (name, amount, expense_date, notes)
            VALUES ('$name', $amount, '$expense_date', $notes)
        ");
        if (!$ok) throw new Exception(mysqli_error($db_conn));
        $idInsert = mysqli_insert_id($db_conn);
        $success = 1;
        $msg = "Pengeluaran ditambahkan";
    } else {
        $status = 400;
        $msg = "Nama, jumlah, dan tanggal wajib diisi";
    }
} catch (Exception $e) {
    $status = 500;
    $msg = "Error: " . $e->getMessage();
}

http_response_code($status);
echo json_encode(["success" => $success, "status" => $status, "msg" => $msg, "id" => $idInsert]);
?>
