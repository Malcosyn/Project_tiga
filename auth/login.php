<?php
session_start();
require_once 'auth.php';

$errors = [];

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // Ambil data dari form
    $email = $_POST['email'] ?? '';
    $password = $_POST['password'] ?? '';
    $rememberMe = isset($_POST['rememberMe']) ? true : false;
    
    // Validasi
    if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Format email tidak valid";
    }
    
    if (empty($password)) {
        $errors[] = "Password harus diisi";
    }
    
    // Jika tidak ada error, cek kredensial dengan class Auth
    if (empty($errors)) {
        $auth = new Auth();
        $result = $auth->login($email, $password); // Email digunakan sebagai username
        
        if ($result['success']) {
            // Login berhasil, redirect berdasarkan role
            if ($result['role'] === 'admin') {
                header("Location: ../admin.php");
            } else {
                header("Location: ../dashboard.php");
            }
            exit();
        } else {
            $errors[] = $result['message'];
        }
    }
}

// Jika sudah login, redirect ke halaman yang sesuai
if (isset($_SESSION['user_id'])) {
    $role = $_SESSION['role'] ?? 'user';
    if ($role === 'admin') {
        header("Location: ../admin.php");
    } else {
        header("Location: ../dashboard.php");
    }
    exit();
}
?>

<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BookHubs - Login</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="../assets/css/auth.css">
</head>
<body>
    <div class="container-wrapper">
        <div class="card">
            <div class="card-body">
                <h2 class="mb-4 fw-bold">Welcome Back</h2>
                <h4 class="mb-4">Sign in to your account</h4>
                
                <!-- Tampilkan Error dari PHP -->
                <?php if (!empty($errors)): ?>
                    <div class="alert alert-danger" role="alert">
                        <?php foreach ($errors as $error): ?>
                            <div><?php echo htmlspecialchars($error); ?></div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <form method="POST" action="">
                    <div class="mb-3">
                        <input type="email" class="form-control" id="email" name="email" 
                               placeholder="Email address" 
                               value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>" 
                               required>
                    </div>
                    <div class="mb-3">
                        <input type="password" class="form-control" id="password" name="password" 
                               placeholder="Password" required>
                    </div>
                    <div class="mb-3 d-flex justify-content-between align-items-center">
                        <div class="form-check">
                            <input type="checkbox" class="form-check-input" id="rememberMe" name="rememberMe"
                                   <?php echo (isset($_POST['rememberMe']) && $_POST['rememberMe']) ? 'checked' : ''; ?>>
                            <label class="form-check-label" for="rememberMe">Remember for 30 days</label>
                        </div>
                        <a href="forgot-password.php" class="text-decoration-none">Forgot password?</a>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 mb-3">Sign in</button>
                </form>

                <!-- Demo Accounts Info -->
                <div class="alert alert-info mt-3">
                    <small>
                        <strong>Demo Accounts:</strong><br>
                        📧 Admin: <code>jane.smith@example.com</code> / 🔑 <code>adminpass</code><br>
                        📧 User: <code>john.doe@example.com</code> / 🔑 <code>password123</code>
                    </small>
                </div>
                
                <p class="text-center mt-4">
                    Don't have an account? <a href="register.php">Sign up</a>
                </p>
            </div>
        </div>
    </div>

    <script>
        // Auto-focus on email field
        document.getElementById('email')?.focus();
        
        // Simple form validation
        document.querySelector('form').addEventListener('submit', function(e) {
            const email = document.getElementById('email').value;
            const password = document.getElementById('password').value;
            
            if (!email || !password) {
                e.preventDefault();
                alert('Please fill in all fields');
                return false;
            }
            
            return true;
        });
    </script>
</body>
</html>