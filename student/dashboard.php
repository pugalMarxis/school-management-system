<?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'student') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'] ?? 0;
$student = null;
$attendanceSummary = ['total' => 0, 'present_cnt' => 0, 'late_cnt' => 0, 'absent_cnt' => 0];
$results = [];
$timetable = [];
$payments = [];
$libraryLoans = [];

try {
    $stmt = $db->prepare("SELECT s.*, c.class_name, c.section, c.room_no
                          FROM students s
                          LEFT JOIN classes c ON s.class_id = c.id
                          WHERE s.user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $user_id]);
    $student = $stmt->fetch();

    if ($student) {
        $sid = $student['id'];

        $attStmt = $db->prepare("SELECT COUNT(*) as total,
                                        COALESCE(SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END), 0) as present_cnt,
                                        COALESCE(SUM(CASE WHEN status='Late' THEN 1 ELSE 0 END), 0) as late_cnt,
                                        COALESCE(SUM(CASE WHEN status='Absent' THEN 1 ELSE 0 END), 0) as absent_cnt
                                 FROM attendance WHERE student_id = :sid");
        $attStmt->execute([':sid' => $sid]);
        $attendanceSummary = $attStmt->fetch() ?: $attendanceSummary;

        $resStmt = $db->prepare("SELECT r.*, e.exam_name, e.date, sub.subject_name, sub.subject_code
                                 FROM results r
                                 JOIN exams e ON r.exam_id = e.id
                                 JOIN subjects sub ON r.subject_id = sub.id
                                 WHERE r.student_id = :sid
                                 ORDER BY e.date DESC");
        $resStmt->execute([':sid' => $sid]);
        $results = $resStmt->fetchAll();

        if (!empty($student['class_id'])) {
            $ttStmt = $db->prepare("SELECT t.*, sub.subject_name, sub.subject_code, tch.name as teacher_name
                                    FROM timetables t
                                    JOIN subjects sub ON t.subject_id = sub.id
                                    JOIN teachers tch ON t.teacher_id = tch.id
                                    WHERE t.class_id = :cid
                                    ORDER BY FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time ASC");
            $ttStmt->execute([':cid' => $student['class_id']]);
            $timetable = $ttStmt->fetchAll();
        }

        $payStmt = $db->prepare("SELECT p.*, f.fee_type, f.amount
                                 FROM payments p
                                 JOIN fees f ON p.fee_id = f.id
                                 WHERE p.student_id = :sid
                                 ORDER BY p.payment_date DESC");
        $payStmt->execute([':sid' => $sid]);
        $payments = $payStmt->fetchAll();

        $libStmt = $db->prepare("SELECT bi.*, b.title, b.author
                                 FROM book_issues bi
                                 JOIN library_books b ON bi.book_id = b.id
                                 WHERE bi.student_id = :sid
                                 ORDER BY bi.issue_date DESC");
        $libStmt->execute([':sid' => $sid]);
        $libraryLoans = $libStmt->fetchAll();
    }
} catch (PDOException $e) {
    error_log("Student dashboard query exception: " . $e->getMessage());
}

$attRate = ($attendanceSummary['total'] > 0)
    ? ($attendanceSummary['present_cnt'] / $attendanceSummary['total']) * 100
    : 100.0;

$totalPaid = 0;
foreach ($payments as $p) {
    $totalPaid += (float)$p['amount_paid'];
}

$activeLoans = 0;
foreach ($libraryLoans as $loan) {
    if ($loan['status'] !== 'Returned') {
        $activeLoans++;
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Hello, <?php echo htmlspecialchars($student['name'] ?? $_SESSION['username']); ?></h4>
        <p class="page-header-subtitle">
            <?php if ($student): ?>
                Admission No: <span class="font-monospace fw-semibold text-primary"><?php echo htmlspecialchars($student['admission_no']); ?></span>
                &bull; Class: <strong><?php echo $student['class_name'] ? htmlspecialchars($student['class_name'] . ' (' . $student['section'] . ')') : 'Unassigned'; ?></strong>
            <?php else: ?>
                Student Academic Overview
            <?php endif; ?>
        </p>
    </div>
</div>

<!-- Student KPI Summary -->
<div class="row g-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Attendance Rate</div>
                    <div class="kpi-value text-primary"><?php echo number_format($attRate, 1); ?>%</div>
                </div>
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary">
                    <i class="fa-solid fa-clipboard-check"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Graded Records</div>
                    <div class="kpi-value"><?php echo count($results); ?></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-award"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Fees Paid</div>
                    <div class="kpi-value text-success">$<?php echo number_format($totalPaid, 2); ?></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-receipt"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Active Book Loans</div>
                    <div class="kpi-value"><?php echo $activeLoans; ?></div>
                </div>
                <div class="kpi-icon-box bg-warning bg-opacity-10 text-warning">
                    <i class="fa-solid fa-book-open-reader"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <!-- Exam Results -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header p-4">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-file-invoice text-primary me-2"></i>Exam Results &amp; Grade Book</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Exam</th>
                                <th>Subject</th>
                                <th class="text-end pe-4">Score</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($results)): ?>
                                <tr><td colspan="3" class="text-center py-5 text-muted">No exam results recorded yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($results as $r): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold"><?php echo htmlspecialchars($r['exam_name']); ?></td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary font-monospace me-1"><?php echo htmlspecialchars($r['subject_code']); ?></span>
                                            <?php echo htmlspecialchars($r['subject_name']); ?>
                                        </td>
                                        <td class="text-end pe-4 fw-bold tabular-nums text-primary">
                                            <?php echo number_format((float)$r['marks_obtained'], 1); ?> / <?php echo number_format((float)$r['max_marks'], 0); ?>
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

    <!-- Weekly Timetable -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header p-4">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-calendar-week text-primary me-2"></i>Weekly Class Timetable</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Day</th>
                                <th>Time</th>
                                <th>Subject &amp; Instructor</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($timetable)): ?>
                                <tr><td colspan="3" class="text-center py-5 text-muted">No timetable assigned to your class yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($timetable as $slot): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary"><?php echo htmlspecialchars($slot['day_of_week']); ?></td>
                                        <td class="tabular-nums small text-muted"><?php echo date('h:i A', strtotime($slot['start_time'])); ?> - <?php echo date('h:i A', strtotime($slot['end_time'])); ?></td>
                                        <td>
                                            <div class="fw-semibold"><?php echo htmlspecialchars($slot['subject_name']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($slot['teacher_name']); ?></small>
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

<div class="row g-4">
    <!-- Fee Payment History -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header p-4">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-wallet text-success me-2"></i>Fee Payment History</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Fee Type</th>
                                <th>Date</th>
                                <th class="text-end pe-4">Amount Paid</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($payments)): ?>
                                <tr><td colspan="3" class="text-center py-5 text-muted">No fee payments recorded.</td></tr>
                            <?php else: ?>
                                <?php foreach ($payments as $p): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold"><?php echo htmlspecialchars($p['fee_type']); ?></td>
                                        <td class="text-muted small tabular-nums"><?php echo date('M d, Y', strtotime($p['payment_date'])); ?></td>
                                        <td class="text-end pe-4 fw-bold text-success tabular-nums">$<?php echo number_format((float)$p['amount_paid'], 2); ?></td>
                                    </tr>
                                <?php endforeach; ?>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>

    <!-- Library Loan Status -->
    <div class="col-12 col-lg-6">
        <div class="card h-100">
            <div class="card-header p-4">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-book-bookmark text-warning me-2"></i>Library Book Status</h6>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Book Title</th>
                                <th>Issued Date</th>
                                <th class="text-end pe-4">Status</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($libraryLoans)): ?>
                                <tr><td colspan="3" class="text-center py-5 text-muted">No library books borrowed.</td></tr>
                            <?php else: ?>
                                <?php foreach ($libraryLoans as $loan): ?>
                                    <tr>
                                        <td class="ps-4">
                                            <div class="fw-semibold"><?php echo htmlspecialchars($loan['title']); ?></div>
                                            <small class="text-muted"><?php echo htmlspecialchars($loan['author']); ?></small>
                                        </td>
                                        <td class="text-muted small tabular-nums"><?php echo htmlspecialchars($loan['issue_date']); ?></td>
                                        <td class="text-end pe-4">
                                            <?php if ($loan['status'] === 'Returned'): ?>
                                                <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-3 py-1">Returned</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1"><?php echo htmlspecialchars($loan['status']); ?></span>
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
</div>

<?php include '../includes/footer.php'; ?>
