<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('student', $db);

$student = get_student_by_user($db, (int)$_SESSION['user_id']);
$loans   = [];

if ($student) {
    try {
        $stmt = $db->prepare("SELECT bi.*, b.title, b.author, b.isbn
                              FROM book_issues bi
                              JOIN library_books b ON bi.book_id = b.id
                              WHERE bi.student_id = :sid
                              ORDER BY FIELD(bi.status, 'Overdue', 'Issued', 'Returned'), bi.issue_date DESC");
        $stmt->execute([':sid' => (int)$student['id']]);
        $loans = $stmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Student library error: ' . $e->getMessage());
    }
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Library Loans</h4>
        <p class="page-header-subtitle">Borrowed books, issue dates, and return history.</p>
    </div>
</div>

<?php render_flash(); ?>

<?php if (!$student): ?>
    <div class="alert alert-warning">Your account is not yet linked to a student profile.</div>
<?php else: ?>
    <div class="card bg-white">
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-4">Book Title</th><th>Author</th><th>ISBN</th><th>Issue Date</th><th>Return Date</th><th class="pe-4">Status</th></tr></thead>
                <tbody>
                    <?php if (empty($loans)): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted">You have not borrowed any library books.</td></tr>
                    <?php else: ?>
                        <?php foreach ($loans as $l): ?>
                            <tr>
                                <td class="ps-4 fw-semibold"><?php echo e($l['title']); ?></td>
                                <td class="text-muted"><?php echo e($l['author']); ?></td>
                                <td><code class="text-primary bg-primary-subtle px-2 py-1 rounded"><?php echo e($l['isbn'] ?: 'N/A'); ?></code></td>
                                <td class="tabular-nums text-muted"><?php echo e($l['issue_date']); ?></td>
                                <td class="tabular-nums text-muted"><?php echo e($l['return_date'] ?: 'Pending'); ?></td>
                                <td class="pe-4">
                                    <?php if ($l['status'] === 'Returned'): ?>
                                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-3 py-1">Returned</span>
                                    <?php else: ?>
                                        <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-1"><?php echo e($l['status']); ?></span>
                                    <?php endif; ?>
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
