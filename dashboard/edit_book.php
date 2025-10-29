<?php
// dashboard/edit_book.php (untuk di-include di admin.php)

require_once 'models/Book.php';
require_once 'models/Category.php';

$bookModel = new Book();
$categoryModel = new Category();
$categories = $categoryModel->getAll();
$book = null;
$error = '';

// Get book data if ID is provided
if (isset($_GET['id'])) {
    $book = $bookModel->getById($_GET['id']);
    if (!$book) {
        echo "<script>window.location.href='admin.php?page=books&error=Book not found';</script>";
        exit();
    }
} else {
    echo "<script>window.location.href='admin.php?page=books';</script>";
    exit();
}

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = [
        'title' => $_POST['title'],
        'author' => $_POST['author'],
        'isbn' => $_POST['isbn'],
        'category_id' => $_POST['category_id'],
        'publication_year' => $_POST['publication_year'],
        'quantity' => $_POST['quantity'],
        'available' => $_POST['available'],
    ];

    if ($bookModel->update($_POST['id'], $data)) {
        echo "<script>window.location.href='admin.php?page=books&success=Book updated successfully';</script>";
        exit();
    } else {
        $error = 'Failed to update book. Please check if category exists.';
    }
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Edit Book</h5>
        <a href="admin.php?page=books" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back to Books
        </a>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <?php if ($book): ?>
        <form method="POST">
            <input type="hidden" name="id" value="<?= $book['id'] ?>">

            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" class="form-control" name="title"
                            value="<?= htmlspecialchars($book['title']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Author *</label>
                        <input type="text" class="form-control" name="author"
                            value="<?= htmlspecialchars($book['author']) ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ISBN *</label>
                        <input type="text" class="form-control" name="isbn" value="<?= $book['isbn'] ?>"
                            maxlength="20" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Category *</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>"
                                <?= $category['id'] == $book['category_id'] ? 'selected' : '' ?>>
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Publication Year *</label>
                        <input type="number" class="form-control" name="publication_year"
                            value="<?= $book['publication_year'] ?>" required min="1900" max="<?= date('Y') ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Total Quantity *</label>
                        <input type="number" class="form-control" name="quantity" value="<?= $book['quantity'] ?>"
                            required min="0">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Available Copies *</label>
                        <input type="number" class="form-control" name="available" value="<?= $book['available'] ?>"
                            required min="0" max="<?= $book['quantity'] ?>">
                        <small class="text-muted">Current available: <?= $book['available'] ?> /
                            <?= $book['quantity'] ?></small>
                    </div>
                </div>
            </div>

            <div class="mb-3">
                <label class="form-label">Borrow Count</label>
                <input type="text" class="form-control" value="<?= $book['borrow_count'] ?>" readonly>
            </div>

            <button type="submit" class="btn btn-primary">
                <i class="bi bi-check-circle"></i> Update Book
            </button>
            <a href="admin.php?page=books" class="btn btn-secondary">Cancel</a>
        </form>
        <?php else: ?>
        <div class="alert alert-danger">Book not found</div>
        <?php endif; ?>
    </div>
</div>
