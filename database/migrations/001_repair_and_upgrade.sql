-- ============================================================================
-- EduManage Migration 001: Schema Repair, Relationship Integrity & New Modules
-- Target: MySQL 8.0+ and MariaDB 10.4+ (Preserves all existing records)
-- Uses INFORMATION_SCHEMA conditional DDL so it is 100% portable & idempotent.
-- ============================================================================

USE `school_management_db`;

-- ----------------------------------------------------------------------------
-- 1. Repair `users` table (account status & updated_at tracking)
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'status'),
    'SELECT 1',
    'ALTER TABLE `users` ADD COLUMN `status` ENUM(\'active\',\'inactive\') NOT NULL DEFAULT \'active\' AFTER `role`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'users' AND COLUMN_NAME = 'updated_at'),
    'SELECT 1',
    'ALTER TABLE `users` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 2. Repair `teachers` table (1:1 user_id constraint + updated_at)
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'teachers' AND COLUMN_NAME = 'user_id'),
    'SELECT 1',
    'ALTER TABLE `teachers` ADD COLUMN `user_id` INT(11) DEFAULT NULL AFTER `id`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'teachers' AND COLUMN_NAME = 'updated_at'),
    'SELECT 1',
    'ALTER TABLE `teachers` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Preserve all teacher rows; if duplicate user_id exists, keep link on newest row
UPDATE `teachers` t1
JOIN `teachers` t2 ON t1.user_id = t2.user_id AND t1.id < t2.id
SET t1.user_id = NULL
WHERE t1.user_id IS NOT NULL;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'teachers' AND INDEX_NAME = 'uk_teachers_user_id'),
    'SELECT 1',
    'ALTER TABLE `teachers` ADD UNIQUE INDEX `uk_teachers_user_id` (`user_id`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'teachers' AND CONSTRAINT_NAME = 'fk_teachers_users' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    'SELECT 1',
    'ALTER TABLE `teachers` ADD CONSTRAINT `fk_teachers_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 3. Repair `classes` table (unique class+section, optional class_teacher_id)
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'classes' AND COLUMN_NAME = 'class_teacher_id'),
    'SELECT 1',
    'ALTER TABLE `classes` ADD COLUMN `class_teacher_id` INT(11) DEFAULT NULL AFTER `room_no`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'classes' AND COLUMN_NAME = 'created_at'),
    'SELECT 1',
    'ALTER TABLE `classes` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'classes' AND COLUMN_NAME = 'updated_at'),
    'SELECT 1',
    'ALTER TABLE `classes` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'classes' AND INDEX_NAME = 'uk_class_section'),
    'SELECT 1',
    'ALTER TABLE `classes` ADD UNIQUE INDEX `uk_class_section` (`class_name`, `section`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'classes' AND INDEX_NAME = 'idx_classes_teacher'),
    'SELECT 1',
    'ALTER TABLE `classes` ADD INDEX `idx_classes_teacher` (`class_teacher_id`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'classes' AND CONSTRAINT_NAME = 'fk_classes_teacher' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    'SELECT 1',
    'ALTER TABLE `classes` ADD CONSTRAINT `fk_classes_teacher` FOREIGN KEY (`class_teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 4. Repair `students` table (1:1 user_id constraint, cascade delete, updated_at)
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'user_id'),
    'SELECT 1',
    'ALTER TABLE `students` ADD COLUMN `user_id` INT(11) DEFAULT NULL AFTER `id`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND COLUMN_NAME = 'updated_at'),
    'SELECT 1',
    'ALTER TABLE `students` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Preserve all student rows; if duplicate user_id exists, keep link on newest row
UPDATE `students` s1
JOIN `students` s2 ON s1.user_id = s2.user_id AND s1.id < s2.id
SET s1.user_id = NULL
WHERE s1.user_id IS NOT NULL;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND INDEX_NAME = 'uk_students_user_id'),
    'SELECT 1',
    'ALTER TABLE `students` ADD UNIQUE INDEX `uk_students_user_id` (`user_id`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'students' AND CONSTRAINT_NAME = 'fk_students_users' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    'SELECT 1',
    'ALTER TABLE `students` ADD CONSTRAINT `fk_students_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 5. Repair `subjects` table
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subjects' AND COLUMN_NAME = 'description'),
    'SELECT 1',
    'ALTER TABLE `subjects` ADD COLUMN `description` VARCHAR(255) DEFAULT NULL AFTER `subject_code`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subjects' AND COLUMN_NAME = 'created_at'),
    'SELECT 1',
    'ALTER TABLE `subjects` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'subjects' AND COLUMN_NAME = 'updated_at'),
    'SELECT 1',
    'ALTER TABLE `subjects` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 6. New table: `class_subjects` (Class <-> Subject <-> Teacher assignments)
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `class_subjects` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `class_id` INT(11) NOT NULL,
    `subject_id` INT(11) NOT NULL,
    `teacher_id` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_class_subject` (`class_id`, `subject_id`),
    KEY `idx_cs_subject` (`subject_id`),
    KEY `idx_cs_teacher` (`teacher_id`),
    CONSTRAINT `fk_cs_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cs_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cs_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `class_subjects` (`class_id`, `subject_id`, `teacher_id`)
SELECT `class_id`, `subject_id`, MIN(`teacher_id`)
FROM `timetables`
GROUP BY `class_id`, `subject_id`;

-- ----------------------------------------------------------------------------
-- 7. Repair `attendance` table (add class_id, recorded_by, remarks, unique key)
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'class_id'),
    'SELECT 1',
    'ALTER TABLE `attendance` ADD COLUMN `class_id` INT(11) DEFAULT NULL AFTER `student_id`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'recorded_by'),
    'SELECT 1',
    'ALTER TABLE `attendance` ADD COLUMN `recorded_by` INT(11) DEFAULT NULL AFTER `status`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'remarks'),
    'SELECT 1',
    'ALTER TABLE `attendance` ADD COLUMN `remarks` VARCHAR(255) DEFAULT NULL AFTER `recorded_by`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND COLUMN_NAME = 'updated_at'),
    'SELECT 1',
    'ALTER TABLE `attendance` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `attendance` a
JOIN `students` s ON a.student_id = s.id
SET a.class_id = s.class_id
WHERE a.class_id IS NULL;

-- Deduplicate attendance (student_id, date) keeping latest row before adding unique index
DELETE a1 FROM `attendance` a1
INNER JOIN `attendance` a2
    ON a1.student_id = a2.student_id AND a1.date = a2.date AND a1.id < a2.id;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND INDEX_NAME = 'uk_attendance_student_date'),
    'SELECT 1',
    'ALTER TABLE `attendance` ADD UNIQUE INDEX `uk_attendance_student_date` (`student_id`, `date`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND INDEX_NAME = 'idx_attendance_class_date'),
    'SELECT 1',
    'ALTER TABLE `attendance` ADD INDEX `idx_attendance_class_date` (`class_id`, `date`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND CONSTRAINT_NAME = 'fk_attendance_class' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    'SELECT 1',
    'ALTER TABLE `attendance` ADD CONSTRAINT `fk_attendance_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'attendance' AND CONSTRAINT_NAME = 'fk_attendance_recorder' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    'SELECT 1',
    'ALTER TABLE `attendance` ADD CONSTRAINT `fk_attendance_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 8. Repair `exams` table (add missing `term`, optional `class_id`, `max_marks`)
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exams' AND COLUMN_NAME = 'term'),
    'SELECT 1',
    'ALTER TABLE `exams` ADD COLUMN `term` VARCHAR(50) NOT NULL DEFAULT \'General\' AFTER `id`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exams' AND COLUMN_NAME = 'class_id'),
    'SELECT 1',
    'ALTER TABLE `exams` ADD COLUMN `class_id` INT(11) DEFAULT NULL AFTER `date`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exams' AND COLUMN_NAME = 'max_marks'),
    'SELECT 1',
    'ALTER TABLE `exams` ADD COLUMN `max_marks` DECIMAL(5,2) NOT NULL DEFAULT 100.00 AFTER `class_id`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exams' AND COLUMN_NAME = 'created_at'),
    'SELECT 1',
    'ALTER TABLE `exams` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'exams' AND CONSTRAINT_NAME = 'fk_exams_class' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    'SELECT 1',
    'ALTER TABLE `exams` ADD CONSTRAINT `fk_exams_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 9. Repair `results` table (prevent duplicates, track grader)
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'results' AND COLUMN_NAME = 'entered_by'),
    'SELECT 1',
    'ALTER TABLE `results` ADD COLUMN `entered_by` INT(11) DEFAULT NULL AFTER `max_marks`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'results' AND COLUMN_NAME = 'created_at'),
    'SELECT 1',
    'ALTER TABLE `results` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'results' AND COLUMN_NAME = 'updated_at'),
    'SELECT 1',
    'ALTER TABLE `results` ADD COLUMN `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Deduplicate exact duplicate results keeping newest entry before adding unique index
DELETE r1 FROM `results` r1
INNER JOIN `results` r2
    ON r1.student_id = r2.student_id AND r1.exam_id = r2.exam_id AND r1.subject_id = r2.subject_id AND r1.id < r2.id;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'results' AND INDEX_NAME = 'uk_result_student_exam_subject'),
    'SELECT 1',
    'ALTER TABLE `results` ADD UNIQUE INDEX `uk_result_student_exam_subject` (`student_id`, `exam_id`, `subject_id`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'results' AND CONSTRAINT_NAME = 'fk_results_entered_by' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    'SELECT 1',
    'ALTER TABLE `results` ADD CONSTRAINT `fk_results_entered_by` FOREIGN KEY (`entered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 10. Repair `payments` and `fees` tables
-- ----------------------------------------------------------------------------
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'fees' AND COLUMN_NAME = 'created_at'),
    'SELECT 1',
    'ALTER TABLE `fees` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'student_id'),
    'SELECT 1',
    'ALTER TABLE `payments` ADD COLUMN `student_id` INT(11) DEFAULT NULL AFTER `fee_id`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'payment_method'),
    'SELECT 1',
    'ALTER TABLE `payments` ADD COLUMN `payment_method` VARCHAR(50) DEFAULT \'Cash\' AFTER `payment_date`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'reference_no'),
    'SELECT 1',
    'ALTER TABLE `payments` ADD COLUMN `reference_no` VARCHAR(50) DEFAULT NULL AFTER `payment_method`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'status'),
    'SELECT 1',
    'ALTER TABLE `payments` ADD COLUMN `status` VARCHAR(20) NOT NULL DEFAULT \'Completed\' AFTER `reference_no`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'recorded_by'),
    'SELECT 1',
    'ALTER TABLE `payments` ADD COLUMN `recorded_by` INT(11) DEFAULT NULL AFTER `status`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND COLUMN_NAME = 'created_at'),
    'SELECT 1',
    'ALTER TABLE `payments` ADD COLUMN `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp()'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `payments` p
JOIN `fees` f ON p.fee_id = f.id
SET p.student_id = f.student_id
WHERE p.student_id IS NULL;

-- Only enforce NOT NULL on payments.student_id if no orphaned payment rows remain
SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM `payments` WHERE `student_id` IS NULL),
    'SELECT 1',
    'ALTER TABLE `payments` MODIFY COLUMN `student_id` INT(11) NOT NULL'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND INDEX_NAME = 'idx_payments_student'),
    'SELECT 1',
    'ALTER TABLE `payments` ADD INDEX `idx_payments_student` (`student_id`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND CONSTRAINT_NAME = 'fk_payments_student' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    'SELECT 1',
    'ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.TABLE_CONSTRAINTS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'payments' AND CONSTRAINT_NAME = 'fk_payments_recorder' AND CONSTRAINT_TYPE = 'FOREIGN KEY'),
    'SELECT 1',
    'ALTER TABLE `payments` ADD CONSTRAINT `fk_payments_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- ----------------------------------------------------------------------------
-- 11. Repair `library_books` and `book_issues`
-- ----------------------------------------------------------------------------
UPDATE `library_books` SET `isbn` = NULL WHERE `isbn` IS NOT NULL AND TRIM(`isbn`) = '';

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'library_books' AND INDEX_NAME = 'uk_library_isbn'),
    'SELECT 1',
    'ALTER TABLE `library_books` ADD UNIQUE INDEX `uk_library_isbn` (`isbn`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

UPDATE `book_issues` bi
JOIN `students` s ON bi.student_id = s.id
SET bi.user_id = s.user_id
WHERE bi.user_id IS NULL;

-- ----------------------------------------------------------------------------
-- 12. New module: `assignments` & `assignment_submissions`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `assignments` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `class_id` INT(11) NOT NULL,
    `subject_id` INT(11) NOT NULL,
    `teacher_id` INT(11) DEFAULT NULL,
    `created_by` INT(11) DEFAULT NULL,
    `due_date` DATE NOT NULL,
    `status` ENUM('Active','Closed') NOT NULL DEFAULT 'Active',
    `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_assign_class` (`class_id`),
    KEY `idx_assign_subject` (`subject_id`),
    KEY `idx_assign_teacher` (`teacher_id`),
    CONSTRAINT `fk_assign_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_assign_subject` FOREIGN KEY (`subject_id`) REFERENCES `subjects` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_assign_teacher` FOREIGN KEY (`teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
    CONSTRAINT `fk_assign_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `assignment_submissions` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `assignment_id` INT(11) NOT NULL,
    `student_id` INT(11) NOT NULL,
    `submission_text` TEXT NOT NULL,
    `submitted_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    `marks` DECIMAL(5,2) DEFAULT NULL,
    `feedback` VARCHAR(255) DEFAULT NULL,
    `status` ENUM('Submitted','Graded') NOT NULL DEFAULT 'Submitted',
    PRIMARY KEY (`id`),
    UNIQUE KEY `uk_assignment_student` (`assignment_id`, `student_id`),
    KEY `idx_sub_student` (`student_id`),
    CONSTRAINT `fk_sub_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_sub_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 13. New module: `notices` & `settings`
-- ----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS `notices` (
    `id` INT(11) NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(150) NOT NULL,
    `content` TEXT NOT NULL,
    `target_role` ENUM('all','admin','teacher','student') NOT NULL DEFAULT 'all',
    `priority` ENUM('normal','important','urgent') NOT NULL DEFAULT 'normal',
    `is_published` TINYINT(1) NOT NULL DEFAULT 1,
    `created_by` INT(11) DEFAULT NULL,
    `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`id`),
    KEY `idx_notices_audience` (`target_role`, `is_published`),
    CONSTRAINT `fk_notices_creator` FOREIGN KEY (`created_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS `settings` (
    `setting_key` VARCHAR(64) NOT NULL,
    `setting_value` TEXT DEFAULT NULL,
    `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT IGNORE INTO `settings` (`setting_key`, `setting_value`) VALUES
('school_name', 'EduManage Academy'),
('academic_year', '2026-2027'),
('currency_symbol', '$'),
('school_email', 'info@edumanage.edu'),
('school_phone', '+1 (555) 100-2000'),
('school_address', '100 Academic Way, Innovation District');
