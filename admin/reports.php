<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

$currency = get_setting($db, 'currency_symbol', '$');

try {
    $totalInvoiced = (float)$db->query('SELECT COALESCE(SUM(amount), 0) FROM fees')->fetchColumn();
    $totalRevenue  = (float)$db->query('SELECT COALESCE(SUM(amount_paid), 0) FROM payments')->fetchColumn();
    $totalPending  = max(0.0, $totalInvoiced - $totalRevenue);
    $attendanceAvg = (float)($db->query("SELECT COALESCE((SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) / NULLIF(COUNT(*), 0)) * 100, 100) FROM attendance")->fetchColumn() ?? 100.0);

    $studentsByClass = $db->query("SELECT c.id, c.class_name, c.section, COUNT(s.id) AS student_count
                                   FROM classes c
                                   LEFT JOIN students s ON s.class_id = c.id
                                   GROUP BY c.id
                                   ORDER BY c.class_name ASC, c.section ASC")->fetchAll();

    $examSummaries = $db->query("SELECT e.id, e.exam_name, e.term, e.date,
                                        COUNT(r.id) AS entries,
                                        COALESCE(AVG((r.marks_obtained / NULLIF(r.max_marks, 0)) * 100), 0) AS avg_pct
                                 FROM exams e
                                 LEFT JOIN results r ON r.exam_id = e.id
                                 GROUP BY e.id
                                 ORDER BY e.date DESC")->fetchAll();

    $classes = $db->query('SELECT * FROM classes ORDER BY class_name ASC, section ASC')->fetchAll();
    $exams   = $db->query('SELECT * FROM exams ORDER BY date DESC')->fetchAll();
} catch (PDOException $e) {
    error_log('Reports load error: ' . $e->getMessage());
    $totalInvoiced = $totalRevenue = $totalPending = 0.0;
    $attendanceAvg = 100.0;
    $studentsByClass = $examSummaries = $classes = $exams = [];
    set_flash('danger', 'Unable to load analytics.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Institutional Reports &amp; System Analytics</h4>
        <p class="page-header-subtitle">Database-aggregated enrollment, attendance, examination, and financial metrics.</p>
    </div>
</div>

<?php render_flash(); ?>

<div class="row g-4 mb-4">
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Gross Revenue Collected</div>
                    <div class="kpi-value text-success"><?php echo e($currency) . number_format($totalRevenue, 2); ?></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success"><i class="fa-solid fa-vault"></i></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Outstanding Receivables</div>
                    <div class="kpi-value text-danger"><?php echo e($currency) . number_format($totalPending, 2); ?></div>
                </div>
                <div class="kpi-icon-box bg-danger bg-opacity-10 text-danger"><i class="fa-solid fa-hand-holding-dollar"></i></div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Institutional Attendance</div>
                    <div class="kpi-value text-primary"><?php echo number_format($attendanceAvg, 1); ?>%</div>
                </div>
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-chart-line"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-lg-6">
        <div class="card bg-white h-100">
            <div class="card-header p-4"><h6 class="m-0 fw-bold"><i class="fa-solid fa-school text-primary me-2"></i>Enrollment by Class</h6></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th class="ps-4">Class</th><th class="text-end pe-4">Students</th></tr></thead>
                    <tbody>
                        <?php if (empty($studentsByClass)): ?>
                            <tr><td colspan="2" class="text-center py-4 text-muted">No classes configured.</td></tr>
                        <?php else: ?>
                            <?php foreach ($studentsByClass as $sc): ?>
                                <tr>
                                    <td class="ps-4 fw-semibold"><?php echo e($sc['class_name'] . ' (' . $sc['section'] . ')'); ?></td>
                                    <td class="text-end pe-4 fw-bold tabular-nums text-primary"><?php echo (int)$sc['student_count']; ?></td>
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
            <div class="card-header p-4"><h6 class="m-0 fw-bold"><i class="fa-solid fa-award text-success me-2"></i>Examination Performance Summary</h6></div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead><tr><th class="ps-4">Exam</th><th>Entries</th><th class="text-end pe-4">Average Score</th></tr></thead>
                    <tbody>
                        <?php if (empty($examSummaries)): ?>
                            <tr><td colspan="3" class="text-center py-4 text-muted">No exams scheduled.</td></tr>
                        <?php else: ?>
                            <?php foreach ($examSummaries as $es): ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-semibold"><?php echo e($es['exam_name']); ?></div>
                                        <small class="text-muted"><?php echo e($es['term'] ?: 'General'); ?> &bull; <?php echo date('M d, Y', strtotime($es['date'])); ?></small>
                                    </td>
                                    <td class="tabular-nums text-muted"><?php echo (int)$es['entries']; ?></td>
                                    <td class="text-end pe-4 fw-bold tabular-nums text-success">
                                        <?php echo ((int)$es['entries'] > 0) ? number_format((float)$es['avg_pct'], 1) . '%' : 'N/A'; ?>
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
    <div class="col-12 col-lg-6">
        <div class="card bg-white h-100">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary" style="width:44px;height:44px;font-size:1.1rem;">
                            <i class="fa-solid fa-clipboard-user"></i>
                        </div>
                        <h6 class="m-0 fw-bold text-dark">Attendance Audit Document</h6>
                    </div>
                    <p class="small text-muted mb-4">Generate a printable monthly class attendance summary report.</p>
                </div>
                <form action="generate_report.php" method="GET" target="_blank">
                    <input type="hidden" name="type" value="attendance">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <select name="class_id" class="form-select" required>
                                <option value="">-- Choose Class --</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['class_name'] . ' - ' . $c['section']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <input type="month" name="month" class="form-control" value="<?php echo date('Y-m'); ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-primary w-100 py-2">
                        <i class="fa-solid fa-file-export me-2"></i>Generate Attendance Report
                    </button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-6">
        <div class="card bg-white h-100">
            <div class="card-body p-4 d-flex flex-column justify-content-between">
                <div>
                    <div class="d-flex align-items-center gap-3 mb-3">
                        <div class="kpi-icon-box bg-success bg-opacity-10 text-success" style="width:44px;height:44px;font-size:1.1rem;">
                            <i class="fa-solid fa-graduation-cap"></i>
                        </div>
                        <h6 class="m-0 fw-bold text-dark">Academic Grade Report Sheet</h6>
                    </div>
                    <p class="small text-muted mb-4">Compile student examination scores, percentages, and calculated grades.</p>
                </div>
                <form action="generate_report.php" method="GET" target="_blank">
                    <input type="hidden" name="type" value="grades">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <select name="exam_id" class="form-select" required>
                                <option value="">-- Choose Exam --</option>
                                <?php foreach ($exams as $ex): ?>
                                    <option value="<?php echo (int)$ex['id']; ?>"><?php echo e($ex['exam_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <select name="class_id" class="form-select" required>
                                <option value="">-- Choose Class --</option>
                                <?php foreach ($classes as $c): ?>
                                    <option value="<?php echo (int)$c['id']; ?>"><?php echo e($c['class_name'] . ' - ' . $c['section']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 text-white">
                        <i class="fa-solid fa-file-lines me-2"></i>Compile Grade Report
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>