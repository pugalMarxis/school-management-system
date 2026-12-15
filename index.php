<?php
require_once 'includes/auth.php';

// Redirect if user is already logged in with a valid role
if (isset($_SESSION['user_id'], $_SESSION['user_role'])) {
    $home = dashboard_path_for_role((string)$_SESSION['user_role']);
    if ($home !== null) {
        header('Location: ' . ltrim(str_replace('../', '', $home), '/'));
        exit();
    }
    invalidate_session_and_redirect('index.php', 'Your session role is invalid. Please sign in again.');
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>EduManage Portal - Sign In</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.2/css/all.min.css" rel="stylesheet">

    <style>
        :root {
            --ed-royal: #2563EB;
            --ed-deep: #1746B5;
            --ed-bright: #3B82F6;
            --ed-sky: #60A5FA;
            --ed-light-sky: #DBEAFE;
            --ed-soft-blue: #EFF6FF;
            --ed-navy: #172554;
            --ed-slate: #64748B;
            --ed-gold: #F59E0B;
        }

        body {
            font-family: 'Plus Jakarta Sans', system-ui, -apple-system, sans-serif;
            background: linear-gradient(145deg, #EFF6FF 0%, #DBEAFE 52%, #BFDBFE 100%);
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0;
            padding: 1.25rem;
            overflow-x: hidden;
            position: relative;
            color: var(--ed-navy);
        }

        /* Ambient Soft 3D Studio Orbs */
        .ambient-orb {
            position: fixed;
            border-radius: 50%;
            filter: blur(70px);
            opacity: 0.55;
            z-index: 0;
            pointer-events: none;
            animation: orbDrift 12s ease-in-out infinite alternate;
        }
        .orb-1 {
            width: 420px;
            height: 420px;
            background: #93C5FD;
            top: -120px;
            left: -100px;
        }
        .orb-2 {
            width: 380px;
            height: 380px;
            background: #60A5FA;
            bottom: -110px;
            right: -90px;
            animation-delay: -6s;
        }

        @keyframes orbDrift {
            0% { transform: translate(0, 0) scale(1); }
            100% { transform: translate(28px, 20px) scale(1.06); }
        }

        /* Main Soft 3D Clay Card */
        .login-card {
            background: #FFFFFF;
            border: 1px solid rgba(255, 255, 255, 0.95);
            border-radius: 28px;
            box-shadow:
                0 28px 60px -12px rgba(23, 70, 181, 0.22),
                0 10px 24px -8px rgba(37, 99, 235, 0.12),
                inset 0 2px 0 rgba(255, 255, 255, 0.9);
            overflow: hidden;
            width: 100%;
            max-width: 980px;
            z-index: 1;
            animation: cardEnter 0.55s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        }

        @keyframes cardEnter {
            from { opacity: 0; transform: translateY(18px) scale(0.97); }
            to { opacity: 1; transform: translateY(0) scale(1); }
        }

        /* Left 3D Illustration Panel */
        .login-hero {
            background: linear-gradient(180deg, #EFF6FF 0%, #DBEAFE 100%);
            padding: 2.5rem 2.25rem;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
            position: relative;
            border-right: 1px solid #E5EAF3;
        }

        .hero-brand-pill {
            display: inline-flex;
            align-items: center;
            gap: 0.6rem;
            background: #FFFFFF;
            color: var(--ed-royal);
            padding: 0.45rem 1rem;
            border-radius: 9999px;
            font-size: 0.8125rem;
            font-weight: 700;
            width: fit-content;
            box-shadow: 0 6px 16px -4px rgba(37, 99, 235, 0.18);
        }

        .hero-illustration-wrap {
            position: relative;
            margin: 1.5rem 0;
            border-radius: 22px;
            overflow: hidden;
            box-shadow: 0 18px 36px -10px rgba(23, 70, 181, 0.22);
            border: 3px solid rgba(255, 255, 255, 0.85);
            background: #DBEAFE;
        }

        .hero-illustration-wrap img {
            width: 100%;
            height: auto;
            display: block;
            object-fit: cover;
        }

        .hero-feature-strip {
            background: rgba(255, 255, 255, 0.78);
            backdrop-filter: blur(8px);
            border: 1px solid rgba(255, 255, 255, 0.9);
            border-radius: 16px;
            padding: 0.9rem 1.1rem;
            display: flex;
            align-items: center;
            gap: 0.85rem;
        }

        .hero-feature-icon {
            width: 40px;
            height: 40px;
            border-radius: 12px;
            background: linear-gradient(135deg, var(--ed-bright), var(--ed-deep));
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
            box-shadow: 0 6px 14px -3px rgba(37, 99, 235, 0.4);
        }

        /* Right Form Panel */
        .login-form-wrapper {
            padding: 3.25rem 3rem;
            display: flex;
            flex-direction: column;
            justify-content: center;
            height: 100%;
        }

        .welcome-crown-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            width: 44px;
            height: 44px;
            border-radius: 14px;
            background: #FEF3C7;
            color: var(--ed-gold);
            font-size: 1.2rem;
            margin-bottom: 0.85rem;
            box-shadow: 0 6px 14px -4px rgba(245, 158, 11, 0.35);
        }

        .welcome-title {
            font-size: 1.85rem;
            font-weight: 800;
            color: var(--ed-royal);
            letter-spacing: -0.03em;
            margin-bottom: 0.3rem;
        }

        /* Pill Inputs with Circular Blue Icon Medallions */
        .pill-input-group {
            position: relative;
            display: flex;
            align-items: center;
        }

        .pill-icon-medallion {
            position: absolute;
            left: 8px;
            width: 38px;
            height: 38px;
            border-radius: 50%;
            background: linear-gradient(135deg, var(--ed-bright), var(--ed-royal));
            color: #FFFFFF;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            font-size: 0.9rem;
            box-shadow: 0 4px 10px -2px rgba(37, 99, 235, 0.4);
            z-index: 2;
            pointer-events: none;
            transition: transform 180ms ease;
        }

        .pill-input-group .form-control {
            height: 54px;
            padding-left: 56px;
            padding-right: 48px;
            border-radius: 9999px;
            border: 1.5px solid #E5EAF3;
            background-color: #F8FAFF;
            color: var(--ed-navy);
            font-weight: 500;
            font-size: 0.95rem;
            box-shadow: inset 0 2px 4px rgba(23, 37, 84, 0.03);
            transition: all 200ms ease;
        }

        .pill-input-group .form-control:focus {
            background-color: #FFFFFF;
            border-color: var(--ed-royal);
            box-shadow: 0 0 0 4px rgba(37, 99, 235, 0.14);
        }

        .pill-input-group .form-control:focus ~ .pill-icon-medallion {
            transform: scale(1.06);
        }

        .password-toggle {
            position: absolute;
            right: 16px;
            top: 50%;
            transform: translateY(-50%);
            color: #94A3B8;
            cursor: pointer;
            border: none;
            background: none;
            padding: 4px;
            z-index: 2;
            transition: color 180ms ease;
        }

        .password-toggle:hover {
            color: var(--ed-royal);
        }

        /* Pill Royal Blue CTA */
        .btn-login-pill {
            height: 54px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #3B82F6 0%, #2563EB 55%, #1746B5 100%);
            border: none;
            color: #FFFFFF;
            font-weight: 700;
            font-size: 1rem;
            letter-spacing: 0.01em;
            box-shadow: 0 12px 24px -6px rgba(37, 99, 235, 0.5);
            transition: all 220ms cubic-bezier(0.22, 1, 0.36, 1);
        }

        .btn-login-pill:hover {
            transform: translateY(-2px);
            box-shadow: 0 16px 30px -6px rgba(37, 99, 235, 0.6);
            color: #FFFFFF;
        }

        .btn-login-pill:active {
            transform: translateY(0);
        }

        @media (max-width: 991.98px) {
            .login-form-wrapper {
                padding: 2.25rem 1.75rem;
            }
        }
    </style>
</head>
<body>
    <div class="ambient-orb orb-1"></div>
    <div class="ambient-orb orb-2"></div>

    <div class="login-card">
        <div class="row g-0">
            <!-- Left 3D Educational Illustration Panel -->
            <div class="col-lg-6 login-hero d-none d-lg-flex">
                <div class="hero-brand-pill">
                    <i class="fa-solid fa-graduation-cap"></i>
                    <span>EduManage v2.0</span>
                </div>

                <div class="hero-illustration-wrap">
                    <img src="assets/img/login-hero-3d.jpg" alt="EduManage 3D Academic Illustration">
                </div>

                <div class="hero-feature-strip">
                    <div class="hero-feature-icon">
                        <i class="fa-solid fa-shield-halved"></i>
                    </div>
                    <div>
                        <div class="fw-bold small text-dark">Unified Academic SaaS Portal</div>
                        <div class="text-muted" style="font-size: 0.78rem;">Attendance &bull; Grade Book &bull; Fees &bull; Library</div>
                    </div>
                </div>
            </div>

            <!-- Right Login Form Panel -->
            <div class="col-lg-6">
                <div class="login-form-wrapper">
                    <div class="text-center text-lg-start mb-4">
                        <div class="welcome-crown-badge mx-auto mx-lg-0">
                            <i class="fa-solid fa-crown"></i>
                        </div>
                        <h2 class="welcome-title">Welcome Back</h2>
                        <p class="text-muted small mb-0">Login to continue your academic journey</p>
                    </div>

                    <!-- Session Error / Status Alert -->
                    <?php
                    $alertMsg = $_SESSION['login_error'] ?? $_SESSION['error'] ?? null;
                    $successMsg = $_SESSION['login_success'] ?? $_SESSION['status_msg'] ?? null;
                    unset($_SESSION['login_error'], $_SESSION['error'], $_SESSION['login_success'], $_SESSION['status_msg']);
                    ?>
                    <?php if ($alertMsg): ?>
                        <div class="alert alert-danger alert-dismissible fade show border-0 rounded-4 shadow-sm py-2 px-3 mb-4" role="alert">
                            <div class="d-flex align-items-center gap-2 small fw-semibold">
                                <i class="fa-solid fa-triangle-exclamation"></i>
                                <div><?php echo e($alertMsg); ?></div>
                            </div>
                            <button type="button" class="btn-close small" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php elseif ($successMsg): ?>
                        <div class="alert alert-success alert-dismissible fade show border-0 rounded-4 shadow-sm py-2 px-3 mb-4" role="alert">
                            <div class="d-flex align-items-center gap-2 small fw-semibold">
                                <i class="fa-solid fa-circle-check"></i>
                                <div><?php echo e($successMsg); ?></div>
                            </div>
                            <button type="button" class="btn-close small" data-bs-dismiss="alert" aria-label="Close"></button>
                        </div>
                    <?php endif; ?>

                    <form action="login_process.php" method="POST" id="loginForm">
                        <?php echo csrf_field(); ?>
                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold ms-2 mb-1">Username or Email</label>
                            <div class="pill-input-group">
                                <input type="text" name="username" id="usernameInput" class="form-control" placeholder="Username or Email" required autofocus>
                                <span class="pill-icon-medallion">
                                    <i class="fa-solid fa-user"></i>
                                </span>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label class="form-label text-secondary small fw-bold ms-2 mb-1">Password</label>
                            <div class="pill-input-group">
                                <input type="password" name="password" id="passwordInput" class="form-control" placeholder="Password" required>
                                <span class="pill-icon-medallion">
                                    <i class="fa-solid fa-lock"></i>
                                </span>
                                <button type="button" class="password-toggle" id="togglePasswordBtn" aria-label="Toggle password visibility">
                                    <i class="fa-regular fa-eye" id="togglePasswordIcon"></i>
                                </button>
                            </div>
                        </div>

                        <?php if (is_demo_mode()): ?>
                        <!-- Demo Credentials Quick Fill (Development / Local Demo Mode Only) -->
                        <div class="demo-credentials-box p-3 rounded-4 border bg-light mb-3">
                            <div class="d-flex align-items-center justify-content-between mb-2">
                                <span class="fw-bold text-dark" style="font-size: 0.78rem;"><i class="fa-solid fa-key text-primary me-1"></i> Quick Demo Access</span>
                                <span class="badge bg-primary-subtle text-primary border border-primary-subtle rounded-pill px-2" style="font-size: 0.68rem;">Click to Autofill</span>
                            </div>
                            <div class="d-flex gap-2">
                                <button type="button" class="btn btn-sm btn-outline-primary flex-fill rounded-pill fw-semibold py-1 demo-btn" data-user="admin" data-pass="admin123" style="font-size: 0.78rem;">
                                    <i class="fa-solid fa-user-shield me-1"></i> Admin
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-success flex-fill rounded-pill fw-semibold py-1 demo-btn" data-user="teacher" data-pass="teacher123" style="font-size: 0.78rem;">
                                    <i class="fa-solid fa-chalkboard-user me-1"></i> Teacher
                                </button>
                                <button type="button" class="btn btn-sm btn-outline-info flex-fill rounded-pill fw-semibold py-1 demo-btn" data-user="student" data-pass="student123" style="font-size: 0.78rem;">
                                    <i class="fa-solid fa-user-graduate me-1"></i> Student
                                </button>
                            </div>
                        </div>
                        <?php endif; ?>

                        <button type="submit" class="btn btn-login-pill w-100 mb-3" id="loginSubmitBtn">
                            <span id="loginBtnLabel">Login <i class="fa-solid fa-arrow-right ms-2"></i></span>
                            <span id="loginBtnSpinner" class="d-none">
                                <span class="spinner-border spinner-border-sm me-2" role="status" aria-hidden="true"></span>Signing In...
                            </span>
                        </button>
                    </form>

                    <div class="text-center mt-3">
                        <span class="text-muted" style="font-size: 0.78rem;">
                            &copy; <?php echo date('Y'); ?> EduManage System. All rights reserved.
                        </span>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        const togglePasswordBtn = document.getElementById('togglePasswordBtn');
        const passwordInput = document.getElementById('passwordInput');
        const togglePasswordIcon = document.getElementById('togglePasswordIcon');

        togglePasswordBtn.addEventListener('click', function () {
            const type = passwordInput.getAttribute('type') === 'password' ? 'text' : 'password';
            passwordInput.setAttribute('type', type);
            togglePasswordIcon.classList.toggle('fa-eye');
            togglePasswordIcon.classList.toggle('fa-eye-slash');
        });

        document.getElementById('loginForm').addEventListener('submit', function () {
            document.getElementById('loginSubmitBtn').disabled = true;
            document.getElementById('loginBtnLabel').classList.add('d-none');
            document.getElementById('loginBtnSpinner').classList.remove('d-none');
        });

        document.querySelectorAll('.demo-btn').forEach(btn => {
            btn.addEventListener('click', function () {
                document.getElementById('usernameInput').value = this.dataset.user;
                document.getElementById('passwordInput').value = this.dataset.pass;
                document.getElementById('passwordInput').focus();
            });
        });
    </script>
</body>
</html>