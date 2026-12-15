<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

try {
    $query = "SELECT s.*, c.class_name, c.section, u.email, u.username, u.status AS account_status
              FROM students s
              LEFT JOIN users u ON s.user_id = u.id
              LEFT JOIN classes c ON s.class_id = c.id
              ORDER BY s.id DESC";
    $students = $db->query($query)->fetchAll();

    $classes = $db->query("SELECT * FROM classes ORDER BY class_name ASC, section ASC")->fetchAll();
} catch (PDOException $e) {
    error_log('Student directory fetch error: ' . $e->getMessage());
    $students = [];
    $classes = [];
    set_flash('danger', 'Unable to load student records right now.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Student Registry</h4>
        <p class="page-header-subtitle">Manage enrolled students, class assignments, and portal access accounts (<?php echo count($students); ?> total).</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addStudentModal">
        <i class="fa-solid fa-user-plus me-2"></i>Enroll New Student
    </button>
</div>

<?php render_flash(); ?>

<div class="card filter-bar-card mb-4">
    <div class="card-body p-3">
        <div class="row g-3 align-items-center">
            <div class="col-md-6">
                <div class="input-group">
                    <span class="input-group-text bg-white border-end-0 text-muted" style="border-radius: 12px 0 0 12px; border-color: var(--ed-border);"><i class="fa-solid fa-magnifying-glass"></i></span>
                    <input type="text" id="studentSearch" class="form-control border-start-0" style="border-radius: 0 12px 12px 0;" placeholder="Search by name, admission number, username, or email...">
                </div>
            </div>
            <div class="col-md-3">
                <select id="classFilter" class="form-select">
                    <option value="">All Classes</option>
                    <option value="__unassigned__">Unassigned</option>
                    <?php foreach ($classes as $class): ?>
                        <option value="<?php echo (int)$class['id']; ?>">
                            <?php echo e($class['class_name'] . ' (' . $class['section'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <select id="statusFilter" class="form-select">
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
            <table class="table table-hover align-middle mb-0" id="studentTable">
                <thead>
                    <tr>
                        <th class="ps-4">Admission No</th>
                        <th>Full Name</th>
                        <th>Assigned Class</th>
                        <th>Parent Contact</th>
                        <th>Portal Account</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($students)): ?>
                        <tr><td colspan="7" class="text-center py-5 text-muted"><i class="fa-solid fa-user-graduate fa-2x mb-2 opacity-25 d-block"></i>No student accounts found.</td></tr>
                    <?php else: ?>
                        <?php foreach ($students as $row): ?>
                            <?php
                                $isLinked  = !empty($row['user_id']);
                                $accStatus = $isLinked ? ($row['account_status'] ?? 'active') : 'unlinked';
                                $rowClassToken = !empty($row['class_id']) ? (string)(int)$row['class_id'] : '__unassigned__';
                            ?>
                            <tr data-class-id="<?php echo e($rowClassToken); ?>" data-status="<?php echo e($accStatus); ?>">
                                <td class="ps-4 fw-bold font-monospace text-primary"><?php echo e($row['admission_no']); ?></td>
                                <td>
                                    <div class="fw-semibold"><?php echo e($row['name']); ?></div>
                                    <small class="text-muted"><?php echo e($row['email'] ?? 'No email'); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill">
                                        <?php echo $row['class_name'] ? e($row['class_name'] . ' - ' . $row['section']) : 'Unassigned'; ?>
                                    </span>
                                </td>
                                <td class="tabular-nums text-muted"><?php echo e($row['parent_contact'] ?: 'N/A'); ?></td>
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
                                    <button type="button" class="btn btn-sm btn-light border view-student-btn"
                                            data-admission="<?php echo e($row['admission_no']); ?>"
                                            data-name="<?php echo e($row['name']); ?>"
                                            data-class="<?php echo e($row['class_name'] ? $row['class_name'] . ' (' . $row['section'] . ')' : 'Unassigned'); ?>"
                                            data-dob="<?php echo e(format_date_safe($row['dob'])); ?>"
                                            data-contact="<?php echo e($row['parent_contact'] ?: 'N/A'); ?>"
                                            data-address="<?php echo e($row['address'] ?: 'N/A'); ?>"
                                            data-username="<?php echo e($row['username'] ?: 'Unlinked'); ?>"
                                            data-email="<?php echo e($row['email'] ?: 'N/A'); ?>"
                                            data-status="<?php echo e(ucfirst($accStatus)); ?>"
                                            title="View Profile">
                                        <i class="fa-solid fa-eye text-info"></i>
                                    </button>
                                    <?php if (!$isLinked): ?>
                                        <button type="button" class="btn btn-sm btn-outline-warning ms-1 link-student-btn"
                                                data-id="<?php echo (int)$row['id']; ?>"
                                                data-name="<?php echo e($row['name']); ?>"
                                                title="Create &amp; Link Portal Account">
                                            <i class="fa-solid fa-link"></i>
                                        </button>
                                    <?php endif; ?>
                                    <button type="button" class="btn btn-sm btn-light border edit-student-btn ms-1"
                                            data-id="<?php echo (int)$row['id']; ?>"
                                            data-linked="<?php echo $isLinked ? '1' : '0'; ?>"
                                            data-admission="<?php echo e($row['admission_no']); ?>"
                                            data-name="<?php echo e($row['name']); ?>"
                                            data-dob="<?php echo e($row['dob']); ?>"
                                            data-contact="<?php echo e($row['parent_contact']); ?>"
                                            data-address="<?php echo e($row['address']); ?>"
                                            data-class="<?php echo e($row['class_id']); ?>"
                                            data-email="<?php echo e($row['email']); ?>"
                                            data-status="<?php echo e($isLinked ? $accStatus : 'active'); ?>"
                                            title="Edit Student">
                                        <i class="fa-solid fa-pen-to-square text-primary"></i>
                                    </button>
                                    <form action="student_process.php?action=delete" method="POST" class="d-inline" onsubmit="return confirm('Permanently remove this student and their linked login account?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="student_id" value="<?php echo (int)$row['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-light border ms-1" title="Delete Student">
                                            <i class="fa-solid fa-trash text-danger"></i>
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

<!-- Modal: Add Student -->
<div class="modal fade" id="addStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="student_process.php?action=create" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-user-plus me-2"></i>Enroll Student</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Admission Number</label>
                    <input type="text" name="admission_no" class="form-control" placeholder="e.g. ADM-2026-010" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Full Legal Name</label>
                    <input type="text" name="name" class="form-control" placeholder="Enter student name" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Date of Birth</label>
                        <input type="date" name="dob" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Assigned Class</label>
                        <select name="class_id" class="form-select">
                            <option value="">Select Class Group</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo (int)$class['id']; ?>">
                                    <?php echo e($class['class_name'] . ' (' . $class['section'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Parent / Guardian Contact</label>
                    <input type="tel" name="parent_contact" class="form-control" placeholder="Contact number">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Residential Address</label>
                    <textarea name="address" class="form-control" rows="2" placeholder="Street, city, postal code"></textarea>
                </div>
                <hr class="my-4">
                <h6 class="fw-bold text-secondary mb-3">System Access Credentials</h6>
                <div class="mb-3">
                    <label class="form-label fw-medium">Unique Username</label>
                    <input type="text" name="username" class="form-control" placeholder="Login identifier" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Email Address</label>
                    <input type="email" name="email" class="form-control" placeholder="student@school.com" required>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Password</label>
                    <input type="password" name="password" class="form-control" minlength="6" placeholder="Min 6 characters" required>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Enroll Student</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: View Student -->
<div class="modal fade" id="viewStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold"><i class="fa-solid fa-id-card me-2"></i>Student Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex justify-content-between align-items-start mb-3 pb-3 border-bottom">
                    <div>
                        <h5 class="fw-bold mb-1" id="view_name"></h5>
                        <span class="badge bg-primary-subtle text-primary font-monospace" id="view_admission"></span>
                    </div>
                    <span class="badge bg-light text-dark border" id="view_status"></span>
                </div>
                <div class="row g-3 small">
                    <div class="col-6"><span class="text-muted d-block">Class</span><strong id="view_class"></strong></div>
                    <div class="col-6"><span class="text-muted d-block">Date of Birth</span><strong id="view_dob"></strong></div>
                    <div class="col-6"><span class="text-muted d-block">Parent Contact</span><strong id="view_contact"></strong></div>
                    <div class="col-6"><span class="text-muted d-block">Portal Username</span><strong id="view_username"></strong></div>
                    <div class="col-12"><span class="text-muted d-block">Email</span><strong id="view_email"></strong></div>
                    <div class="col-12"><span class="text-muted d-block">Address</span><strong id="view_address"></strong></div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Modal: Edit Student -->
<div class="modal fade" id="editStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="student_process.php?action=update" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="student_id" id="edit_student_id">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Update Student Profile</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="alert alert-warning small py-2 d-none" id="edit_unlinked_alert">
                    This profile is not linked to a login account yet. Save profile details here and use the <strong>Link</strong> button to create portal credentials.
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Admission Number</label>
                        <input type="text" name="admission_no" id="edit_admission_no" class="form-control" required>
                    </div>
                    <div class="col-6" id="edit_status_wrap">
                        <label class="form-label fw-medium">Account Status</label>
                        <select name="account_status" id="edit_status" class="form-select">
                            <option value="active">Active</option>
                            <option value="inactive">Inactive</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Full Legal Name</label>
                    <input type="text" name="name" id="edit_name" class="form-control" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Date of Birth</label>
                        <input type="date" name="dob" id="edit_dob" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Assigned Class</label>
                        <select name="class_id" id="edit_class_id" class="form-select">
                            <option value="">Select Class Group</option>
                            <?php foreach ($classes as $class): ?>
                                <option value="<?php echo (int)$class['id']; ?>"><?php echo e($class['class_name'] . ' (' . $class['section'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Parent Contact</label>
                    <input type="tel" name="parent_contact" id="edit_contact" class="form-control">
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Address</label>
                    <textarea name="address" id="edit_address" class="form-control" rows="2"></textarea>
                </div>
                <div id="edit_account_fields">
                    <div class="mb-3">
                        <label class="form-label fw-medium">Account Email</label>
                        <input type="email" name="email" id="edit_email" class="form-control" required>
                    </div>
                    <div class="mb-1">
                        <label class="form-label fw-medium">Reset Password <small class="text-muted">(leave blank to keep current)</small></label>
                        <input type="password" name="new_password" class="form-control" minlength="6" placeholder="Optional new password">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Link Student Account -->
<div class="modal fade" id="linkStudentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="student_process.php?action=link_account" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="student_id" id="link_student_id">
            <div class="modal-header bg-warning text-dark">
                <h5 class="modal-title fw-bold">Link Login Account: <span id="link_student_name"></span></h5>
                <button type="button" class="btn-close" data-bs-dismiss="modal"></button>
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
    const searchField = document.getElementById('studentSearch');
    const classField = document.getElementById('classFilter');
    const statusField = document.getElementById('statusFilter');
    const tableRows = document.querySelectorAll('#studentTable tbody tr');

    function executeFilter() {
        const queryText = searchField.value.toLowerCase();
        const selectedClass = classField.value;
        const selectedStatus = statusField.value;

        tableRows.forEach(row => {
            if (row.cells.length < 2) return;
            const matchSearch = row.innerText.toLowerCase().includes(queryText);
            const matchClass = !selectedClass || row.dataset.classId === selectedClass;
            const matchStatus = !selectedStatus || row.dataset.status === selectedStatus;
            row.style.display = (matchSearch && matchClass && matchStatus) ? '' : 'none';
        });
    }

    searchField.addEventListener('keyup', executeFilter);
    classField.addEventListener('change', executeFilter);
    statusField.addEventListener('change', executeFilter);

    document.querySelectorAll('.view-student-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('view_name').innerText = this.dataset.name;
            document.getElementById('view_admission').innerText = this.dataset.admission;
            document.getElementById('view_class').innerText = this.dataset.class;
            document.getElementById('view_dob').innerText = this.dataset.dob;
            document.getElementById('view_contact').innerText = this.dataset.contact;
            document.getElementById('view_address').innerText = this.dataset.address;
            document.getElementById('view_username').innerText = this.dataset.username;
            document.getElementById('view_email').innerText = this.dataset.email;
            document.getElementById('view_status').innerText = this.dataset.status;
            new bootstrap.Modal(document.getElementById('viewStudentModal')).show();
        });
    });

    document.querySelectorAll('.edit-student-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const linked = this.dataset.linked === '1';
            document.getElementById('edit_student_id').value = this.dataset.id;
            document.getElementById('edit_admission_no').value = this.dataset.admission;
            document.getElementById('edit_name').value = this.dataset.name;
            document.getElementById('edit_dob').value = this.dataset.dob;
            document.getElementById('edit_contact').value = this.dataset.contact;
            document.getElementById('edit_address').value = this.dataset.address;
            document.getElementById('edit_class_id').value = this.dataset.class;
            document.getElementById('edit_email').value = this.dataset.email;
            document.getElementById('edit_email').required = linked;
            document.getElementById('edit_status').value = this.dataset.status;

            document.getElementById('edit_unlinked_alert').classList.toggle('d-none', linked);
            document.getElementById('edit_account_fields').classList.toggle('d-none', !linked);
            document.getElementById('edit_status_wrap').classList.toggle('d-none', !linked);

            new bootstrap.Modal(document.getElementById('editStudentModal')).show();
        });
    });

    document.querySelectorAll('.link-student-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('link_student_id').value = this.dataset.id;
            document.getElementById('link_student_name').innerText = this.dataset.name;
            new bootstrap.Modal(document.getElementById('linkStudentModal')).show();
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>