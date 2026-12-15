<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('student', $db);

$userId = (int)$_SESSION['user_id'];

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('profile.php');
    $action = $_POST['action'] ?? '';

    if ($action === 'update_profile') {
        $parent_contact = trim((string)($_POST['parent_contact'] ?? ''));
        $address        = trim((string)($_POST['address'] ?? ''));
        $email          = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);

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
            $db->prepare('UPDATE students SET parent_contact = :pc, address = :addr WHERE user_id = :uid')->execute([
                ':pc'   => $parent_contact !== '' ? $parent_contact : null,
                ':addr' => $address !== '' ? $address : null,
                ':uid'  => $userId,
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
            set_flash('danger', 'Failed to change password.');
        }
    }
    header('Location: profile.php');
    exit();
}

$student = get_student_by_user($db, $userId);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Student Profile</h4>
        <p class="page-header-subtitle">View your academic profile and update contact details or password.</p>
    </div>
</div>

<?php render_flash(); ?>

<?php if (!$student): ?>
    <div class="alert alert-warning">Your account is not yet linked to a student profile.</div>
<?php else: ?>
<div class="row g-4">
    <div class="col-12 col-lg-6">
        <div class="card bg-white h-100">
            <div class="card-header p-4"><h6 class="m-0 fw-bold">Personal &amp; Academic Details</h6></div>
            <div class="card-body p-4">
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <input type="hidden" name="action" value="update_profile">
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Admission No</label>
                            <input type="text" class="form-control bg-light font-monospace" value="<?php echo e($student['admission_no']); ?>" readonly>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Class</label>
                            <input type="text" class="form-control bg-light" value="<?php echo $student['class_name'] ? e($student['class_name'] . ' (' . $student['section'] . ')') : 'Unassigned'; ?>" readonly>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-6">
                            <label class="form-label">Full Name</label>
                            <input type="text" class="form-control bg-light" value="<?php echo e($student['name']); ?>" readonly>
                        </div>
                        <div class="col-6">
                            <label class="form-label">Date of Birth</label>
                            <input type="text" class="form-control bg-light" value="<?php echo e($student['dob'] ?: 'N/A'); ?>" readonly>
                        </div>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Parent Contact</label>
                        <input type="tel" name="parent_contact" class="form-control" value="<?php echo e($student['parent_contact']); ?>">
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Address</label>
                        <textarea name="address" class="form-control" rows="2"><?php echo e($student['address']); ?></textarea>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Account Email</label>
                        <input type="email" name="email" class="form-control" value="<?php echo e($student['email']); ?>" required>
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
