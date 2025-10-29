<?php
require_once 'models/Borrow.php';

// Inisialisasi model di awal
$borrowModel = new Borrow();

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    // Handle return book
    if (isset($_POST['mark_returned'])) {
        $borrowingId = $_POST['borrowing_id'];

        try {
            $result = $borrowModel->markAsReturned($borrowingId);

            if ($result['success']) {
                if ($result['fine_amount'] > 0) {
                    $_SESSION['message'] = 'Book returned successfully! Fine applied: Rp ' . number_format($result['fine_amount'], 0, ',', '.');
                } else {
                    $_SESSION['message'] = 'Book returned successfully!';
                }
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = $result['message'];
                $_SESSION['message_type'] = 'error';
            }
        } catch (Exception $e) {
            $_SESSION['message'] = $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }

        echo "<script>window.location.href = 'admin.php?page=borrowed';</script>";
        exit();
    }

    // Handle delete record - PASTIKAN $borrowModel SUDAH TERDEFINISI
    if (isset($_POST['delete_record']) && isset($_POST['borrowing_id'])) {
        $borrowingId = $_POST['borrowing_id'];

        try {
            $result = $borrowModel->deleteBorrowingRecord($borrowingId);

            if ($result) {
                $_SESSION['message'] = 'Borrowing record deleted successfully!';
                $_SESSION['message_type'] = 'success';
            } else {
                $_SESSION['message'] = 'Failed to delete borrowing record.';
                $_SESSION['message_type'] = 'error';
            }
        } catch (Exception $e) {
            $_SESSION['message'] = $e->getMessage();
            $_SESSION['message_type'] = 'error';
        }

        echo "<script>window.location.href = 'admin.php?page=borrowed';</script>";
        exit();
    }
}

// Get all borrows
$borrows = $borrowModel->getAll();

$usersBorrows = [];
foreach ($borrows as $borrow) {
    $userId = $borrow['user_id'];
    if (!isset($usersBorrows[$userId])) {
        $usersBorrows[$userId] = [
            'user_info' => [
                'id' => $userId,
                'username' => $borrow['username'],
                'email' => $borrow['email'] ?? '',
            ],
            'borrows' => [],
        ];
    }
    $usersBorrows[$userId]['borrows'][] = $borrow;
}
?>

<div class="card">
    <div class="card-header">
        <h5 class="mb-0">Borrowed Books by Users</h5>
    </div>
    <div class="card-body">

        <?php if (isset($_SESSION['message'])): ?>
        <div class="alert alert-<?= $_SESSION['message_type'] == 'success' ? 'success' : 'danger' ?> alert-dismissible fade show"
            role="alert">
            <?= $_SESSION['message'] ?>
            <button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>
        </div>
        <?php unset($_SESSION['message']); ?>
        <?php endif; ?>

        <div class="table-responsive">
            <table class="table table-striped table-hover">
                <thead class="table-dark">
                    <tr>
                        <th style="width: 5%;"></th>
                        <th style="width: 25%;">Borrower</th>
                        <th style="width: 15%;">Total Books</th>
                        <th style="width: 15%;">Borrowed</th>
                        <th style="width: 15%;">Overdue</th>
                        <th style="width: 25%;">Status</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (count($usersBorrows) > 0): ?>
                    <?php foreach ($usersBorrows as $userId => $userData): 
                            $user = $userData['user_info'];
                            $userBorrows = $userData['borrows'];
                            $totalBooks = count($userBorrows);
                            $borrowedCount = 0;
                            $overdueCount = 0;
                            
                            foreach ($userBorrows as $borrow) {
                                if ($borrow['status'] === 'borrowed') {
                                    $borrowedCount++;
                                    if (strtotime($borrow['due_date']) < time()) {
                                        $overdueCount++;
                                    }
                                }
                            }
                        ?>
                    <tr class="user-row" data-user-id="<?= $userId ?>" style="cursor: pointer;">
                        <td>
                            <i class="bi bi-chevron-down expand-icon"></i>
                        </td>
                        <td>
                            <strong><?= htmlspecialchars($user['username']) ?></strong>
                            <?php if (!empty($user['email'])): ?>
                            <br><small class="text-muted"><?= $user['email'] ?></small>
                            <?php endif; ?>
                        </td>
                        <td>
                            <span class="badge bg-primary"><?= $totalBooks ?></span>
                        </td>
                        <td>
                            <span class="badge bg-warning"><?= $borrowedCount ?></span>
                        </td>
                        <td>
                            <?php if ($overdueCount > 0): ?>
                            <span class="badge bg-danger"><?= $overdueCount ?> overdue</span>
                            <?php else: ?>
                            <span class="badge bg-success">No overdue</span>
                            <?php endif; ?>
                        </td>
                        <td>
                            <?php if ($borrowedCount > 0): ?>
                            <?php if ($overdueCount > 0): ?>
                            <span class="badge bg-danger">Has Overdue</span>
                            <?php else: ?>
                            <span class="badge bg-warning">Active Borrower</span>
                            <?php endif; ?>
                            <?php else: ?>
                            <span class="badge bg-secondary">All Returned</span>
                            <?php endif; ?>
                        </td>
                    </tr>
                    <tr class="books-detail-row" id="books-<?= $userId ?>" style="display: none;">
                        <td colspan="6" class="p-0">
                            <div class="books-detail-content p-3 bg-light">
                                <h6 class="mb-3">Books borrowed by <?= htmlspecialchars($user['username']) ?>:</h6>
                                <div class="table-responsive">
                                    <table class="table table-sm table-bordered">
                                        <thead class="table-secondary">
                                            <tr>
                                                <th>Book Title</th>
                                                <th>Author</th>
                                                <th>Borrow Date</th>
                                                <th>Due Date</th>
                                                <th>Return Date</th>
                                                <th>Status</th>
                                                <th>Action</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            <?php foreach ($userBorrows as $borrow): 
                                                $isOverdue = (strtotime($borrow['due_date']) < time() && $borrow['status'] === 'borrowed');
                                                $fine = $borrowModel->calculateFine($borrow['id']);
                                                $displayStatus = $isOverdue ? 'Overdue' : $borrow['status'];
                                            ?>
                                            <tr>
                                                <td>
                                                    <strong><?= htmlspecialchars($borrow['title']) ?></strong>
                                                    <?php if (isset($borrow['isbn'])): ?>
                                                    <br><small class="text-muted">ISBN: <?= $borrow['isbn'] ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td><?= htmlspecialchars($borrow['author']) ?></td>
                                                <td><?= date('M d, Y', strtotime($borrow['borrow_date'])) ?></td>
                                                <td>
                                                    <?= date('M d, Y', strtotime($borrow['due_date'])) ?>
                                                    <?php if ($isOverdue): ?>
                                                    <span class="badge bg-danger ms-1">Overdue</span>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?= $borrow['return_date'] ? date('M d, Y', strtotime($borrow['return_date'])) : '-' ?>
                                                </td>
                                                <td>
                                                    <?php
                                                    $statusClass = 'secondary';
                                                    if ($displayStatus === 'borrowed') {
                                                        $statusClass = 'warning';
                                                    }
                                                    if ($displayStatus === 'returned') {
                                                        $statusClass = 'success';
                                                    }
                                                    if ($displayStatus === 'Overdue') {
                                                        $statusClass = 'danger';
                                                    }
                                                    ?>
                                                    <span class="badge bg-<?= $statusClass ?>">
                                                        <?= ucfirst($displayStatus) ?>
                                                    </span>
                                                    <?php if ($fine > 0 && $borrow['status'] === 'borrowed'): ?>
                                                    <br><small class="text-danger">Fine: Rp
                                                        <?= number_format($fine, 0, ',', '.') ?></small>
                                                    <?php endif; ?>
                                                </td>
                                                <td>
                                                    <?php if ($borrow['status'] === 'borrowed'): ?>
                                                    <button type="button" class="btn btn-info btn-sm"
                                                        onclick="showReturnDialog(<?= $borrow['id'] ?>, '<?= htmlspecialchars($borrow['title']) ?>', <?= $fine ?>)">
                                                        Return Book
                                                    </button>
                                                    <?php else: ?>
                                                    <?php
                                                    // Check if this borrowing has unpaid fines
                                                    $hasUnpaidFines = $borrowModel->hasUnpaidFines($borrow['id']);
                                                    ?>
                                                    <?php if ($hasUnpaidFines): ?>
                                                    <button type="button" class="btn btn-outline-danger btn-sm"
                                                        disabled title="Cannot delete - has unpaid fines">
                                                        <i class="bi bi-exclamation-triangle"></i> Unpaid Fines
                                                    </button>
                                                    <?php else: ?>
                                                    <button type="button" class="btn btn-danger btn-sm"
                                                        onclick="confirmDelete(<?= $borrow['id'] ?>, '<?= htmlspecialchars($borrow['title']) ?>')">
                                                        <i class="bi bi-trash"></i> Delete
                                                    </button>
                                                    <?php endif; ?>
                                                    <?php endif; ?>
                                                </td>
                                            </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                    <?php else: ?>
                    <tr>
                        <td colspan="6" class="text-center py-4">
                            <i class="bi bi-inbox display-4 text-muted"></i>
                            <h5 class="text-muted mt-3">No borrowing records found</h5>
                        </td>
                    </tr>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Return Confirmation Modal -->
<div class="modal fade" id="returnModal" tabindex="-1" aria-labelledby="returnModalLabel" aria-hidden="true">
    <div class="modal-dialog">
        <div class="modal-content">
            <div class="modal-header">
                <h5 class="modal-title" id="returnModalLabel">Confirm Book Return</h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <p>You are about to mark <strong id="bookTitle"></strong> as returned.</p>
                <div id="fineInfo" style="display: none;">
                    <div class="alert alert-warning">
                        <h6>Fine Summary:</h6>
                        <p>This book is overdue and will incur a fine.</p>
                        <p><strong>Total Fine: <span id="totalFine" class="text-danger"></span></strong></p>
                        <small class="text-muted">Fine will be automatically added to fines table.</small>
                    </div>
                </div>
                <div id="noFineInfo" style="display: none;">
                    <div class="alert alert-success">
                        No fines will be applied for this return.
                    </div>
                </div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <form method="POST" id="returnForm" style="display: inline;">
                    <input type="hidden" name="borrowing_id" id="borrowingId">
                    <button type="submit" name="mark_returned" class="btn btn-primary">Confirm Return</button>
                </form>
            </div>
        </div>
    </div>
</div>

<style>
    .user-row:hover {
        background-color: #f8f9fa !important;
    }

    .expand-icon {
        transition: transform 0.3s ease;
    }

    .user-row.expanded .expand-icon {
        transform: rotate(180deg);
    }

    .books-detail-content {
        border-top: 2px solid #dee2e6;
        border-bottom: 2px solid #dee2e6;
    }
</style>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        const userRows = document.querySelectorAll('.user-row');
        userRows.forEach(row => {
            row.addEventListener('click', function() {
                const userId = this.getAttribute('data-user-id');
                const detailRow = document.getElementById('books-' + userId);
                const expandIcon = this.querySelector('.expand-icon');
                if (detailRow.style.display === 'none') {
                    detailRow.style.display = 'table-row';
                    this.classList.add('expanded');
                } else {
                    detailRow.style.display = 'none';
                    this.classList.remove('expanded');
                }
            });
        });
    });

    function showReturnDialog(borrowingId, bookTitle, fineAmount) {
        document.getElementById('bookTitle').textContent = bookTitle;
        document.getElementById('borrowingId').value = borrowingId;

        if (fineAmount > 0) {
            document.getElementById('fineInfo').style.display = 'block';
            document.getElementById('noFineInfo').style.display = 'none';
            document.getElementById('totalFine').textContent = 'Rp ' + fineAmount.toLocaleString('id-ID');
        } else {
            document.getElementById('fineInfo').style.display = 'none';
            document.getElementById('noFineInfo').style.display = 'block';
        }

        const returnModal = new bootstrap.Modal(document.getElementById('returnModal'));
        returnModal.show();
    }

    function confirmDelete(borrowingId, bookTitle) {
        if (confirm(
                `Are you sure you want to delete the borrowing record for "${bookTitle}"? This will also delete any associated paid fines. This action cannot be undone.`
            )) {
            // Create form submission for delete
            const form = document.createElement('form');
            form.method = 'POST';
            form.action = 'admin.php?page=borrowed';

            const actionInput = document.createElement('input');
            actionInput.type = 'hidden';
            actionInput.name = 'delete_record';
            actionInput.value = '1';

            const idInput = document.createElement('input');
            idInput.type = 'hidden';
            idInput.name = 'borrowing_id';
            idInput.value = borrowingId;

            form.appendChild(actionInput);
            form.appendChild(idInput);
            document.body.appendChild(form);
            form.submit();
        }
    }
</script>
