-- ============================================================================
-- EduManage Migration 001: Schema Repair, Relationship Integrity & New Modules
-- Target: MariaDB 10.4+ / MySQL 8.0+ (Preserves all existing records)
-- ============================================================================

USE `school_management_db`;

START TRANSACTION;

-- ----------------------------------------------------------------------------
-- 1. Repair `users` table (account status & updated_at tracking)
-- ----------------------------------------------------------------------------
ALTER TABLE `users`
    ADD COLUMN IF NOT EXISTS `status` ENUM('active','inactive') NOT NULL DEFAULT 'active' AFTER `role`,
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`;

-- ----------------------------------------------------------------------------
-- 2. Repair `teachers` table (1:1 user_id constraint + updated_at)
-- ----------------------------------------------------------------------------
ALTER TABLE `teachers`
    ADD COLUMN IF NOT EXISTS `user_id` INT(11) DEFAULT NULL AFTER `id`,
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`;

ALTER TABLE `teachers`
    ADD UNIQUE INDEX IF NOT EXISTS `uk_teachers_user_id` (`user_id`);

-- Ensure foreign key exists cleanly
ALTER TABLE `teachers` DROP FOREIGN KEY IF EXISTS `fk_teachers_users`;
ALTER TABLE `teachers`
    ADD CONSTRAINT `fk_teachers_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- ----------------------------------------------------------------------------
-- 3. Repair `classes` table (unique class+section, optional class_teacher_id)
-- ----------------------------------------------------------------------------
ALTER TABLE `classes`
    ADD COLUMN IF NOT EXISTS `class_teacher_id` INT(11) DEFAULT NULL AFTER `room_no`,
    ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();

ALTER TABLE `classes`
    ADD UNIQUE INDEX IF NOT EXISTS `uk_class_section` (`class_name`, `section`),
    ADD INDEX IF NOT EXISTS `idx_classes_teacher` (`class_teacher_id`);

ALTER TABLE `classes` DROP FOREIGN KEY IF EXISTS `fk_classes_teacher`;
ALTER TABLE `classes`
    ADD CONSTRAINT `fk_classes_teacher` FOREIGN KEY (`class_teacher_id`) REFERENCES `teachers` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ----------------------------------------------------------------------------
-- 4. Repair `students` table (1:1 user_id constraint, cascade delete, updated_at)
-- ----------------------------------------------------------------------------
ALTER TABLE `students`
    ADD COLUMN IF NOT EXISTS `user_id` INT(11) DEFAULT NULL AFTER `id`,
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp() AFTER `created_at`;

ALTER TABLE `students`
    ADD UNIQUE INDEX IF NOT EXISTS `uk_students_user_id` (`user_id`);

ALTER TABLE `students` DROP FOREIGN KEY IF EXISTS `fk_students_users`;
ALTER TABLE `students`
    ADD CONSTRAINT `fk_students_users` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

-- ----------------------------------------------------------------------------
-- 5. Repair `subjects` table
-- ----------------------------------------------------------------------------
ALTER TABLE `subjects`
    ADD COLUMN IF NOT EXISTS `description` VARCHAR(255) DEFAULT NULL AFTER `subject_code`,
    ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();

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

-- Seed class_subjects from existing timetables without duplicating
INSERT IGNORE INTO `class_subjects` (`class_id`, `subject_id`, `teacher_id`)
SELECT `class_id`, `subject_id`, MIN(`teacher_id`)
FROM `timetables`
GROUP BY `class_id`, `subject_id`;

-- ----------------------------------------------------------------------------
-- 7. Repair `attendance` table (add class_id, recorded_by, remarks, unique key)
-- ----------------------------------------------------------------------------
ALTER TABLE `attendance`
    ADD COLUMN IF NOT EXISTS `class_id` INT(11) DEFAULT NULL AFTER `student_id`,
    ADD COLUMN IF NOT EXISTS `recorded_by` INT(11) DEFAULT NULL AFTER `status`,
    ADD COLUMN IF NOT EXISTS `remarks` VARCHAR(255) DEFAULT NULL AFTER `recorded_by`,
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();

-- Backfill class_id from students table for historical records
UPDATE `attendance` a
JOIN `students` s ON a.student_id = s.id
SET a.class_id = s.class_id
WHERE a.class_id IS NULL;

ALTER TABLE `attendance`
    ADD UNIQUE INDEX IF NOT EXISTS `uk_attendance_student_date` (`student_id`, `date`),
    ADD INDEX IF NOT EXISTS `idx_attendance_class_date` (`class_id`, `date`);

ALTER TABLE `attendance` DROP FOREIGN KEY IF EXISTS `fk_attendance_class`;
ALTER TABLE `attendance`
    ADD CONSTRAINT `fk_attendance_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

ALTER TABLE `attendance` DROP FOREIGN KEY IF EXISTS `fk_attendance_recorder`;
ALTER TABLE `attendance`
    ADD CONSTRAINT `fk_attendance_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ----------------------------------------------------------------------------
-- 8. Repair `exams` table (add missing `term`, optional `class_id`, `max_marks`)
-- ----------------------------------------------------------------------------
ALTER TABLE `exams`
    ADD COLUMN IF NOT EXISTS `term` VARCHAR(50) NOT NULL DEFAULT 'General' AFTER `id`,
    ADD COLUMN IF NOT EXISTS `class_id` INT(11) DEFAULT NULL AFTER `date`,
    ADD COLUMN IF NOT EXISTS `max_marks` DECIMAL(5,2) NOT NULL DEFAULT 100.00 AFTER `class_id`,
    ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp();

ALTER TABLE `exams` DROP FOREIGN KEY IF EXISTS `fk_exams_class`;
ALTER TABLE `exams`
    ADD CONSTRAINT `fk_exams_class` FOREIGN KEY (`class_id`) REFERENCES `classes` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ----------------------------------------------------------------------------
-- 9. Repair `results` table (prevent duplicates, track grader)
-- ----------------------------------------------------------------------------
ALTER TABLE `results`
    ADD COLUMN IF NOT EXISTS `entered_by` INT(11) DEFAULT NULL AFTER `max_marks`,
    ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp(),
    ADD COLUMN IF NOT EXISTS `updated_at` TIMESTAMP NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp();

ALTER TABLE `results`
    ADD UNIQUE INDEX IF NOT EXISTS `uk_result_student_exam_subject` (`student_id`, `exam_id`, `subject_id`);

ALTER TABLE `results` DROP FOREIGN KEY IF EXISTS `fk_results_entered_by`;
ALTER TABLE `results`
    ADD CONSTRAINT `fk_results_entered_by` FOREIGN KEY (`entered_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ----------------------------------------------------------------------------
-- 10. Repair `payments` and `fees` tables
-- ----------------------------------------------------------------------------
ALTER TABLE `fees`
    ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp();

ALTER TABLE `payments`
    ADD COLUMN IF NOT EXISTS `student_id` INT(11) DEFAULT NULL AFTER `fee_id`,
    ADD COLUMN IF NOT EXISTS `payment_method` VARCHAR(50) DEFAULT 'Cash' AFTER `payment_date`,
    ADD COLUMN IF NOT EXISTS `reference_no` VARCHAR(50) DEFAULT NULL AFTER `payment_method`,
    ADD COLUMN IF NOT EXISTS `status` VARCHAR(20) NOT NULL DEFAULT 'Completed' AFTER `reference_no`,
    ADD COLUMN IF NOT EXISTS `recorded_by` INT(11) DEFAULT NULL AFTER `status`,
    ADD COLUMN IF NOT EXISTS `created_at` TIMESTAMP NOT NULL DEFAULT current_timestamp();

-- Backfill student_id from fees where missing
UPDATE `payments` p
JOIN `fees` f ON p.fee_id = f.id
SET p.student_id = f.student_id
WHERE p.student_id IS NULL;

ALTER TABLE `payments`
    MODIFY COLUMN `student_id` INT(11) NOT NULL,
    ADD INDEX IF NOT EXISTS `idx_payments_student` (`student_id`);

ALTER TABLE `payments` DROP FOREIGN KEY IF EXISTS `fk_payments_student`;
ALTER TABLE `payments`
    ADD CONSTRAINT `fk_payments_student` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

ALTER TABLE `payments` DROP FOREIGN KEY IF EXISTS `fk_payments_recorder`;
ALTER TABLE `payments`
    ADD CONSTRAINT `fk_payments_recorder` FOREIGN KEY (`recorded_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE;

-- ----------------------------------------------------------------------------
-- 11. Repair `library_books` and `book_issues`
-- ----------------------------------------------------------------------------
ALTER TABLE `library_books`
    ADD UNIQUE INDEX IF NOT EXISTS `uk_library_isbn` (`isbn`);

-- Backfill book_issues.user_id from students if null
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
-- 13. New module: `notices` (Role-targeted announcements)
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

-- ----------------------------------------------------------------------------
-- 14. New module: `settings` (Institution configuration)
-- ----------------------------------------------------------------------------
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

COMMIT;
