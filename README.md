# EduManage — School Management System

EduManage is a full-stack, role-based School Management System built with **PHP 8 (PDO)**, **MySQL / MariaDB**, **Bootstrap 5**, and **JavaScript**. It provides unified, secure portals for **Administrators**, **Teachers**, and **Students** backed by a normalized relational database schema.

---

## Key Features

### Authentication & Security
- **Role-Based Access Control (RBAC):** Server-side session, role, active-status, and record-ownership enforcement on every protected page and handler (`includes/auth.php`).
- **Secure Password Hashing:** Strict `password_verify()` and `password_hash()` (bcrypt) with `password_needs_rehash()` upgrades and zero hardcoded password fallbacks.
- **CSRF & Session Protection:** Per-session CSRF tokens on all state-changing POST forms, `session_regenerate_id(true)` on login, `HttpOnly` / `SameSite=Lax` cookies, and 30-minute inactivity timeout.
- **1:1 Account-to-Profile Integrity:** Transactional creation/updates ensure every student or teacher account is atomically linked to one user record (`UNIQUE` `user_id` foreign keys) with rollback on failure.

### Administrator Portal
- **Command Center Dashboard:** Live school-wide KPIs (students, faculty, classes, subjects, attendance rate, collected/outstanding fees, library books), recent registrations, announcements, and exams.
- **Student & Faculty Directories:** Enroll/add, view, edit, search, filter by class or account status, reset passwords, activate/deactivate accounts, and safely remove profiles.
- **Classes & Subjects:** Manage classes/sections, assign class teachers, view class student rosters, and assign subjects to classes and teachers (`class_subjects`).
- **Attendance & Grade Book:** Daily class attendance tracking with duplicate-prevention upsert, exam scheduling, and marks entry with automatic grade calculation.
- **Assignments & Notices:** Create class coursework, review/grade student submissions, and publish role-targeted announcements (`all`, `admin`, `teacher`, `student`).
- **Fee Register & Receipts:** Assign fee invoices to individual students, whole classes, or the entire school; record partial/full payments with automatic invoice status updates (`Pending` / `Partial` / `Paid`); and print official receipts.
- **Library Vault:** Manage book inventory (`Available` / `Issued` / `Lost`) and track student book loans and returns.
- **Timetable Matrix:** Build weekly class schedules with automatic class and teacher time-overlap conflict detection.
- **Reports, Accounts & Settings:** Database-aggregated enrollment, exam, attendance, and financial reports, plus admin account management and institutional settings.

### Teacher Portal
- **Dashboard:** Personalized greeting, Employee ID, specialization, assigned class/subject counts, today's teaching schedule, notices, and upcoming exams.
- **Assigned Classes & Timetable:** View assigned classes, subjects, authorized student rosters, and full weekly teaching schedule.
- **Attendance, Exams & Grade Book:** Record attendance and enter/update student marks for assigned classes.
- **Assignments & Profile:** Create coursework for assigned classes, grade student submissions, view notices, and update contact details or password.

### Student Portal
- **Dashboard:** Personalized greeting, Admission No, class/section, attendance rate, exam results, fee balance, active library loans, upcoming assignments, and announcements.
- **Academics & Campus:** Dedicated pages for Attendance History, Exam Results (with percentage & letter grades), Weekly Class Timetable, Assignment Submissions, Fee Invoices & Printable Receipts, Library Loans, Notices, and Profile/Password management.

---

## Technology Stack
- **Backend:** PHP 8.2+ (PDO with prepared statements & transactions)
- **Database:** MySQL 8.0+ / MariaDB 10.4+ (InnoDB, `utf8mb4`)
- **Frontend:** HTML5, CSS3, Bootstrap 5.3, FontAwesome 6, Plus Jakarta Sans, Vanilla ES6 JavaScript
- **Environment:** Fedora Linux + LAMPP / XAMPP (Apache + MariaDB + PHP)

---

## Installation & Setup (Fedora / LAMPP)

### 1. Prerequisites
- LAMPP / XAMPP (Apache, MySQL/MariaDB, PHP 8.x)
- Git (optional, for cloning)

### 2. Clone & Configure
```bash
cd /opt/lampp/htdocs
git clone https://github.com/pugalMarxis/school-management-system.git sms
cd sms
```

Copy the example database configuration if `config/Database.php` is not yet configured:
```bash
cp config/Database.php.example config/Database.php
```
Edit `config/Database.php` with your MySQL host, database name (`school_management_db`), username, and password (do not commit real production credentials).

### 3. Fresh Database Installation
If you are setting up a brand-new database:
```bash
/opt/lampp/bin/mysql -u root -p < database/schema.sql
```
*(Or import `database/schema.sql` via phpMyAdmin.)*

### 4. Upgrading an Existing Database (Data-Preserving Migration)
If you already have an existing `school_management_db` database, **always back it up first**, then run the safe migration script:

```bash
# 1. Create a verified backup
/opt/lampp/bin/mysqldump -u root -p --triggers school_management_db > school_management_db_backup.sql

# 2. Apply the safe upgrade migration (preserves all existing records)
/opt/lampp/bin/mysql -u root -p < database/migrations/001_repair_and_upgrade.sql
```

### 5. Start LAMPP & Open the Application
```bash
sudo /opt/lampp/lampp start
```
Open `http://localhost/sms/` in your browser.

---

## Default Demo Accounts (Development / Fresh Install)

| Role | Username / Email | Password | Portal |
|---|---|---|---|
| **Administrator** | `admin` / `admin@school.com` | `admin123` | Full system management |
| **Teacher** | `teacher` / `teacher@school.com` | `teacher123` | Teaching, attendance, grades, assignments |
| **Student** | `student` / `student@school.com` | `student123` | Personal academics, fees, library, notices |

> **Important:** Change or deactivate demo passwords before deploying to any shared or production environment.

### Creating Additional Accounts
- **Students:** Log in as Admin → **Students** → **Enroll New Student** (creates both the `users` login and `students` profile in a single transaction).
- **Teachers:** Log in as Admin → **Teachers** → **Add Faculty Member** (creates both `users` and `teachers` atomically).
- **Administrators:** Log in as Admin → **User Accounts** → **Create Admin Account**.

---

## Key Architecture Decisions
1. **Canonical Column Naming:** Standardized on the existing database columns (`students.parent_contact`, `students.address`, `teachers.subject_specialization`, `teachers.contact`) and repaired all PHP queries/forms to match, preserving existing data without destructive renames.
2. **Strict 1:1 Profile Relationships:** Added `UNIQUE` indexes on `students.user_id` and `teachers.user_id` with `ON DELETE CASCADE ON UPDATE CASCADE` so a user can never own duplicate profiles and deleting a user leaves no orphan profile.
3. **Normalized Student Fee Ledger:** Kept `fees` as per-student invoices and updated `fee_process.php` to support single-student, whole-class, or school-wide invoice generation while automatically recalculating `fees.status` (`Pending` / `Partial` / `Paid`) on each payment.
4. **Centralized Security Layer:** Consolidated session initialization, timeout checks, RBAC (`require_role`), CSRF verification, flash messaging, output escaping (`e()`), and grade calculation into `includes/auth.php`.

---

## Troubleshooting
- **Database Connection Fault:** Ensure LAMPP MySQL/MariaDB is running (`sudo /opt/lampp/lampp start`) and verify credentials in `config/Database.php`.
- **403 / Redirect to Dashboard:** The user's role does not permit access to that page, or a teacher is attempting to access a class they are not assigned to.
- **Session Expired on Form Submit:** If a form stays open longer than 30 minutes or cookies were cleared, refresh the page to obtain a fresh CSRF token and sign in again.
