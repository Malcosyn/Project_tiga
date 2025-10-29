<?php
require_once 'auth.php';

$auth = new Auth();
$result = $auth->logout();

// Redirect to login page dengan pesan sukses
header("Location: login.php?message=" . urlencode($result['message']));
exit();
?>