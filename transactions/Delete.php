<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$success = 0;
$status = 200;
$msg = "";

try {
    $obj = json_decode(file_get_contents('php://input'));
    
    if (isset($obj->id)) {
        $transaction_id = intval($obj->id);
        
        // Start SQL Transaction
        mysqli_begin_transaction($db_conn);
        
        // 1. Get all detail items to refund product stocks
        $detailsQuery = mysqli_query($db_conn, "
            SELECT product_id, qty 
            FROM transaction_details 
            WHERE transaction_id = $transaction_id
        ");
        
        if (mysqli_num_rows($detailsQuery) > 0) {
            $details = mysqli_fetch_all($detailsQuery, MYSQLI_ASSOC);
            
            foreach ($details as $detail) {
                $product_id = intval($detail['product_id']);
                $qty = intval($detail['qty']);
                
                // Refund product stock
                $refund = mysqli_query($db_conn, "
                    UPDATE `products` 
                    SET `stock` = `stock` + $qty 
                    WHERE `id` = $product_id
                ");
                
                if (!$refund) {
                    throw new Exception("Gagal mengembalikan stok produk ID $product_id: " . mysqli_error($db_conn));
                }
            }
        }
        
        // 2. Delete transaction (this will cascade delete transaction_details due to FOREIGN KEY delete cascade constraint)
        $deleteTx = mysqli_query($db_conn, "DELETE FROM `transactions` WHERE `id` = $transaction_id");
        
        if (!$deleteTx) {
            throw new Exception("Gagal menghapus transaksi: " . mysqli_error($db_conn));
        }
        
        // Commit everything
        mysqli_commit($db_conn);
        
        $msg = "Transaksi berhasil dibatalkan dan stok dikembalikan";
        $success = 1;
        $status = 200;
    } else {
        $success = 0;
        $status = 400;
        $msg = "Parameter 'id' transaksi diperlukan";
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
