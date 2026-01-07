<?php
session_start();
include 'includes/csrf.php';
if (!isset($_SESSION['email'])) {
    header("Location: login.php");
    exit();
}

$message = '';
include 'database/db_connection.php';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['username'])) {
    if (!csrf_check($_POST['csrf_token'] ?? '')) { $message = 'Invalid session.'; }
    else {
    $newUsername = trim($_POST['username']);
    $newUsername = strip_tags($newUsername);
    if ($newUsername === '' || strlen($newUsername) < 3) {
        $message = 'Please provide a valid username (min 3 chars).';
    } elseif (isset($conn)) {
        $stmt = $conn->prepare("UPDATE userdata SET username = ? WHERE email = ?");
        if ($stmt) {
            $stmt->bind_param('ss', $newUsername, $_SESSION['email']);
            if ($stmt->execute()) {
                $_SESSION['username'] = $newUsername;
                $message = 'Username updated successfully.';
            } else {
                $message = 'Update failed.';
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
    <title>Profile</title>
    <?php include __DIR__ . '/includes/layout_styles.php'; ?>
</head>
<body>
    <div class="layout-container">
        <div class="sidebar-wrapper">
            <?php include __DIR__ . '/includes/sidebar.php'; ?>
        </div>
        <main class="main-content">
                <div class="d-flex justify-content-between align-items-center mb-4">
                    <h2>Profile</h2>
                    <a href="dashboard.php" class="btn btn-outline-secondary">Back to Dashboard</a>
                </div>

                <?php if ($message): ?>
                    <div class="alert alert-info"><?php echo htmlspecialchars($message); ?></div>
                <?php endif; ?>

                <div class="card shadow-sm">
                    <div class="card-body">
                <p><strong>Email:</strong> <?php echo htmlspecialchars($_SESSION['email']); ?></p>
                <p><strong>Username:</strong> <?php echo htmlspecialchars(isset($_SESSION['username']) ? $_SESSION['username'] : 'Not set'); ?></p>

                <form method="post" class="mt-3">
                    <?php echo csrf_input(); ?>
                    <div class="mb-3">
                        <label for="username" class="form-label">Change username</label>
                        <input type="text" id="username" name="username" class="form-control" value="<?php echo htmlspecialchars(isset($_SESSION['username']) ? $_SESSION['username'] : ''); ?>">
                    </div>
                    <button class="btn btn-primary" type="submit">Save</button>
                </form>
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
