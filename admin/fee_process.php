<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: fees.php');
    exit();
}

verify_csrf_or_redirect('fees.php');
$action = $_GET['action'] ?? '';

if ($action === 'create_fee') {
    $scope    = $_POST['target_scope'] ?? 'single';
    $fee_type = trim((string)($_POST['fee_type'] ?? ''));
    $amount   = (float)($_POST['amount'] ?? 0);
    $due_date = trim((string)($_POST['due_date'] ?? ''));

    if ($fee_type === '' || $amount <= 0 || $due_date === '') {
        set_flash('danger', 'Please provide a valid fee description, positive amount, and due date.');
        header('Location: fees.php');
        exit();
    }

    try {
        $studentIds = [];
        if ($scope === 'single') {
            $sid = (int)($_POST['student_id'] ?? 0);
            if ($sid > 0) {
                $studentIds[] = $sid;
            }
        } elseif ($scope === 'class') {
            $cid = (int)($_POST['class_id'] ?? 0);
            if ($cid > 0) {
                $st = $db->prepare('SELECT id FROM students WHERE class_id = :cid');
                $st->execute([':cid' => $cid]);
                $studentIds = $st->fetchAll(PDO::FETCH_COLUMN);
            }
        } elseif ($scope === 'all') {
            $studentIds = $db->query('SELECT id FROM students')->fetchAll(PDO::FETCH_COLUMN);
        }

        if (empty($studentIds)) {
            set_flash('warning', 'No students found for the selected assignment scope.');
            header('Location: fees.php');
            exit();
        }

        $db->beginTransaction();
        $stmt = $db->prepare("INSERT INTO fees (student_id, fee_type, amount, due_date, status) VALUES (:sid, :fee_type, :amount, :due_date, 'Pending')");
        foreach ($studentIds as $sid) {
            $stmt->execute([
                ':sid'      => (int)$sid,
                ':fee_type' => $fee_type,
                ':amount'   => $amount,
                ':due_date' => $due_date,
            ]);
        }
        $db->commit();

        $cnt = count($studentIds);
        set_flash('success', "Generated {$cnt} fee invoice(s) for '{$fee_type}'.");
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Fee invoice creation error: ' . $e->getMessage());
        set_flash('danger', 'Failed to create fee invoice(s).');
    }
    header('Location: fees.php');
    exit();
}

if ($action === 'record_payment') {
    $fee_id         = (int)($_POST['fee_id'] ?? 0);
    $amount_paid    = round((float)($_POST['amount_paid'] ?? 0), 2);
    $payment_date   = trim((string)($_POST['payment_date'] ?? date('Y-m-d')));
    $payment_method = trim((string)($_POST['payment_method'] ?? 'Cash'));
    $reference_no   = trim((string)($_POST['reference_no'] ?? ''));

    if ($fee_id <= 0 || $amount_paid <= 0) {
        set_flash('danger', 'Invalid invoice or payment amount.');
        header('Location: fees.php');
        exit();
    }

    try {
        $db->beginTransaction();

        $feeStmt = $db->prepare('SELECT id, student_id, amount FROM fees WHERE id = :id FOR UPDATE');
        $feeStmt->execute([':id' => $fee_id]);
        $feeRow = $feeStmt->fetch();

        if (!$feeRow) {
            $db->rollBack();
            set_flash('danger', 'Target fee invoice not found.');
            header('Location: fees.php');
            exit();
        }

        $paidStmt = $db->prepare('SELECT COALESCE(SUM(amount_paid), 0) FROM payments WHERE fee_id = :fid');
        $paidStmt->execute([':fid' => $fee_id]);
        $alreadyPaid = (float)$paidStmt->fetchColumn();
        $remaining   = round((float)$feeRow['amount'] - $alreadyPaid, 2);

        if ($remaining <= 0) {
            $db->rollBack();
            set_flash('warning', 'This fee invoice is already fully paid.');
            header('Location: fees.php');
            exit();
        }

        if ($amount_paid > $remaining) {
            $db->rollBack();
            set_flash('danger', 'Payment amount cannot exceed the remaining balance (' . number_format($remaining, 2) . ').');
            header('Location: fees.php');
            exit();
        }

        $insStmt = $db->prepare("INSERT INTO payments (fee_id, student_id, amount_paid, payment_date, payment_method, reference_no, status, recorded_by)
                                 VALUES (:fee_id, :student_id, :amount_paid, :payment_date, :payment_method, :reference_no, 'Completed', :recorded_by)");
        $insStmt->execute([
            ':fee_id'         => $fee_id,
            ':student_id'     => (int)$feeRow['student_id'],
            ':amount_paid'    => $amount_paid,
            ':payment_date'   => $payment_date,
            ':payment_method' => $payment_method !== '' ? $payment_method : 'Cash',
            ':reference_no'   => $reference_no !== '' ? $reference_no : null,
            ':recorded_by'    => (int)$_SESSION['user_id'],
        ]);
        $paymentId = (int)$db->lastInsertId();

        $newTotalPaid = round($alreadyPaid + $amount_paid, 2);
        $newStatus    = ($newTotalPaid >= (float)$feeRow['amount']) ? 'Paid' : 'Partial';

        $upFee = $db->prepare('UPDATE fees SET status = :status WHERE id = :id');
        $upFee->execute([':status' => $newStatus, ':id' => $fee_id]);

        $db->commit();
        set_flash('success', "Payment recorded (Receipt REC-TXN-" . str_pad((string)$paymentId, 5, '0', STR_PAD_LEFT) . "). Invoice status: {$newStatus}.");
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Payment recording failed: ' . $e->getMessage());
        set_flash('danger', 'Failed to record payment transaction.');
    }
    header('Location: fees.php');
    exit();
}

header('Location: fees.php');
exit();