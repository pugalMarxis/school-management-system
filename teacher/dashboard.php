<!-- <?php
session_start();
if (!isset($_SESSION['user_role']) || $_SESSION['user_role'] !== 'teacher') {
    header("Location: ../index.php");
    exit();
}

require_once '../config/Database.php';
$database = new Database();
$db = $database->getConnection();

$user_id = $_SESSION['user_id'] ?? 0;
$teacher = null;
$timetable = [];
$exams = [];
$assignedClassesCount = 0;

try {
    $stmt = $db->prepare("SELECT * FROM teachers WHERE user_id = :uid LIMIT 1");
    $stmt->execute([':uid' => $user_id]);
    $teacher = $stmt->fetch();

    if ($teacher) {
        $ttStmt = $db->prepare("SELECT t.*, c.class_name, c.section, c.room_no, s.subject_name, s.subject_code
                                FROM timetables t
                                JOIN classes c ON t.class_id = c.id
                                JOIN subjects s ON t.subject_id = s.id
                                WHERE t.teacher_id = :tid
                                ORDER BY FIELD(t.day_of_week, 'Monday','Tuesday','Wednesday','Thursday','Friday','Saturday'), t.start_time ASC");
        $ttStmt->execute([':tid' => $teacher['id']]);
        $timetable = $ttStmt->fetchAll();

        $uniqueClasses = [];
        foreach ($timetable as $slot) {
            $uniqueClasses[$slot['class_id']] = true;
        }
        $assignedClassesCount = count($uniqueClasses);
    }

    $exams = $db->query("SELECT * FROM exams ORDER BY date DESC LIMIT 5")->fetchAll();
} catch (PDOException $e) {
    error_log("Teacher dashboard query exception: " . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Welcome, <?php echo htmlspecialchars($teacher['name'] ?? $_SESSION['username']); ?></h4>
        <p class="page-header-subtitle">
            <?php if ($teacher): ?>
                Employee ID: <span class="font-monospace fw-semibold text-primary"><?php echo htmlspecialchars($teacher['employee_id']); ?></span>
                <?php if (!empty($teacher['subject_specialization'])): ?>
                    &bull; Specialization: <strong><?php echo htmlspecialchars($teacher['subject_specialization']); ?></strong>
                <?php endif; ?>
            <?php else: ?>
                Faculty Workspace &amp; Teaching Schedule
            <?php endif; ?>
        </p>
    </div>
</div>

<div class="row g-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Assigned Classes</div>
                    <div class="kpi-value"><?php echo $assignedClassesCount; ?></div>
                </div>
                <div class="kpi-icon-box bg-primary bg-opacity-10 text-primary">
                    <i class="fa-solid fa-school"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Weekly Teaching Slots</div>
                    <div class="kpi-value"><?php echo count($timetable); ?></div>
                </div>
                <div class="kpi-icon-box bg-success bg-opacity-10 text-success">
                    <i class="fa-solid fa-calendar-week"></i>
                </div>
            </div>
        </div>
    </div>

    <div class="col-12 col-sm-6 col-xl-4">
        <div class="card kpi-card p-4 h-100">
            <div class="d-flex align-items-center justify-content-between">
                <div>
                    <div class="kpi-label mb-2">Scheduled Exams</div>
                    <div class="kpi-value"><?php echo count($exams); ?></div>
                </div>
                <div class="kpi-icon-box bg-warning bg-opacity-10 text-warning">
                    <i class="fa-solid fa-calendar-days"></i>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-8">
        <div class="card h-100">
            <div class="card-header p-4 d-flex justify-content-between align-items-center">
                <div>
                    <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-clock text-primary me-2"></i>Assigned Weekly Timetable</h6>
                    <small class="text-muted">Your scheduled classes and lecture rooms</small>
                </div>
            </div>
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Day</th>
                                <th>Time Slot</th>
                                <th>Subject</th>
                                <th>Class &amp; Room</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($timetable)): ?>
                                <tr><td colspan="4" class="text-center py-5 text-muted"><i class="fa-solid fa-calendar-xmark fa-2x mb-2 opacity-25 d-block"></i>No teaching slots assigned yet.</td></tr>
                            <?php else: ?>
                                <?php foreach ($timetable as $slot): ?>
                                    <tr>
                                        <td class="ps-4 fw-bold text-primary"><?php echo htmlspecialchars($slot['day_of_week']); ?></td>
                                        <td class="tabular-nums text-muted small">
                                            <?php echo date('h:i A', strtotime($slot['start_time'])); ?> - <?php echo date('h:i A', strtotime($slot['end_time'])); ?>
                                        </td>
                                        <td>
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace me-1"><?php echo htmlspecialchars($slot['subject_code']); ?></span>
                                            <span class="fw-semibold"><?php echo htmlspecialchars($slot['subject_name']); ?></span>
                                        </td>
                                        <td>
                                            <span class="badge bg-light text-dark border rounded-pill px-3 py-1">
                                                <?php echo htmlspecialchars($slot['class_name'] . ' - ' . $slot['section']); ?>
                                                <?php if (!empty($slot['room_no'])): ?>
                                                    (<?php echo htmlspecialchars($slot['room_no']); ?>)
                                                <?php endif; ?>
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
    </div>

    <div class="col-12 col-lg-4">
        <div class="card h-100">
            <div class="card-header p-4">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-calendar-days text-success me-2"></i>Upcoming Assessments</h6>
            </div>
            <div class="card-body p-3">
                <?php if (empty($exams)): ?>
                    <div class="text-center py-5 text-muted small">No examinations scheduled.</div>
                <?php else: ?>
                    <div class="d-flex flex-column gap-3">
                        <?php foreach ($exams as $ex): ?>
                            <div class="p-3 rounded-4 border bg-light">
                                <div class="d-flex justify-content-between align-items-center mb-1">
                                    <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1"><?php echo htmlspecialchars($ex['term'] ?? 'Term'); ?></span>
                                    <small class="text-muted tabular-nums"><?php echo date('M d, Y', strtotime($ex['date'])); ?></small>
                                </div>
                                <div class="fw-bold text-dark"><?php echo htmlspecialchars($ex['exam_name']); ?></div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?> -->
