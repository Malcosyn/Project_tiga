<?php
require_once __DIR__ . '/../config/database.php';

class Auth
{
    private $db;
    private $table = 'users';

    public function __construct()
    {
        $this->db = new Database();
    }

    // Register new user
    public function register($username, $email, $password, $role = 'user')
    {
        // Validate input
        if (empty($username) || empty($email) || empty($password)) {
            return ['success' => false, 'message' => 'All fields are required'];
        }

        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        if (strlen($password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters'];
        }

        // Check if username or email already exists
        if ($this->userExists($username, $email)) {
            return ['success' => false, 'message' => 'Username or email already exists'];
        }

        // Hash password
        $hashedPassword = password_hash($password, PASSWORD_DEFAULT);

        // Insert user
        $query = "INSERT INTO {$this->table} (username, email, password, role) VALUES (?, ?, ?, ?)";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('ssss', $username, $email, $hashedPassword, $role);

        if ($stmt->execute()) {
            $stmt->close();
            return ['success' => true, 'message' => 'Registration successful'];
        } else {
            $stmt->close();
            return ['success' => false, 'message' => 'Registration failed'];
        }
    }

    // Check if user exists
    private function userExists($username, $email)
    {
        $query = "SELECT id FROM {$this->table} WHERE username = ? OR email = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('ss', $username, $email);
        $stmt->execute();
        $result = $stmt->get_result();
        $exists = $result->num_rows > 0;
        $stmt->close();
        return $exists;
    }

    // Login user
    public function login($username, $password)
    {
        error_log('=== LOGIN DEBUG ===');
        error_log("Input: $username, Password: $password");

        $query = "SELECT id, username, email, password, role FROM {$this->table} WHERE username = ? OR email = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param('ss', $username, $username);
        $stmt->execute();
        $result = $stmt->get_result();

        error_log('Found rows: ' . $result->num_rows);

        if ($result->num_rows === 1) {
            $user = $result->fetch_assoc();
            error_log('User: ' . print_r($user, true));

            // Temporary: Check both hashed and plain text passwords
            $passwordValid = password_verify($password, $user['password']) || $password === $user['password'];
            error_log('Password valid: ' . ($passwordValid ? 'YES' : 'NO'));

            if ($passwordValid) {
                if (session_status() === PHP_SESSION_NONE) {
                    session_start();
                }
                $_SESSION['user_id'] = $user['id'];
                $_SESSION['username'] = $user['username'];
                $_SESSION['email'] = $user['email'];
                $_SESSION['role'] = $user['role'];

                $stmt->close();
                return ['success' => true, 'message' => 'Login successful', 'role' => $user['role']];
            }
        }

        $stmt->close();
        return ['success' => false, 'message' => 'Invalid username or password'];
    }
    // Check if user is authenticated and is admin
    function requireAdmin()
    {
        if (!isset($_SESSION['user_id'])) {
            header('Location: auth/login.php');
            exit();
        }

        if ($_SESSION['role'] !== 'admin') {
            header('Location: ../index.php'); // atau halaman user dashboard
            exit();
        }
    }

    // Logout user
    public function logout()
    {
        // Clear session data without starting new session
        if (session_status() === PHP_SESSION_ACTIVE) {
            $_SESSION = [];
            session_destroy();
        }

        // Clear session cookie
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
        }

        return ['success' => true, 'message' => 'Logout successful'];
    }

    public function __destruct()
    {
        $this->db->close();
    }
}
?>
