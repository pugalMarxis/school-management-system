<?php
if (PHP_SAPI !== 'cli' && realpath($_SERVER['SCRIPT_FILENAME'] ?? '') === __FILE__) {
    http_response_code(403);
    exit('Forbidden');
}
$role = in_array((string)($_SESSION['user_role'] ?? ''), ['admin', 'teacher', 'student'], true)
    ? (string)$_SESSION['user_role']
    : 'student';
$current_page = basename($_SERVER['PHP_SELF']);
$current_dir  = basename(dirname($_SERVER['PHP_SELF']));
$username = $_SESSION['username'] ?? 'User';
$avatar_initial = strtoupper(substr($username, 0, 1));
$brandTitle = $schoolName ?? 'EduManage';

$page_titles = [
    'dashboard.php'       => 'Dashboard Overview',
    'students.php'        => 'Student Directory',
    'teachers.php'        => 'Faculty Directory',
    'classes.php'         => 'Classes & Sections',
    'subjects.php'        => 'Subject Curriculum',
    'fees.php'            => 'Fee Register & Billing',
    'payment_history.php' => 'Payment Transactions',
    'fee_receipt.php'     => 'Official Fee Receipt',
    'library.php'         => 'Library Vault',
    'timetable.php'       => 'Timetable Matrix',
    'reports.php'         => 'System Analytics',
    'generate_report.php' => 'Report Compiler',
    'attendance.php'      => 'Attendance Tracker',
    'exams.php'           => 'Exam Schedules',
    'results.php'         => 'Grade Book',
    'assignments.php'     => 'Assignments & Coursework',
    'notices.php'         => 'Notices & Announcements',
    'accounts.php'        => 'User Account Management',
    'settings.php'        => 'School Settings',
    'profile.php'         => 'My Profile & Security',
];
$active_title = $page_titles[$current_page] ?? 'Workspace';
?>
<div id="sidebar-backdrop"></div>

<div class="border-end" id="sidebar-wrapper">
    <div class="sidebar-heading">
        <a href="../<?php echo e($role); ?>/dashboard.php" class="sidebar-brand">
            <span class="sidebar-brand-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </span>
            <span>
                <span class="sidebar-brand-text"><?php echo e($brandTitle); ?></span>
                <span class="sidebar-brand-sub">Academic Suite</span>
            </span>
        </a>
    </div>

    <div class="list-group list-group-flush">
        <div class="sidebar-section-label">Overview</div>
        <a href="../<?php echo e($role); ?>/dashboard.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-chart-pie"></i><span>Dashboard</span>
        </a>

        <?php if ($role === 'admin'): ?>
            <div class="sidebar-section-label">Academic Core</div>
            <a href="../admin/students.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'students.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-user-graduate"></i><span>Students</span>
            </a>
            <a href="../admin/teachers.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'teachers.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-chalkboard-user"></i><span>Teachers</span>
            </a>
            <a href="../admin/classes.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'classes.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-school"></i><span>Classes</span>
            </a>
            <a href="../admin/subjects.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'subjects.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-book"></i><span>Subjects</span>
            </a>

            <div class="sidebar-section-label">Assessment &amp; Learning</div>
            <a href="../admin/attendance.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'attendance.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-clipboard-user"></i><span>Attendance</span>
            </a>
            <a href="../admin/exams.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'exams.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-days"></i><span>Exam Schedules</span>
            </a>
            <a href="../admin/results.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'results.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-file-invoice"></i><span>Grade Book</span>
            </a>
            <a href="../admin/assignments.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'assignments.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-list-check"></i><span>Assignments</span>
            </a>

            <div class="sidebar-section-label">Operations &amp; Finance</div>
            <a href="../admin/fees.php" class="list-group-item list-group-item-action <?php echo in_array($current_page, ['fees.php', 'payment_history.php', 'fee_receipt.php'], true) ? 'active' : ''; ?>">
                <i class="fa-solid fa-wallet"></i><span>Fee Register</span>
            </a>
            <a href="../admin/library.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'library.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-book-bookmark"></i><span>Library Vault</span>
            </a>
            <a href="../admin/timetable.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'timetable.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-week"></i><span>Timetable Matrix</span>
            </a>
            <a href="../admin/notices.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'notices.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-bullhorn"></i><span>Notices</span>
            </a>
            <a href="../admin/reports.php" class="list-group-item list-group-item-action <?php echo in_array($current_page, ['reports.php', 'generate_report.php'], true) ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-line"></i><span>Reports &amp; Analytics</span>
            </a>

            <div class="sidebar-section-label">Administration</div>
            <a href="../admin/accounts.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'accounts.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-users-gear"></i><span>User Accounts</span>
            </a>
            <a href="../admin/settings.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'settings.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-sliders"></i><span>School Settings</span>
            </a>

        <?php elseif ($role === 'teacher'): ?>
            <div class="sidebar-section-label">Teaching</div>
            <a href="../teacher/classes.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'classes.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-school"></i><span>Assigned Classes</span>
            </a>
            <a href="../teacher/timetable.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'timetable.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-week"></i><span>My Timetable</span>
            </a>
            <a href="../admin/attendance.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'attendance.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-clipboard-user"></i><span>Attendance</span>
            </a>
            <a href="../admin/exams.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'exams.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-days"></i><span>Exam Schedules</span>
            </a>
            <a href="../admin/results.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'results.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-file-invoice"></i><span>Grade Book</span>
            </a>
            <a href="../teacher/assignments.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'assignments.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-list-check"></i><span>Assignments</span>
            </a>

            <div class="sidebar-section-label">Campus</div>
            <a href="../teacher/notices.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'notices.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-bullhorn"></i><span>Notices</span>
            </a>
            <a href="../teacher/profile.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'profile.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-id-badge"></i><span>My Profile</span>
            </a>

        <?php else: ?>
            <div class="sidebar-section-label">Academics</div>
            <a href="../student/attendance.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'attendance.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-clipboard-check"></i><span>Attendance</span>
            </a>
            <a href="../student/results.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'results.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-award"></i><span>Exam Results</span>
            </a>
            <a href="../student/timetable.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'timetable.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-week"></i><span>Class Timetable</span>
            </a>
            <a href="../student/assignments.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'assignments.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-list-check"></i><span>Assignments</span>
            </a>

            <div class="sidebar-section-label">Campus &amp; Account</div>
            <a href="../student/fees.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'fees.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-wallet"></i><span>Fees &amp; Payments</span>
            </a>
            <a href="../student/library.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'library.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-book-bookmark"></i><span>Library Loans</span>
            </a>
            <a href="../student/notices.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'notices.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-bullhorn"></i><span>Notices</span>
            </a>
            <a href="../student/profile.php" class="list-group-item list-group-item-action <?php echo ($current_page === 'profile.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-id-card"></i><span>My Profile</span>
            </a>
        <?php endif; ?>

        <form action="../logout.php" method="POST" class="mt-4">
            <?php echo csrf_field(); ?>
            <button type="submit" class="list-group-item list-group-item-action text-danger w-100 text-start">
                <i class="fa-solid fa-right-from-bracket"></i><span>Sign Out</span>
            </button>
        </form>
    </div>
</div>

<div id="page-content-wrapper" class="d-flex flex-column">
    <nav class="navbar navbar-expand-lg top-navbar d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <button class="sidebar-toggle-btn" id="menu-toggle" type="button" aria-label="Toggle Sidebar">
                <i class="fa-solid fa-bars-staggered"></i>
            </button>
            <div class="topbar-breadcrumb">
                <span class="topbar-breadcrumb-sub text-capitalize"><?php echo e($role); ?> Portal</span>
                <h5 class="topbar-page-title"><?php echo e($active_title); ?></h5>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 d-none d-md-inline-flex align-items-center gap-1 text-capitalize">
                <span class="status-pulse-dot me-1"></span><?php echo e($role); ?>
            </span>

            <div class="dropdown">
                <button class="profile-pill-btn dropdown-toggle" type="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="profile-avatar-circle"><?php echo e($avatar_initial); ?></span>
                    <span class="d-none d-sm-inline"><?php echo e($username); ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
                    <li class="px-3 py-2 border-bottom mb-1">
                        <div class="fw-bold small text-dark"><?php echo e($username); ?></div>
                        <div class="text-muted text-capitalize" style="font-size: 0.75rem;"><?php echo e($role); ?> Account</div>
                    </li>
                    <li><a class="dropdown-item py-2" href="../<?php echo e($role); ?>/dashboard.php"><i class="fa-solid fa-gauge-high me-2 text-primary"></i>Dashboard</a></li>
                    <li><a class="dropdown-item py-2" href="../<?php echo e($role); ?>/profile.php"><i class="fa-solid fa-user-gear me-2 text-primary"></i>My Profile</a></li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li>
                        <form action="../logout.php" method="POST" class="m-0">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="dropdown-item py-2 text-danger w-100 text-start"><i class="fa-solid fa-power-off me-2"></i>Logout</button>
                        </form>
                    </li>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container-fluid">