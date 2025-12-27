<?php
require_once 'database.php';
require_once 'auth.php';

if (isLoggedIn()) {
    logActivity('logout', 'User logged out');
    session_destroy();
}

// Get base path for redirect
$basePath = dirname($_SERVER['SCRIPT_NAME']);
if ($basePath === '/' || $basePath === '\\') {
    $basePath = '/library';
}
$basePath = rtrim($basePath, '/') . '/';

header('Location: ' . $basePath . 'login.php');
exit();
?>


