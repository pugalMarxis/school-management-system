<?php
$role = $_SESSION['user_role'] ?? 'student';
$current_page = basename($_SERVER['PHP_SELF']);
$username = $_SESSION['username'] ?? 'User';
$avatar_initial = strtoupper(substr($username, 0, 1));

$page_titles = [
    'dashboard.php'       => 'Dashboard Overview',
    'students.php'        => 'Student Directory',
    'teachers.php'        => 'Faculty Directory',
    'classes.php'         => 'Classes & Sections',
    'subjects.php'        => 'Subject Curriculum',
    'fees.php'            => 'Fee Register & Billing',
    'payment_history.php' => 'Payment Transactions',
    'library.php'         => 'Library Vault',
    'timetable.php'       => 'Timetable Matrix',
    'reports.php'         => 'System Analytics',
    'generate_report.php' => 'Report Compiler',
    'attendance.php'      => 'Attendance Tracker',
    'exams.php'           => 'Exam Schedules',
    'results.php'         => 'Grade Book'
];
$active_title = $page_titles[$current_page] ?? 'Workspace';
?>
<div id="sidebar-backdrop"></div>

<div class="border-end" id="sidebar-wrapper">
    <div class="sidebar-heading">
        <a href="../<?php echo $role; ?>/dashboard.php" class="sidebar-brand">
            <span class="sidebar-brand-icon">
                <i class="fa-solid fa-graduation-cap"></i>
            </span>
            <span>
                <span class="sidebar-brand-text">EduManage</span>
                <span class="sidebar-brand-sub">Academic Suite</span>
            </span>
        </a>
    </div>

    <div class="list-group list-group-flush">
        <div class="sidebar-section-label">Overview</div>
        <a href="../<?php echo $role; ?>/dashboard.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'dashboard.php') ? 'active' : ''; ?>">
            <i class="fa-solid fa-chart-pie"></i><span>Dashboard Base</span>
        </a>

        <?php if($role === 'admin'): ?>
            <div class="sidebar-section-label">Academic Core</div>
            <a href="../admin/students.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'students.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-user-graduate"></i><span>Students</span>
            </a>
            <a href="../admin/teachers.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'teachers.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-chalkboard-user"></i><span>Teachers</span>
            </a>
            <a href="../admin/classes.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'classes.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-school"></i><span>Classes</span>
            </a>
            <a href="../admin/subjects.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'subjects.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-book"></i><span>Subjects</span>
            </a>

            <div class="sidebar-section-label">Operations &amp; Finance</div>
            <a href="../admin/fees.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'fees.php' || $current_page == 'payment_history.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-wallet"></i><span>Fee Register</span>
            </a>
            <a href="../admin/library.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'library.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-book-bookmark"></i><span>Library Vault</span>
            </a>
            <a href="../admin/timetable.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'timetable.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-week"></i><span>Timetable Matrix</span>
            </a>
            <a href="../admin/reports.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'reports.php' || $current_page == 'generate_report.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-chart-line"></i><span>System Analytics</span>
            </a>
        <?php endif; ?>

        <?php if($role === 'teacher' || $role === 'admin'): ?>
            <div class="sidebar-section-label">Assessment</div>
            <a href="../admin/attendance.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'attendance.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-clipboard-user"></i><span>Attendance</span>
            </a>
            <a href="../admin/exams.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'exams.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-calendar-days"></i><span>Exam Schedules</span>
            </a>
            <a href="../admin/results.php" class="list-group-item list-group-item-action <?php echo ($current_page == 'results.php') ? 'active' : ''; ?>">
                <i class="fa-solid fa-file-invoice"></i><span>Grade Book (Results)</span>
            </a>
        <?php endif; ?>

        <a href="../logout.php" class="list-group-item list-group-item-action text-danger mt-4">
            <i class="fa-solid fa-right-from-bracket"></i><span>Terminate Session</span>
        </a>
    </div>
</div>

<div id="page-content-wrapper" class="d-flex flex-column">
    <nav class="navbar navbar-expand-lg top-navbar d-flex justify-content-between align-items-center">
        <div class="d-flex align-items-center gap-3">
            <button class="sidebar-toggle-btn" id="menu-toggle" type="button" aria-label="Toggle Sidebar">
                <i class="fa-solid fa-bars-staggered"></i>
            </button>
            <div class="topbar-breadcrumb">
                <span class="topbar-breadcrumb-sub text-capitalize"><?php echo htmlspecialchars($role); ?> Portal</span>
                <h5 class="topbar-page-title"><?php echo htmlspecialchars($active_title); ?></h5>
            </div>
        </div>

        <div class="d-flex align-items-center gap-2">
            <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-3 py-2 d-none d-md-inline-flex align-items-center gap-1 text-capitalize">
                <span class="status-pulse-dot me-1"></span><?php echo htmlspecialchars($role); ?>
            </span>

            <div class="dropdown">
                <button class="profile-pill-btn dropdown-toggle" type="button" id="profileDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <span class="profile-avatar-circle"><?php echo $avatar_initial; ?></span>
                    <span class="d-none d-sm-inline"><?php echo htmlspecialchars($username); ?></span>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="profileDropdown">
                    <li class="px-3 py-2 border-bottom mb-1">
                        <div class="fw-bold small text-dark"><?php echo htmlspecialchars($username); ?></div>
                        <div class="text-muted text-capitalize" style="font-size: 0.75rem;"><?php echo htmlspecialchars($role); ?> Account</div>
                    </li>
                    <li><a class="dropdown-item py-2" href="../<?php echo $role; ?>/dashboard.php"><i class="fa-solid fa-gauge-high me-2 text-primary"></i>Dashboard</a></li>
                    <li><hr class="dropdown-divider my-1"></li>
                    <li><a class="dropdown-item py-2 text-danger" href="../logout.php"><i class="fa-solid fa-power-off me-2"></i>Logout</a></li>
                </ul>
            </div>
        </div>
    </nav>
    <main class="container-fluid">