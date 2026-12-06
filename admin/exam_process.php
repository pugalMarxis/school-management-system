<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role(['admin', 'teacher'], $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: exams.php');
    exit();
}

verify_csrf_or_redirect('exams.php');
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    $term      = trim((string)($_POST['term'] ?? 'General'));
    $exam_name = trim((string)($_POST['exam_name'] ?? ''));
    $date      = trim((string)($_POST['date'] ?? ''));
    $class_id  = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $max_marks = (float)($_POST['max_marks'] ?? 100);

    if ($term === '' || $exam_name === '' || $date === '' || $max_marks <= 0) {
        set_flash('danger', 'Please fill in all required exam details with positive maximum marks.');
        header('Location: exams.php');
        exit();
    }

    try {
        $stmt = $db->prepare('INSERT INTO exams (term, exam_name, date, class_id, max_marks)
                              VALUES (:term, :exam_name, :date, :class_id, :max_marks)');
        $stmt->execute([
            ':term'      => $term,
            ':exam_name' => $exam_name,
            ':date'      => $date,
            ':class_id'  => $class_id,
            ':max_marks' => $max_marks,
        ]);
        set_flash('success', "Exam '{$exam_name}' scheduled successfully.");
    } catch (PDOException $e) {
        error_log('Exam create error: ' . $e->getMessage());
        set_flash('danger', 'Failed to schedule examination.');
    }
    header('Location: exams.php');
    exit();
}

if ($action === 'delete') {
    if ($_SESSION['user_role'] !== 'admin') {
        set_flash('danger', 'Only administrators can delete examinations.');
        header('Location: exams.php');
        exit();
    }

    $exam_id = (int)($_POST['exam_id'] ?? 0);
    if ($exam_id > 0) {
        try {
            $db->prepare('DELETE FROM exams WHERE id = :id')->execute([':id' => $exam_id]);
            set_flash('success', 'Examination schedule removed.');
        } catch (PDOException $e) {
            error_log('Exam delete error: ' . $e->getMessage());
            set_flash('danger', 'Unable to delete examination.');
        }
    }
    header('Location: exams.php');
    exit();
}

header('Location: exams.php');
exit();