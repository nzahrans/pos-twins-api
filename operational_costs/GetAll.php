<?php
header("Content-Type: application/json; charset=UTF-8");
require_once '../db_connection.php';
require_once 'schema_helper.php';

$success = 0;
$status = 200;
$msg = "";

try {
    ensure_operational_costs_schema($db_conn);

    $fixed = [];
    $fixed_res = mysqli_query($db_conn, "
        SELECT id, name, amount, billing_day, is_active, created_at
        FROM operational_cost_fixed
        ORDER BY is_active DESC, name ASC
    ");
    if ($fixed_res) {
        while ($row = mysqli_fetch_assoc($fixed_res)) {
            $fixed[] = [
                'id' => intval($row['id']),
                'name' => $row['name'],
                'amount' => floatval($row['amount']),
                'billing_day' => isset($row['billing_day']) ? intval($row['billing_day']) : 1,
                'is_active' => intval($row['is_active']) === 1,
                'created_at' => $row['created_at'],
            ];
        }
    }

    $entries = [];
    $entries_res = mysqli_query($db_conn, "
        SELECT id, name, amount, expense_date, notes, created_at
        FROM operational_cost_entries
        ORDER BY expense_date DESC, id DESC
        LIMIT 200
    ");
    if ($entries_res) {
        while ($row = mysqli_fetch_assoc($entries_res)) {
            $entries[] = [
                'id' => intval($row['id']),
                'name' => $row['name'],
                'amount' => floatval($row['amount']),
                'expense_date' => $row['expense_date'],
                'notes' => $row['notes'],
                'created_at' => $row['created_at'],
            ];
        }
    }

    $success = 1;
    $msg = "Success";
    echo json_encode([
        "success" => $success,
        "status" => $status,
        "msg" => $msg,
        "fixed" => $fixed,
        "entries" => $entries,
    ]);
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => 0,
        "status" => 500,
        "msg" => "Error: " . $e->getMessage(),
    ]);
}
?>
