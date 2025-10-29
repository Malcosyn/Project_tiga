<?php
// require_once '../includes/header.php';
require_once '../models/Book.php';
// checkAuth(ROLE_ADMIN);

if (isset($_GET['id'])) {
    $bookModel = new Book();

    // Check if book exists
    $book = $bookModel->getById($_GET['id']);
    if (!$book) {
        header('Location: ../admin.php?page=books&error=Book not found');
        exit();
    }

    // Delete the book
    if ($bookModel->delete($_GET['id'])) {
        header('Location: ../admin.php?page=books&success=Book deleted successfully');
        exit();
    } else {
        echo "<script>window.location.href='admin.php?page=books&error=Failed to delete book';</script>";
        // header("Location: ../admin.php?page=books&error=Failed to delete book");
        exit();
    }
} else {
    header('Location: ../admin.php?page=books');
    exit();
}
?>
