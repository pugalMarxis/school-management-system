<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('student', $db);

$currency = get_setting($db, 'currency_symbol', '$');
$student  = get_student_by_user($db, (int)$_SESSION['user_id']);
$invoices = [];
$payments = [];
$totalInvoiced = $totalPaid = 0.0;

if ($student) {
    $sid = (int)$student['id'];
    try {
        $invStmt = $db->prepare("SELECT f.*, COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.fee_id = f.id), 0) AS paid_amount
                                 FROM fees f WHERE f.student_id = :sid ORDER BY f.due_date DESC");
        $invStmt->execute([':sid' => $sid]);
        $invoices = $invStmt->fetchAll();

        foreach ($invoices as $inv) {
            $totalInvoiced += (float)$inv['amount'];
            $totalPaid     += (float)$inv['paid_amount'];
        }

        $payStmt = $db->prepare("SELECT p.*, f.fee_type
                                 FROM payments p
                                 JOIN fees f ON p.fee_id = f.id
                                 WHERE p.student_id = :sid
                                 ORDER BY p.payment_date DESC, p.id DESC");
        $payStmt->execute([':sid' => $sid]);
        $payments = $payStmt->fetchAll();
    } catch (PDOException $e) {
        error_log('Student fees error: ' . $e->getMessage());
    }
}

$balance = max(0.0, $totalInvoiced - $totalPaid);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">My Fees &amp; Payment History</h4>
        <p class="page-header-subtitle">Track fee invoices, remaining balances, and download official receipts.</p>
    </div>
</div>

<?php render_flash(); ?>

<?php if (!$student): ?>
    <div class="alert alert-warning">Your account is not yet linked to a student profile.</div>
<?php else: ?>
    <div class="row g-4 mb-4">
        <div class="col-12 col-md-4">
            <div class="card kpi-card p-3 h-100">
                <div class="kpi-label mb-1">Total Billed</div>
                <div class="fs-3 fw-bold tabular-nums"><?php echo e($currency) . number_format($totalInvoiced, 2); ?></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card kpi-card p-3 h-100">
                <div class="kpi-label mb-1">Total Paid</div>
                <div class="fs-3 fw-bold text-success tabular-nums"><?php echo e($currency) . number_format($totalPaid, 2); ?></div>
            </div>
        </div>
        <div class="col-12 col-md-4">
            <div class="card kpi-card p-3 h-100">
                <div class="kpi-label mb-1">Outstanding Balance</div>
                <div class="fs-3 fw-bold <?php echo $balance > 0 ? 'text-danger' : 'text-success'; ?> tabular-nums"><?php echo e($currency) . number_format($balance, 2); ?></div>
            </div>
        </div>
    </div>

    <div class="card bg-white mb-4">
        <div class="card-header p-4"><h6 class="m-0 fw-bold">Fee Invoices</h6></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-4">Fee Type</th><th>Due Date</th><th>Invoiced</th><th>Paid</th><th>Balance</th><th class="pe-4">Status</th></tr></thead>
                <tbody>
                    <?php if (empty($invoices)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No fee invoices assigned.</td></tr>
                    <?php else: ?>
                        <?php foreach ($invoices as $inv):
                            $bal = max(0.0, (float)$inv['amount'] - (float)$inv['paid_amount']);
                            $badge = match ($inv['status']) {
                                'Paid'    => 'bg-success-subtle text-success border-success-subtle',
                                'Partial' => 'bg-warning-subtle text-warning border-warning-subtle',
                                default   => 'bg-danger-subtle text-danger border-danger-subtle',
                            };
                        ?>
                            <tr>
                                <td class="ps-4 fw-semibold"><?php echo e($inv['fee_type']); ?></td>
                                <td class="text-muted small tabular-nums"><?php echo date('M d, Y', strtotime($inv['due_date'])); ?></td>
                                <td class="tabular-nums"><?php echo e($currency) . number_format((float)$inv['amount'], 2); ?></td>
                                <td class="text-success tabular-nums"><?php echo e($currency) . number_format((float)$inv['paid_amount'], 2); ?></td>
                                <td class="fw-bold <?php echo $bal > 0 ? 'text-danger' : 'text-success'; ?> tabular-nums"><?php echo e($currency) . number_format($bal, 2); ?></td>
                                <td class="pe-4"><span class="badge <?php echo $badge; ?> border rounded-pill px-3 py-1"><?php echo e($inv['status']); ?></span></td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

    <div class="card bg-white">
        <div class="card-header p-4"><h6 class="m-0 fw-bold">Payment Receipts</h6></div>
        <div class="card-body p-0 table-responsive">
            <table class="table table-hover align-middle mb-0">
                <thead><tr><th class="ps-4">Receipt No</th><th>Fee Type</th><th>Method</th><th>Date</th><th>Amount Paid</th><th class="text-end pe-4">Print</th></tr></thead>
                <tbody>
                    <?php if (empty($payments)): ?>
                        <tr><td colspan="6" class="text-center py-4 text-muted">No payments recorded yet.</td></tr>
                    <?php else: ?>
                        <?php foreach ($payments as $p): ?>
                            <tr>
                                <td class="ps-4 font-monospace small fw-bold text-primary">REC-TXN-<?php echo str_pad((string)$p['id'], 5, '0', STR_PAD_LEFT); ?></td>
                                <td class="fw-semibold"><?php echo e($p['fee_type']); ?></td>
                                <td class="text-muted small"><?php echo e($p['payment_method'] ?: 'Cash'); ?></td>
                                <td class="text-muted small tabular-nums"><?php echo date('M d, Y', strtotime($p['payment_date'])); ?></td>
                                <td class="fw-bold text-success tabular-nums"><?php echo e($currency) . number_format((float)$p['amount_paid'], 2); ?></td>
                                <td class="text-end pe-4">
                                    <a href="../admin/fee_receipt.php?payment_id=<?php echo (int)$p['id']; ?>" target="_blank" class="btn btn-sm btn-light border">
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
<?php endif; ?>

<?php include '../includes/footer.php'; ?>
