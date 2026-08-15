<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection (for CORS headers)
require_once 'db_connection.php';

$success = 0;
$status = 200;
$msg = "";
$filePath = "";

try {
    if (isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK) {
        $fileTmpPath = $_FILES['image']['tmp_name'];
        $fileName = $_FILES['image']['name'];
        $fileSize = $_FILES['image']['size'];
        $fileType = $_FILES['image']['type'];

        // Determine subfolder type (default to 'products')
        $type = isset($_POST['type']) ? trim($_POST['type']) : (isset($_GET['type']) ? trim($_GET['type']) : 'products');
        // Sanitize subfolder name to prevent directory traversal
        $subFolder = preg_replace('/[^a-zA-Z0-9_\-]/', '', $type);
        if (empty($subFolder)) {
            $subFolder = 'products';
        }
        
        $fileNameCmps = explode(".", $fileName);
        $fileExtension = strtolower(end($fileNameCmps));
        
        // Allowed extensions
        $allowedExtensions = array('jpg', 'gif', 'png', 'jpeg', 'webp');
        
        if (in_array($fileExtension, $allowedExtensions)) {
            // Directory where uploaded images will be saved
            $uploadFileDir = __DIR__ . '/uploads/' . $subFolder . '/';
            
            if (!file_exists($uploadFileDir)) {
                mkdir($uploadFileDir, 0755, true);
            }
            
            // Generate a unique filename to prevent overwrites
            $newFileName = md5(time() . $fileName) . '.' . $fileExtension;
            $dest_path = $uploadFileDir . $newFileName;
            
            if (move_uploaded_file($fileTmpPath, $dest_path)) {
                $filePath = "uploads/" . $subFolder . "/" . $newFileName;
                $msg = "Gambar berhasil diunggah";
                $success = 1;
                $status = 200;
            } else {
                $msg = "Terjadi kesalahan saat memindahkan file ke direktori tujuan.";
                $status = 500;
            }
        } else {
            $msg = "Ekstensi file tidak didukung. Ekstensi yang diperbolehkan: " . implode(',', $allowedExtensions);
            $status = 400;
        }
    } else {
        $errorCode = isset($_FILES['image']) ? $_FILES['image']['error'] : 'Tidak ada file';
        $msg = "Tidak ada file yang diunggah atau terdapat kesalahan upload (Error Code: " . $errorCode . ").";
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
    "file_path" => $filePath
]);
?>
