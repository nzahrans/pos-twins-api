<?php
header("Content-Type: application/json; charset=UTF-8");

// Import database connection
require_once '../db_connection.php';

$success = 0;
$status = 200;
$msg = "";
$settings = [];

try {
    $q = mysqli_query($db_conn, "SELECT key_name, key_value FROM settings");
    if ($q) {
        while ($row = mysqli_fetch_assoc($q)) {
            $key = $row['key_name'];
            $val = $row['key_value'];
            
            // Cast values appropriately
            if ($key === 'is_tax_enabled' || $key === 'is_cash_rounding_enabled' || strpos($key, 'payment_method_') === 0) {
                $settings[$key] = intval($val);
            } else if ($key === 'tax_rate') {
                $settings[$key] = floatval($val);
            } else {
                $settings[$key] = $val;
            }
        }
        
        // Ensure default structure even if DB is empty
        $defaultKeys = [
            'store_name' => 'Warung Twins',
            'store_address' => 'Jl. Raya Kebon Jeruk No. 12, Jakarta',
            'store_phone' => '081234567890',
            'logo_path' => '',
            'is_tax_enabled' => 1,
            'tax_rate' => 11.0,
            'currency' => 'Rp',
            'payment_method_cash' => 1,
            'payment_method_qris' => 1,
            'payment_method_transfer' => 0,
            'payment_method_debit' => 0,
            'is_cash_rounding_enabled' => 0,
            'cash_rounding_type' => '00 - Ratusan',
            'cash_rounding_value' => '60',
            'printer_type' => 'none',
            'printer_bt_name' => '',
            'printer_bt_address' => '',
            'printer_lan_ip' => '',
            'printer_lan_port' => '9100'
        ];
        
        foreach ($defaultKeys as $dk => $dv) {
            if (!isset($settings[$dk])) {
                $settings[$dk] = $dv;
            }
        }

        $success = 1;
        $status = 200;
        $msg = "Success";
    } else {
        $success = 0;
        $status = 500;
        $msg = "Gagal mengambil data pengaturan: " . mysqli_error($db_conn);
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
    "settings" => $settings
]);
?>
