<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

$currency = get_setting($db, 'currency_symbol', '$');

try {
    $feesList = $db->query("SELECT f.*, s.name AS student_name, s.admission_no, c.class_name, c.section,
                                   COALESCE((SELECT SUM(p.amount_paid) FROM payments p WHERE p.fee_id = f.id), 0) AS total_paid
                            FROM fees f
                            JOIN students s ON f.student_id = s.id
                            LEFT JOIN classes c ON s.class_id = c.id
                            ORDER BY FIELD(f.status, 'Pending', 'Partial', 'Paid'), f.due_date ASC, f.id DESC")->fetchAll();

    $studentsList = $db->query("SELECT s.id, s.admission_no, s.name, c.class_name, c.section
                                FROM students s
                                LEFT JOIN classes c ON s.class_id = c.id
                                ORDER BY s.name ASC")->fetchAll();

    $classesList  = $db->query("SELECT id, class_name, section FROM classes ORDER BY class_name ASC, section ASC")->fetchAll();
} catch (PDOException $e) {
    error_log('Fees page load error: ' . $e->getMessage());
    $feesList = $studentsList = $classesList = [];
    set_flash('danger', 'Unable to load financial records.');
}

$sumInvoiced = 0.0;
$sumCollected = 0.0;
$pendingCount = 0;
foreach ($feesList as $row) {
    $sumInvoiced += (float)$row['amount'];
    $sumCollected += (float)$row['total_paid'];
    if ($row['status'] !== 'Paid') {
        $pendingCount++;
    }
}
$sumOutstanding = max(0.0, $sumInvoiced - $sumCollected);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">Institutional Billing &amp; Fee Register</h4>
        <p class="page-header-subtitle">Create student fee invoices, track balances, and record verified payments.</p>
    </div>
    <a href="payment_history.php" class="btn btn-outline-primary">
        <i class="fa-solid fa-receipt me-2"></i>View Transaction History
    </a>
</div>

<?php render_flash(); ?>

<div class="row g-4 mb-4">
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="kpi-label mb-1">Total Invoiced</div>
            <div class="fs-4 fw-bold tabular-nums"><?php echo e($currency) . number_format($sumInvoiced, 2); ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="kpi-label mb-1">Total Collected</div>
            <div class="fs-4 fw-bold tabular-nums text-success"><?php echo e($currency) . number_format($sumCollected, 2); ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="kpi-label mb-1">Outstanding Balance</div>
            <div class="fs-4 fw-bold tabular-nums text-danger"><?php echo e($currency) . number_format($sumOutstanding, 2); ?></div>
        </div>
    </div>
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100">
            <div class="kpi-label mb-1">Open Invoices</div>
            <div class="fs-4 fw-bold tabular-nums text-warning"><?php echo $pendingCount; ?></div>
        </div>
    </div>
</div>

<div class="row g-4">
    <div class="col-12 col-lg-4">
        <div class="card bg-white h-100">
            <div class="card-header p-4">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-file-invoice-dollar text-primary me-2"></i>Assign Fee Invoice</h6>
            </div>
            <div class="card-body p-4">
                <form action="fee_process.php?action=create_fee" method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="mb-3">
                        <label class="form-label">Assign To</label>
                        <select name="target_scope" id="targetScopeSelect" class="form-select" required>
                            <option value="single">Individual Student</option>
                            <option value="class">Entire Class</option>
                            <option value="all">All Enrolled Students</option>
                        </select>
                    </div>
                    <div class="mb-3" id="singleStudentGroup">
                        <label class="form-label">Select Student</label>
                        <select name="student_id" id="feeStudentSelect" class="form-select">
                            <option value="">-- Choose Student --</option>
                            <?php foreach ($studentsList as $stu): ?>
                                <option value="<?php echo (int)$stu['id']; ?>">
                                    <?php echo e($stu['name'] . ' (' . $stu['admission_no'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3 d-none" id="classGroup">
                        <label class="form-label">Select Class</label>
                        <select name="class_id" id="feeClassSelect" class="form-select">
                            <option value="">-- Choose Class --</option>
                            <?php foreach ($classesList as $c): ?>
                                <option value="<?php echo (int)$c['id']; ?>">
                                    <?php echo e($c['class_name'] . ' (' . $c['section'] . ')'); ?>
                                </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Fee Description</label>
                        <input type="text" name="fee_type" class="form-control" placeholder="e.g. Term 2 Tuition Fee" required>
                    </div>
                    <div class="mb-3">
                        <label class="form-label">Amount (<?php echo e($currency); ?>)</label>
                        <input type="number" step="0.01" min="0.01" name="amount" class="form-control tabular-nums" placeholder="0.00" required>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Due Date</label>
                        <input type="date" name="due_date" class="form-control" value="<?php echo date('Y-m-d', strtotime('+30 days')); ?>" required>
                    </div>
                    <button type="submit" class="btn btn-primary w-100 py-2">Generate Fee Invoice(s)</button>
                </form>
            </div>
        </div>
    </div>

    <div class="col-12 col-lg-8">
        <div class="card bg-white h-100">
            <div class="card-header p-4 d-flex flex-wrap gap-2 justify-content-between align-items-center">
                <h6 class="m-0 fw-bold text-dark"><i class="fa-solid fa-list-check text-primary me-2"></i>Student Fee Invoices (<?php echo count($feesList); ?>)</h6>
                <div class="d-flex gap-2">
                    <input type="text" id="feeSearch" class="form-control form-control-sm" placeholder="Search student or fee...">
                    <select id="feeStatusFilter" class="form-select form-select-sm" style="width: 140px;">
                        <option value="">All Status</option>
                        <option value="Pending">Pending</option>
                        <option value="Partial">Partial</option>
                        <option value="Paid">Paid</option>
                    </select>
                </div>
            </div>
            <div class="card-body p-0 table-responsive">
                <table class="table table-hover align-middle mb-0" id="feesTable">
                    <thead>
                        <tr>
                            <th class="ps-4">Student</th>
                            <th>Fee Description</th>
                            <th>Amount / Paid</th>
                            <th>Due Date</th>
                            <th>Status</th>
                            <th class="text-end pe-4">Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($feesList)): ?>
                            <tr><td colspan="6" class="text-center py-5 text-muted">No student fee invoices exist.</td></tr>
                        <?php else: ?>
                            <?php foreach ($feesList as $fee): ?>
                                <?php
                                    $amount  = (float)$fee['amount'];
                                    $paid    = (float)$fee['total_paid'];
                                    $balance = max(0.0, $amount - $paid);
                                    $badgeCls = match ($fee['status']) {
                                        'Paid'    => 'bg-success-subtle text-success border-success-subtle',
                                        'Partial' => 'bg-warning-subtle text-warning border-warning-subtle',
                                        default   => 'bg-danger-subtle text-danger border-danger-subtle',
                                    };
                                ?>
                                <tr>
                                    <td class="ps-4">
                                        <div class="fw-bold text-dark"><?php echo e($fee['student_name']); ?></div>
                                        <small class="text-muted font-monospace"><?php echo e($fee['admission_no']); ?></small>
                                    </td>
                                    <td><?php echo e($fee['fee_type']); ?></td>
                                    <td class="tabular-nums">
                                        <div class="fw-bold text-dark"><?php echo e($currency) . number_format($amount, 2); ?></div>
                                        <small class="<?php echo $balance > 0 ? 'text-danger' : 'text-success'; ?>">
                                            Paid: <?php echo e($currency) . number_format($paid, 2); ?>
                                        </small>
                                    </td>
                                    <td class="text-muted small tabular-nums"><?php echo date('M d, Y', strtotime($fee['due_date'])); ?></td>
                                    <td>
                                        <span class="badge <?php echo $badgeCls; ?> border rounded-pill px-3 py-1"><?php echo e($fee['status']); ?></span>
                                    </td>
                                    <td class="text-end pe-4 text-nowrap">
                                        <?php if ($balance > 0): ?>
                                            <button type="button" class="btn btn-sm btn-success px-3 collect-fee-btn"
                                                    data-fee-id="<?php echo (int)$fee['id']; ?>"
                                                    data-student-name="<?php echo e($fee['student_name'] . ' (' . $fee['admission_no'] . ')'); ?>"
                                                    data-fee-name="<?php echo e($fee['fee_type']); ?>"
                                                    data-balance="<?php echo number_format($balance, 2, '.', ''); ?>">
                                                <i class="fa-solid fa-cash-register me-1"></i>Collect
                                            </button>
                                        <?php else: ?>
                                            <span class="text-success small fw-semibold"><i class="fa-solid fa-circle-check me-1"></i>Settled</span>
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

<!-- Collect Payment Modal -->
<div class="modal fade" id="collectFeeModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered">
        <form action="fee_process.php?action=record_payment" method="POST" class="modal-content border-0 shadow">
            <?php echo csrf_field(); ?>
            <input type="hidden" name="fee_id" id="modal_fee_id">

            <div class="modal-header bg-success text-white">
                <h5 class="modal-title fw-bold">Record Fee Payment</h5>
                <button type="button" class="btn-close btn-close-white" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body p-4">
                <div class="mb-3 p-3 bg-light rounded-3 border-start border-success border-4">
                    <div class="small text-muted" id="modal_student_name"></div>
                    <h6 class="fw-bold text-dark m-0 mt-1" id="modal_fee_title">---</h6>
                    <p class="small text-muted m-0 mt-2">Remaining Balance: <strong class="text-danger" id="modal_fee_balance"><?php echo e($currency); ?>0.00</strong></p>
                </div>

                <div class="row g-3 mb-3">
                    <div class="col-6">
                        <label class="form-label fw-bold text-muted small">Amount Paid (<?php echo e($currency); ?>)</label>
                        <input type="number" step="0.01" min="0.01" name="amount_paid" id="modal_payment_input" class="form-control text-success fw-bold tabular-nums" required>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold text-muted small">Payment Date</label>
                        <input type="date" name="payment_date" class="form-control" value="<?php echo date('Y-m-d'); ?>" required>
                    </div>
                </div>

                <div class="row g-3">
                    <div class="col-6">
                        <label class="form-label fw-bold text-muted small">Payment Method</label>
                        <select name="payment_method" class="form-select" required>
                            <option value="Cash">Cash</option>
                            <option value="Bank Transfer">Bank Transfer</option>
                            <option value="Credit Card">Credit Card</option>
                            <option value="Online Portal">Online Portal</option>
                        </select>
                    </div>
                    <div class="col-6">
                        <label class="form-label fw-bold text-muted small">Reference No (Optional)</label>
                        <input type="text" name="reference_no" class="form-control" placeholder="e.g. TXN-9021">
                    </div>
                </div>
            </div>
            <div class="modal-footer bg-light border-top-0">
                <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
                <button type="submit" class="btn btn-success px-4 text-white fw-bold">Save Payment Receipt</button>
            </div>
        </form>
    </div>
</div>

<script>
document.addEventListener("DOMContentLoaded", function() {
    const scopeSelect = document.getElementById('targetScopeSelect');
    const singleGroup = document.getElementById('singleStudentGroup');
    const classGroup  = document.getElementById('classGroup');
    const stuSelect   = document.getElementById('feeStudentSelect');
    const clsSelect   = document.getElementById('feeClassSelect');

    function updateScopeFields() {
        const v = scopeSelect.value;
        singleGroup.classList.toggle('d-none', v !== 'single');
        classGroup.classList.toggle('d-none', v !== 'class');
        stuSelect.required = (v === 'single');
        clsSelect.required = (v === 'class');
    }
    scopeSelect.addEventListener('change', updateScopeFields);
    updateScopeFields();

    const searchIn = document.getElementById('feeSearch');
    const statusIn = document.getElementById('feeStatusFilter');
    const rows = document.querySelectorAll('#feesTable tbody tr');

    function filterFees() {
        const q = searchIn.value.toLowerCase();
        const st = statusIn.value.toLowerCase();
        rows.forEach(r => {
            if (r.cells.length < 2) return;
            const matchText = r.innerText.toLowerCase().includes(q);
            const rowSt = r.cells[4].innerText.trim().toLowerCase();
            const matchSt = !st || rowSt === st;
            r.style.display = (matchText && matchSt) ? '' : 'none';
        });
    }
    searchIn.addEventListener('keyup', filterFees);
    statusIn.addEventListener('change', filterFees);

    document.querySelectorAll('.collect-fee-btn').forEach(btn => {
        btn.addEventListener('click', function() {
            const bal = parseFloat(this.dataset.balance);
            document.getElementById('modal_fee_id').value = this.dataset.feeId;
            document.getElementById('modal_student_name').innerText = this.dataset.studentName;
            document.getElementById('modal_fee_title').innerText = this.dataset.feeName;
            document.getElementById('modal_fee_balance').innerText = '<?php echo e($currency); ?>' + bal.toFixed(2);
            const payInput = document.getElementById('modal_payment_input');
            payInput.value = bal.toFixed(2);
            payInput.max = bal.toFixed(2);

            new bootstrap.Modal(document.getElementById('collectFeeModal')).show();
        });
    });
});
</script>

<?php include '../includes/footer.php'; ?>