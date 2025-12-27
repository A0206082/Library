<?php
require_once 'database.php';
require_once 'auth.php';

$pageTitle = 'My Books - Library Management System';
include 'header.php';

requireLogin();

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
        // Update available count
        $conn->query("UPDATE books SET available = available + 1 WHERE id = $book_id");
        
        $book = $conn->query("SELECT title FROM books WHERE id = $book_id")->fetch_assoc();
        logActivity('return', "Returned book: {$book['title']}");
        $message = '<div class="alert alert-success">Book returned successfully!</div>';
    } else {
        $message = '<div class="alert alert-error">Failed to return book. Please try again.</div>';
    }
    $stmt->close();
}

$user_id = $_SESSION['user_id'];

// Get active borrowings
$borrowings = $conn->query("
    SELECT b.*, bk.title, bk.author, bk.id as book_id
    FROM borrowings b
    JOIN books bk ON b.book_id = bk.id
    WHERE b.user_id = $user_id AND b.status = 'borrowed'
    ORDER BY b.due_date ASC
");

// Get borrowing history
$history = $conn->query("
    SELECT b.*, bk.title, bk.author
    FROM borrowings b
    JOIN books bk ON b.book_id = bk.id
    WHERE b.user_id = $user_id AND b.status = 'returned'
    ORDER BY b.return_date DESC
    LIMIT 20
");

$conn->close();
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">My Borrowed Books</h2>
    </div>
    
    <?php echo $message; ?>
    
    <?php if ($borrowings->num_rows > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Borrow Date</th>
                    <th>Due Date</th>
                    <th>Status</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($borrowing = $borrowings->fetch_assoc()): ?>
                    <?php
                    $due_date = new DateTime($borrowing['due_date']);
                    $today = new DateTime();
                    $is_overdue = $due_date < $today;
                    ?>
                    <tr>
                        <td><?php echo htmlspecialchars($borrowing['title']); ?></td>
                        <td><?php echo htmlspecialchars($borrowing['author']); ?></td>
                        <td><?php echo $borrowing['borrow_date']; ?></td>
                        <td>
                            <?php echo $borrowing['due_date']; ?>
                            <?php if ($is_overdue): ?>
                                <span class="badge badge-danger">Overdue</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge badge-warning">Borrowed</span>
                        </td>
                        <td>
                            <form method="POST" action="" style="display: inline;">
                                <input type="hidden" name="borrowing_id" value="<?php echo $borrowing['id']; ?>">
                                <input type="hidden" name="book_id" value="<?php echo $borrowing['book_id']; ?>">
                                <button type="submit" name="return_book" class="btn btn-success btn-sm">Return</button>
                            </form>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">📖</div>
            <p>You don't have any borrowed books at the moment.</p>
            <a href="/books.php" class="btn btn-primary" style="margin-top: 1rem;">Browse Books</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($history->num_rows > 0): ?>
    <div class="card">
        <div class="card-header">
            <h2 class="card-title">Borrowing History</h2>
        </div>
        <table class="table">
            <thead>
                <tr>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Borrow Date</th>
                    <th>Return Date</th>
                    <th>Status</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($item = $history->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo htmlspecialchars($item['title']); ?></td>
                        <td><?php echo htmlspecialchars($item['author']); ?></td>
                        <td><?php echo $item['borrow_date']; ?></td>
                        <td><?php echo $item['return_date']; ?></td>
                        <td><span class="badge badge-success">Returned</span></td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    </div>
<?php endif; ?>

<?php include 'footer.php'; ?>


