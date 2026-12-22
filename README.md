# Student Management System

A complete, clean, and responsive **Student Management System** built with **Core PHP (PDO)**, **MySQL**, **HTML5**, and **CSS3** (with minimal vanilla JavaScript for UI interactions).

It includes admin authentication, full student CRUD, search/filter/sort with pagination, CSV export, daily attendance tracking (using PDO transactions and foreign keys), exam marks & automatic grading, course analytics, and printable student profiles.

## Features

- **Admin Authentication**
  - Secure login (`login.php`), POST-only logout (`logout.php`), and change password (`change_password.php`)
  - Passwords hashed with `password_hash()` and verified with `password_verify()`
  - `session_regenerate_id(true)` on login to prevent session fixation
  - Strict session cookie flags (`httponly`, `samesite=Lax`, `use_strict_mode`)
- **Dashboard & Analytics (`index.php`)**
  - Summary cards: Total Students, Active, Graduated, and Courses Offered
  - Automatic **Low Attendance Alert** banner for active students below 75%
  - Pure CSS Course Distribution bar chart
  - Search by roll number, name, email, or phone
  - Filter by course & status, sort by newest/name/roll number/semester
  - Server-side pagination (`LIMIT` / `OFFSET` with `PDO::PARAM_INT`)
- **Student CRUD (`add.php`, `edit.php`, `view.php`, `delete.php`)**
  - Complete profile fields: Roll No, Full Name, Email, Phone, Gender, Date of Birth, Course, Semester, Enrollment Date, Address, and Status
  - Server-side input validation and unique roll number/email checks
  - Detailed student profile page with initials avatar, attendance percentage bar, recent attendance logs, academic results table with overall grade, and print stylesheet (`Print Profile`)
- **Attendance Tracker (`attendance.php`)**
  - Date-wise attendance marking (`Present`, `Absent`, `Late`) with optional remarks
  - Course filtering and quick **Mark All Present** button
  - Saves in a single **PDO Transaction** using `INSERT ... ON DUPLICATE KEY UPDATE`
- **Marks & Exam Results (`marks.php`)**
  - Add, update (`INSERT ... ON DUPLICATE KEY UPDATE`), filter, and delete subject-wise exam marks (`Midterm`, `Final`, `Practical`, `Assignment`)
  - Automatic percentage & letter grade calculation (`A+`, `A`, `B`, `C`, `D`, `F`)
  - Live summary cards: Total Entries, Average Score %, Highest Score %, and Pass Rate %
- **Courses Summary (`courses.php`)**
  - Enrollment counts by status and average attendance rate per course via `LEFT JOIN` and `GROUP BY`
- **CSV Export (`export.php`)**
  - Exports the currently filtered student list as CSV with formula-injection protection
- **Security Best Practices**
  - PDO prepared statements (`ATTR_EMULATE_PREPARES => false`) to prevent SQL injection
  - `htmlspecialchars()` output escaping to prevent XSS
  - Session-based CSRF token checks on every state-changing POST form
  - POST-only delete and logout endpoints

## Tech Stack

- **Backend:** Core PHP 7.4+ / 8.x (PDO extension)
- **Database:** MySQL / MariaDB (`InnoDB`, `utf8mb4`)
- **Frontend:** HTML5, CSS3, minimal vanilla JavaScript (no external CDN or frameworks)

## Project Structure

```text
student-management-system/
├── assets/
│   ├── app.js             # Mobile menu, alert dismiss, password toggle, confirm delete
│   └── style.css          # Responsive dashboard, forms, charts, auth & print styles
├── includes/
│   ├── auth.php           # Session guard & default admin seeding
│   ├── footer.php         # Shared footer & script include
│   ├── functions.php      # Validation, CSRF, escaping, flash, CSV & URL helpers
│   └── header.php         # Shared navbar & flash message banner
├── add.php                # Create student record
├── attendance.php         # Daily attendance tracker (PDO transaction)
├── change_password.php    # Admin password update
├── config.php             # Session config & PDO database connection
├── courses.php            # Course enrollment & attendance summary
├── database.sql           # Complete schema (admins, students, attendance, marks) + sample data
├── delete.php             # POST-only delete handler
├── edit.php               # Update student record
├── export.php             # Filtered CSV exporter
├── index.php              # Dashboard, stats, alerts, chart, search, filter, sort & pagination
├── login.php              # Admin sign-in page
├── logout.php             # POST-only logout handler
├── marks.php              # Exam marks, results & automatic grading
├── view.php               # Printable student profile, attendance & results overview
└── README.md
```

## Database Schema

- **`admins`** — Administrator accounts (`id`, `username`, `full_name`, `email`, `password_hash`, `created_at`)
- **`students`** — Student records with unique `roll_no` and `email`, plus indexes on `course` and `status`
- **`attendance`** — Daily attendance logs linked to `students.id` (`ON DELETE CASCADE`) and `admins.id` (`ON DELETE SET NULL`), with composite unique key `(student_id, attendance_date)`
- **`marks`** — Subject-wise exam scores linked to `students.id` (`ON DELETE CASCADE`), with composite unique key `(student_id, subject_code, exam_type)`

## Setup Instructions

### Option 1: Using XAMPP

1. Copy this folder into `C:\xampp\htdocs\student-management-system`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
4. Import `database.sql`. *(Creates the `student_management` database, 4 tables, 12 sample students, 45 attendance logs, and 18 sample marks entries.)*
5. Adjust credentials in `config.php` only if your MySQL setup differs from XAMPP defaults (`root` / empty password).
6. Open `http://localhost/student-management-system` in your browser.

### Option 2: Using PHP Built-in Server

```bash
mysql -u root -p < database.sql
php -S localhost:8000
```

Then visit `http://localhost:8000`.

## Default Demo Login

The default admin account is automatically created using `password_hash()` on first visit to `login.php` when the `admins` table is empty:

- **Username:** `admin`
- **Password:** `Admin@123`

*(Change this password from the navbar after signing in.)*

## Environment Variables (Optional)

`config.php` supports the following optional environment variables:

- `DB_HOST` (default: `localhost`)
- `DB_PORT` (default: `3306`)
- `DB_NAME` (default: `student_management`)
- `DB_USER` (default: `root`)
- `DB_PASS` (default: empty)

## License

This project is open source and free to use for learning and portfolio purposes.
