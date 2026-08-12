<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$success = 0;
$status = 200;
$msg = "";
$idInsert = null;

try {
    // Read raw JSON post data
    $obj = json_decode(file_get_contents('php://input'));
    
    if (isset($obj->name) && !empty(trim($obj->name))) {
        $name = mysqli_real_escape_string($db_conn, trim($obj->name));
        
        $insert = mysqli_query($db_conn, "INSERT INTO `categories` (`name`) VALUES ('$name')");
        
        if ($insert) {
            $idInsert = intval(mysqli_insert_id($db_conn));
            $msg = "Berhasil menambahkan data";
            $success = 1;
            $status = 200;
        } else {
            $msg = "Gagal menambahkan data";
            $success = 0;
            $status = 500;
        }
    } else {
        $success = 0;
        $msg = "Mohon lengkapi data";
        $status = 400;
    }
} catch (Exception $e) {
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
