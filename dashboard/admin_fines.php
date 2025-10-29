<?php
require_once 'config/database.php';
require_once 'models/Fines.php';

// Handle actions
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {
    $finesModel = new Fines();

    if ($_POST['action'] === 'mark_paid' && isset($_POST['fine_id'])) {
        $fineId = (int) $_POST['fine_id'];

        if ($finesModel->markAsPaid($fineId)) {
            $_SESSION['message'] = 'Fine marked as paid successfully!';
        } else {
            $_SESSION['error'] = 'Failed to mark fine as paid.';
        }

        echo "<script>window.location.href = 'admin.php?page=fines';</script>";
        exit();
    }
}

// Get all fines
$finesModel = new Fines();
$fines = $finesModel->getAll();

// Check for session messages
$message = $_SESSION['message'] ?? null;
$error = $_SESSION['error'] ?? null;

// Clear the messages after displaying
unset($_SESSION['message']);
unset($_SESSION['error']);
?>

<div class="container-fluid py-4">
    <div class="card">
        <div class="card-header d-flex justify-content-between align-items-center">
            <h5 class="mb-0">User Fines List</h5>
        </div>
        <div class="card-body">
            <!-- Success/Error Messages -->
            <?php if ($message): ?>
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle"></i> <?= htmlspecialchars($message) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <?php if ($error): ?>
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-circle"></i> <?= htmlspecialchars($error) ?>
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
            <?php endif; ?>

            <div class="table-responsive">
                <table class="table table-striped table-hover">
                    <thead class="table-dark">
                        <tr>
                            <th>No</th>
                            <th>User Name</th>
                            <th>Book Title</th>
                            <th>Fine Amount</th>
                            <th>Reason</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($fines)): ?>
                        <tr>
                            <td colspan="7" class="text-center text-muted py-4">
                                <i class="bi bi-inbox"></i> No fines found
                            </td>
                        </tr>
                        <?php else: ?>
                        <?php $counter = 1; ?>
                        <?php foreach ($fines as $fine): ?>
                        <tr>
                            <td><?= $counter++ ?></td>
                            <td>
                                <strong><?= htmlspecialchars($fine['username']) ?></strong>
                                <?php if (!empty($fine['email'])): ?>
                                <br><small class="text-muted"><?= htmlspecialchars($fine['email']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?= htmlspecialchars($fine['book_title']) ?>
                                <?php if (!empty($fine['book_author'])): ?>
                                <br><small class="text-muted">by <?= htmlspecialchars($fine['book_author']) ?></small>
                                <?php endif; ?>
                            </td>
                            <td>
                                <strong class="text-danger">Rp
                                    <?= number_format($fine['amount'], 0, ',', '.') ?></strong>
                            </td>
                            <td><?= htmlspecialchars($fine['reason']) ?></td>
                            <td>
                                <!-- Gunakan kolom 'paid' bukan 'status' -->
                                <span class="badge bg-<?= $fine['paid'] ? 'success' : 'warning' ?>">
                                    <?php if ($fine['paid']): ?>
                                    <i class="bi bi-check-circle"></i> Paid
                                    <?php else: ?>
                                    <i class="bi bi-clock"></i> Unpaid
                                    <?php endif; ?>
                                </span>
                            </td>
                            <td>
                                <div class="btn-group btn-group-sm" role="group">
                                    <?php if (!$fine['paid']): ?>
                                    <form method="POST" class="d-inline">
                                        <input type="hidden" name="action" value="mark_paid">
                                        <input type="hidden" name="fine_id" value="<?= $fine['id'] ?>">
                                        <button type="submit" class="btn btn-outline-success"
                                            onclick="return confirm('Are you sure you want to mark this fine as paid?')">
                                            <i class="bi bi-check-circle"></i> Mark Paid
                                        </button>
                                    </form>
                                    <?php else: ?>
                                    <span class="text-success">Already Paid</span>
                                    <?php endif; ?>
                                </div>
                            </td>
                        </tr>
                        <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
