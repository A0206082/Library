<?php
require_once '../database.php';
require_once '../auth.php';

$pageTitle = 'Manage Books - Admin Panel';
requireAdmin();

include '../header.php';

$conn = getDBConnection();
$message = '';

// Handle add/edit/delete
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_book'])) {
        $title = $_POST['title'];
        $author = $_POST['author'];
        $isbn = $_POST['isbn'] ?: null;
        $category = $_POST['category'] ?: null;
        $quantity = intval($_POST['quantity']);
        $description = $_POST['description'] ?: null;
        
        $stmt = $conn->prepare("INSERT INTO books (title, author, isbn, category, quantity, available, description) VALUES (?, ?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("ssssiis", $title, $author, $isbn, $category, $quantity, $quantity, $description);
        
        if ($stmt->execute()) {
            logActivity('add_book', "Added book: $title");
            $message = '<div class="alert alert-success">Book added successfully!</div>';
        } else {
            $message = '<div class="alert alert-error">Failed to add book. ' . $conn->error . '</div>';
        }
        $stmt->close();
    } elseif (isset($_POST['edit_book'])) {
        $id = intval($_POST['book_id']);
        $title = $_POST['title'];
        $author = $_POST['author'];
        $isbn = $_POST['isbn'] ?: null;
        $category = $_POST['category'] ?: null;
        $quantity = intval($_POST['quantity']);
        $description = $_POST['description'] ?: null;
        
        // Get current available count
        $current = $conn->query("SELECT available, quantity FROM books WHERE id = $id")->fetch_assoc();
        $available = $current['available'] + ($quantity - $current['quantity']);
        if ($available < 0) $available = 0;
        
        $stmt = $conn->prepare("UPDATE books SET title = ?, author = ?, isbn = ?, category = ?, quantity = ?, available = ?, description = ? WHERE id = ?");
        $stmt->bind_param("ssssiisi", $title, $author, $isbn, $category, $quantity, $available, $description, $id);
        
        if ($stmt->execute()) {
            logActivity('edit_book', "Edited book: $title");
            $message = '<div class="alert alert-success">Book updated successfully!</div>';
        } else {
            $message = '<div class="alert alert-error">Failed to update book.</div>';
        }
        $stmt->close();
    } elseif (isset($_POST['delete_book'])) {
        $id = intval($_POST['book_id']);
        $book = $conn->query("SELECT title FROM books WHERE id = $id")->fetch_assoc();
        
        $stmt = $conn->prepare("DELETE FROM books WHERE id = ?");
        $stmt->bind_param("i", $id);
        
        if ($stmt->execute()) {
            logActivity('delete_book', "Deleted book: {$book['title']}");
            $message = '<div class="alert alert-success">Book deleted successfully!</div>';
        } else {
            $message = '<div class="alert alert-error">Failed to delete book. It may have active borrowings.</div>';
        }
        $stmt->close();
    }
}

// Get all books
$books = $conn->query("SELECT * FROM books ORDER BY title ASC");

$conn->close();
?>

<div class="card">
    <div class="card-header">
        <h2 class="card-title">Manage Books</h2>
    </div>
    
    <?php echo $message; ?>
    
    <div style="margin-bottom: 2rem;">
        <button onclick="showAddForm()" class="btn btn-success">Add New Book</button>
    </div>
    
    <div id="addForm" style="display: none; margin-bottom: 2rem;">
        <div class="card">
            <div class="card-header">
                <h3>Add New Book</h3>
            </div>
            <form method="POST" action="">
                <div class="form-group">
                    <label>Title *</label>
                    <input type="text" name="title" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>Author *</label>
                    <input type="text" name="author" class="form-control" required>
                </div>
                <div class="form-group">
                    <label>ISBN</label>
                    <input type="text" name="isbn" class="form-control">
                </div>
                <div class="form-group">
                    <label>Category</label>
                    <input type="text" name="category" class="form-control">
                </div>
                <div class="form-group">
                    <label>Quantity *</label>
                    <input type="number" name="quantity" class="form-control" min="0" required>
                </div>
                <div class="form-group">
                    <label>Description</label>
                    <textarea name="description" class="form-control" rows="3"></textarea>
                </div>
                <button type="submit" name="add_book" class="btn btn-primary">Add Book</button>
                <button type="button" onclick="hideAddForm()" class="btn btn-danger">Cancel</button>
            </form>
        </div>
    </div>
    
    <?php if ($books->num_rows > 0): ?>
        <table class="table">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Author</th>
                    <th>Category</th>
                    <th>Available/Total</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php while ($book = $books->fetch_assoc()): ?>
                    <tr>
                        <td><?php echo $book['id']; ?></td>
                        <td><?php echo htmlspecialchars($book['title']); ?></td>
                        <td><?php echo htmlspecialchars($book['author']); ?></td>
                        <td><?php echo htmlspecialchars($book['category'] ?: '-'); ?></td>
                        <td>
                            <span class="badge <?php echo $book['available'] > 0 ? 'badge-success' : 'badge-danger'; ?>">
                                <?php echo $book['available']; ?> / <?php echo $book['quantity']; ?>
                            </span>
                        </td>
                        <td>
                            <div class="action-buttons">
                                <button onclick="showEditForm(<?php echo htmlspecialchars(json_encode($book)); ?>)" class="btn btn-warning btn-sm">Edit</button>
                                <form method="POST" action="" style="display: inline;" onsubmit="return confirm('Are you sure you want to delete this book?');">
                                    <input type="hidden" name="book_id" value="<?php echo $book['id']; ?>">
                                    <button type="submit" name="delete_book" class="btn btn-danger btn-sm">Delete</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                <?php endwhile; ?>
            </tbody>
        </table>
    <?php else: ?>
        <div class="empty-state">
            <div class="empty-state-icon">📚</div>
            <p>No books in the library yet.</p>
        </div>
    <?php endif; ?>
</div>

<div id="editForm" style="display: none; position: fixed; top: 50%; left: 50%; transform: translate(-50%, -50%); background: white; padding: 2rem; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.3); z-index: 1000; max-width: 500px; width: 90%;">
    <div class="card-header">
        <h3>Edit Book</h3>
    </div>
    <form method="POST" action="">
        <input type="hidden" name="book_id" id="edit_book_id">
        <div class="form-group">
            <label>Title *</label>
            <input type="text" name="title" id="edit_title" class="form-control" required>
        </div>
        <div class="form-group">
            <label>Author *</label>
            <input type="text" name="author" id="edit_author" class="form-control" required>
        </div>
        <div class="form-group">
            <label>ISBN</label>
            <input type="text" name="isbn" id="edit_isbn" class="form-control">
        </div>
        <div class="form-group">
            <label>Category</label>
            <input type="text" name="category" id="edit_category" class="form-control">
        </div>
        <div class="form-group">
            <label>Quantity *</label>
            <input type="number" name="quantity" id="edit_quantity" class="form-control" min="0" required>
        </div>
        <div class="form-group">
            <label>Description</label>
            <textarea name="description" id="edit_description" class="form-control" rows="3"></textarea>
        </div>
        <button type="submit" name="edit_book" class="btn btn-primary">Update Book</button>
        <button type="button" onclick="hideEditForm()" class="btn btn-danger">Cancel</button>
    </form>
</div>

<script>
function showAddForm() {
    document.getElementById('addForm').style.display = 'block';
}

function hideAddForm() {
    document.getElementById('addForm').style.display = 'none';
}

function showEditForm(book) {
    document.getElementById('edit_book_id').value = book.id;
    document.getElementById('edit_title').value = book.title;
    document.getElementById('edit_author').value = book.author;
    document.getElementById('edit_isbn').value = book.isbn || '';
    document.getElementById('edit_category').value = book.category || '';
    document.getElementById('edit_quantity').value = book.quantity;
    document.getElementById('edit_description').value = book.description || '';
    document.getElementById('editForm').style.display = 'block';
}

function hideEditForm() {
    document.getElementById('editForm').style.display = 'none';
}
</script>

<?php include '../footer.php'; ?>


