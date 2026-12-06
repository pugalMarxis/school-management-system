<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('student', $db);

$student = get_student_by_user($db, (int)$_SESSION['user_id']);
$results = [];
$totalMarks = 0.0;
$totalMax   = 0.0;

if ($student) {
    try {
        $stmt = $db->prepare("SELECT r.*, e.exam_name, e.term, e.date, sub.subject_name, sub.subject_code
                              FROM results r
                              JOIN exams e ON r.exam_id = e.id
                              JOIN subjects sub ON r.subject_id = sub.id
                              WHERE r.student_id = :sid
                              ORDER BY e.date DESC, sub.subject_code ASC");
        $stmt->execute([':sid' => (int)$student['id']]);
        $results = $stmt->fetchAll();

        foreach ($results as $r) {
            $totalMarks += (float)$r['marks_obtained'];
            $totalMax   += (float)$r['max_marks'];
        }
    } catch (PDOException $e) {
        error_log('Student results error: ' . $e->getMessage());
    }
}

$overall = $totalMax > 0 ? calculate_grade($totalMarks, $totalMax) : null;

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Examination Results</h4>
        <p class="page-header-subtitle">Official subject scores, percentages, and calculated grades.</p>
    </div>
    <?php if ($overall): ?>
        <div class="badge bg-<?php echo e($overall['badge']); ?>-subtle text-<?php echo e($overall['badge']); ?> border border-<?php echo e($overall['badge']); ?>-subtle px-4 py-2 rounded-pill fs-6">
            Overall: <?php echo number_format($overall['percentage'], 1); ?>% (<?php echo e($overall['letter']); ?>)
        </div>
    <?php endif; ?>
</div>

<?php render_flash(); ?>

<?php if (!$student): ?>
    <div class="alert alert-warning">Your account is not yet linked to a student profile.</div>
<?php else: ?>
    <div class="card bg-white">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Exam &amp; Term</th>
                        <th>Subject</th>
                        <th>Exam Date</th>
                        <th class="text-end">Marks</th>
                        <th class="text-end">Percentage</th>
                        <th class="text-end pe-4">Grade</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($results)): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">No examination results recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($results as $r):
                            $g = calculate_grade((float)$r['marks_obtained'], (float)$r['max_marks']);
                        ?>
                            <tr>
                                <td class="ps-4">
                                    <div class="fw-bold text-dark"><?php echo e($r['exam_name']); ?></div>
                                    <small class="text-muted"><?php echo e($r['term'] ?: 'General'); ?></small>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary font-monospace me-1"><?php echo e($r['subject_code']); ?></span>
                                    <?php echo e($r['subject_name']); ?>
                                </td>
                                <td class="text-muted small tabular-nums"><?php echo date('M d, Y', strtotime($r['date'])); ?></td>
                                <td class="text-end fw-bold tabular-nums"><?php echo number_format((float)$r['marks_obtained'], 1); ?> / <?php echo number_format((float)$r['max_marks'], 0); ?></td>
                                <td class="text-end tabular-nums"><?php echo number_format($g['percentage'], 1); ?>%</td>
                                <td class="text-end pe-4">
                                    <span class="badge bg-<?php echo e($g['badge']); ?>-subtle text-<?php echo e($g['badge']); ?> border border-<?php echo e($g['badge']); ?>-subtle rounded-pill px-3 py-1">
                                        <?php echo e($g['letter'] . ' - ' . $g['label']); ?>
                                    </span>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
