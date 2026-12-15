<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('teacher', $db);

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('profile.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $contact = trim((string)($_POST['contact'] ?? ''));
        $email   = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);

        if (!$email) {
            set_flash('danger', 'Please provide a valid email address.');
            header('Location: profile.php');
            exit();
        }

        try {
            $dup = $db->prepare('SELECT id FROM users WHERE email = :e AND id != :uid LIMIT 1');
            $dup->execute([':e' => $email, ':uid' => $userId]);
            if ($dup->fetch()) {
                set_flash('danger', 'That email address is already in use.');
                header('Location: profile.php');
                exit();
            }

            $db->beginTransaction();
            $db->prepare('UPDATE users SET email = :e WHERE id = :uid')->execute([':e' => $email, ':uid' => $userId]);
            $db->prepare('UPDATE teachers SET contact = :c, email = :e WHERE user_id = :uid')->execute([
                ':c'   => $contact !== '' ? $contact : null,
                ':e'   => $email,
                ':uid' => $userId,
            ]);
            $db->commit();
            set_flash('success', 'Profile updated successfully.');
        } catch (PDOException $e) {
            if ($db->inTransaction()) {
                $db->rollBack();
            }
            set_flash('danger', 'Failed to update profile.');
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
            $st = $db->prepare('SELECT password FROM users WHERE id = :uid LIMIT 1');
            $st->execute([':uid' => $userId]);
            $hash = $st->fetchColumn();
            if (!$hash || !password_verify($current, $hash)) {
                set_flash('danger', 'Current password is incorrect.');
                header('Location: profile.php');
                exit();
            }
            $db->prepare('UPDATE users SET password = :pwd WHERE id = :uid')->execute([
                ':pwd' => password_hash($newPwd, PASSWORD_BCRYPT),
                ':uid' => $userId,
            ]);
            regenerate_authenticated_session();
            set_flash('success', 'Password changed successfully.');
        } catch (PDOException $e) {
            set_flash('danger', 'Failed to update password.');
        }
    }
    header('Location: profile.php');
    exit();
}

$teacher = get_teacher_by_user($db, $userId);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Faculty Profile</h4>
        <p class="page-header-subtitle">Review your faculty credentials and update your contact or password.</p>
    </div>
</div>

<?php render_flash(); ?>

<?php if (!$teacher): ?>
    <div class="alert alert-warning">No teacher profile is linked to your user account yet.</div>
<?php else: ?>
<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card bg-white h-100">
            <div class="card-header p-4"><h6 class="m-0 fw-bold">Faculty Information</h6></div>
            <div class="card-body p-4">
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Employee ID</label>
                            <input type="text" class="form-control bg-light font-monospace" value="<?php echo e($teacher['employee_id']); ?>" readonly>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Username</label>
                            <input type="text" class="form-control bg-light" value="<?php echo e($teacher['username']); ?>" readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Full Name</label>
                        <input type="text" class="form-control bg-light" value="<?php echo e($teacher['name']); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Specialization</label>
                        <input type="text" class="form-control bg-light" value="<?php echo e($teacher['subject_specialization'] ?: 'Generalist'); ?>" readonly>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Contact Number</label>
                        <input type="tel" name="contact" class="form-control" value="<?php echo e($teacher['contact']); ?>">
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Email Address</label>
                        <input type="email" name="email" class="form-control" value="<?php echo e($teacher['account_email'] ?: $teacher['email']); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary">Update Contact Details</button>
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
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
