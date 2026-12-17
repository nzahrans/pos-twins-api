<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';
require_once '../products/_sell_units_helper.php';

$success = 0;
$status = 200;
$msg = "";
$idInsert = null;

try {
    ensure_sell_units_schema($db_conn);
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
        $tax = isset($obj->tax) ? floatval($obj->tax) : 0.0;
        $rounding = isset($obj->rounding) ? floatval($obj->rounding) : 0.0;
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

        // Generate daily sequence invoice number (e.g., TRX-20260815-001, TRX-20260815-002)
        $dateOnly = date("Ymd", strtotime($created_at));
        $prefix = "TRX-" . $dateOnly . "-";
        
        $seqQuery = mysqli_query($db_conn, "
            SELECT invoice_no FROM transactions 
            WHERE invoice_no REGEXP '^TRX-{$dateOnly}-[0-9]{3}$' 
            ORDER BY id DESC LIMIT 1
        ");
        
        $nextSeq = 1;
        if ($seqQuery && mysqli_num_rows($seqQuery) > 0) {
            $lastRow = mysqli_fetch_assoc($seqQuery);
            $lastInvoice = $lastRow['invoice_no'];
            $parts = explode('-', $lastInvoice);
            if (count($parts) >= 3) {
                $lastNum = intval(end($parts));
                $nextSeq = $lastNum + 1;
            }
        }
        $invoice_no = $prefix . str_pad($nextSeq, 3, "0", STR_PAD_LEFT);

        $status_val = isset($obj->status) ? intval($obj->status) : 2;
        $customer_name = isset($obj->customer_name) && !empty($obj->customer_name) 
            ? "'" . mysqli_real_escape_string($db_conn, $obj->customer_name) . "'" 
            : "NULL";
        
        $payment_time_val = "NULL";
        if ($status_val == 2) {
            $p_time = isset($obj->payment_time) ? mysqli_real_escape_string($db_conn, $obj->payment_time) : $created_at;
            $p_time = str_replace('T', ' ', $p_time);
            if (($dotPos = strpos($p_time, '.')) !== false) {
                $p_time = substr($p_time, 0, $dotPos);
            }
            $payment_time_val = "'$p_time'";
        }

        // Start SQL Transaction
        mysqli_begin_transaction($db_conn);

        // Auto migrate tax, rounding, status, customer_name, and payment_time columns if missing
        $checkCol = mysqli_query($db_conn, "SHOW COLUMNS FROM `transactions` LIKE 'tax'");
        if ($checkCol && mysqli_num_rows($checkCol) == 0) {
            @mysqli_query($db_conn, "ALTER TABLE `transactions` ADD COLUMN `tax` DOUBLE NOT NULL DEFAULT 0 AFTER `discount`");
            @mysqli_query($db_conn, "ALTER TABLE `transactions` ADD COLUMN `rounding` DOUBLE NOT NULL DEFAULT 0 AFTER `tax`");
        }
        $checkStatus = mysqli_query($db_conn, "SHOW COLUMNS FROM `transactions` LIKE 'status'");
        if ($checkStatus && mysqli_num_rows($checkStatus) == 0) {
            @mysqli_query($db_conn, "ALTER TABLE `transactions` ADD COLUMN `status` INT NOT NULL DEFAULT 2 AFTER `change_amount`");
            @mysqli_query($db_conn, "ALTER TABLE `transactions` ADD COLUMN `customer_name` VARCHAR(255) NULL AFTER `status`");
            @mysqli_query($db_conn, "ALTER TABLE `transactions` ADD COLUMN `payment_time` DATETIME NULL AFTER `created_at`");
        }

        // 1. Insert into transactions table
        $insertTx = mysqli_query($db_conn, "
            INSERT INTO `transactions` (`invoice_no`, `subtotal`, `discount`, `tax`, `rounding`, `total`, `paid_amount`, `change_amount`, `payment_method`, `status`, `customer_name`, `created_at`, `payment_time`) 
            VALUES ('$invoice_no', $subtotal, $discount, $tax, $rounding, $total, $paid_amount, $change_amount, '$payment_method', $status_val, $customer_name, '$created_at', $payment_time_val)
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

            $sell_unit_id = isset($item->sell_unit_id) && $item->sell_unit_id !== null
                ? intval($item->sell_unit_id)
                : null;
            $sell_unit_name = isset($item->sell_unit_name) && $item->sell_unit_name !== null
                ? mysqli_real_escape_string($db_conn, $item->sell_unit_name)
                : null;
            $conversion = isset($item->conversion_to_base) ? floatval($item->conversion_to_base) : 1.0;
            if ($conversion <= 0) $conversion = 1.0;

            // Resolve conversion from master if sell_unit_id provided
            if ($sell_unit_id !== null) {
                $suQ = mysqli_query($db_conn, "SELECT name, conversion_to_base FROM product_sell_units WHERE id = $sell_unit_id AND product_id = $product_id LIMIT 1");
                if ($suQ && mysqli_num_rows($suQ) > 0) {
                    $suRow = mysqli_fetch_assoc($suQ);
                    $conversion = floatval($suRow['conversion_to_base']);
                    if ($sell_unit_name === null) {
                        $sell_unit_name = mysqli_real_escape_string($db_conn, $suRow['name']);
                    }
                }
            }

            $base_deduct = (int)round($qty * $conversion);
            $sell_unit_id_sql = $sell_unit_id !== null ? $sell_unit_id : "NULL";
            $sell_unit_name_sql = $sell_unit_name !== null ? "'$sell_unit_name'" : "NULL";

            // 2.a. Insert details
            $insertDetail = mysqli_query($db_conn, "
                INSERT INTO `transaction_details`
                  (`transaction_id`, `product_id`, `sell_unit_id`, `sell_unit_name`, `conversion_to_base`, `product_name`, `hpp`, `price`, `qty`, `total`) 
                VALUES ($idInsert, $product_id, $sell_unit_id_sql, $sell_unit_name_sql, $conversion, '$product_name', $hpp, $price, $qty, $item_total)
            ");

            if (!$insertDetail) {
                throw new Exception("Gagal menyimpan detail transaksi: " . mysqli_error($db_conn));
            }

            // 2.b. Update stock in base units
            $updateStock = mysqli_query($db_conn, "
                UPDATE `products` 
                SET `stock` = `stock` - $base_deduct 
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
