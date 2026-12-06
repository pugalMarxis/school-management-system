<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role(['admin', 'student'], $db);

$payment_id = (int)($_GET['payment_id'] ?? 0);
if ($payment_id <= 0) {
    die('Invalid receipt reference.');
}

$settings = get_school_settings($db);
$currency = $settings['currency_symbol'] ?? '$';

try {
    $stmt = $db->prepare("SELECT p.*, f.fee_type, f.amount AS invoice_amount, f.due_date, f.status AS invoice_status,
                                 s.name AS student_name, s.admission_no, s.user_id AS student_user_id,
                                 c.class_name, c.section
                          FROM payments p
                          JOIN fees f ON p.fee_id = f.id
                          JOIN students s ON p.student_id = s.id
                          LEFT JOIN classes c ON s.class_id = c.id
                          WHERE p.id = :pid LIMIT 1");
    $stmt->execute([':pid' => $payment_id]);
    $receipt = $stmt->fetch();

    if (!$receipt) {
        die('Receipt not found.');
    }

    // Strict ownership enforcement: students can only view their own receipts
    if ($_SESSION['user_role'] === 'student' && (int)$receipt['student_user_id'] !== (int)$_SESSION['user_id']) {
        http_response_code(403);
        die('Access Denied: You may only view your own payment receipts.');
    }
} catch (PDOException $e) {
    error_log('Receipt load error: ' . $e->getMessage());
    die('Unable to load receipt.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>Payment Receipt REC-TXN-<?php echo str_pad((string)$receipt['id'], 5, '0', STR_PAD_LEFT); ?></title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">
    <style>
        body { background: #f5f8fe; font-family: system-ui, -apple-system, sans-serif; color: #172554; }
        .receipt-card { max-width: 720px; margin: 2rem auto; background: #fff; border-radius: 18px; box-shadow: 0 12px 32px rgba(15, 30, 66, 0.08); padding: 2.5rem; }
        @media print {
            body { background: #fff; }
            .no-print { display: none !important; }
            .receipt-card { box-shadow: none; margin: 0; padding: 1rem; }
        }
    </style>
</head>
<body>
    <div class="receipt-card">
        <div class="no-print d-flex justify-content-between align-items-center mb-4 pb-3 border-bottom">
            <a href="javascript:window.close()" class="btn btn-sm btn-outline-secondary">Close</a>
            <button onclick="window.print()" class="btn btn-sm btn-primary"><i class="fa-solid fa-print me-2"></i>Print Receipt</button>
        </div>

        <div class="d-flex justify-content-between align-items-start mb-4 pb-3 border-bottom">
            <div>
                <h3 class="fw-bold mb-1"><?php echo e($settings['school_name']); ?></h3>
                <div class="small text-muted"><?php echo e($settings['school_address']); ?></div>
                <div class="small text-muted"><?php echo e($settings['school_email']); ?> &bull; <?php echo e($settings['school_phone']); ?></div>
            </div>
            <div class="text-end">
                <span class="badge bg-success-subtle text-success border border-success-subtle px-3 py-2 rounded-pill mb-2">OFFICIAL RECEIPT</span>
                <div class="font-monospace fw-bold text-primary">REC-TXN-<?php echo str_pad((string)$receipt['id'], 5, '0', STR_PAD_LEFT); ?></div>
                <div class="small text-muted">Date: <?php echo date('M d, Y', strtotime($receipt['payment_date'])); ?></div>
            </div>
        </div>

        <div class="row g-3 mb-4 small">
            <div class="col-6">
                <div class="text-muted">Student Name</div>
                <div class="fw-bold fs-6"><?php echo e($receipt['student_name']); ?></div>
                <div class="font-monospace text-muted">Admission No: <?php echo e($receipt['admission_no']); ?></div>
            </div>
            <div class="col-6 text-end">
                <div class="text-muted">Class</div>
                <div class="fw-bold"><?php echo $receipt['class_name'] ? e($receipt['class_name'] . ' (' . $receipt['section'] . ')') : 'Unassigned'; ?></div>
                <div class="text-muted">Method: <?php echo e($receipt['payment_method'] ?: 'Cash'); ?></div>
            </div>
        </div>

        <table class="table table-bordered align-middle mb-4">
            <thead class="table-light">
                <tr>
                    <th>Fee Description</th>
                    <th class="text-end">Total Invoiced</th>
                    <th class="text-end">Amount Paid</th>
                </tr>
            </thead>
            <tbody>
                <tr>
                    <td>
                        <div class="fw-semibold"><?php echo e($receipt['fee_type']); ?></div>
                        <?php if (!empty($receipt['reference_no'])): ?>
                            <small class="text-muted font-monospace">Ref: <?php echo e($receipt['reference_no']); ?></small>
                        <?php endif; ?>
                    </td>
                    <td class="text-end"><?php echo e($currency) . number_format((float)$receipt['invoice_amount'], 2); ?></td>
                    <td class="text-end fw-bold text-success"><?php echo e($currency) . number_format((float)$receipt['amount_paid'], 2); ?></td>
                </tr>
            </tbody>
        </table>

        <div class="d-flex justify-content-between align-items-center pt-3 border-top small text-muted">
            <span>Invoice Status: <strong><?php echo e($receipt['invoice_status']); ?></strong></span>
            <span>Generated on <?php echo date('M d, Y H:i'); ?></span>
        </div>
    </div>
</body>
</html>
