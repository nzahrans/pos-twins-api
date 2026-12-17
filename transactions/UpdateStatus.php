<?php
header("Content-Type: application/json; charset=UTF-8");

require_once '../db_connection.php';
require_once '../products/_sell_units_helper.php';

$success = 0;
$status = 200;
$msg = "";

try {
    ensure_sell_units_schema($db_conn);
    $obj = json_decode(file_get_contents('php://input'));
    
    if (isset($obj->id) && !empty($obj->id) && isset($obj->status)) {
        $id = intval($obj->id);
        $new_status = intval($obj->status);

        $txQuery = mysqli_query($db_conn, "SELECT id, status FROM transactions WHERE id = $id");
        if (!$txQuery || mysqli_num_rows($txQuery) == 0) {
            throw new Exception("Transaksi dengan ID $id tidak ditemukan.");
        }
        $existingTx = mysqli_fetch_assoc($txQuery);
        $old_status = intval($existingTx['status']);

        mysqli_begin_transaction($db_conn);

        if ($new_status == 2) {
            $paid_amount = isset($obj->paid_amount) ? floatval($obj->paid_amount) : 0.0;
            $change_amount = isset($obj->change_amount) ? floatval($obj->change_amount) : 0.0;
            $payment_method = isset($obj->payment_method) ? mysqli_real_escape_string($db_conn, $obj->payment_method) : 'Cash';
            
            $p_time = isset($obj->payment_time) ? mysqli_real_escape_string($db_conn, $obj->payment_time) : date("Y-m-d H:i:s");
            $p_time = str_replace('T', ' ', $p_time);
            if (($dotPos = strpos($p_time, '.')) !== false) {
                $p_time = substr($p_time, 0, $dotPos);
            }

            $extraSets = "";
            if (isset($obj->subtotal)) $extraSets .= ", `subtotal` = " . floatval($obj->subtotal);
            if (isset($obj->discount)) $extraSets .= ", `discount` = " . floatval($obj->discount);
            if (isset($obj->tax)) $extraSets .= ", `tax` = " . floatval($obj->tax);
            if (isset($obj->rounding)) $extraSets .= ", `rounding` = " . floatval($obj->rounding);
            if (isset($obj->total)) $extraSets .= ", `total` = " . floatval($obj->total);

            $updateQuery = mysqli_query($db_conn, "
                UPDATE `transactions` 
                SET `status` = 2,
                    `paid_amount` = $paid_amount,
                    `change_amount` = $change_amount,
                    `payment_method` = '$payment_method',
                    `payment_time` = '$p_time'
                    $extraSets
                WHERE `id` = $id
            ");

            if (!$updateQuery) {
                throw new Exception("Gagal meng-update status transaksi: " . mysqli_error($db_conn));
            }

            if (isset($obj->details) && is_array($obj->details) && count($obj->details) > 0) {
                $oldDetails = mysqli_query($db_conn, "SELECT product_id, qty, conversion_to_base FROM transaction_details WHERE transaction_id = $id");
                if ($oldDetails) {
                    while ($oldRow = mysqli_fetch_assoc($oldDetails)) {
                        $p_id = intval($oldRow['product_id']);
                        $qty = intval($oldRow['qty']);
                        $conv = isset($oldRow['conversion_to_base']) ? floatval($oldRow['conversion_to_base']) : 1.0;
                        if ($conv <= 0) $conv = 1.0;
                        $base = (int)round($qty * $conv);
                        mysqli_query($db_conn, "UPDATE `products` SET `stock` = `stock` + $base WHERE `id` = $p_id");
                    }
                }
                mysqli_query($db_conn, "DELETE FROM transaction_details WHERE transaction_id = $id");

                foreach ($obj->details as $item) {
                    $product_id = intval($item->product_id);
                    $product_name = mysqli_real_escape_string($db_conn, $item->product_name);
                    $hpp = floatval($item->hpp);
                    $price = floatval($item->price);
                    $qty = intval($item->qty);
                    $item_total = floatval($item->total);
                    $sell_unit_id = isset($item->sell_unit_id) && $item->sell_unit_id !== null ? intval($item->sell_unit_id) : null;
                    $sell_unit_name = isset($item->sell_unit_name) ? mysqli_real_escape_string($db_conn, $item->sell_unit_name) : null;
                    $conversion = isset($item->conversion_to_base) ? floatval($item->conversion_to_base) : 1.0;
                    if ($conversion <= 0) $conversion = 1.0;

                    if ($sell_unit_id !== null) {
                        $suQ = mysqli_query($db_conn, "SELECT name, conversion_to_base FROM product_sell_units WHERE id = $sell_unit_id AND product_id = $product_id LIMIT 1");
                        if ($suQ && mysqli_num_rows($suQ) > 0) {
                            $suRow = mysqli_fetch_assoc($suQ);
                            $conversion = floatval($suRow['conversion_to_base']);
                            if ($sell_unit_name === null || $sell_unit_name === '') {
                                $sell_unit_name = mysqli_real_escape_string($db_conn, $suRow['name']);
                            }
                        }
                    }

                    $base_deduct = (int)round($qty * $conversion);
                    $sell_unit_id_sql = $sell_unit_id !== null ? $sell_unit_id : "NULL";
                    $sell_unit_name_sql = $sell_unit_name !== null ? "'$sell_unit_name'" : "NULL";

                    mysqli_query($db_conn, "
                        INSERT INTO `transaction_details`
                          (`transaction_id`, `product_id`, `sell_unit_id`, `sell_unit_name`, `conversion_to_base`, `product_name`, `hpp`, `price`, `qty`, `total`) 
                        VALUES ($id, $product_id, $sell_unit_id_sql, $sell_unit_name_sql, $conversion, '$product_name', $hpp, $price, $qty, $item_total)
                    ");
                    mysqli_query($db_conn, "UPDATE `products` SET `stock` = `stock` - $base_deduct WHERE `id` = $product_id");
                }
            }

            $msg = "Transaksi berhasil dilunasi.";
        } else if ($new_status == 3) {
            if ($old_status != 3) {
                $detailsQuery = mysqli_query($db_conn, "SELECT product_id, qty, conversion_to_base FROM transaction_details WHERE transaction_id = $id");
                if ($detailsQuery) {
                    while ($row = mysqli_fetch_assoc($detailsQuery)) {
                        $p_id = intval($row['product_id']);
                        $qty = intval($row['qty']);
                        $conv = isset($row['conversion_to_base']) ? floatval($row['conversion_to_base']) : 1.0;
                        if ($conv <= 0) $conv = 1.0;
                        $base = (int)round($qty * $conv);
                        mysqli_query($db_conn, "UPDATE `products` SET `stock` = `stock` + $base WHERE `id` = $p_id");
                    }
                }
            }

            $updateQuery = mysqli_query($db_conn, "UPDATE `transactions` SET `status` = 3 WHERE `id` = $id");
            if (!$updateQuery) {
                throw new Exception("Gagal membatalkan transaksi: " . mysqli_error($db_conn));
            }
            $msg = "Transaksi berhasil dibatalkan dan stok dikembalikan.";
        } else {
            throw new Exception("Status tidak valid ($new_status).");
        }

        mysqli_commit($db_conn);
        $success = 1;
        $status = 200;
    } else {
        $success = 0;
        $msg = "Parameter 'id' dan 'status' wajib diisi.";
        $status = 400;
    }
} catch (Exception $e) {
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
    "msg" => $msg
]);
?>
