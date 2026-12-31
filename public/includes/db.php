<?php
require_once __DIR__ . '/env.php';

/**
 * Shared mysqli connection, built from environment config so the same code
 * runs on localhost (XAMPP) and on a deployed host without edits.
 */
function mindpulse_db(): mysqli
{
    static $conn = null;
    if ($conn !== null) {
        return $conn;
    }

    $host = env('DB_HOST', '127.0.0.1');
    $port = (int) env('DB_PORT', 3306);
    $name = env('DB_NAME', 'mindpulse');
    $user = env('DB_USER', 'root');
    $pass = env('DB_PASS', '');

    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);
    try {
        $conn = new mysqli($host, $user, $pass, $name, $port);
    } catch (mysqli_sql_exception $e) {
        http_response_code(500);
        die('Database connection failed. Check your .env settings and that MySQL is running. (' . $e->getMessage() . ')');
    }
    $conn->set_charset('utf8mb4');
    return $conn;
}
