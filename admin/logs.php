<?php
require_once '../database.php';
require_once '../auth.php';

$pageTitle = 'Activity Logs - Admin Panel';
requireAdmin();

include '../header.php';

$conn = getDBConnection();

// Get filter
$filter = $_GET['filter'] ?? 'all';
$limit = intval($_GET['limit'] ?? 50);

$query = "SELECT al.*, u.username 
          FROM activity_logs al 
          LEFT JOIN users u ON al.user_id = u.id";

if ($filter !== 'all') {
    $query .= " WHERE al.action = '$filter'";
}

$query .= " ORDER BY al.created_at DESC LIMIT $limit";

$logs = $conn->query($query);

// Get all unique actions for filter
$actions = $conn->query("SELECT DISTINCT action FROM activity_logs ORDER BY action");

$conn->close();
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Activity Logs</h2>
    </div>
    
    <div style="margin-bottom: 1.5rem;">
        <a href="?filter=all" class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-sm'; ?>">All</a>
        <?php while ($action = $actions->fetch_assoc()): ?>
            <a href="?filter=<?php echo urlencode($action['action']); ?>" 
               class="btn <?php echo $filter === $action['action'] ? 'btn-primary' : 'btn-sm'; ?>">
                <?php echo ucfirst(str_replace('_', ' ', $action['action'])); ?>
            </a>
        <?php endwhile; ?>
    </div>
    
    <?php if ($logs->num_rows > 0): ?>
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
                <?php while ($log = $logs->fetch_assoc()): ?>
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
            <p>No logs found.</p>
        </div>
    <?php endif; ?>
</div>

<?php include '../footer.php'; ?>


