<?php
require_once 'database.php';
require_once 'auth.php';

$pageTitle = 'Home - Library Management System';
include 'header.php';

$conn = getDBConnection();

// Get statistics
$totalBooks = $conn->query("SELECT COUNT(*) as count FROM books")->fetch_assoc()['count'];
$availableBooks = $conn->query("SELECT SUM(available) as count FROM books")->fetch_assoc()['count'];
$totalUsers = $conn->query("SELECT COUNT(*) as count FROM users WHERE role = 'user'")->fetch_assoc()['count'];
$activeBorrowings = $conn->query("SELECT COUNT(*) as count FROM borrowings WHERE status = 'borrowed'")->fetch_assoc()['count'];

// Get recent books
$recentBooks = $conn->query("SELECT * FROM books ORDER BY created_at DESC LIMIT 6");

$conn->close();
?>

<div class="card">
    <div class="card-header">
        <h1 class="card-title">Welcome to Library Management System</h1>
    </div>
    <p>Manage your library efficiently with our comprehensive system. Browse books, track borrowings, and maintain your collection.</p>
</div>

<div class="stats-grid">
    <div class="stat-card">
        <div class="stat-value"><?php echo $totalBooks; ?></div>
        <div class="stat-label">Total Books</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $availableBooks ?? 0; ?></div>
        <div class="stat-label">Available Books</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $totalUsers; ?></div>
        <div class="stat-label">Registered Users</div>
    </div>
    <div class="stat-card">
        <div class="stat-value"><?php echo $activeBorrowings; ?></div>
        <div class="stat-label">Active Borrowings</div>
    </div>
</div>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Recent Books</h2>
    </div>
    <?php if ($recentBooks->num_rows > 0): ?>
        <div class="grid">
            <?php while ($book = $recentBooks->fetch_assoc()): ?>
                <div class="book-card">
                    <div class="book-title"><?php echo htmlspecialchars($book['title']); ?></div>
                    <div class="book-author">by <?php echo htmlspecialchars($book['author']); ?></div>
                    <?php if ($book['category']): ?>
                        <div class="book-meta">Category: <?php echo htmlspecialchars($book['category']); ?></div>
                    <?php endif; ?>
                    <div class="book-meta">
                        Available: <span class="badge <?php echo $book['available'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                            <?php echo $book['available']; ?>
                        </span>
                    </div>
                    <?php if (isLoggedIn()): ?>
                        <div style="margin-top: 1rem;">
                            <a href="/books.php?id=<?php echo $book['id']; ?>" class="btn btn-primary btn-sm">View Details</a>
                        </div>
                    <?php endif; ?>
                </div>
            <?php endwhile; ?>
        </div>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">📚</div>
            <p>No books available yet.</p>
        </div>
    <?php endif; ?>
</div>

<?php include 'footer.php'; ?>


