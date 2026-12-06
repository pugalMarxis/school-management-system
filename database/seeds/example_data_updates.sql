-- ============================================================================
-- EduManage Example Data for New Modules & Repaired Relationships
-- Safe, idempotent seed script that preserves all existing user/student/teacher data.
-- ============================================================================

USE `school_management_db`;

START TRANSACTION;

-- ----------------------------------------------------------------------------
-- 1. Assign rooms and class teachers to existing classes (only where NULL)
-- ----------------------------------------------------------------------------
UPDATE `classes` SET `room_no` = COALESCE(`room_no`, 'Room 101'), `class_teacher_id` = COALESCE(`class_teacher_id`, 3) WHERE `id` = 1;
UPDATE `classes` SET `room_no` = COALESCE(`room_no`, 'Room 204'), `class_teacher_id` = COALESCE(`class_teacher_id`, 2) WHERE `id` = 2;
UPDATE `classes` SET `room_no` = COALESCE(`room_no`, 'Room 305'), `class_teacher_id` = COALESCE(`class_teacher_id`, 1) WHERE `id` = 3;

-- ----------------------------------------------------------------------------
-- 2. Add syllabus descriptions to existing subjects (only where NULL)
-- ----------------------------------------------------------------------------
UPDATE `subjects` SET `description` = 'Algorithms, data structures, and object-oriented software design.' WHERE `id` = 1 AND `description` IS NULL;
UPDATE `subjects` SET `description` = 'Calculus, linear algebra, and differential equations.' WHERE `id` = 2 AND `description` IS NULL;
UPDATE `subjects` SET `description` = 'Classical mechanics, thermodynamics, and electromagnetism.' WHERE `id` = 3 AND `description` IS NULL;
UPDATE `subjects` SET `description` = 'Academic writing, critical reading, and world literature.' WHERE `id` = 4 AND `description` IS NULL;
UPDATE `subjects` SET `description` = 'Relational modeling, normalization, indexing, and SQL queries.' WHERE `id` = 5 AND `description` IS NULL;

-- Ensure English Literature is assigned in class_subjects too
INSERT IGNORE INTO `class_subjects` (`class_id`, `subject_id`, `teacher_id`) VALUES
(1, 4, 3),
(2, 4, 2),
(3, 4, 1);

-- ----------------------------------------------------------------------------
-- 3. Set proper academic terms on existing exams
-- ----------------------------------------------------------------------------
UPDATE `exams` SET `term` = 'Mid-Term'   WHERE `id` = 1 AND `term` = 'General';
UPDATE `exams` SET `term` = 'Final Term' WHERE `id` = 2 AND `term` = 'General';

-- ----------------------------------------------------------------------------
-- 4. Seed realistic assignments & student submissions (only if empty)
-- ----------------------------------------------------------------------------
INSERT INTO `assignments` (`id`, `title`, `description`, `class_id`, `subject_id`, `teacher_id`, `created_by`, `due_date`, `status`)
SELECT 1, 'Binary Search Trees & Complexity Analysis',
       'Implement insertion, traversal, and height calculation for a balanced BST and analyze Big-O time complexity.',
       3, 1, 1, 11, '2026-12-18', 'Active'
WHERE NOT EXISTS (SELECT 1 FROM `assignments` WHERE `id` = 1);

INSERT INTO `assignments` (`id`, `title`, `description`, `class_id`, `subject_id`, `teacher_id`, `created_by`, `due_date`, `status`)
SELECT 2, 'Relational Schema Normalization (1NF to 3NF)',
       'Normalize the provided unnormalized invoice dataset into 3NF tables with primary and foreign key definitions.',
       3, 5, 1, 11, '2026-12-22', 'Active'
WHERE NOT EXISTS (SELECT 1 FROM `assignments` WHERE `id` = 2);

INSERT INTO `assignments` (`id`, `title`, `description`, `class_id`, `subject_id`, `teacher_id`, `created_by`, `due_date`, `status`)
SELECT 3, 'Newtonian Mechanics Lab Report',
       'Submit your force-acceleration experimental measurements, error analysis, and velocity-time plots.',
       1, 3, 3, 4, '2026-12-20', 'Active'
WHERE NOT EXISTS (SELECT 1 FROM `assignments` WHERE `id` = 3);

INSERT INTO `assignments` (`id`, `title`, `description`, `class_id`, `subject_id`, `teacher_id`, `created_by`, `due_date`, `status`)
SELECT 4, 'Linear Algebra Matrix Transformations',
       'Solve problem set 4 on eigenvalues, eigenvectors, and 2D linear transformations.',
       2, 2, 2, 3, '2026-12-15', 'Active'
WHERE NOT EXISTS (SELECT 1 FROM `assignments` WHERE `id` = 4);

INSERT IGNORE INTO `assignment_submissions` (`assignment_id`, `student_id`, `submission_text`, `marks`, `feedback`, `status`) VALUES
(1, 1, 'Completed BST implementation with in-order/pre-order traversal and O(log n) average complexity proof.', 94.00, 'Clean code and accurate complexity analysis.', 'Graded'),
(1, 2, 'Submitted balanced AVL/BST traversal benchmarks and unit test output.', 97.50, 'Excellent edge-case handling.', 'Graded'),
(2, 1, 'Normalized schema into Students, Invoices, and LineItems in 3NF with ER diagram.', NULL, NULL, 'Submitted'),
(3, 3, 'Attached lab measurements for 5 trial masses and calculated net acceleration.', NULL, NULL, 'Submitted'),
(4, 4, 'Completed all 6 eigenvalue problems and transformation proofs.', 91.00, 'Well-structured derivations.', 'Graded');

-- ----------------------------------------------------------------------------
-- 5. Seed realistic notices / announcements (only if empty)
-- ----------------------------------------------------------------------------
INSERT INTO `notices` (`id`, `title`, `content`, `target_role`, `priority`, `is_published`, `created_by`)
SELECT 1, 'Winter Semester Academic Calendar & Exam Review',
       'Final Semester Examination grades are now published in the Grade Book. Students may review subject-wise scores and attendance summaries from their portal.',
       'all', 'important', 1, 2
WHERE NOT EXISTS (SELECT 1 FROM `notices` WHERE `id` = 1);

INSERT INTO `notices` (`id`, `title`, `content`, `target_role`, `priority`, `is_published`, `created_by`)
SELECT 2, 'Assignment Submission Deadlines for December',
       'Please ensure all pending December coursework assignments are submitted before the due dates listed in your Assignments portal.',
       'student', 'normal', 1, 2
WHERE NOT EXISTS (SELECT 1 FROM `notices` WHERE `id` = 2);

INSERT INTO `notices` (`id`, `title`, `content`, `target_role`, `priority`, `is_published`, `created_by`)
SELECT 3, 'Faculty Grading & Attendance Verification Reminder',
       'All faculty members are requested to finalize December attendance rosters and review pending student assignment submissions by Friday.',
       'teacher', 'urgent', 1, 2
WHERE NOT EXISTS (SELECT 1 FROM `notices` WHERE `id` = 3);

INSERT INTO `notices` (`id`, `title`, `content`, `target_role`, `priority`, `is_published`, `created_by`)
SELECT 4, 'Library Book Return Notice',
       'Students with active library book loans are reminded to return or renew borrowed volumes before the end of the term.',
       'student', 'normal', 1, 2
WHERE NOT EXISTS (SELECT 1 FROM `notices` WHERE `id` = 4);

COMMIT;
