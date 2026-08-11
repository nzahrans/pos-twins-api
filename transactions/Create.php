<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$success = 0;
$status = 200;
$msg = "";
$idInsert = null;

try {
    $obj = json_decode(file_get_contents('php://input'));
    
    if (
        isset($obj->invoice_no) && !empty($obj->invoice_no) &&
        isset($obj->subtotal) && isset($obj->discount) && isset($obj->total) &&
        isset($obj->paid_amount) && isset($obj->change_amount) &&
        isset($obj->payment_method) && isset($obj->details) && is_array($obj->details)
    ) {
        $invoice_no = mysqli_real_escape_string($db_conn, $obj->invoice_no);
        $subtotal = floatval($obj->subtotal);
        $discount = floatval($obj->discount);
        $total = floatval($obj->total);
        $paid_amount = floatval($obj->paid_amount);
        $change_amount = floatval($obj->change_amount);
        $payment_method = mysqli_real_escape_string($db_conn, $obj->payment_method);
        
        // Parse date (fall back to server current time if not provided)
        $created_at = isset($obj->created_at) ? mysqli_real_escape_string($db_conn, $obj->created_at) : date("Y-m-d H:i:s");
        // Convert ISO 8601 (T character) if present
        $created_at = str_replace('T', ' ', $created_at);
        // Strip milliseconds if present (.000Z or similar)
        if (($dotPos = strpos($created_at, '.')) !== false) {
            $created_at = substr($created_at, 0, $dotPos);
        }

        // Start SQL Transaction
        mysqli_begin_transaction($db_conn);

        // 1. Insert into transactions table
        $insertTx = mysqli_query($db_conn, "
            INSERT INTO `transactions` (`invoice_no`, `subtotal`, `discount`, `total`, `paid_amount`, `change_amount`, `payment_method`, `created_at`) 
            VALUES ('$invoice_no', $subtotal, $discount, $total, $paid_amount, $change_amount, '$payment_method', '$created_at')
        ");

        if (!$insertTx) {
            throw new Exception("Gagal menyimpan transaksi: " . mysqli_error($db_conn));
        }

        $idInsert = mysqli_insert_id($db_conn);

        // 2. Loop details and insert
        foreach ($obj->details as $item) {
            if (!isset($item->product_id) || !isset($item->product_name) || !isset($item->hpp) || !isset($item->price) || !isset($item->qty) || !isset($item->total)) {
                throw new Exception("Format item belanja tidak lengkap.");
            }

            $product_id = intval($item->product_id);
            $product_name = mysqli_real_escape_string($db_conn, $item->product_name);
            $hpp = floatval($item->hpp);
            $price = floatval($item->price);
            $qty = intval($item->qty);
            $item_total = floatval($item->total);

            // 2.a. Insert details
            $insertDetail = mysqli_query($db_conn, "
                INSERT INTO `transaction_details` (`transaction_id`, `product_id`, `product_name`, `hpp`, `price`, `qty`, `total`) 
                VALUES ($idInsert, $product_id, '$product_name', $hpp, $price, $qty, $item_total)
            ");

            if (!$insertDetail) {
                throw new Exception("Gagal menyimpan detail transaksi: " . mysqli_error($db_conn));
            }

            // 2.b. Update stock
            $updateStock = mysqli_query($db_conn, "
                UPDATE `products` 
                SET `stock` = `stock` - $qty 
                WHERE `id` = $product_id
            ");

            if (!$updateStock) {
                throw new Exception("Gagal mengupdate stok produk ID $product_id: " . mysqli_error($db_conn));
            }
        }

        // Commit everything
        mysqli_commit($db_conn);

        $msg = "Transaksi berhasil disimpan";
        $success = 1;
        $status = 200;
    } else {
        $success = 0;
        $msg = "Parameter tidak lengkap";
        $status = 400;
    }
} catch (Exception $e) {
    // Rollback transaction on failure
    if (isset($db_conn) && $db_conn) {
        mysqli_rollback($db_conn);
    }
    $success = 0;
    $status = 500;
    $msg = "Error: " . $e->getMessage();
}

http_response_code($status);
echo json_encode([
    "success" => $success,
    "status" => $status,
    "msg" => $msg,
    "id" => $idInsert
]);
?>
