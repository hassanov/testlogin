<?php
// Shared sidebar include for dashboard pages
?>
<style>
    .sidebar-inner {
        display: flex;
        flex-direction: column;
        height: 100%;
        padding: 0;
    }
    .sidebar-top {
        padding: 2rem 1rem;
        text-center;
        border-bottom: 1px solid #dee2e6;
        background: white;
    }
    .avatar {
        width: 60px;
        height: 60px;
        border-radius: 50%;
        background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
        color: white;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 24px;
        font-weight: bold;
        margin: 0 auto 1rem;
    }
    .sidebar-inner .list-group {
        flex-grow: 1;
        border: none;
        overflow-y: auto;
    }
    .sidebar-inner .list-group-item {
        border: none;
        border-left: 3px solid transparent;
        border-radius: 0;
        padding: 1rem 1.5rem;
        transition: all 0.3s;
    }
    .sidebar-inner .list-group-item:hover {
        background: #e9ecef;
        border-left-color: #198754;
    }
    .sidebar-inner .list-group-item.active {
        background: #198754;
        color: white;
        border-left-color: #146c43;
    }
    .sidebar-bottom {
        padding: 1.5rem;
        border-top: 1px solid #dee2e6;
        background: white;
    }
</style>

<div class="sidebar-inner">
    <div class="sidebar-top">
        <div class="avatar"><?php echo strtoupper(substr(htmlspecialchars(isset($_SESSION['username']) ? $_SESSION['username'] : $_SESSION['email']),0,1)); ?></div>
        <div class="user-name" style="font-weight:600; font-size: 1.1rem;"><?php echo htmlspecialchars(isset($_SESSION['username']) ? $_SESSION['username'] : 'User'); ?></div>
        <div class="user-email text-muted small"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
    </div>

    <div class="list-group">
        <a href="dashboard.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='dashboard.php' ? 'active':''; ?>">
            <i class="fa fa-dashboard me-2"></i> Dashboard
        </a>
        <a href="profile.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='profile.php' ? 'active':''; ?>">
            <i class="fa fa-user me-2"></i> Profile
        </a>
        <a href="products.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='products.php' ? 'active':''; ?>">
            <i class="fa fa-cube me-2"></i> Products
        </a>
        <a href="stock.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='stock.php' ? 'active':''; ?>">
            <i class="fa fa-cubes me-2"></i> Stock
        </a>
        <a href="forniseur.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='forniseur.php' ? 'active':''; ?>">
            <i class="fa fa-truck me-2"></i> Forniseur
        </a>
        <a href="users.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='users.php' ? 'active':''; ?>">
            <i class="fa fa-users me-2"></i> Users
        </a>
        <a href="settings.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='settings.php' ? 'active':''; ?>">
            <i class="fa fa-cog me-2"></i> Settings
        </a>
    </div>

    <div class="sidebar-bottom">
        <a href="logout.php" class="btn btn-danger w-100">
            <i class="fa fa-sign-out me-2"></i> Logout
        </a>
    </div>
</div>

<!-- Offcanvas version for small screens -->
<div class="offcanvas offcanvas-start" tabindex="-1" id="sidebarOffcanvas" aria-labelledby="sidebarOffcanvasLabel">
  <div class="offcanvas-header">
    <h5 class="offcanvas-title" id="sidebarOffcanvasLabel">Menu</h5>
    <button type="button" class="btn-close text-reset" data-bs-dismiss="offcanvas" aria-label="Close"></button>
  </div>
  <div class="offcanvas-body p-0">
    <div class="p-3 text-center border-bottom">
        <div class="avatar mb-2"><?php echo strtoupper(substr(htmlspecialchars(isset($_SESSION['username']) ? $_SESSION['username'] : $_SESSION['email']),0,1)); ?></div>
        <div class="user-name" style="font-weight:600"><?php echo htmlspecialchars(isset($_SESSION['username']) ? $_SESSION['username'] : 'User'); ?></div>
        <div class="user-email text-muted small"><?php echo htmlspecialchars($_SESSION['email']); ?></div>
    </div>
    <div class="list-group list-group-flush">
        <a href="dashboard.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='dashboard.php' ? 'active':''; ?>">Dashboard</a>
        <a href="profile.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='profile.php' ? 'active':''; ?>">Profile</a>
        <a href="users.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='users.php' ? 'active':''; ?>">Users</a>
        <a href="settings.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='settings.php' ? 'active':''; ?>">Settings</a>
        <a href="products.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='products.php' ? 'active':''; ?>">Products</a>
        <a href="forniseur.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='forniseur.php' ? 'active':''; ?>">Forniseur</a>
        <a href="stock.php" class="list-group-item list-group-item-action <?php echo basename($_SERVER['PHP_SELF'])=='stock.php' ? 'active':''; ?>">Stock</a>
    </div>
    <div class="p-3">
        <a href="logout.php" class="btn btn-outline-danger w-100">Logout</a>
    </div>
  </div>
</div>
