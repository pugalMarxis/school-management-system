<?php
require_once 'includes/auth.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('index.php');
    invalidate_session_and_redirect('index.php', 'You have been securely logged out.', 'login_success');
}

if (!isset($_SESSION['user_id'])) {
    header('Location: index.php');
    exit();
}

$home = dashboard_path_for_role((string)($_SESSION['user_role'] ?? ''));
$backHref = $home ? ltrim(str_replace('../', '', $home), '/') : 'index.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Confirm Sign Out - EduManage</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 shadow-sm rounded-4 p-4 text-center" style="max-width: 420px; width: 100%;">
        <h5 class="fw-bold mb-2">Confirm Sign Out</h5>
        <p class="text-muted small mb-4">Are you sure you want to end your active EduManage session?</p>
        <form action="logout.php" method="POST" class="d-grid gap-2">
            <?php echo csrf_field(); ?>
            <button type="submit" class="btn btn-danger">Sign Out</button>
            <a href="<?php echo e($backHref); ?>" class="btn btn-light border">Cancel</a>
        </form>
    </div>
</body>
</html>