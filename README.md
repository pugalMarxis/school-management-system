# EduManage — School Management System

A full-stack, role-based **School Management System** built with **PHP 8 (PDO)**, **MySQL / MariaDB**, **Bootstrap 5**, and **Vanilla JavaScript**. EduManage unifies academic, administrative, and financial workflows across dedicated **Administrator**, **Teacher**, and **Student** portals backed by an 18-table relational database schema.

---

## Table of Contents

- [Overview & Portals](#overview--portals)
- [Technology Stack](#technology-stack)
- [Project Structure](#project-structure)
- [Database Architecture](#database-architecture)
- [Security & Access Control](#security--access-control)
- [Installation & Setup (Fedora / LAMPP)](#installation--setup-fedora--lampp)
- [Upgrading an Existing Database](#upgrading-an-existing-database)
- [Database Backup & Restore](#database-backup--restore)
- [Default Demo Accounts](#default-demo-accounts)
- [User & Account Provisioning](#user--account-provisioning)
- [Grading Scale](#grading-scale)
- [Key Architectural Decisions](#key-architectural-decisions)
- [Troubleshooting](#troubleshooting)
- [License](#license)

---

## Overview & Portals

### Administrator Portal (`admin/`)
- **Command Center Dashboard (`dashboard.php`):** Live institutional metrics (enrolled students, active faculty, classes & subjects, institutional attendance rate, fees collected, outstanding balances, library inventory), recent student registrations, published announcements, and scheduled exams.
- **Student Registry (`students.php`, `student_process.php`):** Atomic student enrollment (creating linked `users` and `students` records in one transaction), profile inspection modal, class & status filtering, account status/email/password synchronization, and safe deletion.
- **Faculty Directory (`teachers.php`, `teacher_process.php`):** Atomic teacher account creation, specialization & contact management, assigned-class counts, status filtering, and profile/account updates.
- **Class & Section Management (`classes.php`, `class_process.php`):** Define unique class-section pairs, assign rooms and class teachers, and inspect class student rosters.
- **Subject Curriculum (`subjects.php`, `subject_process.php`):** Create/edit subjects and link classes, subjects, and instructors via `class_subjects`.
- **Attendance Tracking (`attendance.php`, `attendance_process.php`):** Record daily class attendance (`Present`, `Late`, `Absent`) with optional remarks and duplicate-prevention upserts (`UNIQUE (student_id, date)`).
- **Examinations & Grade Book (`exams.php`, `exam_process.php`, `results.php`, `results_process.php`):** Schedule term-based exams, record marks with server-side `0 <= marks <= max_marks` validation, and compute percentages and letter grades.
- **Coursework & Assignments (`assignments.php`, `assignment_process.php`):** Publish assignments by class/subject, toggle availability (`Active` / `Closed`), review student submissions, and record marks and feedback.
- **Fee Register & Receipts (`fees.php`, `fee_process.php`, `payment_history.php`, `fee_receipt.php`):** Generate per-student invoices (individually, by class, or school-wide), record partial or full payments with automatic invoice status transitions (`Pending` → `Partial` → `Paid`), and print official receipts (`REC-TXN-XXXXX`).
- **Library Vault (`library.php`, `library_process.php`):** Maintain book inventory (`Available`, `Issued`, `Lost`), track student book checkouts with row-level locking, and process returns.
- **Timetable Matrix (`timetable.php`, `timetable_process.php`):** Schedule weekly class slots (`Monday`–`Saturday`) with server-side overlap detection preventing class and teacher double-booking.
- **Notices & Announcements (`notices.php`, `notice_process.php`):** Publish announcements targeted by audience (`all`, `admin`, `teacher`, `student`) and priority (`normal`, `important`, `urgent`).
- **Reports & Analytics (`reports.php`, `generate_report.php`):** Database-aggregated revenue/receivables, attendance rate, enrollment by class, exam averages, and printable monthly attendance and grade reports.
- **Administration & Settings (`accounts.php`, `account_process.php`, `settings.php`, `profile.php`):** Manage administrator accounts, toggle account active/inactive status, reset passwords, configure institution metadata (`school_name`, `academic_year`, `currency_symbol`, contact info), and update personal admin credentials.

### Teacher Portal (`teacher/` + scoped assessment pages)
- **Faculty Dashboard (`teacher/dashboard.php`):** Personalized greeting, Employee ID, specialization, assigned class/subject counts, today's teaching schedule, notices, upcoming exams, and recent assignments.
- **Assigned Classes & Rosters (`teacher/classes.php`):** View assigned classes, subjects, and student rosters (enforced server-side against `class_teacher_id`, `class_subjects`, and `timetables`).
- **My Weekly Timetable (`teacher/timetable.php`):** Weekly schedule grid of assigned lectures and rooms.
- **Attendance, Exams & Grade Book (`admin/attendance.php`, `admin/exams.php`, `admin/results.php`):** Teacher-scoped attendance marking, exam scheduling, and marks entry restricted to assigned classes.
- **Assignments (`teacher/assignments.php`):** Create coursework for assigned classes, toggle status, and grade student submissions.
- **Notices & Profile (`teacher/notices.php`, `teacher/profile.php`):** Read faculty/school announcements, update contact/email details, and change password.

### Student Portal (`student/`)
- **Student Dashboard (`student/dashboard.php`):** Personalized greeting, admission number, class/section, attendance rate, exam count, fee balance due, active library loans, latest results, upcoming assignments, class timetable preview, and announcements.
- **Attendance History (`student/attendance.php`):** Summary counts (`Present`, `Late`, `Absent`, attendance %) and full daily attendance history.
- **Exam Results (`student/results.php`):** Complete subject-wise exam marks, percentages, letter grades, and overall average.
- **Class Timetable (`student/timetable.php`):** Full weekly schedule for the student's assigned class.
- **Assignments (`student/assignments.php`):** View class assignments, submit or update coursework text while `Active`, and view grades/feedback.
- **Fees & Receipts (`student/fees.php`, `admin/fee_receipt.php`):** View personal invoices, paid/remaining balances, payment history, and printable official receipts (with strict ownership verification).
- **Library Loans (`student/library.php`):** Track borrowed books, issue/return dates, and loan status.
- **Notices & Profile (`student/notices.php`, `student/profile.php`):** Read student/school notices, update parent contact, address, and email, and change password.

---

## Technology Stack

| Layer | Technology |
|---|---|
| **Backend** | PHP 8.2+ (PDO with `ATTR_ERRMODE => ERRMODE_EXCEPTION`, `ATTR_EMULATE_PREPARES => false`) |
| **Database** | MySQL 8.0+ / MariaDB 10.4+ (InnoDB, `utf8mb4_unicode_ci`) |
| **Frontend** | HTML5, CSS3 (`assets/css/style.css`), Bootstrap 5.3.2, FontAwesome 6.4.2, Plus Jakarta Sans, Vanilla ES6 JS (`assets/js/main.js`) |
| **Server Stack** | Apache + MariaDB + PHP (LAMPP / XAMPP on Fedora Linux) |

---

## Project Structure

```text
sms/
├── index.php                      # Login page (with CSRF protection & optional demo autofill)
├── login_process.php              # Credential verification, active-status check, session regeneration
├── logout.php                     # Secure session destruction & cookie cleanup
├── LICENSE                        # MIT License
├── README.md                      # Project documentation
├── config/
│   ├── Database.php               # Active PDO database connection class (not for production secrets)
│   └── Database.php.example       # Template database configuration file
├── database/
│   ├── schema.sql                 # Complete clean-installation SQL schema (18 tables + defaults)
│   ├── migrations/
│   │   └── 001_repair_and_upgrade.sql  # Data-preserving schema repair & module upgrade script
│   └── seeds/
│       └── example_data_updates.sql    # Idempotent sample data for classes, exams, assignments & notices
├── includes/
│   ├── auth.php                   # Session config, timeout, RBAC, CSRF, escaping, grading & settings helpers
│   ├── header.php                 # Shared authenticated HTML head & layout wrapper
│   ├── sidebar.php                # Role-aware navigation sidebar & top bar
│   └── footer.php                 # Shared footer & JS asset includes
├── assets/
│   ├── css/style.css              # Central EduManage design system stylesheet
│   ├── js/main.js                 # Sidebar toggle, alert auto-dismiss, form validation & confirmations
│   └── img/login-hero-3d.jpg      # Login illustration asset
├── admin/                         # Administrator modules & shared scoped assessment handlers
│   ├── dashboard.php
│   ├── students.php / student_process.php
│   ├── teachers.php / teacher_process.php
│   ├── classes.php / class_process.php
│   ├── subjects.php / subject_process.php
│   ├── attendance.php / attendance_process.php
│   ├── exams.php / exam_process.php
│   ├── results.php / results_process.php
│   ├── assignments.php / assignment_process.php
│   ├── fees.php / fee_process.php / payment_history.php / fee_receipt.php
│   ├── library.php / library_process.php
│   ├── timetable.php / timetable_process.php
│   ├── notices.php / notice_process.php
│   ├── reports.php / generate_report.php
│   ├── accounts.php / account_process.php
│   ├── settings.php
│   └── profile.php
├── teacher/                       # Teacher portal pages
│   ├── dashboard.php
│   ├── classes.php
│   ├── timetable.php
│   ├── assignments.php
│   ├── notices.php
│   └── profile.php
└── student/                       # Student portal pages
    ├── dashboard.php
    ├── attendance.php
    ├── results.php
    ├── timetable.php
    ├── assignments.php
    ├── fees.php
    ├── library.php
    ├── notices.php
    └── profile.php
```

---

## Database Architecture

The `school_management_db` database consists of **18 InnoDB tables** using UTF-8 (`utf8mb4`):

| Domain | Tables | Key Constraints & Relationships |
|---|---|---|
| **Auth & Profiles** | `users`, `students`, `teachers` | `users.username` & `users.email` are `UNIQUE`; `users.status` (`active`/`inactive`); `students.user_id` and `teachers.user_id` enforce strict **1:1** links (`UNIQUE` + `FOREIGN KEY ... ON DELETE CASCADE`); `students.admission_no` and `teachers.employee_id` are `UNIQUE`. |
| **Academics** | `classes`, `subjects`, `class_subjects`, `timetables` | `classes` enforces `UNIQUE (class_name, section)` and optional `class_teacher_id` (`ON DELETE SET NULL`); `subjects.subject_code` is `UNIQUE`; `class_subjects` enforces `UNIQUE (class_id, subject_id)`. |
| **Assessment** | `attendance`, `exams`, `results`, `assignments`, `assignment_submissions` | `attendance` enforces `UNIQUE (student_id, date)`; `results` enforces `UNIQUE (student_id, exam_id, subject_id)`; `assignment_submissions` enforces `UNIQUE (assignment_id, student_id)`. |
| **Finance & Library** | `fees`, `payments`, `library_books`, `book_issues` | `fees` tracks per-student invoices (`Pending`/`Partial`/`Paid`); `payments` links both `fee_id` and `student_id`; `library_books.isbn` is `UNIQUE`; `book_issues` links `book_id`, `student_id`, and `user_id`. |
| **System** | `notices`, `settings` | `notices` stores role-targeted announcements; `settings` stores key-value institutional configuration. |

---

## Security & Access Control

All security primitives are centralized in `includes/auth.php` and enforced on the server:
- **Password Security:** Passwords are hashed with `PASSWORD_BCRYPT` via `password_hash()` and verified strictly with `password_verify()` (with transparent `password_needs_rehash()` upgrades). There are no hardcoded fallback passwords.
- **Session Hardening:** `session.use_strict_mode=1`, `HttpOnly` and `SameSite=Lax` cookie attributes, `session_regenerate_id(true)` on login, and a **30-minute inactivity timeout** (`EDUMANAGE_SESSION_TIMEOUT = 1800`).
- **Role & Status Enforcement:** Every protected page and processor calls `require_role(..., $db)`, validating both the session role and live `users.status === 'active'` in the database.
- **Record Ownership:**
  - Students can only read their own attendance, grades, assignments, library loans, fees, and receipts (`fee_receipt.php` returns HTTP `403` on cross-student access).
  - Teachers can only view rosters, take attendance, create assignments, and enter marks for classes assigned to them.
- **CSRF & XSS Protection:** Every state-changing `POST` action requires a per-session `csrf_token` validated via `hash_equals()`. All dynamic HTML output is escaped with `e()` (`htmlspecialchars(..., ENT_QUOTES, 'UTF-8')`).
- **SQL Injection Protection:** All database queries use PDO prepared statements with native prepares (`ATTR_EMULATE_PREPARES => false`).

---

## Installation & Setup (Fedora / LAMPP)

### 1. Prerequisites
- Fedora Linux (or compatible Linux distribution) with **LAMPP / XAMPP** installed under `/opt/lampp`
- PHP 8.2+ with `pdo_mysql` extension enabled
- MySQL / MariaDB server running

### 2. Clone & Configure Database Connection
```bash
cd /opt/lampp/htdocs
git clone https://github.com/pugalMarxis/school-management-system.git sms
cd sms
```

If `config/Database.php` is not yet set up for your environment:
```bash
cp config/Database.php.example config/Database.php
```
Update `$host`, `$db_name` (`school_management_db`), `$username`, and `$password` in `config/Database.php`. Never commit real production credentials.

### 3. Fresh Database Installation
For a brand-new installation, import the master schema:
```bash
/opt/lampp/bin/mysql -u root -p < database/schema.sql
```
*(Alternatively, import `database/schema.sql` via phpMyAdmin at `http://localhost/phpmyadmin`.)*

*(Optional)* Load sample academic data (class teacher assignments, syllabus descriptions, assignments, submissions, and notices):
```bash
/opt/lampp/bin/mysql -u root -p < database/seeds/example_data_updates.sql
```

### 4. Start LAMPP Services & Launch
```bash
sudo /opt/lampp/lampp start
```
Navigate to `http://localhost/sms/` in your browser.

---

## Upgrading an Existing Database

If you already have an existing `school_management_db` database from an earlier version, **do not drop your database**. Back it up first and run the idempotent migration script, which repairs missing columns/constraints/tables while preserving all existing student, teacher, user, and operational records:

```bash
# 1. Create a backup first
/opt/lampp/bin/mysqldump -u root -p --triggers school_management_db > school_management_db_backup.sql

# 2. Run the data-preserving migration
/opt/lampp/bin/mysql -u root -p < database/migrations/001_repair_and_upgrade.sql

# 3. (Optional) Populate sample data for the new assignments & notices modules
/opt/lampp/bin/mysql -u root -p < database/seeds/example_data_updates.sql
```

---

## Database Backup & Restore

```bash
# Create a timestamped backup
/opt/lampp/bin/mysqldump -u root -p --triggers school_management_db > backup_$(date +%Y%m%d_%H%M%S).sql

# Restore from a backup file
/opt/lampp/bin/mysql -u root -p school_management_db < backup_file.sql
```

> **Note:** With MariaDB 10.4+ in LAMPP, omit `--routines` when running `mysqldump` if `mysql.proc` has not been upgraded.

---

## Default Demo Accounts

Fresh installations of `database/schema.sql` include three seeded demo accounts (usable via username or email):

| Role | Username | Email | Password | Access Scope |
|---|---|---|---|---|
| **Administrator** | `admin` | `admin@school.com` | `admin123` | Full institutional management |
| **Teacher** | `teacher` | `teacher@school.com` | `teacher123` | Assigned classes, attendance, exams, grades, assignments |
| **Student** | `student` | `student@school.com` | `student123` | Personal profile, attendance, results, timetable, fees, library |

> **Security Warning:** Change these default passwords or deactivate demo accounts via **Admin → User Accounts** before exposing the application beyond local development.

---

## User & Account Provisioning

- **Create a Student:** Sign in as Admin → **Students** → **Enroll New Student**. Enter student metadata and login credentials; the system atomically creates the `users` account (`role = 'student'`) and links it to `students.user_id`.
- **Create a Teacher:** Sign in as Admin → **Teachers** → **Add Faculty Member**. Atomically creates the `users` account (`role = 'teacher'`) and links it to `teachers.user_id`.
- **Create an Administrator:** Sign in as Admin → **User Accounts** → **Create Admin Account**.
- **Deactivate / Reset Password:** Use **Admin → User Accounts** (or the Edit modal in **Students** / **Teachers**) to toggle `active`/`inactive` status or reset a user's password.

---

## Grading Scale

Implemented centrally in `calculate_grade()` (`includes/auth.php`) and used across Grade Book, Student Results, and Printable Reports:

| Percentage | Letter Grade | Classification |
|---|---|---|
| `>= 90%` | `A+` | Distinction |
| `80% – 89.9%` | `A` | Excellent |
| `70% – 79.9%` | `B+` | Very Good |
| `60% – 69.9%` | `B` | Credit Pass |
| `50% – 59.9%` | `C` | Satisfactory |
| `40% – 49.9%` | `D` | Pass |
| `< 40%` | `F` | Fail |

---

## Key Architectural Decisions

1. **Canonical Column Standardization:** Standardized all PHP modules on the canonical schema column names (`students.parent_contact`, `students.address`, `teachers.subject_specialization`, `teachers.contact`) instead of maintaining mismatched aliases, preserving existing live records cleanly.
2. **Enforced 1:1 Account-Profile Integrity:** `students.user_id` and `teachers.user_id` have `UNIQUE` constraints and `ON DELETE CASCADE` foreign keys, preventing duplicate profiles per user and orphaned profile records.
3. **Per-Student Fee Invoices & Automatic Status Sync:** `fees` models individual student invoices while `fee_process.php` supports generating invoices for one student, an entire class, or all students atomically, and recalculates `fees.status` (`Pending` / `Partial` / `Paid`) on every payment.
4. **Conflict-Free Timetabling:** `timetable_process.php` verifies `start_time < end_time` and rejects overlapping slots for both the target class and the assigned teacher across all classes.
5. **Centralized Security & Helpers:** Session hardening, timeout enforcement, RBAC, CSRF protection, output escaping, grading, and school settings live in `includes/auth.php` rather than being duplicated across pages.

---

## Troubleshooting

- **`System Connection Fault` on page load:** Ensure LAMPP MySQL/MariaDB is running (`sudo /opt/lampp/lampp start`) and verify database name, host, username, and password in `config/Database.php`.
- **Redirected to dashboard or HTTP `403` Forbidden:** Your account role does not authorize the requested page, a teacher is accessing an unassigned class, or a student is attempting to view another student's receipt/record.
- **`Security verification failed` on form submit:** Your session timed out after 30 minutes of inactivity or the page was left open across a session reset. Refresh the form and sign in again.
- **`Profile Incomplete` banner on Student/Teacher dashboard:** A `users` record exists without a linked row in `students` or `teachers`. Create/link the profile via Admin or re-import `database/schema.sql` / `database/migrations/001_repair_and_upgrade.sql`.

---

## License

Licensed under the [MIT License](LICENSE).
