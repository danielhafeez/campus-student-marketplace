<?php
// config/db.php
// Database connection + shared helpers.
//
// Settings come from config/config.php (not committed to git - copy config.example.php).
// If that file is missing, environment variables are used, then XAMPP defaults.

$fileConfig = is_file(__DIR__ . '/config.php') ? require __DIR__ . '/config.php' : [];

function configValue(array $fileConfig, $key, $envName, $default) {
    if (isset($fileConfig[$key]) && $fileConfig[$key] !== '') {
        return $fileConfig[$key];
    }
    $env = getenv($envName);
    return ($env !== false && $env !== '') ? $env : $default;
}

define('APP_CONFIG', [
    'db_host'    => configValue($fileConfig, 'db_host', 'DB_HOST', 'localhost'),
    'db_name'    => configValue($fileConfig, 'db_name', 'DB_NAME', 'campus_marketplace'),
    'db_user'    => configValue($fileConfig, 'db_user', 'DB_USER', 'root'),
    'db_pass'    => configValue($fileConfig, 'db_pass', 'DB_PASS', ''),
    'aws_region' => configValue($fileConfig, 'aws_region', 'AWS_REGION', 'us-east-1'),
    's3_bucket'  => configValue($fileConfig, 's3_bucket', 'S3_BUCKET', ''),
]);

try {
    $pdo = new PDO(
        'mysql:host=' . APP_CONFIG['db_host'] . ';dbname=' . APP_CONFIG['db_name'] . ';charset=utf8mb4',
        APP_CONFIG['db_user'],
        APP_CONFIG['db_pass']
    );
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->setAttribute(PDO::ATTR_DEFAULT_FETCH_MODE, PDO::FETCH_ASSOC);
    $pdo->setAttribute(PDO::ATTR_EMULATE_PREPARES, false);
} catch (PDOException $e) {
    error_log('DB connection failed: ' . $e->getMessage());
    http_response_code(500);
    die('Database connection failed. Check config/config.php and that the database is reachable.');
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/../includes/storage.php';

// Escape output
function e($text) {
    return htmlspecialchars((string) $text, ENT_QUOTES, 'UTF-8');
}

function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

function isAdmin() {
    return isset($_SESSION['admin_id']);
}
