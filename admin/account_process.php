<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: accounts.php');
    exit();
}

verify_csrf_or_redirect('accounts.php');
$action = $_GET['action'] ?? '';

if ($action === 'create_admin') {
    $username = trim((string)($_POST['username'] ?? ''));
    $email    = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $password = trim((string)($_POST['password'] ?? ''));

    if ($username === '' || !$email || strlen($password) < 6) {
        set_flash('danger', 'Valid username, email, and password (min 6 characters) are required.');
        header('Location: accounts.php');
        exit();
    }

    try {
        $stmt = $db->prepare("INSERT INTO users (username, password, email, role, status) VALUES (:u, :p, :e, 'admin', 'active')");
        $stmt->execute([
            ':u' => $username,
            ':p' => password_hash($password, PASSWORD_BCRYPT),
            ':e' => $email,
        ]);
        set_flash('success', "Administrator account '{$username}' created.");
    } catch (PDOException $e) {
        set_flash('danger', ((string)$e->getCode() === '23000') ? 'Username or email is already in use.' : 'Failed to create admin account.');
    }
    header('Location: accounts.php');
    exit();
}

if ($action === 'toggle_status') {
    $user_id = (int)($_POST['user_id'] ?? 0);
    if ($user_id <= 0 || $user_id === (int)$_SESSION['user_id']) {
        set_flash('danger', 'You cannot deactivate your own active account.');
        header('Location: accounts.php');
        exit();
    }

    try {
        $db->prepare("UPDATE users SET status = IF(status = 'active', 'inactive', 'active') WHERE id = :id")->execute([':id' => $user_id]);
        set_flash('success', 'User account status updated.');
    } catch (PDOException $e) {
        set_flash('danger', 'Failed to update account status.');
    }
    header('Location: accounts.php');
    exit();
}

if ($action === 'reset_password') {
    $user_id      = (int)($_POST['user_id'] ?? 0);
    $new_password = trim((string)($_POST['new_password'] ?? ''));

    if ($user_id <= 0 || strlen($new_password) < 6) {
        set_flash('danger', 'Password must be at least 6 characters.');
        header('Location: accounts.php');
        exit();
    }

    try {
        $stmt = $db->prepare('UPDATE users SET password = :pwd WHERE id = :id');
        $stmt->execute([
            ':pwd' => password_hash($new_password, PASSWORD_BCRYPT),
            ':id'  => $user_id,
        ]);
        set_flash('success', 'Password updated successfully.');
    } catch (PDOException $e) {
        set_flash('danger', 'Failed to reset password.');
    }
    header('Location: accounts.php');
    exit();
}

header('Location: accounts.php');
exit();
