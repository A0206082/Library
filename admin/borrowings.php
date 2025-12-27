<?php
require_once '../database.php';
require_once '../auth.php';

$pageTitle = 'Manage Borrowings - Admin Panel';
requireAdmin();

include '../header.php';

$conn = getDBConnection();
$message = '';

// Handle return
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['return_book'])) {
    $borrowing_id = intval($_POST['borrowing_id']);
    $book_id = intval($_POST['book_id']);
    
    $return_date = date('Y-m-d');
    $stmt = $conn->prepare("UPDATE borrowings SET status = 'returned', return_date = ? WHERE id = ?");
    $stmt->bind_param("si", $return_date, $borrowing_id);
    
    if ($stmt->execute()) {
        $conn->query("UPDATE books SET available = available + 1 WHERE id = $book_id");
        logActivity('admin_return', "Admin returned book ID: $book_id");
        $message = '<div class="alert alert-success">Book returned successfully!</div>';
    }
    $stmt->close();
}

// Get filter
$filter = $_GET['filter'] ?? 'all';

$query = "SELECT b.*, u.username, bk.title, bk.author, bk.id as book_id
          FROM borrowings b
          JOIN users u ON b.user_id = u.id
          JOIN books bk ON b.book_id = bk.id";

if ($filter === 'active') {
    $query .= " WHERE b.status = 'borrowed'";
} elseif ($filter === 'overdue') {
    $query .= " WHERE b.status = 'borrowed' AND b.due_date < CURDATE()";
} elseif ($filter === 'returned') {
    $query .= " WHERE b.status = 'returned'";
}

$query .= " ORDER BY b.borrow_date DESC";

$borrowings = $conn->query($query);

$conn->close();
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Manage Borrowings</h2>
    </div>
    
    <?php echo $message; ?>
    
    <div style="margin-bottom: 1.5rem;">
        <a href="?filter=all" class="btn <?php echo $filter === 'all' ? 'btn-primary' : 'btn-sm'; ?>">All</a>
        <a href="?filter=active" class="btn <?php echo $filter === 'active' ? 'btn-primary' : 'btn-sm'; ?>">Active</a>
        <a href="?filter=overdue" class="btn <?php echo $filter === 'overdue' ? 'btn-primary' : 'btn-sm'; ?>">Overdue</a>
        <a href="?filter=returned" class="btn <?php echo $filter === 'returned' ? 'btn-primary' : 'btn-sm'; ?>">Returned</a>
    </div>
    
    <?php if ($borrowings->num_rows > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>User</th>
                    <th>Book</th>
                    <th>Author</th>
                    <th>Borrow Date</th>
                    <th>Due Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($borrowing = $borrowings->fetch_assoc()): ?>
                    <?php
                    $due_date = new DateTime($borrowing['due_date']);
                    $today = new DateTime();
                    $is_overdue = $borrowing['status'] === 'borrowed' && $due_date < $today;
                    ?>
                    <tr>
                        <td><?php echo $borrowing['id']; ?></td>
                        <td><?php echo htmlspecialchars($borrowing['username']); ?></td>
                        <td><?php echo htmlspecialchars($borrowing['title']); ?></td>
                        <td><?php echo htmlspecialchars($borrowing['author']); ?></td>
                        <td><?php echo $borrowing['borrow_date']; ?></td>
                        <td>
                            <?php echo $borrowing['due_date']; ?>
                            <?php if ($is_overdue): ?>
                                <span class="badge badge-danger">Overdue</span>
                            <?php endif; ?>
                        </td>
                        <td><?php echo $borrowing['return_date'] ?: '-'; ?></td>
                        <td>
                            <?php if ($borrowing['status'] === 'borrowed'): ?>
                                <span class="badge badge-warning">Borrowed</span>
                            <?php elseif ($borrowing['status'] === 'returned'): ?>
                                <span class="badge badge-success">Returned</span>
                            <?php else: ?>
                                <span class="badge badge-danger"><?php echo ucfirst($borrowing['status']); ?></span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($borrowing['status'] === 'borrowed'): ?>
                                <form method="POST" action="" style="display: inline;">
                                    <input type="hidden" name="borrowing_id" value="<?php echo $borrowing['id']; ?>">
                                    <input type="hidden" name="book_id" value="<?php echo $borrowing['book_id']; ?>">
                                    <button type="submit" name="return_book" class="btn btn-success btn-sm">Mark Returned</button>
                                </form>
                            <?php else: ?>
                                <span>-</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">📖</div>
            <p>No borrowings found.</p>
        </div>
    <?php endif; ?>
</div>

<?php include '../footer.php'; ?>


