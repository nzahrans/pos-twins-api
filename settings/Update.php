<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$success = 0;
$status = 200;
$msg = "";

try {
    $obj = json_decode(file_get_contents('php://input'), true);
    
    if (is_array($obj)) {
        // Start SQL Transaction to make update atomic
        mysqli_begin_transaction($db_conn);
        
        $stmt = mysqli_prepare($db_conn, "INSERT INTO settings (key_name, key_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE key_value = VALUES(key_value)");
        
        if ($stmt) {
            foreach ($obj as $key => $val) {
                // Ensure value is formatted as string to store in TEXT column
                // Convert bools/numbers to string
                if (is_bool($val)) {
                    $strVal = $val ? '1' : '0';
                } else if (is_null($val)) {
                    $strVal = '';
                } else {
                    $strVal = strval($val);
                }
                
                mysqli_stmt_bind_param($stmt, "ss", $key, $strVal);
                $exec = mysqli_stmt_execute($stmt);
                if (!$exec) {
                    throw new Exception("Gagal menyimpan setting '$key': " . mysqli_stmt_error($stmt));
                }
            }
            mysqli_stmt_close($stmt);
            
            // Commit transaction
            mysqli_commit($db_conn);
            
            $success = 1;
            $status = 200;
            $msg = "Pengaturan berhasil diperbarui";
        } else {
            throw new Exception("Gagal menyiapkan statement database: " . mysqli_error($db_conn));
        }
    } else {
        $success = 0;
        $status = 400;
        $msg = "Parameter tidak valid. Data harus berupa JSON Object/Map.";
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
