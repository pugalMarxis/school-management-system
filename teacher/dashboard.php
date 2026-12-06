<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('teacher', $db);

$user_id              = (int)$_SESSION['user_id'];
$teacher              = null;
$timetable            = [];
$todaySchedule        = [];
$assignedClasses      = [];
$assignedSubjects     = [];
$exams                = [];
$recentAssignments    = [];
$notices              = [];
$todayDay             = date('l');

try {
    $teacher = get_teacher_by_user($db, $user_id);

    if ($teacher) {
        $tid = (int)$teacher['id'];

        $ttStmt = $db->prepare("SELECT t.*, c.class_name, c.section, c.room_no, s.subject_name, s.subject_code
                                FROM timetables t
                                JOIN classes c ON t.class_id = c.id
                                JOIN subjects s ON t.subject_id = s.id
                                WHERE t.teacher_id = :tid
                                ORDER BY FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time ASC");
        $ttStmt->execute([':tid' => $tid]);
        $timetable = $ttStmt->fetchAll();

        foreach ($timetable as $slot) {
            if (strcasecmp($slot['day_of_week'], $todayDay) === 0) {
                $todaySchedule[] = $slot;
            }
        }

        $clsStmt = $db->prepare("SELECT DISTINCT c.id, c.class_name, c.section, c.room_no
                                 FROM classes c
                                 LEFT JOIN class_subjects cs ON cs.class_id = c.id
                                 LEFT JOIN timetables tt ON tt.class_id = c.id
                                 WHERE c.class_teacher_id = :t1 OR cs.teacher_id = :t2 OR tt.teacher_id = :t3
                                 ORDER BY c.class_name ASC, c.section ASC");
        $clsStmt->execute([':t1' => $tid, ':t2' => $tid, ':t3' => $tid]);
        $assignedClasses = $clsStmt->fetchAll();

        $subStmt = $db->prepare("SELECT DISTINCT sub.id, sub.subject_code, sub.subject_name
                                 FROM subjects sub
                                 LEFT JOIN class_subjects cs ON cs.subject_id = sub.id
                                 LEFT JOIN timetables tt ON tt.subject_id = sub.id
                                 WHERE cs.teacher_id = :t1 OR tt.teacher_id = :t2
                                 ORDER BY sub.subject_name ASC");
        $subStmt->execute([':t1' => $tid, ':t2' => $tid]);
        $assignedSubjects = $subStmt->fetchAll();

        $asnStmt = $db->prepare("SELECT a.*, c.class_name, c.section, s.subject_code
                                 FROM assignments a
                                 JOIN classes c ON a.class_id = c.id
                                 JOIN subjects s ON a.subject_id = s.id
                                 WHERE a.teacher_id = :tid OR a.created_by = :uid
                                 ORDER BY a.due_date ASC LIMIT 5");
        $asnStmt->execute([':tid' => $tid, ':uid' => $user_id]);
        $recentAssignments = $asnStmt->fetchAll();
    }

    $exams   = $db->query('SELECT * FROM exams ORDER BY date DESC LIMIT 5')->fetchAll();
    $notices = get_notices_for_role($db, 'teacher', 4);
} catch (PDOException $e) {
    error_log('Teacher dashboard query error: ' . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Welcome, <?php echo e($teacher['name'] ?? $_SESSION['username']); ?></h4>
        <p class="page-header-subtitle">
            <?php if ($teacher): ?>
                Employee ID: <span class="font-monospace fw-semibold text-primary"><?php echo e($teacher['employee_id']); ?></span>
                <?php if (!empty($teacher['subject_specialization'])): ?>
                    &bull; Specialization: <strong><?php echo e($teacher['subject_specialization']); ?></strong>
                <?php endif; ?>
            <?php else: ?>
                Faculty Workspace
            <?php endif; ?>
        </p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="../admin/attendance.php" class="btn btn-outline-primary"><i class="fa-solid fa-clipboard-user me-2"></i>Take Attendance</a>
        <a href="../admin/results.php" class="btn btn-primary"><i class="fa-solid fa-pen-ruler me-2"></i>Enter Marks</a>
    </div>
</div>

<?php render_flash(); ?>

<?php if (!$teacher): ?>
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>
        <strong>Profile Incomplete:</strong> Your login account is not yet linked to a faculty profile. Please contact an administrator.
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Assigned Classes</div>
                    <div class="kpi-value"><?php echo count($assignedClasses); ?></div>
                </div>
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-school"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Assigned Subjects</div>
                    <div class="kpi-value"><?php echo count($assignedSubjects); ?></div>
                </div>
                <div class="kpi-icon-box bg-info bg-opacity-10 text-info"><i class="fa-solid fa-book"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Today's Classes (<?php echo e($todayDay); ?>)</div>
                    <div class="kpi-value"><?php echo count($todaySchedule); ?></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success"><i class="fa-solid fa-clock"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Scheduled Exams</div>
                    <div class="kpi-value"><?php echo count($exams); ?></div>
                </div>
                <div class="kpi-icon-box bg-warning bg-opacity-10 text-warning"><i class="fa-solid fa-calendar-days"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-clock text-primary me-2"></i>Today's Teaching Schedule (<?php echo e($todayDay); ?>)</h6>
                    <small class="text-muted">Full weekly timetable available in My Timetable</small>
                </div>
                <a href="timetable.php" class="btn btn-sm btn-outline-primary">Full Week</a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Time Slot</th>
                            <th>Subject</th>
                            <th class="pe-4">Class &amp; Room</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php $displaySlots = !empty($todaySchedule) ? $todaySchedule : $timetable; ?>
                        <?php if (empty($displaySlots)): ?>
                            <tr><td colspan="3" class="text-center py-5 text-muted">No teaching slots assigned yet.</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($displaySlots, 0, 6) as $slot): ?>
                                <tr>
                                    <td class="ps-4 tabular-nums text-muted small">
                                        <span class="fw-bold text-primary d-block"><?php echo e($slot['day_of_week']); ?></span>
                                        <?php echo date('h:i A', strtotime($slot['start_time'])); ?> - <?php echo date('h:i A', strtotime($slot['end_time'])); ?>
                                    </td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary font-monospace me-1"><?php echo e($slot['subject_code']); ?></span>
                                        <span class="fw-semibold"><?php echo e($slot['subject_name']); ?></span>
                                    </td>
                                    <td class="pe-4">
                                        <span class="badge bg-light text-dark border rounded-pill px-3 py-1">
                                            <?php echo e($slot['class_name'] . ' - ' . $slot['section']); ?>
                                            <?php if (!empty($slot['room_no'])): ?>(<?php echo e($slot['room_no']); ?>)<?php endif; ?>
                                        </span>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-5">
        <div class="card h-100">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-bullhorn text-warning me-2"></i>Faculty Notices &amp; Exams</h6>
                <a href="notices.php" class="btn btn-sm btn-light border">All Notices</a>
            </div>
            <div class="card-body p-3">
                <?php if (empty($notices)): ?>
                    <div class="text-muted small py-2">No active notices right now.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2 mb-3">
                        <?php foreach ($notices as $n): ?>
                            <div class="p-3 rounded-4 border bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="small text-dark"><?php echo e($n['title']); ?></strong>
                                    <small class="text-muted"><?php echo date('M d', strtotime($n['created_at'])); ?></small>
                                </div>
                                <div class="small text-muted"><?php echo e(mb_strimwidth($n['content'], 0, 90, '...')); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <h6 class="fw-bold small text-uppercase text-muted mt-3 mb-2">Upcoming Examinations</h6>
                <?php if (empty($exams)): ?>
                    <div class="text-muted small">No examinations scheduled.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach (array_slice($exams, 0, 3) as $ex): ?>
                            <div class="p-2 px-3 rounded-3 border d-flex justify-content-between align-items-center">
                                <div>
                                    <div class="fw-semibold small"><?php echo e($ex['exam_name']); ?></div>
                                    <small class="text-muted"><?php echo e($ex['term'] ?: 'General'); ?></small>
                                </div>
                                <small class="text-muted tabular-nums"><?php echo date('M d, Y', strtotime($ex['date'])); ?></small>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php if (!empty($recentAssignments)): ?>
<div class="card bg-white">
    <div class="card-header p-4 d-flex justify-content-between align-items-center">
        <h6 class="m-0 fw-bold"><i class="fa-solid fa-list-check text-success me-2"></i>My Recent Assignments</h6>
        <a href="assignments.php" class="btn btn-sm btn-outline-primary">Manage Assignments</a>
    </div>
    <div class="card-body p-0 table-responsive">
        <table class="table table-hover align-middle mb-0">
            <thead><tr><th class="ps-4">Title</th><th>Class</th><th>Subject</th><th class="pe-4">Due Date</th></tr></thead>
            <tbody>
                <?php foreach ($recentAssignments as $asn): ?>
                    <tr>
                        <td class="ps-4 fw-semibold"><?php echo e($asn['title']); ?></td>
                        <td><?php echo e($asn['class_name'] . ' - ' . $asn['section']); ?></td>
                        <td><span class="badge bg-primary-subtle text-primary font-monospace"><?php echo e($asn['subject_code']); ?></span></td>
                        <td class="pe-4 tabular-nums text-muted"><?php echo date('M d, Y', strtotime($asn['due_date'])); ?></td>
                    </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
