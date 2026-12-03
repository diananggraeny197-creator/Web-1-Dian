<?php
$appConfig = require __DIR__ . '/app.php';

ini_set('session.use_strict_mode', '1');
ini_set('session.use_only_cookies', '1');

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $appConfig['session_cookie_secure'],
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

$host = $appConfig['database']['host'];
$user = $appConfig['database']['user'];
$password = $appConfig['database']['password'];
$dbname = $appConfig['database']['name'];

try {
    $conn = new mysqli($host, $user, $password, $dbname);
} catch (mysqli_sql_exception $e) {
    error_log('E-Grocery database connection failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Database tidak dapat diakses.');
}

if ($conn->connect_error) {
    error_log('E-Grocery database connection failed: ' . $conn->connect_error);
    http_response_code(500);
    exit('Database tidak dapat diakses.');
}

try {
    if (!$conn->query("SET time_zone = '+07:00'")) {
        throw new mysqli_sql_exception($conn->error);
    }
} catch (mysqli_sql_exception $e) {
    error_log('E-Grocery MySQL timezone configuration failed: ' . $e->getMessage());
    http_response_code(500);
    exit('Zona waktu database tidak dapat diatur.');
}

mysqli_set_charset($conn, 'utf8mb4');

require_once __DIR__ . '/../includes/csrf.php';

function rupiah($angka)
{
    return 'Rp ' . number_format((int)$angka, 0, ',', '.');
}