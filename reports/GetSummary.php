<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$success = 0;
$status = 200;
$msg = "";

try {
    if (isset($_GET['start_date']) && isset($_GET['end_date']) && !empty($_GET['start_date']) && !empty($_GET['end_date'])) {
        $start_date = mysqli_real_escape_string($db_conn, $_GET['start_date']);
        $end_date = mysqli_real_escape_string($db_conn, $_GET['end_date']);
        
        // Clean ISO 'T' and timezone modifiers
        $start_date = str_replace('T', ' ', $start_date);
        $end_date = str_replace('T', ' ', $end_date);
        if (($dotPos = strpos($start_date, '.')) !== false) $start_date = substr($start_date, 0, $dotPos);
        if (($dotPos = strpos($end_date, '.')) !== false) $end_date = substr($end_date, 0, $dotPos);
        
        // 1. Finance summary
        $revenue_res = mysqli_query($db_conn, "
            SELECT SUM(total) as revenue, SUM(discount) as total_discount 
            FROM transactions 
            WHERE created_at BETWEEN '$start_date' AND '$end_date'
        ");
        $revenue_row = mysqli_fetch_assoc($revenue_res);
        $revenue = $revenue_row['revenue'] !== null ? floatval($revenue_row['revenue']) : 0.0;
        $discount = $revenue_row['total_discount'] !== null ? floatval($revenue_row['total_discount']) : 0.0;

        $cost_res = mysqli_query($db_conn, "
            SELECT SUM(td.hpp * td.qty) as total_cost 
            FROM transaction_details td
            JOIN transactions t ON td.transaction_id = t.id
            WHERE t.created_at BETWEEN '$start_date' AND '$end_date'
        ");
        $cost_row = mysqli_fetch_assoc($cost_res);
        $cost = $cost_row['total_cost'] !== null ? floatval($cost_row['total_cost']) : 0.0;
        
        $profit = $revenue - $cost;

        // 2. Best selling products (limit 5)
        $best_sellers_res = mysqli_query($db_conn, "
            SELECT td.product_name as name, SUM(td.qty) as total_qty, SUM(td.total) as total_sales
            FROM transaction_details td
            JOIN transactions t ON td.transaction_id = t.id
            WHERE t.created_at BETWEEN '$start_date' AND '$end_date'
            GROUP BY td.product_id, td.product_name
            ORDER BY total_qty DESC
            LIMIT 5
        ");
        $best_sellers = mysqli_fetch_all($best_sellers_res, MYSQLI_ASSOC);
        foreach ($best_sellers as $key => $val) {
            $best_sellers[$key]['total_qty'] = intval($val['total_qty']);
            $best_sellers[$key]['total_sales'] = floatval($val['total_sales']);
        }

        // 3. Transactions list
        $transactions_res = mysqli_query($db_conn, "
            SELECT id, invoice_no, subtotal, discount, tax, rounding, total, paid_amount, change_amount, payment_method, created_at 
            FROM transactions 
            WHERE created_at BETWEEN '$start_date' AND '$end_date'
            ORDER BY id DESC, created_at DESC
        ");
        $transactions = mysqli_fetch_all($transactions_res, MYSQLI_ASSOC);
        foreach ($transactions as $key => $val) {
            $transactions[$key]['id'] = intval($val['id']);
            $transactions[$key]['subtotal'] = floatval($val['subtotal']);
            $transactions[$key]['discount'] = floatval($val['discount']);
            $transactions[$key]['tax'] = isset($val['tax']) ? floatval($val['tax']) : 0.0;
            $transactions[$key]['rounding'] = isset($val['rounding']) ? floatval($val['rounding']) : 0.0;
            $transactions[$key]['total'] = floatval($val['total']);
            $transactions[$key]['paid_amount'] = floatval($val['paid_amount']);
            $transactions[$key]['change_amount'] = floatval($val['change_amount']);
            $transactions[$key]['created_at'] = str_replace(' ', 'T', $val['created_at']);
        }

        $success = 1;
        $status = 200;
        $msg = "Success";

        echo json_encode([
            "success" => $success,
            "status" => $status,
            "msg" => $msg,
            "summary" => [
                "revenue" => $revenue,
                "cost" => $cost,
                "profit" => $profit,
                "discount" => $discount
            ],
            "best_sellers" => $best_sellers,
            "transactions" => $transactions
        ]);
    } else {
        $success = 0;
        $status = 400;
        $msg = "Parameters 'start_date' and 'end_date' are required";
        http_response_code(400);
        echo json_encode([
            "success" => $success,
            "status" => $status,
            "msg" => $msg
        ]);
    }
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => 0,
        "status" => 500,
        "msg" => "Error: " . $e->getMessage()
    ]);
}
?>
