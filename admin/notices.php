<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

try {
    $notices = $db->query("SELECT n.*, u.username AS author_name
                           FROM notices n
                           LEFT JOIN users u ON n.created_by = u.id
                           ORDER BY n.is_published DESC, FIELD(n.priority, 'urgent', 'important', 'normal'), n.created_at DESC")->fetchAll();
} catch (PDOException $e) {
    error_log('Notices load error: ' . $e->getMessage());
    $notices = [];
    set_flash('danger', 'Unable to load notices.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Notices &amp; Announcements</h4>
        <p class="page-header-subtitle">Publish school-wide or role-targeted announcements to dashboards.</p>
    </div>
    <button class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#addNoticeModal">
        <i class="fa-solid fa-bullhorn me-2"></i>Publish Notice
    </button>
</div>

<?php render_flash(); ?>

<div class="card bg-white">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Announcement</th>
                        <th>Audience</th>
                        <th>Priority</th>
                        <th>Status</th>
                        <th>Posted</th>
                        <th class="text-end pe-4">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($notices)): ?>
                        <tr><td colspan="6" class="text-center py-5 text-muted"><i class="fa-solid fa-bullhorn fa-2x mb-2 opacity-25 d-block"></i>No announcements published yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($notices as $n): ?>
                            <?php
                                $prioBadge = match ($n['priority']) {
                                    'urgent'    => 'bg-danger-subtle text-danger border-danger-subtle',
                                    'important' => 'bg-warning-subtle text-warning border-warning-subtle',
                                    default     => 'bg-info-subtle text-info border-info-subtle',
                                };
                            ?>
                            <tr>
                                <td class="ps-4" style="max-width: 360px;">
                                    <div class="fw-bold text-dark"><?php echo e($n['title']); ?></div>
                                    <small class="text-muted"><?php echo e(mb_strimwidth($n['content'], 0, 95, '...')); ?></small>
                                </td>
                                <td><span class="badge bg-light text-dark border text-capitalize rounded-pill px-3 py-1"><?php echo e($n['target_role']); ?></span></td>
                                <td><span class="badge <?php echo $prioBadge; ?> border text-capitalize rounded-pill px-3 py-1"><?php echo e($n['priority']); ?></span></td>
                                <td>
                                    <?php if ((int)$n['is_published'] === 1): ?>
                                        <span class="badge bg-success-subtle text-success border border-success-subtle rounded-pill px-2 py-1">Published</span>
                                    <?php else: ?>
                                        <span class="badge bg-secondary-subtle text-secondary border rounded-pill px-2 py-1">Draft</span>
                                    <?php endif; ?>
                                </td>
                                <td class="text-muted small tabular-nums">
                                    <?php echo e(format_date_safe($n['created_at'])); ?>
                                    <div style="font-size: 0.72rem;">by <?php echo e($n['author_name'] ?: 'System'); ?></div>
                                </td>
                                <td class="text-end pe-4 text-nowrap">
                                    <button type="button" class="btn btn-sm btn-light border view-notice-btn"
                                            data-title="<?php echo e($n['title']); ?>"
                                            data-content="<?php echo e($n['content']); ?>"
                                            data-role="<?php echo e(ucfirst($n['target_role'])); ?>"
                                            data-priority="<?php echo e(ucfirst($n['priority'])); ?>"
                                            data-author="<?php echo e($n['author_name'] ?: 'System'); ?>"
                                            data-date="<?php echo e(format_date_safe($n['created_at'])); ?>"
                                            title="View Full Notice">
                                        <i class="fa-solid fa-eye text-info"></i>
                                    </button>
                                    <button type="button" class="btn btn-sm btn-light border ms-1 edit-notice-btn"
                                            data-id="<?php echo (int)$n['id']; ?>"
                                            data-title="<?php echo e($n['title']); ?>"
                                            data-content="<?php echo e($n['content']); ?>"
                                            data-role="<?php echo e($n['target_role']); ?>"
                                            data-priority="<?php echo e($n['priority']); ?>"
                                            data-published="<?php echo (int)$n['is_published']; ?>"
                                            title="Edit Notice">
                                        <i class="fa-solid fa-pen text-primary"></i>
                                    </button>
                                    <form action="notice_process.php?action=toggle" method="POST" class="d-inline">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="notice_id" value="<?php echo (int)$n['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-light border ms-1" title="Publish / Unpublish">
                                            <i class="fa-solid fa-eye<?php echo (int)$n['is_published'] === 1 ? '-slash text-warning' : ' text-success'; ?>"></i>
                                        </button>
                                    </form>
                                    <form action="notice_process.php?action=delete" method="POST" class="d-inline" onsubmit="return confirm('Delete this notice?');">
                                        <?php echo csrf_field(); ?>
                                        <input type="hidden" name="notice_id" value="<?php echo (int)$n['id']; ?>">
                                        <button type="submit" class="btn btn-sm btn-light border ms-1" title="Delete Notice">
                                            <i class="fa-solid fa-trash text-danger"></i>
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

<!-- Add Notice Modal -->
<div class="modal fade" id="addNoticeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="notice_process.php?action=create" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Publish Announcement</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Notice Title</label>
                    <input type="text" name="title" class="form-control" maxlength="150" placeholder="e.g. Winter Break Schedule" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Target Audience</label>
                        <select name="target_role" class="form-select">
                            <option value="all">All Users</option>
                            <option value="student">Students Only</option>
                            <option value="teacher">Teachers Only</option>
                            <option value="admin">Admins Only</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Priority Level</label>
                        <select name="priority" class="form-select">
                            <option value="normal">Normal</option>
                            <option value="important">Important</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Message Content</label>
                    <textarea name="content" class="form-control" rows="4" placeholder="Write the full announcement..." required></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_published" value="1" id="publishNowCheck" checked>
                    <label class="form-check-label small fw-medium" for="publishNowCheck">Publish immediately to dashboards</label>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Save Notice</button>
            </div>
        </form>
    </div>
</div>

<!-- View Notice Modal -->
<div class="modal fade" id="viewNoticeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <div class="modal-content border-0 shadow">
            <div class="modal-header bg-dark text-white">
                <h5 class="modal-title fw-bold" id="view_n_title">Announcement</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="d-flex flex-wrap gap-2 mb-3 small text-muted">
                    <span class="badge bg-light text-dark border" id="view_n_role"></span>
                    <span class="badge bg-primary-subtle text-primary border border-primary-subtle" id="view_n_priority"></span>
                    <span id="view_n_meta"></span>
                </div>
                <div id="view_n_content" class="text-secondary" style="white-space: pre-wrap;"></div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Close</button>
            </div>
        </div>
    </div>
</div>

<!-- Edit Notice Modal -->
<div class="modal fade" id="editNoticeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="notice_process.php?action=update" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="notice_id" id="edit_n_id">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title fw-bold">Edit Announcement</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3">
                    <label class="form-label fw-medium">Notice Title</label>
                    <input type="text" name="title" id="edit_n_title" class="form-control" maxlength="150" required>
                </div>
                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-medium">Target Audience</label>
                        <select name="target_role" id="edit_n_role" class="form-select">
                            <option value="all">All Users</option>
                            <option value="student">Students Only</option>
                            <option value="teacher">Teachers Only</option>
                            <option value="admin">Admins Only</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-medium">Priority Level</label>
                        <select name="priority" id="edit_n_priority" class="form-select">
                            <option value="normal">Normal</option>
                            <option value="important">Important</option>
                            <option value="urgent">Urgent</option>
                        </select>
                    </div>
                </div>
                <div class="mb-3">
                    <label class="form-label fw-medium">Message Content</label>
                    <textarea name="content" id="edit_n_content" class="form-control" rows="4" required></textarea>
                </div>
                <div class="form-check">
                    <input class="form-check-input" type="checkbox" name="is_published" value="1" id="edit_n_published">
                    <label class="form-check-label small fw-medium" for="edit_n_published">Published</label>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-primary px-4">Update Notice</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    document.querySelectorAll('.view-notice-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('view_n_title').innerText = this.dataset.title;
            document.getElementById('view_n_role').innerText = 'Audience: ' + this.dataset.role;
            document.getElementById('view_n_priority').innerText = 'Priority: ' + this.dataset.priority;
            document.getElementById('view_n_meta').innerText = 'Posted ' + this.dataset.date + ' by ' + this.dataset.author;
            document.getElementById('view_n_content').innerText = this.dataset.content;
            new bootstrap.Modal(document.getElementById('viewNoticeModal')).show();
        });
    });

    document.querySelectorAll('.edit-notice-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            document.getElementById('edit_n_id').value = this.dataset.id;
            document.getElementById('edit_n_title').value = this.dataset.title;
            document.getElementById('edit_n_content').value = this.dataset.content;
            document.getElementById('edit_n_role').value = this.dataset.role;
            document.getElementById('edit_n_priority').value = this.dataset.priority;
            document.getElementById('edit_n_published').checked = (this.dataset.published === '1');
            new bootstrap.Modal(document.getElementById('editNoticeModal')).show();
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>
