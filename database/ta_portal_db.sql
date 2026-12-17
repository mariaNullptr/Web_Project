-- =========================================================
--  TA Portal - United International University
--  Database: ta_portal_db
--  Import this file in phpMyAdmin (Import tab) or run it
--  in the SQL tab. It creates the database, all tables and
--  some demo data.
--
--  Demo accounts (password for ALL of them is: 123456)
--    Admin   : admin@uiu.ac.bd
--    Faculty : sarah@uiu.ac.bd , james@uiu.ac.bd
--    Student : saika@uiu.ac.bd , priya@uiu.ac.bd ,
--              aarav@uiu.ac.bd , emily@uiu.ac.bd
-- =========================================================

CREATE DATABASE IF NOT EXISTS `ta_portal_db` DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci;
USE `ta_portal_db`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `report`;
DROP TABLE IF EXISTS `evaluation`;
DROP TABLE IF EXISTS `duty_schedule`;
DROP TABLE IF EXISTS `assignments`;
DROP TABLE IF EXISTS `application_sections`;
DROP TABLE IF EXISTS `applications`;
DROP TABLE IF EXISTS `position_skills`;
DROP TABLE IF EXISTS `lab_sections`;
DROP TABLE IF EXISTS `positions`;
DROP TABLE IF EXISTS `student_profile`;
DROP TABLE IF EXISTS `faculty_profile`;
DROP TABLE IF EXISTS `faculty_prfile`;
DROP TABLE IF EXISTS `user`;
SET FOREIGN_KEY_CHECKS = 1;


CREATE TABLE `user` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `Name` varchar(100) NOT NULL,
  `Email` varchar(100) NOT NULL,
  `Password` varchar(255) NOT NULL,
  `role` varchar(10) NOT NULL,
  `Avatar` varchar(1000) NOT NULL DEFAULT '',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`ID`),
  UNIQUE KEY `unique_email` (`Email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `student_profile` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `User_Id` int(11) NOT NULL,
  `student_id` varchar(20) NOT NULL DEFAULT '',
  `Credits` int(11) NOT NULL,
  `cgpa` float NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `User_id` (`User_Id`),
  CONSTRAINT `fk_student_user` FOREIGN KEY (`User_Id`) REFERENCES `user` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `faculty_profile` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `dept` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_user_id` (`user_id`),
  CONSTRAINT `fk_faculty_user` FOREIGN KEY (`user_id`) REFERENCES `user` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `positions` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `course_code` varchar(20) NOT NULL,
  `course_name` varchar(100) NOT NULL,
  `dept` varchar(50) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `slots` int(11) NOT NULL DEFAULT 1,
  `min_cgpa` float NOT NULL DEFAULT 3.0,
  `min_credits` int(11) NOT NULL DEFAULT 45,
  `deadline` date NOT NULL,
  `description` varchar(1000) NOT NULL,
  `status` varchar(10) NOT NULL DEFAULT 'Draft',
  PRIMARY KEY (`ID`),
  KEY `faculty_id` (`faculty_id`),
  CONSTRAINT `fk_position_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `user` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `position_skills` (
  `ID` int(11) NOT NULL AUTO_INCREMENT,
  `position_id` int(11) NOT NULL,
  `skill_name` varchar(200) NOT NULL,
  PRIMARY KEY (`ID`),
  KEY `position_id` (`position_id`),
  CONSTRAINT `fk_skill_position` FOREIGN KEY (`position_id`) REFERENCES `positions` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `lab_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `position_id` int(11) NOT NULL,
  `sec_name` varchar(3) NOT NULL,
  `schedule` varchar(100) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_labsec_position` (`position_id`),
  CONSTRAINT `fk_labsec_position` FOREIGN KEY (`position_id`) REFERENCES `positions` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `applications` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `position_id` int(11) NOT NULL,
  `student_user_id` int(11) NOT NULL,
  `cv_path` varchar(1000) NOT NULL DEFAULT '',
  `achievement` text NOT NULL,
  `notes` text NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Pending',
  `applied_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_position_id` (`position_id`),
  KEY `fk_student_user_id` (`student_user_id`),
  CONSTRAINT `fk_position_id` FOREIGN KEY (`position_id`) REFERENCES `positions` (`ID`) ON DELETE CASCADE,
  CONSTRAINT `fk_student_user_id` FOREIGN KEY (`student_user_id`) REFERENCES `user` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `application_sections` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `application_id` int(11) NOT NULL,
  `lab_section_id` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `fk_application_id` (`application_id`),
  KEY `fk_lab_section_id` (`lab_section_id`),
  CONSTRAINT `fk_application_id` FOREIGN KEY (`application_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lab_section_id` FOREIGN KEY (`lab_section_id`) REFERENCES `lab_sections` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `assignments` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `app_id` int(11) NOT NULL,
  `lab_sec_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `status` varchar(20) NOT NULL DEFAULT 'Active',
  `assigned_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_app_id` (`app_id`),
  KEY `fk_lab_sec_id` (`lab_sec_id`),
  KEY `fk_assign_faculty` (`faculty_id`),
  CONSTRAINT `fk_app_id` FOREIGN KEY (`app_id`) REFERENCES `applications` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_lab_sec_id` FOREIGN KEY (`lab_sec_id`) REFERENCES `lab_sections` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_assign_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `user` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

CREATE TABLE `duty_schedule` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `assignment_id` int(11) NOT NULL,
  `day` varchar(100) NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `duty_type` varchar(50) NOT NULL,
  `location` varchar(100) NOT NULL DEFAULT '',
  PRIMARY KEY (`id`),
  KEY `fk_assignment_id` (`assignment_id`),
  CONSTRAINT `fk_assignment_id` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `evaluation` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `assignment_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `semester` varchar(20) NOT NULL,
  `punctuality_score` int(11) NOT NULL,
  `lab_prep_score` int(11) NOT NULL,
  `interaction_score` int(11) NOT NULL,
  `grading_accuracy_score` int(11) NOT NULL,
  `initiative_score` int(11) NOT NULL,
  `overall_score` int(11) NOT NULL,
  `comments` text NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `fk_assignments_id` (`assignment_id`),
  KEY `fk_Facutly_id` (`faculty_id`),
  CONSTRAINT `fk_assignments_id` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_eval_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `user` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;


CREATE TABLE `report` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `assignment_id` int(11) NOT NULL,
  `faculty_id` int(11) NOT NULL,
  `issue_type` varchar(50) NOT NULL,
  `severity` enum('Low','Medium','High') NOT NULL DEFAULT 'Low',
  `description` text NOT NULL,
  `evidence_path` varchar(1000) NOT NULL DEFAULT '',
  `reported_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `assignment_id` (`assignment_id`),
  KEY `fk_faculty_ID` (`faculty_id`),
  CONSTRAINT `fk_report_assignment` FOREIGN KEY (`assignment_id`) REFERENCES `assignments` (`id`) ON DELETE CASCADE,
  CONSTRAINT `fk_report_faculty` FOREIGN KEY (`faculty_id`) REFERENCES `user` (`ID`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;



INSERT INTO `user` (`ID`, `Name`, `Email`, `Password`, `role`) VALUES
(1, 'Dr. Andrew Harrison', 'admin@uiu.ac.bd', '$2y$10$0ptj0hc4hxSxpmqWXPJJ2O9NszVif/FruIytmkuAjYkxwv0OqDn4G', 'admin'),
(2, 'Dr. Sarah Chen',      'sarah@uiu.ac.bd', '$2y$10$0ptj0hc4hxSxpmqWXPJJ2O9NszVif/FruIytmkuAjYkxwv0OqDn4G', 'faculty'),
(3, 'Prof. James Miller',  'james@uiu.ac.bd', '$2y$10$0ptj0hc4hxSxpmqWXPJJ2O9NszVif/FruIytmkuAjYkxwv0OqDn4G', 'faculty'),
(4, 'Saika Satter',        'saika@uiu.ac.bd', '$2y$10$0ptj0hc4hxSxpmqWXPJJ2O9NszVif/FruIytmkuAjYkxwv0OqDn4G', 'student'),
(5, 'Priya Sharma',        'priya@uiu.ac.bd', '$2y$10$0ptj0hc4hxSxpmqWXPJJ2O9NszVif/FruIytmkuAjYkxwv0OqDn4G', 'student'),
(6, 'Aarav Mehta',         'aarav@uiu.ac.bd', '$2y$10$0ptj0hc4hxSxpmqWXPJJ2O9NszVif/FruIytmkuAjYkxwv0OqDn4G', 'student'),
(7, 'Emily Watson',        'emily@uiu.ac.bd', '$2y$10$0ptj0hc4hxSxpmqWXPJJ2O9NszVif/FruIytmkuAjYkxwv0OqDn4G', 'student');

INSERT INTO `faculty_profile` (`user_id`, `dept`) VALUES
(2, 'Computer Science'),
(3, 'Electrical Eng.');

INSERT INTO `student_profile` (`User_Id`, `student_id`, `Credits`, `cgpa`) VALUES
(4, '0112330954', 78, 3.72),
(5, '0112330611', 64, 3.80),
(6, '0112330702', 82, 3.85),
(7, '0112330815', 90, 3.60);

INSERT INTO `positions` (`ID`, `course_code`, `course_name`, `dept`, `faculty_id`, `slots`, `min_cgpa`, `min_credits`, `deadline`, `description`, `status`) VALUES
(1, 'CS301',   'Data Structures',         'Computer Science', 2, 3, 3.5, 60, '2026-10-20', 'TAs will host weekly lab sessions on arrays, linked lists, trees and graphs, grade coding submissions and help students during office hours.', 'Published'),
(2, 'CS402',   'Artificial Intelligence', 'Computer Science', 2, 2, 3.6, 75, '2026-10-25', 'TAs will help students with search algorithms and machine learning labs written in Python, and check weekly assignments.', 'Published'),
(3, 'EE205',   'Circuit Analysis',        'Electrical Eng.',  3, 2, 3.5, 60, '2026-10-12', 'TAs will supervise breadboard labs, check lab reports and help students use lab equipment safely.', 'Published'),
(4, 'CS405',   'Operating Systems',       'Computer Science', 2, 4, 3.5, 60, '2026-11-01', 'TAs will explain process scheduling and memory management, grade C/C++ submissions and support teachers during exams.', 'Draft'),
(5, 'MATH102', 'Linear Algebra',          'Mathematics',      3, 2, 3.5, 60, '2026-09-20', 'TAs will run problem solving sessions and grade weekly quizzes.', 'Closed');

INSERT INTO `position_skills` (`position_id`, `skill_name`) VALUES
(1, 'C++'), (1, 'Problem Solving'), (1, 'Data Structures'),
(2, 'Python'), (2, 'Machine Learning'),
(3, 'Circuit Design'), (3, 'Lab Safety'),
(4, 'Linux'), (4, 'C Programming'), (4, 'Systems Architecture'),
(5, 'Matrices'), (5, 'Teaching');

INSERT INTO `lab_sections` (`id`, `position_id`, `sec_name`, `schedule`) VALUES
(1, 1, 'A', 'Mon/Wed 9:00 AM'),
(2, 1, 'B', 'Tue/Thu 11:00 AM'),
(3, 1, 'C', 'Fri 2:00 PM'),
(4, 2, 'A', 'Sun/Tue 10:00 AM'),
(5, 2, 'B', 'Wed 1:00 PM'),
(6, 3, 'A', 'Mon 11:00 AM'),
(7, 3, 'B', 'Thu 2:00 PM'),
(8, 4, 'A', 'Sat 9:00 AM'),
(9, 5, 'A', 'Sun 8:00 AM');

INSERT INTO `applications` (`id`, `position_id`, `student_user_id`, `cv_path`, `achievement`, `notes`, `status`, `applied_at`) VALUES
(1, 1, 4, '', 'Dean''s List Fall 2025\nResearch Assistant - ML Lab\nIoT Smart Campus Project - 2nd Place', '', 'Assigned',    '2026-09-12 10:45:00'),
(2, 1, 5, '', 'Programming Contest Finalist\nPeer Tutor for CS101', 'Free on weekdays after 11 AM.', 'Shortlisted', '2026-09-13 09:10:00'),
(3, 1, 6, '', 'Dean''s List Spring 2026', '', 'Eligible',    '2026-09-14 14:20:00'),
(4, 3, 4, '', 'Dean''s List Fall 2025', '', 'Pending',     '2026-09-20 11:00:00'),
(5, 2, 7, '', 'Kaggle Competition Top 10%\nAI Club Member', '', 'Pending',     '2026-09-22 16:30:00'),
(6, 3, 6, '', 'Robotics Club Lead', '', 'Pending',     '2026-09-25 12:15:00');

INSERT INTO `application_sections` (`application_id`, `lab_section_id`) VALUES
(1, 1), (1, 2),
(2, 1), (2, 2),
(3, 3),
(4, 6),
(5, 4),
(6, 7);

INSERT INTO `assignments` (`id`, `app_id`, `lab_sec_id`, `faculty_id`, `status`) VALUES
(1, 1, 2, 2, 'Active');

INSERT INTO `duty_schedule` (`assignment_id`, `day`, `start_time`, `end_time`, `duty_type`, `location`) VALUES
(1, 'Tuesday',  '11:00:00', '12:30:00', 'Lab Session Assistance', 'Lab 3, CS Building'),
(1, 'Tuesday',  '13:00:00', '14:00:00', 'Office Hours',           'Room 312, CS Building'),
(1, 'Thursday', '11:00:00', '12:30:00', 'Lab Session Assistance', 'Lab 3, CS Building');
