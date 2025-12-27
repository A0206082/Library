<?php
require_once '../database.php';
require_once '../auth.php';

$pageTitle = 'Manage Users - Admin Panel';
requireAdmin();

include '../header.php';

$conn = getDBConnection();
$message = '';

// Handle role change and delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['change_role'])) {
        $user_id = intval($_POST['user_id']);
        $new_role = $_POST['new_role'];
        
        $user = $conn->query("SELECT username FROM users WHERE id = $user_id")->fetch_assoc();
        $stmt = $conn->prepare("UPDATE users SET role = ? WHERE id = ?");
        $stmt->bind_param("si", $new_role, $user_id);
        
        if ($stmt->execute()) {
            logActivity('change_role', "Changed role for user: {$user['username']} to $new_role");
            $message = '<div class="alert alert-success">User role updated successfully!</div>';
        }
        $stmt->close();
    } elseif (isset($_POST['delete_user'])) {
        $user_id = intval($_POST['user_id']);
        $user = $conn->query("SELECT username FROM users WHERE id = $user_id")->fetch_assoc();
        
        if ($user_id != $_SESSION['user_id']) {
            $stmt = $conn->prepare("DELETE FROM users WHERE id = ?");
            $stmt->bind_param("i", $user_id);
            
            if ($stmt->execute()) {
                logActivity('delete_user', "Deleted user: {$user['username']}");
                $message = '<div class="alert alert-success">User deleted successfully!</div>';
            } else {
                $message = '<div class="alert alert-error">Failed to delete user. They may have active borrowings.</div>';
            }
            $stmt->close();
        } else {
            $message = '<div class="alert alert-error">You cannot delete your own account.</div>';
        }
    }
}

// Get all users
$users = $conn->query("SELECT * FROM users ORDER BY created_at DESC");

$conn->close();
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Manage Users</h2>
    </div>
    
    <?php echo $message; ?>
    
    <?php if ($users->num_rows > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Username</th>
                    <th>Email</th>
                    <th>Role</th>
                    <th>Joined</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($user = $users->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $user['id']; ?></td>
                        <td><?php echo htmlspecialchars($user['username']); ?></td>
                        <td><?php echo htmlspecialchars($user['email']); ?></td>
                        <td>
                            <span class="badge <?php echo $user['role'] === 'admin' ? 'badge-warning' : 'badge-info'; ?>">
                                <?php echo ucfirst($user['role']); ?>
                            </span>
                        </td>
                        <td><?php echo date('Y-m-d', strtotime($user['created_at'])); ?></td>
                        <td>
                            <div class="action-buttons">
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                    <select name="new_role" class="form-control" style="display: inline-block; width: auto; padding: 0.25rem 0.5rem; margin-right: 0.5rem;">
                                        <option value="user" <?php echo $user['role'] === 'user' ? 'selected' : ''; ?>>User</option>
                                        <option value="admin" <?php echo $user['role'] === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                    </select>
                                    <button type="submit" name="change_role" class="btn btn-warning btn-sm">Change Role</button>
                                </form>
                                <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                    <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this user?');">
                                        <input type="hidden" name="user_id" value="<?php echo $user['id']; ?>">
                                        <button type="submit" name="delete_user" class="btn btn-danger btn-sm">Delete</button>
                                    </form>
                                <?php endif; ?>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">👥</div>
            <p>No users found.</p>
        </div>
    <?php endif; ?>
</div>

<?php include '../footer.php'; ?>


