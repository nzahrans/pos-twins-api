<?php
// Set timezone
date_default_timezone_set('Asia/Jakarta');

// CORS Headers
header("Access-Control-Allow-Origin: *");
header("Access-Control-Allow-Headers: Content-Type, Access-Control-Allow-Headers, Authorization, X-Requested-With");
header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");

// If preflight OPTIONS request, return 200 immediately
if (isset($_SERVER['REQUEST_METHOD']) && $_SERVER['REQUEST_METHOD'] == 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Database Credentials (with environment variable support & fallback for local dev)
$host = 'localhost';
$username = 'root';
$password = '';
$database = 'pos_twins';

// Attempt to parse .env file manually if exists to avoid requiring Composer dotenv dependency immediately
$envFile = __DIR__ . '/.env';
if (file_exists($envFile)) {
    $lines = file($envFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    foreach ($lines as $line) {
        if (strpos(trim($line), '#') === 0) continue;
        list($name, $value) = explode('=', $line, 2);
        $name = trim($name);
        $value = trim($value);
        // Strip quotes
        $value = preg_replace('/^[\'"]|[\'"]$/', '', $value);
        
        if ($name === 'DB_HOST') $host = $value;
        if ($name === 'DB_USERNAME') $username = $value;
        if ($name === 'DB_PASSWORD') $password = $value;
        if ($name === 'DB_NAME') $database = $value;
    }
}

// Connect to Database
$db_conn = mysqli_connect($host, $username, $password, $database);

if (!$db_conn) {
    header("Content-Type: application/json; charset=UTF-8");
    http_response_code(500);
    echo json_encode([
        "success" => 0,
        "status" => 500,
        "msg" => "Database Connection Failed: " . mysqli_connect_error()
    ]);
    exit();
}
?>
