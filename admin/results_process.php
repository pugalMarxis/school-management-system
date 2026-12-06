<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role(['admin', 'teacher'], $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: results.php');
    exit();
}

verify_csrf_or_redirect('results.php');

$exam_id    = (int)($_POST['exam_id'] ?? 0);
$subject_id = (int)($_POST['subject_id'] ?? 0);
$class_id   = (int)($_POST['class_id'] ?? 0);
$marks      = $_POST['marks'] ?? [];
$max_marks  = $_POST['max_marks'] ?? [];

if ($exam_id <= 0 || $subject_id <= 0 || $class_id <= 0 || !is_array($marks)) {
    set_flash('danger', 'Missing exam, class, subject, or marks selection.');
    header('Location: results.php');
    exit();
}

if ($_SESSION['user_role'] === 'teacher') {
    $teacher = get_teacher_by_user($db, (int)$_SESSION['user_id']);
    if (!$teacher) {
        set_flash('danger', 'No teacher profile linked to your account.');
        header('Location: results.php');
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
        header('Location: results.php');
        exit();
    }
}

try {
    $stuStmt = $db->prepare('SELECT id FROM students WHERE class_id = :cid');
    $stuStmt->execute([':cid' => $class_id]);
    $validStudents = array_flip($stuStmt->fetchAll(PDO::FETCH_COLUMN));

    $db->beginTransaction();

    $upsertStmt = $db->prepare("INSERT INTO results (student_id, exam_id, subject_id, marks_obtained, max_marks, entered_by)
                                VALUES (:student_id, :exam_id, :subject_id, :marks_obtained, :max_marks, :entered_by)
                                ON DUPLICATE KEY UPDATE
                                    marks_obtained = VALUES(marks_obtained),
                                    max_marks      = VALUES(max_marks),
                                    entered_by     = VALUES(entered_by)");

    $saved = 0;
    foreach ($marks as $student_id => $scoreRaw) {
        $sid = (int)$student_id;
        if (!isset($validStudents[$sid])) {
            continue;
        }
        $scoreStr = trim((string)$scoreRaw);
        if ($scoreStr === '') {
            continue; // Skip blank entries instead of overwriting with 0
        }

        $scoreVal = (float)$scoreStr;
        $maxVal   = (float)($max_marks[$sid] ?? 100.0);

        if ($maxVal <= 0 || $scoreVal < 0 || $scoreVal > $maxVal) {
            $db->rollBack();
            set_flash('danger', "Invalid marks ({$scoreVal} / {$maxVal}). Score must be between 0 and max marks.");
            header("Location: results.php?exam_id={$exam_id}&class_id={$class_id}&subject_id={$subject_id}");
            exit();
        }

        $upsertStmt->execute([
            ':student_id'     => $sid,
            ':exam_id'        => $exam_id,
            ':subject_id'     => $subject_id,
            ':marks_obtained' => $scoreVal,
            ':max_marks'      => $maxVal,
            ':entered_by'     => (int)$_SESSION['user_id'],
        ]);
        $saved++;
    }

    $db->commit();
    set_flash('success', "Saved marks for {$saved} student(s).");
} catch (PDOException $e) {
    if ($db->inTransaction()) {
        $db->rollBack();
    }
    error_log('Results save error: ' . $e->getMessage());
    set_flash('danger', 'Failed to save marks.');
}

header("Location: results.php?exam_id={$exam_id}&class_id={$class_id}&subject_id={$subject_id}");
exit();