<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role(['admin', 'teacher'], $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: attendance.php');
    exit();
}

verify_csrf_or_redirect('attendance.php');

$class_id    = (int)($_POST['class_id'] ?? 0);
$target_date = trim((string)($_POST['date'] ?? ''));
$attendance  = $_POST['attendance'] ?? [];
$remarks     = $_POST['remarks'] ?? [];

$dt = DateTime::createFromFormat('Y-m-d', $target_date);
if ($class_id <= 0 || !$dt || $dt->format('Y-m-d') !== $target_date || !is_array($attendance) || empty($attendance)) {
    set_flash('danger', 'Invalid class, date, or attendance payload.');
    header('Location: attendance.php');
    exit();
}

// Enforce teacher scoping on the server
if ($_SESSION['user_role'] === 'teacher') {
    $teacher = get_teacher_by_user($db, (int)$_SESSION['user_id']);
    if (!$teacher) {
        set_flash('danger', 'No teacher profile linked to your account.');
        header('Location: attendance.php');
        exit();
    }
    $authStmt = $db->prepare("SELECT 1 FROM classes c
                              LEFT JOIN class_subjects cs ON cs.class_id = c.id
                              LEFT JOIN timetables tt ON tt.class_id = c.id
                              WHERE c.id = :cid AND (c.class_teacher_id = :t1 OR cs.teacher_id = :t2 OR tt.teacher_id = :t3)
                              LIMIT 1");
    $authStmt->execute([
        ':cid' => $class_id,
        ':t1'  => (int)$teacher['id'],
        ':t2'  => (int)$teacher['id'],
        ':t3'  => (int)$teacher['id'],
    ]);
    if (!$authStmt->fetchColumn()) {
        set_flash('danger', 'Access denied: you are not assigned to this class.');
        header('Location: attendance.php');
        exit();
    }
}

$allowedStatuses = ['Present', 'Absent', 'Late'];

try {
    // Verify students belong to the selected class
    $stuStmt = $db->prepare('SELECT id FROM students WHERE class_id = :cid');
    $stuStmt->execute([':cid' => $class_id]);
    $validStudents = array_flip($stuStmt->fetchAll(PDO::FETCH_COLUMN));

    $db->beginTransaction();

    $query = "INSERT INTO attendance (student_id, class_id, date, status, recorded_by, remarks)
              VALUES (:student_id, :class_id, :date, :status, :recorded_by, :remarks)
              ON DUPLICATE KEY UPDATE
                  class_id    = VALUES(class_id),
                  status      = VALUES(status),
                  recorded_by = VALUES(recorded_by),
                  remarks     = VALUES(remarks)";
    $stmt = $db->prepare($query);

    $saved = 0;
    foreach ($attendance as $student_id => $status) {
        $sid = (int)$student_id;
        if (!isset($validStudents[$sid]) || !in_array($status, $allowedStatuses, true)) {
            continue;
        }
        $remarkText = trim((string)($remarks[$sid] ?? ''));
        $stmt->execute([
            ':student_id'  => $sid,
            ':class_id'    => $class_id,
            ':date'        => $target_date,
            ':status'      => $status,
            ':recorded_by' => (int)$_SESSION['user_id'],
            ':remarks'     => $remarkText !== '' ? mb_substr($remarkText, 0, 255) : null,
        ]);
        $saved++;
    }

    $db->commit();
    set_flash('success', "Saved attendance for {$saved} student(s) on {$target_date}.");
} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Attendance save error: ' . $e->getMessage());
    set_flash('danger', 'Failed to save attendance records.');
}

header('Location: attendance.php?class_id=' . $class_id . '&date=' . urlencode($target_date));
exit();