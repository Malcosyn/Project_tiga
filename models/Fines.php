<?php
require_once 'config/database.php';

class Fines
{
    private $db;
    private $table = 'fines';

    public function __construct()
    {
        $this->db = new Database();
    }

    public function getAll()
    {
        $query = "SELECT 
                    f.*,
                    br.user_id,
                    br.book_id,
                    br.borrow_date,
                    br.due_date,
                    br.return_date,
                    br.status as borrow_status,
                    u.username,
                    u.email,
                    b.title as book_title,
                    b.author as book_author,
                    b.isbn as book_isbn
                  FROM {$this->table} f
                  INNER JOIN borrowings br ON f.borrowing_id = br.id
                  INNER JOIN users u ON br.user_id = u.id
                  INNER JOIN books b ON br.book_id = b.id
                  ORDER BY 
                    CASE WHEN f.paid = 0 THEN 0 ELSE 1 END,
                    f.created_at DESC";

        $stmt = $this->db->prepare($query);
        $stmt->execute();
        $result = $stmt->get_result();

        $fines = [];
        while ($row = $result->fetch_assoc()) {
            $fines[] = $row;
        }
        $stmt->close();
        return $fines;
    }

    public function markAsPaid($fineId)
    {
        // Hanya update kolom 'paid' karena 'paid_at' tidak ada di tabel
        $query = "UPDATE {$this->table} SET paid = 1 WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('i', $fineId);

        if ($stmt->execute()) {
            $stmt->close();
            return true;
        }
        $stmt->close();
        return false;
    }
}
?>
