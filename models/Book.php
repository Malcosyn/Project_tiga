<?php
require_once 'config/database.php';

class Book
{
    private $db;
    private $table = 'books';

    public function __construct()
    {
        $this->db = new Database();
    }

    // Create a new book
    public function create($data)
    {
        $query = "INSERT INTO {$this->table} (title, author, isbn, category_id, publication_year, quantity, available) VALUES (?, ?, ?, ?, ?, ?, ?)";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('sssiiii', $data['title'], $data['author'], $data['isbn'], $data['category_id'], $data['publication_year'], $data['quantity'], $data['available']);

        if ($stmt->execute()) {
            $stmt->close();
            return true;
        } else {
            $stmt->close();
            return false;
        }
    }

    // Get all books
    public function getAll()
    {
        $query = "SELECT * FROM {$this->table} ORDER BY id DESC";
        $result = $this->db->conn->query($query);

        $books = [];
        while ($row = $result->fetch_assoc()) {
            $books[] = $row;
        }
        return $books;
    }

    // Get book by ID
    public function getById($id)
    {
        $query = "SELECT * FROM {$this->table} WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $id);
        $stmt->execute();

        $result = $stmt->get_result();
        $book = $result->fetch_assoc();
        $stmt->close();
        return $book;
    }

    // Update book by ID
    public function update($id, $data)
    {
        $query = "UPDATE {$this->table} SET title = ?, author = ?, isbn = ?, category_id = ?, publication_year = ?, quantity = ?, available = ? WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('sssiiiii', $data['title'], $data['author'], $data['isbn'], $data['category_id'], $data['publication_year'], $data['quantity'], $data['available'], $id);

        if ($stmt->execute()) {
            $stmt->close();
            return true;
        } else {
            $stmt->close();
            return false;
        }
    }

    public function delete($id)
    {
        // Start transaction
        $this->db->conn->begin_transaction();

        try {
            // First delete related borrowing records
            $deleteBorrowings = $this->db->prepare('DELETE FROM borrowings WHERE book_id = ?');
            if (!$deleteBorrowings) {
                throw new Exception('Prepare failed: ' . $this->db->conn->error);
            }
            $deleteBorrowings->bind_param('i', $id);
            $deleteBorrowings->execute();
            $deleteBorrowings->close();

            // Then delete the book
            $stmt = $this->db->prepare("DELETE FROM {$this->table} WHERE id = ?");
            if (!$stmt) {
                throw new Exception('Prepare failed: ' . $this->db->conn->error);
            }
            $stmt->bind_param('i', $id);

            if ($stmt->execute()) {
                $stmt->close();
                $this->db->conn->commit();
                return true;
            } else {
                throw new Exception('Error deleting book: ' . $stmt->error);
            }
        } catch (Exception $e) {
            $this->db->conn->rollback();
            throw $e;
        }
    }
    

    // Search books by title, author, or ISBN
    public function search($keyword)
    {
        $query = "SELECT * FROM {$this->table} WHERE title LIKE ? OR author LIKE ? OR isbn LIKE ? ORDER BY id DESC";
        $stmt = $this->db->prepare($query);
        $searchTerm = "%{$keyword}%";
        $stmt->bind_param('sss', $searchTerm, $searchTerm, $searchTerm);
        $stmt->execute();

        $result = $stmt->get_result();
        $books = [];
        while ($row = $result->fetch_assoc()) {
            $books[] = $row;
        }
        $stmt->close();
        return $books;
    }

    // Get available books
    public function getAvailable()
    {
        $query = "SELECT * FROM {$this->table} WHERE available > 0 ORDER BY title";
        $result = $this->db->conn->query($query);

        $books = [];
        while ($row = $result->fetch_assoc()) {
            $books[] = $row;
        }
        return $books;
    }

    public function __destruct()
    {
        $this->db->close();
    }
}
?>
