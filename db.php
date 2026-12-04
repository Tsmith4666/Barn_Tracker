<?php
/**
 * db.php - shared setup included by every page.
 *  1. Starts the PHP session (used for login).
 *  2. Connects to MySQL with PDO.
 *  3. Defines helper functions h() and money().
 *  4. Redirects visitors who are not logged in to login.php.
 */
session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);   // basic session cookie hardening
session_start();

// Update the credentials below to match your MySQL setup
$pdo = new PDO('mysql:host=localhost;dbname=barn;charset=utf8mb4', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,        // throw exceptions on SQL errors
    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,   // rows come back as associative arrays
]);

// Escape text before printing it in HTML (prevents cross-site scripting / XSS)
function h($s) { return htmlspecialchars((string)$s, ENT_QUOTES, 'UTF-8'); }
// Format a number as currency, e.g. 1234.5 -> $1,234.50
function money($n) { return '$' . number_format((float)$n, 2); }

// Access control: every page requires a login unless it sets $public = true first (login.php does)
if (empty($public) && empty($_SESSION['user'])) {
    header('Location: login.php');
    exit;
}
