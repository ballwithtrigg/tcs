<?php
/**
 * Database configuration and connection for YOURSTORE
 * Uses PDO for secure, prepared-statement queries.
 */

define('DB_HOST', 'localhost');
define('DB_NAME', 'yourstore');
define('DB_USER', 'root');
define('DB_PASS', '');        // Default XAMPP has no password

// Resend API Configuration
define('RESEND_API_KEY', 're_RcRuhahg_4QPa28keFV3rVH7WBL97ptb1'); 

// Paystack API Configuration
define('PAYSTACK_PUBLIC_KEY', 'pk_test_9b792e4a48354d357029228738bb7ce4654f8416');
define('PAYSTACK_SECRET_KEY', 'sk_test_5bf3fd517cb8eccb44b76fee630c300e4265ed7f');

function getDB(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        try {
            $dsn = 'mysql:host=' . DB_HOST . ';dbname=' . DB_NAME . ';charset=utf8mb4';
            $pdo = new PDO($dsn, DB_USER, DB_PASS, [
                PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES   => false,
            ]);
        } catch (PDOException $e) {
            die('Database connection failed: ' . $e->getMessage());
        }
    }
    return $pdo;
}

// Start session if not already started
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
