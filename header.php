<?php
/**
 * header.php - shared top of every page: HTML head, navigation bar, and <main> opener.
 * Pages set $title before including this file. footer.php closes the tags.
 */
require_once 'db.php';
$loggedIn = !empty($_SESSION['user']);
?>
<!DOCTYPE html>
<html lang="en"><head><meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title><?= h($title ?? 'Barn Tracker') ?> | Barn Tracker</title>
<link rel="stylesheet" href="style.css"></head>
<body>
<nav><strong>🐎 Barn Tracker</strong>
<?php if ($loggedIn): ?>
<a href="index.php">Schedule</a><a href="horses.php">Horses</a>
<a href="races.php">Races</a><a href="enter.php">Enter a Horse</a>
<?php endif; ?>
<a href="about.html">About</a>
<?php if ($loggedIn): ?>
<span style="margin-left:auto;color:#f0d9a8">Signed in as <?= h($_SESSION['user']) ?></span>
<a href="logout.php">Logout</a>
<?php endif; ?>
</nav>
<main>
