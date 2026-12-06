<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('student', $db);

$student = get_student_by_user($db, (int)$_SESSION['user_id']);

if ($_SERVER['REQUEST_METHOD'] === 'POST' && $student) {
    verify_csrf_or_redirect('assignments.php');
    $assignment_id   = (int)($_POST['assignment_id'] ?? 0);
    $submission_text = trim((string)($_POST['submission_text'] ?? ''));

    if ($assignment_id <= 0 || $submission_text === '') {
        set_flash('danger', 'Please write your submission response before submitting.');
        header('Location: assignments.php');
        exit();
    }

    try {
        // Verify assignment belongs to this student's class and is Active
        $chk = $db->prepare("SELECT id FROM assignments WHERE id = :aid AND class_id = :cid AND status = 'Active' LIMIT 1");
        $chk->execute([':aid' => $assignment_id, ':cid' => (int)$student['class_id']]);
        if (!$chk->fetch()) {
            set_flash('danger', 'That assignment is unavailable or closed.');
            header('Location: assignments.php');
            exit();
        }

        $up = $db->prepare("INSERT INTO assignment_submissions (assignment_id, student_id, submission_text, status)
                            VALUES (:aid, :sid, :txt, 'Submitted')
                            ON DUPLICATE KEY UPDATE submission_text = VALUES(submission_text), submitted_at = CURRENT_TIMESTAMP()");
        $up->execute([
            ':aid' => $assignment_id,
            ':sid' => (int)$student['id'],
            ':txt' => $submission_text,
        ]);
        set_flash('success', 'Assignment submitted successfully.');
    } catch (PDOException $e) {
        error_log('Student assignment submit error: ' . $e->getMessage());
        set_flash('danger', 'Failed to submit assignment.');
    }
    header('Location: assignments.php');
    exit();
}

$assignments = [];
if ($student && !empty($student['class_id'])) {
    try {
        $stmt = $db->prepare("SELECT a.*, s.subject_code, s.subject_name, t.name AS teacher_name,
                                     sub.submission_text, sub.submitted_at, sub.marks, sub.feedback, sub.status AS sub_status
                              FROM assignments a
                              JOIN subjects s ON a.subject_id = s.id
                              LEFT JOIN teachers t ON a.teacher_id = t.id
                              LEFT JOIN assignment_submissions sub ON sub.assignment_id = a.id AND sub.student_id = :sid
                              WHERE a.class_id = :cid
                              ORDER BY FIELD(a.status, 'Active', 'Closed'), a.due_date ASC");
        $stmt->execute([':sid' => (int)$student['id'], ':cid' => (int)$student['class_id']]);
        $assignments = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Student assignments load error: ' . $e->getMessage());
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Assignments</h4>
        <p class="page-header-subtitle">View coursework assigned to your class, submit responses, and check grades.</p>
    </div>
</div>

<?php render_flash(); ?>

<?php if (!$student): ?>
    <div class="alert alert-warning">Your account is not yet linked to a student profile.</div>
<?php elseif (empty($assignments)): ?>
    <div class="card bg-white p-5 text-center text-muted">
        <i class="fa-solid fa-list-check fa-2x mb-2 opacity-25"></i>
        <div>No assignments posted for your class yet.</div>
    </div>
<?php else: ?>
    <div class="row g-4">
        <?php foreach ($assignments as $a): ?>
            <div class="col-12 col-lg-6">
                <div class="card bg-white h-100">
                    <div class="card-header p-4 d-flex justify-content-between align-items-start">
                        <div>
                            <span class="badge bg-primary-subtle text-primary font-monospace mb-1"><?php echo e($a['subject_code'] . ' - ' . $a['subject_name']); ?></span>
                            <h6 class="fw-bold m-0 text-dark"><?php echo e($a['title']); ?></h6>
                            <small class="text-muted">Instructor: <?php echo e($a['teacher_name'] ?: 'Faculty'); ?> &bull; Due: <?php echo date('M d, Y', strtotime($a['due_date'])); ?></small>
                        </div>
                        <span class="badge <?php echo $a['status'] === 'Active' ? 'bg-success-subtle text-success border-success-subtle' : 'bg-secondary-subtle text-secondary'; ?> border rounded-pill px-2 py-1">
                            <?php echo e($a['status']); ?>
                        </span>
                    </div>
                    <div class="card-body p-4">
                        <?php if (!empty($a['description'])): ?>
                            <p class="small text-secondary mb-3"><?php echo nl2br(e($a['description'])); ?></p>
                        <?php endif; ?>

                        <?php if ($a['sub_status'] === 'Graded'): ?>
                            <div class="p-3 rounded-4 bg-success-subtle border border-success-subtle mb-2">
                                <div class="fw-bold text-success">Graded: <?php echo number_format((float)$a['marks'], 1); ?> / 100</div>
                                <?php if (!empty($a['feedback'])): ?>
                                    <div class="small text-dark mt-1">Feedback: <?php echo e($a['feedback']); ?></div>
                                <?php endif; ?>
                            </div>
                        <?php elseif ($a['sub_status'] === 'Submitted'): ?>
                            <div class="p-2 px-3 rounded-3 bg-info-subtle text-info small fw-semibold mb-3">
                                <i class="fa-solid fa-circle-check me-1"></i>Submitted on <?php echo date('M d, Y h:i A', strtotime($a['submitted_at'])); ?>
                            </div>
                        <?php endif; ?>

                        <?php if ($a['status'] === 'Active' && $a['sub_status'] !== 'Graded'): ?>
                            <form method="POST">
                                <?php echo csrf_field(); ?>
                                <input type="hidden" name="assignment_id" value="<?php echo (int)$a['id']; ?>">
                                <div class="mb-2">
                                    <label class="form-label small fw-semibold"><?php echo $a['sub_status'] ? 'Update Your Submission' : 'Your Submission'; ?></label>
                                    <textarea name="submission_text" class="form-control form-control-sm" rows="3" placeholder="Enter your answer or submission link..." required><?php echo e($a['submission_text'] ?? ''); ?></textarea>
                                </div>
                                <button type="submit" class="btn btn-sm btn-primary">
                                    <i class="fa-solid fa-paper-plane me-1"></i><?php echo $a['sub_status'] ? 'Update Submission' : 'Submit Work'; ?>
                                </button>
                            </form>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
