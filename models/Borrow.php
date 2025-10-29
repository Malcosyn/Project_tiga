<?php
require_once 'config/database.php';

class Borrow
{
    private $db;
    private $table = 'borrowings';
    private $finesTable = 'fines';

    public function __construct()
    {
        $this->db = new Database();
    }

    public function getAll()
    {
        $query = "SELECT br.*, 
                     u.username, 
                     u.email,
                     b.title, 
                     b.author,
                     b.isbn,
                     c.name as category_name
              FROM {$this->table} br
              JOIN users u ON br.user_id = u.id
              JOIN books b ON br.book_id = b.id
              JOIN categories c ON b.category_id = c.id
              ORDER BY br.borrow_date DESC";

        $result = $this->db->conn->query($query);

        $borrows = [];
        while ($row = $result->fetch_assoc()) {
            $borrows[] = $row;
        }
        return $borrows;
    }

    public function getById($id)
    {
        $query = "SELECT br.*, u.username, u.email, b.title, b.author, b.isbn, c.name as category_name
              FROM borrowings br
              JOIN users u ON br.user_id = u.id
              JOIN books b ON br.book_id = b.id
              JOIN categories c ON b.category_id = c.id
              WHERE br.id = ?";

        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $borrow = $result->fetch_assoc();
        $stmt->close();
        return $borrow;
    }

    // Mark book as returned and apply fines if overdue
    public function markAsReturned($borrowingId)
    {
        // Start transaction
        $this->db->conn->begin_transaction();

        try {
            // Get borrowing details first
            $borrowing = $this->getById($borrowingId);
            if (!$borrowing) {
                throw new Exception('Borrowing record not found');
            }

            // Calculate fine if overdue
            $fineAmount = $this->calculateFine($borrowingId);
            $fineId = null;

            // If there's a fine, create fine record
            if ($fineAmount > 0) {
                $fineId = $this->createFineRecord($borrowingId, $fineAmount);
                if (!$fineId) {
                    throw new Exception('Failed to create fine record');
                }
            }

            // Update borrowing status to 'returned' and update availability
            $query = "UPDATE {$this->table} 
                      SET return_date = CURRENT_DATE(), status = 'returned' 
                      WHERE id = ? AND status = 'borrowed'";

            $stmt = $this->db->prepare($query);
            $stmt->bind_param('i', $borrowingId);
            $stmt->execute();
            $affectedRows = $stmt->affected_rows;
            $stmt->close();

            if ($affectedRows > 0) {
                // Update book availability
                $this->updateBookAvailability($borrowingId);
                $this->db->conn->commit();
                return [
                    'success' => true,
                    'fine_amount' => $fineAmount,
                    'fine_id' => $fineId,
                ];
            } else {
                $this->db->conn->rollback();
                return [
                    'success' => false,
                    'message' => 'No records updated. Book may not be in borrowed status.',
                ];
            }
        } catch (Exception $e) {
            $this->db->conn->rollback();
            throw new Exception('Return failed: ' . $e->getMessage());
        }
    }

    // Create fine record in fines table
    private function createFineRecord($borrowingId, $amount)
    {
        $daysLate = $this->getDaysLate($borrowingId);
        $reason = 'Overdue - ' . $daysLate . ' day' . ($daysLate > 1 ? 's' : '') . ' late';

        $query = "INSERT INTO {$this->finesTable} (borrowing_id, amount, reason, paid, created_at) 
                  VALUES (?, ?, ?, 0, NOW())";

        $stmt = $this->db->prepare($query);
        $stmt->bind_param('ids', $borrowingId, $amount, $reason);

        if ($stmt->execute()) {
            $fineId = $stmt->insert_id;
            $stmt->close();
            return $fineId;
        } else {
            $stmt->close();
            return false;
        }
    }

    // Calculate fine for late return
    public function calculateFine($borrowingId)
    {
        $daysLate = $this->getDaysLate($borrowingId);

        if ($daysLate > 0) {
            $finePerDay = 5000; // Rp 5,000 per day late
            return $daysLate * $finePerDay;
        }

        return 0;
    }

    // Get days late for a borrowing
    private function getDaysLate($borrowingId)
    {
        $query = "SELECT due_date, return_date FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $borrowingId);
        $stmt->execute();
        $result = $stmt->get_result();
        $borrowing = $result->fetch_assoc();
        $stmt->close();

        if (!$borrowing) {
            return 0;
        }

        $dueDate = $borrowing['due_date'];
        $currentDate = date('Y-m-d');

        // Calculate days late based on current date
        if (strtotime($currentDate) > strtotime($dueDate)) {
            $due = new DateTime($dueDate);
            $current = new DateTime($currentDate);
            $interval = $due->diff($current);
            return max(0, $interval->days);
        }

        return 0;
    }

    // Update book availability after return
    private function updateBookAvailability($borrowingId)
    {
        // Get book ID from borrowing record
        $getBookId = $this->db->prepare("SELECT book_id FROM {$this->table} WHERE id = ?");
        $getBookId->bind_param('i', $borrowingId);
        $getBookId->execute();
        $result = $getBookId->get_result();
        $row = $result->fetch_assoc();
        $getBookId->close();

        if ($row) {
            $bookId = $row['book_id'];

            // Increase available count
            $updateBook = $this->db->prepare('UPDATE books SET available = available + 1 WHERE id = ?');
            $updateBook->bind_param('i', $bookId);
            $updateBook->execute();
            $updateBook->close();
        }
    }

    /// Delete borrowing record (only if no unpaid fines)
    public function deleteBorrowingRecord($borrowingId)
    {
        // Start transaction
        $this->db->conn->begin_transaction();

        try {
            // Check if there are any unpaid fines associated with this borrowing
            $checkFines = $this->db->prepare('SELECT id, paid FROM fines WHERE borrowing_id = ?');
            $checkFines->bind_param('i', $borrowingId);
            $checkFines->execute();
            $finesResult = $checkFines->get_result();

            $hasUnpaidFines = false;
            while ($fine = $finesResult->fetch_assoc()) {
                if ($fine['paid'] == 0) {
                    $hasUnpaidFines = true;
                    break;
                }
            }
            $checkFines->close();

            if ($hasUnpaidFines) {
                throw new Exception('Cannot delete borrowing record because it has unpaid fines. Please mark fines as paid first.');
            }

            // Get book_id before deleting to update availability if needed
            $getBook = $this->db->prepare('SELECT book_id, status FROM borrowings WHERE id = ?');
            $getBook->bind_param('i', $borrowingId);
            $getBook->execute();
            $bookResult = $getBook->get_result();
            $borrowing = $bookResult->fetch_assoc();

            if (!$borrowing) {
                throw new Exception('Borrowing record not found');
            }

            // Delete associated fines first (if any paid fines exist)
            $deleteFines = $this->db->prepare('DELETE FROM fines WHERE borrowing_id = ?');
            $deleteFines->bind_param('i', $borrowingId);
            $deleteFines->execute();
            $deleteFines->close();

            // Delete the borrowing record
            $deleteQuery = $this->db->prepare('DELETE FROM borrowings WHERE id = ?');
            $deleteQuery->bind_param('i', $borrowingId);
            $deleteQuery->execute();

            if ($deleteQuery->affected_rows > 0) {
                // If the book was still borrowed, increase availability
                if ($borrowing['status'] === 'borrowed') {
                    $updateBook = $this->db->prepare('UPDATE books SET available = available + 1 WHERE id = ?');
                    $updateBook->bind_param('i', $borrowing['book_id']);
                    $updateBook->execute();
                    $updateBook->close();
                }

                $this->db->conn->commit();
                return true;
            } else {
                $this->db->conn->rollback();
                return false;
            }
        } catch (Exception $e) {
            $this->db->conn->rollback();
            throw new Exception('Delete failed: ' . $e->getMessage());
        }
    }

    // Check if borrowing has unpaid fines
    public function hasUnpaidFines($borrowingId)
    {
        $query = 'SELECT COUNT(*) as unpaid_count FROM fines WHERE borrowing_id = ? AND paid = 0';
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $borrowingId);
        $stmt->execute();
        $result = $stmt->get_result();
        $row = $result->fetch_assoc();
        $stmt->close();

        return $row['unpaid_count'] > 0;
    }

    public function __destruct()
    {
        $this->db->close();
    }
}
?>
