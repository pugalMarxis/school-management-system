<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('teacher', $db);

$teacher  = get_teacher_by_user($db, (int)$_SESSION['user_id']);
$weekdays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
$grid     = [];

if ($teacher) {
    try {
        $stmt = $db->prepare("SELECT t.*, c.class_name, c.section, c.room_no, s.subject_name, s.subject_code
                              FROM timetables t
                              JOIN classes c ON t.class_id = c.id
                              JOIN subjects s ON t.subject_id = s.id
                              WHERE t.teacher_id = :tid
                              ORDER BY t.start_time ASC");
        $stmt->execute([':tid' => (int)$teacher['id']]);
        while ($row = $stmt->fetch()) {
            $grid[$row['day_of_week']][] = $row;
        }
    } catch (PDOException $e) {
        error_log('Teacher timetable error: ' . $e->getMessage());
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Weekly Teaching Timetable</h4>
        <p class="page-header-subtitle">Your assigned lectures, class sections, and room locations across the week.</p>
    </div>
</div>

<?php render_flash(); ?>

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
                        <div class="text-center py-5 text-muted small bg-light rounded-4 border border-dashed">No periods scheduled.</div>
                    <?php else: ?>
                        <div class="d-flex flex-column gap-3">
                            <?php foreach ($grid[$day] as $slot): ?>
                                <div class="p-3 timetable-slot-card">
                                    <span class="badge bg-primary-subtle text-primary font-monospace mb-2 px-2 py-1"><?php echo e($slot['subject_code']); ?></span>
                                    <h6 class="fw-bold text-dark mb-1"><?php echo e($slot['subject_name']); ?></h6>
                                    <p class="small text-muted m-0 mb-1">
                                        <i class="fa-solid fa-school me-1 text-primary opacity-75"></i>
                                        <?php echo e($slot['class_name'] . ' - ' . $slot['section']); ?>
                                        <?php if (!empty($slot['room_no'])): ?>(<?php echo e($slot['room_no']); ?>)<?php endif; ?>
                                    </p>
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

<?php include '../includes/footer.php'; ?>
