-- ============================================================================
-- EduManage Example Data for New Modules & Repaired Relationships
-- Safe, idempotent seed script for both fresh schema.sql installs and existing DBs.
-- Preserves all existing user, student, teacher, and operational records.
-- ============================================================================

USE `school_management_db`;

START TRANSACTION;

-- ----------------------------------------------------------------------------
-- 1. Ensure baseline classes & subjects exist (idempotent via unique keys)
-- ----------------------------------------------------------------------------
INSERT IGNORE INTO `classes` (`class_name`, `section`, `room_no`) VALUES
('Grade 10', 'Sec-A', 'Room 101'),
('Grade 11', 'Sec-A', 'Room 204'),
('Grade 12', 'Sec-A', 'Room 305');

INSERT IGNORE INTO `subjects` (`subject_code`, `subject_name`, `description`) VALUES
('CS-101',   'Computer Science',     'Algorithms, data structures, and object-oriented software design.'),
('MATH-201', 'Applied Mathematics',  'Calculus, linear algebra, and differential equations.'),
('PHY-101',  'Physics',              'Classical mechanics, thermodynamics, and electromagnetism.'),
('ENG-101',  'English Literature',   'Academic writing, critical reading, and world literature.'),
('DB-301',   'Database Systems',     'Relational modeling, normalization, indexing, and SQL queries.');

-- Resolve IDs dynamically instead of assuming hardcoded auto-increment values
SET @admin_uid = (SELECT `id` FROM `users` WHERE `role` = 'admin' ORDER BY `id` ASC LIMIT 1);
SET @t1_id     = (SELECT `id` FROM `teachers` ORDER BY `id` ASC LIMIT 1);
SET @t1_uid    = (SELECT `user_id` FROM `teachers` WHERE `id` = @t1_id LIMIT 1);
SET @s1_id     = (SELECT `id` FROM `students` ORDER BY `id` ASC LIMIT 1);

SET @cls10     = (SELECT `id` FROM `classes` WHERE `class_name` = 'Grade 10' AND `section` = 'Sec-A' LIMIT 1);
SET @cls11     = (SELECT `id` FROM `classes` WHERE `class_name` = 'Grade 11' AND `section` = 'Sec-A' LIMIT 1);
SET @cls12     = (SELECT `id` FROM `classes` WHERE `class_name` = 'Grade 12' AND `section` = 'Sec-A' LIMIT 1);

SET @sub_cs    = (SELECT `id` FROM `subjects` WHERE `subject_code` = 'CS-101' LIMIT 1);
SET @sub_math  = (SELECT `id` FROM `subjects` WHERE `subject_code` = 'MATH-201' LIMIT 1);
SET @sub_phy   = (SELECT `id` FROM `subjects` WHERE `subject_code` = 'PHY-101' LIMIT 1);
SET @sub_eng   = (SELECT `id` FROM `subjects` WHERE `subject_code` = 'ENG-101' LIMIT 1);
SET @sub_db    = (SELECT `id` FROM `subjects` WHERE `subject_code` = 'DB-301' LIMIT 1);

-- Assign class teacher to Grade 10 where currently unassigned
UPDATE `classes`
SET `class_teacher_id` = COALESCE(`class_teacher_id`, @t1_id)
WHERE `id` = @cls10 AND @t1_id IS NOT NULL;

-- Assign subjects to classes cleanly
INSERT IGNORE INTO `class_subjects` (`class_id`, `subject_id`, `teacher_id`)
SELECT @cls10, @sub_cs, @t1_id WHERE @cls10 IS NOT NULL AND @sub_cs IS NOT NULL;

INSERT IGNORE INTO `class_subjects` (`class_id`, `subject_id`, `teacher_id`)
SELECT @cls10, @sub_math, @t1_id WHERE @cls10 IS NOT NULL AND @sub_math IS NOT NULL;

INSERT IGNORE INTO `class_subjects` (`class_id`, `subject_id`, `teacher_id`)
SELECT @cls10, @sub_eng, @t1_id WHERE @cls10 IS NOT NULL AND @sub_eng IS NOT NULL;

INSERT IGNORE INTO `class_subjects` (`class_id`, `subject_id`, `teacher_id`)
SELECT @cls11, @sub_phy, @t1_id WHERE @cls11 IS NOT NULL AND @sub_phy IS NOT NULL;

INSERT IGNORE INTO `class_subjects` (`class_id`, `subject_id`, `teacher_id`)
SELECT @cls12, @sub_db, @t1_id WHERE @cls12 IS NOT NULL AND @sub_db IS NOT NULL;

-- ----------------------------------------------------------------------------
-- 2. Seed sample assignments & submission only if assignments table is empty
-- ----------------------------------------------------------------------------
INSERT INTO `assignments` (`title`, `description`, `class_id`, `subject_id`, `teacher_id`, `created_by`, `due_date`, `status`)
SELECT 'Binary Search Trees & Complexity Analysis',
       'Implement insertion, traversal, and height calculation for a balanced BST and analyze Big-O time complexity.',
       @cls10, @sub_cs, @t1_id, COALESCE(@t1_uid, @admin_uid), DATE_ADD(CURDATE(), INTERVAL 7 DAY), 'Active'
WHERE NOT EXISTS (SELECT 1 FROM `assignments`) AND @cls10 IS NOT NULL AND @sub_cs IS NOT NULL;

INSERT INTO `assignments` (`title`, `description`, `class_id`, `subject_id`, `teacher_id`, `created_by`, `due_date`, `status`)
SELECT 'Linear Algebra Matrix Transformations',
       'Solve problem set 4 on eigenvalues, eigenvectors, and 2D linear transformations.',
       @cls10, @sub_math, @t1_id, COALESCE(@t1_uid, @admin_uid), DATE_ADD(CURDATE(), INTERVAL 10 DAY), 'Active'
WHERE (SELECT COUNT(*) FROM `assignments`) = 1 AND @cls10 IS NOT NULL AND @sub_math IS NOT NULL;

SET @asn1 = (SELECT `id` FROM `assignments` ORDER BY `id` ASC LIMIT 1);

INSERT IGNORE INTO `assignment_submissions` (`assignment_id`, `student_id`, `submission_text`, `marks`, `feedback`, `status`)
SELECT @asn1, @s1_id,
       'Completed BST implementation with in-order/pre-order traversal and O(log n) average complexity proof.',
       94.00, 'Clean code and accurate complexity analysis.', 'Graded'
WHERE @asn1 IS NOT NULL AND @s1_id IS NOT NULL;

-- ----------------------------------------------------------------------------
-- 3. Seed realistic notices / announcements only if notices table is empty
-- ----------------------------------------------------------------------------
INSERT INTO `notices` (`title`, `content`, `target_role`, `priority`, `is_published`, `created_by`)
SELECT 'Academic Calendar & Exam Review',
       'Examination grades are published in the Grade Book. Students may review subject-wise scores and attendance summaries from their portal.',
       'all', 'important', 1, @admin_uid
WHERE NOT EXISTS (SELECT 1 FROM `notices`);

INSERT INTO `notices` (`title`, `content`, `target_role`, `priority`, `is_published`, `created_by`)
SELECT 'Assignment Submission Deadlines',
       'Please ensure all pending coursework assignments are submitted before the due dates listed in your Assignments portal.',
       'student', 'normal', 1, @admin_uid
WHERE (SELECT COUNT(*) FROM `notices`) = 1;

INSERT INTO `notices` (`title`, `content`, `target_role`, `priority`, `is_published`, `created_by`)
SELECT 'Faculty Grading & Attendance Verification Reminder',
       'All faculty members are requested to finalize monthly attendance rosters and review pending student assignment submissions.',
       'teacher', 'urgent', 1, @admin_uid
WHERE (SELECT COUNT(*) FROM `notices`) = 2;

COMMIT;
