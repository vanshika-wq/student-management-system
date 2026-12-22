<?php
/**
 * Database Configuration & Session Bootstrap
 * Student Management System (Core PHP + PDO + MySQL)
 */

if (session_status() === PHP_SESSION_NONE) {
    // Harder session cookie defaults for security
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

// Update these credentials if your MySQL setup differs from default XAMPP settings.
define('DB_HOST', getenv('DB_HOST') !== false ? getenv('DB_HOST') : 'localhost');
define('DB_PORT', getenv('DB_PORT') !== false ? getenv('DB_PORT') : '3306');
define('DB_NAME', getenv('DB_NAME') !== false ? getenv('DB_NAME') : 'student_management');
define('DB_USER', getenv('DB_USER') !== false ? getenv('DB_USER') : 'root');
define('DB_PASS', getenv('DB_PASS') !== false ? getenv('DB_PASS') : '');
define('DB_CHARSET', 'utf8mb4');

define('ITEMS_PER_PAGE', 8);

$dsn = 'mysql:host=' . DB_HOST . ';port=' . DB_PORT . ';dbname=' . DB_NAME . ';charset=' . DB_CHARSET;

$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
    $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
} catch (PDOException $e) {
    http_response_code(500);
    echo '<!DOCTYPE html><html lang="en"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1.0">';
    echo '<title>Database Error</title><link rel="stylesheet" href="assets/style.css"></head><body>';
    echo '<div class="container" style="margin-top:4rem;max-width:640px;">';
    echo '<div class="card card-body">';
    echo '<h2 style="margin-top:0;color:#b91c1c;">Database Connection Failed</h2>';
    echo '<p>Please make sure MySQL is running and you have imported <code>database.sql</code>.</p>';
    echo '<p class="text-muted">Check database credentials inside <code>config.php</code>.</p>';
    echo '</div></div></body></html>';
    exit;
}

require_once __DIR__ . '/includes/functions.php';
require_once __DIR__ . '/includes/auth.php';
