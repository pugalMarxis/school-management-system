<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    verify_csrf_or_redirect('settings.php');

    $fields = [
        'school_name'     => trim((string)($_POST['school_name'] ?? 'EduManage Academy')),
        'academic_year'   => trim((string)($_POST['academic_year'] ?? '2026-2027')),
        'currency_symbol' => trim((string)($_POST['currency_symbol'] ?? '$')),
        'school_email'    => trim((string)($_POST['school_email'] ?? '')),
        'school_phone'    => trim((string)($_POST['school_phone'] ?? '')),
        'school_address'  => trim((string)($_POST['school_address'] ?? '')),
    ];

    if ($fields['school_name'] === '' || $fields['academic_year'] === '' || $fields['currency_symbol'] === '') {
        set_flash('danger', 'School name, academic year, and currency symbol are required.');
        header('Location: settings.php');
        exit();
    }

    if ($fields['school_email'] !== '' && !filter_var($fields['school_email'], FILTER_VALIDATE_EMAIL)) {
        set_flash('danger', 'Please enter a valid institutional email address.');
        header('Location: settings.php');
        exit();
    }

    try {
        $db->beginTransaction();
        $stmt = $db->prepare('INSERT INTO settings (setting_key, setting_value) VALUES (:k, :v)
                              ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)');
        foreach ($fields as $k => $v) {
            $stmt->execute([':k' => $k, ':v' => $v]);
        }
        $db->commit();
        set_flash('success', 'School settings saved successfully.');
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Settings save error: ' . $e->getMessage());
        set_flash('danger', 'Unable to save school settings.');
    }
    header('Location: settings.php');
    exit();
}

$settings = get_school_settings($db);

include '../includes/header.php';
include '../includes/sidebar.php';
?>

<div class="page-header-bar">
    <div>
        <h4 class="page-header-title">School Settings</h4>
        <p class="page-header-subtitle">Configure institutional identity, academic term metadata, and billing currency.</p>
    </div>
</div>

<?php render_flash(); ?>

<div class="row">
    <div class="col-12 col-lg-8">
        <div class="card bg-white">
            <div class="card-header p-4">
                <h6 class="m-0 fw-bold"><i class="fa-solid fa-sliders text-primary me-2"></i>Institution Configuration</h6>
            </div>
            <div class="card-body p-4">
                <form method="POST">
                    <?php echo csrf_field(); ?>
                    <div class="row g-3 mb-3">
                        <div class="col-md-8">
                            <label class="form-label">School / Institution Name</label>
                            <input type="text" name="school_name" class="form-control" value="<?php echo e($settings['school_name']); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Academic Year</label>
                            <input type="text" name="academic_year" class="form-control" value="<?php echo e($settings['academic_year']); ?>" required>
                        </div>
                    </div>
                    <div class="row g-3 mb-3">
                        <div class="col-md-4">
                            <label class="form-label">Currency Symbol</label>
                            <input type="text" name="currency_symbol" maxlength="5" class="form-control" value="<?php echo e($settings['currency_symbol']); ?>" required>
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Official Email</label>
                            <input type="email" name="school_email" class="form-control" value="<?php echo e($settings['school_email']); ?>">
                        </div>
                        <div class="col-md-4">
                            <label class="form-label">Contact Phone</label>
                            <input type="text" name="school_phone" class="form-control" value="<?php echo e($settings['school_phone']); ?>">
                        </div>
                    </div>
                    <div class="mb-4">
                        <label class="form-label">Campus Address</label>
                        <input type="text" name="school_address" class="form-control" value="<?php echo e($settings['school_address']); ?>">
                    </div>
                    <button type="submit" class="btn btn-primary px-4">Save Settings</button>
                </form>
            </div>
        </div>
    </div>
</div>

<?php include '../includes/footer.php'; ?>
