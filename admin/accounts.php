<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

try {
    $users = $db->query("SELECT u.id, u.username, u.email, u.role, u.status, u.created_at,
                                s.id AS student_id, s.name AS student_name, s.admission_no,
                                t.id AS teacher_id, t.name AS teacher_name, t.employee_id
                         FROM users u
                         LEFT JOIN students s ON s.user_id = u.id
                         LEFT JOIN teachers t ON t.user_id = u.id
                         ORDER BY FIELD(u.role, 'admin', 'teacher', 'student'), u.id DESC")->fetchAll();
} catch (PDOException $e) {
    error_log('Accounts list error: ' . $e->getMessage());
    $users = [];
    set_flash('danger', 'Unable to load user accounts.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">User Account Management</h4>
        <p class="page-header-subtitle">Manage administrator accounts, monitor profile links, activate/deactivate access, and reset passwords.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAdminModal">
        <i class="fa-solid fa-user-shield me-2"></i>Create Admin Account
    </button>
</div>

<?php render_flash(); ?>

<div class="card bg-white">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Username / Email</th>
                        <th>Role</th>
                        <th>Linked Profile</th>
                        <th>Status</th>
                        <th>Created</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($users as $u): ?>
                        <?php
                            $isSelf = ((int)$u['id'] === (int)$_SESSION['user_id']);
                            $roleBadge = match ($u['role']) {
                                'admin'   => 'bg-dark text-white',
                                'teacher' => 'bg-success-subtle text-success border border-success-subtle',
                                default   => 'bg-primary-subtle text-primary border border-primary-subtle',
                            };
                        ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-bold text-dark"><?php echo e($u['username']); ?> <?php if ($isSelf): ?><span class="badge bg-info-subtle text-info ms-1">You</span><?php endif; ?></div>
                                <small class="text-muted"><?php echo e($u['email']); ?></small>
                            </td>
                            <td><span class="badge <?php echo $roleBadge; ?> rounded-pill px-3 py-1 text-capitalize"><?php echo e($u['role']); ?></span></td>
                            <td>
                                <?php if ($u['role'] === 'student'): ?>
                                    <?php if ($u['student_id']): ?>
                                        <span class="fw-medium"><?php echo e($u['student_name']); ?></span>
                                        <small class="text-muted font-monospace d-block"><?php echo e($u['admission_no']); ?></small>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning border">Missing Student Profile</span>
                                    <?php endif; ?>
                                <?php elseif ($u['role'] === 'teacher'): ?>
                                    <?php if ($u['teacher_id']): ?>
                                        <span class="fw-medium"><?php echo e($u['teacher_name']); ?></span>
                                        <small class="text-muted font-monospace d-block"><?php echo e($u['employee_id']); ?></small>
                                    <?php else: ?>
                                        <span class="badge bg-warning-subtle text-warning border">Missing Teacher Profile</span>
                                    <?php endif; ?>
                                <?php else: ?>
                                    <span class="text-muted small">System Administrator</span>
                                <?php endif; ?>
                            </td>
                            <td>
                                <?php if ($u['status'] === 'active'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Active</span>
                                <?php else: ?>
                                    <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">Inactive</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-muted small tabular-nums"><?php echo date('M d, Y', strtotime($u['created_at'])); ?></td>
                            <td class="text-end pe-4 text-nowrap">
                                <button type="button" class="btn btn-sm btn-light border reset-pwd-btn"
                                        data-id="<?php echo (int)$u['id']; ?>"
                                        data-username="<?php echo e($u['username']); ?>"
                                        title="Reset Password">
                                    <i class="fa-solid fa-key text-primary"></i>
                                </button>
                                <?php if (!$isSelf): ?>
                                    <form action="account_process.php?action=toggle_status" method="POST" class="d-inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="user_id" value="<?php echo (int)$u['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-light border ms-1" title="<?php echo $u['status'] === 'active' ? 'Deactivate Account' : 'Activate Account'; ?>">
                                            <i class="fa-solid fa-power-off <?php echo $u['status'] === 'active' ? 'text-warning' : 'text-success'; ?>"></i>
                                        </button>
                                    </form>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<!-- Add Admin Modal -->
<div class="modal fade" id="addAdminModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="account_process.php?action=create_admin" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Create Administrator Account</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Email Address</label>
                    <input type="email" name="email" class="form-control" required>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Password</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Create Admin</button>
            </div>
        </form>
    </div>
</div>

<!-- Reset Password Modal -->
<div class="modal fade" id="resetPwdModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="account_process.php?action=reset_password" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="user_id" id="reset_user_id">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Reset Password: <span id="reset_username"></span></h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-1">
                    <label class="form-label fw-medium">New Password (min 6 characters)</label>
                    <input type="password" name="new_password" class="form-control" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Update Password</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll('.reset-pwd-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('reset_user_id').value = this.dataset.id;
            document.getElementById('reset_username').innerText = this.dataset.username;
            new bootstrap.Modal(document.getElementById('resetPwdModal')).show();
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
