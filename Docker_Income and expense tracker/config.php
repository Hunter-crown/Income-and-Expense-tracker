<?php
/**
 * config.php
 * Starts the session and creates a PDO database connection.
 * Edit DB_USER / DB_PASS below if your XAMPP MySQL has a password set
 * (default XAMPP install uses root with an empty password).
 */

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

define('DB_HOST', getenv('DB_HOST') ?: 'localhost');
define('DB_NAME', getenv('DB_NAME') ?: 'expense_tracker');
define('DB_USER', getenv('DB_USER') ?: 'root');
define('DB_PASS', getenv('DB_PASS') ?: '');

// Max upload size for invoices (in bytes) - 5 MB
define('MAX_INVOICE_SIZE', 5 * 1024 * 1024);
define('ALLOWED_INVOICE_TYPES', ['jpg', 'jpeg', 'png', 'pdf']);
define('UPLOAD_DIR', __DIR__ . '/uploads/');
define('UPLOAD_URL', 'uploads/');

try {
    $pdo = new PDO(
        "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4",
        DB_USER,
        DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage() .
        '<br>Make sure XAMPP MySQL is running and you imported sql/expense_tracker.sql');
}
