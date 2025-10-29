<?php
session_start();

if (!isset($_SESSION['user_id'])) {
    header("Location: auth/login.php");
    exit();
}

include 'models/UserRent.php'; 

$userRent = new UserRent();

// Process rental first (handles redirects)
$userRent->processRental();

// Get session messages
$messages = $userRent->getSessionMessages();
$rental_success = $messages['success'] ?? '';
$rental_error = $messages['error'] ?? '';

// Get data for display
$data = $userRent->getData();
$mostBorrowedResult = $data['mostBorrowedResult'];
$result = $data['searchResult'];
$search = $data['search'];


?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Document</title>
    <link rel="stylesheet" href="assets/css/user_dashboard.css">
</head>
<body>
    <!-- In your main dashboard file -->
    <nav class="navbar">
        <div class="nav-container">
            <a href="#" class="logo">
                <i class="fas fa-rocket"></i>
                BukuKita
            </a>
            <a href="account_profile.php" class="profile-btn">Profile</a>
        </div>
        <?php if (!empty($rental_success)): ?>
            <div class="alert alert-success"><?= $rental_success ?></div>
        <?php endif; ?>
        
        <?php if (!empty($rental_error)): ?>
            <div class="alert alert-error"><?= $rental_error ?></div>
        <?php endif; ?>
    </nav>

    <div class="container-wrapper">

        <div class="greet-cont">
            <div class="overlay"></div>
            <h1>Welcome to library mangament system for user</h1>
        </div>
        <div class="most-borrowed-cont">
            <h1>⭐️ Most popular book</h1>
            <div class="book-list-cont">
                <?php while ($popularBook = $mostBorrowedResult->fetch_assoc()): ?>
                    <div class="card-cont">
                        <img src="assets/images/library.jpg" alt="<?= htmlspecialchars($popularBook['title']) ?>">
                        <div class="card-body">
                            <h3><?= htmlspecialchars($popularBook['title']) ?></h3>
                            <p class="sub-title">
                                Author          : <?= htmlspecialchars($popularBook['author']) ?><br>
                                Published year  : <?= htmlspecialchars($popularBook['publication_year']) ?><br>
                                Category        : <?= htmlspecialchars($popularBook['category_name']) ?><br>
                                Borrow count    : <?= htmlspecialchars($popularBook['borrow_count']) ?>
                                <br>
                                <br>
                            </p>
                            <button class="rent-btn" 
                                onclick="openBookModal(<?= htmlspecialchars(json_encode($popularBook)) ?>)"
                                <?= ($popularBook['available'] == 0) ? 'disabled' : '' ?>>
                                <?= ($popularBook['available'] == 0) ? 'Out of Stock' : 'Rent' ?>
                            </button>
                        </div>
                    </div>
                <?php endwhile; ?>
            </div>
        </div>

        <div class="Book-cont">
            <h1>📚 Find book</h1>
            <div class="search-container">
                <form method="GET" class="search-bar">
                    <input type="text" name="search" placeholder="Search books..." 
                        value="<?= htmlspecialchars($search) ?>" 
                        class="search-input">
                    <button type="submit" class="search-btn">Search</button>
                </form>
            </div>

            <div class="book-list">
                <?php if ($result->num_rows > 0): ?>
                <?php while ($book = $result->fetch_assoc()): ?>
                <div class="card-cont">
                    <img src="assets/images/library.jpg" alt="<?= htmlspecialchars($book['title']) ?>">
                    <div class="card-body">
                        <h3><?= htmlspecialchars($book['title']) ?></h3>
                        <p class="sub-title">
                            Author : <?= htmlspecialchars($book['author']) ?><br>
                            Published : <?= htmlspecialchars($book['publication_year']) ?><br>
                            Category : <?= htmlspecialchars($book['category_name']) ?><br>
                            Available : <?= htmlspecialchars($book['available']) ?> of <?= htmlspecialchars($book['quantity']) ?>
                        </p>
                        <button class="rent-btn" 
                            onclick="openBookModal(<?= htmlspecialchars(json_encode($book)) ?>)"
                            <?= ($book['available'] == 0) ? 'disabled' : '' ?>>
                            <?= ($book['available'] == 0) ? 'Out of Stock' : 'Rent' ?>
                        </button>
                    </div>
                </div>
                <?php endwhile; ?>
                <?php else: ?>
                <p class='no-match'>No books found matching your criteria.</p>
                <?php endif; ?>
            </div>
        </div>

        <div id="bookModal" class="modal">
            <div class="modal-content">
                <span class="close-btn" onclick="closeBookModal()">&times;</span>
                <div class="modal-body">
                    <div class="modal-book-cover">
                        <img src="assets/images/library.jpg" alt="Book Cover" id="modalBookImage">
                    </div>
                    <div class="modal-book-details">
                        <h2 id="modalBookTitle"></h2>
                        <p id="modalBookAuthor"></p>
                        
                        <div class="book-info-grid">
                            <div class="info-item">
                                <strong>Published Year:</strong>
                                <span id="modalBookYear"></span>
                            </div>
                            <div class="info-item">
                                <strong>Category:</strong>
                                <span id="modalBookCategory"></span>
                            </div>
                            <div class="info-item">
                                <strong>ISBN:</strong>
                                <span id="modalBookISBN"></span>
                            </div>
                            <div class="info-item">
                                <strong>Borrow Count:</strong>
                                <span id="modalBookBorrowCount"></span>
                            </div>
                            <div class="info-item">
                                <strong>Available:</strong>
                                <span id="modalBookAvailable"></span>
                            </div>
                            <div class="info-item">
                                <strong>Total Quantity:</strong>
                                <span id="modalBookQuantity"></span>
                            </div>
                        </div>

                        <form id="rentForm" method="POST" action="">
                            <input type="hidden" name="book_id" id="formBookId">
                            <input type="hidden" name="confirm_rent" value="1">
                            <!-- Add hidden fields to preserve search -->
                            <input type="hidden" name="search" value="<?= htmlspecialchars($search) ?>">
                            
                            <div class="rental-dates">
                                <div class="info-item">
                                    <strong>Borrow Date:</strong>
                                    <span id="modalBorrowDate"></span>
                                </div>
                                <div class="info-item">
                                    <strong>Due Date:</strong>
                                    <span id="modalDueDate"></span>
                                </div>
                            </div>
                            
                            <div class="modal-actions">
                                <button type="submit" class="confirm-rent-btn">Confirm Rent</button>
                                <button type="button" class="cancel-btn" onclick="closeBookModal()">Cancel</button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </div>
    <script src="assets/js/dashboard.js"></script>
</body>
</html>