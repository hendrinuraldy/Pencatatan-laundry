<?php
// includes/config.php

define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'fnr_laundry');
define('DB_CHARSET', 'utf8mb4');
define("OPENROUTER_API_KEY", "");

define('APP_NAME', 'F&R Laundry');
define('APP_URL', 'http://localhost/fnr_laundry');
define('SESSION_LIFETIME', 30 * 24 * 60 * 60);

// Kode rahasia untuk daftar sebagai admin — ganti dengan kode kuat milik Anda
define('ADMIN_SECRET_CODE', 'FNR-ADMIN-2026');

// Start session
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function getDB(): PDO
{
    static $pdo = null;
    if ($pdo === null) {
        $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=" . DB_CHARSET;
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ];
        try {
            $pdo = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            die(json_encode(['error' => 'Database connection failed: ' . $e->getMessage()]));
        }
    }
    return $pdo;
}
