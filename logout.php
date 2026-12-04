<?php
/** logout.php - ends the session and sends the visitor back to the login page. */
$public = true;
require_once 'db.php';
$_SESSION = [];          // clear all session data
session_destroy();       // end the session
header('Location: login.php');
exit;
