<?php
require_once 'models/Book.php';
require_once 'models/Fines.php';
require_once 'models/Borrow.php';

$bookModel = new Book();
$borrowModel = new Borrow();
$fineModel = new Fines();
$books = $bookModel->getAll();
$borrow = $borrowModel->getAll();
$fine = $fineModel->getAll();
?>

<div class="row">
    <div class="col-12">
        <div class="welcome-card">
            <h2>Welcome to Admin Dashboard</h2>
            <p>Manage your library system efficiently</p>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon book-icon">
                <i class="bi bi-book"></i>
            </div>
            <div class="stat-info">
                <h3><?= count($books) ?></h3>
                <p>Total Books</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon borrow-icon">
                <i class="bi bi-arrow-up-circle"></i>
            </div>
            <div class="stat-info">
                <h3><?= count($borrow) ?></h3>
                <p>Book Categories</p>
            </div>
        </div>
    </div>
    <div class="col-md-4">
        <div class="stat-card">
            <div class="stat-icon fine-icon">
                <i class="bi bi-exclamation-triangle"></i>
            </div>
            <div class="stat-info">
                <h3><?= count($fine) ?></h3>
                <p>Active Fines</p>
            </div>
        </div>
    </div>
</div>

<div class="row mt-4">
    <div class="col-md-12">
        <div class="card activity-card">
            <div class="card-header">
                <h5>Books</h5>
                <a href="admin.php?page=books" class="btn btn-primary btn-sm">
                    Manage Books
                </a>
            </div>
            <div class="card">
                <div class="card-body">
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
                                </tr>
                            </thead>
                            <tbody>
                                <?php if (count($books) > 0): ?>
                                <?php $counter = 1; ?>
                                <?php foreach ($books as $book): ?>
                                <?php $status = $book['available'] > 0 ? 'Available' : 'Borrowed'; ?>
                                <tr>
                                    <td><?= $counter++ ?></td>
                                    <td><?= htmlspecialchars($book['title']) ?></td>
                                    <td><?= htmlspecialchars($book['author']) ?></td>
                                    <td><?= $book['isbn'] ?></td>
                                    <td>
                                        <span class="status-badge <?= $warna ?>">
                                            <?= $status ?>
                                        </span>
                                    </td>
                                    <td><?= $book['quantity'] ?></td>
                                    <td><?= $book['available'] ?></td>
                                </tr>
                                <?php endforeach; ?>
                                <?php else: ?>
                                <tr>
                                    <td colspan="8" class="text-center">
                                        <?php if ($search): ?>
                                        <div class="py-4">
                                            <i class="bi bi-search display-4 text-muted"></i>
                                            <h5 class="text-muted mt-3">No books found</h5>
                                            <p class="text-muted">No results found for
                                                "<?= htmlspecialchars($search) ?>"</p>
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
        </div>
    </div>
