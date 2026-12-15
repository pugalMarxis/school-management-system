<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

$currency = get_setting($db, 'currency_symbol', '$');

try {
    $studentCount   = (int)$db->query('SELECT COUNT(*) FROM students')->fetchColumn();
    $teacherCount   = (int)$db->query('SELECT COUNT(*) FROM teachers')->fetchColumn();
    $classCount     = (int)$db->query('SELECT COUNT(*) FROM classes')->fetchColumn();
    $subjectCount   = (int)$db->query('SELECT COUNT(*) FROM subjects')->fetchColumn();
    $totalInvoiced  = (float)$db->query('SELECT COALESCE(SUM(amount), 0) FROM fees')->fetchColumn();
    $totalCollected = (float)$db->query('SELECT COALESCE(SUM(amount_paid), 0) FROM payments')->fetchColumn();
    $totalPending   = max(0.0, $totalInvoiced - $totalCollected);
    $bookCount      = (int)$db->query('SELECT COUNT(*) FROM library_books')->fetchColumn();
    $attRow         = $db->query("SELECT COUNT(*) AS total_cnt,
                                         COALESCE(SUM(CASE WHEN status='Present' THEN 1 ELSE 0 END), 0) AS present_cnt,
                                         COALESCE(SUM(CASE WHEN status='Late' THEN 1 ELSE 0 END), 0) AS late_cnt
                                  FROM attendance")->fetch() ?: [];
    $attendanceAvg  = calculate_attendance_rate(
        (int)($attRow['present_cnt'] ?? 0),
        (int)($attRow['late_cnt'] ?? 0),
        (int)($attRow['total_cnt'] ?? 0)
    );

    $recentStudents = $db->query("SELECT s.admission_no, s.name, s.created_at, c.class_name, c.section
                                  FROM students s
                                  LEFT JOIN classes c ON s.class_id = c.id
                                  ORDER BY s.created_at DESC, s.id DESC
                                  LIMIT 5")->fetchAll();

    $recentNotices  = get_notices_for_role($db, 'admin', 4);
    $upcomingExams  = $db->query('SELECT * FROM exams ORDER BY date DESC LIMIT 4')->fetchAll();
} catch (PDOException $e) {
    error_log('Admin dashboard metrics error: ' . $e->getMessage());
    $studentCount = $teacherCount = $classCount = $subjectCount = $bookCount = 0;
    $totalInvoiced = $totalCollected = $totalPending = 0.0;
    $attendanceAvg = 100.0;
    $recentStudents = $recentNotices = $upcomingExams = [];
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Administrator Command Center</h4>
        <p class="page-header-subtitle">Real-time overview across enrollment, faculty, academics, attendance, and finance.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <a href="students.php" class="btn btn-outline-primary">
            <i class="fa-solid fa-user-plus me-2"></i>Manage Students
        </a>
        <a href="notices.php" class="btn btn-outline-primary">
            <i class="fa-solid fa-bullhorn me-2"></i>Post Notice
        </a>
        <a href="reports.php" class="btn btn-primary">
            <i class="fa-solid fa-chart-line me-2"></i>Analytics
        </a>
    </div>
</div>

<?php render_flash(); ?>

<div class="row g-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Enrolled Students</div>
                    <div class="kpi-value"><?php echo number_format($studentCount); ?></div>
                    <div class="small mt-2"><a href="students.php" class="text-decoration-none text-primary fw-semibold">Open Registry &rarr;</a></div>
                </div>
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary"><i class="fa-solid fa-user-graduate"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Active Faculty</div>
                    <div class="kpi-value"><?php echo number_format($teacherCount); ?></div>
                    <div class="small mt-2"><a href="teachers.php" class="text-decoration-none text-success fw-semibold">Faculty Directory &rarr;</a></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success"><i class="fa-solid fa-chalkboard-user"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Classes &amp; Subjects</div>
                    <div class="kpi-value"><?php echo number_format($classCount); ?> <span class="fs-6 fw-semibold text-muted">/ <?php echo number_format($subjectCount); ?></span></div>
                    <div class="small mt-2"><a href="classes.php" class="text-decoration-none text-warning fw-semibold">Manage Classes &rarr;</a></div>
                </div>
                <div class="kpi-icon-box bg-warning bg-opacity-10 text-warning"><i class="fa-solid fa-school"></i></div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Attendance Rate</div>
                    <div class="kpi-value text-primary"><?php echo number_format($attendanceAvg, 1); ?>%</div>
                    <div class="small mt-2"><a href="attendance.php" class="text-decoration-none text-primary fw-semibold">Mark Roster &rarr;</a></div>
                </div>
                <div class="kpi-icon-box bg-info bg-opacity-10 text-info"><i class="fa-solid fa-clipboard-check"></i></div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success" style="width:44px;height:44px;font-size:1.1rem;"><i class="fa-solid fa-wallet"></i></div>
                <div>
                    <div class="kpi-label">Fees Collected</div>
                    <div class="fs-4 fw-bold tabular-nums text-success"><?php echo e($currency) . number_format($totalCollected, 2); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-box bg-danger bg-opacity-10 text-danger" style="width:44px;height:44px;font-size:1.1rem;"><i class="fa-solid fa-file-invoice-dollar"></i></div>
                <div>
                    <div class="kpi-label">Outstanding Fees</div>
                    <div class="fs-4 fw-bold tabular-nums text-danger"><?php echo e($currency) . number_format($totalPending, 2); ?></div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-12 col-md-4">
        <div class="card kpi-card p-3 h-100">
            <div class="d-flex align-items-center gap-3">
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary" style="width:44px;height:44px;font-size:1.1rem;"><i class="fa-solid fa-book-bookmark"></i></div>
                <div>
                    <div class="kpi-label">Library Vault Books</div>
                    <div class="fs-4 fw-bold tabular-nums"><?php echo number_format($bookCount); ?></div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-7">
        <div class="card h-100">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="fw-bold text-dark m-0"><i class="fa-solid fa-user-graduate text-primary me-2"></i>Recent Student Registrations</h6>
                    <small class="text-muted">Latest enrolled student profiles</small>
                </div>
                <a href="students.php" class="btn btn-sm btn-outline-primary">View All</a>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0">
                    <thead>
                        <tr>
                            <th class="ps-4">Admission No</th>
                            <th>Name</th>
                            <th>Class</th>
                            <th class="text-end pe-4">Enrolled</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($recentStudents)): ?>
                            <tr><td colspan="4" class="text-center py-5 text-muted">No students enrolled yet.</td></tr>
                        <?php else: ?>
                            <?php foreach ($recentStudents as $rs): ?>
                                <tr>
                                    <td class="ps-4 font-monospace small fw-bold text-primary"><?php echo e($rs['admission_no']); ?></td>
                                    <td class="fw-semibold"><?php echo e($rs['name']); ?></td>
                                    <td><span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2 py-1"><?php echo $rs['class_name'] ? e($rs['class_name'] . ' - ' . $rs['section']) : 'Unassigned'; ?></span></td>
                                    <td class="text-end pe-4 text-muted small tabular-nums"><?php echo date('M d, Y', strtotime($rs['created_at'])); ?></td>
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
                <h6 class="fw-bold text-dark m-0"><i class="fa-solid fa-bullhorn text-warning me-2"></i>Recent Announcements</h6>
                <a href="notices.php" class="btn btn-sm btn-light border">Manage</a>
            </div>
            <div class="card-body p-3">
                <?php if (empty($recentNotices)): ?>
                    <div class="text-center py-4 text-muted small">No notices published yet. <a href="notices.php">Create one</a>.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-2 mb-3">
                        <?php foreach ($recentNotices as $notice): ?>
                            <div class="p-3 rounded-4 border bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="fw-bold text-dark small"><?php echo e($notice['title']); ?></span>
                                    <span class="badge bg-white border text-muted text-capitalize" style="font-size: 0.7rem;"><?php echo e($notice['target_role']); ?></span>
                                </div>
                                <div class="small text-muted"><?php echo e(mb_strimwidth($notice['content'], 0, 90, '...')); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>

                <h6 class="fw-bold small text-uppercase text-muted px-1 mt-3 mb-2">Recent / Upcoming Exams</h6>
                <?php if (empty($upcomingExams)): ?>
                    <div class="text-muted small px-1">No exams scheduled.</div>
                <?php else: ?>
                    <div class="list-group list-group-flush">
                        <?php foreach ($upcomingExams as $ex): ?>
                            <div class="list-group-item px-1 py-2 d-flex justify-content-between align-items-center border-0 border-bottom">
                                <div>
                                    <div class="fw-semibold small"><?php echo e($ex['exam_name']); ?></div>
                                    <small class="text-muted"><?php echo e($ex['term'] ?: 'General'); ?></small>
                                </div>
                                <span class="badge bg-light text-dark border tabular-nums"><?php echo date('M d, Y', strtotime($ex['date'])); ?></span>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>