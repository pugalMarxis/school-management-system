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

if ($action === 'toggle') {
    $notice_id = (int)($_POST['notice_id'] ?? 0);
    if ($notice_id > 0) {
        try {
            $db->prepare('UPDATE notices SET is_published = IF(is_published = 1, 0, 1) WHERE id = :id')->execute([':id' => $notice_id]);
            set_flash('success', 'Notice visibility updated.');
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
            $db->prepare('DELETE FROM notices WHERE id = :id')->execute([':id' => $notice_id]);
            set_flash('success', 'Notice deleted.');
        } catch (PDOException $e) {
            set_flash('danger', 'Failed to delete notice.');
        }
    }
    header('Location: notices.php');
    exit();
}

header('Location: notices.php');
exit();
