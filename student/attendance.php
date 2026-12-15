<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('student', $db);

$student = get_student_by_user($db, (int)$_SESSION['user_id']);
$records = [];
$summary = ['total' => 0, 'present_cnt' => 0, 'late_cnt' => 0, 'absent_cnt' => 0];

if ($student) {
    $sid = (int)$student['id'];
    try {
        $sumStmt = $db->prepare("SELECT COUNT(*) AS total,
                                        COALESCE(SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END), 0) AS present_cnt,
                                        COALESCE(SUM(CASE WHEN status='Late' THEN 1 ELSE 0 END), 0) AS late_cnt,
                                        COALESCE(SUM(CASE WHEN status='Absent' THEN 1 ELSE 0 END), 0) AS absent_cnt
                                 FROM attendance WHERE student_id = :sid");
        $sumStmt->execute([':sid' => $sid]);
        $summary = $sumStmt->fetch() ?: $summary;

        $recStmt = $db->prepare("SELECT a.*, c.class_name, c.section
                                 FROM attendance a
                                 LEFT JOIN classes c ON a.class_id = c.id
                                 WHERE a.student_id = :sid
                                 ORDER BY a.date DESC");
        $recStmt->execute([':sid' => $sid]);
        $records = $recStmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Student attendance error: ' . $e->getMessage());
    }
}

$rate = calculate_attendance_rate(
    (int)$summary['present_cnt'],
    (int)$summary['late_cnt'],
    (int)$summary['total']
);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Attendance History</h4>
        <p class="page-header-subtitle">Personal attendance ledger and daily status breakdown.</p>
    </div>
</div>

<?php render_flash(); ?>

<?php if (!$student): ?>
    <div class="alert alert-warning">Your account is not yet linked to a student profile.</div>
<?php else: ?>
    <div class="row g-4 mb-4">
        <div class="col-6 col-md-3">
            <div class="card kpi-card p-3 h-100">
                <div class="kpi-label mb-1">Attendance Rate</div>
                <div class="fs-3 fw-bold text-primary tabular-nums"><?php echo number_format($rate, 1); ?>%</div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card p-3 h-100">
                <div class="kpi-label mb-1">Present</div>
                <div class="fs-3 fw-bold text-success tabular-nums"><?php echo (int)$summary['present_cnt']; ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card p-3 h-100">
                <div class="kpi-label mb-1">Late</div>
                <div class="fs-3 fw-bold text-warning tabular-nums"><?php echo (int)$summary['late_cnt']; ?></div>
            </div>
        </div>
        <div class="col-6 col-md-3">
            <div class="card kpi-card p-3 h-100">
                <div class="kpi-label mb-1">Absent</div>
                <div class="fs-3 fw-bold text-danger tabular-nums"><?php echo (int)$summary['absent_cnt']; ?></div>
            </div>
        </div>
    </div>

    <div class="card bg-white">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Date</th>
                        <th>Class</th>
                        <th>Status</th>
                        <th class="pe-4">Remarks</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($records)): ?>
                        <tr><td colspan="4" class="text-center py-5 text-muted">No attendance records logged yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($records as $r):
                            $badge = match ($r['status']) {
                                'Present' => 'bg-success-subtle text-success border-success-subtle',
                                'Late'    => 'bg-warning-subtle text-warning border-warning-subtle',
                                default   => 'bg-danger-subtle text-danger border-danger-subtle',
                            };
                        ?>
                            <tr>
                                <td class="ps-4 fw-semibold tabular-nums"><?php echo date('M d, Y (D)', strtotime($r['date'])); ?></td>
                                <td class="text-muted"><?php echo $r['class_name'] ? e($r['class_name'] . ' - ' . $r['section']) : 'N/A'; ?></td>
                                <td><span class="badge <?php echo $badge; ?> border rounded-pill px-3 py-1"><?php echo e($r['status']); ?></span></td>
                                <td class="pe-4 text-muted small"><?php echo e($r['remarks'] ?: '-'); ?></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
