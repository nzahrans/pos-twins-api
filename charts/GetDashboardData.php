<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';
require_once '../products/sell_units_helper.php';

$success = 0;
$status = 200;
$msg = "";

try {
    ensure_sell_units_schema($db_conn);

    $today_start = date("Y-m-d 00:00:00");
    $today_end = date("Y-m-d 23:59:59");
    $seven_days_ago_start = date("Y-m-d 00:00:00", strtotime("-6 days"));

    // 1. Get today's revenue and discount
    $revenue_res = mysqli_query($db_conn, "
        SELECT SUM(total) as revenue, SUM(discount) as total_discount 
        FROM transactions 
        WHERE created_at BETWEEN '$today_start' AND '$today_end'
    ");
    $revenue_row = mysqli_fetch_assoc($revenue_res);
    $today_revenue = $revenue_row['revenue'] !== null ? floatval($revenue_row['revenue']) : 0.0;
    $today_discount = $revenue_row['total_discount'] !== null ? floatval($revenue_row['total_discount']) : 0.0;

    // 2. Get today's total cost (HPP)
    $cost_res = mysqli_query($db_conn, "
        SELECT SUM(td.hpp * td.qty) as total_cost 
        FROM transaction_details td
        JOIN transactions t ON td.transaction_id = t.id
        WHERE t.created_at BETWEEN '$today_start' AND '$today_end'
    ");
    $cost_row = mysqli_fetch_assoc($cost_res);
    $today_cost = $cost_row['total_cost'] !== null ? floatval($cost_row['total_cost']) : 0.0;
    
    // Calculate profit
    $today_profit = $today_revenue - $today_cost;

    // 3. Get today's transaction count
    $count_res = mysqli_query($db_conn, "
        SELECT COUNT(id) as trx_count 
        FROM transactions 
        WHERE created_at BETWEEN '$today_start' AND '$today_end'
    ");
    $count_row = mysqli_fetch_assoc($count_res);
    $today_trx_count = intval($count_row['trx_count']);

    // 4. Stock alerts: menipis (0 < stock <= alert_stock) and habis (stock = 0)
    $product_select = "
        SELECT p.id, p.sku, p.name, p.hpp, p.price, p.stock, p.alert_stock, p.category_id, p.image_path, p.unit, p.base_unit, c.name as category_name
        FROM products p
        LEFT JOIN categories c ON p.category_id = c.id
    ";

    $low_stock_res = mysqli_query($db_conn, "
        $product_select
        WHERE p.stock > 0 AND p.stock <= p.alert_stock
        ORDER BY p.stock ASC
    ");
    $low_stock = $low_stock_res ? mysqli_fetch_all($low_stock_res, MYSQLI_ASSOC) : [];
    foreach ($low_stock as $key => $val) {
        $low_stock[$key]['id'] = intval($val['id']);
        $low_stock[$key]['hpp'] = floatval($val['hpp']);
        $low_stock[$key]['price'] = floatval($val['price']);
        $low_stock[$key]['stock'] = intval($val['stock']);
        $low_stock[$key]['alert_stock'] = intval($val['alert_stock']);
        $low_stock[$key]['category_id'] = $val['category_id'] !== null ? intval($val['category_id']) : null;
    }

    $out_stock_res = mysqli_query($db_conn, "
        $product_select
        WHERE p.stock <= 0
        ORDER BY p.name ASC
    ");
    $out_stock = $out_stock_res ? mysqli_fetch_all($out_stock_res, MYSQLI_ASSOC) : [];
    foreach ($out_stock as $key => $val) {
        $out_stock[$key]['id'] = intval($val['id']);
        $out_stock[$key]['hpp'] = floatval($val['hpp']);
        $out_stock[$key]['price'] = floatval($val['price']);
        $out_stock[$key]['stock'] = intval($val['stock']);
        $out_stock[$key]['alert_stock'] = intval($val['alert_stock']);
        $out_stock[$key]['category_id'] = $val['category_id'] !== null ? intval($val['category_id']) : null;
    }

    // 5. Get weekly sales trend
    $trend_res = mysqli_query($db_conn, "
        SELECT DATE_FORMAT(created_at, '%Y-%m-%d') as date, SUM(total) as total_sales, COUNT(id) as trx_count
        FROM transactions
        WHERE created_at BETWEEN '$seven_days_ago_start' AND '$today_end'
        GROUP BY DATE_FORMAT(created_at, '%Y-%m-%d')
        ORDER BY date ASC
    ");
    $trend = mysqli_fetch_all($trend_res, MYSQLI_ASSOC);
    foreach ($trend as $key => $val) {
        $trend[$key]['total_sales'] = floatval($val['total_sales']);
        $trend[$key]['trx_count'] = intval($val['trx_count']);
    }

    $success = 1;
    $status = 200;
    $msg = "Success";

    http_response_code(200);
    echo json_encode([
        "success" => $success,
        "status" => $status,
        "msg" => $msg,
        "data" => [
            "today_revenue" => $today_revenue,
            "today_discount" => $today_discount,
            "today_profit" => $today_profit,
            "today_trx_count" => $today_trx_count,
            "low_stock_count" => count($low_stock),
            "out_of_stock_count" => count($out_stock),
            "low_stock_products" => $low_stock,
            "out_of_stock_products" => $out_stock,
            "weekly_sales_trend" => $trend
        ]
    ]);

} catch (Exception $e) {
    http_response_code(500);
    echo json_encode([
        "success" => 0,
        "status" => 500,
        "msg" => "Error: " . $e->getMessage()
    ]);
}
?>
