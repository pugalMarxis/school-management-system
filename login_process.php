<?php
require_once 'includes/auth.php';
require_once 'config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

// Verify CSRF token
$submittedToken = $_POST['csrf_token'] ?? '';
$expectedToken  = $_SESSION['csrf_token'] ?? '';
if (empty($expectedToken) || !is_string($submittedToken) || !hash_equals($expectedToken, $submittedToken)) {
    $_SESSION['login_error'] = 'Security verification failed. Please refresh and try again.';
    header('Location: index.php');
    exit();
}

$identifier = trim((string)($_POST['username'] ?? ''));
$password   = (string)($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
    $_SESSION['login_error'] = 'Username/email and password are required.';
    header('Location: index.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

try {
    $query = 'SELECT id, username, email, password, role, status
              FROM users
              WHERE username = :identifier_user OR email = :identifier_email
              LIMIT 1';
    $stmt = $db->prepare($query);
    $stmt->execute([
        ':identifier_user'  => $identifier,
        ':identifier_email' => $identifier,
    ]);
    $user = $stmt->fetch();

    if ($user && password_verify($password, $user['password'])) {
        // Block inactive accounts before establishing session
        if (($user['status'] ?? 'active') !== 'active') {
            $_SESSION['login_error'] = 'This account is inactive. Please contact the school administrator.';
            header('Location: index.php');
            exit();
        }

        // Transparently upgrade password hash if algorithm parameters changed
        if (password_needs_rehash($user['password'], PASSWORD_BCRYPT)) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $upStmt = $db->prepare('UPDATE users SET password = :pwd WHERE id = :id');
            $upStmt->execute([':pwd' => $newHash, ':id' => $user['id']]);
        }

        // Prevent session fixation
        session_regenerate_id(true);
        $_SESSION['csrf_token']    = bin2hex(random_bytes(32));
        $_SESSION['user_id']       = (int)$user['id'];
        $_SESSION['username']      = $user['username'];
        $_SESSION['user_role']     = $user['role'];
        $_SESSION['last_activity'] = time();

        switch ($user['role']) {
            case 'admin':
                header('Location: admin/dashboard.php');
                break;
            case 'teacher':
                header('Location: teacher/dashboard.php');
                break;
            case 'student':
                header('Location: student/dashboard.php');
                break;
            default:
                $_SESSION = [];
                session_destroy();
                session_start();
                $_SESSION['login_error'] = 'Unauthorized system role configuration.';
                header('Location: index.php');
        }
        exit();
    }

    $_SESSION['login_error'] = 'Invalid username/email or password.';
    header('Location: index.php');
    exit();
} catch (PDOException $e) {
    error_log('Authentication error: ' . $e->getMessage());
    $_SESSION['login_error'] = 'Unable to sign in right now. Please try again later.';
    header('Location: index.php');
    exit();
}