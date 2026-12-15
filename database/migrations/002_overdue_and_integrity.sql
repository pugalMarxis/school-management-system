-- ============================================================================
-- EduManage Migration 002: Library Loan Due Dates & Integrity Hardening
-- Target: MySQL 8.0+ and MariaDB 10.4+ (Preserves all existing records)
-- ============================================================================

USE `school_management_db`;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'book_issues' AND COLUMN_NAME = 'due_date'),
    'SELECT 1',
    'ALTER TABLE `book_issues` ADD COLUMN `due_date` DATE DEFAULT NULL AFTER `issue_date`'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = (SELECT IF(
    EXISTS(SELECT 1 FROM INFORMATION_SCHEMA.STATISTICS WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'book_issues' AND INDEX_NAME = 'idx_book_issues_status'),
    'SELECT 1',
    'ALTER TABLE `book_issues` ADD INDEX `idx_book_issues_status` (`status`)'
));
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Backfill standard 14-day loan due dates for historical records missing due_date
UPDATE `book_issues`
SET `due_date` = DATE_ADD(`issue_date`, INTERVAL 14 DAY)
WHERE `due_date` IS NULL;
