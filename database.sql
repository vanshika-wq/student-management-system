-- Student Management System Database Schema & Sample Data
-- Import this file using phpMyAdmin or MySQL CLI:
--   mysql -u root -p < database.sql

CREATE DATABASE IF NOT EXISTS `student_management`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `student_management`;

CREATE TABLE IF NOT EXISTS `students` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `roll_no` VARCHAR(20) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(120) NOT NULL,
  `phone` VARCHAR(20) NOT NULL,
  `course` VARCHAR(80) NOT NULL,
  `semester` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `status` ENUM('Active', 'Inactive', 'Graduated') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uk_students_roll_no` (`roll_no`),
  UNIQUE KEY `uk_students_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `students` (`roll_no`, `full_name`, `email`, `phone`, `course`, `semester`, `status`) VALUES
  ('STU2026001', 'Aarav Sharma',   'aarav.sharma@example.com',   '9876543210', 'BCA',        4, 'Active'),
  ('STU2026002', 'Priya Verma',    'priya.verma@example.com',    '9876501234', 'B.Tech CSE', 6, 'Active'),
  ('STU2026003', 'Rohan Patel',    'rohan.patel@example.com',    '9812345678', 'MCA',        2, 'Active'),
  ('STU2026004', 'Sneha Gupta',    'sneha.gupta@example.com',    '9765432109', 'B.Sc IT',    5, 'Inactive'),
  ('STU2026005', 'Vikram Singh',   'vikram.singh@example.com',   '9988776655', 'BBA',        6, 'Graduated');
