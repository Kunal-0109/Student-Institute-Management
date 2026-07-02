-- ============================================================
-- Student Management System - Database Schema
-- Engine: InnoDB (required for Foreign Key support)
-- Charset: utf8mb4 (full unicode support)
-- ============================================================

CREATE DATABASE IF NOT EXISTS `student_management_system`
  CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `student_management_system`;

SET FOREIGN_KEY_CHECKS = 0;

-- ------------------------------------------------------------
-- 1. ROLES  (lookup table for RBAC)
-- ------------------------------------------------------------
CREATE TABLE `roles` (
  `id` TINYINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(20) NOT NULL UNIQUE,        -- admin, teacher, student
  `description` VARCHAR(255) DEFAULT NULL
) ENGINE=InnoDB;

INSERT INTO `roles` (`id`, `name`, `description`) VALUES
  (1, 'admin', 'Full system access'),
  (2, 'teacher', 'Manage classes, attendance, marks'),
  (3, 'student', 'View own academic records');

-- ------------------------------------------------------------
-- 2. USERS  (central auth table for all roles)
-- ------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `uuid` CHAR(36) NOT NULL UNIQUE,
  `role_id` TINYINT UNSIGNED NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL UNIQUE,
  `phone` VARCHAR(20) DEFAULT NULL,
  `password_hash` VARCHAR(255) NOT NULL,
  `gender` ENUM('male','female','other') DEFAULT NULL,
  `dob` DATE DEFAULT NULL,
  `address` TEXT DEFAULT NULL,
  `profile_photo` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('active','inactive','suspended') NOT NULL DEFAULT 'active',
  `last_login_at` DATETIME DEFAULT NULL,
  `failed_login_attempts` TINYINT UNSIGNED NOT NULL DEFAULT 0,
  `locked_until` DATETIME DEFAULT NULL,
  `password_reset_token` VARCHAR(255) DEFAULT NULL,
  `password_reset_expires` DATETIME DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`role_id`) REFERENCES `roles`(`id`) ON DELETE RESTRICT,
  INDEX idx_users_role (`role_id`),
  INDEX idx_users_status (`status`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 3. SESSIONS  (DB-backed session tracking / "remember me" / force logout)
-- ------------------------------------------------------------
CREATE TABLE `user_sessions` (
  `id` VARCHAR(128) PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `user_agent` VARCHAR(255) DEFAULT NULL,
  `last_activity` DATETIME NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 4. ACTIVITY / AUDIT LOG
-- ------------------------------------------------------------
CREATE TABLE `activity_logs` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED DEFAULT NULL,
  `action` VARCHAR(100) NOT NULL,
  `module` VARCHAR(50) NOT NULL,
  `description` VARCHAR(500) DEFAULT NULL,
  `ip_address` VARCHAR(45) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX idx_logs_user (`user_id`),
  INDEX idx_logs_created (`created_at`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 5. DEPARTMENTS
-- ------------------------------------------------------------
CREATE TABLE `departments` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL UNIQUE,
  `code` VARCHAR(20) NOT NULL UNIQUE,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 6. TEACHERS  (extends users where role=teacher)
-- ------------------------------------------------------------
CREATE TABLE `teachers` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `employee_code` VARCHAR(30) NOT NULL UNIQUE,
  `department_id` INT UNSIGNED DEFAULT NULL,
  `designation` VARCHAR(100) DEFAULT NULL,
  `qualification` VARCHAR(150) DEFAULT NULL,
  `joining_date` DATE DEFAULT NULL,
  `salary` DECIMAL(10,2) DEFAULT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 7. CLASSES (e.g. "Grade 10", "BSc CS Year 2")
-- ------------------------------------------------------------
CREATE TABLE `classes` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,
  `section` VARCHAR(20) DEFAULT NULL,
  `class_teacher_id` INT UNSIGNED DEFAULT NULL,
  `academic_year` VARCHAR(20) NOT NULL,
  `capacity` SMALLINT UNSIGNED DEFAULT 40,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL,
  UNIQUE KEY uniq_class_section_year (`name`,`section`,`academic_year`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 8. STUDENTS  (extends users where role=student)
-- ------------------------------------------------------------
CREATE TABLE `students` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `user_id` INT UNSIGNED NOT NULL UNIQUE,
  `admission_no` VARCHAR(30) NOT NULL UNIQUE,
  `roll_no` VARCHAR(20) DEFAULT NULL,
  `class_id` INT UNSIGNED DEFAULT NULL,
  `guardian_name` VARCHAR(100) DEFAULT NULL,
  `guardian_phone` VARCHAR(20) DEFAULT NULL,
  `guardian_relation` VARCHAR(50) DEFAULT NULL,
  `admission_date` DATE DEFAULT NULL,
  `blood_group` VARCHAR(5) DEFAULT NULL,
  FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL,
  INDEX idx_students_class (`class_id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 9. COURSES / SUBJECTS
-- ------------------------------------------------------------
CREATE TABLE `courses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL,
  `code` VARCHAR(30) NOT NULL UNIQUE,
  `department_id` INT UNSIGNED DEFAULT NULL,
  `credit_hours` TINYINT UNSIGNED DEFAULT 3,
  `description` TEXT DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`department_id`) REFERENCES `departments`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

-- Many-to-many: which courses are taught in which class, by which teacher
CREATE TABLE `class_courses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `class_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `teacher_id` INT UNSIGNED DEFAULT NULL,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL,
  UNIQUE KEY uniq_class_course (`class_id`,`course_id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 10. TIMETABLE
-- ------------------------------------------------------------
CREATE TABLE `timetables` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `class_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `teacher_id` INT UNSIGNED DEFAULT NULL,
  `day_of_week` ENUM('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `room_no` VARCHAR(30) DEFAULT NULL,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`teacher_id`) REFERENCES `teachers`(`id`) ON DELETE SET NULL,
  INDEX idx_timetable_class_day (`class_id`,`day_of_week`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 11. ATTENDANCE
-- ------------------------------------------------------------
CREATE TABLE `attendance` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `class_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED DEFAULT NULL,
  `marked_by` INT UNSIGNED DEFAULT NULL,    -- teacher.id
  `attendance_date` DATE NOT NULL,
  `status` ENUM('present','absent','late','excused') NOT NULL DEFAULT 'present',
  `remarks` VARCHAR(255) DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE SET NULL,
  FOREIGN KEY (`marked_by`) REFERENCES `teachers`(`id`) ON DELETE SET NULL,
  UNIQUE KEY uniq_attendance_day (`student_id`,`course_id`,`attendance_date`),
  INDEX idx_attendance_date (`attendance_date`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 12. EXAMS & MARKS
-- ------------------------------------------------------------
CREATE TABLE `exams` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(100) NOT NULL,            -- "Midterm", "Final"
  `academic_year` VARCHAR(20) NOT NULL,
  `start_date` DATE DEFAULT NULL,
  `end_date` DATE DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE `marks` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `exam_id` INT UNSIGNED NOT NULL,
  `course_id` INT UNSIGNED NOT NULL,
  `marks_obtained` DECIMAL(6,2) NOT NULL DEFAULT 0,
  `max_marks` DECIMAL(6,2) NOT NULL DEFAULT 100,
  `grade` VARCHAR(5) DEFAULT NULL,
  `recorded_by` INT UNSIGNED DEFAULT NULL,  -- teacher.id
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`exam_id`) REFERENCES `exams`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`course_id`) REFERENCES `courses`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`recorded_by`) REFERENCES `teachers`(`id`) ON DELETE SET NULL,
  UNIQUE KEY uniq_marks (`student_id`,`exam_id`,`course_id`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 13. FEES
-- ------------------------------------------------------------
CREATE TABLE `fee_structures` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `class_id` INT UNSIGNED DEFAULT NULL,
  `title` VARCHAR(100) NOT NULL,           -- "Tuition Fee Q1"
  `amount` DECIMAL(10,2) NOT NULL,
  `due_date` DATE DEFAULT NULL,
  `academic_year` VARCHAR(20) NOT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`class_id`) REFERENCES `classes`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB;

CREATE TABLE `fee_payments` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `student_id` INT UNSIGNED NOT NULL,
  `fee_structure_id` INT UNSIGNED NOT NULL,
  `amount_paid` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `payment_date` DATE DEFAULT NULL,
  `payment_method` ENUM('cash','card','bank_transfer','online','cheque') DEFAULT 'cash',
  `transaction_ref` VARCHAR(100) DEFAULT NULL,
  `status` ENUM('pending','paid','partial','overdue') NOT NULL DEFAULT 'pending',
  `receipt_path` VARCHAR(255) DEFAULT NULL,
  `recorded_by` INT UNSIGNED DEFAULT NULL,  -- users.id (admin/accountant)
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`student_id`) REFERENCES `students`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`fee_structure_id`) REFERENCES `fee_structures`(`id`) ON DELETE CASCADE,
  FOREIGN KEY (`recorded_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX idx_fee_status (`status`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 14. NOTICES
-- ------------------------------------------------------------
CREATE TABLE `notices` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `content` TEXT NOT NULL,
  `audience` ENUM('all','admin','teacher','student') NOT NULL DEFAULT 'all',
  `priority` ENUM('low','normal','high','urgent') NOT NULL DEFAULT 'normal',
  `posted_by` INT UNSIGNED DEFAULT NULL,
  `publish_date` DATE NOT NULL,
  `expiry_date` DATE DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`posted_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX idx_notice_audience (`audience`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 15. EVENTS
-- ------------------------------------------------------------
CREATE TABLE `events` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(200) NOT NULL,
  `description` TEXT DEFAULT NULL,
  `event_date` DATE NOT NULL,
  `start_time` TIME DEFAULT NULL,
  `end_time` TIME DEFAULT NULL,
  `venue` VARCHAR(150) DEFAULT NULL,
  `created_by` INT UNSIGNED DEFAULT NULL,
  `created_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
  FOREIGN KEY (`created_by`) REFERENCES `users`(`id`) ON DELETE SET NULL,
  INDEX idx_event_date (`event_date`)
) ENGINE=InnoDB;

-- ------------------------------------------------------------
-- 16. SETTINGS (key-value app settings)
-- ------------------------------------------------------------
CREATE TABLE `settings` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `setting_key` VARCHAR(100) NOT NULL UNIQUE,
  `setting_value` TEXT DEFAULT NULL,
  `updated_at` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

INSERT INTO `settings` (`setting_key`, `setting_value`) VALUES
  ('site_name', 'EduManage SMS'),
  ('academic_year', '2025-2026'),
  ('timezone', 'Asia/Kolkata'),
  ('max_upload_size_mb', '5'),
  ('maintenance_mode', '0');

SET FOREIGN_KEY_CHECKS = 1;
