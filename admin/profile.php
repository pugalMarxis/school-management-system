<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('profile.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'update_account') {
        $email = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
        if (!$email) {
            set_flash('danger', 'Please provide a valid email address.');
            header('Location: profile.php');
            exit();
        }
        try {
            $dup = $db->prepare('SELECT id FROM users WHERE email = :e AND id != :id LIMIT 1');
            $dup->execute([':e' => $email, ':id' => $userId]);
            if ($dup->fetch()) {
                set_flash('danger', 'That email address is already used by another user.');
                header('Location: profile.php');
                exit();
            }
            $db->prepare('UPDATE users SET email = :e WHERE id = :id')->execute([':e' => $email, ':id' => $userId]);
            set_flash('success', 'Account email updated.');
        } catch (PDOException $e) {
            set_flash('danger', 'Failed to update account details.');
        }
    } elseif ($action === 'change_password') {
        $current = (string)($_POST['current_password'] ?? '');
        $newPwd  = (string)($_POST['new_password'] ?? '');
        $confirm = (string)($_POST['confirm_password'] ?? '');

        $pwdErr = validate_password_strength($newPwd);
        if ($pwdErr !== null || $newPwd !== $confirm) {
            set_flash('danger', $pwdErr ?? 'New password and confirmation do not match.');
            header('Location: profile.php');
            exit();
        }

        try {
            $st = $db->prepare('SELECT password FROM users WHERE id = :id LIMIT 1');
            $st->execute([':id' => $userId]);
            $hash = $st->fetchColumn();
            if (!$hash || !password_verify($current, $hash)) {
                set_flash('danger', 'Current password is incorrect.');
                header('Location: profile.php');
                exit();
            }
            $db->prepare('UPDATE users SET password = :p WHERE id = :id')->execute([
                ':p'  => password_hash($newPwd, PASSWORD_BCRYPT),
                ':id' => $userId,
            ]);
            regenerate_authenticated_session();
            set_flash('success', 'Password changed successfully.');
        } catch (PDOException $e) {
            set_flash('danger', 'Unable to update password.');
        }
    }
    header('Location: profile.php');
    exit();
}

$stmt = $db->prepare('SELECT username, email, role, status, created_at FROM users WHERE id = :id LIMIT 1');
$stmt->execute([':id' => $userId]);
$user = $stmt->fetch();

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Administrator Profile</h4>
        <p class="page-header-subtitle">Manage your account email and security credentials.</p>
    </div>
</div>

<?php render_flash(); ?>

<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card bg-white h-100">
            <div class="card-header p-4"><h6 class="m-0 fw-bold">Account Details</h6></div>
            <div class="card-body p-4">
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update_account">
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" class="form-control bg-light" value="<?php echo e($user['username'] ?? ''); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Role</label>
                        <input type="text" class="form-control bg-light text-capitalize" value="<?php echo e($user['role'] ?? 'admin'); ?>" readonly>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?php echo e($user['email'] ?? ''); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Email</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card bg-white h-100">
            <div class="card-header p-4"><h6 class="m-0 fw-bold">Change Password</h6></div>
            <div class="card-body p-4">
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="change_password">
                    <div class="mb-3">
                        <label class="form-label">Current Password</label>
                        <input type="password" name="current_password" class="form-control" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">New Password</label>
                        <input type="password" name="new_password" class="form-control" minlength="6" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Confirm New Password</label>
                        <input type="password" name="confirm_password" class="form-control" minlength="6" required>
                    </div>
                    <button type="submit" class="btn btn-dark">Change Password</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
