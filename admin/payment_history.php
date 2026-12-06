<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

$currency = get_setting($db, 'currency_symbol', '$');

try {
    $query = "SELECT p.id AS payment_id, p.amount_paid, p.payment_date, p.payment_method, p.reference_no, p.status,
                     s.name AS student_name, s.admission_no, f.fee_type, f.amount AS total_invoice_amount, f.status AS fee_status
              FROM payments p
              JOIN fees f ON p.fee_id = f.id
              JOIN students s ON p.student_id = s.id
              ORDER BY p.payment_date DESC, p.id DESC";
    $ledger = $db->query($query)->fetchAll();
} catch (PDOException $e) {
    error_log('Payment history query error: ' . $e->getMessage());
    $ledger = [];
    set_flash('danger', 'Unable to load payment transactions.');
}

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Transaction Ledger &amp; Receipts</h4>
        <p class="page-header-subtitle">Chronological archive of student fee payments and printable receipts.</p>
    </div>
    <a href="fees.php" class="btn btn-primary">
        <i class="fa-solid fa-cash-register me-2"></i>Back to Fee Register
    </a>
</div>

<?php render_flash(); ?>

<div class="card text-dark bg-white">
    <div class="card-body p-0">
        <div class="table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead>
                    <tr>
                        <th class="ps-4">Receipt No</th>
                        <th>Student</th>
                        <th>Fee Category</th>
                        <th>Method</th>
                        <th>Paid Amount</th>
                        <th>Payment Date</th>
                        <th>Status</th>
                        <th class="text-end pe-4">Receipt</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($ledger)): ?>
                        <tr><td colspan="8" class="text-center py-5 text-muted"><i class="fa-solid fa-receipt fa-2x mb-2 opacity-25 d-block"></i>No accounting transactions logged yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($ledger as $row): ?>
                            <tr>
                                <td class="ps-4 font-monospace small fw-semibold text-primary">REC-TXN-<?php echo str_pad((string)$row['payment_id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td>
                                    <div class="fw-bold text-dark mb-0"><?php echo e($row['student_name']); ?></div>
                                    <small class="text-muted text-uppercase font-monospace"><?php echo e($row['admission_no']); ?></small>
                                </td>
                                <td><?php echo e($row['fee_type']); ?></td>
                                <td class="text-muted small">
                                    <?php echo e($row['payment_method'] ?: 'Cash'); ?>
                                    <?php if (!empty($row['reference_no'])): ?>
                                        <div class="font-monospace" style="font-size: 0.72rem;"><?php echo e($row['reference_no']); ?></div>
                                    <?php endif; ?>
                                </td>
                                <td class="fw-bold text-success tabular-nums"><?php echo e($currency) . number_format((float)$row['amount_paid'], 2); ?></td>
                                <td class="text-muted small tabular-nums"><i class="fa-regular fa-calendar me-2"></i><?php echo date('M d, Y', strtotime($row['payment_date'])); ?></td>
                                <td>
                                    <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-1 rounded-pill">
                                        <i class="fa-solid fa-circle-check me-1"></i><?php echo e($row['status']); ?>
                                    </span>
                                </td>
                                <td class="text-end pe-4">
                                    <a href="fee_receipt.php?payment_id=<?php echo (int)$row['payment_id']; ?>" target="_blank" class="btn btn-sm btn-light border">
                                        <i class="fa-solid fa-print me-1"></i>Receipt
                                    </a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>