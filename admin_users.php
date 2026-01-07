<?php
session_start();
if (!isset($_SESSION['email'])) {
    header('Location: login.php');
    exit();
}

include 'database/db_connection.php';
// only admins
$role = null;
if (isset($_SESSION['email'])) {
    $stmt = $conn->prepare('SELECT role FROM userdata WHERE email = ?');
    $stmt->bind_param('s', $_SESSION['email']);
    $stmt->execute();
    $stmt->bind_result($role);
    $stmt->fetch();
    $stmt->close();
}
if ($role !== 'admin') {
    echo 'Access denied. Admins only.';
    exit();
}

$users = [];
$res = $conn->query('SELECT id, email, username, role, created_at FROM userdata ORDER BY id DESC');
if ($res) {
    while ($row = $res->fetch_assoc()) $users[] = $row;
}
?>

<!doctype html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css">
<title>Admin - Users</title>
<?php include __DIR__ . '/includes/layout_styles.php'; ?>
</head>
<body>
<div class="layout-container">
    <div class="sidebar-wrapper">
        <?php include __DIR__ . '/includes/sidebar.php'; ?>
    </div>
    <main class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Manage Users</h2>
                <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
            </div>

            <div class="card">
                <div class="card-body">
            <table class="table table-striped">
                <thead><tr><th>#</th><th>Email</th><th>Username</th><th>Role</th><th>Joined Date</th><th>Actions</th></tr></thead>
                <tbody>
                <?php foreach ($users as $i => $u): ?>
                    <tr>
                        <td><?php echo $i+1; ?></td>
                        <td><?php echo htmlspecialchars($u['email']); ?></td>
                        <td><?php echo htmlspecialchars($u['username']); ?></td>
                        <td><?php echo htmlspecialchars($u['role'] ?? 'user'); ?></td>
                        <td><?php echo htmlspecialchars($u['created_at'] ?? 'N/A'); ?></td>
                        <td>
                            <?php if ($u['email'] !== $_SESSION['email']): ?>
                                <form action="admin_user_action.php" method="post" style="display:inline-block; margin-right:6px;">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <select name="role" class="form-select form-select-sm d-inline-block" style="width:120px; display:inline-block;">
                                        <option value="user" <?php echo ($u['role']??'user')=='user'?'selected':''; ?>>User</option>
                                        <option value="worker" <?php echo ($u['role']??'user')=='worker'?'selected':''; ?>>Worker</option>
                                        <option value="admin" <?php echo ($u['role']??'user')=='admin'?'selected':''; ?>>Admin</option>
                                    </select>
                                    <button class="btn btn-sm btn-primary" type="submit" name="action" value="update_role">Save</button>
                                </form>

                                <form action="admin_user_action.php" method="post" style="display:inline-block;" onsubmit="return confirm('Delete this user?');">
                                    <?php echo csrf_input(); ?>
                                    <input type="hidden" name="user_id" value="<?php echo $u['id']; ?>">
                                    <button class="btn btn-sm btn-danger" type="submit" name="action" value="delete">Delete</button>
                                </form>
                            <?php else: ?>
                                <em>Your account</em>
                            <?php endif; ?>
                        </td>
                    </tr>
                <?php endforeach; ?>
                </tbody>
            </table>
                </div>
            </div>
    </main>
</div>
<button class="btn btn-success d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" style="position: fixed; bottom: 20px; right: 20px; z-index: 1000; border-radius: 50%; width: 60px; height: 60px;">
    <i class="fa fa-bars"></i>
</button>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
