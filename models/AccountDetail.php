<?php
session_start();
require_once 'config/database.php';

class AccountDetail {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }

    // ========== GET USER PROFILE DATA ==========
    public function getUserProfile() {
        if (!isset($_SESSION['user_id'])) {
            return ['error' => 'User not logged in'];
        }

        $user_id = $_SESSION['user_id'];
        
        $query = "SELECT id, username, email, role, created_at 
                 FROM users WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        
        if ($result->num_rows === 1) {
            return $result->fetch_assoc();
        } else {
            return ['error' => 'User not found'];
        }
    }

    // ========== UPDATE USER PROFILE ==========
    public function updateProfile($username, $email) {
        if (!isset($_SESSION['user_id'])) {
            return ['success' => false, 'message' => 'User not logged in'];
        }

        $user_id = $_SESSION['user_id'];
        
        // Validate input
        if (empty($username) || empty($email)) {
            return ['success' => false, 'message' => 'Username and email are required'];
        }
        
        if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return ['success' => false, 'message' => 'Invalid email format'];
        }

        // Check if username already exists (excluding current user)
        $check_username = "SELECT id FROM users WHERE username = ? AND id != ?";
        $stmt = $this->db->prepare($check_username);
        $stmt->bind_param("si", $username, $user_id);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'Username already exists'];
        }

        // Check if email already exists (excluding current user)
        $check_email = "SELECT id FROM users WHERE email = ? AND id != ?";
        $stmt = $this->db->prepare($check_email);
        $stmt->bind_param("si", $email, $user_id);
        $stmt->execute();
        
        if ($stmt->get_result()->num_rows > 0) {
            return ['success' => false, 'message' => 'Email already exists'];
        }

        // Update profile
        $update_query = "UPDATE users SET username = ?, email = ? WHERE id = ?";
        $stmt = $this->db->prepare($update_query);
        $stmt->bind_param("ssi", $username, $email, $user_id);
        
        if ($stmt->execute()) {
            // Update session username if changed
            $_SESSION['username'] = $username;
            
            return [
                'success' => true, 
                'message' => 'Profile updated successfully',
                'username' => $username,
                'email' => $email
            ];
        } else {
            return ['success' => false, 'message' => 'Failed to update profile'];
        }
    }

    // ========== CHANGE PASSWORD ==========
    public function changePassword($current_password, $new_password, $confirm_password) {
        if (!isset($_SESSION['user_id'])) {
            return ['success' => false, 'message' => 'User not logged in'];
        }

        $user_id = $_SESSION['user_id'];
        
        // Validate passwords
        if (empty($current_password) || empty($new_password) || empty($confirm_password)) {
            return ['success' => false, 'message' => 'All password fields are required'];
        }
        
        if ($new_password !== $confirm_password) {
            return ['success' => false, 'message' => 'New passwords do not match'];
        }
        
        if (strlen($new_password) < 6) {
            return ['success' => false, 'message' => 'Password must be at least 6 characters long'];
        }

        // Get current password hash
        $query = "SELECT password FROM users WHERE id = ?";
        $stmt = $this->db->prepare($query);
        $stmt->bind_param("i", $user_id);
        $stmt->execute();
        $result = $stmt->get_result();
        $user = $result->fetch_assoc();
        
        // Verify current password
        if (!password_verify($current_password, $user['password'])) {
            return ['success' => false, 'message' => 'Current password is incorrect'];
        }

        // Update password
        $new_password_hash = password_hash($new_password, PASSWORD_DEFAULT);
        $update_query = "UPDATE users SET password = ? WHERE id = ?";
        $stmt = $this->db->prepare($update_query);
        $stmt->bind_param("si", $new_password_hash, $user_id);
        
        if ($stmt->execute()) {
            return ['success' => true, 'message' => 'Password changed successfully'];
        } else {
            return ['success' => false, 'message' => 'Failed to change password'];
        }
    }

    // ========== LOGOUT USER ==========
    public function logout() {
        // Unset all session variables
        $_SESSION = array();

        // Destroy the session
        session_destroy();
        
        return ['success' => true, 'message' => 'Logged out successfully'];
    }

    // ========== PROCESS FORM SUBMISSIONS ==========
    public function processProfileActions() {
        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (isset($_POST['update_profile'])) {
                $username = trim($_POST['username']);
                $email = trim($_POST['email']);
                return $this->updateProfile($username, $email);
            }
            
            if (isset($_POST['change_password'])) {
                $current_password = $_POST['current_password'];
                $new_password = $_POST['new_password'];
                $confirm_password = $_POST['confirm_password'];
                return $this->changePassword($current_password, $new_password, $confirm_password);
            }
            
            if (isset($_POST['logout'])) {
                return $this->logout();
            }
        }
        
        return null;
    }

    // ========== GET SESSION MESSAGES ==========
    public function getSessionMessages() {
        $messages = [];
        
        if (isset($_SESSION['profile_message'])) {
            $messages['profile'] = $_SESSION['profile_message'];
            unset($_SESSION['profile_message']);
        }

        if (isset($_SESSION['profile_error'])) {
            $messages['error'] = $_SESSION['profile_error'];
            unset($_SESSION['profile_error']);
        }
        
        return $messages;
    }

    // ========== SET SESSION MESSAGE ==========
    public function setSessionMessage($type, $message) {
        if ($type === 'success') {
            $_SESSION['profile_message'] = $message;
        } else {
            $_SESSION['profile_error'] = $message;
        }
    }
}
?>