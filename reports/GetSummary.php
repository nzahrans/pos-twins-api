<?php
header("Content-Type: application/json; charset=UTF-8");

require_once '../db_connection.php';
require_once '../operational_costs/schema_helper.php';

$success = 0;
$status = 200;
$msg = "";

try {
    ensure_operational_costs_schema($db_conn);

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
            SELECT SUM(total) as revenue, SUM(discount) as total_discount, COUNT(id) as trx_count
            FROM transactions 
            WHERE created_at BETWEEN '$start_date' AND '$end_date'
        ");
        $revenue_row = mysqli_fetch_assoc($revenue_res);
        $revenue = $revenue_row['revenue'] !== null ? floatval($revenue_row['revenue']) : 0.0;
        $discount = $revenue_row['total_discount'] !== null ? floatval($revenue_row['total_discount']) : 0.0;
        $trx_count = intval($revenue_row['trx_count']);

        $cost_res = mysqli_query($db_conn, "
            SELECT SUM(td.hpp * td.qty) as total_cost 
            FROM transaction_details td
            JOIN transactions t ON td.transaction_id = t.id
            WHERE t.created_at BETWEEN '$start_date' AND '$end_date'
        ");
        $cost_row = mysqli_fetch_assoc($cost_res);
        $cost = $cost_row['total_cost'] !== null ? floatval($cost_row['total_cost']) : 0.0;
        
        $gross_profit = $revenue - $cost;

        // 2. Payment method breakdown
        $payment_res = mysqli_query($db_conn, "
            SELECT payment_method, COUNT(id) as trx_count, SUM(total) as total_sales, SUM(discount) as total_discount
            FROM transactions
            WHERE created_at BETWEEN '$start_date' AND '$end_date'
            GROUP BY payment_method
            ORDER BY total_sales DESC
        ");
        $payment_methods = [];
        if ($payment_res) {
            while ($row = mysqli_fetch_assoc($payment_res)) {
                $payment_methods[] = [
                    'payment_method' => $row['payment_method'],
                    'trx_count' => intval($row['trx_count']),
                    'total_sales' => floatval($row['total_sales']),
                    'total_discount' => floatval($row['total_discount']),
                ];
            }
        }

        // 3. Discount report (transactions with discount > 0)
        $discount_trx_res = mysqli_query($db_conn, "
            SELECT COUNT(id) as trx_with_discount, SUM(discount) as total_discount, SUM(total) as total_after_discount
            FROM transactions
            WHERE created_at BETWEEN '$start_date' AND '$end_date' AND discount > 0
        ");
        $discount_row = mysqli_fetch_assoc($discount_trx_res);
        $discount_report = [
            'trx_with_discount' => intval($discount_row['trx_with_discount'] ?? 0),
            'total_discount' => $discount_row['total_discount'] !== null ? floatval($discount_row['total_discount']) : 0.0,
            'total_after_discount' => $discount_row['total_after_discount'] !== null ? floatval($discount_row['total_after_discount']) : 0.0,
        ];

        // 4. Sales by category
        $by_category_res = mysqli_query($db_conn, "
            SELECT COALESCE(c.name, 'Tanpa Kategori') as category_name,
                   COALESCE(p.category_id, 0) as category_id,
                   SUM(td.qty) as total_qty,
                   SUM(td.total) as total_sales,
                   SUM(td.hpp * td.qty) as total_cost
            FROM transaction_details td
            JOIN transactions t ON td.transaction_id = t.id
            LEFT JOIN products p ON td.product_id = p.id
            LEFT JOIN categories c ON p.category_id = c.id
            WHERE t.created_at BETWEEN '$start_date' AND '$end_date'
            GROUP BY p.category_id, c.name
            ORDER BY total_sales DESC
        ");
        $by_category = [];
        if ($by_category_res) {
            while ($row = mysqli_fetch_assoc($by_category_res)) {
                $by_category[] = [
                    'category_id' => intval($row['category_id']),
                    'category_name' => $row['category_name'],
                    'total_qty' => intval($row['total_qty']),
                    'total_sales' => floatval($row['total_sales']),
                    'total_cost' => floatval($row['total_cost']),
                    'profit' => floatval($row['total_sales']) - floatval($row['total_cost']),
                ];
            }
        }

        // 5. Sales by product (all)
        $by_product_res = mysqli_query($db_conn, "
            SELECT td.product_id, td.product_name as name,
                   SUM(td.qty) as total_qty,
                   SUM(td.total) as total_sales,
                   SUM(td.hpp * td.qty) as total_cost
            FROM transaction_details td
            JOIN transactions t ON td.transaction_id = t.id
            WHERE t.created_at BETWEEN '$start_date' AND '$end_date'
            GROUP BY td.product_id, td.product_name
            ORDER BY total_qty DESC
        ");
        $by_product = [];
        if ($by_product_res) {
            while ($row = mysqli_fetch_assoc($by_product_res)) {
                $by_product[] = [
                    'product_id' => intval($row['product_id']),
                    'name' => $row['name'],
                    'total_qty' => intval($row['total_qty']),
                    'total_sales' => floatval($row['total_sales']),
                    'total_cost' => floatval($row['total_cost']),
                    'profit' => floatval($row['total_sales']) - floatval($row['total_cost']),
                ];
            }
        }

        // Keep best_sellers as top 5 for backward compatibility
        $best_sellers = array_slice($by_product, 0, 5);

        // 6. Operational costs
        $fixed_opex = calculate_fixed_opex_for_range($db_conn, $start_date, $end_date);
        $variable_opex = calculate_variable_opex_for_range($db_conn, $start_date, $end_date);
        $total_opex = $fixed_opex['total'] + $variable_opex['total'];
        $net_profit_after_opex = $gross_profit - $total_opex;

        // 7. Transactions list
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
                "profit" => $gross_profit,
                "gross_profit" => $gross_profit,
                "discount" => $discount,
                "trx_count" => $trx_count,
                "operational_cost" => $total_opex,
                "operational_cost_fixed" => $fixed_opex['total'],
                "operational_cost_variable" => $variable_opex['total'],
                "net_profit_after_opex" => $net_profit_after_opex,
            ],
            "payment_methods" => $payment_methods,
            "discount_report" => $discount_report,
            "by_category" => $by_category,
            "by_product" => $by_product,
            "best_sellers" => $best_sellers,
            "operational_costs" => [
                "fixed" => $fixed_opex['items'],
                "variable" => $variable_opex['items'],
                "total" => $total_opex,
            ],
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
