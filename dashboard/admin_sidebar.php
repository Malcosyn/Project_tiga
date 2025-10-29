<?php
$current_page = $_GET['page'] ?? 'dashboard';
?>

<div class="sidebar bg-dark text-white vh-100 position-fixed" id="sidebar">
    <div class="sidebar-header">
        <h3 class="brand">BookHub Admin</h3>
    </div>
    
    <ul class="sidebar-nav">
        <li class="nav-item">
            <a href="admin.php?page=dashboard" 
               class="nav-link text-white <?= $current_page === 'dashboard' ? 'active' : '' ?>">
                <i class="bi bi-speedometer2"></i>
                <span>Dashboard</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="admin.php?page=books" 
               class="nav-link text-white <?= $current_page === 'books' ? 'active' : '' ?>">
                <i class="bi bi-book"></i>
                <span>Manage Books</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="admin.php?page=borrowed" 
               class="nav-link text-white <?= $current_page === 'borrowed' ? 'active' : '' ?>">
                <i class="bi bi-arrow-left-right"></i>
                <span>Borrowed Books</span>
            </a>
        </li>            
        <li class="nav-item">
            <a href="admin.php?page=fines" 
               class="nav-link text-white <?= $current_page === 'fines' ? 'active' : '' ?>">
                <i class="bi bi-cash-coin"></i> 
                <span>Fines Management</span>
            </a>
        </li>
        <li class="nav-item">
            <a href="admin.php?page=categories" 
               class="nav-link text-white <?= $current_page === 'categories' ? 'active' : '' ?>">
                <i class="bi bi-tags"></i> 
                <span>Manage Categories</span>
            </a>
        </li>
        <li class="nav-item logout">
            <a href="#" class="nav-link text-white" onclick="confirmLogout()">
                <i class="bi bi-box-arrow-right"></i>
                <span>Logout</span>
            </a>
        </li>
    </ul>
</div>

<!-- Simple Logout Confirmation Modal -->
<div class="modal fade" id="logoutModal" tabindex="-1">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content">
            <div class="modal-body text-right ">
                <h5 class="mb-3">Confirm Logout</h5>
                <p class="mb-4">Are you sure you want to logout?</p>
                <div class="border rounded p-3 bg-light mb-4">
                    <i class="bi bi-info-circle text-primary"></i>
                    You will need to login again to access the admin panel.
                </div>
            </div>
            <div class="modal-footer justify-content-center">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <a href="admin.php?action=logout" class="btn btn-success">Logout</a>
            </div>
        </div>
    </div>
</div>

<script>
function confirmLogout() {
    // Show the logout confirmation modal
    const logoutModal = new bootstrap.Modal(document.getElementById('logoutModal'));
    logoutModal.show();
}

// Optional: Add keyboard shortcut (Ctrl+L for logout)
document.addEventListener('keydown', function(e) {
    if (e.ctrlKey && e.key === 'l') {
        e.preventDefault();
        confirmLogout();
    }
});
</script>