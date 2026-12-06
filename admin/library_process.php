<?php
require_once '../includes/auth.php';
require_once '../config/Database.php';

$database = new Database();
$db = $database->getConnection();
require_role('admin', $db);

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Location: library.php');
    exit();
}

verify_csrf_or_redirect('library.php');
$action = $_GET['action'] ?? '';

if ($action === 'add_book') {
    $title  = trim((string)($_POST['title'] ?? ''));
    $author = trim((string)($_POST['author'] ?? ''));
    $isbn   = trim((string)($_POST['isbn'] ?? ''));

    if ($title === '' || $author === '') {
        set_flash('danger', 'Book title and author are required.');
        header('Location: library.php');
        exit();
    }

    try {
        $stmt = $db->prepare("INSERT INTO library_books (title, author, isbn, status) VALUES (:title, :author, :isbn, 'Available')");
        $stmt->execute([
            ':title'  => $title,
            ':author' => $author,
            ':isbn'   => $isbn !== '' ? $isbn : null,
        ]);
        set_flash('success', "Book '{$title}' added to library catalog.");
    } catch (PDOException $e) {
        set_flash('danger', ((string)$e->getCode() === '23000') ? 'A book with that ISBN already exists.' : 'Failed to add book.');
    }
    header('Location: library.php');
    exit();
}

if ($action === 'issue_book') {
    $book_id    = (int)($_POST['book_id'] ?? 0);
    $student_id = (int)($_POST['student_id'] ?? 0);
    $issue_date = trim((string)($_POST['issue_date'] ?? date('Y-m-d')));

    if ($book_id <= 0 || $student_id <= 0 || $issue_date === '') {
        set_flash('danger', 'Please select a valid book, student, and issue date.');
        header('Location: library.php');
        exit();
    }

    try {
        $db->beginTransaction();

        $bookStmt = $db->prepare('SELECT id, status FROM library_books WHERE id = :id FOR UPDATE');
        $bookStmt->execute([':id' => $book_id]);
        $book = $bookStmt->fetch();

        if (!$book || $book['status'] !== 'Available') {
            $db->rollBack();
            set_flash('warning', 'This book is not currently available for checkout.');
            header('Location: library.php');
            exit();
        }

        $stuStmt = $db->prepare('SELECT id, user_id FROM students WHERE id = :sid LIMIT 1');
        $stuStmt->execute([':sid' => $student_id]);
        $student = $stuStmt->fetch();

        if (!$student) {
            $db->rollBack();
            set_flash('danger', 'Selected student record not found.');
            header('Location: library.php');
            exit();
        }

        $issueStmt = $db->prepare("INSERT INTO book_issues (book_id, student_id, user_id, issue_date, status)
                                   VALUES (:book_id, :student_id, :user_id, :issue_date, 'Issued')");
        $issueStmt->execute([
            ':book_id'    => $book_id,
            ':student_id' => $student_id,
            ':user_id'    => $student['user_id'] ?: null,
            ':issue_date' => $issue_date,
        ]);

        $upBook = $db->prepare("UPDATE library_books SET status = 'Issued' WHERE id = :id");
        $upBook->execute([':id' => $book_id]);

        $db->commit();
        set_flash('success', 'Book issued to student successfully.');
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Book issue failed: ' . $e->getMessage());
        set_flash('danger', 'Failed to issue book.');
    }
    header('Location: library.php');
    exit();
}

if ($action === 'return_book') {
    $issue_id = (int)($_POST['issue_id'] ?? 0);

    if ($issue_id <= 0) {
        set_flash('danger', 'Invalid circulation record.');
        header('Location: library.php');
        exit();
    }

    try {
        $db->beginTransaction();

        $issueCheck = $db->prepare('SELECT id, book_id, status FROM book_issues WHERE id = :id FOR UPDATE');
        $issueCheck->execute([':id' => $issue_id]);
        $issueRow = $issueCheck->fetch();

        if (!$issueRow || $issueRow['status'] === 'Returned') {
            $db->rollBack();
            set_flash('warning', 'This loan has already been marked as returned.');
            header('Location: library.php');
            exit();
        }

        $returnStmt = $db->prepare("UPDATE book_issues SET return_date = CURRENT_DATE, status = 'Returned' WHERE id = :id");
        $returnStmt->execute([':id' => $issue_id]);

        $upBook = $db->prepare("UPDATE library_books SET status = 'Available' WHERE id = :bid");
        $upBook->execute([':bid' => (int)$issueRow['book_id']]);

        $db->commit();
        set_flash('success', 'Book returned and marked Available.');
    } catch (PDOException $e) {
        if ($db->inTransaction()) {
            $db->rollBack();
        }
        error_log('Book return failed: ' . $e->getMessage());
        set_flash('danger', 'Failed to process book return.');
    }
    header('Location: library.php');
    exit();
}

if ($action === 'delete_book') {
    $book_id = (int)($_POST['book_id'] ?? 0);
    if ($book_id > 0) {
        try {
            $db->prepare('DELETE FROM library_books WHERE id = :id')->execute([':id' => $book_id]);
            set_flash('success', 'Book removed from catalog.');
        } catch (PDOException $e) {
            error_log('Book delete failed: ' . $e->getMessage());
            set_flash('danger', 'Unable to remove book.');
        }
    }
    header('Location: library.php');
    exit();
}

header('Location: library.php');
exit();