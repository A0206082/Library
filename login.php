<?php
require_once 'database.php';
require_once 'auth.php';

$error = '';
$success = '';

// Process login BEFORE including header to allow redirects
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = $_POST['username'] ?? '';
    $password = $_POST['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        $error = 'Please fill in all fields.';
    } else {
        $conn = getDBConnection();
        $stmt = $conn->prepare("SELECT * FROM users WHERE username = ? OR email = ?");
        $stmt->bind_param("ss", $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            if (password_verify($password, $user['password'])) {
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['role'] = $user['role'];
                
                logActivity('login', 'User logged in successfully');
                
                // Get base path for redirect
                $basePath = dirname($_SERVER['SCRIPT_NAME']);
                if ($basePath === '/' || $basePath === '\\') {
                    $basePath = '/library';
                }
                $basePath = rtrim($basePath, '/') . '/';
                
                // Redirect based on user role
                if ($user['role'] === 'admin') {
                    header('Location: ' . $basePath . 'admin/dashboard.php');
                } else {
                    header('Location: ' . $basePath . 'index.php');
                }
                exit();
            } else {
                $error = 'Invalid username or password.';
            }
        } else {
            $error = 'Invalid username or password.';
        }
        
        $stmt->close();
        $conn->close();
    }
}

$pageTitle = 'Login - Library Management System';
include 'header.php';
?>

<div class="card" style="max-width: 500px; margin: 2rem auto;">
    <div class="card-header">
        <h2 class="card-title">Login</h2>
    </div>
    
    <?php if ($error): ?>
        <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
    <?php endif; ?>
    
    <?php if ($success): ?>
        <div class="alert alert-success"><?php echo htmlspecialchars($success); ?></div>
    <?php endif; ?>
    
    <form method="POST" action="">
        <div class="form-group">
            <label for="username">Username or Email</label>
            <input type="text" id="username" name="username" class="form-control" required>
        </div>
        
        <div class="form-group">
            <label for="password">Password</label>
            <input type="password" id="password" name="password" class="form-control" required>
        </div>
        
        <button type="submit" class="btn btn-primary" style="width: 100%;">Login</button>
    </form>
    
    <p style="margin-top: 1rem; text-align: center;">
        Don't have an account? <a href="/register.php">Register here</a>
    </p>
    
    <?php if (!isLoggedIn()): ?>
        <div style="margin-top: 1rem; padding: 1rem; background: #f0f0f0; border-radius: 4px;">
            <strong>Demo Credentials:</strong><br>
            Admin: username: <code>admin</code>, password: <code>admin123</code>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>


