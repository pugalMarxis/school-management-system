# 🎓 EduManage - School Management System

EduManage is a lightweight, modular School Management System designed to streamline administrative, academic, and financial operations in educational institutions. Built with modern PHP (PDO), MySQL, and Bootstrap 5, it features role-based access control and a responsive dashboard interface.

---

## ✨ Key Features

- 🔐 **Role-Based Authentication:** Secure BCRYPT-encrypted logins for Administrators, Teachers, and Students.
- 👨‍🎓 **Student & Faculty Registries:** Manage student enrollments, class assignments, and teacher profiles with automatic account creation.
- 📅 **Attendance & Timetable Matrix:** Track daily student attendance and construct dynamic weekly class schedules.
- 📊 **Exams & Grade Book:** Configure assessment terms, record marks, and view report cards.
- 💳 **Financial Ledger:** Track student fee structures, record partial/full payments, and review outstanding dues.
- 📚 **Library Vault:** Manage book inventories and monitor loan circulation status (Issued, Returned, Overdue).

---

## 🛠️ Tech Stack

- **Backend:** PHP 8.x (PDO Object-Oriented Database Layer)
- **Database:** MySQL / MariaDB
- **Frontend:** Bootstrap 5, FontAwesome 6, HTML5, CSS3, JavaScript (ES6)
- **Environment:** XAMPP / LAMP (Apache)

---

## 🚀 Quick Setup & Installation

1. **Clone the repository:**
   ```bash
   git clone [https://github.com/pugalMarxis/school-management-system.git](https://github.com/pugalMarxis/school-management-system.git)
   cd pugalMarxis
   ```

2. **Import Database Schema:**
   Import `database/schema.sql` into MySQL / MariaDB via phpMyAdmin or the MySQL CLI:
   ```bash
   mysql -u root -p school_management_db < database/schema.sql
   ```

---

## 🔑 Default Login Credentials

| Role | Username / Email | Password | Access Level |
|---|---|---|---|
| **Administrator** | `admin` / `admin@school.com` | `admin123` | Full system control |
| **Teacher** | `teacher` / `teacher@school.com` | `teacher123` | Classes, Timetable, Exams & Grades |
| **Student** | `student` / `student@school.com` | `student123` | Personal Attendance, Grades & Fees |

> *Note: Users can sign in using either their username or email address.*
