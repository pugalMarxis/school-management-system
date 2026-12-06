<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

$selected_class = (int)($_GET['class_id'] ?? 0);
$timetable_grid = [];
$weekdays       = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];

try {
    $classes  = $db->query('SELECT * FROM classes ORDER BY class_name ASC, section ASC')->fetchAll();
    $subjects = $db->query('SELECT * FROM subjects ORDER BY subject_name ASC')->fetchAll();
    $teachers = $db->query('SELECT * FROM teachers ORDER BY name ASC')->fetchAll();

    if ($selected_class > 0) {
        $query = "SELECT t.*, s.subject_name, s.subject_code, tch.name AS teacher_name
                  FROM timetables t
                  JOIN subjects s ON t.subject_id = s.id
                  JOIN teachers tch ON t.teacher_id = tch.id
                  WHERE t.class_id = :class_id
                  ORDER BY t.start_time ASC";
        $stmt = $db->prepare($query);
        $stmt->execute([':class_id' => $selected_class]);
        while ($row = $stmt->fetch()) {
            $timetable_grid[$row['day_of_week']][] = $row;
        }
    }
} catch (PDOException $e) {
    error_log('Timetable load error: ' . $e->getMessage());
    $classes = $subjects = $teachers = [];
    set_flash('danger', 'Unable to load timetable data.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Academic Schedule &amp; Timetable Matrix</h4>
        <p class="page-header-subtitle">Build weekly class schedules with automatic class and teacher conflict detection.</p>
    </div>
    <?php if ($selected_class > 0): ?>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addScheduleModal">
            <i class="fa-solid fa-calendar-plus me-2"></i>Allocate Time Slot
        </button>
    <?php endif; ?>
</div>

<?php render_flash(); ?>

<div class="card filter-bar-card mb-4">
    <div class="card-body p-4">
        <form method="GET" class="row g-3 align-items-end">
            <div class="col-md-9">
                <label class="form-label">Select Class</label>
                <select name="class_id" class="form-select form-select-lg" required onchange="this.form.submit()">
                    <option value="">-- Choose Class Group to View Matrix --</option>
                    <?php foreach ($classes as $c): ?>
                        <option value="<?php echo (int)$c['id']; ?>" <?php echo ($selected_class === (int)$c['id']) ? 'selected' : ''; ?>>
                            <?php echo e($c['class_name'] . ' - Section ' . $c['section'] . ' (Room: ' . ($c['room_no'] ?: 'N/A') . ')'); ?>
                        </option>
                    <?php endforeach; ?>
                </select>
            </div>
            <div class="col-md-3">
                <button type="submit" class="btn btn-primary btn-lg w-100">Load Matrix</button>
            </div>
        </form>
    </div>
</div>

<?php if ($selected_class > 0): ?>
    <div class="row g-4 row-cols-1 row-cols-md-2 row-cols-xl-3">
        <?php foreach ($weekdays as $day): ?>
            <div class="col">
                <div class="card h-100 bg-white">
                    <div class="card-header timetable-day-header p-3 border-0 d-flex justify-content-between align-items-center">
                        <h6 class="m-0 fw-bold"><i class="fa-regular fa-calendar me-2"></i><?php echo e($day); ?></h6>
                        <span class="badge bg-white bg-opacity-25 text-white small rounded-pill px-2 py-1">
                            <?php echo isset($timetable_grid[$day]) ? count($timetable_grid[$day]) : 0; ?> Slots
                        </span>
                    </div>
                    <div class="card-body p-3">
                        <?php if (empty($timetable_grid[$day])): ?>
                            <div class="text-center py-5 text-muted small bg-light rounded-4 border border-dashed">
                                <i class="fa-solid fa-calendar-xmark opacity-50 mb-2 fa-lg"></i><br>No periods scheduled.
                            </div>
                        <?php else: ?>
                            <div class="d-flex flex-column gap-3">
                                <?php foreach ($timetable_grid[$day] as $slot): ?>
                                    <div class="p-3 timetable-slot-card position-relative">
                                        <div class="pe-4">
                                            <span class="badge bg-primary-subtle text-primary border border-primary-subtle font-monospace mb-2 px-2 py-1">
                                                <?php echo e($slot['subject_code']); ?>
                                            </span>
                                            <h6 class="fw-bold text-dark mb-1"><?php echo e($slot['subject_name']); ?></h6>
                                            <p class="small text-muted m-0 mb-1"><i class="fa-solid fa-user-tie me-1 text-primary opacity-75"></i><?php echo e($slot['teacher_name']); ?></p>
                                            <small class="text-secondary fw-semibold tabular-nums">
                                                <i class="fa-regular fa-clock me-1"></i>
                                                <?php echo date('h:i A', strtotime($slot['start_time'])); ?> - <?php echo date('h:i A', strtotime($slot['end_time'])); ?>
                                            </small>
                                        </div>
                                        <form action="timetable_process.php?action=delete" method="POST" class="position-absolute top-0 end-0 mt-2 me-2" onsubmit="return confirm('Remove this timetable slot?');">
                                            <?php echo csrf_field(); ?>
                                            <input type="hidden" name="slot_id" value="<?php echo (int)$slot['id']; ?>">
                                            <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">
                                            <button type="submit" class="btn btn-sm btn-outline-danger border-0 p-1 px-2" title="Remove Slot">
                                                <i class="fa-solid fa-xmark"></i>
                                            </button>
                                        </form>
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

<div class="modal fade" id="addScheduleModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="timetable_process.php?action=create" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="class_id" value="<?php echo $selected_class; ?>">

            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Allocate Timetable Slot</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Day of Week</label>
                    <select name="day_of_week" class="form-select" required>
                        <option value="">-- Choose Day --</option>
                        <?php foreach ($weekdays as $d): ?>
                            <option value="<?php echo e($d); ?>"><?php echo e($d); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Subject</label>
                    <select name="subject_id" class="form-select" required>
                        <option value="">-- Choose Subject --</option>
                        <?php foreach ($subjects as $sub): ?>
                            <option value="<?php echo (int)$sub['id']; ?>"><?php echo e($sub['subject_name'] . ' [' . $sub['subject_code'] . ']'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-bold text-muted">Instructor</label>
                    <select name="teacher_id" class="form-select" required>
                        <option value="">-- Select Teacher --</option>
                        <?php foreach ($teachers as $t): ?>
                            <option value="<?php echo (int)$t['id']; ?>"><?php echo e($t['name'] . ' [' . $t['employee_id'] . ']'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">Start Time</label>
                        <input type="time" name="start_time" class="form-control" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label small fw-bold text-muted">End Time</label>
                        <input type="time" name="end_time" class="form-control" required>
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4 fw-bold">Save Slot</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>