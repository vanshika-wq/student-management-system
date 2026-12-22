# Student Management System

A simple, clean, and responsive **Student Management System** built with **Core PHP (PDO)**, **MySQL**, **HTML5**, and **CSS3**.

It supports full CRUD operations (Create, Read, Update, Delete), search and filtering, server-side validation, and basic security best practices suitable for academic projects and junior PHP development portfolios.

## Features

- **Dashboard Overview** — Displays total students, active students, graduated count, and courses offered.
- **Full CRUD Operations** — Add, view, edit, and delete student records.
- **Search & Filtering** — Search by roll number, name, email, or phone, and filter by course or enrollment status.
- **Server-Side Validation** — Validates required fields, email format, phone format, semester range, and duplicate roll number/email.
- **Security Basics**
  - PDO prepared statements to prevent SQL injection
  - `htmlspecialchars()` output escaping to prevent XSS
  - Session-based CSRF token verification for add, edit, and delete forms
  - POST-only delete requests
- **Flash Notifications** — Clear success and error feedback after actions.
- **Responsive Design** — Clean UI built with pure CSS (no external CDN dependency).

## Tech Stack

- **Backend:** PHP 7.4+ / 8.x (PDO extension)
- **Database:** MySQL / MariaDB
- **Frontend:** HTML5, CSS3

## Project Structure

```text
student-management-system/
├── assets/
│   └── style.css          # Responsive dashboard & form styles
├── includes/
│   ├── functions.php      # Validation, CSRF, escaping, and flash helpers
│   ├── header.php         # Shared header & navbar
│   └── footer.php         # Shared footer
├── add.php                # Create new student record
├── config.php             # PDO database connection & config
├── database.sql           # Database schema & sample records
├── delete.php             # POST-based delete handler
├── edit.php               # Update existing student record
├── index.php              # Dashboard, stats, search & student listing
├── view.php               # Detailed student profile view
└── README.md
```

## Setup Instructions

### Option 1: Using XAMPP

1. Copy this project folder into `C:\xampp\htdocs\student-management-system`.
2. Start **Apache** and **MySQL** from the XAMPP Control Panel.
3. Open **phpMyAdmin** (`http://localhost/phpmyadmin`).
4. Click **Import**, select `database.sql`, and run it. (This creates the `student_management` database, `students` table, and 5 sample records.)
5. Update `config.php` only if your MySQL username or password differs from the default (`root` / empty password).
6. Open `http://localhost/student-management-system` in your browser.

### Option 2: Using PHP Built-in Server

```bash
mysql -u root -p < database.sql
php -S localhost:8000
```

Then visit `http://localhost:8000`.

## Environment Variables (Optional)

`config.php` reads the following optional environment variables and falls back to default XAMPP values:

- `DB_HOST` (default: `localhost`)
- `DB_NAME` (default: `student_management`)
- `DB_USER` (default: `root`)
- `DB_PASS` (default: empty)

## Planned Improvements

- Admin login/authentication using `password_hash()` and `password_verify()`
- Pagination for large student lists
- CSV export for student records
- Attendance and marks modules

## License

This project is open source and free to use for learning and portfolio purposes.
