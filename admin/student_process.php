<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: students.php');
    exit();
}

verify_csrf_or_redirect('students.php');
$action = $_GET['action'] ?? '';

if ($action === 'create') {
    $admission_no   = trim((string)($_POST['admission_no'] ?? ''));
    $name           = trim((string)($_POST['name'] ?? ''));
    $dob            = trim((string)($_POST['dob'] ?? ''));
    $parent_contact = trim((string)($_POST['parent_contact'] ?? ''));
    $address        = trim((string)($_POST['address'] ?? ''));
    $class_id       = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;

    $username    = trim((string)($_POST['username'] ?? ''));
    $email       = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $rawPassword = (string)($_POST['password'] ?? '');

    $pwdErr = validate_password_strength($rawPassword);
    if ($admission_no === '' || $name === '' || !is_valid_date($dob) || $username === '' || !$email || $pwdErr !== null) {
        set_flash('danger', $pwdErr ?? 'Please complete all required fields with a valid birth date, email, and password.');
        header('Location: students.php');
        exit();
    }

    try {
        if ($class_id !== null) {
            $clsCheck = $db->prepare('SELECT 1 FROM classes WHERE id = :cid LIMIT 1');
            $clsCheck->execute([':cid' => $class_id]);
            if (!$clsCheck->fetchColumn()) {
                set_flash('danger', 'Selected class does not exist.');
                header('Location: students.php');
                exit();
            }
        }

        $dupCheck = $db->prepare('SELECT id FROM students WHERE admission_no = :adm LIMIT 1');
        $dupCheck->execute([':adm' => $admission_no]);
        if ($dupCheck->fetch()) {
            set_flash('danger', 'A student with that Admission Number already exists.');
            header('Location: students.php');
            exit();
        }

        $userDup = $db->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
        $userDup->execute([':u' => $username, ':e' => $email]);
        if ($userDup->fetch()) {
            set_flash('danger', 'That username or email address is already in use.');
            header('Location: students.php');
            exit();
        }

        $db->beginTransaction();

        $userStmt = $db->prepare("INSERT INTO users (username, password, email, role, status) VALUES (:username, :password, :email, 'student', 'active')");
        $userStmt->execute([
            ':username' => $username,
            ':password' => password_hash($rawPassword, PASSWORD_BCRYPT),
            ':email'    => $email,
        ]);
        $newUserId = (int)$db->lastInsertId();

        $stuStmt = $db->prepare('INSERT INTO students (user_id, admission_no, name, dob, parent_contact, address, class_id)
                                 VALUES (:user_id, :admission_no, :name, :dob, :parent_contact, :address, :class_id)');
        $stuStmt->execute([
            ':user_id'        => $newUserId,
            ':admission_no'   => $admission_no,
            ':name'           => $name,
            ':dob'            => $dob,
            ':parent_contact' => $parent_contact !== '' ? $parent_contact : null,
            ':address'        => $address !== '' ? $address : null,
            ':class_id'       => $class_id,
        ]);

        $db->commit();
        set_flash('success', "Student '{$name}' enrolled and login account created successfully.");
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Student creation failed: ' . $e->getMessage());
        set_flash('danger', 'Failed to enroll student. Please verify the details and try again.');
    }
    header('Location: students.php');
    exit();
}

if ($action === 'update') {
    $student_id     = (int)($_POST['student_id'] ?? 0);
    $admission_no   = trim((string)($_POST['admission_no'] ?? ''));
    $name           = trim((string)($_POST['name'] ?? ''));
    $dob            = trim((string)($_POST['dob'] ?? ''));
    $parent_contact = trim((string)($_POST['parent_contact'] ?? ''));
    $address        = trim((string)($_POST['address'] ?? ''));
    $class_id       = !empty($_POST['class_id']) ? (int)$_POST['class_id'] : null;
    $rawEmail       = trim((string)($_POST['email'] ?? ''));
    $email          = $rawEmail !== '' ? filter_var($rawEmail, FILTER_VALIDATE_EMAIL) : false;
    $account_status = ($_POST['account_status'] ?? 'active') === 'inactive' ? 'inactive' : 'active';
    $new_password   = (string)($_POST['new_password'] ?? '');

    if ($student_id <= 0 || $admission_no === '' || $name === '' || !is_valid_date($dob)) {
        set_flash('danger', 'Please provide valid student profile details and birth date.');
        header('Location: students.php');
        exit();
    }

    if ($new_password !== '') {
        $pwdErr = validate_password_strength($new_password);
        if ($pwdErr !== null) {
            set_flash('danger', $pwdErr);
            header('Location: students.php');
            exit();
        }
    }

    try {
        if ($class_id !== null) {
            $clsCheck = $db->prepare('SELECT 1 FROM classes WHERE id = :cid LIMIT 1');
            $clsCheck->execute([':cid' => $class_id]);
            if (!$clsCheck->fetchColumn()) {
                set_flash('danger', 'Selected class does not exist.');
                header('Location: students.php');
                exit();
            }
        }

        $existingStmt = $db->prepare('SELECT id, user_id FROM students WHERE id = :id LIMIT 1');
        $existingStmt->execute([':id' => $student_id]);
        $studentRow = $existingStmt->fetch();

        if (!$studentRow) {
            set_flash('danger', 'Student record not found.');
            header('Location: students.php');
            exit();
        }

        $admCheck = $db->prepare('SELECT id FROM students WHERE admission_no = :adm AND id != :id LIMIT 1');
        $admCheck->execute([':adm' => $admission_no, ':id' => $student_id]);
        if ($admCheck->fetch()) {
            set_flash('danger', 'Another student already uses that Admission Number.');
            header('Location: students.php');
            exit();
        }

        $linkedUserId = (int)($studentRow['user_id'] ?? 0);
        if ($linkedUserId > 0) {
            if (!$email) {
                set_flash('danger', 'Please provide a valid email address for the linked portal account.');
                header('Location: students.php');
                exit();
            }
            $emailCheck = $db->prepare('SELECT id FROM users WHERE email = :email AND id != :uid LIMIT 1');
            $emailCheck->execute([':email' => $email, ':uid' => $linkedUserId]);
            if ($emailCheck->fetch()) {
                set_flash('danger', 'That email address is already used by another account.');
                header('Location: students.php');
                exit();
            }
        }

        $db->beginTransaction();

        $updateStmt = $db->prepare('UPDATE students
                                    SET admission_no = :admission_no, name = :name, dob = :dob,
                                        parent_contact = :parent_contact, address = :address, class_id = :class_id
                                    WHERE id = :id');
        $updateStmt->execute([
            ':admission_no'   => $admission_no,
            ':name'           => $name,
            ':dob'            => $dob,
            ':parent_contact' => $parent_contact !== '' ? $parent_contact : null,
            ':address'        => $address !== '' ? $address : null,
            ':class_id'       => $class_id,
            ':id'             => $student_id,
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
            set_flash('success', "Student '{$name}' updated successfully.");
        } else {
            $db->commit();
            if ($rawEmail !== '' || $new_password !== '' || $account_status === 'inactive') {
                set_flash('warning', "Student profile '{$name}' updated, but no portal login is linked yet. Use 'Link Account' to create login credentials.");
            } else {
                set_flash('success', "Student profile '{$name}' updated successfully.");
            }
        }
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Student update failed: ' . $e->getMessage());
        set_flash('danger', 'Failed to update student profile.');
    }
    header('Location: students.php');
    exit();
}

if ($action === 'link_account') {
    $student_id  = (int)($_POST['student_id'] ?? 0);
    $username    = trim((string)($_POST['username'] ?? ''));
    $email       = filter_var(trim((string)($_POST['email'] ?? '')), FILTER_VALIDATE_EMAIL);
    $rawPassword = (string)($_POST['password'] ?? '');
    $pwdErr      = validate_password_strength($rawPassword);

    if ($student_id <= 0 || $username === '' || !$email || $pwdErr !== null) {
        set_flash('danger', $pwdErr ?? 'Please provide a valid username, email, and password.');
        header('Location: students.php');
        exit();
    }

    try {
        $db->beginTransaction();

        $stStmt = $db->prepare('SELECT id, user_id, name FROM students WHERE id = :id FOR UPDATE');
        $stStmt->execute([':id' => $student_id]);
        $stu = $stStmt->fetch();

        if (!$stu) {
            $db->rollBack();
            set_flash('danger', 'Student record not found.');
            header('Location: students.php');
            exit();
        }
        if (!empty($stu['user_id'])) {
            $db->rollBack();
            set_flash('warning', 'This student already has a linked portal account.');
            header('Location: students.php');
            exit();
        }

        $dup = $db->prepare('SELECT id FROM users WHERE username = :u OR email = :e LIMIT 1');
        $dup->execute([':u' => $username, ':e' => $email]);
        if ($dup->fetch()) {
            $db->rollBack();
            set_flash('danger', 'That username or email is already in use.');
            header('Location: students.php');
            exit();
        }

        $uStmt = $db->prepare("INSERT INTO users (username, password, email, role, status) VALUES (:u, :p, :e, 'student', 'active')");
        $uStmt->execute([
            ':u' => $username,
            ':p' => password_hash($rawPassword, PASSWORD_BCRYPT),
            ':e' => $email,
        ]);
        $newUid = (int)$db->lastInsertId();

        $db->prepare('UPDATE students SET user_id = :uid WHERE id = :sid')->execute([':uid' => $newUid, ':sid' => $student_id]);
        $db->commit();
        set_flash('success', "Portal login account '{$username}' linked to '{$stu['name']}'.");
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Student link account error: ' . $e->getMessage());
        set_flash('danger', 'Failed to link student login account.');
    }
    header('Location: students.php');
    exit();
}

if ($action === 'delete') {
    $student_id = (int)($_POST['student_id'] ?? 0);
    if ($student_id <= 0) {
        set_flash('danger', 'Invalid student specified.');
        header('Location: students.php');
        exit();
    }

    try {
        $db->beginTransaction();
        $stmt = $db->prepare('SELECT user_id, name FROM students WHERE id = :id FOR UPDATE');
        $stmt->execute([':id' => $student_id]);
        $student = $stmt->fetch();

        if (!$student) {
            $db->rollBack();
            set_flash('danger', 'Student record not found.');
            header('Location: students.php');
            exit();
        }

        // Prevent deleting students with active library loans or historical financial transactions
        $loanStmt = $db->prepare("SELECT COUNT(*) FROM book_issues WHERE student_id = :sid AND status != 'Returned'");
        $loanStmt->execute([':sid' => $student_id]);
        if ((int)$loanStmt->fetchColumn() > 0) {
            $db->rollBack();
            set_flash('danger', "Cannot delete '{$student['name']}': student has unreturned library book(s). Process book returns or deactivate their account instead.");
            header('Location: students.php');
            exit();
        }

        $payStmt = $db->prepare('SELECT COUNT(*) FROM payments WHERE student_id = :sid');
        $payStmt->execute([':sid' => $student_id]);
        if ((int)$payStmt->fetchColumn() > 0) {
            $db->rollBack();
            set_flash('danger', "Cannot delete '{$student['name']}': financial payment receipts exist in the ledger. Deactivate their portal account instead to preserve audit history.");
            header('Location: students.php');
            exit();
        }

        if (!empty($student['user_id'])) {
            $delUser = $db->prepare("DELETE FROM users WHERE id = :uid AND role = 'student'");
            $delUser->execute([':uid' => (int)$student['user_id']]);
        } else {
            $delStu = $db->prepare('DELETE FROM students WHERE id = :id');
            $delStu->execute([':id' => $student_id]);
        }

        $db->commit();
        set_flash('success', "Student '{$student['name']}' and associated account removed.");
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Student delete failed: ' . $e->getMessage());
        set_flash('danger', 'Unable to delete student record.');
    }
    header('Location: students.php');
    exit();
}

header('Location: students.php');
exit();