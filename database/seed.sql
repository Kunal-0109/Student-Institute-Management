-- ============================================================
-- Seed Data for Student Management System
-- Default password for ALL seeded users: Password@123
-- (hash generated with PHP password_hash() - bcrypt cost 10)
-- ============================================================

USE `student_management_system`;

-- Password hash for "Password@123"
-- Generated via: password_hash('Password@123', PASSWORD_BCRYPT)
-- Verified with password_verify() before inclusion in this script.
SET @default_hash = '$2y$10$hPmI5G3qjoSZW6BTKA7h7O7lBS.mRjyvqQmSG8Lwt/Ti1p9Y0hbZ.';

-- ------------------------------------------------------------
-- Departments
-- ------------------------------------------------------------
INSERT INTO `departments` (`name`, `code`) VALUES
  ('Computer Science', 'CS'),
  ('Mathematics', 'MATH'),
  ('English', 'ENG'),
  ('Physics', 'PHY');

-- ------------------------------------------------------------
-- Admin User
-- ------------------------------------------------------------
INSERT INTO `users` (`uuid`, `role_id`, `full_name`, `email`, `phone`, `password_hash`, `gender`, `status`)
VALUES (UUID(), 1, 'System Administrator', 'admin@sms.test', '9999999999', @default_hash, 'male', 'active');

-- ------------------------------------------------------------
-- Teacher Users
-- ------------------------------------------------------------
INSERT INTO `users` (`uuid`, `role_id`, `full_name`, `email`, `phone`, `password_hash`, `gender`, `status`) VALUES
  (UUID(), 2, 'Dr. Ramesh Kumar', 'ramesh.kumar@sms.test', '9876500001', @default_hash, 'male', 'active'),
  (UUID(), 2, 'Mrs. Anita Sharma', 'anita.sharma@sms.test', '9876500002', @default_hash, 'female', 'active'),
  (UUID(), 2, 'Mr. Vikram Singh', 'vikram.singh@sms.test', '9876500003', @default_hash, 'male', 'active');

INSERT INTO `teachers` (`user_id`, `employee_code`, `department_id`, `designation`, `qualification`, `joining_date`, `salary`)
SELECT id, 'EMP-1001', 1, 'Associate Professor', 'PhD Computer Science', '2019-06-01', 65000.00 FROM `users` WHERE email='ramesh.kumar@sms.test';
INSERT INTO `teachers` (`user_id`, `employee_code`, `department_id`, `designation`, `qualification`, `joining_date`, `salary`)
SELECT id, 'EMP-1002', 2, 'Assistant Professor', 'MSc Mathematics', '2021-01-15', 52000.00 FROM `users` WHERE email='anita.sharma@sms.test';
INSERT INTO `teachers` (`user_id`, `employee_code`, `department_id`, `designation`, `qualification`, `joining_date`, `salary`)
SELECT id, 'EMP-1003', 3, 'Lecturer', 'MA English Literature', '2022-08-10', 45000.00 FROM `users` WHERE email='vikram.singh@sms.test';

-- ------------------------------------------------------------
-- Classes
-- ------------------------------------------------------------
INSERT INTO `classes` (`name`, `section`, `class_teacher_id`, `academic_year`, `capacity`) VALUES
  ('Grade 10', 'A', 1, '2025-2026', 40),
  ('Grade 10', 'B', 2, '2025-2026', 40),
  ('Grade 11', 'A', 3, '2025-2026', 35);

-- ------------------------------------------------------------
-- Courses
-- ------------------------------------------------------------
INSERT INTO `courses` (`name`, `code`, `department_id`, `credit_hours`, `description`) VALUES
  ('Computer Science Fundamentals', 'CS101', 1, 4, 'Introduction to programming and computational thinking'),
  ('Algebra & Calculus', 'MATH101', 2, 3, 'Core mathematics curriculum'),
  ('English Literature', 'ENG101', 3, 3, 'Reading, writing and comprehension'),
  ('Physics Basics', 'PHY101', 4, 4, 'Mechanics, energy and motion');

-- Map courses to classes & teachers
INSERT INTO `class_courses` (`class_id`, `course_id`, `teacher_id`) VALUES
  (1, 1, 1), (1, 2, 2), (1, 3, 3),
  (2, 1, 1), (2, 2, 2),
  (3, 4, 1), (3, 2, 2);

-- ------------------------------------------------------------
-- Student Users
-- ------------------------------------------------------------
INSERT INTO `users` (`uuid`, `role_id`, `full_name`, `email`, `phone`, `password_hash`, `gender`, `dob`, `status`) VALUES
  (UUID(), 3, 'Aarav Mehta', 'aarav.mehta@sms.test', '9876512345', @default_hash, 'male', '2009-04-12', 'active'),
  (UUID(), 3, 'Diya Patel', 'diya.patel@sms.test', '9876512346', @default_hash, 'female', '2009-07-23', 'active'),
  (UUID(), 3, 'Rohan Gupta', 'rohan.gupta@sms.test', '9876512347', @default_hash, 'male', '2009-02-05', 'active'),
  (UUID(), 3, 'Sneha Reddy', 'sneha.reddy@sms.test', '9876512348', @default_hash, 'female', '2008-11-30', 'active');

INSERT INTO `students` (`user_id`, `admission_no`, `roll_no`, `class_id`, `guardian_name`, `guardian_phone`, `guardian_relation`, `admission_date`, `blood_group`)
SELECT id, 'ADM2025001', '01', 1, 'Suresh Mehta', '9123456780', 'Father', '2025-06-01', 'B+' FROM `users` WHERE email='aarav.mehta@sms.test';
INSERT INTO `students` (`user_id`, `admission_no`, `roll_no`, `class_id`, `guardian_name`, `guardian_phone`, `guardian_relation`, `admission_date`, `blood_group`)
SELECT id, 'ADM2025002', '02', 1, 'Kiran Patel', '9123456781', 'Mother', '2025-06-01', 'O+' FROM `users` WHERE email='diya.patel@sms.test';
INSERT INTO `students` (`user_id`, `admission_no`, `roll_no`, `class_id`, `guardian_name`, `guardian_phone`, `guardian_relation`, `admission_date`, `blood_group`)
SELECT id, 'ADM2025003', '01', 2, 'Manoj Gupta', '9123456782', 'Father', '2025-06-01', 'A+' FROM `users` WHERE email='rohan.gupta@sms.test';
INSERT INTO `students` (`user_id`, `admission_no`, `roll_no`, `class_id`, `guardian_name`, `guardian_phone`, `guardian_relation`, `admission_date`, `blood_group`)
SELECT id, 'ADM2025004', '02', 2, 'Lakshmi Reddy', '9123456783', 'Mother', '2025-06-01', 'AB+' FROM `users` WHERE email='sneha.reddy@sms.test';

-- ------------------------------------------------------------
-- Exams
-- ------------------------------------------------------------
INSERT INTO `exams` (`name`, `academic_year`, `start_date`, `end_date`) VALUES
  ('Midterm Examination', '2025-2026', '2025-09-15', '2025-09-22'),
  ('Final Examination', '2025-2026', '2026-03-01', '2026-03-10');

-- ------------------------------------------------------------
-- Sample Marks
-- ------------------------------------------------------------
INSERT INTO `marks` (`student_id`, `exam_id`, `course_id`, `marks_obtained`, `max_marks`, `grade`, `recorded_by`) VALUES
  (1, 1, 1, 88, 100, 'A', 1),
  (1, 1, 2, 76, 100, 'B+', 2),
  (2, 1, 1, 92, 100, 'A+', 1),
  (2, 1, 2, 81, 100, 'A-', 2);

-- ------------------------------------------------------------
-- Sample Attendance (last 3 days)
-- ------------------------------------------------------------
INSERT INTO `attendance` (`student_id`, `class_id`, `course_id`, `marked_by`, `attendance_date`, `status`) VALUES
  (1, 1, 1, 1, CURDATE() - INTERVAL 2 DAY, 'present'),
  (2, 1, 1, 1, CURDATE() - INTERVAL 2 DAY, 'present'),
  (1, 1, 1, 1, CURDATE() - INTERVAL 1 DAY, 'absent'),
  (2, 1, 1, 1, CURDATE() - INTERVAL 1 DAY, 'present');

-- ------------------------------------------------------------
-- Fee Structures & Payments
-- ------------------------------------------------------------
INSERT INTO `fee_structures` (`class_id`, `title`, `amount`, `due_date`, `academic_year`) VALUES
  (1, 'Tuition Fee - Term 1', 15000.00, '2025-08-31', '2025-2026'),
  (2, 'Tuition Fee - Term 1', 15000.00, '2025-08-31', '2025-2026');

INSERT INTO `fee_payments` (`student_id`, `fee_structure_id`, `amount_paid`, `payment_date`, `payment_method`, `status`, `recorded_by`) VALUES
  (1, 1, 15000.00, '2025-08-20', 'online', 'paid', 1),
  (2, 1, 7500.00, '2025-08-25', 'cash', 'partial', 1);

-- ------------------------------------------------------------
-- Notices
-- ------------------------------------------------------------
INSERT INTO `notices` (`title`, `content`, `audience`, `priority`, `posted_by`, `publish_date`) VALUES
  ('Welcome to New Academic Year 2025-2026', 'We are pleased to welcome all students and staff to the new academic year. Classes begin as per the published timetable.', 'all', 'high', 1, CURDATE()),
  ('Staff Meeting Reminder', 'All teaching staff are requested to attend the monthly meeting in the conference hall.', 'teacher', 'normal', 1, CURDATE());

-- ------------------------------------------------------------
-- Events
-- ------------------------------------------------------------
INSERT INTO `events` (`title`, `description`, `event_date`, `start_time`, `end_time`, `venue`, `created_by`) VALUES
  ('Annual Sports Day', 'Inter-house athletics and sports competitions for all grades.', CURDATE() + INTERVAL 20 DAY, '08:00:00', '16:00:00', 'Main Ground', 1),
  ('Science Exhibition', 'Student-led science project showcase.', CURDATE() + INTERVAL 35 DAY, '09:00:00', '13:00:00', 'School Auditorium', 1);

-- ------------------------------------------------------------
-- Timetable (sample for Grade 10-A)
-- ------------------------------------------------------------
INSERT INTO `timetables` (`class_id`, `course_id`, `teacher_id`, `day_of_week`, `start_time`, `end_time`, `room_no`) VALUES
  (1, 1, 1, 'Monday', '09:00:00', '10:00:00', '101'),
  (1, 2, 2, 'Monday', '10:00:00', '11:00:00', '101'),
  (1, 3, 3, 'Tuesday', '09:00:00', '10:00:00', '101'),
  (1, 1, 1, 'Wednesday', '09:00:00', '10:00:00', '101');
