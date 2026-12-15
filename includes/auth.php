<?php
/**
 * EduManage Core Security, Session, RBAC, CSRF, Validation, and Utility Helpers
 */

if (!defined('EDUMANAGE_SESSION_TIMEOUT')) {
    define('EDUMANAGE_SESSION_TIMEOUT', 1800); // 30 minutes inactivity timeout
}

if (!defined('EDUMANAGE_ALLOWED_ROLES')) {
    define('EDUMANAGE_ALLOWED_ROLES', ['admin', 'teacher', 'student']);
}

/**
 * Determine whether the current request uses HTTPS.
 */
function is_https_request(): bool {
    if (!empty($_SERVER['HTTPS']) && strtolower((string)$_SERVER['HTTPS']) !== 'off') {
        return true;
    }
    if (isset($_SERVER['SERVER_PORT']) && (int)$_SERVER['SERVER_PORT'] === 443) {
        return true;
    }
    if (!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) && strtolower((string)$_SERVER['HTTP_X_FORWARDED_PROTO']) === 'https') {
        return true;
    }
    return false;
}

/**
 * Emit standard HTTP security headers when headers have not yet been sent.
 */
function send_security_headers(): void {
    if (PHP_SAPI === 'cli' || headers_sent()) {
        return;
    }
    header('X-Frame-Options: SAMEORIGIN');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin-when-cross-origin');
    header('Permissions-Policy: camera=(), microphone=(), geolocation=()');
}

/**
 * Determine whether Quick Demo Credentials autofill should be displayed on login.
 * Controlled via EDUMANAGE_DEMO_MODE env/constant or localhost default when not in production.
 */
function is_demo_mode(): bool {
    if (defined('EDUMANAGE_DEMO_MODE')) {
        return (bool)EDUMANAGE_DEMO_MODE;
    }
    $envDemo = getenv('EDUMANAGE_DEMO_MODE');
    if ($envDemo !== false && $envDemo !== '') {
        return filter_var($envDemo, FILTER_VALIDATE_BOOLEAN);
    }
    $appEnv = strtolower((string)(getenv('APP_ENV') ?: ''));
    if ($appEnv === 'production') {
        return false;
    }
    $host = strtolower((string)($_SERVER['HTTP_HOST'] ?? 'localhost'));
    $hostOnly = explode(':', $host)[0];
    return in_array($hostOnly, ['localhost', '127.0.0.1', '::1'], true);
}

if (PHP_SAPI !== 'cli') {
    send_security_headers();
    if (session_status() === PHP_SESSION_NONE && !headers_sent()) {
        ini_set('session.use_strict_mode', '1');
        session_set_cookie_params([
            'lifetime' => 0,
            'path'     => '/',
            'httponly' => true,
            'samesite' => 'Lax',
            'secure'   => is_https_request(),
        ]);
        session_start();
    }
} elseif (session_status() === PHP_SESSION_NONE && !headers_sent()) {
    @session_start();
}

/**
 * HTML-escape output safely.
 */
function e($value): string {
    return htmlspecialchars((string)($value ?? ''), ENT_QUOTES, 'UTF-8');
}

/**
 * Regenerate session ID and rotate CSRF token on privilege changes (login/password change).
 */
function regenerate_authenticated_session(): void {
    if (session_status() === PHP_SESSION_ACTIVE && !headers_sent()) {
        session_regenerate_id(true);
    }
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

/**
 * Destroy current session cleanly, preserve cookie flags, and redirect to login.
 */
function invalidate_session_and_redirect(string $loginPath, string $message, string $flashKey = 'login_error'): void {
    $_SESSION = [];
    if (ini_get('session.use_cookies') && !headers_sent()) {
        $params = session_get_cookie_params();
        setcookie(
            session_name(),
            '',
            [
                'expires'  => time() - 42000,
                'path'     => $params['path'] ?: '/',
                'domain'   => $params['domain'] ?: '',
                'secure'   => (bool)($params['secure'] ?? false),
                'httponly' => (bool)($params['httponly'] ?? true),
                'samesite' => $params['samesite'] ?: 'Lax',
            ]
        );
    }
    if (session_status() === PHP_SESSION_ACTIVE) {
        session_destroy();
    }
    if (!headers_sent()) {
        session_start();
        if (session_status() === PHP_SESSION_ACTIVE) {
            session_regenerate_id(true);
        }
    }
    $_SESSION[$flashKey] = $message;
    header('Location: ' . $loginPath);
    exit();
}

/**
 * Return dashboard relative path for a validated role.
 */
function dashboard_path_for_role(string $role): ?string {
    return match ($role) {
        'admin'   => '../admin/dashboard.php',
        'teacher' => '../teacher/dashboard.php',
        'student' => '../student/dashboard.php',
        default   => null,
    };
}

/**
 * Check session timeout and active authentication.
 */
function enforce_session_timeout(string $loginPath = '../index.php'): void {
    if (isset($_SESSION['last_activity']) && (time() - (int)$_SESSION['last_activity'] > EDUMANAGE_SESSION_TIMEOUT)) {
        invalidate_session_and_redirect($loginPath, 'Your session expired due to inactivity. Please sign in again.');
    }
    $_SESSION['last_activity'] = time();
}

/**
 * Require authenticated user with one of the allowed roles.
 * Fails closed if DB verification is unavailable or account is inactive/invalid.
 */
function require_role($allowedRoles, ?PDO $db = null, string $loginPath = '../index.php'): void {
    if (!isset($_SESSION['user_id'], $_SESSION['user_role'])) {
        $_SESSION['login_error'] = 'Please sign in to access that page.';
        header('Location: ' . $loginPath);
        exit();
    }

    enforce_session_timeout($loginPath);

    if ($db !== null) {
        try {
            $stmt = $db->prepare('SELECT status, role, username FROM users WHERE id = :id LIMIT 1');
            $stmt->execute([':id' => (int)$_SESSION['user_id']]);
            $u = $stmt->fetch();
            if (
                !$u ||
                ($u['status'] ?? '') !== 'active' ||
                !in_array((string)($u['role'] ?? ''), EDUMANAGE_ALLOWED_ROLES, true)
            ) {
                invalidate_session_and_redirect($loginPath, 'Your account is inactive or no longer available.');
            }
            $_SESSION['username']  = $u['username'];
            $_SESSION['user_role'] = $u['role'];
        } catch (PDOException $e) {
            error_log('Session user verification failed: ' . $e->getMessage());
            invalidate_session_and_redirect($loginPath, 'Unable to verify your session right now. Please sign in again.');
        }
    }

    $currentRole = (string)($_SESSION['user_role'] ?? '');
    $roles = is_array($allowedRoles) ? $allowedRoles : [$allowedRoles];
    if (!in_array($currentRole, $roles, true)) {
        $home = dashboard_path_for_role($currentRole);
        if ($home === null) {
            invalidate_session_and_redirect($loginPath, 'Unauthorized session role. Please sign in again.');
        }
        set_flash('danger', 'Access denied: you do not have permission to view that resource.');
        header('Location: ' . $home);
        exit();
    }
}

/**
 * Login rate-limiting helpers (5 failed attempts per 15-minute window per IP + identifier).
 */
function login_rate_limit_file(string $identifier): string {
    $dir = rtrim(sys_get_temp_dir(), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR . 'edumanage_ratelimit';
    if (!is_dir($dir)) {
        @mkdir($dir, 0700, true);
    }
    $ip = (string)($_SERVER['REMOTE_ADDR'] ?? 'cli');
    $key = hash('sha256', $ip . '|' . strtolower(trim($identifier)));
    return $dir . DIRECTORY_SEPARATOR . $key . '.json';
}

function login_rate_limit_check(string $identifier, int $maxAttempts = 5, int $windowSeconds = 900): ?int {
    $now = time();
    $file = login_rate_limit_file($identifier);
    $fp = @fopen($file, 'c+');
    if ($fp && flock($fp, LOCK_SH)) {
        $raw = stream_get_contents($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
        $data = json_decode((string)$raw, true);
        if (is_array($data) && isset($data['first_attempt'], $data['attempts'])) {
            $elapsed = $now - (int)$data['first_attempt'];
            if ($elapsed < $windowSeconds && (int)$data['attempts'] >= $maxAttempts) {
                return max(1, $windowSeconds - $elapsed);
            }
        }
    } elseif ($fp) {
        fclose($fp);
    }

    $sessKey = 'login_rl_' . hash('sha256', strtolower(trim($identifier)));
    if (isset($_SESSION[$sessKey]) && is_array($_SESSION[$sessKey])) {
        $elapsed = $now - (int)($_SESSION[$sessKey]['first_attempt'] ?? 0);
        if ($elapsed < $windowSeconds && (int)($_SESSION[$sessKey]['attempts'] ?? 0) >= $maxAttempts) {
            return max(1, $windowSeconds - $elapsed);
        }
    }
    return null;
}

function login_rate_limit_record_failure(string $identifier, int $windowSeconds = 900): void {
    $now = time();
    $file = login_rate_limit_file($identifier);
    $fp = @fopen($file, 'c+');
    if ($fp && flock($fp, LOCK_EX)) {
        $raw = stream_get_contents($fp);
        $data = json_decode((string)$raw, true);
        if (!is_array($data) || ($now - (int)($data['first_attempt'] ?? 0)) >= $windowSeconds) {
            $data = ['first_attempt' => $now, 'attempts' => 1];
        } else {
            $data['attempts'] = (int)($data['attempts'] ?? 0) + 1;
        }
        ftruncate($fp, 0);
        rewind($fp);
        fwrite($fp, json_encode($data));
        fflush($fp);
        flock($fp, LOCK_UN);
        fclose($fp);
    } elseif ($fp) {
        fclose($fp);
    }

    $sessKey = 'login_rl_' . hash('sha256', strtolower(trim($identifier)));
    $sData = $_SESSION[$sessKey] ?? null;
    if (!is_array($sData) || ($now - (int)($sData['first_attempt'] ?? 0)) >= $windowSeconds) {
        $_SESSION[$sessKey] = ['first_attempt' => $now, 'attempts' => 1];
    } else {
        $_SESSION[$sessKey]['attempts'] = (int)($sData['attempts'] ?? 0) + 1;
    }
}

function login_rate_limit_clear(string $identifier): void {
    $file = login_rate_limit_file($identifier);
    if (is_file($file)) {
        @unlink($file);
    }
    $sessKey = 'login_rl_' . hash('sha256', strtolower(trim($identifier)));
    unset($_SESSION[$sessKey]);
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
 * Validation & formatting helpers.
 */
function is_valid_date(string $date, string $format = 'Y-m-d'): bool {
    if ($date === '') {
        return false;
    }
    $dt = DateTime::createFromFormat($format, $date);
    return $dt !== false && $dt->format($format) === $date;
}

function parse_valid_time(string $time): ?string {
    $time = trim($time);
    foreach (['H:i:s', 'H:i'] as $fmt) {
        $dt = DateTime::createFromFormat($fmt, $time);
        if ($dt !== false && $dt->format($fmt) === $time) {
            return $dt->format('H:i:s');
        }
    }
    return null;
}

function format_date_safe(?string $date, string $format = 'M d, Y', string $fallback = 'N/A'): string {
    if ($date === null || $date === '' || str_starts_with($date, '0000-00-00')) {
        return $fallback;
    }
    $ts = strtotime($date);
    return $ts !== false ? date($format, $ts) : $fallback;
}

function valid_decimal($value, float $min, float $max, int $scale = 2): ?float {
    if (is_string($value)) {
        $value = trim($value);
    }
    if ($value === '' || $value === null || !is_numeric($value)) {
        return null;
    }
    $num = round((float)$value, $scale);
    if (!is_finite($num) || $num < $min || $num > $max) {
        return null;
    }
    return $num;
}

function validate_password_strength(string $password, int $minLength = 6): ?string {
    if ($password === '' || trim($password) === '') {
        return 'Password cannot be empty or whitespace only.';
    }
    if (strlen($password) < $minLength) {
        return "Password must be at least {$minLength} characters.";
    }
    return null;
}

/**
 * Standardized attendance percentage helper: Present + Late count as attended.
 */
function calculate_attendance_rate(int $present, int $late, int $total, float $emptyDefault = 100.0): float {
    if ($total <= 0) {
        return $emptyDefault;
    }
    return (($present + $late) / $total) * 100.0;
}

/**
 * Check whether a table column exists in the active schema (cached per request).
 */
function table_has_column(PDO $db, string $table, string $column): bool {
    static $cache = [];
    $key = $table . '.' . $column;
    if (array_key_exists($key, $cache)) {
        return $cache[$key];
    }
    try {
        $stmt = $db->prepare('SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = :t AND COLUMN_NAME = :c LIMIT 1');
        $stmt->execute([':t' => $table, ':c' => $column]);
        $cache[$key] = (bool)$stmt->fetchColumn();
    } catch (PDOException $e) {
        $cache[$key] = false;
    }
    return $cache[$key];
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
 * Centralized teacher scoping helpers (class teacher, class_subjects, timetables).
 */
function get_teacher_assigned_classes(PDO $db, int $teacherId): array {
    $stmt = $db->prepare("SELECT DISTINCT c.*
                          FROM classes c
                          LEFT JOIN class_subjects cs ON cs.class_id = c.id
                          LEFT JOIN timetables tt ON tt.class_id = c.id
                          WHERE c.class_teacher_id = :t1 OR cs.teacher_id = :t2 OR tt.teacher_id = :t3
                          ORDER BY c.class_name ASC, c.section ASC");
    $stmt->execute([':t1' => $teacherId, ':t2' => $teacherId, ':t3' => $teacherId]);
    return $stmt->fetchAll();
}

function get_teacher_assigned_subjects(PDO $db, int $teacherId, ?int $classId = null): array {
    if ($classId !== null && $classId > 0) {
        // Include subjects taught by teacher in this class, or all class subjects if they are the class teacher
        $stmt = $db->prepare("SELECT DISTINCT sub.*
                              FROM subjects sub
                              LEFT JOIN class_subjects cs ON cs.subject_id = sub.id AND cs.class_id = :c1
                              LEFT JOIN timetables tt ON tt.subject_id = sub.id AND tt.class_id = :c2
                              LEFT JOIN classes c ON c.id = :c3
                              WHERE cs.teacher_id = :t1
                                 OR tt.teacher_id = :t2
                                 OR (c.class_teacher_id = :t3 AND (cs.id IS NOT NULL OR tt.id IS NOT NULL))
                              ORDER BY sub.subject_name ASC");
        $stmt->execute([
            ':c1' => $classId, ':c2' => $classId, ':c3' => $classId,
            ':t1' => $teacherId, ':t2' => $teacherId, ':t3' => $teacherId,
        ]);
        $rows = $stmt->fetchAll();
        if (!empty($rows)) {
            return $rows;
        }
        // If class teacher of a class with no mapped class_subjects yet, fall back to subjects catalog for that homeroom class
        $ctStmt = $db->prepare('SELECT 1 FROM classes WHERE id = :cid AND class_teacher_id = :tid LIMIT 1');
        $ctStmt->execute([':cid' => $classId, ':tid' => $teacherId]);
        if ($ctStmt->fetchColumn()) {
            return $db->query('SELECT * FROM subjects ORDER BY subject_name ASC')->fetchAll();
        }
        return [];
    }

    $stmt = $db->prepare("SELECT DISTINCT sub.*
                          FROM subjects sub
                          LEFT JOIN class_subjects cs ON cs.subject_id = sub.id
                          LEFT JOIN timetables tt ON tt.subject_id = sub.id
                          LEFT JOIN classes c ON (cs.class_id = c.id OR tt.class_id = c.id)
                          WHERE cs.teacher_id = :t1 OR tt.teacher_id = :t2 OR c.class_teacher_id = :t3
                          ORDER BY sub.subject_name ASC");
    $stmt->execute([':t1' => $teacherId, ':t2' => $teacherId, ':t3' => $teacherId]);
    $rows = $stmt->fetchAll();
    if (!empty($rows)) {
        return $rows;
    }
    // Check if class teacher of any class without subject mappings
    $ctStmt = $db->prepare('SELECT 1 FROM classes WHERE class_teacher_id = :tid LIMIT 1');
    $ctStmt->execute([':tid' => $teacherId]);
    if ($ctStmt->fetchColumn()) {
        return $db->query('SELECT * FROM subjects ORDER BY subject_name ASC')->fetchAll();
    }
    return [];
}

function teacher_can_access_class(PDO $db, int $teacherId, int $classId): bool {
    if ($teacherId <= 0 || $classId <= 0) {
        return false;
    }
    $stmt = $db->prepare("SELECT 1 FROM classes c
                          LEFT JOIN class_subjects cs ON cs.class_id = c.id
                          LEFT JOIN timetables tt ON tt.class_id = c.id
                          WHERE c.id = :cid AND (c.class_teacher_id = :t1 OR cs.teacher_id = :t2 OR tt.teacher_id = :t3)
                          LIMIT 1");
    $stmt->execute([':cid' => $classId, ':t1' => $teacherId, ':t2' => $teacherId, ':t3' => $teacherId]);
    return (bool)$stmt->fetchColumn();
}

function teacher_can_access_class_subject(PDO $db, int $teacherId, int $classId, int $subjectId): bool {
    if ($teacherId <= 0 || $classId <= 0 || $subjectId <= 0) {
        return false;
    }
    $stmt = $db->prepare("SELECT 1 FROM classes c
                          LEFT JOIN class_subjects cs ON cs.class_id = c.id AND cs.subject_id = :s1
                          LEFT JOIN timetables tt ON tt.class_id = c.id AND tt.subject_id = :s2
                          WHERE c.id = :cid
                            AND (c.class_teacher_id = :t1 OR cs.teacher_id = :t2 OR tt.teacher_id = :t3)
                          LIMIT 1");
    $stmt->execute([
        ':s1'  => $subjectId,
        ':s2'  => $subjectId,
        ':cid' => $classId,
        ':t1'  => $teacherId,
        ':t2'  => $teacherId,
        ':t3'  => $teacherId,
    ]);
    return (bool)$stmt->fetchColumn();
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

/**
 * Render clean standalone error page with proper HTTP status code.
 */
function render_error_page(int $statusCode, string $title, string $message, string $backUrl = '../index.php'): void {
    if (!headers_sent()) {
        http_response_code($statusCode);
        header('Content-Type: text/html; charset=UTF-8');
    }
    $safeTitle = e($title);
    $safeMsg   = e($message);
    $safeBack  = e($backUrl);
    echo <<<HTML
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{$statusCode} - {$safeTitle}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
</head>
<body class="bg-light d-flex align-items-center justify-content-center min-vh-100 p-3">
    <div class="card border-0 shadow-sm rounded-4 p-4 p-md-5 text-center" style="max-width: 480px;">
        <div class="display-6 fw-bold text-danger mb-2">{$statusCode}</div>
        <h4 class="fw-bold mb-2">{$safeTitle}</h4>
        <p class="text-muted mb-4">{$safeMsg}</p>
        <a href="{$safeBack}" class="btn btn-primary px-4">Go Back</a>
    </div>
</body>
</html>
HTML;
    exit();
}
