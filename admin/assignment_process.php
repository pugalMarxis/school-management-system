<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role(['admin', 'teacher'], $db);

$role = $_SESSION['user_role'];
$redirectBack = ($role === 'teacher') ? '../teacher/assignments.php' : 'assignments.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: ' . $redirectBack);
    exit();
}

verify_csrf_or_redirect($redirectBack);
$action = $_GET['action'] ?? '';

$teacherRow = ($role === 'teacher') ? get_teacher_by_user($db, (int)$_SESSION['user_id']) : null;

if ($action === 'create') {
    $title       = trim((string)($_POST['title'] ?? ''));
    $description = trim((string)($_POST['description'] ?? ''));
    $class_id    = (int)($_POST['class_id'] ?? 0);
    $subject_id  = (int)($_POST['subject_id'] ?? 0);
    $due_date    = trim((string)($_POST['due_date'] ?? ''));
    $teacher_id  = ($role === 'teacher' && $teacherRow) ? (int)$teacherRow['id'] : (!empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null);

    if ($title === '' || $class_id <= 0 || $subject_id <= 0 || $due_date === '') {
        set_flash('danger', 'Please complete all required assignment fields.');
        header('Location: ' . $redirectBack);
        exit();
    }

    if ($role === 'teacher' && $teacherRow) {
        $authStmt = $db->prepare("SELECT 1 FROM classes c
                                  LEFT JOIN class_subjects cs ON cs.class_id = c.id
                                  LEFT JOIN timetables tt ON tt.class_id = c.id
                                  WHERE c.id = :cid AND (c.class_teacher_id = :t1 OR cs.teacher_id = :t2 OR tt.teacher_id = :t3)
                                  LIMIT 1");
        $authStmt->execute([':cid' => $class_id, ':t1' => (int)$teacherRow['id'], ':t2' => (int)$teacherRow['id'], ':t3' => (int)$teacherRow['id']]);
        if (!$authStmt->fetchColumn()) {
            set_flash('danger', 'Access denied: you are not assigned to that class.');
            header('Location: ' . $redirectBack);
            exit();
        }
    }

    try {
        $stmt = $db->prepare("INSERT INTO assignments (title, description, class_id, subject_id, teacher_id, created_by, due_date, status)
                              VALUES (:title, :desc, :cid, :sid, :tid, :cby, :due, 'Active')");
        $stmt->execute([
            ':title' => $title,
            ':desc'  => $description !== '' ? $description : null,
            ':cid'   => $class_id,
            ':sid'   => $subject_id,
            ':tid'   => $teacher_id,
            ':cby'   => (int)$_SESSION['user_id'],
            ':due'   => $due_date,
        ]);
        set_flash('success', "Assignment '{$title}' published.");
    } catch (PDOException $e) {
        error_log('Assignment create error: ' . $e->getMessage());
        set_flash('danger', 'Failed to create assignment.');
    }
    header('Location: ' . $redirectBack);
    exit();
}

if ($action === 'toggle') {
    $assignment_id = (int)($_POST['assignment_id'] ?? 0);
    if ($assignment_id > 0) {
        try {
            if ($role === 'teacher' && $teacherRow) {
                $stmt = $db->prepare("UPDATE assignments SET status = IF(status = 'Active', 'Closed', 'Active') WHERE id = :id AND (teacher_id = :tid OR created_by = :uid)");
                $stmt->execute([':id' => $assignment_id, ':tid' => (int)$teacherRow['id'], ':uid' => (int)$_SESSION['user_id']]);
            } else {
                $stmt = $db->prepare("UPDATE assignments SET status = IF(status = 'Active', 'Closed', 'Active') WHERE id = :id");
                $stmt->execute([':id' => $assignment_id]);
            }
            set_flash('success', 'Assignment status updated.');
        } catch (PDOException $e) {
            set_flash('danger', 'Failed to update assignment status.');
        }
    }
    header('Location: ' . $redirectBack);
    exit();
}

if ($action === 'grade') {
    $submission_id = (int)($_POST['submission_id'] ?? 0);
    $assignment_id = (int)($_POST['assignment_id'] ?? 0);
    $marks         = (float)($_POST['marks'] ?? 0);
    $feedback      = trim((string)($_POST['feedback'] ?? ''));

    if ($submission_id <= 0 || $marks < 0 || $marks > 100) {
        set_flash('danger', 'Marks must be between 0 and 100.');
        header('Location: ' . $redirectBack . ($assignment_id ? '?view_id=' . $assignment_id : ''));
        exit();
    }

    try {
        $stmt = $db->prepare("UPDATE assignment_submissions SET marks = :marks, feedback = :feedback, status = 'Graded' WHERE id = :id");
        $stmt->execute([
            ':marks'    => $marks,
            ':feedback' => $feedback !== '' ? $feedback : null,
            ':id'       => $submission_id,
        ]);
        set_flash('success', 'Submission graded successfully.');
    } catch (PDOException $e) {
        set_flash('danger', 'Failed to save grade.');
    }
    header('Location: ' . $redirectBack . ($assignment_id ? '?view_id=' . $assignment_id : ''));
    exit();
}

if ($action === 'delete') {
    $assignment_id = (int)($_POST['assignment_id'] ?? 0);
    if ($assignment_id > 0) {
        try {
            if ($role === 'teacher' && $teacherRow) {
                $stmt = $db->prepare('DELETE FROM assignments WHERE id = :id AND (teacher_id = :tid OR created_by = :uid)');
                $stmt->execute([':id' => $assignment_id, ':tid' => (int)$teacherRow['id'], ':uid' => (int)$_SESSION['user_id']]);
            } else {
                $stmt = $db->prepare('DELETE FROM assignments WHERE id = :id');
                $stmt->execute([':id' => $assignment_id]);
            }
            set_flash('success', 'Assignment deleted.');
        } catch (PDOException $e) {
            set_flash('danger', 'Unable to delete assignment.');
        }
    }
    header('Location: ' . $redirectBack);
    exit();
}

header('Location: ' . $redirectBack);
exit();
