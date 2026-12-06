<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role(['admin', 'teacher'], $db);

$role       = $_SESSION['user_role'];
$exam_id    = (int)($_GET['exam_id'] ?? 0);
$class_id   = (int)($_GET['class_id'] ?? 0);
$subject_id = (int)($_GET['subject_id'] ?? 0);
$students   = [];
$selectedExam = null;

try {
    $exams = $db->query('SELECT * FROM exams ORDER BY date DESC, id DESC')->fetchAll();

    if ($role === 'teacher') {
        $teacher = get_teacher_by_user($db, (int)$_SESSION['user_id']);
        if ($teacher) {
            $cStmt = $db->prepare("SELECT DISTINCT c.*
                                   FROM classes c
                                   LEFT JOIN class_subjects cs ON cs.class_id = c.id
                                   LEFT JOIN timetables tt ON tt.class_id = c.id
                                   WHERE c.class_teacher_id = :t1 OR cs.teacher_id = :t2 OR tt.teacher_id = :t3
                                   ORDER BY c.class_name ASC, c.section ASC");
            $cStmt->execute([':t1' => (int)$teacher['id'], ':t2' => (int)$teacher['id'], ':t3' => (int)$teacher['id']]);
            $classes = $cStmt->fetchAll();

            $sStmt = $db->prepare("SELECT DISTINCT sub.*
                                   FROM subjects sub
                                   LEFT JOIN class_subjects cs ON cs.subject_id = sub.id
                                   LEFT JOIN timetables tt ON tt.subject_id = sub.id
                                   WHERE cs.teacher_id = :t1 OR tt.teacher_id = :t2
                                   ORDER BY sub.subject_name ASC");
            $sStmt->execute([':t1' => (int)$teacher['id'], ':t2' => (int)$teacher['id']]);
            $subjects = $sStmt->fetchAll();
            if (empty($subjects)) {
                $subjects = $db->query('SELECT * FROM subjects ORDER BY subject_name ASC')->fetchAll();
            }
        } else {
            $classes = $subjects = [];
        }
    } else {
        $classes  = $db->query('SELECT * FROM classes ORDER BY class_name ASC, section ASC')->fetchAll();
        $subjects = $db->query('SELECT * FROM subjects ORDER BY subject_name ASC')->fetchAll();
    }

    if ($exam_id > 0 && $class_id > 0 && $subject_id > 0) {
        $allowedClassIds = array_map(fn($c) => (int)$c['id'], $classes);
        if (!in_array($class_id, $allowedClassIds, true)) {
            set_flash('danger', 'You are not assigned to that class.');
            $class_id = 0;
        } else {
            $eStmt = $db->prepare('SELECT * FROM exams WHERE id = :eid LIMIT 1');
            $eStmt->execute([':eid' => $exam_id]);
            $selectedExam = $eStmt->fetch();

            $query = "SELECT s.id AS student_id, s.admission_no, s.name, r.marks_obtained, r.max_marks
                      FROM students s
                      LEFT JOIN results r ON s.id = r.student_id AND r.exam_id = :exam_id AND r.subject_id = :subject_id
                      WHERE s.class_id = :class_id
                      ORDER BY s.name ASC";
            $stmt = $db->prepare($query);
            $stmt->execute([
                ':exam_id'    => $exam_id,
                ':subject_id' => $subject_id,
                ':class_id'   => $class_id,
            ]);
            $students = $stmt->fetchAll();
        }
    }
} catch (PDOException $e) {
    error_log('Results load error: ' . $e->getMessage());
    $exams = $classes = $subjects = [];
    set_flash('danger', 'Unable to load grade book.');
}

$defaultMax = $selectedExam ? (float)$selectedExam['max_marks'] : 100.0;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Academic Grade Book</h4>
        <p class="page-header-subtitle">Filter by exam, class, and subject to enter marks and compute grades.</p>
    </div>
</div>

<?php render_flash(); ?>

<div class="card filter-bar-card mb-4">
    <div class="card-body p-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-3">
                <label class="form-label">Exam</label>
                <select name="exam_id" class="form-select" required>
                    <option value="">-- Choose Exam --</option>
                    <?php foreach ($exams as $ex): ?>
                        <option value="<?php echo (int)$ex['id']; ?>" <?php echo ($exam_id === (int)$ex['id']) ? 'selected' : ''; ?>>
                            <?php echo e($ex['exam_name'] . ' (' . ($ex['term'] ?: 'General') . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Class</label>
                <select name="class_id" class="form-select" required>
                    <option value="">-- Choose Class --</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?php echo (int)$c['id']; ?>" <?php echo ($class_id === (int)$c['id']) ? 'selected' : ''; ?>>
                            <?php echo e($c['class_name'] . ' - ' . $c['section']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <label class="form-label">Subject</label>
                <select name="subject_id" class="form-select" required>
                    <option value="">-- Choose Subject --</option>
                    <?php foreach ($subjects as $sub): ?>
                        <option value="<?php echo (int)$sub['id']; ?>" <?php echo ($subject_id === (int)$sub['id']) ? 'selected' : ''; ?>>
                            <?php echo e($sub['subject_code'] . ' - ' . $sub['subject_name']); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary w-100">Open Score Sheet</button>
            </div>
        </form>
    </div>
</div>

<?php if ($exam_id > 0 && $class_id > 0 && $subject_id > 0): ?>
    <div class="card bg-white">
        <form action="results_process.php" method="POST">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="exam_id" value="<?php echo $exam_id; ?>">
            <input type="hidden" name="subject_id" value="<?php echo $subject_id; ?>">
            <input type="hidden" name="class_id" value="<?php echo $class_id; ?>">

            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Admission No</th>
                            <th>Student Name</th>
                            <th style="width: 180px;">Marks Obtained</th>
                            <th style="width: 180px;">Maximum Marks</th>
                            <th class="pe-4">Calculated Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($students)): ?>
                            <tr><td colspan="5" class="text-center py-5 text-muted">No students found enrolled in this class.</td></tr>
                        <?php else: ?>
                            <?php foreach ($students as $row): ?>
                                <?php
                                    $sid = (int)$row['student_id'];
                                    $maxM = isset($row['max_marks']) ? (float)$row['max_marks'] : $defaultMax;
                                    $hasScore = isset($row['marks_obtained']);
                                    $gradeInfo = $hasScore ? calculate_grade((float)$row['marks_obtained'], $maxM) : null;
                                ?>
                                <tr>
                                    <td class="ps-4 font-monospace small fw-bold text-primary"><?php echo e($row['admission_no']); ?></td>
                                    <td class="fw-semibold"><?php echo e($row['name']); ?></td>
                                    <td>
                                        <input type="number" step="0.01" min="0" max="<?php echo e($maxM); ?>"
                                               name="marks[<?php echo $sid; ?>]"
                                               class="form-control form-control-sm tabular-nums"
                                               value="<?php echo $hasScore ? e($row['marks_obtained']) : ''; ?>"
                                               placeholder="Enter Score">
                                    </td>
                                    <td>
                                        <input type="number" step="1" min="1" max="1000"
                                               name="max_marks[<?php echo $sid; ?>]"
                                               class="form-control form-control-sm tabular-nums"
                                               value="<?php echo e($maxM); ?>" required>
                                    </td>
                                    <td class="pe-4">
                                        <?php if ($gradeInfo): ?>
                                            <span class="badge bg-<?php echo e($gradeInfo['badge']); ?>-subtle text-<?php echo e($gradeInfo['badge']); ?> border border-<?php echo e($gradeInfo['badge']); ?>-subtle rounded-pill px-3 py-1">
                                                <?php echo e($gradeInfo['letter']); ?> (<?php echo number_format($gradeInfo['percentage'], 1); ?>%)
                                            </span>
                                        <?php else: ?>
                                            <span class="text-muted small">Pending</span>
                                        <?php endif; ?>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
            <?php if (!empty($students)): ?>
                <div class="card-footer p-3 text-end">
                    <button type="submit" class="btn btn-primary px-5">Save Marks</button>
                </div>
            <?php endif; ?>
        </form>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>