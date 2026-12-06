<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

$view_id = (int)($_GET['view_id'] ?? 0);
$submissions = [];
$viewAssignment = null;

try {
    $assignments = $db->query("SELECT a.*, c.class_name, c.section, s.subject_name, s.subject_code, t.name AS teacher_name,
                                      (SELECT COUNT(*) FROM assignment_submissions sub WHERE sub.assignment_id = a.id) AS submission_count
                               FROM assignments a
                               JOIN classes c ON a.class_id = c.id
                               JOIN subjects s ON a.subject_id = s.id
                               LEFT JOIN teachers t ON a.teacher_id = t.id
                               ORDER BY FIELD(a.status, 'Active', 'Closed'), a.due_date ASC, a.id DESC")->fetchAll();

    $classes  = $db->query('SELECT id, class_name, section FROM classes ORDER BY class_name ASC, section ASC')->fetchAll();
    $subjects = $db->query('SELECT id, subject_code, subject_name FROM subjects ORDER BY subject_name ASC')->fetchAll();
    $teachers = $db->query('SELECT id, name, employee_id FROM teachers ORDER BY name ASC')->fetchAll();

    if ($view_id > 0) {
        $aStmt = $db->prepare("SELECT a.*, c.class_name, c.section, s.subject_name
                               FROM assignments a
                               JOIN classes c ON a.class_id = c.id
                               JOIN subjects s ON a.subject_id = s.id
                               WHERE a.id = :id LIMIT 1");
        $aStmt->execute([':id' => $view_id]);
        $viewAssignment = $aStmt->fetch();

        if ($viewAssignment) {
            $subStmt = $db->prepare("SELECT sub.*, st.name AS student_name, st.admission_no
                                     FROM assignment_submissions sub
                                     JOIN students st ON sub.student_id = st.id
                                     WHERE sub.assignment_id = :aid
                                     ORDER BY sub.submitted_at DESC");
            $subStmt->execute([':aid' => $view_id]);
            $submissions = $subStmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    error_log('Admin assignments load error: ' . $e->getMessage());
    $assignments = $classes = $subjects = $teachers = [];
    set_flash('danger', 'Unable to load assignments.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Assignment Management</h4>
        <p class="page-header-subtitle">Create class coursework, monitor due dates, and review student submissions.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addAssignmentModal">
        <i class="fa-solid fa-plus me-2"></i>Create Assignment
    </button>
</div>

<?php render_flash(); ?>

<div class="card bg-white mb-4">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Title</th>
                        <th>Class &amp; Subject</th>
                        <th>Instructor</th>
                        <th>Due Date</th>
                        <th>Submissions</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($assignments)): ?>
                        <tr><td colspan="7" class="text-center py-5 text-muted"><i class="fa-solid fa-list-check fa-2x mb-2 opacity-25 d-block"></i>No assignments created yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($assignments as $a): ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?php echo e($a['title']); ?></div>
                                    <?php if (!empty($a['description'])): ?>
                                        <small class="text-muted"><?php echo e(mb_strimwidth($a['description'], 0, 70, '...')); ?></small>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <div class="fw-semibold"><?php echo e($a['class_name'] . ' - ' . $a['section']); ?></div>
                                    <small class="text-primary font-monospace"><?php echo e($a['subject_code']); ?></small> <small class="text-muted"><?php echo e($a['subject_name']); ?></small>
                                </td>
                                <td class="text-muted"><?php echo e($a['teacher_name'] ?: 'Admin'); ?></td>
                                <td class="tabular-nums text-muted"><?php echo date('M d, Y', strtotime($a['due_date'])); ?></td>
                                <td>
                                    <a href="assignments.php?view_id=<?php echo (int)$a['id']; ?>" class="badge bg-info-subtle text-info border border-info-subtle rounded-pill px-3 py-1 text-decoration-none">
                                        <?php echo (int)$a['submission_count']; ?> Submitted
                                    </a>
                                </td>
                                <td>
                                    <?php if ($a['status'] === 'Active'): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Active</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-1">Closed</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="assignments.php?view_id=<?php echo (int)$a['id']; ?>" class="btn btn-sm btn-light border" title="View Submissions">
                                        <i class="fa-solid fa-folder-open text-primary"></i>
                                    </a>
                                    <form action="assignment_process.php?action=toggle" method="POST" class="d-inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="assignment_id" value="<?php echo (int)$a['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-light border ms-1" title="Toggle Active/Closed">
                                            <i class="fa-solid fa-power-off <?php echo $a['status'] === 'Active' ? 'text-warning' : 'text-success'; ?>"></i>
                                        </button>
                                    </form>
                                    <form action="assignment_process.php?action=delete" method="POST" class="d-inline" onsubmit="return confirm('Delete this assignment and all student submissions?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="assignment_id" value="<?php echo (int)$a['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-light border ms-1" title="Delete Assignment">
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

<?php if ($viewAssignment): ?>
<div class="card bg-white">
    <div class="card-header p-4 d-flex justify-content-between align-items-center">
        <div>
            <h6 class="m-0 fw-bold">Submissions: <?php echo e($viewAssignment['title']); ?></h6>
            <small class="text-muted"><?php echo e($viewAssignment['class_name'] . ' (' . $viewAssignment['section'] . ') &bull; ' . $viewAssignment['subject_name']); ?></small>
        </div>
        <a href="assignments.php" class="btn btn-sm btn-light border">Close</a>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead>
                <tr>
                    <th class="ps-4">Student</th>
                    <th>Submission</th>
                    <th>Submitted At</th>
                    <th>Marks / Feedback</th>
                    <th class="text-end pe-4">Grade</th>
                </tr>
            </thead>
            <tbody>
                <?php if (empty($submissions)): ?>
                    <tr><td colspan="5" class="text-center py-4 text-muted">No submissions received yet.</td></tr>
                <?php else: ?>
                    <?php foreach ($submissions as $sub): ?>
                        <tr>
                            <td class="ps-4">
                                <div class="fw-semibold"><?php echo e($sub['student_name']); ?></div>
                                <small class="text-muted font-monospace"><?php echo e($sub['admission_no']); ?></small>
                            </td>
                            <td style="max-width: 340px;"><div class="small"><?php echo nl2br(e($sub['submission_text'])); ?></div></td>
                            <td class="small text-muted tabular-nums"><?php echo date('M d, Y h:i A', strtotime($sub['submitted_at'])); ?></td>
                            <td>
                                <?php if ($sub['status'] === 'Graded'): ?>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle"><?php echo number_format((float)$sub['marks'], 1); ?></span>
                                    <div class="small text-muted"><?php echo e($sub['feedback']); ?></div>
                                <?php else: ?>
                                    <span class="text-muted small">Pending review</span>
                                <?php endif; ?>
                            </td>
                            <td class="text-end pe-4">
                                <form action="assignment_process.php?action=grade" method="POST" class="d-inline-flex gap-1 align-items-center">
                                    <?php echo csrf_field(); ?>
                                    <input type="hidden" name="submission_id" value="<?php echo (int)$sub['id']; ?>">
                                    <input type="hidden" name="assignment_id" value="<?php echo (int)$viewAssignment['id']; ?>">
                                    <input type="number" step="0.5" min="0" max="100" name="marks" class="form-control form-control-sm" style="width: 75px;" value="<?php echo e($sub['marks']); ?>" placeholder="Marks" required>
                                    <input type="text" name="feedback" class="form-control form-control-sm" style="width: 140px;" value="<?php echo e($sub['feedback']); ?>" placeholder="Feedback">
                                    <button type="submit" class="btn btn-sm btn-primary">Save</button>
                                </form>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                <?php endif; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<div class="modal fade" id="addAssignmentModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="assignment_process.php?action=create" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">New Class Assignment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Assignment Title</label>
                    <input type="text" name="title" class="form-control" placeholder="e.g. SQL Normalization Lab" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Class</label>
                        <select name="class_id" class="form-select" required>
                            <option value="">-- Choose Class --</option>
                            <?php foreach ($classes as $c): ?>
                                <option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['class_name'] . ' (' . $c['section'] . ')'); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Subject</label>
                        <select name="subject_id" class="form-select" required>
                            <option value="">-- Choose Subject --</option>
                            <?php foreach ($subjects as $s): ?>
                                <option value="<?php echo (int)$s['id']; ?>"><?php echo e($s['subject_code'] . ' - ' . $s['subject_name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Teacher (Optional)</label>
                        <select name="teacher_id" class="form-select">
                            <option value="">-- Admin / General --</option>
                            <?php foreach ($teachers as $t): ?>
                                <option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name']); ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Due Date</label>
                        <input type="date" name="due_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+7 days')); ?>" required>
                    </div>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Instructions</label>
                    <textarea name="description" class="form-control" rows="3" placeholder="Assignment instructions and requirements..."></textarea>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Publish Assignment</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
