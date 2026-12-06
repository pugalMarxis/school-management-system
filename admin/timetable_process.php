<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: timetable.php');
    exit();
}

verify_csrf_or_redirect('timetable.php');
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    $class_id    = (int)($_POST['class_id'] ?? 0);
    $day_of_week = trim((string)($_POST['day_of_week'] ?? ''));
    $subject_id  = (int)($_POST['subject_id'] ?? 0);
    $teacher_id  = (int)($_POST['teacher_id'] ?? 0);
    $start_time  = trim((string)($_POST['start_time'] ?? ''));
    $end_time    = trim((string)($_POST['end_time'] ?? ''));

    $validDays = ['Monday', 'Tuesday', 'Wednesday', 'Thursday', 'Friday', 'Saturday'];
    if ($class_id <= 0 || !in_array($day_of_week, $validDays, true) || $subject_id <= 0 || $teacher_id <= 0 || $start_time === '' || $end_time === '') {
        set_flash('danger', 'Please complete all timetable slot fields.');
        header('Location: timetable.php?class_id=' . $class_id);
        exit();
    }

    if (strtotime($end_time) <= strtotime($start_time)) {
        set_flash('danger', 'End time must be strictly after start time.');
        header('Location: timetable.php?class_id=' . $class_id);
        exit();
    }

    try {
        // 1. Check class schedule overlap
        $classConflict = $db->prepare("SELECT t.start_time, t.end_time, s.subject_name
                                       FROM timetables t
                                       JOIN subjects s ON t.subject_id = s.id
                                       WHERE t.class_id = :cid AND t.day_of_week = :day
                                         AND t.start_time < :end_time AND t.end_time > :start_time
                                       LIMIT 1");
        $classConflict->execute([
            ':cid'        => $class_id,
            ':day'        => $day_of_week,
            ':start_time' => $start_time,
            ':end_time'   => $end_time,
        ]);
        if ($cOverlap = $classConflict->fetch()) {
            set_flash('danger', "Class conflict on {$day_of_week}: overlaps with {$cOverlap['subject_name']} ({$cOverlap['start_time']} - {$cOverlap['end_time']}).");
            header('Location: timetable.php?class_id=' . $class_id);
            exit();
        }

        // 2. Check teacher double-booking across all classes
        $teacherConflict = $db->prepare("SELECT t.start_time, t.end_time, c.class_name, c.section
                                         FROM timetables t
                                         JOIN classes c ON t.class_id = c.id
                                         WHERE t.teacher_id = :tid AND t.day_of_week = :day
                                           AND t.start_time < :end_time AND t.end_time > :start_time
                                         LIMIT 1");
        $teacherConflict->execute([
            ':tid'        => $teacher_id,
            ':day'        => $day_of_week,
            ':start_time' => $start_time,
            ':end_time'   => $end_time,
        ]);
        if ($tOverlap = $teacherConflict->fetch()) {
            set_flash('danger', "Teacher conflict on {$day_of_week}: already teaching {$tOverlap['class_name']} ({$tOverlap['section']}) from {$tOverlap['start_time']} to {$tOverlap['end_time']}.");
            header('Location: timetable.php?class_id=' . $class_id);
            exit();
        }

        $db->beginTransaction();

        $stmt = $db->prepare('INSERT INTO timetables (class_id, subject_id, teacher_id, day_of_week, start_time, end_time)
                              VALUES (:class_id, :subject_id, :teacher_id, :day_of_week, :start_time, :end_time)');
        $stmt->execute([
            ':class_id'    => $class_id,
            ':subject_id'  => $subject_id,
            ':teacher_id'  => $teacher_id,
            ':day_of_week' => $day_of_week,
            ':start_time'  => $start_time,
            ':end_time'    => $end_time,
        ]);

        // Keep class_subjects synchronized
        $csStmt = $db->prepare('INSERT IGNORE INTO class_subjects (class_id, subject_id, teacher_id) VALUES (:cid, :sid, :tid)');
        $csStmt->execute([':cid' => $class_id, ':sid' => $subject_id, ':tid' => $teacher_id]);

        $db->commit();
        set_flash('success', 'Timetable slot added successfully.');
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Timetable create error: ' . $e->getMessage());
        set_flash('danger', 'Failed to allocate timetable slot.');
    }

    header('Location: timetable.php?class_id=' . $class_id);
    exit();
}

if ($action === 'delete') {
    $slot_id  = (int)($_POST['slot_id'] ?? 0);
    $class_id = (int)($_POST['class_id'] ?? 0);

    if ($slot_id > 0) {
        try {
            $db->prepare('DELETE FROM timetables WHERE id = :id')->execute([':id' => $slot_id]);
            set_flash('success', 'Timetable slot removed.');
        } catch (PDOException $e) {
            error_log('Timetable delete error: ' . $e->getMessage());
            set_flash('danger', 'Unable to delete timetable slot.');
        }
    }

    header('Location: timetable.php?class_id=' . $class_id);
    exit();
}

header('Location: timetable.php');
exit();