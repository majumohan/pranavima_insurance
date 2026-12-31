<?php
declare(strict_types=1);

/**
 * Pranavima Local XAMPP MySQL Database Configuration (MySQLi)
 */

// Prevent direct browser access to this config file
if (realpath(__FILE__) === realpath($_SERVER['SCRIPT_FILENAME'] ?? '')) {
    http_response_code(403);
    exit('Forbidden');
}

const DB_HOST = 'localhost';
const DB_USER = 'root';
const DB_PASS = ''; // Default XAMPP on macOS uses an empty password for root
const DB_NAME = 'pranavima';
const DB_CHARSET = 'utf8mb4';

/**
 * Creates and returns a configured MySQLi connection using utf8mb4.
 *
 * @throws mysqli_sql_exception When connection or charset configuration fails.
 */
function getDatabaseConnection(): mysqli
{
    mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

    $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
    $conn->set_charset(DB_CHARSET);

    return $conn;
}
