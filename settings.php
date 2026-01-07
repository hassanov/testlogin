<?php
session_start();
include 'includes/csrf.php';
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$message = '';
include 'database/db_connection.php';

// Check if user is admin
$is_admin = false;
if (isset($_SESSION['email']) && isset($conn)) {
    $stmt = $conn->prepare('SELECT role FROM userdata WHERE email = ?');
    if ($stmt) {
        $stmt->bind_param('s', $_SESSION['email']);
        $stmt->execute();
        $stmt->bind_result($user_role);
        if ($stmt->fetch()) {
            $is_admin = ($user_role === 'admin');
        }
        $stmt->close();
    }
}

// Get all team members for admin
$team_members = [];
if ($is_admin && isset($conn)) {
    $stmt = $conn->prepare('SELECT id, username, email, role FROM userdata WHERE email != ? ORDER BY id DESC');
    if ($stmt) {
        $stmt->bind_param('s', $_SESSION['email']);
        $stmt->execute();
        $result = $stmt->get_result();
        while ($row = $result->fetch_assoc()) {
            $team_members[] = $row;
        }
        $stmt->close();
    }
}
// Handle team member role update
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update_member_role') {
    if (!csrf_check($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid session.';
    } elseif ($is_admin) {
        $member_id = intval($_POST['member_id'] ?? 0);
        $new_role = $_POST['role'] ?? 'user';
        $allowed_roles = ['user', 'worker', 'admin'];
        
        if (!in_array($new_role, $allowed_roles)) {
            $new_role = 'user';
        }
        
        if ($member_id > 0) {
            $stmt = $conn->prepare('UPDATE userdata SET role = ? WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('si', $new_role, $member_id);
                if ($stmt->execute()) {
                    $message = 'Role updated successfully.';
                    // Refresh team members list
                    $team_members = [];
                    $stmt2 = $conn->prepare('SELECT id, username, email, role FROM userdata WHERE email != ? ORDER BY id DESC');
                    if ($stmt2) {
                        $stmt2->bind_param('s', $_SESSION['email']);
                        $stmt2->execute();
                        $result = $stmt2->get_result();
                        while ($row = $result->fetch_assoc()) {
                            $team_members[] = $row;
                        }
                        $stmt2->close();
                    }
                } else {
                    $message = 'Failed to update role.';
                }
                $stmt->close();
            }
        }
    } else {
        $message = 'Access denied. Admins only.';
    }
}

// Handle team member deletion
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'delete_member') {
    if (!csrf_check($_POST['csrf_token'] ?? '')) {
        $message = 'Invalid session.';
    } elseif ($is_admin) {
        $member_id = intval($_POST['member_id'] ?? 0);
        
        if ($member_id > 0) {
            $stmt = $conn->prepare('DELETE FROM userdata WHERE id = ?');
            if ($stmt) {
                $stmt->bind_param('i', $member_id);
                if ($stmt->execute()) {
                    $message = 'Team member removed successfully.';
                    // Refresh team members list
                    $team_members = [];
                    $stmt2 = $conn->prepare('SELECT id, username, email, role FROM userdata WHERE email != ? ORDER BY id DESC');
                    if ($stmt2) {
                        $stmt2->bind_param('s', $_SESSION['email']);
                        $stmt2->execute();
                        $result = $stmt2->get_result();
                        while ($row = $result->fetch_assoc()) {
                            $team_members[] = $row;
                        }
                        $stmt2->close();
                    }
                } else {
                    $message = 'Failed to remove team member.';
                }
                $stmt->close();
            }
        }
    } else {
        $message = 'Access denied. Admins only.';
    }
}

// Handle password change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['current_password'], $_POST['new_password'], $_POST['confirm_password'])) {
    if (!csrf_check($_POST['csrf_token'] ?? '')) { $message = 'Invalid session.'; }
    else {
    $current = $_POST['current_password'] ?? '';
    $new = $_POST['new_password'] ?? '';
    $confirm = $_POST['confirm_password'] ?? '';
    if ($current === '' || $new === '' || $confirm === '') {
        $message = 'Please fill all password fields.';
    } elseif ($new !== $confirm) {
        $message = 'New passwords do not match.';
    } elseif (strlen($new) < 6) {
        $message = 'New password must be at least 6 characters.';
    } elseif (isset($conn)) {
        $stmt = $conn->prepare("SELECT password FROM userdata WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param('s', $_SESSION['email']);
            $stmt->execute();
            $stmt->bind_result($hash);
            if ($stmt->fetch()) {
                if (password_verify($current, $hash)) {
                    $stmt->close();
                    $newHash = password_hash($new, PASSWORD_DEFAULT);
                    $up = $conn->prepare("UPDATE userdata SET password = ? WHERE email = ?");
                    if ($up) {
                        $up->bind_param('ss', $newHash, $_SESSION['email']);
                        if ($up->execute()) {
                            $message = 'Password updated.';
                        } else {
                            $message = 'Failed to update password.';
                        }
                        $up->close();
                    }
                } else {
                    $message = 'Current password is incorrect.';
                }
            }
            $stmt->close();
        }
    }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.css">
    <title>Settings</title>
    <?php include __DIR__ . '/includes/layout_styles.php'; ?>
    <style>
        .settings-tabs {
            border-bottom: 2px solid #dee2e6;
            margin-bottom: 2rem;
        }
        .settings-tabs .nav-link {
            color: #6c757d;
            border: none;
            border-bottom: 3px solid transparent;
            padding: 1rem 1.5rem;
            font-weight: 500;
            transition: all 0.3s;
        }
        .settings-tabs .nav-link:hover {
            color: #198754;
            border-bottom-color: #198754;
        }
        .settings-tabs .nav-link.active {
            color: #198754;
            border-bottom-color: #198754;
            background: transparent;
        }
        .tab-content > .tab-pane {
            display: none;
        }
        .tab-content > .active {
            display: block;
        }
    </style>
</head>
<body>
    <div class="layout-container">
        <div class="sidebar-wrapper">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>
        <main class="main-content">
            <div class="d-flex justify-content-between align-items-center mb-4">
                <h2>Settings</h2>
                <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
            </div>

            <?php if ($message): ?>
                <div class="alert alert-info alert-dismissible fade show">
                    <?php echo htmlspecialchars($message); ?>
                    <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
                </div>
            <?php endif; ?>

            <!-- Settings Navigation Tabs -->
            <ul class="nav nav-tabs settings-tabs" role="tablist">
                <li class="nav-item" role="presentation">
                    <button class="nav-link active" id="general-tab" data-bs-toggle="tab" data-bs-target="#general" type="button" role="tab">
                        <i class="fa fa-cog me-2"></i>General Settings
                    </button>
                </li>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="password-tab" data-bs-toggle="tab" data-bs-target="#password" type="button" role="tab">
                        <i class="fa fa-lock me-2"></i>Change Password
                    </button>
                </li>
                <?php if ($is_admin): ?>
                <li class="nav-item" role="presentation">
                    <button class="nav-link" id="team-tab" data-bs-toggle="tab" data-bs-target="#team" type="button" role="tab">
                        <i class="fa fa-users me-2"></i>Gestion d'équipe
                    </button>
                </li>
                <?php endif; ?>
            </ul>

            <!-- Tab Content -->
            <div class="tab-content mt-4">
                <!-- General Settings Tab -->
                <div class="tab-pane fade show active" id="general" role="tabpanel">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title mb-4">General Settings</h5>
                            <form method="post">
                                <?php echo csrf_input(); ?>
                                <input type="hidden" name="action" value="update_general">
                                
                                <div class="mb-3">
                                    <label class="form-label">Application Name</label>
                                    <input type="text" class="form-control" value="Inventory Management System" readonly>
                                    <small class="text-muted">Contact administrator to change</small>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Language</label>
                                    <select class="form-select">
                                        <option selected>English</option>
                                        <option>Français</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <label class="form-label">Timezone</label>
                                    <select class="form-select">
                                        <option selected>UTC</option>
                                        <option>Europe/Paris</option>
                                        <option>America/New_York</option>
                                    </select>
                                </div>
                                
                                <div class="mb-3">
                                    <div class="form-check form-switch">
                                        <input class="form-check-input" type="checkbox" id="notifications">
                                        <label class="form-check-label" for="notifications">
                                            Enable email notifications
                                        </label>
                                    </div>
                                </div>
                                
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-check me-2"></i>Save General Settings
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <!-- Change Password Tab -->
                <div class="tab-pane fade" id="password" role="tabpanel">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Change Password</h5>
                            <form method="post">
                                <?php echo csrf_input(); ?>
                                <div class="mb-3">
                                    <label class="form-label">Current password</label>
                                    <input type="password" name="current_password" class="form-control" required>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">New password</label>
                                    <input type="password" name="new_password" class="form-control" required>
                                    <small class="text-muted">Minimum 6 characters</small>
                                </div>
                                <div class="mb-3">
                                    <label class="form-label">Confirm new password</label>
                                    <input type="password" name="confirm_password" class="form-control" required>
                                </div>
                                <button type="submit" class="btn btn-success">
                                    <i class="fa fa-check me-2"></i>Update Password
                                </button>
                            </form>
                        </div>
                    </div>
                </div>

                <?php if ($is_admin): ?>
                <!-- Team Management Tab -->
                <div class="tab-pane fade" id="team" role="tabpanel">
                    <div class="card shadow-sm">
                        <div class="card-body">
                            <h5 class="card-title mb-4">Gestion d'équipe (Team Management)</h5>
                            
                            <div class="alert alert-info">
                                <strong>Roles & Permissions:</strong>
                                <ul class="mb-0 mt-2">
                                    <li><strong>User:</strong> Can view products and stock</li>
                                    <li><strong>Worker:</strong> Can view and edit stock quantities</li>
                                    <li><strong>Admin:</strong> Full access - can manage products, users, and all settings</li>
                                </ul>
                            </div>

                            <div class="table-responsive">
                                <table class="table table-hover">
                                    <thead>
                                        <tr>
                                            <th>#</th>
                                            <th>Username</th>
                                            <th>Email</th>
                                            <th>Role</th>
                                            <th>Actions</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        <?php if (empty($team_members)): ?>
                                            <tr>
                                                <td colspan="5" class="text-center text-muted">No team members found. <a href="register.php">Add new members</a></td>
                                            </tr>
                                        <?php else: ?>
                                            <?php foreach ($team_members as $i => $member): ?>
                                                <tr>
                                                    <td><?php echo $i + 1; ?></td>
                                                    <td><?php echo htmlspecialchars($member['username']); ?></td>
                                                    <td><?php echo htmlspecialchars($member['email']); ?></td>
                                                    <td>
                                                        <span class="badge bg-<?php 
                                                            echo ($member['role'] ?? 'user') === 'admin' ? 'danger' : 
                                                                (($member['role'] ?? 'user') === 'worker' ? 'warning' : 'secondary'); 
                                                        ?>">
                                                            <?php echo htmlspecialchars(ucfirst($member['role'] ?? 'user')); ?>
                                                        </span>
                                                    </td>
                                                    <td>
                                                        <form method="post" class="d-inline-block me-2">
                                                            <?php echo csrf_input(); ?>
                                                            <input type="hidden" name="action" value="update_member_role">
                                                            <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                                                            <select name="role" class="form-select form-select-sm d-inline-block" style="width:120px;">
                                                                <option value="user" <?php echo ($member['role'] ?? 'user') === 'user' ? 'selected' : ''; ?>>User</option>
                                                                <option value="worker" <?php echo ($member['role'] ?? 'user') === 'worker' ? 'selected' : ''; ?>>Worker</option>
                                                                <option value="admin" <?php echo ($member['role'] ?? 'user') === 'admin' ? 'selected' : ''; ?>>Admin</option>
                                                            </select>
                                                            <button type="submit" class="btn btn-sm btn-success">
                                                                <i class="fa fa-check"></i>
                                                            </button>
                                                        </form>
                                                        
                                                        <form method="post" class="d-inline-block" onsubmit="return confirm('Remove this team member?');">
                                                            <?php echo csrf_input(); ?>
                                                            <input type="hidden" name="action" value="delete_member">
                                                            <input type="hidden" name="member_id" value="<?php echo $member['id']; ?>">
                                                            <button type="submit" class="btn btn-sm btn-danger">
                                                                <i class="fa fa-trash"></i>
                                                            </button>
                                                        </form>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        <?php endif; ?>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endif; ?>
            </div>
        </main>
    </div>
    <button class="btn btn-success d-md-none" type="button" data-bs-toggle="offcanvas" data-bs-target="#sidebarOffcanvas" style="position: fixed; bottom: 20px; right: 20px; z-index: 1000; border-radius: 50%; width: 60px; height: 60px;">
        <i class="fa fa-bars"></i>
    </button>
    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.0.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
