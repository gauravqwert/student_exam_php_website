-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 13, 2025 at 11:09 AM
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
-- Database: `nsvt_aec`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `username` varchar(100) DEFAULT NULL,
  `institute_name` varchar(255) DEFAULT NULL,
  `plan` varchar(50) DEFAULT NULL,
  `mobile` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `state` varchar(100) DEFAULT NULL,
  `pincode` varchar(10) DEFAULT NULL,
  `login_status` enum('enabled','disabled') DEFAULT 'enabled',
  `member_since` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `email`, `password`, `username`, `institute_name`, `plan`, `mobile`, `address`, `state`, `pincode`, `login_status`, `member_since`, `created_at`) VALUES
(1, 'admin@nsvt.com', 'admin123', 'Brijesh Patel', 'H and B Computer Education - Maninagar', 'STARTUP', '9427864076', '203-204, 2nd floor, Ravis complex, above sales India, maninagar cross road, Maninagar, Ahmedabad, Gujarat 380008', 'Gujarat', '380008', 'enabled', '2025-01-01', '2025-11-04 06:35:56');

-- --------------------------------------------------------

--
-- Table structure for table `admit_cards`
--

CREATE TABLE `admit_cards` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `exam_id` int(11) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `exam_venue` varchar(255) DEFAULT NULL,
  `exam_time` time DEFAULT NULL,
  `status` enum('generated','downloaded') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admit_cards`
--

INSERT INTO `admit_cards` (`id`, `student_id`, `exam_id`, `issue_date`, `exam_venue`, `exam_time`, `status`, `created_at`) VALUES
(1, 1, 1, '2025-11-05', 'Maninagar', '10:00:00', 'generated', '2025-11-05 00:26:16');

-- --------------------------------------------------------

--
-- Table structure for table `attendance`
--

CREATE TABLE `attendance` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `attendance_date` date DEFAULT NULL,
  `status` enum('present','absent') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `attendance`
--

INSERT INTO `attendance` (`id`, `student_id`, `course_id`, `attendance_date`, `status`, `created_at`) VALUES
(1, 1, 1, '2025-11-04', 'present', '2025-11-05 00:19:49');

-- --------------------------------------------------------

--
-- Table structure for table `certificates`
--

CREATE TABLE `certificates` (
  `id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `grade` varchar(5) NOT NULL,
  `percentage` decimal(5,2) NOT NULL,
  `duration` varchar(50) NOT NULL,
  `center_name` varchar(255) DEFAULT NULL,
  `status` enum('generated','downloaded') DEFAULT 'generated',
  `issue_date` datetime DEFAULT current_timestamp(),
  `download_date` datetime DEFAULT NULL,
  `marks_obtained` decimal(5,2) DEFAULT NULL,
  `total_marks` decimal(5,2) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `certificates`
--

INSERT INTO `certificates` (`id`, `student_id`, `exam_id`, `grade`, `percentage`, `duration`, `center_name`, `status`, `issue_date`, `download_date`, `marks_obtained`, `total_marks`) VALUES
(1, 1, 1, 'A', 75.00, '6 Months', 'Maninagar', 'downloaded', '2025-11-12 09:36:06', '2025-11-12 14:40:06', 75.00, 100.00),
(2, 3, 1, 'A', 80.00, '2.5 month', 'Maninagar', 'downloaded', '2025-11-12 15:09:43', '2025-11-13 10:56:52', 80.00, 100.00),
(5, 2, 1, 'A', 78.00, '6 Months', 'Gandhinagar', 'downloaded', '2025-11-13 13:47:12', '2025-11-13 13:47:20', 78.00, 100.00);

-- --------------------------------------------------------

--
-- Table structure for table `courses`
--

CREATE TABLE `courses` (
  `id` int(11) NOT NULL,
  `course_name` varchar(100) DEFAULT NULL,
  `course_code` varchar(20) DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `fees` decimal(10,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `courses`
--

INSERT INTO `courses` (`id`, `course_name`, `course_code`, `duration`, `fees`, `description`, `created_at`) VALUES
(1, 'Computer Science', 'CS101', '6 Months', 15000.00, '', '2025-11-04 06:35:56'),
(2, 'Information Technology', 'IT102', '6 Months', 12000.00, NULL, '2025-11-04 06:35:56');

-- --------------------------------------------------------

--
-- Table structure for table `dispatched_items`
--

CREATE TABLE `dispatched_items` (
  `id` int(11) NOT NULL,
  `item_name` varchar(255) DEFAULT NULL,
  `student_id` int(11) DEFAULT NULL,
  `dispatch_date` date DEFAULT NULL,
  `tracking_number` varchar(100) DEFAULT NULL,
  `status` enum('dispatched','delivered','in_transit') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `dispatched_items`
--

INSERT INTO `dispatched_items` (`id`, `item_name`, `student_id`, `dispatch_date`, `tracking_number`, `status`, `created_at`) VALUES
(2, 'Certificate', 1, '2025-11-04', '1', 'delivered', '2025-11-04 16:31:02');

-- --------------------------------------------------------

--
-- Table structure for table `event_photos`
--

CREATE TABLE `event_photos` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `photo_path` varchar(255) NOT NULL,
  `caption` text DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `event_registrations`
--

CREATE TABLE `event_registrations` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `registration_date` timestamp NOT NULL DEFAULT current_timestamp(),
  `status` enum('registered','attended','cancelled') DEFAULT 'registered'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `event_registrations`
--

INSERT INTO `event_registrations` (`id`, `event_id`, `student_id`, `registration_date`, `status`) VALUES
(3, 1, 1, '2025-11-05 06:26:40', 'registered');

-- --------------------------------------------------------

--
-- Table structure for table `event_reports`
--

CREATE TABLE `event_reports` (
  `id` int(11) NOT NULL,
  `event_id` int(11) NOT NULL,
  `report_path` varchar(255) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `uploaded_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `exam_questions`
--

CREATE TABLE `exam_questions` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `question_number` int(11) NOT NULL,
  `question_text` text NOT NULL,
  `option_a` varchar(255) NOT NULL,
  `option_b` varchar(255) NOT NULL,
  `option_c` varchar(255) NOT NULL,
  `option_d` varchar(255) NOT NULL,
  `correct_answer` enum('A','B','C','D') NOT NULL,
  `marks` int(11) DEFAULT 4,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_questions`
--

INSERT INTO `exam_questions` (`id`, `exam_id`, `question_number`, `question_text`, `option_a`, `option_b`, `option_c`, `option_d`, `correct_answer`, `marks`, `created_at`) VALUES
(1, 1, 1, 'What is CCC', 'Computer Course of Concepts', 'Abc', 'Def', 'GHI', 'A', 1, '2025-11-05 01:19:48'),
(2, 1, 2, 'Sample question 2 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(3, 1, 3, 'Sample question 3 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(4, 1, 4, 'Sample question 4 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(5, 1, 5, 'Sample question 5 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(6, 1, 6, 'Sample question 6 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(7, 1, 7, 'Sample question 7 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(8, 1, 8, 'Sample question 8 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(9, 1, 9, 'Sample question 9 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(10, 1, 10, 'Sample question 10 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(11, 1, 11, 'Sample question 11 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(12, 1, 12, 'Sample question 12 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(13, 1, 13, 'Sample question 13 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(14, 1, 14, 'Sample question 14 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(15, 1, 15, 'Sample question 15 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(16, 1, 16, 'Sample question 16 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(17, 1, 17, 'Sample question 17 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(18, 1, 18, 'Sample question 18 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(19, 1, 19, 'Sample question 19 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(20, 1, 20, 'Sample question 20 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(21, 1, 21, 'Sample question 21 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(22, 1, 22, 'Sample question 22 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(23, 1, 23, 'Sample question 23 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(24, 1, 24, 'Sample question 24 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(25, 1, 25, 'Sample question 25 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(26, 1, 26, 'Sample question 26 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(27, 1, 27, 'Sample question 27 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(28, 1, 28, 'Sample question 28 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(29, 1, 29, 'Sample question 29 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(30, 1, 30, 'Sample question 30 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(31, 1, 31, 'Sample question 31 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(32, 1, 32, 'Sample question 32 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(33, 1, 33, 'Sample question 33 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(34, 1, 34, 'Sample question 34 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(35, 1, 35, 'Sample question 35 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(36, 1, 36, 'Sample question 36 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(37, 1, 37, 'Sample question 37 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(38, 1, 38, 'Sample question 38 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(39, 1, 39, 'Sample question 39 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(40, 1, 40, 'Sample question 40 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(41, 1, 41, 'Sample question 41 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(42, 1, 42, 'Sample question 42 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(43, 1, 43, 'Sample question 43 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(44, 1, 44, 'Sample question 44 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(45, 1, 45, 'Sample question 45 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(46, 1, 46, 'Sample question 46 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(47, 1, 47, 'Sample question 47 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(48, 1, 48, 'Sample question 48 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(49, 1, 49, 'Sample question 49 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(50, 1, 50, 'Sample question 50 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(51, 1, 51, 'Sample question 51 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(52, 1, 52, 'Sample question 52 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(53, 1, 53, 'Sample question 53 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(54, 1, 54, 'Sample question 54 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(55, 1, 55, 'Sample question 55 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(56, 1, 56, 'Sample question 56 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(57, 1, 57, 'Sample question 57 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(58, 1, 58, 'Sample question 58 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(59, 1, 59, 'Sample question 59 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(60, 1, 60, 'Sample question 60 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(61, 1, 61, 'Sample question 61 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(62, 1, 62, 'Sample question 62 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(63, 1, 63, 'Sample question 63 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(64, 1, 64, 'Sample question 64 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(65, 1, 65, 'Sample question 65 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(66, 1, 66, 'Sample question 66 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(67, 1, 67, 'Sample question 67 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(68, 1, 68, 'Sample question 68 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(69, 1, 69, 'Sample question 69 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(70, 1, 70, 'Sample question 70 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(71, 1, 71, 'Sample question 71 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(72, 1, 72, 'Sample question 72 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(73, 1, 73, 'Sample question 73 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(74, 1, 74, 'Sample question 74 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(75, 1, 75, 'Sample question 75 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(76, 1, 76, 'Sample question 76 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(77, 1, 77, 'Sample question 77 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(78, 1, 78, 'Sample question 78 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(79, 1, 79, 'Sample question 79 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(80, 1, 80, 'Sample question 80 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(81, 1, 81, 'Sample question 81 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(82, 1, 82, 'Sample question 82 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(83, 1, 83, 'Sample question 83 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(84, 1, 84, 'Sample question 84 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(85, 1, 85, 'Sample question 85 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(86, 1, 86, 'Sample question 86 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(87, 1, 87, 'Sample question 87 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(88, 1, 88, 'Sample question 88 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(89, 1, 89, 'Sample question 89 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(90, 1, 90, 'Sample question 90 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(91, 1, 91, 'Sample question 91 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(92, 1, 92, 'Sample question 92 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(93, 1, 93, 'Sample question 93 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(94, 1, 94, 'Sample question 94 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-05 01:19:48'),
(95, 1, 95, 'Sample question 95 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(96, 1, 96, 'Sample question 96 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-05 01:19:48'),
(97, 1, 97, 'Sample question 97 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(98, 1, 98, 'Sample question 98 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-05 01:19:48'),
(99, 1, 99, 'Sample question 99 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(100, 1, 100, 'Sample question 100 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-05 01:19:48'),
(602, 10, 1, 'Sample question 1 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(603, 10, 2, 'Sample question 2 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(604, 10, 3, 'Sample question 3 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(605, 10, 4, 'Sample question 4 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(606, 10, 5, 'Sample question 5 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(607, 10, 6, 'Sample question 6 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(608, 10, 7, 'Sample question 7 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(609, 10, 8, 'Sample question 8 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(610, 10, 9, 'Sample question 9 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(611, 10, 10, 'Sample question 10 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(612, 10, 11, 'Sample question 11 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(613, 10, 12, 'Sample question 12 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(614, 10, 13, 'Sample question 13 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(615, 10, 14, 'Sample question 14 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(616, 10, 15, 'Sample question 15 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(617, 10, 16, 'Sample question 16 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(618, 10, 17, 'Sample question 17 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(619, 10, 18, 'Sample question 18 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(620, 10, 19, 'Sample question 19 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(621, 10, 20, 'Sample question 20 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(622, 10, 21, 'Sample question 21 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(623, 10, 22, 'Sample question 22 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(624, 10, 23, 'Sample question 23 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(625, 10, 24, 'Sample question 24 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(626, 10, 25, 'Sample question 25 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(627, 10, 26, 'Sample question 26 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(628, 10, 27, 'Sample question 27 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(629, 10, 28, 'Sample question 28 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(630, 10, 29, 'Sample question 29 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(631, 10, 30, 'Sample question 30 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(632, 10, 31, 'Sample question 31 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(633, 10, 32, 'Sample question 32 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(634, 10, 33, 'Sample question 33 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(635, 10, 34, 'Sample question 34 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(636, 10, 35, 'Sample question 35 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(637, 10, 36, 'Sample question 36 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(638, 10, 37, 'Sample question 37 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(639, 10, 38, 'Sample question 38 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(640, 10, 39, 'Sample question 39 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(641, 10, 40, 'Sample question 40 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(642, 10, 41, 'Sample question 41 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(643, 10, 42, 'Sample question 42 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(644, 10, 43, 'Sample question 43 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(645, 10, 44, 'Sample question 44 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(646, 10, 45, 'Sample question 45 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(647, 10, 46, 'Sample question 46 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(648, 10, 47, 'Sample question 47 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(649, 10, 48, 'Sample question 48 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(650, 10, 49, 'Sample question 49 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(651, 10, 50, 'Sample question 50 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(652, 10, 51, 'Sample question 51 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(653, 10, 52, 'Sample question 52 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(654, 10, 53, 'Sample question 53 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(655, 10, 54, 'Sample question 54 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(656, 10, 55, 'Sample question 55 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(657, 10, 56, 'Sample question 56 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(658, 10, 57, 'Sample question 57 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(659, 10, 58, 'Sample question 58 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(660, 10, 59, 'Sample question 59 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(661, 10, 60, 'Sample question 60 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(662, 10, 61, 'Sample question 61 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(663, 10, 62, 'Sample question 62 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(664, 10, 63, 'Sample question 63 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(665, 10, 64, 'Sample question 64 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(666, 10, 65, 'Sample question 65 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(667, 10, 66, 'Sample question 66 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(668, 10, 67, 'Sample question 67 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(669, 10, 68, 'Sample question 68 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(670, 10, 69, 'Sample question 69 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(671, 10, 70, 'Sample question 70 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(672, 10, 71, 'Sample question 71 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(673, 10, 72, 'Sample question 72 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(674, 10, 73, 'Sample question 73 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(675, 10, 74, 'Sample question 74 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(676, 10, 75, 'Sample question 75 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(677, 10, 76, 'Sample question 76 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(678, 10, 77, 'Sample question 77 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(679, 10, 78, 'Sample question 78 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(680, 10, 79, 'Sample question 79 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(681, 10, 80, 'Sample question 80 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(682, 10, 81, 'Sample question 81 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(683, 10, 82, 'Sample question 82 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(684, 10, 83, 'Sample question 83 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(685, 10, 84, 'Sample question 84 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(686, 10, 85, 'Sample question 85 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(687, 10, 86, 'Sample question 86 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(688, 10, 87, 'Sample question 87 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(689, 10, 88, 'Sample question 88 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(690, 10, 89, 'Sample question 89 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(691, 10, 90, 'Sample question 90 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'D', 1, '2025-11-13 08:16:01'),
(692, 10, 91, 'Sample question 91 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(693, 10, 92, 'Sample question 92 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(694, 10, 93, 'Sample question 93 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(695, 10, 94, 'Sample question 94 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(696, 10, 95, 'Sample question 95 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(697, 10, 96, 'Sample question 96 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'C', 1, '2025-11-13 08:16:01'),
(698, 10, 97, 'Sample question 97 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(699, 10, 98, 'Sample question 98 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01'),
(700, 10, 99, 'Sample question 99 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'B', 1, '2025-11-13 08:16:01'),
(701, 10, 100, 'Sample question 100 for Computer Science?', 'Option A', 'Option B', 'Option C', 'Option D', 'A', 1, '2025-11-13 08:16:01');

-- --------------------------------------------------------

--
-- Table structure for table `exam_requests`
--

CREATE TABLE `exam_requests` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `request_date` date DEFAULT NULL,
  `exam_date` date DEFAULT NULL,
  `status` enum('pending','approved','rejected') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_requests`
--

INSERT INTO `exam_requests` (`id`, `student_id`, `course_id`, `request_date`, `exam_date`, `status`, `created_at`) VALUES
(1, 1, 1, '2025-11-04', '2025-11-04', 'approved', '2025-11-04 15:54:47'),
(7, 1, 1, '2025-11-05', '2025-11-05', 'approved', '2025-11-05 08:37:45'),
(8, 1, 1, '2025-11-12', '2025-11-12', 'approved', '2025-11-12 09:13:15'),
(9, 3, 1, '2025-11-12', '2025-11-12', 'approved', '2025-11-12 09:36:19'),
(10, 2, 1, '2025-11-13', '2025-11-13', 'approved', '2025-11-13 08:15:08');

-- --------------------------------------------------------

--
-- Table structure for table `exam_results`
--

CREATE TABLE `exam_results` (
  `id` int(11) NOT NULL,
  `exam_id` int(11) NOT NULL,
  `student_id` int(11) NOT NULL,
  `total_questions` int(11) NOT NULL,
  `correct_answers` int(11) NOT NULL,
  `wrong_answers` int(11) NOT NULL,
  `unattempted` int(11) NOT NULL,
  `total_marks` decimal(5,2) NOT NULL,
  `percentage` decimal(5,2) NOT NULL,
  `status` enum('Pass','Fail') NOT NULL,
  `submitted_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `exam_results`
--

INSERT INTO `exam_results` (`id`, `exam_id`, `student_id`, `total_questions`, `correct_answers`, `wrong_answers`, `unattempted`, `total_marks`, `percentage`, `status`, `submitted_at`) VALUES
(1, 1, 1, 100, 0, 0, 100, 0.00, 0.00, 'Fail', '2025-11-05 01:35:59'),
(4, 7, 1, 100, 6, 20, 74, 4.00, 1.00, 'Fail', '2025-11-05 09:02:02'),
(5, 8, 1, 100, 0, 1, 99, 0.00, 0.00, 'Fail', '2025-11-12 09:14:07'),
(6, 9, 3, 100, 0, 2, 98, 0.00, 0.00, 'Fail', '2025-11-12 09:38:19'),
(7, 10, 2, 100, 2, 7, 91, 0.00, 0.00, 'Fail', '2025-11-13 08:16:36');

-- --------------------------------------------------------

--
-- Table structure for table `id_cards`
--

CREATE TABLE `id_cards` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `card_number` varchar(50) DEFAULT NULL,
  `issue_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('active','expired') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `id_cards`
--

INSERT INTO `id_cards` (`id`, `student_id`, `card_number`, `issue_date`, `expiry_date`, `photo_path`, `status`, `created_at`) VALUES
(2, 1, 'NSVT202511050001', '2025-11-05', '2026-11-04', 'uploads/id_card_photos/690a921b03d38_1762300443.jpg', 'active', '2025-11-04 23:54:03');

-- --------------------------------------------------------

--
-- Table structure for table `internal_marks`
--

CREATE TABLE `internal_marks` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `course_id` int(11) DEFAULT NULL,
  `subject` varchar(100) DEFAULT NULL,
  `marks_obtained` int(11) DEFAULT NULL,
  `total_marks` int(11) DEFAULT NULL,
  `exam_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `internal_marks`
--

INSERT INTO `internal_marks` (`id`, `student_id`, `course_id`, `subject`, `marks_obtained`, `total_marks`, `exam_date`, `created_at`) VALUES
(2, 1, 1, 'Computer Science', 86, 100, '2025-11-04', '2025-11-04 16:17:30'),
(5, 1, 2, 'Information Technology', 0, 400, '2025-11-05', '2025-11-05 08:36:39'),
(6, 1, 1, 'Computer Science', 4, 400, '2025-11-05', '2025-11-05 09:02:02'),
(7, 1, 1, 'Computer Science', 0, 400, '2025-11-12', '2025-11-12 09:14:07'),
(8, 3, 1, 'Computer Science', 0, 400, '2025-11-12', '2025-11-12 09:38:19'),
(9, 2, 1, 'Computer Science', 0, 400, '2025-11-13', '2025-11-13 08:16:36');

-- --------------------------------------------------------

--
-- Table structure for table `ledger`
--

CREATE TABLE `ledger` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `transaction_type` enum('debit','credit') DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `transaction_date` date DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `ledger`
--

INSERT INTO `ledger` (`id`, `student_id`, `transaction_type`, `amount`, `description`, `transaction_date`, `created_at`) VALUES
(1, 1, 'debit', 5000.00, 'Testing', '2025-11-04', '2025-11-04 16:32:50');

-- --------------------------------------------------------

--
-- Table structure for table `news_events`
--

CREATE TABLE `news_events` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `event_date` date DEFAULT NULL,
  `venue` varchar(255) DEFAULT NULL,
  `status` enum('active','completed') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `news_events`
--

INSERT INTO `news_events` (`id`, `title`, `description`, `event_date`, `venue`, `status`, `created_at`) VALUES
(1, 'Testing New Events', 'Testing events', '2025-11-05', 'Maninagar', 'active', '2025-11-05 00:10:39');

-- --------------------------------------------------------

--
-- Table structure for table `notices`
--

CREATE TABLE `notices` (
  `id` int(11) NOT NULL,
  `title` varchar(255) DEFAULT NULL,
  `content` text DEFAULT NULL,
  `publish_date` date DEFAULT NULL,
  `expiry_date` date DEFAULT NULL,
  `status` enum('active','expired') DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notices`
--

INSERT INTO `notices` (`id`, `title`, `content`, `publish_date`, `expiry_date`, `status`, `created_at`) VALUES
(1, 'Testing', 'Testing', '2025-11-05', '2025-11-06', 'active', '2025-11-05 00:03:27');

-- --------------------------------------------------------

--
-- Table structure for table `online_payments`
--

CREATE TABLE `online_payments` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `status` enum('success','failed','pending') DEFAULT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `students`
--

CREATE TABLE `students` (
  `id` int(11) NOT NULL,
  `student_id` varchar(20) DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `full_name` varchar(100) DEFAULT NULL,
  `course` varchar(100) DEFAULT NULL,
  `phone` varchar(15) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `students`
--

INSERT INTO `students` (`id`, `student_id`, `email`, `password`, `full_name`, `course`, `phone`, `address`, `created_at`) VALUES
(1, '1', 'student1@nsvt.com', 'student123', 'Rahul Sharma', 'Computer Science', '9876543210', 'Abc Colony , Maninagar', '2025-11-04 06:35:56'),
(2, '2', 'student2@nsvt.com', 'student123', 'Priya Patel', 'Information Technology', '9876543211', NULL, '2025-11-04 06:35:56'),
(3, '3', 'abc@gmail.com', '123456', 'Def', 'CCC', '7894561230', NULL, '2025-11-12 09:34:59');

-- --------------------------------------------------------

--
-- Table structure for table `student_exam_attempts`
--

CREATE TABLE `student_exam_attempts` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `exam_id` int(11) DEFAULT NULL,
  `started_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `submitted_at` timestamp NULL DEFAULT NULL,
  `score` decimal(5,2) DEFAULT NULL,
  `status` enum('in_progress','completed','expired') DEFAULT 'in_progress'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_messages`
--

CREATE TABLE `student_messages` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `subject` varchar(255) DEFAULT NULL,
  `message` text DEFAULT NULL,
  `from_admin` tinyint(1) DEFAULT 1,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `student_payment_history`
--

CREATE TABLE `student_payment_history` (
  `id` int(11) NOT NULL,
  `student_id` int(11) DEFAULT NULL,
  `amount` decimal(10,2) DEFAULT NULL,
  `payment_date` date DEFAULT NULL,
  `purpose` varchar(255) DEFAULT NULL,
  `status` enum('pending','success','failed') DEFAULT NULL,
  `transaction_id` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `admit_cards`
--
ALTER TABLE `admit_cards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `attendance`
--
ALTER TABLE `attendance`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `certificates`
--
ALTER TABLE `certificates`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Indexes for table `courses`
--
ALTER TABLE `courses`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `dispatched_items`
--
ALTER TABLE `dispatched_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `event_photos`
--
ALTER TABLE `event_photos`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `event_registrations`
--
ALTER TABLE `event_registrations`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_registration` (`event_id`,`student_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `event_reports`
--
ALTER TABLE `event_reports`
  ADD PRIMARY KEY (`id`),
  ADD KEY `event_id` (`event_id`);

--
-- Indexes for table `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Indexes for table `exam_requests`
--
ALTER TABLE `exam_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `exam_results`
--
ALTER TABLE `exam_results`
  ADD PRIMARY KEY (`id`),
  ADD KEY `exam_id` (`exam_id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `id_cards`
--
ALTER TABLE `id_cards`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `internal_marks`
--
ALTER TABLE `internal_marks`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `course_id` (`course_id`);

--
-- Indexes for table `ledger`
--
ALTER TABLE `ledger`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `news_events`
--
ALTER TABLE `news_events`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notices`
--
ALTER TABLE `notices`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `online_payments`
--
ALTER TABLE `online_payments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `students`
--
ALTER TABLE `students`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `student_id` (`student_id`);

--
-- Indexes for table `student_exam_attempts`
--
ALTER TABLE `student_exam_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`),
  ADD KEY `exam_id` (`exam_id`);

--
-- Indexes for table `student_messages`
--
ALTER TABLE `student_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- Indexes for table `student_payment_history`
--
ALTER TABLE `student_payment_history`
  ADD PRIMARY KEY (`id`),
  ADD KEY `student_id` (`student_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `admit_cards`
--
ALTER TABLE `admit_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `attendance`
--
ALTER TABLE `attendance`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `certificates`
--
ALTER TABLE `certificates`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `courses`
--
ALTER TABLE `courses`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `dispatched_items`
--
ALTER TABLE `dispatched_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `event_photos`
--
ALTER TABLE `event_photos`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `event_registrations`
--
ALTER TABLE `event_registrations`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `event_reports`
--
ALTER TABLE `event_reports`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `exam_questions`
--
ALTER TABLE `exam_questions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=702;

--
-- AUTO_INCREMENT for table `exam_requests`
--
ALTER TABLE `exam_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `exam_results`
--
ALTER TABLE `exam_results`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `id_cards`
--
ALTER TABLE `id_cards`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `internal_marks`
--
ALTER TABLE `internal_marks`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `ledger`
--
ALTER TABLE `ledger`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `news_events`
--
ALTER TABLE `news_events`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `notices`
--
ALTER TABLE `notices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `online_payments`
--
ALTER TABLE `online_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `students`
--
ALTER TABLE `students`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `student_exam_attempts`
--
ALTER TABLE `student_exam_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_messages`
--
ALTER TABLE `student_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `student_payment_history`
--
ALTER TABLE `student_payment_history`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `admit_cards`
--
ALTER TABLE `admit_cards`
  ADD CONSTRAINT `admit_cards_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `attendance`
--
ALTER TABLE `attendance`
  ADD CONSTRAINT `attendance_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  ADD CONSTRAINT `attendance_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);

--
-- Constraints for table `certificates`
--
ALTER TABLE `certificates`
  ADD CONSTRAINT `certificates_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  ADD CONSTRAINT `certificates_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exam_requests` (`id`);

--
-- Constraints for table `dispatched_items`
--
ALTER TABLE `dispatched_items`
  ADD CONSTRAINT `dispatched_items_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `event_photos`
--
ALTER TABLE `event_photos`
  ADD CONSTRAINT `event_photos_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `news_events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `event_registrations`
--
ALTER TABLE `event_registrations`
  ADD CONSTRAINT `event_registrations_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `news_events` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `event_registrations_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `event_reports`
--
ALTER TABLE `event_reports`
  ADD CONSTRAINT `event_reports_ibfk_1` FOREIGN KEY (`event_id`) REFERENCES `news_events` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_questions`
--
ALTER TABLE `exam_questions`
  ADD CONSTRAINT `exam_questions_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exam_requests` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `exam_requests`
--
ALTER TABLE `exam_requests`
  ADD CONSTRAINT `exam_requests_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  ADD CONSTRAINT `exam_requests_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);

--
-- Constraints for table `exam_results`
--
ALTER TABLE `exam_results`
  ADD CONSTRAINT `exam_results_ibfk_1` FOREIGN KEY (`exam_id`) REFERENCES `exam_requests` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `exam_results_ibfk_2` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `id_cards`
--
ALTER TABLE `id_cards`
  ADD CONSTRAINT `id_cards_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `internal_marks`
--
ALTER TABLE `internal_marks`
  ADD CONSTRAINT `internal_marks_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  ADD CONSTRAINT `internal_marks_ibfk_2` FOREIGN KEY (`course_id`) REFERENCES `courses` (`id`);

--
-- Constraints for table `ledger`
--
ALTER TABLE `ledger`
  ADD CONSTRAINT `ledger_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `online_payments`
--
ALTER TABLE `online_payments`
  ADD CONSTRAINT `online_payments_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `student_exam_attempts`
--
ALTER TABLE `student_exam_attempts`
  ADD CONSTRAINT `student_exam_attempts_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`),
  ADD CONSTRAINT `student_exam_attempts_ibfk_2` FOREIGN KEY (`exam_id`) REFERENCES `exam_requests` (`id`);

--
-- Constraints for table `student_messages`
--
ALTER TABLE `student_messages`
  ADD CONSTRAINT `student_messages_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);

--
-- Constraints for table `student_payment_history`
--
ALTER TABLE `student_payment_history`
  ADD CONSTRAINT `student_payment_history_ibfk_1` FOREIGN KEY (`student_id`) REFERENCES `students` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
