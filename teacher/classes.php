<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('teacher', $db);

$teacher = get_teacher_by_user($db, (int)$_SESSION['user_id']);
$viewClassId = (int)($_GET['class_id'] ?? 0);
$assignedClasses = [];
$assignedSubjects = [];
$rosterStudents = [];
$selectedClassInfo = null;

if ($teacher) {
    $tid = (int)$teacher['id'];
    try {
        $cStmt = $db->prepare("SELECT DISTINCT c.id, c.class_name, c.section, c.room_no,
                                      (SELECT COUNT(*) FROM students s WHERE s.class_id = c.id) AS student_count,
                                      IF(c.class_teacher_id = :t0, 1, 0) AS is_class_teacher
                               FROM classes c
                               LEFT JOIN class_subjects cs ON cs.class_id = c.id
                               LEFT JOIN timetables tt ON tt.class_id = c.id
                               WHERE c.class_teacher_id = :t1 OR cs.teacher_id = :t2 OR tt.teacher_id = :t3
                               ORDER BY c.class_name ASC, c.section ASC");
        $cStmt->execute([':t0' => $tid, ':t1' => $tid, ':t2' => $tid, ':t3' => $tid]);
        $assignedClasses = $cStmt->fetchAll();

        $sStmt = $db->prepare("SELECT DISTINCT sub.subject_code, sub.subject_name, c.class_name, c.section
                               FROM class_subjects cs
                               JOIN subjects sub ON cs.subject_id = sub.id
                               JOIN classes c ON cs.class_id = c.id
                               WHERE cs.teacher_id = :tid
                               ORDER BY c.class_name ASC, sub.subject_name ASC");
        $sStmt->execute([':tid' => $tid]);
        $assignedSubjects = $sStmt->fetchAll();

        if ($viewClassId > 0) {
            $allowedIds = array_map(fn($c) => (int)$c['id'], $assignedClasses);
            if (!in_array($viewClassId, $allowedIds, true)) {
                set_flash('danger', 'Access denied: you are not assigned to that class.');
            } else {
                foreach ($assignedClasses as $ac) {
                    if ((int)$ac['id'] === $viewClassId) {
                        $selectedClassInfo = $ac;
                        break;
                    }
                }
                $rStmt = $db->prepare('SELECT admission_no, name, dob, parent_contact FROM students WHERE class_id = :cid ORDER BY name ASC');
                $rStmt->execute([':cid' => $viewClassId]);
                $rosterStudents = $rStmt->fetchAll();
            }
        }
    } catch (PDOException $e) {
        error_log('Teacher classes error: ' . $e->getMessage());
        set_flash('danger', 'Unable to load assigned classes.');
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Assigned Classes &amp; Subjects</h4>
        <p class="page-header-subtitle">Inspect your assigned class rosters and subject allocations.</p>
    </div>
</div>

<?php render_flash(); ?>

<?php if (!$teacher): ?>
    <div class="alert alert-warning">Your account is not linked to a teacher profile yet.</div>
<?php else: ?>
    <div class="row g-4 mb-4">
        <div class="col-12 col-lg-6">
            <div class="card bg-white h-100">
                <div class="card-header p-4"><h6 class="m-0 fw-bold"><i class="fa-solid fa-school text-primary me-2"></i>Assigned Classes</h6></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th class="ps-4">Class</th><th>Room</th><th>Students</th><th class="text-end pe-4">Actions</th></tr></thead>
                        <tbody>
                            <?php if (empty($assignedClasses)): ?>
                                <tr><td colspan="4" class="text-center py-5 text-muted">No classes assigned yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($assignedClasses as $c): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-bold text-primary"><?php echo e($c['class_name'] . ' - ' . $c['section']); ?></div>
                                            <?php if ((int)$c['is_class_teacher'] === 1): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle" style="font-size: 0.7rem;">Class Teacher</span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-muted"><?php echo e($c['room_no'] ?: 'N/A'); ?></td>
                                        <td><span class="badge bg-light text-dark border rounded-pill px-3 py-1"><?php echo (int)$c['student_count']; ?> Students</span></td>
                                        <td class="text-end pe-4 text-nowrap">
                                            <a href="classes.php?class_id=<?php echo (int)$c['id']; ?>" class="btn btn-sm btn-outline-primary">Roster</a>
                                            <a href="../admin/attendance.php?class_id=<?php echo (int)$c['id']; ?>" class="btn btn-sm btn-light border ms-1">Attendance</a>
                                        </td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="col-12 col-lg-6">
            <div class="card bg-white h-100">
                <div class="card-header p-4"><h6 class="m-0 fw-bold"><i class="fa-solid fa-book text-success me-2"></i>Assigned Subjects</h6></div>
                <div class="card-body p-0 table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead><tr><th class="ps-4">Subject</th><th class="pe-4">Class</th></tr></thead>
                        <tbody>
                            <?php if (empty($assignedSubjects)): ?>
                                <tr><td colspan="2" class="text-center py-5 text-muted">No subjects assigned yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($assignedSubjects as $sub): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <span class="badge bg-primary-subtle text-primary font-monospace me-1"><?php echo e($sub['subject_code']); ?></span>
                                            <span class="fw-semibold"><?php echo e($sub['subject_name']); ?></span>
                                        </td>
                                        <td class="pe-4 text-muted"><?php echo e($sub['class_name'] . ' - ' . $sub['section']); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <?php if ($selectedClassInfo): ?>
        <div class="card bg-white">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold">Student Roster: <?php echo e($selectedClassInfo['class_name'] . ' (' . $selectedClassInfo['section'] . ')'); ?></h6>
                <a href="classes.php" class="btn btn-sm btn-light border">Close</a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th class="ps-4">Admission No</th><th>Name</th><th>Date of Birth</th><th class="pe-4">Parent Contact</th></tr></thead>
                    <tbody>
                        <?php if (empty($rosterStudents)): ?>
                            <tr><td colspan="4" class="text-center py-4 text-muted">No students enrolled in this class.</td></tr>
                        <?php else: ?>
                            <?php foreach ($rosterStudents as $rs): ?>
                                <tr>
                                    <td class="ps-4 font-monospace fw-bold text-primary"><?php echo e($rs['admission_no']); ?></td>
                                    <td class="fw-semibold"><?php echo e($rs['name']); ?></td>
                                    <td class="text-muted tabular-nums"><?php echo e($rs['dob'] ?: 'N/A'); ?></td>
                                    <td class="pe-4 text-muted tabular-nums"><?php echo e($rs['parent_contact'] ?: 'N/A'); ?></td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    <?php endif; ?>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
