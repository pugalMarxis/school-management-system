<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('student', $db);

$notices = [];
try {
    $notices = get_notices_for_role($db, 'student', 30);
} catch (PDOException $e) {
    error_log('Student notices error: ' . $e->getMessage());
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">School Notices &amp; Announcements</h4>
        <p class="page-header-subtitle">Important updates and announcements for students.</p>
    </div>
</div>

<?php render_flash(); ?>

<?php if (empty($notices)): ?>
    <div class="card bg-white p-5 text-center text-muted">
        <i class="fa-solid fa-bullhorn fa-2x mb-2 opacity-25"></i>
        <div>No announcements posted right now.</div>
    </div>
<?php else: ?>
    <div class="d-flex flex-column gap-3">
        <?php foreach ($notices as $n): ?>
            <?php
                $prioBadge = match ($n['priority']) {
                    'urgent'    => 'bg-danger-subtle text-danger border-danger-subtle',
                    'important' => 'bg-warning-subtle text-warning border-warning-subtle',
                    default     => 'bg-primary-subtle text-primary border-primary-subtle',
                };
            ?>
            <div class="card bg-white p-4">
                <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-2">
                    <h5 class="fw-bold m-0 text-dark"><?php echo e($n['title']); ?></h5>
                    <div class="d-flex align-items-center gap-2">
                        <span class="badge <?php echo $prioBadge; ?> border text-capitalize rounded-pill px-3 py-1"><?php echo e($n['priority']); ?></span>
                        <span class="text-muted small tabular-nums"><?php echo date('M d, Y', strtotime($n['created_at'])); ?></span>
                    </div>
                </div>
                <p class="text-secondary mb-2"><?php echo nl2br(e($n['content'])); ?></p>
                <small class="text-muted">Posted by <?php echo e($n['author_name'] ?: 'Administration'); ?></small>
            </div>
        <?php endforeach; ?>
    </div>
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
