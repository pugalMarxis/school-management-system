<?php
require_once 'includes/auth.php';
require_once 'config/Database.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: index.php');
    exit();
}

verify_csrf_or_redirect('index.php');

$identifier = trim((string)($_POST['username'] ?? ''));
$password   = (string)($_POST['password'] ?? '');

if ($identifier === '' || $password === '') {
    $_SESSION['login_error'] = 'Username/email and password are required.';
    header('Location: index.php');
    exit();
}

$retryAfter = login_rate_limit_check($identifier);
if ($retryAfter !== null) {
    $mins = (int)ceil($retryAfter / 60);
    $_SESSION['login_error'] = "Too many failed login attempts. Please wait {$mins} minute(s) and try again.";
    header('Location: index.php');
    exit();
}

$database = new Database();
$db = $database->getConnection();

// Constant dummy bcrypt hash so missing-user responses take comparable verification time
$dummyHash = '$2y$12$abcdefghijklmnopqrstuuABCDEFGHIJKLMNOPQRSTUVWXYZ01234';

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

    $hashToCheck = $user ? (string)$user['password'] : $dummyHash;
    $passwordOk  = password_verify($password, $hashToCheck);

    if ($user && $passwordOk) {
        if (($user['status'] ?? 'active') !== 'active') {
            login_rate_limit_record_failure($identifier);
            $_SESSION['login_error'] = 'This account is inactive. Please contact the school administrator.';
            header('Location: index.php');
            exit();
        }

        if (!in_array((string)$user['role'], EDUMANAGE_ALLOWED_ROLES, true)) {
            $_SESSION['login_error'] = 'Unauthorized system role configuration.';
            header('Location: index.php');
            exit();
        }

        if (password_needs_rehash($user['password'], PASSWORD_BCRYPT)) {
            $newHash = password_hash($password, PASSWORD_BCRYPT);
            $upStmt = $db->prepare('UPDATE users SET password = :pwd WHERE id = :id');
            $upStmt->execute([':pwd' => $newHash, ':id' => (int)$user['id']]);
        }

        login_rate_limit_clear($identifier);
        regenerate_authenticated_session();
        $_SESSION['user_id']       = (int)$user['id'];
        $_SESSION['username']      = $user['username'];
        $_SESSION['user_role']     = $user['role'];
        $_SESSION['last_activity'] = time();

        $target = match ($user['role']) {
            'admin'   => 'admin/dashboard.php',
            'teacher' => 'teacher/dashboard.php',
            default   => 'student/dashboard.php',
        };
        header('Location: ' . $target);
        exit();
    }

    login_rate_limit_record_failure($identifier);
    $_SESSION['login_error'] = 'Invalid username/email or password.';
    header('Location: index.php');
    exit();
} catch (PDOException $e) {
    error_log('Authentication error: ' . $e->getMessage());
    $_SESSION['login_error'] = 'Unable to sign in right now. Please try again later.';
    header('Location: index.php');
    exit();
}