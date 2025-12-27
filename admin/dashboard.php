<?php
require_once '../database.php';
require_once '../auth.php';

$pageTitle = 'Admin Dashboard - Library Management System';
requireAdmin();

include '../header.php';

$conn = getDBConnection();

// Get statistics
$totalBooks = $conn->query("SELECT COUNT(*) as count FROM books")->fetch_assoc()['count'];
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'];
$activeBorrowings = $conn->query("SELECT COUNT(*) as count FROM borrowings WHERE status = 'borrowed'")->fetch_assoc()['count'];
$overdueBooks = $conn->query("SELECT COUNT(*) as count FROM borrowings WHERE status = 'borrowed' AND due_date < CURDATE()")->fetch_assoc()['count'];

// Get recent activity
$recentLogs = $conn->query("
    SELECT al.*, u.username 
    FROM activity_logs al 
    LEFT JOIN users u ON al.user_id = u.id 
    ORDER BY al.created_at DESC 
    LIMIT 10
");

$conn->close();

// Get base path for links
$basePath = dirname(dirname($_SERVER['SCRIPT_NAME']));
if ($basePath === '/' || $basePath === '\\') {
    $basePath = '/library';
}
$basePath = rtrim($basePath, '/') . '/';
?>

<div class="card">
    <div class="card-header">
        <h1 class="card-title">Admin Dashboard</h1>
    </div>
    <p>Manage your library system, users, books, and monitor activities.</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value"><?php echo $totalBooks; ?></div>
        <div class="stat-label">Total Books</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $totalUsers; ?></div>
        <div class="stat-label">Total Users</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $activeBorrowings; ?></div>
        <div class="stat-label">Active Borrowings</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $overdueBooks; ?></div>
        <div class="stat-label">Overdue Books</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Quick Actions</h2>
    </div>
    <div class="action-buttons">
        <a href="<?php echo $basePath; ?>admin/books.php" class="btn btn-primary">Manage Books</a>
        <a href="<?php echo $basePath; ?>admin/users.php" class="btn btn-primary">Manage Users</a>
        <a href="<?php echo $basePath; ?>admin/borrowings.php" class="btn btn-primary">View Borrowings</a>
        <a href="<?php echo $basePath; ?>admin/logs.php" class="btn btn-primary">View Logs</a>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Recent Activity</h2>
    </div>
    <?php if ($recentLogs->num_rows > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Time</th>
                    <th>User</th>
                    <th>Action</th>
                    <th>Description</th>
                    <th>IP Address</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($log = $recentLogs->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo date('Y-m-d H:i:s', strtotime($log['created_at'])); ?></td>
                        <td><?php echo $log['username'] ? htmlspecialchars($log['username']) : 'Guest'; ?></td>
                        <td><span class="badge badge-info"><?php echo htmlspecialchars($log['action']); ?></span></td>
                        <td><?php echo htmlspecialchars($log['description']); ?></td>
                        <td><?php echo htmlspecialchars($log['ip_address']); ?></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">📋</div>
            <p>No recent activity.</p>
        </div>
    <?php endif; ?>
</div>

<?php include '../footer.php'; ?>


