<?php
// session_start();
require_once 'config/database.php';

class UserRent {
    private $db;
    public $rental_success;
    public $rental_error;
    
    public function __construct() {
        $this->db = new Database();
    }

    // ========== RENTAL PROCESSING ==========
    public function processRental() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['confirm_rent'])) {
            $book_id = intval($_POST['book_id']);
            $user_id = $_SESSION['user_id'];
            
            // Calculate dates
            $borrow_date = date('Y-m-d');
            $due_date = date('Y-m-d', strtotime('+14 days'));
            
            // Use existing database connection
            $conn = $this->db->conn;
            $conn->begin_transaction();
            
            try {
                $check_availability = "SELECT available FROM books WHERE id = ?";
                $stmt = $this->db->prepare($check_availability);
                $stmt->bind_param("i", $book_id);
                $stmt->execute();
                $result = $stmt->get_result();
                $book = $result->fetch_assoc();
                
                if ($book && $book['available'] > 0) {
                    $insert_borrowing = "INSERT INTO borrowings (user_id, book_id, borrow_date, due_date, status) 
                                        VALUES (?, ?, ?, ?, 'borrowed')";
                    $stmt = $this->db->prepare($insert_borrowing);
                    $stmt->bind_param("iiss", $user_id, $book_id, $borrow_date, $due_date);
                    $stmt->execute();
                    
                    $update_book = "UPDATE books SET available = available - 1, borrow_count = borrow_count + 1 
                                   WHERE id = ?";
                    $stmt = $this->db->prepare($update_book);
                    $stmt->bind_param("i", $book_id);
                    $stmt->execute();
                    
                    $conn->commit();
                    $_SESSION['rental_success'] = "Book successfully rented! Due date: " . date('M j, Y', strtotime($due_date));
                    
                    // Redirect to prevent resubmission
                    $search_param = !empty($_POST['search']) ? '?search=' . urlencode($_POST['search']) : '';
                    header("Location: " . $_SERVER['PHP_SELF'] . $search_param);
                    exit();
                } else {
                    $_SESSION['rental_error'] = "Book is no longer available for rental.";
                    header("Location: " . $_SERVER['PHP_SELF']);
                    exit();
                }
            } catch (Exception $e) {
                $conn->rollback();
                $_SESSION['rental_error'] = "Error processing rental: " . $e->getMessage();
                header("Location: " . $_SERVER['PHP_SELF']);
                exit();
            }
        }
    }

    // ========== ALWAYS QUERY DATA (EVEN AFTER POST) ==========
    public function getData() {
        // Handle search/filter - preserve search after POST
        $search = $_GET['search'] ?? '';
        $category = $_GET['category'] ?? '';

        // Query for most borrowed books (ALWAYS run this)
        $mostBorrowedQuery = "SELECT b.*, c.name as category_name 
                             FROM books b 
                             LEFT JOIN categories c ON b.category_id = c.id 
                             ORDER BY b.borrow_count DESC 
                             LIMIT 5";
        $mostBorrowedResult = $this->db->conn->query($mostBorrowedQuery);

        // Build search query (ALWAYS run this)
        $searchQuery = "SELECT b.*, c.name as category_name 
                  FROM books b 
                  LEFT JOIN categories c ON b.category_id = c.id 
                  WHERE 1=1";

        if (!empty($search)) {
            $search = $this->db->conn->real_escape_string($search);
            $searchQuery .= " AND (b.title LIKE '$search%' OR b.author LIKE '$search%')";
        }

        if (!empty($category) && is_numeric($category)) {
            $searchQuery .= " AND b.category_id = $category";
        }

        $searchQuery .= " ORDER BY b.title";
        $result = $this->db->conn->query($searchQuery);

        if (!$mostBorrowedResult || !$result) {
            die("Query error: " . $this->db->conn->error);
        }

        return [
            'mostBorrowedResult' => $mostBorrowedResult,
            'searchResult' => $result,
            'search' => $search
        ];
    }

    // ========== GET SESSION MESSAGES ==========
    public function getSessionMessages() {
        $messages = [];
        
        if (isset($_SESSION['rental_success'])) {
            $messages['success'] = $_SESSION['rental_success'];
            unset($_SESSION['rental_success']);
        }

        if (isset($_SESSION['rental_error'])) {
            $messages['error'] = $_SESSION['rental_error'];
            unset($_SESSION['rental_error']);
        }
        
        return $messages;
    }
}
?>