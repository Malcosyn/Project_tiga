<?php
// session_start();
// Include auth check
require_once 'auth/auth.php';
include 'models/AccountDetail.php';
$auth = new Auth();
$accountDetail = new AccountDetail();

$auth->requireAdmin();

// Handle logout action
if (isset($_GET['action']) && $_GET['action'] === 'logout') {
    $auth = new Auth();
    $result = $auth->logout();
    // Clear buffer and redirect
    ob_end_clean();
    header('Location: auth/login.php');
    exit();
}

$user = $accountDetail->getUserProfile();

$page = $_GET['page'] ?? 'dashboard';
$action = $_GET['action'] ?? '';
$id = $_GET['id'] ?? '';
?>

<!DOCTYPE html>
<html lang="id">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - BukuKita</title>

    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">

    <!-- Bootstrap Icons -->
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.10.0/font/bootstrap-icons.css">

    <!-- Custom CSS -->
    <link rel="stylesheet" href="assets/css/dashboard.css">
</head>

<body class="admin-body">
    <!-- Sidebar -->
    <?php include 'dashboard/admin_sidebar.php'; ?>

    <!-- Main Content -->
    <div class="main-content" id="mainContent">
        <!-- Top Navbar -->
        <nav class="top-navbar" id="topNavbar">
            <div class="nav-left">
                <button class="burger-btn" id="burgerBtn">
                    <i class="bi bi-list"></i>
                </button>
                <h4 class="page-title">
                    <?php
                    switch ($page) {
                        case 'books':
                            if ($action === 'add') {
                                echo 'Add New Book';
                            } elseif ($action === 'edit') {
                                echo 'Edit Book';
                            } else {
                                echo 'Book Management';
                            }
                            break;
                        case 'borrowed':
                            echo 'Borrowed Books';
                            break;
                        case 'fines':
                            echo 'Fines Management';
                            break;
                        default:
                            echo 'Dashboard';
                            break;
                    }
                    ?>
                </h4>
            </div>
            <a href="account_profile.php" class="nav-right">
                <div class="user-info">
                    <span>Welcome, <?php echo htmlspecialchars($user['username']); ?></span>
                    <div class="user-avatar">
                        <i class="bi bi-person-circle"></i>
                    </div>
                </div>
            </a>
        </nav>

        <!-- Page Content -->
        <div class="content-wrapper">
            <?php
            // Load content based on page and action
            if ($page === 'books') {
                if ($action === 'add') {
                    include 'dashboard/add_book.php';
                } elseif ($action === 'edit' && $id) {
                    include 'dashboard/edit_book.php';
                } elseif ($action === 'delete' && $id) {
                    // Handle delete
                    require_once 'models/Book.php';
                    $bookModel = new Book();
            
                    if ($bookModel->delete($id)) {
                        // header('Location: admin.php?page=books&success=Book deleted successfully');
                        echo "<script>window.location.href='admin.php?page=books&success=Book deleted successfully';</script>";
                        exit();
                    } else {
                        // header('Location: admin.php?page=books&error=Failed to delete book');
                        echo "<script>window.location.href='admin.php?page=books&error=Failed to delete book';</script>";
                        exit();
                    }
                } else {
                    include 'dashboard/admin_books.php';
                }
            } elseif ($page === 'borrowed') {
                include 'dashboard/admin_borrowed.php';
            } elseif ($page === 'fines') {
                include 'dashboard/admin_fines.php';
            } elseif ($page === 'categories') {
                include 'dashboard/manage_categories.php';
            } else {
                include 'dashboard/admin_dashboard.php';
            }
            ?>
        </div>
    </div>

    <!-- Bootstrap JS -->
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

    <!-- Custom JS -->
    <script src="assets/js/dashboard.js"></script>
</body>

</html>
