<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: teachers.php');
    exit();
}

verify_csrf_or_redirect('teachers.php');
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    $employee_id            = trim((string)($_POST['employee_id'] ?? ''));
    $name                   = trim((string)($_POST['name'] ?? ''));
    $subject_specialization = trim((string)($_POST['subject_specialization'] ?? ''));
    $contact                = trim((string)($_POST['contact'] ?? ''));

    $username    = trim((string)($_POST['username'] ?? ''));
    $email       = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $rawPassword = (string)($_POST['password'] ?? '');
    $pwdErr      = validate_password_strength($rawPassword);

    if ($employee_id === '' || $name === '' || $username === '' || !$email || $pwdErr !== null) {
        set_flash('danger', $pwdErr ?? 'Please complete all required fields with a valid email and password.');
        header('Location: teachers.php');
        exit();
    }

    try {
        $empDup = $db->prepare('SELECT id FROM teachers WHERE employee_id = :eid LIMIT 1');
        $empDup->execute([':eid' => $employee_id]);
        if ($empDup->fetch()) {
            set_flash('danger', 'A teacher with that Employee ID already exists.');
            header('Location: teachers.php');
            exit();
        }

        $userDup = $db->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
        $userDup->execute([':u' => $username, ':e' => $email]);
        if ($userDup->fetch()) {
            set_flash('danger', 'That username or email address is already in use.');
            header('Location: teachers.php');
            exit();
        }

        $db->beginTransaction();

        $userStmt = $db->prepare("INSERT INTO users (username, password, email, role, status) VALUES (:username, :password, :email, 'teacher', 'active')");
        $userStmt->execute([
            ':username' => $username,
            ':password' => password_hash($rawPassword, PASSWORD_BCRYPT),
            ':email'    => $email,
        ]);
        $lastUserId = (int)$db->lastInsertId();

        $facStmt = $db->prepare('INSERT INTO teachers (user_id, employee_id, name, subject_specialization, contact, email)
                                 VALUES (:user_id, :employee_id, :name, :subject_specialization, :contact, :email)');
        $facStmt->execute([
            ':user_id'                => $lastUserId,
            ':employee_id'            => $employee_id,
            ':name'                   => $name,
            ':subject_specialization' => $subject_specialization !== '' ? $subject_specialization : null,
            ':contact'                => $contact !== '' ? $contact : null,
            ':email'                  => $email,
        ]);

        $db->commit();
        set_flash('success', "Faculty member '{$name}' created and linked to portal login.");
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Teacher creation failed: ' . $e->getMessage());
        set_flash('danger', 'Failed to create faculty account.');
    }
    header('Location: teachers.php');
    exit();
}

if ($action === 'update') {
    $teacher_id             = (int)($_POST['teacher_id'] ?? 0);
    $employee_id            = trim((string)($_POST['employee_id'] ?? ''));
    $name                   = trim((string)($_POST['name'] ?? ''));
    $subject_specialization = trim((string)($_POST['subject_specialization'] ?? ''));
    $contact                = trim((string)($_POST['contact'] ?? ''));
    $rawEmail               = trim((string)($_POST['email'] ?? ''));
    $email                  = $rawEmail !== '' ? filter_var($rawEmail, FILTER_VALIDATE_EMAIL) : false;
    $account_status         = ($_POST['account_status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $new_password           = (string)($_POST['new_password'] ?? '');

    if ($teacher_id <= 0 || $employee_id === '' || $name === '') {
        set_flash('danger', 'Please provide valid teacher details.');
        header('Location: teachers.php');
        exit();
    }

    if ($new_password !== '') {
        $pwdErr = validate_password_strength($new_password);
        if ($pwdErr !== null) {
            set_flash('danger', $pwdErr);
            header('Location: teachers.php');
            exit();
        }
    }

    try {
        $existingStmt = $db->prepare('SELECT id, user_id FROM teachers WHERE id = :id LIMIT 1');
        $existingStmt->execute([':id' => $teacher_id]);
        $teacherRow = $existingStmt->fetch();

        if (!$teacherRow) {
            set_flash('danger', 'Faculty record not found.');
            header('Location: teachers.php');
            exit();
        }

        $empDup = $db->prepare('SELECT id FROM teachers WHERE employee_id = :eid AND id != :id LIMIT 1');
        $empDup->execute([':eid' => $employee_id, ':id' => $teacher_id]);
        if ($empDup->fetch()) {
            set_flash('danger', 'Another faculty member already uses that Employee ID.');
            header('Location: teachers.php');
            exit();
        }

        $linkedUserId = (int)($teacherRow['user_id'] ?? 0);
        if ($linkedUserId > 0) {
            if (!$email) {
                set_flash('danger', 'Please provide a valid email address for the linked portal account.');
                header('Location: teachers.php');
                exit();
            }
            $emailDup = $db->prepare('SELECT id FROM users WHERE email = :email AND id != :uid LIMIT 1');
            $emailDup->execute([':email' => $email, ':uid' => $linkedUserId]);
            if ($emailDup->fetch()) {
                set_flash('danger', 'That email address is already used by another account.');
                header('Location: teachers.php');
                exit();
            }
        } elseif ($rawEmail !== '' && !$email) {
            set_flash('danger', 'Please provide a valid email address.');
            header('Location: teachers.php');
            exit();
        }

        $db->beginTransaction();

        $upstmt = $db->prepare('UPDATE teachers
                                SET employee_id = :employee_id, name = :name,
                                    subject_specialization = :subject_specialization,
                                    contact = :contact, email = :email
                                WHERE id = :id');
        $upstmt->execute([
            ':employee_id'            => $employee_id,
            ':name'                   => $name,
            ':subject_specialization' => $subject_specialization !== '' ? $subject_specialization : null,
            ':contact'                => $contact !== '' ? $contact : null,
            ':email'                  => $email ?: null,
            ':id'                     => $teacher_id,
        ]);

        if ($linkedUserId > 0) {
            if ($new_password !== '') {
                $userUp = $db->prepare('UPDATE users SET email = :email, status = :status, password = :pwd WHERE id = :uid');
                $userUp->execute([
                    ':email'  => $email,
                    ':status' => $account_status,
                    ':pwd'    => password_hash($new_password, PASSWORD_BCRYPT),
                    ':uid'    => $linkedUserId,
                ]);
            } else {
                $userUp = $db->prepare('UPDATE users SET email = :email, status = :status WHERE id = :uid');
                $userUp->execute([
                    ':email'  => $email,
                    ':status' => $account_status,
                    ':uid'    => $linkedUserId,
                ]);
            }
            $db->commit();
            set_flash('success', "Faculty profile '{$name}' updated successfully.");
        } else {
            $db->commit();
            if ($new_password !== '' || $account_status === 'inactive') {
                set_flash('warning', "Faculty profile '{$name}' updated, but no portal login is linked yet. Use 'Link Account' to create login credentials.");
            } else {
                set_flash('success', "Faculty profile '{$name}' updated successfully.");
            }
        }
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Teacher update failed: ' . $e->getMessage());
        set_flash('danger', 'Failed to update faculty profile.');
    }
    header('Location: teachers.php');
    exit();
}

if ($action === 'link_account') {
    $teacher_id  = (int)($_POST['teacher_id'] ?? 0);
    $username    = trim((string)($_POST['username'] ?? ''));
    $email       = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $rawPassword = (string)($_POST['password'] ?? '');
    $pwdErr      = validate_password_strength($rawPassword);

    if ($teacher_id <= 0 || $username === '' || !$email || $pwdErr !== null) {
        set_flash('danger', $pwdErr ?? 'Please provide a valid username, email, and password.');
        header('Location: teachers.php');
        exit();
    }

    try {
        $db->beginTransaction();

        $tStmt = $db->prepare('SELECT id, user_id, name FROM teachers WHERE id = :id FOR UPDATE');
        $tStmt->execute([':id' => $teacher_id]);
        $tRow = $tStmt->fetch();

        if (!$tRow) {
            $db->rollBack();
            set_flash('danger', 'Faculty record not found.');
            header('Location: teachers.php');
            exit();
        }
        if (!empty($tRow['user_id'])) {
            $db->rollBack();
            set_flash('warning', 'This faculty profile already has a linked portal account.');
            header('Location: teachers.php');
            exit();
        }

        $dup = $db->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
        $dup->execute([':u' => $username, ':e' => $email]);
        if ($dup->fetch()) {
            $db->rollBack();
            set_flash('danger', 'That username or email is already in use.');
            header('Location: teachers.php');
            exit();
        }

        $uStmt = $db->prepare("INSERT INTO users (username, password, email, role, status) VALUES (:u, :p, :e, 'teacher', 'active')");
        $uStmt->execute([
            ':u' => $username,
            ':p' => password_hash($rawPassword, PASSWORD_BCRYPT),
            ':e' => $email,
        ]);
        $newUid = (int)$db->lastInsertId();

        $db->prepare('UPDATE teachers SET user_id = :uid, email = :e WHERE id = :tid')->execute([
            ':uid' => $newUid,
            ':e'   => $email,
            ':tid' => $teacher_id,
        ]);
        $db->commit();
        set_flash('success', "Portal login account '{$username}' linked to '{$tRow['name']}'.");
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Teacher link account error: ' . $e->getMessage());
        set_flash('danger', 'Failed to link faculty login account.');
    }
    header('Location: teachers.php');
    exit();
}

if ($action === 'delete') {
    $teacher_id = (int)($_POST['teacher_id'] ?? 0);
    if ($teacher_id <= 0) {
        set_flash('danger', 'Invalid faculty member specified.');
        header('Location: teachers.php');
        exit();
    }

    try {
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT user_id, name FROM teachers WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $teacher_id]);
        $teacher = $stmt->fetch();

        if (!$teacher) {
            $db->rollBack();
            set_flash('danger', 'Faculty record not found.');
            header('Location: teachers.php');
            exit();
        }

        if (!empty($teacher['user_id'])) {
            $delUser = $db->prepare("DELETE FROM users WHERE id = :uid AND role = 'teacher'");
            $delUser->execute([':uid' => (int)$teacher['user_id']]);
        } else {
            $delFac = $db->prepare('DELETE FROM teachers WHERE id = :id');
            $delFac->execute([':id' => $teacher_id]);
        }

        $db->commit();
        set_flash('success', "Faculty member '{$teacher['name']}' removed.");
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Teacher delete failed: ' . $e->getMessage());
        set_flash('danger', 'Unable to remove faculty profile.');
    }
    header('Location: teachers.php');
    exit();
}

header('Location: teachers.php');
exit();