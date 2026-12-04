<?php
/**
 * login.php - login form. Checks the username and password against the users table.
 * Passwords are stored as bcrypt hashes and checked with password_verify().
 */
$public = true;               // this page must be reachable without being logged in
require_once 'db.php';

if (!empty($_SESSION['user'])) { header('Location: index.php'); exit; }   // already logged in

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user = trim($_POST['username'] ?? '');
    $pass = $_POST['password'] ?? '';
    // Prepared statement: the username is never placed directly into the SQL
    $s = $pdo->prepare("SELECT * FROM users WHERE username=?");
    $s->execute([$user]);
    $row = $s->fetch();
    if ($row && password_verify($pass, $row['password_hash'])) {
        session_regenerate_id(true);          // new session id after login (prevents session fixation)
        $_SESSION['user'] = $row['username']; // this is what marks the visitor as logged in
        header('Location: index.php');
        exit;
    }
    $error = 'Invalid username or password.';   // same message either way so it doesn't reveal which was wrong
}
$title = 'Login'; require 'header.php';
?>
<h1>Login</h1>
<?php if ($error) echo '<div class="error">'.h($error).'</div>'; ?>
<form method="post" class="box">
<label>Username<input name="username" value="<?= h($_POST['username'] ?? '') ?>" autofocus></label>
<label>Password<input type="password" name="password"></label>
<button>Log In</button></form>
<p><a href="about.html">About this project</a></p>
<?php require 'footer.php'; ?>
