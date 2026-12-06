<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

try {
    $books = $db->query('SELECT * FROM library_books ORDER BY id DESC')->fetchAll();

    $issueQuery = "SELECT bi.*, b.title, b.author, s.name AS student_name, s.admission_no, u.username
                   FROM book_issues bi
                   LEFT JOIN library_books b ON bi.book_id = b.id
                   LEFT JOIN students s ON bi.student_id = s.id
                   LEFT JOIN users u ON bi.user_id = u.id
                   ORDER BY FIELD(bi.status, 'Issued', 'Overdue', 'Returned'), bi.id DESC";
    $issuedBooks = $db->query($issueQuery)->fetchAll();

    $students = $db->query('SELECT id, name, admission_no FROM students ORDER BY name ASC')->fetchAll();
} catch (PDOException $e) {
    error_log('Library load error: ' . $e->getMessage());
    $books = $issuedBooks = $students = [];
    set_flash('danger', 'Unable to load library catalog.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Library Vault Management</h4>
        <p class="page-header-subtitle">Manage book catalog inventory, ISBN records, and student circulation loans.</p>
    </div>
    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-outline-primary" data-bs-toggle="modal" data-bs-target="#addBookModal">
            <i class="fa-solid fa-book-medical me-2"></i>Add New Book
        </button>
        <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#issueBookModal">
            <i class="fa-solid fa-hand-holding-hand me-2"></i>Issue Book
        </button>
    </div>
</div>

<?php render_flash(); ?>

<ul class="nav nav-pills mb-4" id="libraryTabs" role="tablist">
    <li class="nav-item" role="presentation">
        <button class="nav-link active" id="catalog-tab" data-bs-toggle="tab" data-bs-target="#catalog-pane" type="button" role="tab">
            <i class="fa-solid fa-book me-2"></i>Book Catalog (<?php echo count($books); ?>)
        </button>
    </li>
    <li class="nav-item" role="presentation">
        <button class="nav-link" id="issues-tab" data-bs-toggle="tab" data-bs-target="#issues-pane" type="button" role="tab">
            <i class="fa-solid fa-list-check me-2"></i>Issued Logs (<?php echo count($issuedBooks); ?>)
        </button>
    </li>
</ul>

<div class="tab-content" id="libraryTabsContent">
    <div class="tab-pane fade show active" id="catalog-pane" role="tabpanel">
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Title</th>
                                <th>Author</th>
                                <th>ISBN</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($books)): ?>
                                <tr><td colspan="5" class="text-center py-5 text-muted"><i class="fa-solid fa-book fa-2x mb-2 opacity-25 d-block"></i>No books currently in catalog.</td></tr>
                            <?php else: ?>
                                <?php foreach ($books as $book): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold"><?php echo e($book['title']); ?></td>
                                        <td class="text-muted"><?php echo e($book['author']); ?></td>
                                        <td><code class="text-primary bg-primary-subtle px-2 py-1 rounded"><?php echo e($book['isbn'] ?: 'N/A'); ?></code></td>
                                        <td>
                                            <?php if ($book['status'] === 'Available'): ?>
                                                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">Available</span>
                                            <?php elseif ($book['status'] === 'Issued'): ?>
                                                <span class="badge bg-warning-subtle text-warning border border-warning-subtle px-3 py-1 rounded-pill">Issued</span>
                                            <?php else: ?>
                                                <span class="badge bg-danger-subtle text-danger border border-danger-subtle px-3 py-1 rounded-pill"><?php echo e($book['status']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <form action="library_process.php?action=delete_book" method="POST" class="d-inline" onsubmit="return confirm('Remove this book record from the system catalog?');">
                                                <?php echo csrf_field(); ?>
                                                <input type="hidden" name="book_id" value="<?php echo (int)$book['id']; ?>">
                                                <button type="submit" class="btn btn-sm btn-light border text-danger" title="Delete Book">
                                                    <i class="fa-solid fa-trash"></i>
                                                </button>
                                            </form>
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

    <div class="tab-pane fade" id="issues-pane" role="tabpanel">
        <div class="card">
            <div class="card-body p-0">
                <div class="table-responsive">
                    <table class="table table-hover align-middle mb-0">
                        <thead>
                            <tr>
                                <th class="ps-4">Book Title</th>
                                <th>Student</th>
                                <th>Issue Date</th>
                                <th>Return Date</th>
                                <th>Status</th>
                                <th class="text-end pe-4">Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if (empty($issuedBooks)): ?>
                                <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fa-solid fa-list-check fa-2x mb-2 opacity-25 d-block"></i>No circulation records logged.</td></tr>
                            <?php else: ?>
                                <?php foreach ($issuedBooks as $issue): ?>
                                    <tr>
                                        <td class="ps-4 fw-semibold"><?php echo e($issue['title'] ?? 'Unknown Book'); ?></td>
                                        <td>
                                            <div><?php echo e($issue['student_name'] ?? 'N/A'); ?></div>
                                            <?php if (!empty($issue['admission_no'])): ?>
                                                <small class="text-muted font-monospace"><?php echo e($issue['admission_no']); ?></small>
                                            <?php endif; ?>
                                        </td>
                                        <td class="tabular-nums text-muted"><?php echo e($issue['issue_date']); ?></td>
                                        <td class="tabular-nums text-muted"><?php echo e($issue['return_date'] ?: 'Pending'); ?></td>
                                        <td>
                                            <?php if ($issue['status'] === 'Returned'): ?>
                                                <span class="badge bg-secondary-subtle text-secondary border px-3 py-1 rounded-pill">Returned</span>
                                            <?php else: ?>
                                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle px-3 py-1 rounded-pill"><?php echo e($issue['status']); ?></span>
                                            <?php endif; ?>
                                        </td>
                                        <td class="text-end pe-4">
                                            <?php if ($issue['status'] !== 'Returned'): ?>
                                                <form action="library_process.php?action=return_book" method="POST" class="d-inline">
                                                    <?php echo csrf_field(); ?>
                                                    <input type="hidden" name="issue_id" value="<?php echo (int)$issue['id']; ?>">
                                                    <input type="hidden" name="book_id" value="<?php echo (int)$issue['book_id']; ?>">
                                                    <button type="submit" class="btn btn-sm btn-outline-success">
                                                        <i class="fa-solid fa-check me-1"></i>Mark Returned
                                                    </button>
                                                </form>
                                            <?php else: ?>
                                                <span class="text-muted small"><i class="fa-solid fa-circle-check text-success me-1"></i>Complete</span>
                                            <?php endif; ?>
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
</div>

<!-- Modal: Add Book -->
<div class="modal fade" id="addBookModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="library_process.php?action=add_book" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold">Add Book to Vault</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Book Title</label>
                    <input type="text" name="title" class="form-control" placeholder="Full title" required>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Author</label>
                    <input type="text" name="author" class="form-control" placeholder="Author name" required>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">ISBN Number (Optional)</label>
                    <input type="text" name="isbn" class="form-control" placeholder="e.g. 978-0132350884">
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Add Book</button>
            </div>
        </form>
    </div>
</div>

<!-- Modal: Issue Book -->
<div class="modal fade" id="issueBookModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="library_process.php?action=issue_book" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Issue Book to Student</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Select Available Book</label>
                    <select name="book_id" class="form-select" required>
                        <option value="">Choose Book</option>
                        <?php foreach ($books as $b): ?>
                            <?php if ($b['status'] === 'Available'): ?>
                                <option value="<?php echo (int)$b['id']; ?>"><?php echo e($b['title'] . ' (by ' . $b['author'] . ')'); ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Select Student</label>
                    <select name="student_id" class="form-select" required>
                        <option value="">Choose Student</option>
                        <?php foreach ($students as $st): ?>
                            <option value="<?php echo (int)$st['id']; ?>"><?php echo e($st['name'] . ' (' . $st['admission_no'] . ')'); ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="mb-1">
                    <label class="form-label fw-medium">Issue Date</label>
                    <input type="date" name="issue_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Confirm Issue</button>
            </div>
        </form>
    </div>
</div>

<?php include '../includes/footer.php'; ?>