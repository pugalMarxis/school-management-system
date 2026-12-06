<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

try {
    $subjects = $db->query('SELECT * FROM subjects ORDER BY subject_name ASC')->fetchAll();
    $classes  = $db->query('SELECT id, class_name, section FROM classes ORDER BY class_name ASC, section ASC')->fetchAll();
    $teachers = $db->query('SELECT id, employee_id, name FROM teachers ORDER BY name ASC')->fetchAll();

    $assignments = $db->query("SELECT cs.id, c.class_name, c.section, s.subject_code, s.subject_name, t.name AS teacher_name
                               FROM class_subjects cs
                               JOIN classes c ON cs.class_id = c.id
                               JOIN subjects s ON cs.subject_id = s.id
                               LEFT JOIN teachers t ON cs.teacher_id = t.id
                               ORDER BY c.class_name ASC, c.section ASC, s.subject_name ASC")->fetchAll();
} catch (PDOException $e) {
    error_log('Subject load error: ' . $e->getMessage());
    $subjects = $classes = $teachers = $assignments = [];
    set_flash('danger', 'Unable to load subject catalog.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Subject Curriculum &amp; Assignments</h4>
        <p class="page-header-subtitle">Manage subjects and assign them to classes and instructors (<?php echo count($subjects); ?> subjects).</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#assignSubjectModal">
            <i class="fa-solid fa-link me-2"></i>Assign to Class/Teacher
        </button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addSubjectModal">
            <i class="fa-solid fa-book-medical me-2"></i>Create New Subject
        </button>
    </div>
</div>

<?php render_flash(); ?>

<div class="row g-4">
    <div class="col-12 col-lg-5">
        <div class="card text-dark bg-white h-100">
            <div class="card-header p-4">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-book text-primary me-2"></i>Subject Catalog</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Code</th>
                                <th>Subject Name</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($subjects)): ?>
                                <tr><td colspan="3" class="text-center py-5 text-muted">No course units cataloged.</td></tr>
                            <?php else: ?>
                                <?php foreach ($subjects as $row): ?>
                                    <tr>
                                        <td class="ps-4"><span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace px-3 py-1 rounded-pill"><?php echo e($row['subject_code']); ?></span></td>
                                        <td>
                                            <div class="fw-semibold"><?php echo e($row['subject_name']); ?></div>
                                            <?php if (!empty($row['description'])): ?>
                                                <small class="text-muted"><?php echo e($row['description']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4 text-nowrap">
                                            <button type="button" class="btn btn-sm btn-light border edit-subject-btn"
                                                    data-id="<?php echo (int)$row['id']; ?>"
                                                    data-code="<?php echo e($row['subject_code']); ?>"
                                                    data-name="<?php echo e($row['subject_name']); ?>"
                                                    data-desc="<?php echo e($row['description']); ?>"
                                                    title="Edit Subject">
                                                <i class="fa-solid fa-pen text-primary"></i>
                                            </button>
                                            <form action="subject_process.php?action=delete" method="POST" class="d-inline" onsubmit="return confirm('Delete this subject and its related exam/timetable entries?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="subject_id" value="<?php echo (int)$row['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-light border ms-1" title="Delete Subject">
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
    </div>

    <div class="col-12 col-lg-7">
        <div class="card text-dark bg-white h-100">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-chalkboard-user text-success me-2"></i>Class &amp; Teacher Subject Assignments</h6>
                <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1"><?php echo count($assignments); ?> Links</span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Class</th>
                                <th>Subject</th>
                                <th>Assigned Teacher</th>
                                <th class="text-end pe-4">Remove</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($assignments)): ?>
                                <tr><td colspan="4" class="text-center py-5 text-muted">No class-subject assignments yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($assignments as $as): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold"><?php echo e($as['class_name'] . ' - ' . $as['section']); ?></td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary font-monospace me-1"><?php echo e($as['subject_code']); ?></span>
                                            <?php echo e($as['subject_name']); ?>
                                        </td>
                                        <td class="text-muted"><?php echo e($as['teacher_name'] ?: 'Unassigned'); ?></td>
                                        <td class="text-end pe-4">
                                            <form action="subject_process.php?action=unassign" method="POST" class="d-inline" onsubmit="return confirm('Remove this class-subject assignment?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="assignment_id" value="<?php echo (int)$as['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-light border" title="Unassign">
                                                    <i class="fa-solid fa-link-slash text-danger"></i>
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
</div>

<!-- Add Subject Modal -->
<div class="modal fade" id="addSubjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="subject_process.php?action=create" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Add Subject Entry</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Subject Code</label>
                    <input type="text" name="subject_code" class="form-control" placeholder="e.g. CS-101" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Subject Name</label>
                    <input type="text" name="subject_name" class="form-control" placeholder="e.g. Intro to Databases" required>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Description (Optional)</label>
                    <input type="text" name="description" class="form-control" placeholder="Brief syllabus note">
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Save Subject</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Subject Modal -->
<div class="modal fade" id="editSubjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="subject_process.php?action=update" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="subject_id" id="edit_subject_id">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Edit Subject</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Subject Code</label>
                    <input type="text" name="subject_code" id="edit_subject_code" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Subject Name</label>
                    <input type="text" name="subject_name" id="edit_subject_name" class="form-control" required>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Description</label>
                    <input type="text" name="description" id="edit_subject_desc" class="form-control">
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Update Subject</button>
            </div>
        </form>
    </div>
</div>

<!-- Assign Subject Modal -->
<div class="modal fade" id="assignSubjectModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="subject_process.php?action=assign" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">Assign Subject to Class &amp; Teacher</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Class</label>
                    <select name="class_id" class="form-select" required>
                        <option value="">-- Choose Class --</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['class_name'] . ' (' . $c['section'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Subject</label>
                    <select name="subject_id" class="form-select" required>
                        <option value="">-- Choose Subject --</option>
                        <?php foreach ($subjects as $s): ?>
                            <option value="<?php echo (int)$s['id']; ?>"><?php echo e($s['subject_code'] . ' - ' . $s['subject_name']); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Assigned Teacher (Optional)</label>
                    <select name="teacher_id" class="form-select">
                        <option value="">-- Unassigned --</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name'] . ' (' . $t['employee_id'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success text-white px-4">Save Assignment</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll('.edit-subject-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_subject_id').value = this.dataset.id;
            document.getElementById('edit_subject_code').value = this.dataset.code;
            document.getElementById('edit_subject_name').value = this.dataset.name;
            document.getElementById('edit_subject_desc').value = this.dataset.desc;
            new bootstrap.Modal(document.getElementById('editSubjectModal')).show();
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>