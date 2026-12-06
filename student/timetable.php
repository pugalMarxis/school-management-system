<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('student', $db);

$student  = get_student_by_user($db, (int)$_SESSION['user_id']);
$weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$grid     = [];

if ($student && !empty($student['class_id'])) {
    try {
        $stmt = $db->prepare("SELECT t.*, sub.subject_name, sub.subject_code, tch.name AS teacher_name
                              FROM timetables t
                              JOIN subjects sub ON t.subject_id = sub.id
                              JOIN teachers tch ON t.teacher_id = tch.id
                              WHERE t.class_id = :cid
                              ORDER BY t.start_time ASC");
        $stmt->execute([':cid' => (int)$student['class_id']]);
        while ($row = $stmt->fetch()) {
            $grid[$row['day_of_week']][] = $row;
        }
    } catch (PDOException $e) {
        error_log('Student timetable error: ' . $e->getMessage());
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Class Timetable</h4>
        <p class="page-header-subtitle">
            <?php if ($student && $student['class_name']): ?>
                Schedule for <strong><?php echo e($student['class_name'] . ' - ' . $student['section']); ?></strong>
                <?php if (!empty($student['room_no'])): ?>(<?php echo e($student['room_no']); ?>)<?php endif; ?>
            <?php else: ?>
                Weekly class schedule
            <?php endif; ?>
        </p>
    </div>
</div>

<?php render_flash(); ?>

<?php if (!$student): ?>
    <div class="alert alert-warning">Your account is not yet linked to a student profile.</div>
<?php elseif (empty($student['class_id'])): ?>
    <div class="alert alert-info">You are not assigned to a class yet.</div>
<?php else: ?>
    <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-xl-3">
        <?php foreach ($weekdays as $day): ?>
            <div class="col">
                <div class="card h-100 bg-white">
                    <div class="card-header timetable-day-header p-3 border-0 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold"><i class="fa-regular fa-calendar me-2"></i><?php echo e($day); ?></h6>
                        <span class="badge bg-white bg-opacity-25 text-white small rounded-pill px-2 py-1">
                            <?php echo isset($grid[$day]) ? count($grid[$day]) : 0; ?> Slots
                        </span>
                    </div>
                    <div class="card-body p-3">
                        <?php if (empty($grid[$day])): ?>
                            <div class="text-center py-5 text-muted small bg-light rounded-4 border border-dashed">No classes scheduled.</div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($grid[$day] as $slot): ?>
                                    <div class="p-3 timetable-slot-card">
                                        <span class="badge bg-primary-subtle text-primary font-monospace mb-2 px-2 py-1"><?php echo e($slot['subject_code']); ?></span>
                                        <h6 class="fw-bold text-dark mb-1"><?php echo e($slot['subject_name']); ?></h6>
                                        <p class="small text-muted m-0 mb-1"><i class="fa-solid fa-user-tie me-1 text-primary opacity-75"></i><?php echo e($slot['teacher_name']); ?></p>
                                        <small class="text-secondary fw-semibold tabular-nums">
                                            <i class="fa-regular fa-clock me-1"></i>
                                            <?php echo date('h:i A', strtotime($slot['start_time'])); ?> - <?php echo date('h:i A', strtotime($slot['end_time'])); ?>
                                        </small>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
