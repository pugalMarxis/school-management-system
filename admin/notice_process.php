<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: notices.php');
    exit();
}

verify_csrf_or_redirect('notices.php');
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    $title        = trim((string)($_POST['title'] ?? ''));
    $content      = trim((string)($_POST['content'] ?? ''));
    $target_role  = $_POST['target_role'] ?? 'all';
    $priority     = $_POST['priority'] ?? 'normal';
    $is_published = isset($_POST['is_published']) ? 1 : 0;

    if ($title === '' || $content === '' || !in_array($target_role, ['all', 'admin', 'teacher', 'student'], true) || !in_array($priority, ['normal', 'important', 'urgent'], true)) {
        set_flash('danger', 'Please provide a valid title, message, audience, and priority.');
        header('Location: notices.php');
        exit();
    }

    try {
        $stmt = $db->prepare('INSERT INTO notices (title, content, target_role, priority, is_published, created_by)
                              VALUES (:title, :content, :role, :prio, :pub, :cby)');
        $stmt->execute([
            ':title'   => $title,
            ':content' => $content,
            ':role'    => $target_role,
            ':prio'    => $priority,
            ':pub'     => $is_published,
            ':cby'     => (int)$_SESSION['user_id'],
        ]);
        set_flash('success', 'Notice saved successfully.');
    } catch (PDOException $e) {
        error_log('Notice create error: ' . $e->getMessage());
        set_flash('danger', 'Failed to save notice.');
    }
    header('Location: notices.php');
    exit();
}

if ($action === 'update') {
    $notice_id    = (int)($_POST['notice_id'] ?? 0);
    $title        = trim((string)($_POST['title'] ?? ''));
    $content      = trim((string)($_POST['content'] ?? ''));
    $target_role  = $_POST['target_role'] ?? 'all';
    $priority     = $_POST['priority'] ?? 'normal';
    $is_published = isset($_POST['is_published']) ? 1 : 0;

    if ($notice_id <= 0 || $title === '' || $content === '' || !in_array($target_role, ['all', 'admin', 'teacher', 'student'], true) || !in_array($priority, ['normal', 'important', 'urgent'], true)) {
        set_flash('danger', 'Please provide valid notice fields.');
        header('Location: notices.php');
        exit();
    }

    try {
        $stmt = $db->prepare('UPDATE notices SET title = :title, content = :content, target_role = :role, priority = :prio, is_published = :pub WHERE id = :id');
        $stmt->execute([
            ':title'   => $title,
            ':content' => $content,
            ':role'    => $target_role,
            ':prio'    => $priority,
            ':pub'     => $is_published,
            ':id'      => $notice_id,
        ]);
        if ($stmt->rowCount() === 0) {
            $exists = $db->prepare('SELECT 1 FROM notices WHERE id = :id LIMIT 1');
            $exists->execute([':id' => $notice_id]);
            if (!$exists->fetchColumn()) {
                set_flash('danger', 'Notice not found.');
                header('Location: notices.php');
                exit();
            }
        }
        set_flash('success', 'Notice updated successfully.');
    } catch (PDOException $e) {
        error_log('Notice update error: ' . $e->getMessage());
        set_flash('danger', 'Failed to update notice.');
    }
    header('Location: notices.php');
    exit();
}

if ($action === 'toggle') {
    $notice_id = (int)($_POST['notice_id'] ?? 0);
    if ($notice_id > 0) {
        try {
            $stmt = $db->prepare('UPDATE notices SET is_published = IF(is_published = 1, 0, 1) WHERE id = :id');
            $stmt->execute([':id' => $notice_id]);
            set_flash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? 'Notice visibility updated.' : 'Notice not found.');
        } catch (PDOException $e) {
            set_flash('danger', 'Failed to update notice.');
        }
    }
    header('Location: notices.php');
    exit();
}

if ($action === 'delete') {
    $notice_id = (int)($_POST['notice_id'] ?? 0);
    if ($notice_id > 0) {
        try {
            $stmt = $db->prepare('DELETE FROM notices WHERE id = :id');
            $stmt->execute([':id' => $notice_id]);
            set_flash($stmt->rowCount() > 0 ? 'success' : 'warning', $stmt->rowCount() > 0 ? 'Notice deleted.' : 'Notice not found.');
        } catch (PDOException $e) {
            set_flash('danger', 'Failed to delete notice.');
        }
    }
    header('Location: notices.php');
    exit();
}

header('Location: notices.php');
exit();
