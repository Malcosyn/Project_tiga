<?php
require_once 'models/Book.php';
// checkAuth(ROLE_ADMIN);

$bookModel = new Book();

// Handle search
$search = $_GET['search'] ?? '';
if ($search) {
    $books = $bookModel->search($search);
} else {
    $books = $bookModel->getAll();
}

// Handle success/error messages from actions
$success = $_GET['success'] ?? '';
$error = $_GET['error'] ?? '';
?>

<div class="card">
    <div class="card-header d-flex justify-content-between align-items-center">
        <h5 class="mb-0">All Books</h5>
        <a href="admin.php?page=books&action=add" class="btn btn-primary btn-sm">
            <i class="bi bi-plus-circle"></i> Add Book
        </a>
    </div>
    <div class="card-body">
        <!-- Success/Error Messages -->
        <?php if ($success): ?>
        <div class="alert alert-success alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($success) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <?php if ($error): ?>
        <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <?= htmlspecialchars($error) ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
        </div>
        <?php endif; ?>

        <!-- Search Bar -->
        <div class="row mb-4">
            <div class="col-md-6">
                <form method="GET" action="" class="d-flex">
                    <input type="hidden" name="page" value="books">
                    <div class="input-group">
                        <input type="text" class="form-control" name="search"
                            placeholder="Search books by title, author, or ISBN..."
                            value="<?= htmlspecialchars($search) ?>" aria-label="Search books">
                        <button class="btn btn-outline-primary" type="submit">
                            <i class="bi bi-search"></i> Search
                        </button>
                        <?php if ($search): ?>
                        <button class="btn btn-outline-secondary" type="button"
                            onclick="window.location='admin.php?page=books'">
                            <i class="bi bi-x-circle"></i> Clear
                        </button>
                        <?php endif; ?>
                    </div>
                </form>
            </div>
            <div class="col-md-6 text-end">
                <div class="text-muted">
                    <i class="bi bi-info-circle"></i>
                    Found <?= count($books) ?> book(s)
                    <?php if ($search): ?>
                    for "<?= htmlspecialchars($search) ?>"
                    <?php endif; ?>
                </div>
            </div>
        </div>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th>No</th>
                        <th>Title</th>
                        <th>Author</th>
                        <th>ISBN</th>
                        <th>Status</th>
                        <th>Quantity</th>
                        <th>Available</th>
                        <th>Action</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($books) > 0): ?>
                    <?php $counter = 1 ?>
                    <?php foreach ($books as $book): ?>
                    <?php
                    $status = $book['available'] > 0 ? 'Available' : 'Borrowed';
                    $warna = $book['available'] > 0 ? 'status-available' : 'status-borrowed';
                    ?>
                    <tr>
                        <td><?= $counter++ ?></td>
                        <td>
                            <strong><?= htmlspecialchars($book['title']) ?></strong>
                            <?php if ($search && stripos($book['title'], $search) !== false): ?>
                            <span class="badge bg-warning text-dark">Match</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= htmlspecialchars($book['author']) ?>
                            <?php if ($search && stripos($book['author'], $search) !== false): ?>
                            <span class="badge bg-warning text-dark">Match</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?= $book['isbn'] ?>
                            <?php if ($search && stripos($book['isbn'], $search) !== false): ?>
                            <span class="badge bg-warning text-dark">Match</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="status-badge <?= $warna ?>">
                                <?= $status ?>
                            </span>
                        </td>
                        <td><?= $book['quantity'] ?></td>
                        <td><?= $book['available'] ?></td>
                        <td>
                            <a href="admin.php?page=books&action=edit&id=<?= $book['id'] ?>"
                                class="btn btn-sm btn-outline-primary">
                                <i class="bi bi-pencil"></i> Edit
                            </a>
                            <a href="admin.php?page=books&action=delete&id=<?= $book['id'] ?>"
                                class="btn btn-sm btn-outline-danger"
                                onclick="return confirm('Are you sure you want to delete this book?')">
                                <i class="bi bi-trash"></i> Delete
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="8" class="text-center">
                            <?php if ($search): ?>
                            <div class="py-4">
                                <i class="bi bi-search display-4 text-muted"></i>
                                <h5 class="text-muted mt-3">No books found</h5>
                                <p class="text-muted">No results found for "<?= htmlspecialchars($search) ?>"</p>
                                <a href="admin.php?page=books" class="btn btn-primary">
                                    <i class="bi bi-arrow-left"></i> Back to All Books
                                </a>
                            </div>
                            <?php else: ?>
                            No books found in the library
                            <?php endif; ?>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
