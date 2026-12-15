<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('student', $db);

$user_id           = (int)$_SESSION['user_id'];
$currency          = get_setting($db, 'currency_symbol', '$');
$student           = null;
$attendanceSummary = ['total' => 0, 'present_cnt' => 0, 'late_cnt' => 0, 'absent_cnt' => 0];
$results           = [];
$totalResultsCount = 0;
$timetable         = [];
$assignments       = [];
$feeSummary        = ['total_invoiced' => 0.0, 'total_paid' => 0.0];
$activeLoans       = 0;
$notices           = [];

try {
    $student = get_student_by_user($db, $user_id);

    if ($student) {
        $sid = (int)$student['id'];

        $attStmt = $db->prepare("SELECT COUNT(*) AS total,
                                        COALESCE(SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END), 0) AS present_cnt,
                                        COALESCE(SUM(CASE WHEN status='Late' THEN 1 ELSE 0 END), 0) AS late_cnt,
                                        COALESCE(SUM(CASE WHEN status='Absent' THEN 1 ELSE 0 END), 0) AS absent_cnt
                                 FROM attendance WHERE student_id = :sid");
        $attStmt->execute([':sid' => $sid]);
        $attendanceSummary = $attStmt->fetch() ?: $attendanceSummary;

        $resCntStmt = $db->prepare('SELECT COUNT(*) FROM results WHERE student_id = :sid');
        $resCntStmt->execute([':sid' => $sid]);
        $totalResultsCount = (int)$resCntStmt->fetchColumn();

        $resStmt = $db->prepare("SELECT r.*, e.exam_name, e.term, e.date, sub.subject_name, sub.subject_code
                                 FROM results r
                                 JOIN exams e ON r.exam_id = e.id
                                 JOIN subjects sub ON r.subject_id = sub.id
                                 WHERE r.student_id = :sid
                                 ORDER BY e.date DESC, sub.subject_code ASC LIMIT 6");
        $resStmt->execute([':sid' => $sid]);
        $results = $resStmt->fetchAll();

        if (!empty($student['class_id'])) {
            $ttStmt = $db->prepare("SELECT t.*, sub.subject_name, sub.subject_code, tch.name AS teacher_name
                                    FROM timetables t
                                    JOIN subjects sub ON t.subject_id = sub.id
                                    JOIN teachers tch ON t.teacher_id = tch.id
                                    WHERE t.class_id = :cid
                                    ORDER BY FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time ASC");
            $ttStmt->execute([':cid' => (int)$student['class_id']]);
            $timetable = $ttStmt->fetchAll();

            $asnStmt = $db->prepare("SELECT a.*, sub.subject_code, sub.subject_name, asub.status AS submission_status
                                     FROM assignments a
                                     JOIN subjects sub ON a.subject_id = sub.id
                                     LEFT JOIN assignment_submissions asub ON asub.assignment_id = a.id AND asub.student_id = :sid
                                     WHERE a.class_id = :cid AND a.status = 'Active'
                                     ORDER BY a.due_date ASC LIMIT 5");
            $asnStmt->execute([':sid' => $sid, ':cid' => (int)$student['class_id']]);
            $assignments = $asnStmt->fetchAll();
        }

        $invStmt = $db->prepare('SELECT COALESCE(SUM(amount), 0) FROM fees WHERE student_id = :sid');
        $invStmt->execute([':sid' => $sid]);
        $feeSummary['total_invoiced'] = (float)$invStmt->fetchColumn();

        $paidStmt = $db->prepare('SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE student_id = :sid');
        $paidStmt->execute([':sid' => $sid]);
        $feeSummary['total_paid'] = (float)$paidStmt->fetchColumn();

        $loanStmt = $db->prepare("SELECT COUNT(*) FROM book_issues WHERE student_id = :sid AND status != 'Returned'");
        $loanStmt->execute([':sid' => $sid]);
        $activeLoans = (int)$loanStmt->fetchColumn();
    }

    $notices = get_notices_for_role($db, 'student', 4);
} catch (PDOException $e) {
    error_log('Student dashboard error: ' . $e->getMessage());
}

$attRate = calculate_attendance_rate(
    (int)$attendanceSummary['present_cnt'],
    (int)$attendanceSummary['late_cnt'],
    (int)$attendanceSummary['total']
);
$outstandingFee = max(0.0, $feeSummary['total_invoiced'] - $feeSummary['total_paid']);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Hello, <?php echo e($student['name'] ?? $_SESSION['username']); ?></h4>
        <p class="page-header-subtitle">
            <?php if ($student): ?>
                Admission No: <span class="font-monospace fw-semibold text-primary"><?php echo e($student['admission_no']); ?></span>
                &bull; Class: <strong><?php echo $student['class_name'] ? e($student['class_name'] . ' (' . $student['section'] . ')') : 'Unassigned'; ?></strong>
            <?php else: ?>
                Student Academic Portal
            <?php endif; ?>
        </p>
    </div>
    <a href="profile.php" class="btn btn-outline-primary"><i class="fa-solid fa-id-card me-2"></i>My Profile</a>
</div>

<?php render_flash(); ?>

<?php if (!$student): ?>
    <div class="alert alert-warning border-0 shadow-sm mb-4">
        <i class="fa-solid fa-triangle-exclamation me-2"></i>
        <strong>Profile Incomplete:</strong> Your login account does not have a linked student profile yet. Please contact the school administrator.
    </div>
<?php endif; ?>

<div class="row g-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Attendance Rate</div>
                    <div class="kpi-value text-primary"><?php echo number_format($attRate, 1); ?>%</div>
                    <div class="small mt-1 text-muted"><?php echo (int)$attendanceSummary['present_cnt']; ?> Present / <?php echo (int)$attendanceSummary['total']; ?> Days</div>
                </div>
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-clipboard-check"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Exam Results</div>
                    <div class="kpi-value"><?php echo (int)$totalResultsCount; ?></div>
                    <div class="small mt-1"><a href="results.php" class="text-decoration-none text-success fw-semibold">View Grade Book &rarr;</a></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success"><i class="fa-solid fa-award"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Fee Balance Due</div>
                    <div class="kpi-value <?php echo $outstandingFee > 0 ? 'text-danger' : 'text-success'; ?>"><?php echo e($currency) . number_format($outstandingFee, 2); ?></div>
                    <div class="small mt-1 text-muted">Paid: <?php echo e($currency) . number_format($feeSummary['total_paid'], 2); ?></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success"><i class="fa-solid fa-wallet"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Active Book Loans</div>
                    <div class="kpi-value"><?php echo $activeLoans; ?></div>
                    <div class="small mt-1"><a href="library.php" class="text-decoration-none text-warning fw-semibold">View Library &rarr;</a></div>
                </div>
                <div class="kpi-icon-box bg-warning bg-opacity-10 text-warning"><i class="fa-solid fa-book-open-reader"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-file-invoice text-primary me-2"></i>Latest Exam Results</h6>
                <a href="results.php" class="btn btn-sm btn-outline-primary">Full Report</a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Exam</th>
                            <th>Subject</th>
                            <th class="text-end pe-4">Score &amp; Grade</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($results)): ?>
                            <tr><td colspan="3" class="text-center py-5 text-muted">No exam results recorded yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($results as $r):
                                $g = calculate_grade((float)$r['marks_obtained'], (float)$r['max_marks']);
                            ?>
                                <tr>
                                    <td class="ps-4 fw-semibold"><?php echo e($r['exam_name']); ?></td>
                                    <td>
                                        <span class="badge bg-primary-subtle text-primary font-monospace me-1"><?php echo e($r['subject_code']); ?></span>
                                        <?php echo e($r['subject_name']); ?>
                                    </td>
                                    <td class="text-end pe-4 tabular-nums">
                                        <span class="fw-bold text-primary"><?php echo number_format((float)$r['marks_obtained'], 1); ?> / <?php echo number_format((float)$r['max_marks'], 0); ?></span>
                                        <span class="badge bg-<?php echo e($g['badge']); ?>-subtle text-<?php echo e($g['badge']); ?> ms-1"><?php echo e($g['letter']); ?></span>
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
        <div class="card h-100">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-list-check text-success me-2"></i>Upcoming Assignments</h6>
                <a href="assignments.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Assignment</th>
                            <th>Due Date</th>
                            <th class="text-end pe-4">Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($assignments)): ?>
                            <tr><td colspan="3" class="text-center py-5 text-muted">No active assignments for your class.</td></tr>
                        <?php else: ?>
                            <?php foreach ($assignments as $a): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold"><?php echo e($a['title']); ?></div>
                                        <small class="text-muted"><?php echo e($a['subject_code'] . ' - ' . $a['subject_name']); ?></small>
                                    </td>
                                    <td class="tabular-nums small text-muted"><?php echo date('M d, Y', strtotime($a['due_date'])); ?></td>
                                    <td class="text-end pe-4">
                                        <?php if (!empty($a['submission_status'])): ?>
                                            <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1"><?php echo e($a['submission_status']); ?></span>
                                        <?php else: ?>
                                            <span class="badge bg-warning-subtle text-warning border border-warning-subtle rounded-pill px-2 py-1">Pending</span>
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
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-calendar-week text-primary me-2"></i>Class Timetable</h6>
                <a href="timetable.php" class="btn btn-sm btn-light border">Full Schedule</a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr><th class="ps-4">Day</th><th>Time</th><th class="pe-4">Subject &amp; Instructor</th></tr>
                    </thead>
                    <tbody>
                        <?php if (empty($timetable)): ?>
                            <tr><td colspan="3" class="text-center py-5 text-muted">No timetable assigned to your class yet.</td></tr>
                        <?php else: ?>
                            <?php foreach (array_slice($timetable, 0, 6) as $slot): ?>
                                <tr>
                                    <td class="ps-4 fw-bold text-primary"><?php echo e($slot['day_of_week']); ?></td>
                                    <td class="tabular-nums small text-muted"><?php echo date('h:i A', strtotime($slot['start_time'])); ?> - <?php echo date('h:i A', strtotime($slot['end_time'])); ?></td>
                                    <td class="pe-4">
                                        <div class="fw-semibold"><?php echo e($slot['subject_name']); ?></div>
                                        <small class="text-muted"><?php echo e($slot['teacher_name']); ?></small>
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
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-bullhorn text-warning me-2"></i>School Announcements</h6>
                <a href="notices.php" class="btn btn-sm btn-light border">All Notices</a>
            </div>
            <div class="card-body p-3">
                <?php if (empty($notices)): ?>
                    <div class="text-center py-4 text-muted small">No announcements posted yet.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2">
                        <?php foreach ($notices as $n): ?>
                            <div class="p-3 rounded-4 border bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <strong class="small text-dark"><?php echo e($n['title']); ?></strong>
                                    <small class="text-muted"><?php echo date('M d', strtotime($n['created_at'])); ?></small>
                                </div>
                                <div class="small text-muted"><?php echo e(mb_strimwidth($n['content'], 0, 95, '...')); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
