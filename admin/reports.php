<?php
session_start();
if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
$database = new Database();
$db = $database->getConnection();

try {
    // 1. Core Analytics Compilation Queries
    $totalRevenue  = $db->query("SELECT SUM(amount_paid) FROM payments")->fetchColumn() ?? 0.00;
    $totalPending  = $db->query("SELECT (SELECT SUM(amount) FROM fees) - (SELECT SUM(amount_paid) FROM payments)")->fetchColumn() ?? 0.00;
    $attendanceAvg = $db->query("SELECT (SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END) / COUNT(*)) * 100 FROM attendance")->fetchColumn() ?? 100.00;

    // 2. Fetch parameter arrays for the selection filters
    $classes  = $db->query("SELECT * FROM classes ORDER BY class_name ASC, section ASC")->fetchAll();
    $exams    = $db->query("SELECT * FROM exams ORDER BY date DESC")->fetchAll();
    $subjects = $db->query("SELECT * FROM subjects ORDER BY subject_name ASC")->fetchAll();
} catch (PDOException $e) {
    die("Analytics processing engine failure: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Institutional Reports &amp; System Analytics</h4>
        <p class="page-header-subtitle">Financial collection metrics, institutional attendance ratios, and printable audit reports.</p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Gross Revenue Collected</div>
                    <div class="kpi-value text-success">$<?php echo number_format($totalRevenue, 2); ?></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-vault"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Outstanding Receivables</div>
                    <div class="kpi-value text-danger">$<?php echo number_format($totalPending < 0 ? 0.00 : $totalPending, 2); ?></div>
                </div>
                <div class="kpi-icon-box bg-danger bg-opacity-10 text-danger">
                    <i class="fa-solid fa-hand-holding-dollar"></i>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Net Institutional Attendance</div>
                    <div class="kpi-value text-primary"><?php echo number_format($attendanceAvg, 1); ?>%</div>
                </div>
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary">
                    <i class="fa-solid fa-chart-line"></i>
                </div>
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
                        <h6 class="m-0 fw-bold text-dark">Attendance Audit Ledger</h6>
                    </div>
                    <p class="small text-muted mb-4">Compiles complete historical trends, absences, and presentation margins for dynamic tracking evaluation.</p>
                </div>
                <form action="generate_report.php" method="GET" target="_blank">
                    <input type="hidden" name="type" value="attendance">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <select name="class_id" class="form-select" required>
                                <option value="">-- Choose Class --</option>
                                <?php foreach($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name'].' - '.$c['section']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <input type="month" name="month" class="form-control" value="<?php echo date('Y-m'); ?>" required>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-outline-primary w-100 py-2">
                        <i class="fa-solid fa-file-export me-2"></i>Generate Attendance Document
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
                        <h6 class="m-0 fw-bold text-dark">Academic Grade Report Sheets</h6>
                    </div>
                    <p class="small text-muted mb-4">Pulls student exam performance data, calculated averages, and grading charts directly from score sheet tables.</p>
                </div>
                <form action="generate_report.php" method="GET" target="_blank">
                    <input type="hidden" name="type" value="grades">
                    <div class="row g-2 mb-3">
                        <div class="col-12 col-sm-6">
                            <select name="exam_id" class="form-select" required>
                                <option value="">-- Choose Assessment --</option>
                                <?php foreach($exams as $e): ?>
                                    <option value="<?php echo $e['id']; ?>"><?php echo htmlspecialchars($e['exam_name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="col-12 col-sm-6">
                            <select name="class_id" class="form-select" required>
                                <option value="">-- Choose Class Group --</option>
                                <?php foreach($classes as $c): ?>
                                    <option value="<?php echo $c['id']; ?>"><?php echo htmlspecialchars($c['class_name'].' - '.$c['section']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-success w-100 py-2 text-white">
                        <i class="fa-solid fa-file-lines me-2"></i>Compile Performance Report
                    </button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>