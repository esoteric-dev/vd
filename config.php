<?php
session_start();
// Database Configuration
// Use 127.0.0.1 to force TCP connection (avoids unix socket issues on macOS/homebrew)
define('DB_HOST', '127.0.0.1');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'village_directory');

// Site Configuration
define('SITE_NAME', 'Indian Village Directory');
define('SITE_URL', 'http://localhost/village-directory');

// Database Connection
function getDB() {
    // Try to connect using an explicit TCP host first (127.0.0.1)
    $exceptions = [];
    $attempts = [];

    // Primary: host (TCP)
    $attempts[] = [
        'dsn' => "mysql:host=".DB_HOST.";dbname=".DB_NAME.';charset=utf8mb4',
        'user' => DB_USER,
        'pass' => DB_PASS,
    ];

    // Secondary: common unix socket locations (if user prefers socket)
    $sockets = [
        '/tmp/mysql.sock',
        '/var/run/mysqld/mysqld.sock',
        '/usr/local/var/mysql/mysql.sock'
    ];
    foreach ($sockets as $sock) {
        $attempts[] = [
            'dsn' => "mysql:unix_socket={$sock};dbname=".DB_NAME.';charset=utf8mb4',
            'user' => DB_USER,
            'pass' => DB_PASS,
        ];
    }

    foreach ($attempts as $a) {
        try {
            $pdo = new PDO($a['dsn'], $a['user'], $a['pass'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
            return $pdo;
        } catch (PDOException $e) {
            $exceptions[] = $e->getMessage();
            // continue to next attempt
        }
    }

    // If we reach here, all attempts failed — display a helpful message
    $msg = "Connection failed. Tried the following connection methods:\n";
    foreach ($attempts as $i => $a) {
        $msg .= sprintf("%d) %s\n", $i+1, $a['dsn']);
    }
    $msg .= "\nErrors:\n" . implode("\n", $exceptions);
    // Stop execution with readable error (useful during development)
    die("Connection failed: " . nl2br(htmlentities($msg)));
}

// Get current page
function getCurrentPage() {
    return basename($_SERVER['PHP_SELF']);
}

// Simple slugify helper for generating URL-friendly slugs from names
function slugify($text) {
    // replace non letter or digits by -
    $text = preg_replace('~[^\\pL\\d]+~u', '-', $text);
    // transliterate
    if (function_exists('iconv')) {
        $text = iconv('utf-8', 'us-ascii//TRANSLIT', $text);
    }
    // remove unwanted characters
    $text = preg_replace('~[^-\w]+~', '', $text);
    // trim
    $text = trim($text, '-');
    // remove duplicate -
    $text = preg_replace('~-+~', '-', $text);
    // lowercase
    $text = strtolower($text);
    if (empty($text)) {
        return 'n-a';
    }
    return $text;
}
?>