-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 08, 2026 at 07:21 PM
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
-- Database: `vaccination_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `appointment_code` varchar(20) NOT NULL,
  `child_id` int(11) NOT NULL,
  `hospital_id` int(11) NOT NULL,
  `vaccine_id` int(11) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `status` enum('pending','confirmed','completed','cancelled') DEFAULT 'pending',
  `remarks` text DEFAULT NULL,
  `admin_note` text DEFAULT NULL,
  `notified_at` timestamp NULL DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `appointment_code`, `child_id`, `hospital_id`, `vaccine_id`, `appointment_date`, `appointment_time`, `status`, `remarks`, `admin_note`, `notified_at`, `created_at`) VALUES
(5, 'VAX-93539112', 3, 2, 6, '2026-11-17', '09:00:00', 'completed', '', '', NULL, '2026-11-16 17:27:37'),
(6, 'VAX-90B95C34', 3, 1, 2, '2026-11-24', '09:00:00', 'confirmed', '', '', NULL, '2026-11-23 20:04:25'),
(7, 'VAX-54FAE619', 3, 2, 1, '2026-11-24', '09:00:00', 'completed', '', '', NULL, '2026-11-23 20:05:25'),
(9, 'VAX-EAF8D664', 5, 2, 1, '2026-12-09', '09:00:00', 'completed', '', '', NULL, '2026-12-08 18:11:58');

-- --------------------------------------------------------

--
-- Table structure for table `children`
--

CREATE TABLE `children` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `dob` date NOT NULL,
  `gender` enum('male','female','other') NOT NULL,
  `blood_group` varchar(10) DEFAULT NULL,
  `allergies` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `children`
--

INSERT INTO `children` (`id`, `parent_id`, `full_name`, `dob`, `gender`, `blood_group`, `allergies`, `created_at`) VALUES
(3, 2, 'Ezaan', '2022-02-16', 'female', 'A+', 'Egg', '2026-11-16 17:27:28'),
(5, 2, 'Tayyab Nadeem', '2010-02-22', 'male', 'A+', '', '2026-12-08 18:10:50');

-- --------------------------------------------------------

--
-- Table structure for table `email_logs`
--

CREATE TABLE `email_logs` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `recipient_email` varchar(150) NOT NULL,
  `recipient_name` varchar(150) DEFAULT NULL,
  `notification_type` enum('admin_approval','vaccination_completed') NOT NULL,
  `subject` varchar(255) NOT NULL,
  `status` enum('sent','failed','queued') NOT NULL DEFAULT 'sent',
  `error_message` text DEFAULT NULL,
  `sent_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `email_logs`
--

INSERT INTO `email_logs` (`id`, `appointment_id`, `recipient_email`, `recipient_name`, `notification_type`, `subject`, `status`, `error_message`, `sent_at`) VALUES
(2, NULL, 'not-an-email-address', 'Bad User', 'admin_approval', 'Subject', 'failed', 'Invalid recipient email address: \'not-an-email-address\'', '2026-11-23 20:23:36'),
(3, 8, 'tayyabnadeem539@gmail.com', 'Tayyab Nadeem', 'admin_approval', 'Your VAXIN Vaccination Request Has Been Approved!', 'sent', NULL, '2026-11-23 20:32:24'),
(4, 8, 'tayyabnadeem539@gmail.com', 'Tayyab Nadeem', 'vaccination_completed', 'Vaccination Successfully Completed – umar | VAXIN', 'sent', NULL, '2026-11-23 20:33:21'),
(5, 9, 'tayyabnadeem539@gmail.com', 'Tayyab Nadeem', 'admin_approval', 'Your VAXIN Vaccination Request Has Been Approved!', 'sent', NULL, '2026-12-08 18:14:00'),
(6, 9, 'tayyabnadeem539@gmail.com', 'Tayyab Nadeem', 'vaccination_completed', 'Vaccination Successfully Completed – Tayyab Nadeem | VAXIN', 'sent', NULL, '2026-12-08 18:16:09');

-- --------------------------------------------------------

--
-- Table structure for table `family_shares`
--

CREATE TABLE `family_shares` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `guardian_name` varchar(150) NOT NULL,
  `guardian_email` varchar(150) NOT NULL,
  `guardian_phone` varchar(25) NOT NULL,
  `relationship` varchar(50) NOT NULL,
  `access_level` enum('view_only','full_access') DEFAULT 'view_only',
  `status` enum('active','pending','revoked') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `hospitals`
--

CREATE TABLE `hospitals` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `hospital_name` varchar(200) NOT NULL,
  `license_number` varchar(100) NOT NULL,
  `contact_person` varchar(150) DEFAULT NULL,
  `phone` varchar(25) NOT NULL,
  `address` text NOT NULL,
  `city` varchar(100) NOT NULL,
  `operating_hours` varchar(100) DEFAULT '09:00 AM - 05:00 PM',
  `latitude` decimal(10,8) DEFAULT NULL,
  `longitude` decimal(11,8) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hospitals`
--

INSERT INTO `hospitals` (`id`, `user_id`, `hospital_name`, `license_number`, `contact_person`, `phone`, `address`, `city`, `operating_hours`, `latitude`, `longitude`) VALUES
(1, 3, 'City Children Clinic', 'LIC-9988', 'Dr. Ali', '021-998877', 'Main Blvd', 'Karachi', '09:00 AM - 05:00 PM', 24.86150000, 67.00990000),
(2, 5, 'Saifee', 'MNE-423', 'Tayyab Nadeem', '03182867263', 'ST-1, Block F, korangi', 'Karachi', '09:00 AM - 05:00 PM', 24.86439966, 66.99836307),
(3, 6, '[DEMO] VAXIN Demo Hospital 01 (Central)', 'DEMO-LIC-001', 'Dr. Sarah Khan (Demo)', '+92-21-3450001', 'Test Suite 101, Medical District, Demo Sector A', 'Karachi', '08:00 AM - 06:00 PM', 24.87120000, 67.02250000),
(4, 7, '[DEMO] VAXIN Demo Hospital 02 (Eastside)', 'DEMO-LIC-002', 'Dr. Ahmed Tariq (Demo)', '+92-21-3450002', 'Test Block 4, East Urban Zone, Demo Sector B', 'Karachi', '09:00 AM - 05:00 PM', 24.89800000, 67.07800000),
(5, 8, '[DEMO] VAXIN Demo Hospital 03 (Coastal)', 'DEMO-LIC-003', 'Dr. Maria Alvi (Demo)', '+92-21-3450003', 'Test Pier Road, Marine Enclave, Demo Sector C', 'Karachi', '24 Hours Emergency Clinic', 24.81500000, 67.03500000),
(6, 9, '[DEMO] VAXIN Demo Hospital 04 (North Post)', 'DEMO-LIC-004', 'Dr. Usman Farooq (Demo)', '+92-21-3450004', 'Test Avenue 9, Northern Hills, Demo Sector D', 'Karachi', '09:00 AM - 04:00 PM', 24.95200000, 67.05800000);

-- --------------------------------------------------------

--
-- Table structure for table `hospital_vaccine_stock`
--

CREATE TABLE `hospital_vaccine_stock` (
  `id` int(11) NOT NULL,
  `hospital_id` int(11) NOT NULL,
  `vaccine_id` int(11) NOT NULL,
  `available_doses` int(11) NOT NULL DEFAULT 0,
  `batch_number` varchar(50) DEFAULT 'BATCH-001',
  `expiry_date` date DEFAULT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `hospital_vaccine_stock`
--

INSERT INTO `hospital_vaccine_stock` (`id`, `hospital_id`, `vaccine_id`, `available_doses`, `batch_number`, `expiry_date`, `updated_at`) VALUES
(1, 1, 1, 50, 'TEST-LOT-999', '2027-11-25', '2026-11-25 20:05:14'),
(2, 2, 1, 99, 'LOT-202611', NULL, '2026-12-08 18:16:05'),
(3, 2, 2, 80, 'LOT-202611', NULL, '2026-11-25 19:51:50'),
(4, 2, 5, 60, 'LOT-202611', NULL, '2026-11-25 19:52:01'),
(6, 2, 3, 60, 'LOT-202611', NULL, '2026-11-25 19:52:07'),
(7, 2, 4, 60, 'LOT-202611', NULL, '2026-11-25 19:52:10'),
(8, 2, 8, 60, 'LOT-202611', NULL, '2026-11-25 19:52:15'),
(9, 2, 7, 30, 'LOT-202611', NULL, '2026-11-25 19:52:20'),
(10, 3, 1, 35, 'DEMO-LOT-723', '2028-05-25', '2026-11-25 20:00:14'),
(11, 3, 3, 40, 'DEMO-LOT-800', '2028-05-25', '2026-11-25 20:00:14'),
(12, 3, 4, 25, 'DEMO-LOT-963', '2028-05-25', '2026-11-25 20:00:14'),
(13, 3, 15, 18, 'DEMO-LOT-237', '2028-05-25', '2026-11-25 20:00:14'),
(14, 4, 2, 30, 'DEMO-LOT-592', '2028-05-25', '2026-11-25 20:00:14'),
(15, 4, 6, 22, 'DEMO-LOT-511', '2028-05-25', '2026-11-25 20:00:14'),
(16, 4, 7, 19, 'DEMO-LOT-930', '2028-05-25', '2026-11-25 20:00:14'),
(17, 4, 8, 15, 'DEMO-LOT-750', '2028-05-25', '2026-11-25 20:00:14'),
(18, 5, 1, 50, 'DEMO-LOT-636', '2028-05-25', '2026-11-25 20:00:14'),
(19, 5, 4, 45, 'DEMO-LOT-537', '2028-05-25', '2026-11-25 20:00:14'),
(20, 5, 11, 30, 'DEMO-LOT-628', '2028-05-25', '2026-11-25 20:00:14'),
(21, 5, 13, 28, 'DEMO-LOT-137', '2028-05-25', '2026-11-25 20:00:14'),
(22, 6, 5, 20, 'DEMO-LOT-438', '2028-05-25', '2026-11-25 20:00:14'),
(23, 6, 10, 15, 'DEMO-LOT-690', '2028-05-25', '2026-11-25 20:00:14'),
(24, 6, 14, 18, 'DEMO-LOT-450', '2028-05-25', '2026-11-25 20:00:14'),
(25, 6, 16, 12, 'DEMO-LOT-420', '2028-05-25', '2026-11-25 20:00:14'),
(29, 2, 6, 100, 'LOT-202612', NULL, '2026-12-08 18:15:54');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` varchar(50) NOT NULL,
  `subject` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `type`, `subject`, `message`, `is_read`, `created_at`) VALUES
(1, 4, 'appointment_confirmed', 'Appointment Confirmed — VAX-24B74675', 'Great news! Your vaccination appointment for <strong>umar</strong> (OPV-1) at <strong>City Children Clinic</strong> has been <strong>confirmed</strong> by VAXORA Admin. Please arrive on the scheduled date and time.', 1, '2026-11-16 17:10:16'),
(2, 4, 'appointment_confirmed', 'Appointment Confirmed — VAX-24B74675', 'Great news! Your vaccination appointment for <strong>umar</strong> (OPV-1) at <strong>City Children Clinic</strong> has been <strong>confirmed</strong> by VAXORA Admin. Please arrive on the scheduled date and time.', 1, '2026-11-16 17:10:18'),
(3, 4, 'appointment_confirmed', 'Appointment Confirmed — VAX-24B74675', 'Great news! Your vaccination appointment for <strong>umar</strong> (OPV-1) at <strong>City Children Clinic</strong> has been <strong>confirmed</strong> by VAXORA Admin. Please arrive on the scheduled date and time.', 1, '2026-11-16 17:10:20'),
(4, 2, 'appointment_confirmed', 'Appointment Confirmed — VAX-2B5D5724', 'Great news! Your vaccination appointment for <strong>Tayyab Nadeem</strong> (Hep B (Birth dose)) at <strong>City Children Clinic</strong> has been <strong>confirmed</strong> by VAXORA Admin. Please arrive on the scheduled date and time.', 1, '2026-11-16 17:10:25'),
(5, 2, 'appointment_confirmed', 'Appointment Confirmed — VAX-A51B4C72', 'Great news! Your vaccination appointment for <strong>Tayyab Nadeem</strong> (OPV-2) at <strong>City Children Clinic</strong> has been <strong>confirmed</strong> by VAXORA Admin. Please arrive on the scheduled date and time.', 1, '2026-11-16 17:10:29'),
(6, 4, 'appointment_confirmed', 'Appointment Confirmed — VAX-1B30B350', 'Great news! Your vaccination appointment for <strong>umar</strong> (BCG) at <strong>Saifee</strong> has been <strong>confirmed</strong> by VAXORA Admin. Please arrive on the scheduled date and time.', 1, '2026-11-16 17:18:37'),
(7, 4, 'vaccination_done', 'Vaccination Completed — BCG ✓', '\n                <strong>umar</strong> has been successfully vaccinated with\n                <strong>BCG (Dose 1)</strong>\n                at <strong>Saifee</strong> on 16 Nov 2026.\n                <br><br>\n                You can now <a href=\'/vaccination/parent/certificate.php?child_id=2\'>download the vaccination certificate</a> from your VAXORA Parent Portal.\n            ', 1, '2026-11-16 17:18:58'),
(8, 4, 'appointment_confirmed', 'Appointment Confirmed — VAX-93539112', 'Great news! Your vaccination appointment for <strong>Ezaan</strong> (Rotavirus-1) at <strong>Saifee</strong> has been <strong>confirmed</strong> by VAXORA Admin. Please arrive on the scheduled date and time.', 1, '2026-11-16 17:28:07'),
(9, 4, 'vaccination_done', 'Vaccination Completed — Rotavirus-1 ✓', '\n                <strong>Ezaan</strong> has been successfully vaccinated with\n                <strong>Rotavirus-1 (Dose 1)</strong>\n                at <strong>Saifee</strong> on 16 Nov 2026.\n                <br><br>\n                You can now <a href=\'/vaccination/parent/certificate.php?child_id=3\'>download the vaccination certificate</a> from your VAXORA Parent Portal.\n            ', 1, '2026-11-16 17:28:22'),
(10, 4, 'appointment_confirmed', 'Appointment Confirmed — VAX-90B95C34', 'Great news! Your vaccination appointment for <strong>Ezaan</strong> (Hep B (Birth dose)) at <strong>City Children Clinic</strong> has been <strong>confirmed</strong> by VAXIN Central Authority. Please arrive on the scheduled date and time.', 1, '2026-11-23 20:04:38'),
(11, 4, 'appointment_confirmed', 'Appointment Confirmed — VAX-54FAE619', 'Great news! Your vaccination appointment for <strong>Ezaan</strong> (BCG) at <strong>Saifee</strong> has been <strong>confirmed</strong> by VAXIN Central Authority. Please arrive on the scheduled date and time.', 1, '2026-11-23 20:05:30'),
(12, 4, 'vaccination_done', 'Vaccination Completed — BCG ✓', '\n                <strong>Ezaan</strong> has been successfully vaccinated with\n                <strong>BCG (Dose 1)</strong>\n                at <strong>Saifee</strong> on 23 Nov 2026.\n                <br><br>\n                You can now <a href=\'/vaccination/parent/certificate.php?child_id=3\' target=\'_blank\'>download the official certificate</a> from your Parent Portal.\n            ', 1, '2026-11-23 20:05:56'),
(13, 4, 'appointment_confirmed', 'Your VAXIN Vaccination Request Has Been Approved!', 'Good news! Your child\'s vaccination request for <strong>umar</strong> (Pentavalent-2) at <strong>Saifee</strong> has been <strong>successfully approved</strong> by VAXIN Central Authority and forwarded to the hospital.', 1, '2026-11-23 20:32:20'),
(14, 4, 'vaccination_done', 'Vaccination Successfully Completed — umar (Pentavalent-2) ✓', '\n                <strong>umar</strong> has been successfully vaccinated with\n                <strong>Pentavalent-2 (Dose 2)</strong>\n                at <strong>Saifee</strong> on 23 Nov 2026.\n                <br><br>\n                You can now <a href=\'/vaccination/parent/certificate.php?child_id=4\' target=\'_blank\'>download the official certificate</a> from your Parent Portal.\n            ', 1, '2026-11-23 20:33:17'),
(15, 4, 'appointment_confirmed', 'Your VAXIN Vaccination Request Has Been Approved!', 'Good news! Your child\'s vaccination request for <strong>Tayyab Nadeem</strong> (BCG) at <strong>Saifee</strong> has been <strong>successfully approved</strong> by VAXIN Central Authority and forwarded to the hospital.', 1, '2026-12-08 18:13:57'),
(16, 4, 'vaccination_done', 'Vaccination Successfully Completed — Tayyab Nadeem (BCG) ✓', '\n                <strong>Tayyab Nadeem</strong> has been successfully vaccinated with\n                <strong>BCG (Dose 1)</strong>\n                at <strong>Saifee</strong> on 08 Dec 2026.\n                <br><br>\n                You can now <a href=\'/vaccination/parent/certificate.php?child_id=5\' target=\'_blank\'>download the official certificate</a> from your Parent Portal.\n            ', 1, '2026-12-08 18:16:05');

-- --------------------------------------------------------

--
-- Table structure for table `parents`
--

CREATE TABLE `parents` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `phone` varchar(25) NOT NULL,
  `address` text DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `parents`
--

INSERT INTO `parents` (`id`, `user_id`, `full_name`, `phone`, `address`, `city`) VALUES
(2, 4, 'Tayyab Nadeem', '03182867263', 'پاک کالونی', 'کراچی');

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `parent_id` int(11) NOT NULL,
  `hospital_id` int(11) DEFAULT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `rating` tinyint(4) NOT NULL,
  `feedback` text NOT NULL,
  `status` enum('pending','approved','rejected') NOT NULL DEFAULT 'pending',
  `moderated_by` int(11) DEFAULT NULL,
  `moderated_at` datetime DEFAULT NULL,
  `rejection_reason` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `parent_id`, `hospital_id`, `appointment_id`, `rating`, `feedback`, `status`, `moderated_by`, `moderated_at`, `rejection_reason`, `created_at`) VALUES
(1, 2, 2, NULL, 5, 'Very helpful service for parents. I could easily check vaccination information and manage my child&#039;s appointment.', 'approved', 1, '2026-11-26 00:45:57', NULL, '2026-11-25 19:45:42'),
(4, 2, 2, 9, 5, 'Excellent', 'approved', 1, '2026-12-08 23:15:24', NULL, '2026-12-08 18:12:21');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('admin','hospital','parent') NOT NULL,
  `status` enum('active','pending_approval','suspended') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `email`, `password_hash`, `role`, `status`, `created_at`, `updated_at`) VALUES
(1, 'admin@vaccine.com', '$2y$10$xn0G/UCIgEv.klwXk9GMdeCxuGp99qh1uIGbZwbVw5fB82T2.6Yde', 'admin', 'active', '2026-11-16 15:10:55', '2026-11-16 16:49:24'),
(3, 'cityclinic@test.org', '$2y$10$BWhCAiJ8KffekL01hZnPgeElaSGwmT32umQWW67Du7T2Q0XNm3oW6', 'hospital', 'active', '2026-11-16 16:49:42', '2026-11-16 16:49:42'),
(4, 'tayyabnadeem539@gmail.com', '$2y$10$DMo5t6jilSsngbA3hwxBpOHRe.ryY0tkVuVz21kwy.OsU9cbjtjFu', 'parent', 'active', '2026-11-16 17:08:54', '2026-11-16 17:08:54'),
(5, 'hamza.sheikh@gmail.com', '$2y$10$1ZxVRYWd1fpTzC8kmRXkDeBPH0TFOWMr1paa0n6bWepSmQ3uZfzHa', 'hospital', 'active', '2026-11-16 17:13:35', '2026-11-16 17:14:21'),
(6, 'demo_hospital01@vaxin.test', '$2y$10$q0MIc0bw53PDpqVNKEd5kOCgqQuuq4mP5v1khKELDVGMKat.FeYza', 'hospital', 'active', '2026-11-25 20:00:14', '2026-11-25 20:00:14'),
(7, 'demo_hospital02@vaxin.test', '$2y$10$q0MIc0bw53PDpqVNKEd5kOCgqQuuq4mP5v1khKELDVGMKat.FeYza', 'hospital', 'active', '2026-11-25 20:00:14', '2026-11-25 20:00:14'),
(8, 'demo_hospital03@vaxin.test', '$2y$10$q0MIc0bw53PDpqVNKEd5kOCgqQuuq4mP5v1khKELDVGMKat.FeYza', 'hospital', 'active', '2026-11-25 20:00:14', '2026-11-25 20:00:14'),
(9, 'demo_hospital04@vaxin.test', '$2y$10$q0MIc0bw53PDpqVNKEd5kOCgqQuuq4mP5v1khKELDVGMKat.FeYza', 'hospital', 'active', '2026-11-25 20:00:14', '2026-11-25 20:00:14'),
(12, 'admin@gmail.com', '$2y$10$p2jTXg7Wzn6AuLkOTGX15O3BvOaOpcRZPJCOk2D2DUbrm.AU/KQwy', 'admin', 'active', '2026-12-08 18:14:55', '2026-12-08 18:14:55');

-- --------------------------------------------------------

--
-- Table structure for table `vaccination_records`
--

CREATE TABLE `vaccination_records` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `child_id` int(11) NOT NULL,
  `hospital_id` int(11) NOT NULL,
  `vaccine_id` int(11) NOT NULL,
  `dose_number` int(11) NOT NULL DEFAULT 1,
  `administered_date` date NOT NULL,
  `batch_number` varchar(50) NOT NULL,
  `administered_by` varchar(150) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vaccination_records`
--

INSERT INTO `vaccination_records` (`id`, `appointment_id`, `child_id`, `hospital_id`, `vaccine_id`, `dose_number`, `administered_date`, `batch_number`, `administered_by`, `notes`, `created_at`) VALUES
(2, 5, 3, 2, 6, 1, '2026-11-16', 'LOT-20261116', 'Saifee', 'topa', '2026-11-16 17:28:22'),
(3, 7, 3, 2, 1, 1, '2026-11-23', 'LOT-20261123', 'Saifee', '', '2026-11-23 20:05:56'),
(5, 9, 5, 2, 1, 1, '2026-12-08', 'LOT-202611', 'Saifee', '', '2026-12-08 18:16:05');

-- --------------------------------------------------------

--
-- Table structure for table `vaccines`
--

CREATE TABLE `vaccines` (
  `id` int(11) NOT NULL,
  `vaccine_name` varchar(150) NOT NULL,
  `target_disease` varchar(255) NOT NULL,
  `recommended_age_days` int(11) NOT NULL DEFAULT 0 COMMENT 'Age in days from DOB',
  `dose_number` int(11) DEFAULT 1,
  `total_doses` int(11) DEFAULT 1,
  `description` text DEFAULT NULL,
  `is_mandatory` tinyint(1) DEFAULT 1
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `vaccines`
--

INSERT INTO `vaccines` (`id`, `vaccine_name`, `target_disease`, `recommended_age_days`, `dose_number`, `total_doses`, `description`, `is_mandatory`) VALUES
(1, 'BCG', 'Tuberculosis', 0, 1, 1, 'Administered at birth to prevent severe forms of childhood TB.', 1),
(2, 'Hep B (Birth dose)', 'Hepatitis B', 30, 1, 3, 'Administered within 24 hours of birth.', 1),
(3, 'OPV-0', 'Poliomyelitis', 0, 1, 4, 'Oral Polio Vaccine administered at birth.', 1),
(4, 'Pentavalent-1', 'DTP, Hep B, Hib', 42, 1, 3, '6 weeks dose covering 5 life-threatening childhood diseases.', 1),
(5, 'OPV-1', 'Poliomyelitis', 42, 2, 4, 'Oral Polio Vaccine 6 weeks dose.', 1),
(6, 'Rotavirus-1', 'Rotavirus Diarrhea', 42, 1, 2, 'Oral rotavirus drops at 6 weeks.', 1),
(7, 'PCV-1', 'Pneumococcal infections', 42, 1, 3, 'Pneumococcal conjugate vaccine at 6 weeks.', 1),
(8, 'Pentavalent-2', 'DTP, Hep B, Hib', 70, 2, 3, '10 weeks dose for 5 key childhood diseases.', 1),
(9, 'OPV-2', 'Poliomyelitis', 70, 3, 4, 'Oral Polio Vaccine 10 weeks dose.', 1),
(10, 'Rotavirus-2', 'Rotavirus Diarrhea', 70, 2, 2, 'Oral rotavirus drops at 10 weeks.', 1),
(11, 'Pentavalent-3', 'DTP, Hep B, Hib', 98, 3, 3, '14 weeks dose for 5 key childhood diseases.', 1),
(12, 'OPV-3', 'Poliomyelitis', 98, 4, 4, 'Oral Polio Vaccine 14 weeks dose.', 1),
(13, 'IPV', 'Poliomyelitis', 98, 1, 2, 'Inactivated Poliovirus Vaccine at 14 weeks.', 1),
(14, 'PCV-2', 'Pneumococcal infections', 98, 2, 3, 'Pneumococcal conjugate vaccine at 14 weeks.', 1),
(15, 'Measles / MR-1', 'Measles, Rubella', 270, 1, 2, 'Given at 9 months of age.', 1),
(16, 'Measles / MR-2', 'Measles, Rubella', 450, 2, 2, 'Given at 15 months of age.', 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `appointment_code` (`appointment_code`),
  ADD KEY `child_id` (`child_id`),
  ADD KEY `hospital_id` (`hospital_id`),
  ADD KEY `vaccine_id` (`vaccine_id`);

--
-- Indexes for table `children`
--
ALTER TABLE `children`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Indexes for table `email_logs`
--
ALTER TABLE `email_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_email_logs_apt` (`appointment_id`),
  ADD KEY `idx_email_logs_type` (`notification_type`),
  ADD KEY `idx_email_logs_status` (`status`);

--
-- Indexes for table `family_shares`
--
ALTER TABLE `family_shares`
  ADD PRIMARY KEY (`id`),
  ADD KEY `parent_id` (`parent_id`);

--
-- Indexes for table `hospitals`
--
ALTER TABLE `hospitals`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `license_number` (`license_number`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `hospital_vaccine_stock`
--
ALTER TABLE `hospital_vaccine_stock`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uk_hospital_vaccine` (`hospital_id`,`vaccine_id`),
  ADD KEY `vaccine_id` (`vaccine_id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `is_read` (`is_read`);

--
-- Indexes for table `parents`
--
ALTER TABLE `parents`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_reviews_parent` (`parent_id`),
  ADD KEY `idx_reviews_hospital` (`hospital_id`),
  ADD KEY `idx_reviews_status` (`status`),
  ADD KEY `idx_reviews_rating` (`rating`),
  ADD KEY `appointment_id` (`appointment_id`),
  ADD KEY `moderated_by` (`moderated_by`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `vaccination_records`
--
ALTER TABLE `vaccination_records`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `appointment_id` (`appointment_id`),
  ADD KEY `child_id` (`child_id`),
  ADD KEY `hospital_id` (`hospital_id`),
  ADD KEY `vaccine_id` (`vaccine_id`);

--
-- Indexes for table `vaccines`
--
ALTER TABLE `vaccines`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `children`
--
ALTER TABLE `children`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `email_logs`
--
ALTER TABLE `email_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `family_shares`
--
ALTER TABLE `family_shares`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `hospitals`
--
ALTER TABLE `hospitals`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `hospital_vaccine_stock`
--
ALTER TABLE `hospital_vaccine_stock`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=30;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- AUTO_INCREMENT for table `parents`
--
ALTER TABLE `parents`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=13;

--
-- AUTO_INCREMENT for table `vaccination_records`
--
ALTER TABLE `vaccination_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `vaccines`
--
ALTER TABLE `vaccines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=17;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`vaccine_id`) REFERENCES `vaccines` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `children`
--
ALTER TABLE `children`
  ADD CONSTRAINT `children_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `hospitals`
--
ALTER TABLE `hospitals`
  ADD CONSTRAINT `hospitals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `hospital_vaccine_stock`
--
ALTER TABLE `hospital_vaccine_stock`
  ADD CONSTRAINT `hospital_vaccine_stock_ibfk_1` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `hospital_vaccine_stock_ibfk_2` FOREIGN KEY (`vaccine_id`) REFERENCES `vaccines` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `parents`
--
ALTER TABLE `parents`
  ADD CONSTRAINT `parents_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `reviews_ibfk_1` FOREIGN KEY (`parent_id`) REFERENCES `parents` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `reviews_ibfk_2` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reviews_ibfk_3` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `reviews_ibfk_4` FOREIGN KEY (`moderated_by`) REFERENCES `users` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `vaccination_records`
--
ALTER TABLE `vaccination_records`
  ADD CONSTRAINT `vaccination_records_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `vaccination_records_ibfk_2` FOREIGN KEY (`child_id`) REFERENCES `children` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vaccination_records_ibfk_3` FOREIGN KEY (`hospital_id`) REFERENCES `hospitals` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `vaccination_records_ibfk_4` FOREIGN KEY (`vaccine_id`) REFERENCES `vaccines` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
