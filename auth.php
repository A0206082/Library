<?php
session_start();

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Check if user is admin
function isAdmin() {
    return isset($_SESSION['role']) && $_SESSION['role'] === 'admin';
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        // Get base path for redirect
        $basePath = dirname($_SERVER['SCRIPT_NAME']);
        if (strpos($basePath, '/admin') !== false) {
            $basePath = dirname($basePath);
        }
        if ($basePath === '/' || $basePath === '\\') {
            $basePath = '/library';
        }
        $basePath = rtrim($basePath, '/') . '/';
        
        header('Location: ' . $basePath . 'login.php');
        exit();
    }
}

// Require admin
function requireAdmin() {
    requireLogin();
    if (!isAdmin()) {
        // Get base path for redirect
        $basePath = dirname($_SERVER['SCRIPT_NAME']);
        if (strpos($basePath, '/admin') !== false) {
            $basePath = dirname($basePath);
        }
        if ($basePath === '/' || $basePath === '\\') {
            $basePath = '/library';
        }
        $basePath = rtrim($basePath, '/') . '/';
        
        header('Location: ' . $basePath . 'index.php');
        exit();
    }
}

// Log user activity
function logActivity($action, $description = '') {
    $conn = getDBConnection();
    $user_id = isset($_SESSION['user_id']) ? $_SESSION['user_id'] : NULL;
    $ip_address = $_SERVER['REMOTE_ADDR'] ?? '';
    
    $stmt = $conn->prepare("INSERT INTO activity_logs (user_id, action, description, ip_address) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("isss", $user_id, $action, $description, $ip_address);
    $stmt->execute();
    $stmt->close();
    $conn->close();
}

// Get current user
function getCurrentUser() {
    if (!isLoggedIn()) {
        return null;
    }
    
    $conn = getDBConnection();
    $user_id = $_SESSION['user_id'];
    $result = $conn->query("SELECT * FROM users WHERE id = $user_id");
    $user = $result->fetch_assoc();
    $conn->close();
    
    return $user;
}
?>


