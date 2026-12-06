<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: subjects.php');
    exit();
}

verify_csrf_or_redirect('subjects.php');
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    $subject_code = strtoupper(trim((string)($_POST['subject_code'] ?? '')));
    $subject_name = trim((string)($_POST['subject_name'] ?? ''));
    $description  = trim((string)($_POST['description'] ?? ''));

    if ($subject_code === '' || $subject_name === '') {
        set_flash('danger', 'Subject code and name are required.');
        header('Location: subjects.php');
        exit();
    }

    try {
        $stmt = $db->prepare('INSERT INTO subjects (subject_code, subject_name, description) VALUES (:code, :name, :desc)');
        $stmt->execute([
            ':code' => $subject_code,
            ':name' => $subject_name,
            ':desc' => $description !== '' ? $description : null,
        ]);
        set_flash('success', "Subject '{$subject_name}' added to catalog.");
    } catch (PDOException $e) {
        set_flash('danger', ((string)$e->getCode() === '23000') ? 'Subject code must be unique.' : 'Unable to add subject.');
    }
    header('Location: subjects.php');
    exit();
}

if ($action === 'update') {
    $subject_id   = (int)($_POST['subject_id'] ?? 0);
    $subject_code = strtoupper(trim((string)($_POST['subject_code'] ?? '')));
    $subject_name = trim((string)($_POST['subject_name'] ?? ''));
    $description  = trim((string)($_POST['description'] ?? ''));

    if ($subject_id <= 0 || $subject_code === '' || $subject_name === '') {
        set_flash('danger', 'Valid subject ID, code, and name are required.');
        header('Location: subjects.php');
        exit();
    }

    try {
        $stmt = $db->prepare('UPDATE subjects SET subject_code = :code, subject_name = :name, description = :desc WHERE id = :id');
        $stmt->execute([
            ':code' => $subject_code,
            ':name' => $subject_name,
            ':desc' => $description !== '' ? $description : null,
            ':id'   => $subject_id,
        ]);
        set_flash('success', 'Subject updated successfully.');
    } catch (PDOException $e) {
        set_flash('danger', ((string)$e->getCode() === '23000') ? 'Subject code already exists.' : 'Failed to update subject.');
    }
    header('Location: subjects.php');
    exit();
}

if ($action === 'delete') {
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    if ($subject_id > 0) {
        try {
            $stmt = $db->prepare('DELETE FROM subjects WHERE id = :id');
            $stmt->execute([':id' => $subject_id]);
            set_flash('success', 'Subject removed.');
        } catch (PDOException $e) {
            error_log('Subject delete error: ' . $e->getMessage());
            set_flash('danger', 'Failed to delete subject.');
        }
    }
    header('Location: subjects.php');
    exit();
}

if ($action === 'assign') {
    $class_id   = (int)($_POST['class_id'] ?? 0);
    $subject_id = (int)($_POST['subject_id'] ?? 0);
    $teacher_id = !empty($_POST['teacher_id']) ? (int)$_POST['teacher_id'] : null;

    if ($class_id <= 0 || $subject_id <= 0) {
        set_flash('danger', 'Please select both a class and a subject.');
        header('Location: subjects.php');
        exit();
    }

    try {
        $stmt = $db->prepare('INSERT INTO class_subjects (class_id, subject_id, teacher_id) VALUES (:cid, :sid, :tid)');
        $stmt->execute([
            ':cid' => $class_id,
            ':sid' => $subject_id,
            ':tid' => $teacher_id,
        ]);
        set_flash('success', 'Subject assigned to class successfully.');
    } catch (PDOException $e) {
        if ((string)$e->getCode() === '23000') {
            set_flash('warning', 'This subject is already assigned to the selected class.');
        } else {
            error_log('Class subject assign error: ' . $e->getMessage());
            set_flash('danger', 'Failed to assign subject.');
        }
    }
    header('Location: subjects.php');
    exit();
}

if ($action === 'unassign') {
    $assignment_id = (int)($_POST['assignment_id'] ?? 0);
    if ($assignment_id > 0) {
        try {
            $db->prepare('DELETE FROM class_subjects WHERE id = :id')->execute([':id' => $assignment_id]);
            set_flash('success', 'Class-subject assignment removed.');
        } catch (PDOException $e) {
            set_flash('danger', 'Failed to remove assignment.');
        }
    }
    header('Location: subjects.php');
    exit();
}

header('Location: subjects.php');
exit();