<?php
require_once 'models/Book.php';
require_once 'models/Category.php';

$bookModel = new Book();
$categoryModel = new Category();
$categories = $categoryModel->getAll();
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $isbn = trim($_POST['isbn']);
    if (strlen($isbn) > 20) {
        $error = 'ISBN must not exceed 20 characters.';
    } else {
        $data = [
            'title' => $_POST['title'],
            'author' => $_POST['author'],
            'isbn' => $_POST['isbn'],
            'category_id' => $_POST['category_id'],
            'publication_year' => $_POST['publication_year'],
            'quantity' => $_POST['quantity'],
            'available' => $_POST['quantity'],
        ];

        if ($bookModel->create($data)) {
            echo "<script>window.location.href='admin.php?page=books&success=Book added successfully';</script>";
            exit();
        } else {
            $error = 'Failed to add book. Please check if category exists.';
        }
    }
}
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">Add New Book</h5>
        <a href="admin.php?page=books" class="btn btn-secondary btn-sm">
            <i class="bi bi-arrow-left"></i> Back to Books
        </a>
    </div>
    <div class="card-body">
        <?php if ($error): ?>
        <div class="alert alert-danger"><?= $error ?></div>
        <?php endif; ?>

        <form method="POST">
            <div class="row">
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Title *</label>
                        <input type="text" class="form-control" name="title" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Author *</label>
                        <input type="text" class="form-control" name="author" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">ISBN *</label>
                        <input type="text" class="form-control" name="isbn" maxlength="20"
                            placeholder="Max 20 characters" required>
                    </div>
                </div>
                <div class="col-md-6">
                    <div class="mb-3">
                        <label class="form-label">Category *</label>
                        <select class="form-select" name="category_id" required>
                            <option value="">Select Category</option>
                            <?php foreach ($categories as $category): ?>
                            <option value="<?= $category['id'] ?>">
                                <?= htmlspecialchars($category['name']) ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <small class="text-muted">If no categories available, please add categories first</small>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Publication Year *</label>
                        <input type="number" class="form-control" name="publication_year" min="1900"
                            max="<?= date('Y') ?>" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Quantity *</label>
                        <input type="number" class="form-control" name="quantity" required min="1">
                    </div>
                </div>
            </div>
            <button type="submit" class="btn btn-primary">
                <i class="bi bi-plus-circle"></i> Add Book
            </button>
            <a href="admin.php?page=books" class="btn btn-secondary">Cancel</a>
        </form>
    </div>
</div>
