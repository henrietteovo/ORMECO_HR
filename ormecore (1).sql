-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Apr 26, 2026 at 02:29 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `ormecore`
--

-- --------------------------------------------------------

--
-- Table structure for table `activity_logs`
--

CREATE TABLE `activity_logs` (
  `log_id` int(11) NOT NULL,
  `user` varchar(100) NOT NULL,
  `action` varchar(255) NOT NULL,
  `module` varchar(100) NOT NULL,
  `date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `applicants`
--

CREATE TABLE `applicants` (
  `id` int(11) NOT NULL,
  `full_name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `phone` varchar(100) NOT NULL,
  `date_of_birth` date NOT NULL,
  `gender` enum('Male','Female') NOT NULL,
  `civil_status` enum('Single','Married','Divorced','Widowed','Others') NOT NULL,
  `nationality` varchar(100) NOT NULL,
  `position_applying` varchar(255) NOT NULL,
  `address` text NOT NULL,
  `application_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('Pending','Reviewed','Interview','Rejected','Hired') DEFAULT 'Pending',
  `is_active` tinyint(1) DEFAULT 1,
  `emergency_contact_name` varchar(255) NOT NULL,
  `emergency_contact_phone` varchar(100) NOT NULL,
  `skills` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `applicants`
--

INSERT INTO `applicants` (`id`, `full_name`, `email`, `phone`, `date_of_birth`, `gender`, `civil_status`, `nationality`, `position_applying`, `address`, `application_date`, `status`, `is_active`, `emergency_contact_name`, `emergency_contact_phone`, `skills`, `created_at`) VALUES
(1, 'John Doe', 'john.doe@email.com', '+639123456789', '1990-05-15', 'Male', 'Single', 'Filipino', 'Software Engineer', '123 Sample St, Manila, Philippines', '2026-04-15 09:33:02', 'Hired', 1, '', '', NULL, '2026-04-16 03:57:10'),
(2, 'Maria Santos', 'maria.santos@email.com', '+639987654321', '1988-12-03', 'Female', 'Married', 'Filipino', 'Product Manager', '456 Example Ave, Quezon City', '2026-04-15 09:33:02', 'Rejected', 1, '', '', NULL, '2026-04-16 03:57:10'),
(5, 'Romero, Henriette C.', 'henriettecromero@gmail.com', '09-000000000', '2003-06-05', 'Female', 'Single', 'Filipino-Spanish', 'Institutional Services Department', 'Pachoca, Calapan City', '2026-04-16 00:15:44', 'Pending', 1, 'Khyla De Guzman', '090909090999', '', '2026-04-16 03:57:10');

-- --------------------------------------------------------

--
-- Stand-in structure for view `applicant_full_profile`
-- (See below for the actual view)
--
CREATE TABLE `applicant_full_profile` (
`id` int(11)
,`full_name` varchar(255)
,`email` varchar(255)
,`phone` varchar(100)
,`date_of_birth` date
,`gender` enum('Male','Female')
,`civil_status` enum('Single','Married','Divorced','Widowed','Others')
,`nationality` varchar(100)
,`position_applying` varchar(255)
,`address` text
,`application_date` timestamp
,`status` enum('Pending','Reviewed','Interview','Rejected','Hired')
,`is_active` tinyint(1)
,`emergency_contact_name` varchar(255)
,`emergency_contact_phone` varchar(100)
,`total_experiences` bigint(21)
,`total_documents` bigint(21)
,`document_types` mediumtext
);

-- --------------------------------------------------------

--
-- Table structure for table `application_notes`
--

CREATE TABLE `application_notes` (
  `id` int(11) NOT NULL,
  `applicant_id` int(11) NOT NULL,
  `note_title` varchar(255) DEFAULT NULL,
  `note_content` text DEFAULT NULL,
  `note_type` enum('HR_Note','Interviewer_Note','Status_Update') DEFAULT 'HR_Note',
  `created_by` varchar(100) DEFAULT NULL,
  `created_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `id` int(11) NOT NULL,
  `applicant_id` int(11) NOT NULL,
  `document_type` enum('resume_cv','cover_letter','transcript_tor','diploma','certificate_training','others') NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_size` int(11) DEFAULT NULL,
  `mime_type` varchar(100) DEFAULT NULL,
  `uploaded_date` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `documents`
--

INSERT INTO `documents` (`id`, `applicant_id`, `document_type`, `file_name`, `file_path`, `file_size`, `mime_type`, `uploaded_date`) VALUES
(1, 1, 'resume_cv', 'john_doe_resume.pdf', '/uploads/applicants/1/resume_cv/john_doe_resume.pdf', 245, 'application/pdf', '2026-04-15 09:33:02'),
(2, 1, 'cover_letter', 'john_doe_cover_letter.pdf', '/uploads/applicants/1/cover_letter/john_doe_cover_letter.pdf', 128, 'application/pdf', '2026-04-15 09:33:02'),
(3, 1, 'transcript_tor', 'john_doe_tor.pdf', '/uploads/applicants/1/transcript_tor/john_doe_tor.pdf', 1560, 'application/pdf', '2026-04-15 09:33:02'),
(4, 2, 'resume_cv', 'maria_santos_cv.pdf', '/uploads/applicants/2/resume_cv/maria_santos_cv.pdf', 312, 'application/pdf', '2026-04-15 09:33:02'),
(5, 5, 'resume_cv', 'exresume.png', 'uploads/applicants/5/1776298544_exresume.png', 231, 'image/png', '2026-04-16 00:15:44'),
(6, 5, 'cover_letter', 'Q-AND-A.docx', 'uploads/applicants/5/1776298544_Q-AND-A.docx', 14, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', '2026-04-16 00:15:44'),
(7, 5, 'transcript_tor', 'Q-AND-A.docx', 'uploads/applicants/5/1776298544_Q-AND-A.docx', 14, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', '2026-04-16 00:15:44'),
(8, 5, 'diploma', 'Q-AND-A.docx', 'uploads/applicants/5/1776298544_Q-AND-A.docx', 14, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', '2026-04-16 00:15:44'),
(9, 5, '', 'Q-AND-A.docx', 'uploads/applicants/5/1776298544_Q-AND-A.docx', 14, 'application/vnd.openxmlformats-officedocument.wordprocessingml.document', '2026-04-16 00:15:44');

-- --------------------------------------------------------

--
-- Table structure for table `employee_activity`
--

CREATE TABLE `employee_activity` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `action` varchar(255) NOT NULL,
  `status` varchar(50) DEFAULT 'Completed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_documents`
--

CREATE TABLE `employee_documents` (
  `doc_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `file_name` varchar(255) DEFAULT NULL,
  `file_path` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_education`
--

CREATE TABLE `employee_education` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `primary_school` varchar(150) DEFAULT NULL,
  `primary_grad` date DEFAULT NULL,
  `secondary_school` varchar(150) DEFAULT NULL,
  `secondary_grad` date DEFAULT NULL,
  `tertiary_school` varchar(150) DEFAULT NULL,
  `tertiary_course` varchar(150) DEFAULT NULL,
  `tertiary_grad` date DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_education`
--

INSERT INTO `employee_education` (`id`, `user_id`, `primary_school`, `primary_grad`, `secondary_school`, `secondary_grad`, `tertiary_school`, `tertiary_course`, `tertiary_grad`) VALUES
(8, 10, '', '0000-00-00', '', '0000-00-00', '', '', '0000-00-00');

-- --------------------------------------------------------

--
-- Table structure for table `employee_evaluations`
--

CREATE TABLE `employee_evaluations` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `eval_date` varchar(50) DEFAULT NULL,
  `score` int(11) DEFAULT NULL,
  `remarks` text DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_family_contacts`
--

CREATE TABLE `employee_family_contacts` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(150) DEFAULT NULL,
  `relationship` varchar(50) DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `emergency` varchar(10) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_profiles`
--

CREATE TABLE `employee_profiles` (
  `profile_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `birthday` date DEFAULT NULL,
  `address` text DEFAULT NULL,
  `district` varchar(100) DEFAULT NULL,
  `position` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT NULL,
  `photo` varchar(255) DEFAULT NULL,
  `date_employed` date DEFAULT NULL,
  `first_name` varchar(100) DEFAULT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `last_name` varchar(100) DEFAULT NULL,
  `suffix` varchar(10) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `phone` varchar(50) DEFAULT NULL,
  `civil_status` varchar(50) DEFAULT NULL,
  `nationality` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `employee_profiles`
--

INSERT INTO `employee_profiles` (`profile_id`, `user_id`, `birthday`, `address`, `district`, `position`, `status`, `photo`, `date_employed`, `first_name`, `middle_name`, `last_name`, `suffix`, `email`, `phone`, `civil_status`, `nationality`) VALUES
(1, 10, '2026-04-03', 'Pachoca, Calapan City', NULL, NULL, NULL, '1776314589_expfp.png', '2026-04-16', 'Henriette', 'Castillo', 'Romero', '', 'henriettecromero@gmail.com', '09-000000000', 'Single', 'Filipino-Spanish');

-- --------------------------------------------------------

--
-- Table structure for table `employee_requests`
--

CREATE TABLE `employee_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(100) DEFAULT NULL,
  `status` varchar(50) DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_skills`
--

CREATE TABLE `employee_skills` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `skill_name` varchar(150) DEFAULT NULL,
  `skill_level` varchar(50) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `employee_trainings`
--

CREATE TABLE `employee_trainings` (
  `training_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `title` varchar(255) NOT NULL,
  `file` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `interviews`
--

CREATE TABLE `interviews` (
  `id` int(11) NOT NULL,
  `applicant_id` int(11) NOT NULL,
  `interview_round` int(11) DEFAULT 1,
  `interview_type` enum('Phone','Video','In-person','Technical') NOT NULL,
  `scheduled_date` datetime DEFAULT NULL,
  `interviewer_name` varchar(255) DEFAULT NULL,
  `status` enum('Scheduled','Completed','Rescheduled','Cancelled') DEFAULT 'Scheduled',
  `feedback` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `jobs`
--

CREATE TABLE `jobs` (
  `job_id` int(11) NOT NULL,
  `job_title` varchar(150) NOT NULL,
  `department` varchar(100) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `location` varchar(150) DEFAULT NULL,
  `status` enum('open','closed') DEFAULT 'open',
  `salary` decimal(10,2) DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int(11) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('HR','Employee','GM','Master') NOT NULL DEFAULT 'Employee',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `username`, `password_hash`, `role`, `created_at`) VALUES
(2, 'employee1', '$2y$10$examplehashhere', 'Employee', '2026-04-16 00:37:25'),
(3, 'gm_user', '$2y$10$examplehashhere', 'GM', '2026-04-16 00:37:25'),
(4, 'master_admin', '$2y$10$examplehashhere', 'Master', '2026-04-16 00:37:25'),
(5, 'Henriette', '12345', 'HR', '2026-04-16 00:41:57'),
(6, 'Archie', '12345', 'Employee', '2026-04-16 00:42:13'),
(8, 'hr_user', '$2y$10$wH7YQz9Q6YFZ3nXk0bTq9uZzK7QFQyYzH3QWQzvQzXz8Yz8kYp7lG', 'HR', '2026-04-16 00:52:46'),
(9, 'hr_admin', '$2y$10$wH8K7QW6Y6qv9F6XqYF9eOZzPzQJ1cRr7Q6FJzG8yYl1bV7zYk9K2', 'HR', '2026-04-16 00:59:12'),
(10, 'Henriette Romero', '$2y$10$y8Lnoh0v2IrIKMmbmEtptecGe4ObyeuRUWpz2GmWV.G4Gd0GzE782', 'HR', '2026-04-16 01:00:16'),
(11, 'Archie Pereye', '$2y$10$yg20ieyrKEB/AJpLtOzhL.Vz.ytYYq1cyMuTgTXNe3VtWVIaDvvOy', 'Employee', '2026-04-16 01:00:47');

-- --------------------------------------------------------

--
-- Table structure for table `user_requests`
--

CREATE TABLE `user_requests` (
  `request_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `category` varchar(100) NOT NULL,
  `description` text NOT NULL,
  `date_needed` date DEFAULT NULL,
  `status` enum('Pending','Approved','Declined') DEFAULT 'Pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_requests`
--

INSERT INTO `user_requests` (`request_id`, `user_id`, `type`, `category`, `description`, `date_needed`, `status`, `created_at`) VALUES
(1, 11, 'Leaves', 'Birthday Leave', 'Hehe beke nemen', NULL, '', '2026-04-16 01:26:16'),
(9, 11, 'Leaves', 'Vacation Leave', 'N/A', NULL, 'Pending', '2026-04-16 07:40:31');

-- --------------------------------------------------------

--
-- Table structure for table `work_experience`
--

CREATE TABLE `work_experience` (
  `id` int(11) NOT NULL,
  `applicant_id` int(11) NOT NULL,
  `job_title` varchar(255) NOT NULL,
  `company_name` varchar(255) NOT NULL,
  `start_date` date DEFAULT NULL,
  `end_date` date DEFAULT NULL,
  `is_current` tinyint(1) DEFAULT 0,
  `responsibilities` text DEFAULT NULL,
  `experience_order` int(11) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `work_experience`
--

INSERT INTO `work_experience` (`id`, `applicant_id`, `job_title`, `company_name`, `start_date`, `end_date`, `is_current`, `responsibilities`, `experience_order`) VALUES
(1, 1, 'Senior Software Developer', 'TechCorp Inc', '2020-01-01', NULL, 0, 'Led development team, built scalable applications, improved performance by 40%', 1),
(2, 1, 'Junior Developer', 'StartUpXYZ', '2018-06-01', '2019-12-31', 0, 'Developed web applications using React and Node.js', 1),
(3, 2, 'Product Manager', 'GlobalTech', '2019-03-01', NULL, 0, 'Managed product lifecycle, coordinated with engineering teams', 1);

-- --------------------------------------------------------

--
-- Structure for view `applicant_full_profile`
--
DROP TABLE IF EXISTS `applicant_full_profile`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `applicant_full_profile`  AS SELECT `a`.`id` AS `id`, `a`.`full_name` AS `full_name`, `a`.`email` AS `email`, `a`.`phone` AS `phone`, `a`.`date_of_birth` AS `date_of_birth`, `a`.`gender` AS `gender`, `a`.`civil_status` AS `civil_status`, `a`.`nationality` AS `nationality`, `a`.`position_applying` AS `position_applying`, `a`.`address` AS `address`, `a`.`application_date` AS `application_date`, `a`.`status` AS `status`, `a`.`is_active` AS `is_active`, `a`.`emergency_contact_name` AS `emergency_contact_name`, `a`.`emergency_contact_phone` AS `emergency_contact_phone`, count(`we`.`id`) AS `total_experiences`, count(`d`.`id`) AS `total_documents`, group_concat(`d`.`document_type` separator ',') AS `document_types` FROM ((`applicants` `a` left join `work_experience` `we` on(`a`.`id` = `we`.`applicant_id`)) left join `documents` `d` on(`a`.`id` = `d`.`applicant_id`)) GROUP BY `a`.`id` ;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `activity_logs`
--
ALTER TABLE `activity_logs`
  ADD PRIMARY KEY (`log_id`);

--
-- Indexes for table `applicants`
--
ALTER TABLE `applicants`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_email` (`email`),
  ADD KEY `idx_position` (`position_applying`),
  ADD KEY `idx_status` (`status`);

--
-- Indexes for table `application_notes`
--
ALTER TABLE `application_notes`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_applicant_note` (`applicant_id`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_applicant_doc` (`applicant_id`,`document_type`);

--
-- Indexes for table `employee_activity`
--
ALTER TABLE `employee_activity`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_documents`
--
ALTER TABLE `employee_documents`
  ADD PRIMARY KEY (`doc_id`);

--
-- Indexes for table `employee_education`
--
ALTER TABLE `employee_education`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_evaluations`
--
ALTER TABLE `employee_evaluations`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_family_contacts`
--
ALTER TABLE `employee_family_contacts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_profiles`
--
ALTER TABLE `employee_profiles`
  ADD PRIMARY KEY (`profile_id`);

--
-- Indexes for table `employee_requests`
--
ALTER TABLE `employee_requests`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_skills`
--
ALTER TABLE `employee_skills`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `employee_trainings`
--
ALTER TABLE `employee_trainings`
  ADD PRIMARY KEY (`training_id`);

--
-- Indexes for table `interviews`
--
ALTER TABLE `interviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_applicant_interview` (`applicant_id`);

--
-- Indexes for table `jobs`
--
ALTER TABLE `jobs`
  ADD PRIMARY KEY (`job_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `user_requests`
--
ALTER TABLE `user_requests`
  ADD PRIMARY KEY (`request_id`);

--
-- Indexes for table `work_experience`
--
ALTER TABLE `work_experience`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_applicant` (`applicant_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `activity_logs`
--
ALTER TABLE `activity_logs`
  MODIFY `log_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `applicants`
--
ALTER TABLE `applicants`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `application_notes`
--
ALTER TABLE `application_notes`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `employee_activity`
--
ALTER TABLE `employee_activity`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_documents`
--
ALTER TABLE `employee_documents`
  MODIFY `doc_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_education`
--
ALTER TABLE `employee_education`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `employee_evaluations`
--
ALTER TABLE `employee_evaluations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_family_contacts`
--
ALTER TABLE `employee_family_contacts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_profiles`
--
ALTER TABLE `employee_profiles`
  MODIFY `profile_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `employee_requests`
--
ALTER TABLE `employee_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_skills`
--
ALTER TABLE `employee_skills`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `employee_trainings`
--
ALTER TABLE `employee_trainings`
  MODIFY `training_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `interviews`
--
ALTER TABLE `interviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `jobs`
--
ALTER TABLE `jobs`
  MODIFY `job_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `user_requests`
--
ALTER TABLE `user_requests`
  MODIFY `request_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `work_experience`
--
ALTER TABLE `work_experience`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `application_notes`
--
ALTER TABLE `application_notes`
  ADD CONSTRAINT `application_notes_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `interviews`
--
ALTER TABLE `interviews`
  ADD CONSTRAINT `interviews_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `work_experience`
--
ALTER TABLE `work_experience`
  ADD CONSTRAINT `work_experience_ibfk_1` FOREIGN KEY (`applicant_id`) REFERENCES `applicants` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
