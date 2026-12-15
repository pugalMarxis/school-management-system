<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

try {
    $query = "SELECT t.*, u.email AS account_email, u.username, u.status AS account_status,
                     (SELECT COUNT(*) FROM classes c
                      WHERE c.class_teacher_id = t.id
                         OR EXISTS (SELECT 1 FROM class_subjects cs WHERE cs.class_id = c.id AND cs.teacher_id = t.id)
                         OR EXISTS (SELECT 1 FROM timetables tt WHERE tt.class_id = c.id AND tt.teacher_id = t.id)
                     ) AS assigned_classes
              FROM teachers t
              LEFT JOIN users u ON t.user_id = u.id
              ORDER BY t.id DESC";
    $teachers = $db->query($query)->fetchAll();
} catch (PDOException $e) {
    error_log('Teacher directory error: ' . $e->getMessage());
    $teachers = [];
    set_flash('danger', 'Unable to load faculty records right now.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Faculty Directory</h4>
        <p class="page-header-subtitle">Manage faculty profiles, subject specializations, and system credentials (<?php echo count($teachers); ?> total).</p>
    </div>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addTeacherModal">
        <i class="fa-solid fa-user-plus me-2"></i>Add Faculty Member
    </button>
</div>

<?php render_flash(); ?>

<div class="card filter-bar-card mb-4">
    <div class="card-body p-3">
        <div class="row g-3 align-items-center">
            <div class="col-md-8">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted" style="border-radius: 12px 0 0 12px; border-color: var(--ed-border);"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="teacherSearch" class="form-control border-start-0" style="border-radius: 0 12px 12px 0;" placeholder="Search by faculty name, employee ID, email, or specialization...">
                </div>
            </div>
            <div class="col-md-4">
                <select id="teacherStatusFilter" class="form-select">
                    <option value="">All Account Statuses</option>
                    <option value="active">Active</option>
                    <option value="inactive">Inactive</option>
                    <option value="unlinked">Unlinked</option>
                </select>
            </div>
        </div>
    </div>
</div>

<div class="card text-dark bg-white">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0" id="teacherTable">
                <thead>
                    <tr>
                        <th class="ps-4">Employee ID</th>
                        <th>Name</th>
                        <th>Specialization</th>
                        <th>Contact</th>
                        <th>Portal Account</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($teachers)): ?>
                        <tr><td colspan="7" class="text-center py-5 text-muted"><i class="fa-solid fa-chalkboard-user fa-2x mb-2 opacity-25 d-block"></i>No faculty entries currently mapped.</td></tr>
                    <?php else: ?>
                        <?php foreach ($teachers as $row): ?>
                            <?php
                                $isLinked     = !empty($row['user_id']);
                                $accStatus    = $isLinked ? ($row['account_status'] ?? 'active') : 'unlinked';
                                $displayEmail = $row['account_email'] ?: ($row['email'] ?? '');
                            ?>
                            <tr data-status="<?php echo e($accStatus); ?>">
                                <td class="ps-4 fw-bold font-monospace text-primary"><?php echo e($row['employee_id']); ?></td>
                                <td>
                                    <div class="fw-semibold"><?php echo e($row['name']); ?></div>
                                    <small class="text-muted"><?php echo e($displayEmail ?: 'No email'); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                                        <?php echo e($row['subject_specialization'] ?: 'Generalist'); ?>
                                    </span>
                                </td>
                                <td class="tabular-nums text-muted"><?php echo e($row['contact'] ?: 'N/A'); ?></td>
                                <td><span class="badge bg-light text-secondary border rounded-pill px-2 py-1"><?php echo e($row['username'] ?: 'Unlinked'); ?></span></td>
                                <td>
                                    <?php if (!$isLinked): ?>
                                        <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1">Unlinked</span>
                                    <?php elseif ($accStatus === 'active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-danger-subtle text-danger border border-danger-subtle rounded-pill px-2 py-1">Inactive</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <button type="button" class="btn btn-sm btn-light border view-teacher-btn"
                                            data-empid="<?php echo e($row['employee_id']); ?>"
                                            data-name="<?php echo e($row['name']); ?>"
                                            data-spec="<?php echo e($row['subject_specialization'] ?: 'Generalist'); ?>"
                                            data-contact="<?php echo e($row['contact'] ?: 'N/A'); ?>"
                                            data-email="<?php echo e($displayEmail ?: 'N/A'); ?>"
                                            data-username="<?php echo e($row['username'] ?: 'Unlinked'); ?>"
                                            data-classes="<?php echo (int)$row['assigned_classes']; ?>"
                                            data-status="<?php echo e(ucfirst($accStatus)); ?>"
                                            title="View Profile">
                                        <i class="fa-solid fa-eye text-info"></i>
                                    </button>
                                    <?php if (!$isLinked): ?>
                                        <button type="button" class="btn btn-sm btn-outline-warning ms-1 link-teacher-btn"
                                                data-id="<?php echo (int)$row['id']; ?>"
                                                data-name="<?php echo e($row['name']); ?>"
                                                data-email="<?php echo e($displayEmail); ?>"
                                                title="Create &amp; Link Portal Account">
                                            <i class="fa-solid fa-link"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-light border edit-teacher-btn ms-1"
                                            data-id="<?php echo (int)$row['id']; ?>"
                                            data-linked="<?php echo $isLinked ? '1' : '0'; ?>"
                                            data-empid="<?php echo e($row['employee_id']); ?>"
                                            data-name="<?php echo e($row['name']); ?>"
                                            data-spec="<?php echo e($row['subject_specialization']); ?>"
                                            data-contact="<?php echo e($row['contact']); ?>"
                                            data-email="<?php echo e($displayEmail); ?>"
                                            data-status="<?php echo e($isLinked ? $accStatus : 'active'); ?>"
                                            title="Edit Faculty">
                                        <i class="fa-solid fa-user-pen text-success"></i>
                                    </button>
                                    <form action="teacher_process.php?action=delete" method="POST" class="d-inline" onsubmit="return confirm('Remove this faculty member, their timetable slots, and their linked login account?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="teacher_id" value="<?php echo (int)$row['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-light border ms-1" title="Delete Faculty">
                                            <i class="fa-solid fa-trash-can text-danger"></i>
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

<!-- Modal: Add Teacher -->
<div class="modal fade" id="addTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="teacher_process.php?action=create" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-2"></i>Add Faculty Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Employee ID</label>
                    <input type="text" name="employee_id" class="form-control" placeholder="e.g. EMP-2026-04" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Full Legal Name</label>
                    <input type="text" name="name" class="form-control" placeholder="Enter teacher name" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Subject Specialization</label>
                    <input type="text" name="subject_specialization" class="form-control" placeholder="e.g. Applied Mathematics">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Contact Number</label>
                    <input type="tel" name="contact" class="form-control" placeholder="Phone reference number">
                </div>
                <hr class="my-4">
                <h6 class="fw-bold text-secondary mb-3">System Access Credentials</h6>
                <div class="mb-3">
                    <label class="form-label fw-medium">Unique Username</label>
                    <input type="text" name="username" class="form-control" placeholder="System login handle" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="faculty@school.com" required>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Password</label>
                    <input type="password" name="password" class="form-control" minlength="6" placeholder="Min 6 characters" required>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
                <button type="submit" class="btn btn-success px-4 text-white">Create Faculty Account</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: View Teacher -->
<div class="modal fade" id="viewTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-id-badge me-2"></i>Faculty Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3 pb-3 border-bottom">
                    <div>
                        <h5 class="fw-bold mb-1" id="v_t_name"></h5>
                        <span class="badge bg-primary-subtle text-primary font-monospace" id="v_t_empid"></span>
                    </div>
                    <span class="badge bg-light text-dark border" id="v_t_status"></span>
                </div>
                <div class="row g-3 small">
                    <div class="col-12"><span class="text-muted d-block">Specialization</span><strong id="v_t_spec"></strong></div>
                    <div class="col-6"><span class="text-muted d-block">Contact</span><strong id="v_t_contact"></strong></div>
                    <div class="col-6"><span class="text-muted d-block">Assigned Classes</span><strong id="v_t_classes"></strong></div>
                    <div class="col-6"><span class="text-muted d-block">Portal Username</span><strong id="v_t_username"></strong></div>
                    <div class="col-6"><span class="text-muted d-block">Email</span><strong id="v_t_email"></strong></div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Edit Teacher -->
<div class="modal fade" id="editTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="teacher_process.php?action=update" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="teacher_id" id="edit_teacher_id">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Update Faculty Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-warning small py-2 d-none" id="edit_t_unlinked_alert">
                    This faculty profile is not linked to a login account yet. Use the <strong>Link</strong> button to create portal credentials.
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Employee ID</label>
                        <input type="text" name="employee_id" id="edit_employee_id" class="form-control" required>
                    </div>
                    <div class="col-6" id="edit_t_status_wrap">
                        <label class="form-label fw-medium">Account Status</label>
                        <select name="account_status" id="edit_t_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Full Legal Name</label>
                    <input type="text" name="name" id="edit_t_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Subject Specialization</label>
                    <input type="text" name="subject_specialization" id="edit_t_spec" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Contact Number</label>
                    <input type="tel" name="contact" id="edit_t_contact" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Email Address</label>
                    <input type="email" name="email" id="edit_t_email" class="form-control">
                </div>
                <div class="mb-1" id="edit_t_pwd_wrap">
                    <label class="form-label fw-medium">Reset Password <small class="text-muted">(leave blank to keep current)</small></label>
                    <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Optional new password">
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success px-4 text-white">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Link Teacher Account -->
<div class="modal fade" id="linkTeacherModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="teacher_process.php?action=link_account" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="teacher_id" id="link_teacher_id">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold">Link Login Account: <span id="link_teacher_name"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Username</label>
                    <input type="text" name="username" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Email Address</label>
                    <input type="email" name="email" id="link_teacher_email" class="form-control" required>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Initial Password</label>
                    <input type="password" name="password" class="form-control" minlength="6" required>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Create &amp; Link</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const searchInput = document.getElementById('teacherSearch');
    const statusSelect = document.getElementById('teacherStatusFilter');
    const rows = document.querySelectorAll('#teacherTable tbody tr');

    function filterTeachers() {
        const token = searchInput.value.toLowerCase();
        const statusVal = statusSelect.value;
        rows.forEach(row => {
            if (row.cells.length < 2) return;
            const matchText = row.innerText.toLowerCase().includes(token);
            const matchStatus = !statusVal || row.dataset.status === statusVal;
            row.style.display = (matchText && matchStatus) ? '' : 'none';
        });
    }

    searchInput.addEventListener('keyup', filterTeachers);
    statusSelect.addEventListener('change', filterTeachers);

    document.querySelectorAll('.view-teacher-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('v_t_name').innerText = this.dataset.name;
            document.getElementById('v_t_empid').innerText = this.dataset.empid;
            document.getElementById('v_t_spec').innerText = this.dataset.spec;
            document.getElementById('v_t_contact').innerText = this.dataset.contact;
            document.getElementById('v_t_classes').innerText = this.dataset.classes + ' Class(es)';
            document.getElementById('v_t_username').innerText = this.dataset.username;
            document.getElementById('v_t_email').innerText = this.dataset.email;
            document.getElementById('v_t_status').innerText = this.dataset.status;
            new bootstrap.Modal(document.getElementById('viewTeacherModal')).show();
        });
    });

    document.querySelectorAll('.edit-teacher-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const linked = this.dataset.linked === '1';
            document.getElementById('edit_teacher_id').value = this.dataset.id;
            document.getElementById('edit_employee_id').value = this.dataset.empid;
            document.getElementById('edit_t_name').value = this.dataset.name;
            document.getElementById('edit_t_spec').value = this.dataset.spec;
            document.getElementById('edit_t_contact').value = this.dataset.contact;
            document.getElementById('edit_t_email').value = this.dataset.email;
            document.getElementById('edit_t_email').required = linked;
            document.getElementById('edit_t_status').value = this.dataset.status;

            document.getElementById('edit_t_unlinked_alert').classList.toggle('d-none', linked);
            document.getElementById('edit_t_status_wrap').classList.toggle('d-none', !linked);
            document.getElementById('edit_t_pwd_wrap').classList.toggle('d-none', !linked);

            new bootstrap.Modal(document.getElementById('editTeacherModal')).show();
        });
    });

    document.querySelectorAll('.link-teacher-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('link_teacher_id').value = this.dataset.id;
            document.getElementById('link_teacher_name').innerText = this.dataset.name;
            document.getElementById('link_teacher_email').value = this.dataset.email || '';
            new bootstrap.Modal(document.getElementById('linkTeacherModal')).show();
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>