<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role(['admin', 'teacher'], $db);

$role        = $_SESSION['user_role'];
$target_date = $_GET['date'] ?? date('Y-m-d');
$class_id    = (int)($_GET['class_id'] ?? 0);
$students    = [];
$classes     = [];

try {
    if ($role === 'teacher') {
        $teacher = get_teacher_by_user($db, (int)$_SESSION['user_id']);
        if ($teacher) {
            $cStmt = $db->prepare("SELECT DISTINCT c.*
                                   FROM classes c
                                   LEFT JOIN class_subjects cs ON cs.class_id = c.id
                                   LEFT JOIN timetables tt ON tt.class_id = c.id
                                   WHERE c.class_teacher_id = :t1 OR cs.teacher_id = :t2 OR tt.teacher_id = :t3
                                   ORDER BY c.class_name ASC, c.section ASC");
            $cStmt->execute([
                ':t1' => (int)$teacher['id'],
                ':t2' => (int)$teacher['id'],
                ':t3' => (int)$teacher['id'],
            ]);
            $classes = $cStmt->fetchAll();
        }
    } else {
        $classes = $db->query('SELECT * FROM classes ORDER BY class_name ASC, section ASC')->fetchAll();
    }

    $allowedClassIds = array_map(fn($c) => (int)$c['id'], $classes);
    if ($class_id > 0 && in_array($class_id, $allowedClassIds, true)) {
        $query = "SELECT s.id, s.admission_no, s.name, a.status, a.remarks
                  FROM students s
                  LEFT JOIN attendance a ON s.id = a.student_id AND a.date = :target_date
                  WHERE s.class_id = :class_id
                  ORDER BY s.name ASC";
        $stmt = $db->prepare($query);
        $stmt->execute([':target_date' => $target_date, ':class_id' => $class_id]);
        $students = $stmt->fetchAll();
    } elseif ($class_id > 0) {
        set_flash('danger', 'You are not assigned to that class.');
        $class_id = 0;
    }
} catch (PDOException $e) {
    error_log('Attendance load error: ' . $e->getMessage());
    set_flash('danger', 'Unable to load attendance roster.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Daily Roster &amp; Attendance Tracking</h4>
        <p class="page-header-subtitle">Record and update student attendance by class and date.</p>
    </div>
</div>

<?php render_flash(); ?>

<div class="card filter-bar-card mb-4">
    <div class="card-body p-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-4">
                <label class="form-label">Select Date</label>
                <input type="date" name="date" class="form-control" value="<?php echo e($target_date); ?>" required>
            </div>
            <div class="col-md-5">
                <label class="form-label">Target Class</label>
                <select name="class_id" class="form-select" required>
                    <option value="">-- Choose Class Group --</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?php echo (int)$c['id']; ?>" <?php echo ($class_id === (int)$c['id']) ? 'selected' : ''; ?>>
                            <?php echo e($c['class_name'] . ' (' . $c['section'] . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Load Roster</button>
            </div>
        </form>
    </div>
</div>

<?php if ($class_id > 0): ?>
    <div class="card bg-white">
        <form action="attendance_process.php" method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">
            <input type="hidden" name="date" value="<?php echo e($target_date); ?>">

            <div class="card-header p-4 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <h6 class="m-0 fw-bold">Attendance For: <span class="text-primary"><?php echo date('F j, Y', strtotime($target_date)); ?></span></h6>
                <div class="d-flex align-items-center gap-2">
                    <?php if (!empty($students)): ?>
                        <button type="button" class="btn btn-sm btn-outline-success" id="markAllPresentBtn">Mark All Present</button>
                    <?php endif; ?>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2"><?php echo count($students); ?> Students</span>
                </div>
            </div>

            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle m-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Admission No</th>
                            <th>Student Name</th>
                            <th>Status</th>
                            <th class="pe-4">Remarks (Optional)</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr><td colspan="4" class="text-center py-5 text-muted"><i class="fa-solid fa-clipboard-user fa-2x mb-2 opacity-25 d-block"></i>No students currently enrolled in this class.</td></tr>
                        <?php else: ?>
                            <?php foreach ($students as $row):
                                $status = $row['status'] ?? 'Present';
                                $sid = (int)$row['id'];
                            ?>
                                <tr>
                                    <td class="ps-4 fw-bold font-monospace text-primary"><?php echo e($row['admission_no']); ?></td>
                                    <td class="fw-semibold"><?php echo e($row['name']); ?></td>
                                    <td>
                                        <div class="btn-group" role="group">
                                            <input type="radio" class="btn-check att-present" name="attendance[<?php echo $sid; ?>]" id="pres_<?php echo $sid; ?>" value="Present" <?php echo ($status === 'Present') ? 'checked' : ''; ?>>
                                            <label class="btn btn-sm btn-outline-success px-3" for="pres_<?php echo $sid; ?>">Present</label>

                                            <input type="radio" class="btn-check" name="attendance[<?php echo $sid; ?>]" id="late_<?php echo $sid; ?>" value="Late" <?php echo ($status === 'Late') ? 'checked' : ''; ?>>
                                            <label class="btn btn-sm btn-outline-warning px-3" for="late_<?php echo $sid; ?>">Late</label>

                                            <input type="radio" class="btn-check" name="attendance[<?php echo $sid; ?>]" id="abs_<?php echo $sid; ?>" value="Absent" <?php echo ($status === 'Absent') ? 'checked' : ''; ?>>
                                            <label class="btn btn-sm btn-outline-danger px-3" for="abs_<?php echo $sid; ?>">Absent</label>
                                        </div>
                                    </td>
                                    <td class="pe-4">
                                        <input type="text" name="remarks[<?php echo $sid; ?>]" class="form-control form-control-sm" value="<?php echo e($row['remarks'] ?? ''); ?>" placeholder="Note...">
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>

            <?php if (!empty($students)): ?>
            <div class="card-footer p-3 text-end">
                <button type="submit" class="btn btn-primary px-5 py-2">
                    <i class="fa-solid fa-cloud-arrow-up me-2"></i>Save Daily Attendance
                </button>
            </div>
            <?php endif; ?>
        </form>
    </div>
<?php endif; ?>

<script>
document.addEventListener('DOMContentLoaded', function() {
    const btn = document.getElementById('markAllPresentBtn');
    if (btn) {
        btn.addEventListener('click', function() {
            document.querySelectorAll('.att-present').forEach(r => r.checked = true);
        });
    }
});
</script>

<?php include '../includes/footer.php'; ?>