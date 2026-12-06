<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role(['admin', 'teacher'], $db);

$role = $_SESSION['user_role'];

try {
    $exams = $db->query("SELECT e.*, c.class_name, c.section
                         FROM exams e
                         LEFT JOIN classes c ON e.class_id = c.id
                         ORDER BY e.date DESC, e.id DESC")->fetchAll();
    $classes = $db->query('SELECT id, class_name, section FROM classes ORDER BY class_name ASC, section ASC')->fetchAll();
} catch (PDOException $e) {
    error_log('Exams load error: ' . $e->getMessage());
    $exams = $classes = [];
    set_flash('danger', 'Unable to load examination schedule.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Examination Schedules</h4>
        <p class="page-header-subtitle">Configure academic assessment terms, dates, and maximum marks.</p>
    </div>
    <button class="btn btn-success" data-bs-toggle="modal" data-bs-target="#addExamModal">
        <i class="fa-solid fa-calendar-plus me-2"></i>Schedule Assessment
    </button>
</div>

<?php render_flash(); ?>

<div class="card text-dark bg-white">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Assessment Term</th>
                        <th>Exam Name</th>
                        <th>Target Class</th>
                        <th>Max Marks</th>
                        <th>Scheduled Date</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($exams)): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fa-solid fa-calendar-days fa-2x mb-2 opacity-25 d-block"></i>No active examinations scheduled.</td></tr>
                    <?php else: ?>
                        <?php foreach ($exams as $row): ?>
                            <tr>
                                <td class="ps-4"><span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-3 py-1"><?php echo e($row['term'] ?: 'General'); ?></span></td>
                                <td class="fw-bold"><?php echo e($row['exam_name']); ?></td>
                                <td class="text-muted"><?php echo $row['class_name'] ? e($row['class_name'] . ' - ' . $row['section']) : 'All Classes'; ?></td>
                                <td class="tabular-nums"><?php echo number_format((float)$row['max_marks'], 0); ?></td>
                                <td class="text-muted tabular-nums"><i class="fa-regular fa-calendar me-2 opacity-75"></i><?php echo date('M d, Y', strtotime($row['date'])); ?></td>
                                <td class="text-end pe-4 text-nowrap">
                                    <a href="results.php?exam_id=<?php echo (int)$row['id']; ?><?php echo $row['class_id'] ? '&class_id=' . (int)$row['class_id'] : ''; ?>" class="btn btn-sm btn-outline-primary" title="Enter Marks">
                                        <i class="fa-solid fa-pen-ruler me-1"></i>Marks
                                    </a>
                                    <?php if ($role === 'admin'): ?>
                                        <form action="exam_process.php?action=delete" method="POST" class="d-inline" onsubmit="return confirm('Delete this exam and all its recorded marks?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="exam_id" value="<?php echo (int)$row['id']; ?>">
                                            <button type="submit" class="btn btn-sm btn-light border ms-1" title="Delete Exam">
                                                <i class="fa-solid fa-trash text-danger"></i>
                                            </button>
                                        </form>
                                    <?php endif; ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="modal fade" id="addExamModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="exam_process.php?action=create" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">Create Exam Schedule</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Academic Term</label>
                    <input type="text" name="term" class="form-control" placeholder="e.g. First Term, Mid-Year, Finals" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Exam Name</label>
                    <input type="text" name="exam_name" class="form-control" placeholder="e.g. Term 1 Comprehensive Exam" required>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Scheduled Date</label>
                        <input type="date" name="date" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Default Max Marks</label>
                        <input type="number" step="1" min="1" max="1000" name="max_marks" class="form-control" value="100" required>
                    </div>
                </div>
                <div class="mt-3">
                    <label class="form-label fw-medium">Target Class (Optional)</label>
                    <select name="class_id" class="form-select">
                        <option value="">All Classes</option>
                        <?php foreach ($classes as $c): ?>
                            <option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['class_name'] . ' (' . $c['section'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success text-white px-4">Publish Schedule</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>