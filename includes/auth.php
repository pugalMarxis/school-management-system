<?php
/**
 * EduManage Core Security, Session, RBAC, CSRF, and Utility Helpers
 */

if (session_status() === PHP_SESSION_NONE) {
    ini_set('session.use_strict_mode', '1');
    session_set_cookie_params([
        'lifetime' => 0,
        'path'     => '/',
        'httponly' => true,
        'samesite' => 'Lax',
    ]);
    session_start();
}

const EDUMANAGE_SESSION_TIMEOUT = 1800; // 30 minutes inactivity timeout

/**
 * HTML-escape output safely.
 */
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Check session timeout and active authentication.
 */
function enforce_session_timeout(string $loginPath = '../index.php'): void {
    if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity'] > EDUMANAGE_SESSION_TIMEOUT)) {
        $_SESSION = [];
        session_destroy();
        session_start();
        $_SESSION['login_error'] = 'Your session expired due to inactivity. Please sign in again.';
        header('Location: ' . $loginPath);
        exit();
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Require authenticated user with one of the allowed roles.
 * Also checks DB account status when $db is provided.
 */
function require_role($allowedRoles, ?PDO $db = null, string $loginPath = '../index.php'): void {
    if (!isset($_SESSION['user_id'], $_SESSION['user_role'])) {
        $_SESSION['login_error'] = 'Please sign in to access that page.';
        header('Location: ' . $loginPath);
        exit();
    }

    enforce_session_timeout($loginPath);

    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    if (!in_array($_SESSION['user_role'], $roles, true)) {
        $home = match ($_SESSION['user_role']) {
            'admin'   => '../admin/dashboard.php',
            'teacher' => '../teacher/dashboard.php',
            default   => '../student/dashboard.php',
        };
        set_flash('danger', 'Access denied: you do not have permission to view that resource.');
        header('Location: ' . $home);
        exit();
    }

    if ($db !== null) {
        try {
            $stmt = $db->prepare('SELECT status, role, username FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => (int)$_SESSION['user_id']]);
            $u = $stmt->fetch();
            if (!$u || $u['status'] !== 'active') {
                $_SESSION = [];
                session_destroy();
                session_start();
                $_SESSION['login_error'] = 'Your account is inactive or no longer available.';
                header('Location: ' . $loginPath);
                exit();
            }
            $_SESSION['username'] = $u['username'];
            $_SESSION['user_role'] = $u['role'];
        } catch (PDOException $e) {
            error_log('Session user verification failed: ' . $e->getMessage());
        }
    }
}

/**
 * Generate or return the per-session CSRF token.
 */
function csrf_token(): string {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

/**
 * Return hidden CSRF input field HTML.
 */
function csrf_field(): string {
    return '<input type="hidden" name="csrf_token" value="' . e(csrf_token()) . '">';
}

/**
 * Verify submitted CSRF token and redirect on failure.
 */
function verify_csrf_or_redirect(string $redirectUrl): void {
    $submitted = $_POST['csrf_token'] ?? '';
    $expected  = $_SESSION['csrf_token'] ?? '';
    if (empty($expected) || !is_string($submitted) || !hash_equals($expected, $submitted)) {
        set_flash('danger', 'Security verification failed (invalid or expired form token). Please try again.');
        header('Location: ' . $redirectUrl);
        exit();
    }
}

/**
 * Flash message helpers (escaped automatically on render).
 */
function set_flash(string $type, string $message): void {
    $_SESSION['flash'] = [
        'type'    => $type,
        'message' => $message,
    ];
    // Keep backward-compatible status_msg cleared
    unset($_SESSION['status_msg']);
}

function render_flash(): void {
    if (!empty($_SESSION['flash'])) {
        $type = $_SESSION['flash']['type'] ?? 'info';
        $msg  = $_SESSION['flash']['message'] ?? '';
        unset($_SESSION['flash']);
    } elseif (!empty($_SESSION['status_msg'])) {
        $type = 'info';
        $msg  = (string)$_SESSION['status_msg'];
        unset($_SESSION['status_msg']);
    } else {
        return;
    }

    $allowed = ['success', 'danger', 'warning', 'info', 'primary'];
    if (!in_array($type, $allowed, true)) {
        $type = 'info';
    }

    $icon = match ($type) {
        'success' => 'fa-circle-check',
        'danger'  => 'fa-triangle-exclamation',
        'warning' => 'fa-circle-exclamation',
        default   => 'fa-circle-info',
    };

    echo '<div class="alert alert-' . e($type) . ' alert-dismissible fade show" role="alert">';
    echo '<i class="fa-solid ' . e($icon) . ' me-2"></i>' . e($msg);
    echo '<button type="button" class="btn-close" data-bs-dismiss="alert" aria-label="Close"></button>';
    echo '</div>';
}

/**
 * Fetch and cache school settings.
 */
function get_school_settings(PDO $db): array {
    static $cached = null;
    if ($cached !== null) {
        return $cached;
    }
    $defaults = [
        'school_name'     => 'EduManage Academy',
        'academic_year'   => '2026-2027',
        'currency_symbol' => '$',
        'school_email'    => 'info@edumanage.edu',
        'school_phone'    => '+1 (555) 100-2000',
        'school_address'  => '100 Academic Way',
    ];
    try {
        $rows = $db->query('SELECT setting_key, setting_value FROM settings')->fetchAll();
        foreach ($rows as $row) {
            $defaults[$row['setting_key']] = $row['setting_value'];
        }
    } catch (PDOException $e) {
        error_log('Settings fetch fallback: ' . $e->getMessage());
    }
    $cached = $defaults;
    return $cached;
}

function get_setting(PDO $db, string $key, string $default = ''): string {
    $all = get_school_settings($db);
    return (string)($all[$key] ?? $default);
}

/**
 * Profile lookup helpers.
 */
function get_student_by_user(PDO $db, int $userId): ?array {
    $stmt = $db->prepare('SELECT s.*, c.class_name, c.section, c.room_no, u.username, u.email, u.status AS account_status
                          FROM students s
                          JOIN users u ON s.user_id = u.id
                          LEFT JOIN classes c ON s.class_id = c.id
                          WHERE s.user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

function get_teacher_by_user(PDO $db, int $userId): ?array {
    $stmt = $db->prepare('SELECT t.*, u.username, u.email AS account_email, u.status AS account_status
                          FROM teachers t
                          JOIN users u ON t.user_id = u.id
                          WHERE t.user_id = :uid LIMIT 1');
    $stmt->execute([':uid' => $userId]);
    $row = $stmt->fetch();
    return $row ?: null;
}

/**
 * Compute percentage, letter grade, label, and Bootstrap badge class.
 */
function calculate_grade(float $marks, float $maxMarks): array {
    $pct = $maxMarks > 0 ? ($marks / $maxMarks) * 100.0 : 0.0;
    if ($pct >= 90) {
        return ['percentage' => $pct, 'letter' => 'A+', 'label' => 'Distinction', 'badge' => 'success'];
    } elseif ($pct >= 80) {
        return ['percentage' => $pct, 'letter' => 'A', 'label' => 'Excellent', 'badge' => 'success'];
    } elseif ($pct >= 70) {
        return ['percentage' => $pct, 'letter' => 'B+', 'label' => 'Very Good', 'badge' => 'primary'];
    } elseif ($pct >= 60) {
        return ['percentage' => $pct, 'letter' => 'B', 'label' => 'Credit Pass', 'badge' => 'primary'];
    } elseif ($pct >= 50) {
        return ['percentage' => $pct, 'letter' => 'C', 'label' => 'Satisfactory', 'badge' => 'warning'];
    } elseif ($pct >= 40) {
        return ['percentage' => $pct, 'letter' => 'D', 'label' => 'Pass', 'badge' => 'warning'];
    }
    return ['percentage' => $pct, 'letter' => 'F', 'label' => 'Fail', 'badge' => 'danger'];
}

/**
 * Fetch published notices visible to a role.
 */
function get_notices_for_role(PDO $db, string $role, int $limit = 5): array {
    $stmt = $db->prepare("SELECT n.*, u.username AS author_name
                          FROM notices n
                          LEFT JOIN users u ON n.created_by = u.id
                          WHERE n.is_published = 1 AND (n.target_role = 'all' OR n.target_role = :role)
                          ORDER BY FIELD(n.priority, 'urgent', 'important', 'normal'), n.created_at DESC
                          LIMIT :lim");
    $stmt->bindValue(':role', $role, PDO::PARAM_STR);
    $stmt->bindValue(':lim', $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}
