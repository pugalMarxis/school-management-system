<!-- <?php
session_start();
// Enforce strict authorization checks
if(!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'admin') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';

// Fetch key dashboard statistics directly from our normalized tables
$database = new Database();
$db = $database->getConnection();

try {
    $studentCount   = $db->query("SELECT COUNT(*) FROM students")->fetchColumn();
    $teacherCount   = $db->query("SELECT COUNT(*) FROM teachers")->fetchColumn();
    $classCount     = $db->query("SELECT COUNT(*) FROM classes")->fetchColumn();
    $subjectCount   = $db->query("SELECT COUNT(*) FROM subjects")->fetchColumn();
    $totalCollected = $db->query("SELECT COALESCE(SUM(amount_paid), 0) FROM payments")->fetchColumn();
    $bookCount      = $db->query("SELECT COUNT(*) FROM library_books")->fetchColumn();
} catch (PDOException $e) {
    error_log("Dashboard metrics collection exception: " . $e->getMessage());
    $studentCount = $teacherCount = $classCount = $subjectCount = $bookCount = 0;
    $totalCollected = 0;
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Administrator Command Center</h4>
        <p class="page-header-subtitle">Real-time institutional overview across enrollment, faculty, academics, and operations.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="students.php" class="btn btn-outline-primary">
            <i class="fa-solid fa-user-plus me-2"></i>Manage Students
        </a>
        <a href="reports.php" class="btn btn-primary">
            <i class="fa-solid fa-chart-line me-2"></i>System Analytics
        </a>
    </div>
</div>

<!-- Primary KPI Row -->
<div class="row g-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Enrolled Students</div>
                    <div class="kpi-value"><?php echo number_format((int)$studentCount); ?></div>
                    <div class="small text-muted mt-2"><i class="fa-solid fa-arrow-up-right-from-square me-1 text-primary"></i><a href="students.php" class="text-decoration-none text-primary fw-semibold">Open Registry</a></div>
                </div>
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary">
                    <i class="fa-solid fa-user-graduate"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Active Faculty</div>
                    <div class="kpi-value"><?php echo number_format((int)$teacherCount); ?></div>
                    <div class="small text-muted mt-2"><i class="fa-solid fa-arrow-up-right-from-square me-1 text-success"></i><a href="teachers.php" class="text-decoration-none text-success fw-semibold">View Directory</a></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-chalkboard-user"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Total Classes</div>
                    <div class="kpi-value"><?php echo number_format((int)$classCount); ?></div>
                    <div class="small text-muted mt-2"><i class="fa-solid fa-arrow-up-right-from-square me-1 text-warning"></i><a href="classes.php" class="text-decoration-none text-warning fw-semibold">Class Matrix</a></div>
                </div>
                <div class="kpi-icon-box bg-warning bg-opacity-10 text-warning">
                    <i class="fa-solid fa-school"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- Secondary Operational Overview Row -->
<div class="row g-4 mb-4">
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-box bg-info bg-opacity-10 text-info" style="width:44px;height:44px;font-size:1.1rem;">
                    <i class="fa-solid fa-book"></i>
                </div>
                <div>
                    <div class="kpi-label">Curriculum Subjects</div>
                    <div class="fs-4 fw-bold tabular-nums"><?php echo number_format((int)$subjectCount); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success" style="width:44px;height:44px;font-size:1.1rem;">
                    <i class="fa-solid fa-wallet"></i>
                </div>
                <div>
                    <div class="kpi-label">Fees Collected</div>
                    <div class="fs-4 fw-bold tabular-nums text-success">$<?php echo number_format((float)$totalCollected, 2); ?></div>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-md-4">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary" style="width:44px;height:44px;font-size:1.1rem;">
                    <i class="fa-solid fa-book-bookmark"></i>
                </div>
                <div>
                    <div class="kpi-label">Library Vault Books</div>
                    <div class="fs-4 fw-bold tabular-nums"><?php echo number_format((int)$bookCount); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<!-- System Operational Stream -->
<div class="row">
    <div class="col-12">
        <div class="card">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h5 class="fw-bold text-dark m-0">System Operational Stream</h5>
                    <small class="text-muted">Live status of core EduManage infrastructure modules</small>
                </div>
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill">
                    <span class="status-pulse-dot me-2"></span>All Systems Normal
                </span>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Activity Event</th>
                                <th>Target Scope</th>
                                <th>Timestamp</th>
                                <th class="text-end pe-4">Status Flag</th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr>
                                <td class="ps-4 fw-semibold"><i class="fa-solid fa-circle-check text-success me-2"></i>Database Initialization</td>
                                <td class="text-muted">System Core Infrastructure (PDO / MySQL)</td>
                                <td class="text-muted">Just Now</td>
                                <td class="text-end pe-4"><span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">Operational</span></td>
                            </tr>
                            <tr>
                                <td class="ps-4 fw-semibold"><i class="fa-solid fa-shield-halved text-primary me-2"></i>Role-Based Access Control</td>
                                <td class="text-muted">Admin, Teacher &amp; Student Portals</td>
                                <td class="text-muted">Active Session</td>
                                <td class="text-end pe-4"><span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill">Enforced</span></td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> -->