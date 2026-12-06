<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: classes.php');
    exit();
}

verify_csrf_or_redirect('classes.php');
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    $class_name       = trim((string)($_POST['class_name'] ?? ''));
    $section          = trim((string)($_POST['section'] ?? ''));
    $room_no          = trim((string)($_POST['room_no'] ?? ''));
    $class_teacher_id = !empty($_POST['class_teacher_id']) ? (int)$_POST['class_teacher_id'] : null;

    if ($class_name === '' || $section === '') {
        set_flash('danger', 'Class name and section are required.');
        header('Location: classes.php');
        exit();
    }

    try {
        $stmt = $db->prepare('INSERT INTO classes (class_name, section, room_no, class_teacher_id)
                              VALUES (:class_name, :section, :room_no, :teacher_id)');
        $stmt->execute([
            ':class_name' => $class_name,
            ':section'    => $section,
            ':room_no'    => $room_no !== '' ? $room_no : null,
            ':teacher_id' => $class_teacher_id,
        ]);
        set_flash('success', "Class '{$class_name} ({$section})' created successfully.");
    } catch (PDOException $e) {
        if ((string)$e->getCode() === '23000') {
            set_flash('danger', 'A class with that name and section combination already exists.');
        } else {
            error_log('Class create error: ' . $e->getMessage());
            set_flash('danger', 'Failed to create class.');
        }
    }
    header('Location: classes.php');
    exit();
}

if ($action === 'update') {
    $class_id         = (int)($_POST['class_id'] ?? 0);
    $class_name       = trim((string)($_POST['class_name'] ?? ''));
    $section          = trim((string)($_POST['section'] ?? ''));
    $room_no          = trim((string)($_POST['room_no'] ?? ''));
    $class_teacher_id = !empty($_POST['class_teacher_id']) ? (int)$_POST['class_teacher_id'] : null;

    if ($class_id <= 0 || $class_name === '' || $section === '') {
        set_flash('danger', 'Valid class ID, name, and section are required.');
        header('Location: classes.php');
        exit();
    }

    try {
        $stmt = $db->prepare('UPDATE classes
                              SET class_name = :class_name, section = :section, room_no = :room_no, class_teacher_id = :teacher_id
                              WHERE id = :id');
        $stmt->execute([
            ':class_name' => $class_name,
            ':section'    => $section,
            ':room_no'    => $room_no !== '' ? $room_no : null,
            ':teacher_id' => $class_teacher_id,
            ':id'         => $class_id,
        ]);
        set_flash('success', 'Class updated successfully.');
    } catch (PDOException $e) {
        if ((string)$e->getCode() === '23000') {
            set_flash('danger', 'Another class already uses that name and section combination.');
        } else {
            error_log('Class update error: ' . $e->getMessage());
            set_flash('danger', 'Failed to update class.');
        }
    }
    header('Location: classes.php');
    exit();
}

if ($action === 'delete') {
    $class_id = (int)($_POST['class_id'] ?? 0);
    if ($class_id > 0) {
        try {
            $stmt = $db->prepare('DELETE FROM classes WHERE id = :id');
            $stmt->execute([':id' => $class_id]);
            set_flash('success', 'Class removed successfully.');
        } catch (PDOException $e) {
            error_log('Class delete error: ' . $e->getMessage());
            set_flash('danger', 'Unable to delete class.');
        }
    }
    header('Location: classes.php');
    exit();
}

header('Location: classes.php');
exit();