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

    if (isset($obj->id)) {
        $id = intval($obj->id);
        $ok = mysqli_query($db_conn, "DELETE FROM operational_cost_entries WHERE id = $id");
        if (!$ok) throw new Exception(mysqli_error($db_conn));
        $success = 1;
        $msg = "Pengeluaran dihapus";
    } else {
        $status = 400;
        $msg = "ID wajib";
    }
} catch (Exception $e) {
    $status = 500;
    $msg = "Error: " . $e->getMessage();
}

http_response_code($status);
echo json_encode(["success" => $success, "status" => $status, "msg" => $msg]);
?>
