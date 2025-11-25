<?php
class Database {
    private $host = 'mysql';
    private $username = 'root';
    private $password = 'password';
    private $database = 'libraryDb';
    public $conn;
    
    public function __construct() {
        $this->conn = new mysqli($this->host, $this->username, $this->password, $this->database);
        
        if ($this->conn->connect_error) {
            die("Connection failed: " . $this->conn->connect_error);
        }
    }
    
    public function prepare($query) {
        return $this->conn->prepare($query);
    }
    
    public function close() {
        $this->conn->close();
    }
}

define('ROLE_ADMIN', 'admin');
define('ROLE_USER', 'user');
?>