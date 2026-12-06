<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

$view_class_id = (int)($_GET['view_id'] ?? 0);
$rosterStudents = [];
$viewClassInfo  = null;

try {
    $query = "SELECT c.*, t.name AS class_teacher_name, COUNT(s.id) AS student_count
              FROM classes c
              LEFT JOIN teachers t ON c.class_teacher_id = t.id
              LEFT JOIN students s ON c.id = s.class_id
              GROUP BY c.id
              ORDER BY c.class_name ASC, c.section ASC";
    $classes = $db->query($query)->fetchAll();

    $teachers = $db->query("SELECT id, employee_id, name FROM teachers ORDER BY name ASC")->fetchAll();

    if ($view_class_id > 0) {
        $cStmt = $db->prepare('SELECT c.*, t.name AS class_teacher_name FROM classes c LEFT JOIN teachers t ON c.class_teacher_id = t.id WHERE c.id = :id LIMIT 1');
        $cStmt->execute([':id' => $view_class_id]);
        $viewClassInfo = $cStmt->fetch();

        if ($viewClassInfo) {
            $sStmt = $db->prepare('SELECT id, admission_no, name, dob, parent_contact FROM students WHERE class_id = :cid ORDER BY name ASC');
            $sStmt->execute([':cid' => $view_class_id]);
            $rosterStudents = $sStmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    error_log('Class management load error: ' . $e->getMessage());
    $classes = [];
    $teachers = [];
    set_flash('danger', 'Unable to load classes right now.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Class &amp; Section Management</h4>
        <p class="page-header-subtitle">Configure grade levels, sections, rooms, class teachers, and view enrolled students.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addClassModal">
        <i class="fa-solid fa-layer-group me-2"></i>Create New Class
    </button>
</div>

<?php render_flash(); ?>

<div class="card text-dark bg-white mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Class Level</th>
                        <th>Section</th>
                        <th>Room</th>
                        <th>Class Teacher</th>
                        <th>Enrolled Students</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($classes)): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fa-solid fa-school fa-2x mb-2 opacity-25 d-block"></i>No classes configured yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($classes as $row): ?>
                            <tr>
                                <td class="ps-4 fw-bold text-primary"><?php echo e($row['class_name']); ?></td>
                                <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1"><?php echo e($row['section']); ?></span></td>
                                <td class="text-muted"><i class="fa-solid fa-door-open me-2 opacity-50"></i><?php echo e($row['room_no'] ?: 'Unassigned'); ?></td>
                                <td>
                                    <?php if (!empty($row['class_teacher_name'])): ?>
                                        <span class="fw-medium"><?php echo e($row['class_teacher_name']); ?></span>
                                    <?php else: ?>
                                        <span class="text-muted small">Not Assigned</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <a href="classes.php?view_id=<?php echo (int)$row['id']; ?>" class="text-decoration-none">
                                        <span class="badge tabular-nums <?php echo ($row['student_count'] > 0) ? 'bg-success-subtle text-success border border-success-subtle' : 'bg-secondary-subtle text-secondary border'; ?> rounded-pill px-3 py-1">
                                            <?php echo (int)$row['student_count']; ?> Students
                                        </span>
                                    </a>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="classes.php?view_id=<?php echo (int)$row['id']; ?>" class="btn btn-sm btn-light border" title="View Students">
                                        <i class="fa-solid fa-users text-info"></i>
                                    </a>
                                    <button type="button" class="btn btn-sm btn-light border edit-class-btn ms-1"
                                            data-id="<?php echo (int)$row['id']; ?>"
                                            data-name="<?php echo e($row['class_name']); ?>"
                                            data-section="<?php echo e($row['section']); ?>"
                                            data-room="<?php echo e($row['room_no']); ?>"
                                            data-teacher="<?php echo e($row['class_teacher_id']); ?>"
                                            title="Edit Class">
                                        <i class="fa-solid fa-pen text-primary"></i>
                                    </button>
                                    <form action="class_process.php?action=delete" method="POST" class="d-inline" onsubmit="return confirm('Delete this class? Enrolled students will become Unassigned.');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="class_id" value="<?php echo (int)$row['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-light border ms-1" title="Delete Class">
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

<?php if ($viewClassInfo): ?>
<div class="card bg-white">
    <div class="card-header p-4 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="m-0 fw-bold text-dark">
                <i class="fa-solid fa-users text-primary me-2"></i>
                Students in <?php echo e($viewClassInfo['class_name'] . ' (' . $viewClassInfo['section'] . ')'); ?>
            </h6>
            <small class="text-muted">Class Teacher: <?php echo e($viewClassInfo['class_teacher_name'] ?: 'Not Assigned'); ?></small>
        </div>
        <a href="classes.php" class="btn btn-sm btn-light border">Close Roster</a>
    </div>
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Admission No</th>
                        <th>Student Name</th>
                        <th>Date of Birth</th>
                        <th class="pe-4">Parent Contact</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($rosterStudents)): ?>
                        <tr><td colspan="4" class="text-center py-4 text-muted">No students enrolled in this class yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($rosterStudents as $stu): ?>
                            <tr>
                                <td class="ps-4 font-monospace fw-bold text-primary"><?php echo e($stu['admission_no']); ?></td>
                                <td class="fw-semibold"><?php echo e($stu['name']); ?></td>
                                <td class="tabular-nums text-muted"><?php echo e($stu['dob'] ?: 'N/A'); ?></td>
                                <td class="pe-4 tabular-nums text-muted"><?php echo e($stu['parent_contact'] ?: 'N/A'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>
<?php endif; ?>

<!-- Add Class Modal -->
<div class="modal fade" id="addClassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="class_process.php?action=create" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Define New Class</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Class / Grade Level</label>
                    <input type="text" name="class_name" class="form-control" placeholder="e.g. Grade 10" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Section</label>
                    <input type="text" name="section" class="form-control" placeholder="e.g. Sec-A, Science" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Room Number (Optional)</label>
                    <input type="text" name="room_no" class="form-control" placeholder="e.g. Room 104">
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Class Teacher (Optional)</label>
                    <select name="class_teacher_id" class="form-select">
                        <option value="">-- Unassigned --</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name'] . ' (' . $t['employee_id'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Create Class</button>
            </div>
        </form>
    </div>
</div>

<!-- Edit Class Modal -->
<div class="modal fade" id="editClassModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="class_process.php?action=update" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="class_id" id="edit_class_id">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Edit Class Details</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Class / Grade Level</label>
                    <input type="text" name="class_name" id="edit_class_name" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Section</label>
                    <input type="text" name="section" id="edit_section" class="form-control" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Room Number</label>
                    <input type="text" name="room_no" id="edit_room" class="form-control">
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Class Teacher</label>
                    <select name="class_teacher_id" id="edit_class_teacher" class="form-select">
                        <option value="">-- Unassigned --</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name'] . ' (' . $t['employee_id'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Save Changes</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll('.edit-class-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_class_id').value = this.dataset.id;
            document.getElementById('edit_class_name').value = this.dataset.name;
            document.getElementById('edit_section').value = this.dataset.section;
            document.getElementById('edit_room').value = this.dataset.room;
            document.getElementById('edit_class_teacher').value = this.dataset.teacher;
            new bootstrap.Modal(document.getElementById('editClassModal')).show();
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>