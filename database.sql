-- Student Management System - Complete Database Schema & Sample Data
-- Import via phpMyAdmin or MySQL CLI:
--   mysql -u root -p < database.sql

CREATE DATABASE IF NOT EXISTS `student_management`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `student_management`;

-- Drop existing tables in FK-safe order for a clean fresh import
DROP TABLE IF EXISTS `marks`;
DROP TABLE IF EXISTS `attendance`;
DROP TABLE IF EXISTS `students`;
DROP TABLE IF EXISTS `admins`;

-- 1. Admin Users Table
-- Note: Default admin account (admin / Admin@123) is automatically seeded
-- with password_hash() on first visit to login.php if this table is empty.
CREATE TABLE `admins` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_admins_username` (`username`),
  UNIQUE KEY `uk_admins_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 2. Students Table
CREATE TABLE `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `roll_no` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `gender` ENUM('Male', 'Female', 'Other') NOT NULL DEFAULT 'Male',
  `dob` DATE DEFAULT NULL,
  `course` VARCHAR(80) NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `enrollment_date` DATE NOT NULL,
  `address` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Active', 'Inactive', 'Graduated') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_students_roll_no` (`roll_no`),
  UNIQUE KEY `uk_students_email` (`email`),
  KEY `idx_students_course` (`course`),
  KEY `idx_students_status` (`status`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 3. Attendance Table (linked to students via foreign key)
CREATE TABLE `attendance` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `attendance_date` DATE NOT NULL,
  `status` ENUM('Present', 'Absent', 'Late') NOT NULL DEFAULT 'Present',
  `remarks` VARCHAR(150) DEFAULT NULL,
  `marked_by` INT UNSIGNED DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_date` (`student_id`, `attendance_date`),
  KEY `idx_attendance_date` (`attendance_date`),
  CONSTRAINT `fk_attendance_student`
    FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
    ON DELETE CASCADE,
  CONSTRAINT `fk_attendance_admin`
    FOREIGN KEY (`marked_by`) REFERENCES `admins` (`id`)
    ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Student Records (12 records for pagination, search, filters & charts)
INSERT INTO `students`
  (`roll_no`, `full_name`, `email`, `phone`, `gender`, `dob`, `course`, `semester`, `enrollment_date`, `address`, `status`)
VALUES
  ('STU2026001', 'Aarav Sharma',    'aarav.sharma@example.com',    '9876543210', 'Male',   '2004-03-14', 'BCA',        4, '2024-07-15', 'Jaipur, Rajasthan',          'Active'),
  ('STU2026002', 'Priya Verma',     'priya.verma@example.com',     '9876501234', 'Female', '2003-08-22', 'B.Tech CSE', 6, '2023-07-20', 'Noida, Uttar Pradesh',       'Active'),
  ('STU2026003', 'Rohan Patel',     'rohan.patel@example.com',     '9812345678', 'Male',   '2002-11-05', 'MCA',        2, '2025-08-01', 'Ahmedabad, Gujarat',         'Active'),
  ('STU2026004', 'Sneha Gupta',     'sneha.gupta@example.com',     '9765432109', 'Female', '2004-01-19', 'B.Sc IT',    5, '2024-01-10', 'Lucknow, Uttar Pradesh',     'Inactive'),
  ('STU2026005', 'Vikram Singh',    'vikram.singh@example.com',    '9988776655', 'Male',   '2002-05-30', 'BBA',        6, '2022-07-12', 'Chandigarh',                 'Graduated'),
  ('STU2026006', 'Ananya Nair',     'ananya.nair@example.com',     '9845011223', 'Female', '2005-02-11', 'BCA',        2, '2025-07-18', 'Kochi, Kerala',              'Active'),
  ('STU2026007', 'Karan Malhotra',  'karan.malhotra@example.com',  '9820098765', 'Male',   '2003-12-03', 'B.Tech CSE', 7, '2022-08-05', 'Delhi',                      'Active'),
  ('STU2026008', 'Meera Joshi',     'meera.joshi@example.com',     '9755443322', 'Female', '2004-06-27', 'M.Sc IT',    1, '2026-07-10', 'Pune, Maharashtra',          'Active'),
  ('STU2026009', 'Arjun Mehta',     'arjun.mehta@example.com',     '9898123456', 'Male',   '2003-09-09', 'MBA',        4, '2024-07-22', 'Surat, Gujarat',             'Active'),
  ('STU2026010', 'Ishita Kapoor',   'ishita.kapoor@example.com',   '9911223344', 'Female', '2003-04-17', 'B.Com',      6, '2022-07-16', 'Gurugram, Haryana',          'Graduated'),
  ('STU2026011', 'Siddharth Rao',   'siddharth.rao@example.com',   '9849055667', 'Male',   '2004-10-25', 'B.Tech CSE', 4, '2024-07-19', 'Hyderabad, Telangana',       'Active'),
  ('STU2026012', 'Neha Kulkarni',   'neha.kulkarni@example.com',   '9822334455', 'Female', '2004-07-08', 'MCA',        3, '2025-01-12', 'Nagpur, Maharashtra',        'Active');

-- Sample Attendance Records (5 recent days for active students)
INSERT INTO `attendance` (`student_id`, `attendance_date`, `status`, `remarks`) VALUES
  (1, '2026-12-16', 'Present', NULL),
  (1, '2026-12-17', 'Present', NULL),
  (1, '2026-12-18', 'Late',    'Bus delay'),
  (1, '2026-12-19', 'Present', NULL),
  (1, '2026-12-21', 'Present', NULL),

  (2, '2026-12-16', 'Present', NULL),
  (2, '2026-12-17', 'Absent',  'Medical leave'),
  (2, '2026-12-18', 'Present', NULL),
  (2, '2026-12-19', 'Present', NULL),
  (2, '2026-12-21', 'Present', NULL),

  (3, '2026-12-16', 'Present', NULL),
  (3, '2026-12-17', 'Present', NULL),
  (3, '2026-12-18', 'Present', NULL),
  (3, '2026-12-19', 'Late',    'Traffic'),
  (3, '2026-12-21', 'Present', NULL),

  (6, '2026-12-16', 'Present', NULL),
  (6, '2026-12-17', 'Present', NULL),
  (6, '2026-12-18', 'Present', NULL),
  (6, '2026-12-19', 'Present', NULL),
  (6, '2026-12-21', 'Absent',  'Personal work'),

  (7, '2026-12-16', 'Present', NULL),
  (7, '2026-12-17', 'Present', NULL),
  (7, '2026-12-18', 'Absent',  'Family event'),
  (7, '2026-12-19', 'Present', NULL),
  (7, '2026-12-21', 'Present', NULL),

  (8, '2026-12-16', 'Present', NULL),
  (8, '2026-12-17', 'Late',    NULL),
  (8, '2026-12-18', 'Present', NULL),
  (8, '2026-12-19', 'Present', NULL),
  (8, '2026-12-21', 'Present', NULL),

  (9, '2026-12-16', 'Absent',  'Sick leave'),
  (9, '2026-12-17', 'Present', NULL),
  (9, '2026-12-18', 'Present', NULL),
  (9, '2026-12-19', 'Present', NULL),
  (9, '2026-12-21', 'Present', NULL),

  (11, '2026-12-16', 'Present', NULL),
  (11, '2026-12-17', 'Present', NULL),
  (11, '2026-12-18', 'Present', NULL),
  (11, '2026-12-19', 'Present', NULL),
  (11, '2026-12-21', 'Present', NULL),

  (12, '2026-12-16', 'Present', NULL),
  (12, '2026-12-17', 'Absent',  NULL),
  (12, '2026-12-18', 'Late',    NULL),
  (12, '2026-12-19', 'Present', NULL),
  (12, '2026-12-21', 'Present', NULL);

-- 4. Marks / Exam Results Table (linked to students via foreign key)
CREATE TABLE `marks` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `student_id` INT UNSIGNED NOT NULL,
  `subject_code` VARCHAR(20) NOT NULL,
  `subject_name` VARCHAR(100) NOT NULL,
  `exam_type` ENUM('Midterm', 'Final', 'Practical', 'Assignment') NOT NULL DEFAULT 'Final',
  `marks_obtained` DECIMAL(5,2) NOT NULL,
  `max_marks` DECIMAL(5,2) NOT NULL DEFAULT 100.00,
  `exam_date` DATE DEFAULT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_student_subject_exam` (`student_id`, `subject_code`, `exam_type`),
  KEY `idx_marks_exam_type` (`exam_type`),
  CONSTRAINT `fk_marks_student`
    FOREIGN KEY (`student_id`) REFERENCES `students` (`id`)
    ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Sample Marks Records
INSERT INTO `marks`
  (`student_id`, `subject_code`, `subject_name`, `exam_type`, `marks_obtained`, `max_marks`, `exam_date`)
VALUES
  (1,  'BCA401', 'Core PHP & MySQL',          'Final',     88.00, 100.00, '2026-11-20'),
  (1,  'BCA402', 'Database Management',       'Final',     81.50, 100.00, '2026-11-22'),
  (1,  'BCA403', 'Web Design (HTML & CSS)',   'Practical', 46.00,  50.00, '2026-11-25'),

  (2,  'CSE601', 'Software Engineering',      'Final',     92.00, 100.00, '2026-11-20'),
  (2,  'CSE602', 'Computer Networks',         'Midterm',   39.00,  50.00, '2026-10-15'),
  (2,  'CSE603', 'Operating Systems',         'Final',     85.00, 100.00, '2026-11-23'),

  (3,  'MCA201', 'Object-Oriented Programming','Final',    79.00, 100.00, '2026-11-21'),
  (3,  'MCA202', 'Advanced SQL',              'Practical', 44.00,  50.00, '2026-11-24'),

  (6,  'BCA201', 'Programming in C',          'Midterm',   41.00,  50.00, '2026-10-14'),
  (6,  'BCA202', 'Digital Electronics',       'Final',     74.00, 100.00, '2026-11-21'),

  (7,  'CSE701', 'Cloud Computing',           'Final',     68.00, 100.00, '2026-11-20'),
  (7,  'CSE702', 'Web Technologies',          'Assignment',22.00,  25.00, '2026-11-10'),

  (8,  'MSC101', 'Data Structures',           'Final',     90.50, 100.00, '2026-11-22'),
  (9,  'MBA401', 'Business Analytics',        'Final',     76.00, 100.00, '2026-11-22'),
  (10, 'BCM601', 'Financial Accounting',      'Final',     83.00, 100.00, '2026-05-18'),
  (11, 'CSE401', 'DBMS Lab',                  'Practical', 48.00,  50.00, '2026-11-24'),
  (12, 'MCA301', 'PHP Web Development',       'Final',     86.00, 100.00, '2026-11-21'),
  (12, 'MCA302', 'Linux Administration',      'Midterm',   34.00,  50.00, '2026-10-16');
