-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Sep 18, 2026 at 07:36 AM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.1.25

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `easydoc`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(120) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `email`, `password_hash`, `is_active`, `created_at`, `last_login`) VALUES
(1, 'admin', 'admin@easydoc.com', '$2y$10$EL9rmDy1g/OSSAXMpfZ8CO1isGpuSxaywGrF6QeI2LYSUzvSSztmu', 1, '2026-05-03 07:44:30', '2026-08-23 08:59:38');

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `doctor_id` int(11) DEFAULT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `end_time` time DEFAULT NULL,
  `duration_minutes` int(11) DEFAULT NULL,
  `service` varchar(100) DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `status` enum('pending','approved','rejected','completed','cancelled') DEFAULT 'pending',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `patient_phone` varchar(20) DEFAULT NULL,
  `doctor_note` text DEFAULT NULL,
  `cancellation_reason` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `patient_id`, `clinic_id`, `doctor_id`, `appointment_date`, `appointment_time`, `end_time`, `duration_minutes`, `service`, `notes`, `status`, `created_at`, `patient_phone`, `doctor_note`, `cancellation_reason`) VALUES
(53, 1, 25, NULL, '2026-05-19', '09:30:00', NULL, NULL, 'Dental Crown(s) & Bridge(s)', '', 'completed', '2026-05-19 06:20:53', '+60139263458', NULL, NULL),
(55, 1, 25, NULL, '2026-05-19', '10:30:00', NULL, NULL, 'Dental Crown(s) & Bridge(s)', '', 'completed', '2026-05-19 09:57:07', '+60139263458', NULL, NULL),
(61, 1, 25, NULL, '2026-08-15', '09:00:00', NULL, NULL, 'Composite Filling & Direct Veneers', '', 'completed', '2026-08-15 01:30:32', '+60139263458', NULL, NULL),
(65, 1, 25, NULL, '2026-08-16', '11:00:00', NULL, NULL, 'Bruxism & Sport Mouth Guards', '', 'completed', '2026-08-16 01:23:02', '+60139263458', NULL, NULL),
(66, 1, 25, NULL, '2026-08-17', '03:00:00', NULL, NULL, 'Clear Aligner & Invisalign', 'try i need something that i wanna relize that my effort still got appreciate or not.. i need to know about this that i relly struggle with myself.. this all belong with myself i need something to prove that i really scare of myself... emotion.. what if people dont have emotion i know this world can grow up properly and faster than we though i know it.', 'completed', '2026-08-16 18:56:28', '012', NULL, NULL),
(79, 1, 25, 17, '2026-08-17', '17:30:00', '19:00:00', 90, 'Wisdom Tooth Removal', 'try 1', 'completed', '2026-08-17 06:21:58', '+60139263458', NULL, NULL),
(80, 1, 25, 23, '2026-08-17', '17:30:00', '19:00:00', 90, 'Wisdom Tooth Removal', 'try2', 'completed', '2026-08-17 06:22:18', '+60139263458', NULL, NULL),
(82, 1, 25, 23, '2026-08-17', '16:00:00', '17:30:00', 90, 'Wisdom Tooth Removal', 'try 4', 'completed', '2026-08-17 06:23:20', '+60139263458', NULL, NULL),
(83, 1, 25, 23, '2026-08-17', '14:30:00', '16:00:00', 90, 'Wisdom Tooth Removal', 'try 5', 'completed', '2026-08-17 06:23:47', '+60139263458', NULL, NULL),
(86, 1, 25, 13, '2026-08-17', '10:00:00', '11:30:00', 90, 'Wisdom Tooth Removal', 'try 8', 'completed', '2026-08-17 06:24:45', '+60139263458', NULL, NULL),
(87, 1, 25, 23, '2026-08-17', '10:00:00', '11:30:00', 90, 'Wisdom Tooth Removal', 'try 9', 'completed', '2026-08-17 06:25:02', '+60139263458', NULL, NULL),
(90, 1, 25, 17, '2026-08-17', '11:00:00', '13:00:00', 120, 'Acrylic & Flexible Denture(s)', 'A good essay example has a clear introduction with a strong thesis, body paragraphs with evidence, and a summary conclusion. The best choice depends on what kind of writing you need to do, such as a school paper or a college application.', 'completed', '2026-08-17 08:16:23', '+60139263458', NULL, NULL),
(91, 1, 25, 13, '2026-08-17', '14:30:00', '16:30:00', 120, 'Acrylic & Flexible Denture(s)', 'This short, five-paragraph argumentative essay example explores whether remote work is more effective than in-person work, demonstrating a standard academic structure including an introduction, supporting body paragraphs, a counterargument, and a conclusion. You can view more structured breakdowns and templates via resources like Scribbr\'s Guide to Writing an Essay or check collections of successful papers on platforms like College Essay Guy.', 'completed', '2026-08-17 08:53:17', '+60139263458', NULL, NULL),
(98, 1, 25, 13, '2026-08-24', '09:00:00', '12:30:00', 210, 'Acrylic & Flexible Denture(s), 3D Digital X-Rays, Braces', '', 'completed', '2026-08-21 17:31:46', '+60139263458', NULL, NULL),
(100, 1, 25, 13, '2026-08-22', '11:00:00', '13:30:00', 150, '3D Digital X-Rays, Acrylic & Flexible Denture(s)', '', 'completed', '2026-08-21 20:31:32', '+60139263458', NULL, NULL),
(101, 1, 25, 13, '2026-08-22', '14:30:00', '17:00:00', 150, '3D Digital X-Rays, Acrylic & Flexible Denture(s)', '', 'completed', '2026-08-21 22:54:15', '+60139263458', NULL, NULL),
(103, 1, 25, 13, '2026-08-22', '15:00:00', '18:30:00', 210, 'Wisdom Tooth Removal, Root Canal Treatment', '', 'completed', '2026-08-22 01:07:23', '+60139263458', NULL, NULL),
(105, 1, 25, 13, '2026-08-22', '11:00:00', '13:30:00', 150, 'Acrylic & Flexible Denture(s), 3D Digital X-Rays', '', 'completed', '2026-08-22 03:12:58', '+60139263458', NULL, NULL),
(106, 1, 25, 13, '2026-08-23', '17:00:00', '20:00:00', 180, 'Acrylic & Flexible Denture(s), Braces', '', 'rejected', '2026-08-22 23:35:52', '+60139263458', NULL, NULL),
(107, 1, 25, 13, '2026-08-28', '15:38:00', '17:38:00', 120, 'Root Canal Treatment', 'Assignment essays are developed from set questions that give students a period of time to research a topic and produce their answer with references to their sources of information. While there are some disadvantages with using assignment essays as an assessment tool, there are sound educational purposes underpinning this practice. This essay examines the reasons why assignment essays are beneficial for student learning and considers some of the problems with this method of assessment.', 'completed', '2026-08-22 23:36:14', '+60139263458', NULL, NULL),
(108, 1, 25, 13, '2026-08-27', '15:37:00', '17:37:00', 120, 'Root Canal Treatment', 'Assignment essay tasks are set to assist students to develop mastery of their study subject. Firstly, assignment tasks enhance understandings about subject matter. Yang and Baker (2005) reason that “to master your learning materials and extend your understandings, you need to write about the meanings you gain from your research” (p. 1). Secondly, research (Jinx, 2004; Zapper, 2006) clearly demonstrates that students learn the writing conventions of a subject area while they are researching, reading and writing in their discipline. This activity helps them to “crack the code” of the discipline (Bloggs, 2003, p. 44). Thus, students are learning subject matter and how to write in that disciplinary area by researching and writing assignment essays.', 'completed', '2026-08-22 23:36:34', '+60139263458', NULL, NULL),
(109, 1, 25, 17, '2026-08-23', '14:00:00', '17:30:00', 210, 'Root Canal Treatment, Wisdom Tooth Removal', '', 'rejected', '2026-08-22 23:36:55', '+60139263458', NULL, NULL),
(110, 1, 25, 23, '2026-08-25', '12:47:00', '15:47:00', 180, 'Braces, Acrylic & Flexible Denture(s)', 'Most books on essay writing will supply you with a number of model essays—collect some of these as they are great teachers! No matter what the topic is, you will see similarities between your writing tasks and these model essays. This is because many features of writing are common across subject areas. In some subjects (e.g. Law, Economics, Psychology and others), it is very useful to find subject-specific essay models as you can use these to work out the ‘peculiarities’ of writing for that subject area.', 'cancelled', '2026-08-22 23:37:49', '+60139263458', NULL, 'I found another clinic.'),
(111, 1, 25, 13, '2026-08-26', '12:32:00', '14:32:00', 120, 'Root Canal Treatment', '', 'rejected', '2026-08-23 03:39:32', '+60139263458', NULL, NULL),
(112, 1, 25, 13, '2026-08-25', '09:00:00', '10:00:00', 60, 'Braces', '', 'cancelled', '2026-08-23 04:57:44', '+60139263458', NULL, 'My schedule has changed.'),
(113, 1, 25, 13, '2026-08-26', '11:25:00', '14:25:00', 180, 'Clear Aligner & Invisalign, Dental Crown(s) & Bridge(s)', '', 'cancelled', '2026-08-23 09:17:59', '+60139263458', NULL, 'The appointment is no longer needed.'),
(114, 1, 25, 13, '2026-09-03', '15:00:00', '17:00:00', 120, 'Root Canal Treatment', '', 'completed', '2026-08-23 09:21:24', '+60139263458', NULL, NULL),
(115, 1, 25, 13, '2026-09-05', '17:00:00', '18:30:00', 90, 'Wisdom Tooth Removal', '', 'rejected', '2026-08-23 09:22:07', '+60139263458', NULL, NULL),
(116, 1, 25, 13, '2026-09-11', '14:47:00', '15:47:00', 60, 'Braces', '', 'cancelled', '2026-08-23 09:46:00', '+60139263458', NULL, 'My schedule has changed.'),
(117, 1, 25, 17, '2026-09-05', '15:00:00', '15:30:00', 30, '3D Digital X-Rays', '', 'cancelled', '2026-08-23 09:48:39', '+60139263458', NULL, 'My schedule has changed.'),
(118, 1, 25, 17, '2026-09-02', '14:30:00', '16:00:00', 90, 'Composite Filling & Direct Veneers', '', 'cancelled', '2026-08-23 13:29:30', '+60139263458', NULL, 'I am unable to attend the appointment.'),
(119, 1, 25, 13, '2026-08-25', '11:00:00', '14:00:00', 180, 'Acrylic & Flexible Denture(s), Braces', '', 'cancelled', '2026-08-25 06:34:59', '+60139263458', NULL, 'I am unable to attend the appointment.'),
(120, 1, 25, 13, '2026-08-26', '10:30:00', '11:00:00', 30, '3D Digital X-Rays', '', 'cancelled', '2026-08-26 09:38:48', '+60149263458', NULL, 'malas'),
(121, 1, 25, 13, '2026-08-26', '17:00:00', '20:00:00', 180, 'Acrylic & Flexible Denture(s), Braces', '', 'cancelled', '2026-08-26 10:41:39', '+60139263458', NULL, 'I am unable to attend the appointment.'),
(122, 1, 25, 13, '2026-10-19', '16:30:00', '17:30:00', 60, 'Braces', '', 'completed', '2026-08-26 13:03:09', '+60139263458', NULL, NULL),
(125, 1, 25, 17, '2026-08-27', '14:30:00', '17:30:00', 180, 'Acrylic & Flexible Denture(s), Bruxism & Sport Mouth Guards', '', 'cancelled', '2026-08-27 09:00:42', '+60139263458', NULL, 'tanakkk'),
(126, 1, 25, 22, '2026-08-28', '11:00:00', '17:30:00', 390, 'Root Canal Treatment, Dental Teeth Whitening, Dental Implant', '', 'cancelled', '2026-08-28 04:11:16', '+60139263458', NULL, 'I am unable to attend the appointment.'),
(127, 1, 25, 22, '2026-08-28', '14:30:00', '17:30:00', 180, 'Acrylic & Flexible Denture(s), Bruxism & Sport Mouth Guards', '', 'cancelled', '2026-08-28 06:56:33', '+60139263458', NULL, 'The appointment is no longer needed.'),
(128, 1, 25, 23, '2026-08-28', '14:30:00', '16:30:00', 120, 'Acrylic & Flexible Denture(s)', '', 'cancelled', '2026-08-28 07:04:10', '+60139263458', NULL, 'I am unable to attend the appointment.'),
(129, 1, 25, 23, '2026-08-28', '16:30:00', '18:00:00', 90, 'Wisdom Tooth Removal', '', 'cancelled', '2026-08-28 07:04:22', '+60139263458', NULL, 'The appointment is no longer needed.'),
(130, 1, 25, 22, '2026-08-28', '10:30:00', '11:30:00', 60, 'Bruxism & Sport Mouth Guards', '', 'cancelled', '2026-08-28 07:04:36', '+60139263458', NULL, 'My schedule has changed.'),
(131, 1, 25, 22, '2026-08-28', '17:30:00', '19:30:00', 120, 'Root Canal Treatment', '', 'cancelled', '2026-08-28 07:04:53', '+60139263458', NULL, 'I am unable to attend the appointment.'),
(132, 1, 25, 22, '2026-08-28', '11:00:00', '14:00:00', 180, 'Acrylic & Flexible Denture(s), Braces', '', 'cancelled', '2026-08-28 09:52:41', '+60139263458', NULL, 'The appointment is no longer needed.'),
(133, 1, 25, 23, '2026-08-28', '11:30:00', '18:00:00', 390, 'Acrylic & Flexible Denture(s), Clear Aligner & Invisalign, Root Canal Treatment, Wisdom Tooth Remova', '', 'cancelled', '2026-08-28 09:53:10', '+60139263458', NULL, 'I need to reschedule my appointment.'),
(134, 1, 25, 13, '2026-08-29', '16:30:00', '20:00:00', 210, 'Wisdom Tooth Removal, Root Canal Treatment', '', 'cancelled', '2026-08-28 17:46:09', '+60139263458', NULL, 'The appointment is no longer needed.'),
(135, 1, 25, 22, '2026-08-29', '14:30:00', '18:00:00', 210, 'Braces, Acrylic & Flexible Denture(s), 3D Digital X-Rays', '', 'cancelled', '2026-08-28 17:46:21', '+60139263458', NULL, 'The appointment is no longer needed.'),
(136, 1, 25, 13, '2026-08-29', '14:30:00', '17:30:00', 180, 'Acrylic & Flexible Denture(s), Bruxism & Sport Mouth Guards', '', 'cancelled', '2026-08-28 18:09:09', '+60139263458', NULL, 'The appointment is no longer needed.'),
(137, 1, 25, 13, '2026-08-29', '14:30:00', '16:30:00', 120, 'Acrylic & Flexible Denture(s)', '', 'completed', '2026-08-28 18:29:45', '+60139263458', NULL, NULL),
(138, 1, 25, 22, '2026-08-29', '14:30:00', '16:30:00', 120, 'Root Canal Treatment', '', 'cancelled', '2026-08-28 18:30:05', '+60139263458', NULL, 'The appointment is no longer needed.'),
(139, 1, 25, 22, '2026-08-29', '14:30:00', '16:30:00', 120, 'Bruxism & Sport Mouth Guards, Braces', '', 'approved', '2026-08-28 18:32:35', '+60139263458', NULL, NULL),
(140, 1, 25, 13, '2026-08-29', '11:00:00', '13:00:00', 120, 'Acrylic & Flexible Denture(s)', '', 'completed', '2026-08-29 01:59:00', '+60139263458', NULL, NULL),
(141, 1, 25, 13, '2026-08-29', '14:30:00', '19:30:00', 300, 'Root Canal Treatment, Dental Implant', '', 'completed', '2026-08-29 12:24:18', '+60139263458', NULL, NULL),
(142, 1, 25, 13, '2026-08-30', '15:00:00', '18:30:00', 210, 'Wisdom Tooth Removal, Root Canal Treatment', '', 'completed', '2026-08-30 01:58:49', '+60139263458', NULL, NULL),
(143, 1, 25, 13, '2026-08-30', '11:00:00', '13:00:00', 120, 'Acrylic & Flexible Denture(s)', '', 'completed', '2026-08-30 02:05:04', '+60139263458', NULL, NULL),
(144, 1, 25, 13, '2026-08-30', '11:00:00', '13:00:00', 120, 'Clear Aligner & Invisalign, Bruxism & Sport Mouth Guards', '', 'completed', '2026-08-30 02:08:57', '0139263458', NULL, NULL),
(145, 1, 25, 13, '2026-08-31', '15:00:00', '19:00:00', 240, 'Bruxism & Sport Mouth Guards, Braces, Acrylic & Flexible Denture(s)', '', 'completed', '2026-08-30 19:59:40', '0139263458', NULL, NULL),
(146, 1, 25, 17, '2026-08-31', '15:00:00', '18:30:00', 210, 'Root Canal Treatment, Wisdom Tooth Removal', '', 'approved', '2026-08-30 19:59:58', '0139263458', NULL, NULL),
(147, 2, 25, 17, '2026-09-01', '10:00:00', '11:00:00', 60, 'Clear Aligner & Invisalign', 'Initial consultation for aligner treatment.', 'approved', '2026-08-31 03:00:00', '+60139263458', NULL, NULL),
(148, 3, 27, 14, '2026-09-02', '11:00:00', '11:30:00', 30, 'Consultation & Check-up', 'Routine dental consultation.', 'approved', '2026-08-31 03:01:00', '+60139263458', NULL, NULL),
(149, 4, 29, 24, '2026-09-03', '14:00:00', '15:00:00', 60, 'Braces', 'Braces consultation and assessment.', 'pending', '2026-08-31 03:02:00', '010401040104', NULL, NULL),
(150, 5, 30, 25, '2026-09-04', '10:30:00', '11:00:00', 30, 'Consultation & Check-up', 'General dental check-up.', 'approved', '2026-08-31 03:03:00', NULL, NULL, NULL),
(151, 6, 25, 13, '2026-09-05', '09:30:00', '11:00:00', 90, 'Wisdom Tooth Removal', 'Pain around lower wisdom tooth.', 'rejected', '2026-08-31 03:04:00', '+60139263458', NULL, 'Doctor is unavailable at the requested time.'),
(153, 2, 25, 23, '2026-09-07', '09:00:00', '10:30:00', 90, 'Wisdom Tooth Removal', 'Assessment completed and procedure performed.', 'completed', '2026-08-31 03:06:00', '+60139263458', 'Extraction completed successfully. Follow post-treatment instructions.', NULL),
(154, 3, 27, 14, '2026-09-08', '15:00:00', '16:30:00', 90, 'Root Canal Treatment', 'Patient reported persistent tooth pain.', 'completed', '2026-08-31 03:07:00', '+60139263458', 'Root canal treatment completed. Review recommended in two weeks.', NULL),
(155, 4, 29, 24, '2026-09-09', '10:00:00', '11:00:00', 60, '3D Digital X-Rays', 'Diagnostic scan before treatment.', 'completed', '2026-08-31 03:08:00', '010401040104', 'Imaging completed and added to patient record.', NULL),
(156, 5, 30, 25, '2026-09-10', '16:00:00', '17:00:00', 60, 'Braces', 'Patient requested orthodontic assessment.', 'cancelled', '2026-08-31 03:09:00', NULL, NULL, 'Patient requested to reschedule.'),
(159, 1, 25, 22, '2026-08-31', '15:00:00', '17:00:00', 120, 'Braces, Bruxism & Sport Mouth Guards', '', 'approved', '2026-08-31 14:46:13', '+60139263458', NULL, NULL),
(160, 1, 25, 23, '2026-08-31', '15:00:00', '16:30:00', 90, 'Braces, 3D Digital X-Rays', '', 'rejected', '2026-08-31 14:46:27', '+60139263458', NULL, NULL),
(161, 1, 25, 13, '2026-09-24', '15:09:00', '19:09:00', 240, 'Bruxism & Sport Mouth Guards, Braces, Acrylic & Flexible Denture(s)', '', 'completed', '2026-08-31 14:52:53', '+60139263458', NULL, NULL),
(162, 1, 25, 23, '2026-08-31', '15:00:00', '18:30:00', 210, 'Acrylic & Flexible Denture(s), Braces, 3D Digital X-Rays', '', 'approved', '2026-08-31 14:53:05', '+60139263458', NULL, NULL),
(163, 1, 25, 13, '2026-09-08', '11:00:00', '17:30:00', 390, 'Dental Teeth Whitening, Dental Implant, Dental Crown(s) & Bridge(s)', 'Can we start', 'completed', '2026-09-06 20:40:47', '+60139263458', NULL, NULL),
(164, 1, 25, 13, '2026-09-10', '09:00:00', '11:00:00', 120, 'Acrylic & Flexible Denture(s)', '', 'pending', '2026-09-10 04:47:53', '+60139263458', NULL, NULL),
(165, 1, 25, 13, '2026-09-10', '15:00:00', '15:30:00', 30, '3D Digital X-Rays', '', 'rejected', '2026-09-10 06:20:02', '+60139263458', NULL, NULL),
(166, 1, 45, 42, '2026-09-10', '09:30:00', '11:00:00', 90, '3D Digital X-Rays, Braces', '', 'pending', '2026-09-10 06:35:37', '+60139263458', NULL, NULL),
(167, 1, 25, 17, '2026-09-10', '11:00:00', '18:00:00', 420, '3D Digital X-Rays, Acrylic & Flexible Denture(s), Braces, Bruxism & Sport Mouth Guards, Clear Aligne', '', 'approved', '2026-09-10 06:38:11', '+60139263458', NULL, NULL),
(168, 2, 25, 13, '2026-09-10', '11:00:00', '14:30:00', 210, '3D Digital X-Rays, Acrylic & Flexible Denture(s), Braces', '', 'approved', '2026-09-10 07:00:05', '+60139263458', NULL, NULL),
(169, 1, 25, 13, '2026-09-18', '15:00:00', '17:00:00', 120, 'Acrylic & Flexible Denture(s)', '', 'approved', '2026-09-10 07:10:47', '+60139263458', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `appointment_services`
--

CREATE TABLE `appointment_services` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `clinic_service_id` int(11) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointment_services`
--

INSERT INTO `appointment_services` (`id`, `appointment_id`, `clinic_service_id`) VALUES
(28, 79, 233),
(29, 80, 233),
(31, 82, 233),
(32, 83, 233),
(35, 86, 233),
(36, 87, 233),
(41, 90, 32),
(40, 91, 32),
(58, 98, 32),
(60, 98, 78),
(59, 98, 279),
(65, 100, 32),
(64, 100, 279),
(67, 101, 32),
(66, 101, 279),
(71, 103, 171),
(70, 103, 233),
(74, 105, 32),
(75, 105, 279),
(76, 106, 32),
(77, 106, 78),
(84, 107, 171),
(98, 108, 171),
(93, 109, 171),
(94, 109, 233),
(83, 110, 32),
(82, 110, 78),
(99, 111, 171),
(100, 112, 78),
(102, 113, 1),
(101, 113, 109),
(103, 114, 171),
(104, 115, 233),
(106, 116, 78),
(107, 117, 279),
(108, 118, 47),
(109, 119, 32),
(110, 119, 78),
(111, 120, 279),
(112, 121, 32),
(113, 121, 78),
(114, 122, 78),
(119, 125, 32),
(120, 125, 309),
(121, 126, 171),
(122, 126, 202),
(123, 126, 264),
(124, 127, 32),
(125, 127, 309),
(126, 128, 32),
(127, 129, 233),
(128, 130, 309),
(129, 131, 171),
(130, 132, 32),
(131, 132, 78),
(132, 133, 32),
(133, 133, 109),
(134, 133, 171),
(135, 133, 233),
(137, 134, 171),
(136, 134, 233),
(139, 135, 32),
(138, 135, 78),
(140, 135, 279),
(141, 136, 32),
(142, 136, 309),
(143, 137, 32),
(144, 138, 171),
(146, 139, 78),
(145, 139, 309),
(147, 140, 32),
(148, 141, 171),
(149, 141, 264),
(151, 142, 171),
(150, 142, 233),
(152, 143, 32),
(153, 144, 109),
(154, 144, 309),
(157, 145, 32),
(156, 145, 78),
(155, 145, 309),
(158, 146, 171),
(159, 146, 233),
(160, 147, 109),
(161, 148, 141),
(162, 149, 82),
(163, 150, 144),
(164, 151, 233),
(166, 153, 233),
(167, 154, 172),
(168, 155, 280),
(169, 156, 83),
(172, 159, 78),
(173, 159, 309),
(174, 160, 78),
(175, 160, 279),
(178, 161, 32),
(177, 161, 78),
(176, 161, 309),
(179, 162, 32),
(180, 162, 78),
(181, 162, 279),
(184, 163, 1),
(182, 163, 202),
(183, 163, 264),
(185, 164, 32),
(186, 165, 279),
(188, 166, 96),
(187, 166, 289),
(190, 167, 32),
(194, 167, 47),
(191, 167, 78),
(193, 167, 109),
(189, 167, 279),
(192, 167, 309),
(196, 168, 32),
(197, 168, 78),
(195, 168, 279),
(198, 169, 32);

-- --------------------------------------------------------

--
-- Table structure for table `clinics`
--

CREATE TABLE `clinics` (
  `id` int(11) NOT NULL,
  `name` varchar(150) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `address` text DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `specialty` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `state` varchar(50) DEFAULT NULL,
  `lat` decimal(10,8) DEFAULT NULL,
  `lng` decimal(11,8) DEFAULT NULL,
  `operating_hours` varchar(100) DEFAULT NULL,
  `moh_attachment` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clinics`
--

INSERT INTO `clinics` (`id`, `name`, `email`, `password_hash`, `address`, `phone`, `is_active`, `created_at`, `last_login`, `image`, `specialty`, `city`, `state`, `lat`, `lng`, `operating_hours`, `moh_attachment`) VALUES
(25, 'Klinik Senyum', 'kliniksenyum@gmail.com', '$2y$10$AyVTIMwH76aLmDRYxg4wg.g42ouT7k6wkumdeiM6dLdeHKhyo1ciC', 'Lot 3-03, Level 3, Klinik Pergigian Senyum, Quill City Mall, 1018, Jln Sultan Ismail, Bandar Wawasan, 50250', '0186616386', 1, '2026-05-19 06:29:28', '2026-09-18 10:44:47', '1779143367_6a0b92c712039.jpeg', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant', 'Kuala Lumpur', 'Kuala Lumpur', 3.13900000, 101.68690000, '9:00 AM - 8:00 PM', NULL),
(26, 'Teethos Dental', 'teethosdental@gmail.com', '$2y$10$tgfM.DWlHoFW0FXiMqP9Q.mNkYsAUAk9dMjKFtuRk4w0Z8.t1bw0O', '15A, 1, Jalan Sultan, City Centre, 50000, Wilayah Persekutuan Kuala Lumpur', '0176700188', 1, '2026-05-19 10:29:22', NULL, '1779157762_6a0bcb025cbda.webp', 'Composite Filling & Direct Veneers, Braces, Dental Teeth Whitening, Wisdom Tooth Removal, Bruxism & Sport Mouth Guards, Gentle Dentist', 'Kuala Lumpur', 'Kuala Lumpur', 3.13900000, 101.68690000, '9:00 AM - 6:30 PM', NULL),
(27, 'White Dental Johor Bahru', 'Whitedental@gmail.com', '$2y$10$cNslXvJrrSi6wHX.hznHFO3LWKClKUvLKavZm3iDq0WPJSOd.s5ba', '42, Jalan Camar 1, Taman Perling, 81200,Johor Darul Ta\'zim', '0179933116', 1, '2026-05-19 10:44:03', '2026-05-19 12:53:43', '1779158643_6a0bce7314e2e.webp', 'Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Consultation & Check-up, Root Canal Treatment, Wisdom Tooth Removal', 'Johor Bahru', 'Johor', 1.49270000, 103.74140000, '9:30 AM - 5:00 PM', NULL),
(28, 'Klinik Pergigian Afya Putrajaya', 'klinikafya@gmail.com', '$2y$10$N4xQ2iDIaRpAwFKcobz0reBlEr3Jh/rjzq4KVZIBz2bna2iwRXoDm', '4-1, Jalan P16/1, Presint 16, 62150, Wilayah Persekutuan Putrajaya', '0149600941', 1, '2026-05-19 10:49:35', NULL, '1779158975_6a0bcfbf2ab7c.jpg', 'Dental Crown(s) & Bridge(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, Friendly Doctor', 'Putrajaya', 'Putrajaya', 2.92640000, 101.69640000, '9:30 AM - 6:00 PM', NULL),
(29, 'Uptown Dental Surgery', 'uptowndental@gmail.com', '$2y$10$yEYrd.bvvNb9v0HglrBXaeYU/950B.RsRm3RGBZa78VEWAy33ih8q', '37G & 37A, Jalan SS 21/37, Damansara Utama, 47400,', '01136960528', 1, '2026-05-19 10:55:15', '2026-08-17 14:33:23', '1779159315_6a0bd113bf956.jpg', 'Dental Crown(s) & Bridge(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Wisdom Tooth Removal, 3D Digital X-Rays', 'Petaling Jaya', 'Selangor', 3.10730000, 101.60670000, '9:00 AM - 6:00 PM', NULL),
(30, 'Anna Dental Clinic', 'annadental@gmail.com', '$2y$10$esAg6zYfBkXC0B2oGttbCOQ410UjMsn4GvKnDLIorVu1IWH5pVmPm', 'No.29 (Tingkat, 1, Jalan SS15/2A, Ss 15, 47500', '0176997414', 1, '2026-05-19 10:58:08', '2026-08-18 00:52:12', '1779159488_6a0bd1c0b46eb.webp', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Dental Teeth Whitening, 3D Digital X-Rays, Bruxism & Sport Mouth Guards', 'Subang Jaya', 'Selangor', 3.04380000, 101.58040000, '10:00 AM - 8:00 PM', NULL),
(31, 'Klinik Pergigian Artisan Dental Klang', 'artisanklang@gmail.com', '$2y$10$HbKefiaNUmXtV7oj2Nbem.dyllcSe2QxxSxqYn.sR77qGGKmJMS4y', '25A, Lorong Samarinda 31/Ks7, Taman Maznah, 41100', '0196099262', 1, '2026-05-19 11:01:07', NULL, '1779159667_6a0bd2734c960.jpg', 'Dental Crown(s) & Bridge(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant, Bruxism & Sport Mouth Guards', 'Klang', 'Selangor', 3.04300000, 101.44560000, '9:00 AM - 6:00 PM', NULL),
(32, 'The Garden Dental', 'gardendental@gmail.com', '$2y$10$aj6f9S8HPqoa9pCqDVtbnuZPn.nFgHhUpJAfeISoaSioMcXQ63e/K', '26P, Jln Masjid Negeri, Taman Guan Joo Seng, 11600', '0164383911', 1, '2026-05-19 11:04:33', NULL, '1779159873_6a0bd341b4c9d.webp', 'Dental Crown(s) & Bridge(s), Composite Filling & Direct Veneers, Clear Aligner & Invisalign, Consultation & Check-up, Wisdom Tooth Removal, Dental Implant, 3D Digital X-Rays, Bruxism & Sport Mouth Guards', 'George Town', 'Pulau Pinang', 5.41410000, 100.32880000, '9:30 AM - 5:30 PM', NULL),
(33, 'Smileage Dental Clinic Dr. Tan SY', 'smileagedental@gmail.com', '$2y$10$Z3HRNBe5h9DWQ/HNadZuGeJwApncNimmWt6bdsXNJX3n/VRx93IbO', '47, Jalan Eko Botani 3/7, Taman Eko Botani, 79100', '0192828940', 1, '2026-05-19 11:09:49', NULL, '1779160189_6a0bd47d63882.webp', 'Dental Crown(s) & Bridge(s), Braces, Clear Aligner & Invisalign, Consultation & Check-up, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant, Bruxism & Sport Mouth Guards', 'Iskandar Puteri', 'Johor', 1.41450000, 103.63180000, '10:00 AM - 7:00 PM', NULL),
(34, 'Klinik Pergigian Sapphire Pasir Gudang', 'pergigiansapphire@gmail.com', '$2y$10$oqAfMCnpTb/9Asw97ulgceTlhI5wYs2ulgxD1hGj9.kQYR3uViQ7.', '11B, Jln Ekoperniagaan 7, Taman Kota Masai, 81700', '0132111203', 1, '2026-05-19 11:13:01', NULL, '1779160381_6a0bd53d99b58.jpg', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Dental Implant, 3D Digital X-Rays, Bruxism & Sport Mouth Gua', 'Pasir Gudang', 'Johor', 1.45560000, 103.90230000, '9:00 AM - 9:00 PM', NULL),
(35, 'Klinik Pergigian Impian', 'pergigianimpian@gmail.com', '$2y$10$47V/2euqnIfQk1hUymEmy.U8DUl5QqpuMFzdvHyMt1QKpBAkk5ghm', '47 A, Jalan Pms 1, Plaza Melaka Sentral, 75400', '0173430322', 1, '2026-05-19 11:17:24', NULL, '1779160644_6a0bd64445875.jpg', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal', 'Melaka City', 'Melaka', 2.18960000, 102.25010000, '9:00 AM - 6:00 PM', NULL),
(36, 'LS Dental Clinic', 'lsdentalclinic@gmail.com', '$2y$10$2XtcP/0xiqIGDZz7uF1eU.oLo8JBWezcdQRKiTznyZJ2mwCqGbE1C', '7, Jalan Medan Ipoh 1A, Taman Ipoh Timur, 31400', '0129692568', 1, '2026-05-19 11:20:44', NULL, '1779160844_6a0bd70cd594e.webp', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, 3D Digital X-Rays, Bruxism & S', 'Ipoh', 'Perak', 4.59750000, 101.09010000, '9:00 AM - 6:00 PM', NULL),
(37, 'Dr M Dental', 'drmdental@gmail.com', '$2y$10$mg9eNbU8TeDe06CWWo3M3Oej2jo2yREFo1XucvryxRTTM4cN5xmJG', '2, Jalan Pusat Perniagaan Falim 3, Pusat Perniagaan Falim, 30200', '01112345423', 1, '2026-05-19 11:23:49', NULL, '1779161029_6a0bd7c52151c.webp', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, Bruxism & Sport Mouth Guards', 'Ipoh', 'Perak', 4.59750000, 101.09010000, '9:00 AM - 6:00 PM', NULL),
(38, 'SEPA Dental Clinic', 'sepadental@gmail.com', '$2y$10$FxBDrnXptR9j.yo99xxEQunjqBMwfTKVVhSHdgDSM4dbiahsEhCz2', '12 (Ground Floor, Jalan KS 1, Kepayang Sentral, 70200', '0182315877', 1, '2026-05-19 11:26:59', NULL, '1779161219_6a0bd88306e9d.jpg', 'Composite Filling & Direct Veneers, Braces, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant', 'Seremban', 'Negeri Sembilan', 2.72970000, 101.93810000, '9:00 AM - 6:00 PM', NULL),
(39, 'Bright Smile Times Square Dental', 'brightsmile@gmail.com', '$2y$10$RqTydXbw6yfZ4M6wSHJ72eGfDMlq.JqghOsZf5/WyTOZerAU.WEx.', 'Marina Parkcity, Times Square, A-1-31A & 31B, Miri Times Square, Marina Parkcity, 98000', '085426648', 1, '2026-05-19 11:32:06', NULL, '1779161526_6a0bd9b60dba8.webp', 'Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant, 3D Digital X-Rays, Bruxism & Sport Mouth Guards', 'Miri', 'Sarawak', 4.39950000, 113.99140000, '8:30 AM - 5:00 PM', NULL),
(40, 'DMH Dental Surgery', 'dmhdental@gmail.com', '$2y$10$PAAO/ULJvCmgsxbo3Ngr/eJHpoQzBB0pYn5v//uesoiYqcLyvFCcm', 'Lot 17,18,19, Damai Plaza Phase 4, Lorong Pokok Kayu Manis 2, damai, 88300', '0167465194', 1, '2026-05-19 11:34:53', NULL, '1779161693_6a0bda5d2b9de.webp', 'Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, 3D Digital X-Rays', 'Kota Kinabalu', 'Sabah', 5.98040000, 116.07350000, '8:00 AM - 9:00 PM', NULL),
(41, 'The Dental Atelier', 'dentalatelier@gmail.com', '$2y$10$2RrTYxgd9bf4haq4tn2Cf.rcDOB6zWpwqUGqwSUsc/fuvsgUq55YG', 'A-G-8, Boulevard Business Park, PUSAT KOMERSIAL, off, Jln Kuching, Jalan Kepayang, 51200', '01126654219', 1, '2026-05-19 11:38:46', NULL, '1779161926_6a0bdb4675734.jpg', 'Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant, 3D Digital X-Rays, Bruxism & Sport Mouth Guards', 'Kuala Lumpur', 'Kuala Lumpur', 3.13900000, 101.68690000, '10:00 AM - 6:00 PM', NULL),
(42, 'Klinik Pergigian SW', 'pergigiansw@gmail.com', '$2y$10$01qc4/qskbcQ5QRYTSS4vOs2kSZ2z03kFT/t7Eefd7shmU/cuqiyC', '25, Jln Rasah Prima 2, Pusat Komersial Rasah Prima, 70300', '066303232', 1, '2026-05-19 11:55:42', NULL, '1779162942_6a0bdf3e5f143.jpg', 'Dental Crown(s) & Bridge(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Root Canal Treatment, Dental Teeth Whitening, Bruxism & Sport Mouth Guards, Oral Surgery Specialist', 'Seremban', 'Negeri Sembilan', 2.72970000, 101.93810000, '9:00 AM - 9:00 PM', NULL),
(43, 'E&E Dental Clinic JB', 'eedental@gmail.com', '$2y$10$dR9.vX8NPa1FnGj3E1Vms.2YcIgmkHv4JFt7JaC.sf3LlSjGlchuK', '76, Jalan Harimau Tarum, Taman Abad, 80250', '01162311419', 1, '2026-05-19 12:06:22', NULL, '1779163582_6a0be1be12ff3.webp', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Wisdom Tooth Removal, Dental Implant, 3D Digital X-Rays', 'Johor Bahru', 'Johor', 1.49270000, 103.74140000, '8:00 AM - 6:00 PM', NULL),
(44, 'Klinik Pergigian Central', 'centralclinic@gmail.com', '$2y$10$n.mVpd7MYcSZ0nnqMcEw7OAaKVY00qLu3sdJoldCrouf.mZRQahUu', '18-B, Tingkat, 1, Darul Aman Hwy, Taman Tunku Habsah, 05100', '047301780', 1, '2026-05-19 12:10:41', NULL, '1779163841_6a0be2c12008b.webp', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant', 'Alor Setar', 'Kedah', 6.12480000, 100.36780000, '9:00 AM - 5:00 PM', NULL),
(45, 'SmileGram Dental', 'smilegram@gmail.com', '$2y$10$qiJfTPRkpMil3s2OZTN8huXyDy1JYNCrseYCuRBcX3q4ToOmDMzg6', 'First floor, No. 10A-2, Jalan 14/20, 46100', '0132529813', 1, '2026-05-19 12:18:16', '2026-09-10 14:33:44', '1779164296_6a0be488d47bf.jpg', 'Dental Crown(s) & Bridge(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant, 3D Digital X-Rays', 'Petaling Jaya', 'Selangor', 3.10730000, 101.60670000, '9:30 AM - 9:30 PM', NULL),
(46, 'Mysenyum Dental', 'mysenyumdental@gmail.com', '$2y$10$IdSDxcwt18Cgu6C/DoqxD.ANRvRBcl6a4f5Z9mGVo1KNlD8cHvWw.', 'LOT B41, B42 & B46, GIANT HYPERMARKET SHAH ALAM STADIUM, 2, Persiaran Sukan, Seksyen 13, 40100', '0102180200', 1, '2026-05-19 12:30:24', NULL, '1779165024_6a0be76068e32.jpg', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant, Bruxism & Sport Mouth Guards', 'Shah Alam', 'Selangor', 3.07380000, 101.51830000, '10:00 AM - 10:00 PM', NULL),
(47, 'Klinik Pergigian Kencana', 'pergigiankencana@gmail.com', '$2y$10$i.JE3mv5MFSxGl9bKYDqtuPzONXXAmVeSVhkpjJv0y3LHL1eShCS6', '46, Jalan Tengku Ampuan Zabedah A 9/A, Seksyen 9, 40000', '0355242306', 1, '2026-05-19 12:33:30', NULL, '1779165210_6a0be81ac5225.jpg', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Dental Teeth Whitening, Wisdom Tooth Removal, Bruxism & Sport Mouth Guards', 'Shah Alam', 'Selangor', 3.07380000, 101.51830000, '9:00 AM - 10:00 PM', NULL),
(70, 'Dr Christina\'s Dental Clinic', 'DrChristina@gmail.com', '$2y$10$FAceCQDDa1xQyiVde4CRZe2XcYVH4YhzcKlODxiktHVrCQDsJwXcS', '3/9 TTJ,Seremban,N9, 71450 Seremban, Negeri Sembilan, Malaysia', '011444444444', 1, '2026-09-07 04:39:22', NULL, '1788727162_6a9dcf7ab761e.jpg', 'Dental Crown(s) & Bridge(s), Acrylic & Flexible Denture(s), Composite Filling & Direct Veneers, Braces, Clear Aligner & Invisalign, Consultation & Check-up, Root Canal Treatment, Dental Teeth Whitening, Wisdom Tooth Removal, Dental Implant, 3D Digital X-R', 'Seremban', 'Negeri Sembilan', 2.67241130, 101.99948760, '8:00 AM - 10:00 PM', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `clinic_images`
--

CREATE TABLE `clinic_images` (
  `id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `image` varchar(255) NOT NULL,
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clinic_images`
--

INSERT INTO `clinic_images` (`id`, `clinic_id`, `image`, `sort_order`, `created_at`) VALUES
(1, 25, '1779143367_6a0b92c712039.jpeg', 0, '2026-08-26 10:32:54'),
(2, 26, '1779157762_6a0bcb025cbda.webp', 0, '2026-08-26 10:32:54'),
(3, 27, '1779158643_6a0bce7314e2e.webp', 0, '2026-08-26 10:32:54'),
(4, 28, '1779158975_6a0bcfbf2ab7c.jpg', 0, '2026-08-26 10:32:54'),
(5, 29, '1779159315_6a0bd113bf956.jpg', 0, '2026-08-26 10:32:54'),
(6, 30, '1779159488_6a0bd1c0b46eb.webp', 0, '2026-08-26 10:32:54'),
(7, 31, '1779159667_6a0bd2734c960.jpg', 0, '2026-08-26 10:32:54'),
(8, 32, '1779159873_6a0bd341b4c9d.webp', 0, '2026-08-26 10:32:54'),
(9, 33, '1779160189_6a0bd47d63882.webp', 0, '2026-08-26 10:32:54'),
(10, 34, '1779160381_6a0bd53d99b58.jpg', 0, '2026-08-26 10:32:54'),
(11, 35, '1779160644_6a0bd64445875.jpg', 0, '2026-08-26 10:32:54'),
(12, 36, '1779160844_6a0bd70cd594e.webp', 0, '2026-08-26 10:32:54'),
(13, 37, '1779161029_6a0bd7c52151c.webp', 0, '2026-08-26 10:32:54'),
(14, 38, '1779161219_6a0bd88306e9d.jpg', 0, '2026-08-26 10:32:54'),
(15, 39, '1779161526_6a0bd9b60dba8.webp', 0, '2026-08-26 10:32:54'),
(16, 40, '1779161693_6a0bda5d2b9de.webp', 0, '2026-08-26 10:32:54'),
(17, 41, '1779161926_6a0bdb4675734.jpg', 0, '2026-08-26 10:32:54'),
(18, 42, '1779162942_6a0bdf3e5f143.jpg', 0, '2026-08-26 10:32:54'),
(19, 43, '1779163582_6a0be1be12ff3.webp', 0, '2026-08-26 10:32:54'),
(20, 44, '1779163841_6a0be2c12008b.webp', 0, '2026-08-26 10:32:54'),
(21, 45, '1779164296_6a0be488d47bf.jpg', 0, '2026-08-26 10:32:54'),
(22, 46, '1779165024_6a0be76068e32.jpg', 0, '2026-08-26 10:32:54'),
(23, 47, '1779165210_6a0be81ac5225.jpg', 0, '2026-08-26 10:32:54'),
(41, 70, '1788727162_6a9dcf7ab761e.jpg', 0, '2026-09-06 20:39:22'),
(42, 70, '1788727162_6a9dcf7ab7e52.png', 1, '2026-09-06 20:39:22');

-- --------------------------------------------------------

--
-- Table structure for table `clinic_notifications`
--

CREATE TABLE `clinic_notifications` (
  `id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clinic_notifications`
--

INSERT INTO `clinic_notifications` (`id`, `clinic_id`, `appointment_id`, `type`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 25, 135, 'appointment_cancelled', 'Appointment Cancelled', 'Haziq Bin Johar has cancelled an appointment on 29 Aug 2026 at 2:30 PM. Reason: The appointment is no longer needed.', 1, '2026-08-28 17:47:04'),
(2, 25, 134, 'appointment_cancelled', 'Appointment Cancelled', 'Haziq Bin Johar has cancelled an appointment on 29 Aug 2026 at 4:30 PM. Reason: The appointment is no longer needed.', 1, '2026-08-28 18:02:38'),
(3, 25, 136, 'appointment_cancelled', 'Appointment Cancelled', 'Haziq Bin Johar has cancelled an appointment on 29 Aug 2026 at 2:30 PM. Reason: The appointment is no longer needed.', 1, '2026-08-28 18:29:19'),
(4, 25, 138, 'appointment_cancelled', 'Appointment Cancelled', 'Haziq Bin Johar has cancelled an appointment on 29 Aug 2026 at 2:30 PM. Reason: The appointment is no longer needed.', 1, '2026-08-28 18:32:13'),
(5, 25, 141, 'appointment_completed', 'Appointment Completed', 'Dr. Durkesh has completed the appointment with Haziq Bin Johar on 29 Aug 2026 at 2:30 PM.', 1, '2026-08-29 12:38:45'),
(6, 25, 142, 'appointment_completed', 'Appointment Completed', 'Dr. Durkesh has completed the appointment with Haziq Bin Johar on 30 Aug 2026 at 3:00 PM.', 1, '2026-08-30 01:59:35'),
(7, 25, 143, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 30 Aug 2026 at 11:00 AM.', 1, '2026-08-30 02:05:04'),
(8, 25, 143, 'appointment_completed', 'Appointment Completed', 'Dr. Durkesh has completed the appointment with Haziq Bin Johar on 30 Aug 2026 at 11:00 AM.', 1, '2026-08-30 02:07:16'),
(9, 25, 144, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 30 Aug 2026 at 11:00 AM.', 1, '2026-08-30 02:08:57'),
(10, 25, 144, 'appointment_completed', 'Appointment Completed', 'Dr. Durkesh has completed the appointment with Haziq Bin Johar on 30 Aug 2026 at 11:00 AM.', 1, '2026-08-30 02:09:27'),
(11, 25, 145, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 31 Aug 2026 at 3:00 PM.', 0, '2026-08-30 19:59:40'),
(12, 25, 146, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 31 Aug 2026 at 3:00 PM.', 0, '2026-08-30 19:59:58'),
(13, 25, 147, 'appointment_request', 'New Appointment Request', 'Neymar Junior has submitted a new appointment request for 01 Sep 2026 at 10:00 AM.', 0, '2026-08-31 03:30:00'),
(14, 27, 148, 'appointment_approved', 'Appointment Approved', 'The appointment request for 02 Sep 2026 at 11:00 AM has been approved.', 1, '2026-08-31 03:30:01'),
(15, 29, 149, 'appointment_request', 'New Appointment Request', 'Riyad Mahrez has submitted a new appointment request for 03 Sep 2026 at 2:00 PM.', 0, '2026-08-31 03:30:02'),
(16, 30, 150, 'appointment_approved', 'Appointment Approved', 'The appointment request for 04 Sep 2026 at 10:30 AM has been approved.', 1, '2026-08-31 03:30:03'),
(17, 25, 151, 'appointment_rejected', 'Appointment Rejected', 'The appointment request for 05 Sep 2026 at 9:30 AM was rejected because the doctor is unavailable.', 1, '2026-08-31 03:30:04'),
(19, 25, 153, 'appointment_completed', 'Appointment Completed', 'The appointment on 07 Sep 2026 has been completed and a health record was added.', 1, '2026-09-07 04:02:00'),
(20, 27, 154, 'appointment_completed', 'Appointment Completed', 'The appointment on 08 Sep 2026 has been completed and a health record was added.', 1, '2026-09-08 09:02:00'),
(21, 29, 155, 'appointment_completed', 'Appointment Completed', 'The appointment on 09 Sep 2026 has been completed and a health record was added.', 1, '2026-09-09 04:02:00'),
(22, 30, 156, 'appointment_cancelled', 'Appointment Cancelled', 'The appointment on 10 Sep 2026 was cancelled because the patient requested to reschedule.', 1, '2026-08-31 03:30:09'),
(25, 25, 159, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 31 Aug 2026 at 3:00 PM.', 0, '2026-08-31 14:46:13'),
(26, 25, 160, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 31 Aug 2026 at 3:00 PM.', 0, '2026-08-31 14:46:27'),
(27, 25, 145, 'appointment_completed', 'Appointment Completed', 'Dr. Durkesh has completed the appointment with Haziq Bin Johar on 31 Aug 2026 at 3:00 PM.', 0, '2026-08-31 14:49:22'),
(28, 25, 161, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 31 Aug 2026 at 3:00 PM.', 1, '2026-08-31 14:52:53'),
(29, 25, 162, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 31 Aug 2026 at 3:00 PM.', 1, '2026-08-31 14:53:05'),
(30, 25, 161, 'appointment_completed', 'Appointment Completed', 'Dr. Durkesh has completed the appointment with Haziq Bin Johar on 24 Sep 2026 at 3:09 PM.', 0, '2026-09-06 09:15:29'),
(31, 25, 163, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 08 Sep 2026 at 11:00 AM.', 0, '2026-09-06 20:40:47'),
(32, 25, 163, 'appointment_completed', 'Appointment Completed', 'Dr. Durkesh has completed the appointment with Haziq Bin Johar on 08 Sep 2026 at 11:00 AM.', 0, '2026-09-07 00:23:49'),
(33, 25, 164, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 10 Sep 2026 at 9:00 AM.', 0, '2026-09-10 04:47:53'),
(34, 25, 165, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 10 Sep 2026 at 3:00 PM.', 0, '2026-09-10 06:20:02'),
(35, 45, 166, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 10 Sep 2026 at 9:30 AM.', 0, '2026-09-10 06:35:37'),
(36, 25, 167, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 10 Sep 2026 at 11:00 AM.', 0, '2026-09-10 06:38:11'),
(37, 25, 168, 'appointment_request', 'New Appointment Request', 'Neymar Junior has submitted a new appointment request for 10 Sep 2026 at 11:00 AM.', 0, '2026-09-10 07:00:05'),
(38, 25, 169, 'appointment_request', 'New Appointment Request', 'Haziq Bin Johar has submitted a new appointment request for 18 Sep 2026 at 3:00 PM.', 0, '2026-09-10 07:10:47');

-- --------------------------------------------------------

--
-- Table structure for table `clinic_reviews`
--

CREATE TABLE `clinic_reviews` (
  `id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `rating` tinyint(1) NOT NULL,
  `review_text` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ;

--
-- Dumping data for table `clinic_reviews`
--

INSERT INTO `clinic_reviews` (`id`, `clinic_id`, `patient_id`, `rating`, `review_text`, `created_at`, `updated_at`) VALUES
(1, 25, 1, 5, 'lovee', '2026-08-26 11:02:49', '2026-08-30 17:58:27'),
(2, 25, 1, 5, NULL, '2026-08-26 11:02:56', '2026-08-26 11:02:56'),
(3, 25, 1, 4, NULL, '2026-08-26 12:43:12', '2026-08-26 12:43:12'),
(4, 38, 1, 4, 'tolonggggg', '2026-08-26 19:12:32', '2026-08-26 19:12:32'),
(5, 42, 1, 4, '123467', '2026-08-26 19:14:20', '2026-08-30 18:00:06'),
(6, 30, 1, 4, NULL, '2026-08-26 19:58:54', '2026-08-27 08:14:51'),
(7, 43, 1, 4, NULL, '2026-08-27 02:58:58', '2026-08-27 08:06:42'),
(9, 41, 1, 5, NULL, '2026-08-27 03:14:09', '2026-08-27 03:14:09'),
(10, 32, 1, 4, NULL, '2026-08-27 03:15:38', '2026-08-27 03:24:33'),
(11, 29, 1, 3, NULL, '2026-08-27 03:24:51', '2026-08-27 03:24:51'),
(12, 36, 1, 5, NULL, '2026-08-27 03:51:40', '2026-08-27 03:51:40'),
(13, 39, 1, 3, NULL, '2026-08-27 08:06:36', '2026-08-27 08:06:36'),
(14, 34, 1, 5, NULL, '2026-08-30 01:52:13', '2026-08-30 01:52:13'),
(16, 27, 1, 4, 'Good service and professional staff. Overall, I had a positive experience.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(17, 33, 1, 4, 'Very good service and the doctor was patient and friendly.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(18, 44, 1, 5, 'Good service and the doctor explained everything clearly.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(19, 26, 1, 5, 'Friendly staff and professional service. The clinic was clean and comfortable.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(20, 35, 1, 5, 'The clinic was comfortable and the staff were very helpful.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(21, 70, 1, 5, 'Very professional service and friendly doctor. The clinic was clean and comfortable.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(22, 37, 1, 5, 'Professional dentist and good service. I had a pleasant experience.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(23, 28, 1, 5, 'The doctor was helpful and explained the treatment clearly. Good experience.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(24, 40, 1, 5, 'The staff were friendly and the clinic was clean. Recommended.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(25, 31, 1, 5, 'Clean clinic with friendly staff. The treatment was handled professionally.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(26, 45, 1, 5, 'Nice clinic with professional staff. The treatment was smooth.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(27, 46, 1, 5, 'Friendly doctor and comfortable environment. Good overall experience.', '2026-09-07 00:40:01', '2026-09-07 00:40:01'),
(28, 47, 1, 5, 'Excellent service and very helpful staff. Would visit again.', '2026-09-07 00:40:01', '2026-09-07 00:40:01');

-- --------------------------------------------------------

--
-- Table structure for table `clinic_services`
--

CREATE TABLE `clinic_services` (
  `id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `service_name` varchar(150) NOT NULL,
  `duration_minutes` int(11) NOT NULL DEFAULT 60,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clinic_services`
--

INSERT INTO `clinic_services` (`id`, `clinic_id`, `service_name`, `duration_minutes`, `created_at`) VALUES
(1, 25, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(2, 28, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(3, 29, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(4, 30, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(5, 31, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(6, 32, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(7, 33, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(8, 34, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(9, 35, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(10, 36, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(11, 37, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(12, 42, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(13, 43, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(14, 44, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(15, 45, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(16, 46, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(17, 47, 'Dental Crown(s) & Bridge(s)', 120, '2026-08-16 21:51:20'),
(32, 25, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(33, 27, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(34, 30, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(35, 34, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(36, 35, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(37, 36, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(38, 37, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(39, 39, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(40, 40, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(41, 43, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(42, 44, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(43, 46, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(44, 47, 'Acrylic & Flexible Denture(s)', 120, '2026-08-16 21:51:20'),
(47, 25, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(48, 26, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(49, 27, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(50, 28, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(51, 29, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(52, 30, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(53, 31, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(54, 32, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(55, 34, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(56, 35, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(57, 36, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(58, 38, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(59, 39, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(60, 40, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(61, 41, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(62, 42, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(63, 43, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(64, 44, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(65, 45, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(66, 46, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(67, 47, 'Composite Filling & Direct Veneers', 90, '2026-08-16 21:51:20'),
(78, 25, 'Braces', 60, '2026-08-16 21:51:20'),
(79, 26, 'Braces', 60, '2026-08-16 21:51:20'),
(80, 27, 'Braces', 60, '2026-08-16 21:51:20'),
(81, 28, 'Braces', 60, '2026-08-16 21:51:20'),
(82, 29, 'Braces', 60, '2026-08-16 21:51:20'),
(83, 30, 'Braces', 60, '2026-08-16 21:51:20'),
(84, 31, 'Braces', 60, '2026-08-16 21:51:20'),
(85, 33, 'Braces', 60, '2026-08-16 21:51:20'),
(86, 35, 'Braces', 60, '2026-08-16 21:51:20'),
(87, 36, 'Braces', 60, '2026-08-16 21:51:20'),
(88, 37, 'Braces', 60, '2026-08-16 21:51:20'),
(89, 38, 'Braces', 60, '2026-08-16 21:51:20'),
(90, 39, 'Braces', 60, '2026-08-16 21:51:20'),
(91, 40, 'Braces', 60, '2026-08-16 21:51:20'),
(92, 41, 'Braces', 60, '2026-08-16 21:51:20'),
(93, 42, 'Braces', 60, '2026-08-16 21:51:20'),
(94, 43, 'Braces', 60, '2026-08-16 21:51:20'),
(95, 44, 'Braces', 60, '2026-08-16 21:51:20'),
(96, 45, 'Braces', 60, '2026-08-16 21:51:20'),
(97, 46, 'Braces', 60, '2026-08-16 21:51:20'),
(98, 47, 'Braces', 60, '2026-08-16 21:51:20'),
(109, 25, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(110, 28, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(111, 29, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(112, 30, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(113, 31, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(114, 32, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(115, 33, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(116, 34, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(117, 35, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(118, 36, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(119, 37, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(120, 39, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(121, 41, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(122, 42, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(123, 43, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(124, 44, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(125, 45, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(126, 47, 'Clear Aligner & Invisalign', 60, '2026-08-16 21:51:20'),
(140, 25, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(141, 27, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(142, 28, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(143, 29, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(144, 30, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(145, 31, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(146, 32, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(147, 33, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(148, 34, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(149, 35, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(150, 36, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(151, 37, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(152, 38, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(153, 39, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(154, 40, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(155, 43, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(156, 44, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(157, 45, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(158, 46, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(159, 47, 'Consultation & Check-up', 30, '2026-08-16 21:51:21'),
(171, 25, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(172, 27, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(173, 28, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(174, 29, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(175, 31, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(176, 34, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(177, 35, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(178, 36, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(179, 37, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(180, 38, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(181, 40, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(182, 41, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(183, 42, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(184, 43, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(185, 45, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(186, 46, 'Root Canal Treatment', 120, '2026-08-16 21:51:21'),
(202, 25, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(203, 26, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(204, 28, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(205, 30, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(206, 31, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(207, 33, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(208, 34, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(209, 35, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(210, 36, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(211, 37, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(212, 38, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(213, 39, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(214, 40, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(215, 41, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(216, 42, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(217, 44, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(218, 45, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(219, 46, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(220, 47, 'Dental Teeth Whitening', 90, '2026-08-16 21:51:21'),
(233, 25, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(234, 26, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(235, 27, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(236, 28, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(237, 29, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(238, 31, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(239, 32, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(240, 33, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(241, 35, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(242, 36, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(243, 37, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(244, 38, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(245, 39, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(246, 40, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(247, 41, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(248, 43, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(249, 44, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(250, 45, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(251, 46, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(252, 47, 'Wisdom Tooth Removal', 90, '2026-08-16 21:51:21'),
(264, 25, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(265, 31, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(266, 32, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(267, 33, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(268, 34, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(269, 38, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(270, 39, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(271, 41, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(272, 43, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(273, 44, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(274, 45, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(275, 46, 'Dental Implant', 180, '2026-08-16 21:51:21'),
(279, 25, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(280, 29, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(281, 30, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(282, 32, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(283, 34, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(284, 36, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(285, 39, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(286, 40, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(287, 41, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(288, 43, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(289, 45, '3D Digital X-Rays', 30, '2026-08-16 21:51:21'),
(294, 26, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(295, 30, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(296, 31, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(297, 32, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(298, 33, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(299, 34, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(300, 37, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(301, 39, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(302, 41, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(303, 42, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(304, 46, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(305, 47, 'Bruxism & Sport Mouth Guards', 60, '2026-08-16 21:51:21'),
(309, 25, 'Bruxism & Sport Mouth Guards', 60, '2026-08-17 23:20:31'),
(356, 70, 'Dental Crown(s) & Bridge(s)', 120, '2026-09-06 20:39:22'),
(357, 70, 'Acrylic & Flexible Denture(s)', 120, '2026-09-06 20:39:22'),
(358, 70, 'Composite Filling & Direct Veneers', 90, '2026-09-06 20:39:22'),
(359, 70, 'Braces', 60, '2026-09-06 20:39:22'),
(360, 70, 'Clear Aligner & Invisalign', 60, '2026-09-06 20:39:22'),
(361, 70, 'Consultation & Check-up', 30, '2026-09-06 20:39:22'),
(362, 70, 'Root Canal Treatment', 120, '2026-09-06 20:39:22'),
(363, 70, 'Dental Teeth Whitening', 90, '2026-09-06 20:39:22'),
(364, 70, 'Wisdom Tooth Removal', 90, '2026-09-06 20:39:22'),
(365, 70, 'Dental Implant', 180, '2026-09-06 20:39:22'),
(366, 70, '3D Digital X-Rays', 30, '2026-09-06 20:39:22'),
(367, 70, 'Bruxism & Sport Mouth Guards', 60, '2026-09-06 20:39:22');

-- --------------------------------------------------------

--
-- Table structure for table `clinic_service_prices`
--

CREATE TABLE `clinic_service_prices` (
  `id` int(11) NOT NULL,
  `clinic_service_id` int(11) NOT NULL,
  `variant_name` varchar(150) DEFAULT NULL,
  `price_type` enum('fixed','range') NOT NULL DEFAULT 'fixed',
  `price_min` decimal(10,2) NOT NULL,
  `price_max` decimal(10,2) DEFAULT NULL,
  `price_unit` varchar(30) DEFAULT NULL,
  `sort_order` tinyint(3) UNSIGNED NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `clinic_service_prices`
--

INSERT INTO `clinic_service_prices` (`id`, `clinic_service_id`, `variant_name`, `price_type`, `price_min`, `price_max`, `price_unit`, `sort_order`, `created_at`) VALUES
(27, 1, 'Standard', 'range', 750.00, 1690.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(28, 2, 'Standard', 'range', 820.00, 1850.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(29, 3, 'Standard', 'range', 850.00, 1910.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(30, 4, 'Standard', 'range', 750.00, 1690.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(31, 5, 'Standard', 'range', 780.00, 1750.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(32, 6, 'Standard', 'range', 800.00, 1800.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(33, 7, 'Standard', 'range', 820.00, 1850.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(34, 8, 'Standard', 'range', 850.00, 1910.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(35, 9, 'Standard', 'range', 750.00, 1690.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(36, 10, 'Standard', 'range', 780.00, 1750.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(37, 11, 'Standard', 'range', 800.00, 1800.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(38, 12, 'Standard', 'range', 800.00, 1800.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(39, 13, 'Standard', 'range', 820.00, 1850.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(40, 14, 'Standard', 'range', 850.00, 1910.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(41, 15, 'Standard', 'range', 750.00, 1690.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(42, 16, 'Standard', 'range', 780.00, 1750.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(43, 17, 'Standard', 'range', 800.00, 1800.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(44, 32, 'Standard', 'range', 560.00, 1690.00, 'per denture', 0, '2026-08-31 10:00:00'),
(45, 33, 'Standard', 'range', 600.00, 1800.00, 'per denture', 0, '2026-08-31 10:00:00'),
(46, 34, 'Standard', 'range', 560.00, 1690.00, 'per denture', 0, '2026-08-31 10:00:00'),
(47, 35, 'Standard', 'range', 640.00, 1910.00, 'per denture', 0, '2026-08-31 10:00:00'),
(48, 36, 'Standard', 'range', 560.00, 1690.00, 'per denture', 0, '2026-08-31 10:00:00'),
(49, 37, 'Standard', 'range', 580.00, 1750.00, 'per denture', 0, '2026-08-31 10:00:00'),
(50, 38, 'Standard', 'range', 600.00, 1800.00, 'per denture', 0, '2026-08-31 10:00:00'),
(51, 39, 'Standard', 'range', 640.00, 1910.00, 'per denture', 0, '2026-08-31 10:00:00'),
(52, 40, 'Standard', 'range', 560.00, 1690.00, 'per denture', 0, '2026-08-31 10:00:00'),
(53, 41, 'Standard', 'range', 620.00, 1850.00, 'per denture', 0, '2026-08-31 10:00:00'),
(54, 42, 'Standard', 'range', 640.00, 1910.00, 'per denture', 0, '2026-08-31 10:00:00'),
(55, 43, 'Standard', 'range', 580.00, 1750.00, 'per denture', 0, '2026-08-31 10:00:00'),
(56, 44, 'Standard', 'range', 600.00, 1800.00, 'per denture', 0, '2026-08-31 10:00:00'),
(57, 47, 'Standard', 'fixed', 110.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(58, 48, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(59, 49, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(60, 50, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(61, 51, 'Standard', 'fixed', 130.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(62, 52, 'Standard', 'fixed', 110.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(63, 53, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(64, 54, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(65, 55, 'Standard', 'fixed', 130.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(66, 56, 'Standard', 'fixed', 110.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(67, 57, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(68, 58, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(69, 59, 'Standard', 'fixed', 130.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(70, 60, 'Standard', 'fixed', 110.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(71, 61, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(72, 62, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(73, 63, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(74, 64, 'Standard', 'fixed', 130.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(75, 65, 'Standard', 'fixed', 110.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(76, 66, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(77, 67, 'Standard', 'fixed', 120.00, NULL, 'per tooth', 0, '2026-08-31 10:00:00'),
(79, 78, 'Standard', 'range', 1690.00, 3290.00, 'starting from', 0, '2026-08-31 10:00:00'),
(80, 79, 'Standard', 'range', 1750.00, 3400.00, 'starting from', 0, '2026-08-31 10:00:00'),
(81, 80, 'Standard', 'range', 1800.00, 3500.00, 'starting from', 0, '2026-08-31 10:00:00'),
(82, 81, 'Standard', 'range', 1850.00, 3600.00, 'starting from', 0, '2026-08-31 10:00:00'),
(83, 82, 'Standard', 'range', 1910.00, 3710.00, 'starting from', 0, '2026-08-31 10:00:00'),
(84, 83, 'Standard', 'range', 1690.00, 3290.00, 'starting from', 0, '2026-08-31 10:00:00'),
(85, 84, 'Standard', 'range', 1750.00, 3400.00, 'starting from', 0, '2026-08-31 10:00:00'),
(86, 85, 'Standard', 'range', 1850.00, 3600.00, 'starting from', 0, '2026-08-31 10:00:00'),
(87, 86, 'Standard', 'range', 1690.00, 3290.00, 'starting from', 0, '2026-08-31 10:00:00'),
(88, 87, 'Standard', 'range', 1750.00, 3400.00, 'starting from', 0, '2026-08-31 10:00:00'),
(89, 88, 'Standard', 'range', 1800.00, 3500.00, 'starting from', 0, '2026-08-31 10:00:00'),
(90, 89, 'Standard', 'range', 1850.00, 3600.00, 'starting from', 0, '2026-08-31 10:00:00'),
(91, 90, 'Standard', 'range', 1910.00, 3710.00, 'starting from', 0, '2026-08-31 10:00:00'),
(92, 91, 'Standard', 'range', 1690.00, 3290.00, 'starting from', 0, '2026-08-31 10:00:00'),
(93, 92, 'Standard', 'range', 1750.00, 3400.00, 'starting from', 0, '2026-08-31 10:00:00'),
(94, 93, 'Standard', 'range', 1800.00, 3500.00, 'starting from', 0, '2026-08-31 10:00:00'),
(95, 94, 'Standard', 'range', 1850.00, 3600.00, 'starting from', 0, '2026-08-31 10:00:00'),
(96, 95, 'Standard', 'range', 1910.00, 3710.00, 'starting from', 0, '2026-08-31 10:00:00'),
(97, 96, 'Standard', 'range', 1690.00, 3290.00, 'starting from', 0, '2026-08-31 10:00:00'),
(98, 97, 'Standard', 'range', 1750.00, 3400.00, 'starting from', 0, '2026-08-31 10:00:00'),
(99, 98, 'Standard', 'range', 1800.00, 3500.00, 'starting from', 0, '2026-08-31 10:00:00'),
(101, 109, 'Standard', 'range', 2350.00, 8460.00, 'starting from', 0, '2026-08-31 10:00:00'),
(102, 110, 'Standard', 'range', 2580.00, 9270.00, 'starting from', 0, '2026-08-31 10:00:00'),
(103, 111, 'Standard', 'range', 2650.00, 9540.00, 'starting from', 0, '2026-08-31 10:00:00'),
(104, 112, 'Standard', 'range', 2350.00, 8460.00, 'starting from', 0, '2026-08-31 10:00:00'),
(105, 113, 'Standard', 'range', 2420.00, 8730.00, 'starting from', 0, '2026-08-31 10:00:00'),
(106, 114, 'Standard', 'range', 2500.00, 9000.00, 'starting from', 0, '2026-08-31 10:00:00'),
(107, 115, 'Standard', 'range', 2580.00, 9270.00, 'starting from', 0, '2026-08-31 10:00:00'),
(108, 116, 'Standard', 'range', 2650.00, 9540.00, 'starting from', 0, '2026-08-31 10:00:00'),
(109, 117, 'Standard', 'range', 2350.00, 8460.00, 'starting from', 0, '2026-08-31 10:00:00'),
(110, 118, 'Standard', 'range', 2420.00, 8730.00, 'starting from', 0, '2026-08-31 10:00:00'),
(111, 119, 'Standard', 'range', 2500.00, 9000.00, 'starting from', 0, '2026-08-31 10:00:00'),
(112, 120, 'Standard', 'range', 2650.00, 9540.00, 'starting from', 0, '2026-08-31 10:00:00'),
(113, 121, 'Standard', 'range', 2420.00, 8730.00, 'starting from', 0, '2026-08-31 10:00:00'),
(114, 122, 'Standard', 'range', 2500.00, 9000.00, 'starting from', 0, '2026-08-31 10:00:00'),
(115, 123, 'Standard', 'range', 2580.00, 9270.00, 'starting from', 0, '2026-08-31 10:00:00'),
(116, 124, 'Standard', 'range', 2650.00, 9540.00, 'starting from', 0, '2026-08-31 10:00:00'),
(117, 125, 'Standard', 'range', 2350.00, 8460.00, 'starting from', 0, '2026-08-31 10:00:00'),
(118, 126, 'Standard', 'range', 2500.00, 9000.00, 'starting from', 0, '2026-08-31 10:00:00'),
(120, 140, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(121, 141, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(122, 142, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(123, 143, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(124, 144, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(125, 145, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(126, 146, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(127, 147, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(128, 148, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(129, 149, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(130, 150, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(131, 151, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(132, 152, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(133, 153, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(134, 154, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(135, 155, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(136, 156, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(137, 157, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(138, 158, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(139, 159, 'Standard', 'fixed', 50.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(140, 171, 'Standard', 'range', 560.00, 1130.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(141, 172, 'Standard', 'range', 600.00, 1200.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(142, 173, 'Standard', 'range', 620.00, 1240.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(143, 174, 'Standard', 'range', 640.00, 1270.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(144, 175, 'Standard', 'range', 580.00, 1160.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(145, 176, 'Standard', 'range', 640.00, 1270.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(146, 177, 'Standard', 'range', 560.00, 1130.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(147, 178, 'Standard', 'range', 580.00, 1160.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(148, 179, 'Standard', 'range', 600.00, 1200.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(149, 180, 'Standard', 'range', 620.00, 1240.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(150, 181, 'Standard', 'range', 560.00, 1130.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(151, 182, 'Standard', 'range', 580.00, 1160.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(152, 183, 'Standard', 'range', 600.00, 1200.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(153, 184, 'Standard', 'range', 620.00, 1240.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(154, 185, 'Standard', 'range', 560.00, 1130.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(155, 186, 'Standard', 'range', 580.00, 1160.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(157, 202, 'Standard', 'fixed', 330.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(158, 203, 'Standard', 'fixed', 340.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(159, 204, 'Standard', 'fixed', 360.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(160, 205, 'Standard', 'fixed', 330.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(161, 206, 'Standard', 'fixed', 340.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(162, 207, 'Standard', 'fixed', 360.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(163, 208, 'Standard', 'fixed', 370.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(164, 209, 'Standard', 'fixed', 330.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(165, 210, 'Standard', 'fixed', 340.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(166, 211, 'Standard', 'fixed', 350.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(167, 212, 'Standard', 'fixed', 360.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(168, 213, 'Standard', 'fixed', 370.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(169, 214, 'Standard', 'fixed', 330.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(170, 215, 'Standard', 'fixed', 340.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(171, 216, 'Standard', 'fixed', 350.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(172, 217, 'Standard', 'fixed', 370.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(173, 218, 'Standard', 'fixed', 330.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(174, 219, 'Standard', 'fixed', 340.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(175, 220, 'Standard', 'fixed', 350.00, NULL, 'per visit', 0, '2026-08-31 10:00:00'),
(177, 233, 'Standard', 'range', 470.00, 1130.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(178, 234, 'Standard', 'range', 480.00, 1160.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(179, 235, 'Standard', 'range', 500.00, 1200.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(180, 236, 'Standard', 'range', 520.00, 1240.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(181, 237, 'Standard', 'range', 530.00, 1270.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(182, 238, 'Standard', 'range', 480.00, 1160.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(183, 239, 'Standard', 'range', 500.00, 1200.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(184, 240, 'Standard', 'range', 520.00, 1240.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(185, 241, 'Standard', 'range', 470.00, 1130.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(186, 242, 'Standard', 'range', 480.00, 1160.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(187, 243, 'Standard', 'range', 500.00, 1200.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(188, 244, 'Standard', 'range', 520.00, 1240.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(189, 245, 'Standard', 'range', 530.00, 1270.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(190, 246, 'Standard', 'range', 470.00, 1130.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(191, 247, 'Standard', 'range', 480.00, 1160.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(192, 248, 'Standard', 'range', 520.00, 1240.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(193, 249, 'Standard', 'range', 530.00, 1270.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(194, 250, 'Standard', 'range', 470.00, 1130.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(195, 251, 'Standard', 'range', 480.00, 1160.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(196, 252, 'Standard', 'range', 500.00, 1200.00, 'per tooth', 0, '2026-08-31 10:00:00'),
(198, 264, 'Standard', 'range', 2350.00, 4700.00, 'per implant', 0, '2026-08-31 10:00:00'),
(199, 265, 'Standard', 'range', 2420.00, 4850.00, 'per implant', 0, '2026-08-31 10:00:00'),
(200, 266, 'Standard', 'range', 2500.00, 5000.00, 'per implant', 0, '2026-08-31 10:00:00'),
(201, 267, 'Standard', 'range', 2580.00, 5150.00, 'per implant', 0, '2026-08-31 10:00:00'),
(202, 268, 'Standard', 'range', 2650.00, 5300.00, 'per implant', 0, '2026-08-31 10:00:00'),
(203, 269, 'Standard', 'range', 2580.00, 5150.00, 'per implant', 0, '2026-08-31 10:00:00'),
(204, 270, 'Standard', 'range', 2650.00, 5300.00, 'per implant', 0, '2026-08-31 10:00:00'),
(205, 271, 'Standard', 'range', 2420.00, 4850.00, 'per implant', 0, '2026-08-31 10:00:00'),
(206, 272, 'Standard', 'range', 2580.00, 5150.00, 'per implant', 0, '2026-08-31 10:00:00'),
(207, 273, 'Standard', 'range', 2650.00, 5300.00, 'per implant', 0, '2026-08-31 10:00:00'),
(208, 274, 'Standard', 'range', 2350.00, 4700.00, 'per implant', 0, '2026-08-31 10:00:00'),
(209, 275, 'Standard', 'range', 2420.00, 4850.00, 'per implant', 0, '2026-08-31 10:00:00'),
(211, 279, 'Standard', 'fixed', 140.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(212, 280, 'Standard', 'fixed', 160.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(213, 281, 'Standard', 'fixed', 140.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(214, 282, 'Standard', 'fixed', 150.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(215, 283, 'Standard', 'fixed', 160.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(216, 284, 'Standard', 'fixed', 150.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(217, 285, 'Standard', 'fixed', 160.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(218, 286, 'Standard', 'fixed', 140.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(219, 287, 'Standard', 'fixed', 150.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(220, 288, 'Standard', 'fixed', 150.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(221, 289, 'Standard', 'fixed', 140.00, NULL, 'per scan', 0, '2026-08-31 10:00:00'),
(223, 294, 'Standard', 'fixed', 240.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(224, 295, 'Standard', 'fixed', 240.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(225, 296, 'Standard', 'fixed', 240.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(226, 297, 'Standard', 'fixed', 250.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(227, 298, 'Standard', 'fixed', 260.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(228, 299, 'Standard', 'fixed', 260.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(229, 300, 'Standard', 'fixed', 250.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(230, 301, 'Standard', 'fixed', 260.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(231, 302, 'Standard', 'fixed', 240.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(232, 303, 'Standard', 'fixed', 250.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(233, 304, 'Standard', 'fixed', 240.00, NULL, 'per guard', 0, '2026-08-31 10:00:00'),
(234, 305, 'Standard', 'fixed', 250.00, NULL, 'per guard', 0, '2026-08-31 10:00:00');

-- --------------------------------------------------------

--
-- Table structure for table `doctors`
--

CREATE TABLE `doctors` (
  `id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `email` varchar(120) NOT NULL,
  `password_hash` varchar(255) DEFAULT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL,
  `phone` varchar(30) DEFAULT NULL,
  `specialization` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctors`
--

INSERT INTO `doctors` (`id`, `clinic_id`, `full_name`, `email`, `password_hash`, `is_active`, `created_at`, `last_login`, `phone`, `specialization`) VALUES
(13, 25, 'Durkesh', 'durkeshsenyum@gmail.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-05-19 11:59:12', '2026-09-18 10:46:04', '0139263458', NULL),
(14, 27, 'Saman', 'saman@gmail.com', '$2y$10$3j379.vTQEPyFAtUFsR/meAEczHZnXUgHdWgB2AIG5ZfTu1TFCf/C', 1, '2026-05-19 12:54:07', NULL, NULL, NULL),
(17, 25, 'lisa', 'lisa@gmail.com', '$2y$10$NaDsGVzyMYnPsGoxEnZEVOMZww2h66wW45NOR7Xx.S7rv.QcIGAuG', 1, '2026-08-15 14:05:33', '2026-08-23 18:05:57', NULL, NULL),
(22, 25, 'servian', 'servian@gmail.com', '$2y$10$lSi9G318WNIr2mLlT6XDGu69F2R0Fz00pfMuiwt3y6.KrNbIcG5/y', 1, '2026-08-16 12:28:52', NULL, '0139263458', 'General Dentist, Orthodontist, Pediatric Dentist'),
(23, 25, 'Hisyam', 'haziqhaziq@gmail.com', '$2y$10$mlxdXUQvCLY92KSm6TsKC.88a5DUMveykU0TOefYSyGHEMQfuIyGm', 1, '2026-08-17 06:07:38', NULL, '0139263458', 'General Dentist, Oral Surgeon'),
(24, 29, 'kalis', 'kalis@gmail.com', '$2y$10$NQPINlzv66RUJo2CWSo1YuvlshfC7NaK14GQRJlaIU7AszhtTBjaq', 1, '2026-08-17 14:31:06', NULL, '0139263458', 'General Dentist, Orthodontist'),
(25, 30, 'QWE', 'QWE@GMAIL.COM', '$2y$10$fO0m5KEtW8yOnR7chZVMku.sCetUupywIaD/.zQRxo/4nA4UFb6mK', 1, '2026-08-18 00:52:36', NULL, '0139263458', 'General Dentist, Orthodontist'),
(26, 26, 'Dr. Aiman', 'doctor26@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000026', 'General Dentist'),
(27, 28, 'Dr. Sarah', 'doctor28@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000028', 'General Dentist'),
(28, 31, 'Dr. Daniel', 'doctor31@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000031', 'General Dentist'),
(29, 32, 'Dr. Farah', 'doctor32@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000032', 'General Dentist'),
(30, 33, 'Dr. Kevin', 'doctor33@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000033', 'General Dentist'),
(31, 34, 'Dr. Alicia', 'doctor34@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000034', 'General Dentist'),
(32, 35, 'Dr. Amir', 'doctor35@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000035', 'General Dentist'),
(33, 36, 'Dr. Jason', 'doctor36@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000036', 'General Dentist'),
(34, 37, 'Dr. Sofia', 'doctor37@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000037', 'General Dentist'),
(35, 38, 'Dr. Adam', 'doctor38@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000038', 'General Dentist'),
(36, 39, 'Dr. Melissa', 'doctor39@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000039', 'General Dentist'),
(37, 40, 'Dr. Ryan', 'doctor40@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000040', 'General Dentist'),
(38, 41, 'Dr. Emily', 'doctor41@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000041', 'General Dentist'),
(39, 42, 'Dr. Hakim', 'doctor42@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000042', 'Oral Surgeon'),
(40, 43, 'Dr. Daniel', 'doctor43@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000043', 'General Dentist'),
(41, 44, 'Dr. Nurul', 'doctor44@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000044', 'General Dentist'),
(42, 45, 'Dr. William', 'doctor45@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000045', 'General Dentist'),
(43, 46, 'Dr. Aqilah', 'doctor46@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000046', 'General Dentist'),
(44, 47, 'Dr. Faris', 'doctor47@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000047', 'General Dentist'),
(45, 70, 'Dr. Christina', 'doctor70@easydoc.com', '$2y$10$HX1O2JrToSAoO0YT72aX0uahj7iS.1NUIPwSab3qXUzVxovcPzcxa', 1, '2026-09-07 08:39:33', NULL, '0100000070', 'General Dentist'),
(46, 45, 'Haziq Bin Johar', 'haziq8haziq@gmail.com', '$2y$10$Gt8m1VEPg.vO3MQy.Er0KOQeCIvf6/LI22nz8R5tQe51esLggcGVa', 1, '2026-09-10 14:34:04', NULL, '0139263458', 'General Dentist, Orthodontist, Pediatric Dentist, Endodontist');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_leaves`
--

CREATE TABLE `doctor_leaves` (
  `id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `leave_date` date NOT NULL,
  `leave_type` enum('MC','Leave','Emergency Leave','Annual Leave','Unpaid Leave','Maternity Leave','Paternity Leave','Other') NOT NULL,
  `reason` varchar(255) DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctor_leaves`
--

INSERT INTO `doctor_leaves` (`id`, `doctor_id`, `clinic_id`, `leave_date`, `leave_type`, `reason`, `attachment`, `created_at`) VALUES
(12, 17, 25, '2026-08-28', 'Leave', '', NULL, '2026-08-28 03:11:31'),
(13, 17, 25, '2026-08-29', 'Leave', '', NULL, '2026-08-28 03:11:47'),
(14, 13, 25, '2026-08-28', 'MC', '', NULL, '2026-08-28 04:02:05'),
(15, 13, 25, '2026-09-05', 'Paternity Leave', '', NULL, '2026-08-28 04:06:24'),
(16, 13, 25, '2026-09-12', 'MC', '', 'leave_13_1787890123_225f9b2f.jpg', '2026-08-28 04:08:43'),
(17, 13, 25, '2026-09-17', 'Emergency Leave', '', NULL, '2026-08-28 04:09:01'),
(18, 13, 25, '2026-08-31', 'MC', '', NULL, '2026-08-31 15:04:48'),
(19, 13, 25, '2026-09-10', 'MC', '', NULL, '2026-09-10 07:05:53');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_notifications`
--

CREATE TABLE `doctor_notifications` (
  `id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctor_notifications`
--

INSERT INTO `doctor_notifications` (`id`, `doctor_id`, `appointment_id`, `type`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 13, 140, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 29 Aug 2026 at 11:00 AM with .', 1, '2026-08-29 01:59:13'),
(2, 13, 141, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 29 Aug 2026 at 2:30 PM with .', 1, '2026-08-29 12:38:22'),
(3, 13, 142, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 30 Aug 2026 at 3:00 PM with .', 1, '2026-08-30 01:59:02'),
(4, 13, 143, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 30 Aug 2026 at 11:00 AM with .', 1, '2026-08-30 02:05:42'),
(5, 13, 144, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 30 Aug 2026 at 11:00 AM with .', 1, '2026-08-30 02:09:08'),
(6, 17, 147, 'appointment_request', 'New Appointment Request', 'You have a new appointment request for 01 Sep 2026 at 10:00 AM.', 0, '2026-08-31 03:40:00'),
(7, 14, 148, 'appointment_approved', 'Appointment Approved', 'You have an approved appointment on 02 Sep 2026 at 11:00 AM.', 0, '2026-08-31 03:40:01'),
(8, 24, 149, 'appointment_request', 'New Appointment Request', 'You have a new appointment request for 03 Sep 2026 at 2:00 PM.', 0, '2026-08-31 03:40:02'),
(9, 25, 150, 'appointment_approved', 'Appointment Approved', 'You have an approved appointment on 04 Sep 2026 at 10:30 AM.', 0, '2026-08-31 03:40:03'),
(10, 13, 151, 'appointment_rejected', 'Appointment Rejected', 'The appointment request for 05 Sep 2026 was rejected because you are unavailable.', 1, '2026-08-31 03:40:04'),
(11, 23, 153, 'appointment_completed', 'Appointment Completed', 'Your appointment on 07 Sep 2026 has been completed. Health record saved.', 1, '2026-09-07 04:03:00'),
(12, 14, 154, 'appointment_completed', 'Appointment Completed', 'Your appointment on 08 Sep 2026 has been completed. Health record saved.', 1, '2026-09-08 09:03:00'),
(13, 24, 155, 'appointment_completed', 'Appointment Completed', 'Your appointment on 09 Sep 2026 has been completed. Health record saved.', 1, '2026-09-09 04:03:00'),
(14, 25, 156, 'appointment_cancelled', 'Appointment Cancelled', 'The appointment on 10 Sep 2026 was cancelled by the patient.', 1, '2026-08-31 03:40:09'),
(15, 17, 146, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 31 Aug 2026 at 3:00 PM with .', 0, '2026-08-31 09:31:03'),
(16, 13, 145, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 31 Aug 2026 at 3:00 PM with .', 0, '2026-08-31 09:31:04'),
(17, 22, 159, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 31 Aug 2026 at 3:00 PM with .', 0, '2026-08-31 14:47:06'),
(18, 17, 147, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 01 Sep 2026 at 10:00 AM with .', 0, '2026-08-31 14:47:07'),
(19, 23, 162, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 31 Aug 2026 at 3:00 PM with .', 0, '2026-08-31 14:53:43'),
(20, 13, 161, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 31 Aug 2026 at 3:00 PM with .', 0, '2026-08-31 14:53:59'),
(21, 13, 163, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 08 Sep 2026 at 11:00 AM with .', 0, '2026-09-07 00:22:05'),
(22, 17, 167, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 10 Sep 2026 at 11:00 AM with .', 0, '2026-09-10 06:38:38'),
(23, 13, 168, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 10 Sep 2026 at 11:00 AM with .', 0, '2026-09-10 07:00:21'),
(24, 13, 169, 'appointment_approved', 'New Approved Appointment', 'You have a new approved appointment on 18 Sep 2026 at 3:00 PM with .', 0, '2026-09-10 07:12:06');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_schedules`
--

CREATE TABLE `doctor_schedules` (
  `id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `day_of_week` enum('Monday','Tuesday','Wednesday','Thursday','Friday','Saturday','Sunday') NOT NULL,
  `start_time` time NOT NULL,
  `end_time` time NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctor_schedules`
--

INSERT INTO `doctor_schedules` (`id`, `doctor_id`, `clinic_id`, `day_of_week`, `start_time`, `end_time`, `created_at`) VALUES
(5, 23, 25, 'Monday', '18:05:00', '22:04:00', '2026-08-19 10:04:10'),
(6, 13, 25, 'Tuesday', '09:00:00', '17:00:00', '2026-08-31 02:00:00'),
(7, 13, 25, 'Thursday', '09:00:00', '17:00:00', '2026-08-31 02:01:00'),
(8, 17, 25, 'Tuesday', '10:00:00', '18:00:00', '2026-08-31 02:02:00'),
(9, 17, 25, 'Wednesday', '10:00:00', '18:00:00', '2026-08-31 02:03:00'),
(10, 17, 25, 'Friday', '10:00:00', '18:00:00', '2026-08-31 02:04:00'),
(11, 22, 25, 'Monday', '09:00:00', '17:00:00', '2026-08-31 02:05:00'),
(12, 22, 25, 'Wednesday', '09:00:00', '17:00:00', '2026-08-31 02:06:00'),
(13, 22, 25, 'Friday', '09:00:00', '17:00:00', '2026-08-31 02:07:00'),
(14, 23, 25, 'Tuesday', '09:00:00', '17:00:00', '2026-08-31 02:08:00'),
(15, 23, 25, 'Thursday', '09:00:00', '17:00:00', '2026-08-31 02:09:00'),
(16, 23, 25, 'Saturday', '09:00:00', '14:00:00', '2026-08-31 02:10:00'),
(17, 24, 29, 'Monday', '09:00:00', '17:00:00', '2026-08-31 02:11:00'),
(18, 24, 29, 'Wednesday', '09:00:00', '17:00:00', '2026-08-31 02:12:00'),
(19, 24, 29, 'Friday', '09:00:00', '17:00:00', '2026-08-31 02:13:00'),
(20, 25, 30, 'Tuesday', '10:00:00', '18:00:00', '2026-08-31 02:14:00'),
(21, 25, 30, 'Thursday', '10:00:00', '18:00:00', '2026-08-31 02:15:00'),
(22, 25, 30, 'Saturday', '10:00:00', '16:00:00', '2026-08-31 02:16:00');

-- --------------------------------------------------------

--
-- Table structure for table `doctor_services`
--

CREATE TABLE `doctor_services` (
  `id` int(11) NOT NULL,
  `doctor_id` int(11) NOT NULL,
  `clinic_service_id` int(11) DEFAULT NULL,
  `service` varchar(100) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `doctor_services`
--

INSERT INTO `doctor_services` (`id`, `doctor_id`, `clinic_service_id`, `service`, `created_at`) VALUES
(1, 17, 78, 'Braces', '2026-08-15 18:44:41'),
(3, 13, 78, 'Braces', '2026-08-15 18:46:19'),
(4, 13, 109, 'Clear Aligner & Invisalign', '2026-08-15 19:40:17'),
(5, 23, 202, 'Dental Teeth Whitening', '2026-08-16 22:08:09'),
(7, 23, 32, 'Acrylic & Flexible Denture(s)', '2026-08-16 22:13:52'),
(8, 23, 78, 'Braces', '2026-08-16 22:13:52'),
(9, 23, 109, 'Clear Aligner & Invisalign', '2026-08-16 22:13:52'),
(10, 23, 47, 'Composite Filling & Direct Veneers', '2026-08-16 22:13:52'),
(11, 23, 140, 'Consultation & Check-up', '2026-08-16 22:13:52'),
(12, 23, 1, 'Dental Crown(s) & Bridge(s)', '2026-08-16 22:13:52'),
(13, 23, 264, 'Dental Implant', '2026-08-16 22:13:52'),
(14, 23, 171, 'Root Canal Treatment', '2026-08-16 22:13:52'),
(15, 23, 233, 'Wisdom Tooth Removal', '2026-08-16 22:13:52'),
(16, 13, 279, '3D Digital X-Rays', '2026-08-17 02:07:29'),
(17, 13, 32, 'Acrylic & Flexible Denture(s)', '2026-08-17 02:07:29'),
(18, 13, 47, 'Composite Filling & Direct Veneers', '2026-08-17 02:07:29'),
(19, 13, 140, 'Consultation & Check-up', '2026-08-17 02:07:29'),
(20, 13, 1, 'Dental Crown(s) & Bridge(s)', '2026-08-17 02:07:29'),
(21, 13, 264, 'Dental Implant', '2026-08-17 02:07:29'),
(22, 13, 202, 'Dental Teeth Whitening', '2026-08-17 02:07:29'),
(23, 13, 171, 'Root Canal Treatment', '2026-08-17 02:07:29'),
(24, 13, 233, 'Wisdom Tooth Removal', '2026-08-17 02:07:29'),
(25, 17, 279, '3D Digital X-Rays', '2026-08-17 02:07:43'),
(26, 17, 32, 'Acrylic & Flexible Denture(s)', '2026-08-17 02:07:43'),
(27, 17, 109, 'Clear Aligner & Invisalign', '2026-08-17 02:07:43'),
(28, 17, 47, 'Composite Filling & Direct Veneers', '2026-08-17 02:07:43'),
(29, 17, 140, 'Consultation & Check-up', '2026-08-17 02:07:43'),
(30, 17, 1, 'Dental Crown(s) & Bridge(s)', '2026-08-17 02:07:43'),
(31, 17, 264, 'Dental Implant', '2026-08-17 02:07:43'),
(32, 17, 202, 'Dental Teeth Whitening', '2026-08-17 02:07:43'),
(33, 17, 171, 'Root Canal Treatment', '2026-08-17 02:07:43'),
(34, 17, 233, 'Wisdom Tooth Removal', '2026-08-17 02:07:43'),
(35, 22, 279, '3D Digital X-Rays', '2026-08-17 02:07:54'),
(36, 22, 32, 'Acrylic & Flexible Denture(s)', '2026-08-17 02:07:54'),
(37, 22, 78, 'Braces', '2026-08-17 02:07:54'),
(38, 22, 109, 'Clear Aligner & Invisalign', '2026-08-17 02:07:54'),
(39, 22, 47, 'Composite Filling & Direct Veneers', '2026-08-17 02:07:54'),
(40, 22, 140, 'Consultation & Check-up', '2026-08-17 02:07:54'),
(41, 22, 1, 'Dental Crown(s) & Bridge(s)', '2026-08-17 02:07:54'),
(42, 22, 264, 'Dental Implant', '2026-08-17 02:07:54'),
(43, 22, 202, 'Dental Teeth Whitening', '2026-08-17 02:07:54'),
(44, 22, 171, 'Root Canal Treatment', '2026-08-17 02:07:54'),
(45, 22, 233, 'Wisdom Tooth Removal', '2026-08-17 02:07:54'),
(46, 24, 280, '3D Digital X-Rays', '2026-08-17 06:32:08'),
(47, 24, 82, 'Braces', '2026-08-17 06:32:08'),
(48, 24, 111, 'Clear Aligner & Invisalign', '2026-08-17 06:32:08'),
(49, 24, 51, 'Composite Filling & Direct Veneers', '2026-08-17 06:32:08'),
(50, 24, 143, 'Consultation & Check-up', '2026-08-17 06:32:08'),
(51, 24, 3, 'Dental Crown(s) & Bridge(s)', '2026-08-17 06:32:08'),
(52, 24, 174, 'Root Canal Treatment', '2026-08-17 06:32:08'),
(53, 24, 237, 'Wisdom Tooth Removal', '2026-08-17 06:32:08'),
(54, 25, 281, '3D Digital X-Rays', '2026-08-17 16:52:47'),
(55, 25, 34, 'Acrylic & Flexible Denture(s)', '2026-08-17 16:52:47'),
(56, 25, 83, 'Braces', '2026-08-17 16:52:47'),
(57, 25, 295, 'Bruxism & Sport Mouth Guards', '2026-08-17 16:52:47'),
(58, 25, 112, 'Clear Aligner & Invisalign', '2026-08-17 16:52:47'),
(59, 25, 52, 'Composite Filling & Direct Veneers', '2026-08-17 16:52:47'),
(60, 25, 144, 'Consultation & Check-up', '2026-08-17 16:52:47'),
(61, 25, 4, 'Dental Crown(s) & Bridge(s)', '2026-08-17 16:52:47'),
(62, 25, 205, 'Dental Teeth Whitening', '2026-08-17 16:52:47'),
(63, 13, 309, 'Bruxism & Sport Mouth Guards', '2026-08-27 08:17:11'),
(64, 23, 309, 'Bruxism & Sport Mouth Guards', '2026-08-27 08:17:16'),
(65, 17, 309, 'Bruxism & Sport Mouth Guards', '2026-08-27 08:17:20'),
(66, 22, 309, 'Bruxism & Sport Mouth Guards', '2026-08-27 08:17:24'),
(67, 23, 279, '3D Digital X-Rays', '2026-08-28 03:15:40'),
(68, 14, 33, 'Acrylic & Flexible Denture(s)', '2026-08-31 02:20:00'),
(69, 14, 49, 'Composite Filling & Direct Veneers', '2026-08-31 02:20:01'),
(70, 14, 80, 'Braces', '2026-08-31 02:20:02'),
(71, 14, 141, 'Consultation & Check-up', '2026-08-31 02:20:03'),
(72, 14, 172, 'Root Canal Treatment', '2026-08-31 02:20:04'),
(73, 14, 235, 'Wisdom Tooth Removal', '2026-08-31 02:20:05'),
(74, 42, 289, '3D Digital X-Rays', '2026-09-10 06:34:22'),
(75, 42, 96, 'Braces', '2026-09-10 06:34:22'),
(76, 42, 125, 'Clear Aligner & Invisalign', '2026-09-10 06:34:22'),
(77, 42, 65, 'Composite Filling & Direct Veneers', '2026-09-10 06:34:22'),
(78, 42, 157, 'Consultation & Check-up', '2026-09-10 06:34:22'),
(79, 42, 15, 'Dental Crown(s) & Bridge(s)', '2026-09-10 06:34:22'),
(80, 42, 274, 'Dental Implant', '2026-09-10 06:34:22'),
(81, 42, 218, 'Dental Teeth Whitening', '2026-09-10 06:34:22'),
(82, 42, 185, 'Root Canal Treatment', '2026-09-10 06:34:22'),
(83, 42, 250, 'Wisdom Tooth Removal', '2026-09-10 06:34:22');

-- --------------------------------------------------------

--
-- Table structure for table `favorite_clinics`
--

CREATE TABLE `favorite_clinics` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `favorite_clinics`
--

INSERT INTO `favorite_clinics` (`id`, `patient_id`, `clinic_id`, `created_at`) VALUES
(68, 1, 38, '2026-05-19 04:10:56'),
(74, 1, 25, '2026-05-19 09:39:46'),
(105, 2, 25, '2026-08-31 02:45:00'),
(106, 2, 29, '2026-08-31 02:45:01'),
(107, 3, 27, '2026-08-31 02:45:02'),
(108, 3, 30, '2026-08-31 02:45:03'),
(111, 6, 25, '2026-08-31 02:45:06');

-- --------------------------------------------------------

--
-- Table structure for table `health_records`
--

CREATE TABLE `health_records` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `clinic_id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `treatment` varchar(255) NOT NULL,
  `diagnosis` text DEFAULT NULL,
  `prescription` text DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `attachment` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `health_records`
--

INSERT INTO `health_records` (`id`, `patient_id`, `clinic_id`, `appointment_id`, `treatment`, `diagnosis`, `prescription`, `notes`, `attachment`, `created_at`) VALUES
(6, 1, 25, NULL, 'May involve fixed braces or removable aligners', 'You will discuss prior dental trauma, oral hygiene habits, and your chief complaints', 'Often refers to the specific force systems, bracket angulations or aligner staging planned for your mouth.', '', NULL, '2026-05-19 04:01:33'),
(9, 1, 25, 101, 'May involve fixed braces or removable aligners', '', '', '', NULL, '2026-08-21 23:52:42'),
(13, 1, 25, 114, 'Restorative', 'wda', 'wad', 'wad', '1787875066_6a90cefa8f9ea.jpg', '2026-08-27 23:57:46'),
(14, 1, 25, 122, 'Patient requires a composite restoration on tooth', 'fdf', 'semua player lemah', '', '1787875546_6a90d0dab2628.pdf', '2026-08-28 00:05:46'),
(16, 1, 25, 137, 'Patient Tolerance', '', '', '', NULL, '2026-08-29 04:19:22'),
(17, 1, 25, 140, 'Surgery', '', '', '', NULL, '2026-08-29 04:19:25'),
(19, 1, 25, 142, 'Surgery', '', '', '', NULL, '2026-08-30 01:59:35'),
(20, 1, 25, 143, 'Surgery', '', '', '', NULL, '2026-08-30 02:07:16'),
(22, 2, 25, 153, 'Wisdom Tooth Removal', 'Impacted wisdom tooth', 'Pain relief medication as prescribed', 'Avoid hard foods and maintain oral hygiene during recovery.', NULL, '2026-09-07 04:00:00'),
(23, 3, 27, 154, 'Root Canal Treatment', 'Dental pulp infection', 'Medication as prescribed', 'Follow-up appointment recommended after two weeks.', NULL, '2026-09-08 09:00:00'),
(24, 4, 29, 155, '3D Digital X-Rays', 'Diagnostic imaging completed', 'None', 'Images reviewed for treatment planning.', NULL, '2026-09-09 04:00:00'),
(25, 1, 25, 145, 'Restorative', '', '', '', NULL, '2026-08-31 14:49:22'),
(26, 1, 25, 161, 'Oral Surgery', '', '', '', NULL, '2026-09-06 09:15:29'),
(27, 1, 25, 163, 'whitening', 'Dental discolouration', '', 'Patient attended for tooth whitening. Procedure explained and consent obtained. Post-treatment instructions given', '1788740629_6a9e04152047a.jpg', '2026-09-07 00:23:49');

-- --------------------------------------------------------

--
-- Table structure for table `login_logs`
--

CREATE TABLE `login_logs` (
  `id` int(11) NOT NULL,
  `role` varchar(20) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `success` tinyint(1) DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `patient_id` int(11) NOT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `type` varchar(50) NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `patient_id`, `appointment_id`, `type`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 112, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 25 Aug 2026 at 9:00 AM has been approved.', 1, '2026-08-23 06:35:12'),
(2, 1, 111, 'rejected', 'Appointment Rejected', 'Your appointment with Dr. Durkesh on 26 Aug 2026 at 12:32 PM was rejected. Reason: sorry...ngl', 1, '2026-08-23 06:35:24'),
(3, 1, 108, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 27 Aug 2026 at 3:37 PM has been approved.', 1, '2026-08-23 07:34:47'),
(4, 1, 113, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 26 Aug 2026 at 11:25 AM has been approved.', 1, '2026-08-23 09:19:43'),
(5, 1, 114, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 03 Sep 2026 at 3:00 PM has been approved.', 1, '2026-08-23 09:21:46'),
(6, 1, 115, 'rejected', 'Appointment Rejected', 'Your appointment with Dr. Durkesh on 05 Sep 2026 at 5:00 PM was rejected. Reason: no reason just i want to ignore you', 1, '2026-08-23 09:22:34'),
(7, 1, 116, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 02 Sep 2026 at 12:00 PM has been approved.', 1, '2026-08-23 09:46:44'),
(8, 1, 118, 'approved', 'Appointment Approved', 'Your appointment with Dr. lisa on 02 Sep 2026 at 2:30 PM has been approved.', 1, '2026-08-23 13:30:07'),
(9, 1, 117, 'approved', 'Appointment Approved', 'Your appointment with Dr. lisa on 05 Sep 2026 at 3:00 PM has been approved.', 1, '2026-08-23 13:30:08'),
(10, 1, 119, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 25 Aug 2026 at 11:00 AM has been approved.', 1, '2026-08-25 06:42:53'),
(11, 1, 121, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 26 Aug 2026 at 5:00 PM has been approved.', 1, '2026-08-26 10:46:40'),
(12, 1, 120, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 26 Aug 2026 at 10:30 AM has been approved.', 1, '2026-08-26 10:46:41'),
(13, 1, 122, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 19 Oct 2026 at 4:30 PM has been approved.', 1, '2026-08-27 08:19:30'),
(14, 1, 125, 'approved', 'Appointment Approved', 'Your appointment with Dr. lisa on 27 Aug 2026 at 2:30 PM has been approved.', 1, '2026-08-27 10:09:11'),
(15, 1, 126, 'approved', 'Appointment Approved', 'Your appointment with Dr. servian on 28 Aug 2026 at 11:00 AM has been approved.', 1, '2026-08-28 06:55:08'),
(16, 1, 131, 'approved', 'Appointment Approved', 'Your appointment with Dr. servian on 28 Aug 2026 at 5:30 PM has been approved.', 1, '2026-08-28 07:05:13'),
(17, 1, 129, 'approved', 'Appointment Approved', 'Your appointment with Dr. Haziq Bin Johar on 28 Aug 2026 at 4:30 PM has been approved.', 1, '2026-08-28 07:05:14'),
(18, 1, 130, 'approved', 'Appointment Approved', 'Your appointment with Dr. servian on 28 Aug 2026 at 10:30 AM has been approved.', 1, '2026-08-28 07:05:15'),
(19, 1, 127, 'approved', 'Appointment Approved', 'Your appointment with Dr. servian on 28 Aug 2026 at 2:30 PM has been approved.', 1, '2026-08-28 07:05:16'),
(20, 1, 128, 'approved', 'Appointment Approved', 'Your appointment with Dr. Haziq Bin Johar on 28 Aug 2026 at 2:30 PM has been approved.', 1, '2026-08-28 07:05:17'),
(21, 1, 133, 'approved', 'Appointment Approved', 'Your appointment with Dr. Haziq Bin Johar on 28 Aug 2026 at 11:30 AM has been approved.', 1, '2026-08-28 09:53:31'),
(22, 1, 132, 'approved', 'Appointment Approved', 'Your appointment with Dr. servian on 28 Aug 2026 at 11:00 AM has been approved.', 1, '2026-08-28 09:53:32'),
(23, 1, 135, 'approved', 'Appointment Approved', 'Your appointment with Dr. servian on 29 Aug 2026 at 2:30 PM has been approved.', 1, '2026-08-28 17:46:56'),
(24, 1, 134, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 29 Aug 2026 at 4:30 PM has been approved.', 1, '2026-08-28 17:48:07'),
(25, 1, 136, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 29 Aug 2026 at 2:30 PM has been approved.', 1, '2026-08-28 18:29:12'),
(26, 1, 138, 'approved', 'Appointment Approved', 'Your appointment with Dr. servian on 29 Aug 2026 at 2:30 PM has been approved.', 1, '2026-08-28 18:30:28'),
(27, 1, 137, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 29 Aug 2026 at 2:30 PM has been approved.', 1, '2026-08-28 18:30:29'),
(28, 1, 139, 'approved', 'Appointment Approved', 'Your appointment with Dr. servian on 29 Aug 2026 at 2:30 PM has been approved.', 1, '2026-08-28 18:32:42'),
(29, 1, 140, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 29 Aug 2026 at 11:00 AM has been approved.', 1, '2026-08-29 01:59:13'),
(30, 1, 141, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 29 Aug 2026 at 2:30 PM has been approved.', 1, '2026-08-29 12:38:22'),
(31, 1, 142, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 30 Aug 2026 at 3:00 PM has been approved.', 1, '2026-08-30 01:59:02'),
(32, 1, 142, 'completed', 'Appointment Completed', 'Your appointment with Dr. Durkesh at Klinik Senyum has been completed. Appointment date: 30 Aug 2026 at 3:00 PM Your health record is now available.', 1, '2026-08-30 01:59:35'),
(33, 1, 143, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 30 Aug 2026 at 11:00 AM has been approved.', 1, '2026-08-30 02:05:42'),
(34, 1, 143, 'completed', 'Appointment Completed', 'Your appointment with Dr. Durkesh at Klinik Senyum has been completed. Appointment date: 30 Aug 2026 at 11:00 AM Your health record is now available.', 1, '2026-08-30 02:07:16'),
(35, 1, 144, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 30 Aug 2026 at 11:00 AM has been approved.', 1, '2026-08-30 02:09:08'),
(36, 1, 144, 'completed', 'Appointment Completed', 'Your appointment with Dr. Durkesh at Klinik Senyum has been completed. Appointment date: 30 Aug 2026 at 11:00 AM Your health record is now available.', 1, '2026-08-30 02:09:27'),
(37, 2, 147, 'pending', 'Appointment Request Submitted', 'Your appointment request for 01 Sep 2026 at 10:00 AM is waiting for clinic approval.', 0, '2026-08-31 03:20:00'),
(38, 3, 148, 'approved', 'Appointment Approved', 'Your appointment on 02 Sep 2026 at 11:00 AM has been approved.', 0, '2026-08-31 03:20:01'),
(39, 4, 149, 'pending', 'Appointment Request Submitted', 'Your appointment request for 03 Sep 2026 at 2:00 PM is waiting for clinic approval.', 0, '2026-08-31 03:20:02'),
(40, 5, 150, 'approved', 'Appointment Approved', 'Your appointment on 04 Sep 2026 at 10:30 AM has been approved.', 0, '2026-08-31 03:20:03'),
(41, 6, 151, 'rejected', 'Appointment Rejected', 'Your appointment request was rejected. Reason: Doctor is unavailable at the requested time.', 1, '2026-08-31 03:20:04'),
(42, 7, NULL, 'pending', 'Appointment Request Submitted', 'Your appointment request for 06 Sep 2026 at 1:00 PM is waiting for clinic approval.', 0, '2026-08-31 03:20:05'),
(43, 2, 153, 'completed', 'Appointment Completed', 'Your appointment on 07 Sep 2026 has been completed. Your health record is now available.', 0, '2026-09-07 04:01:00'),
(44, 3, 154, 'completed', 'Appointment Completed', 'Your appointment on 08 Sep 2026 has been completed. Your health record is now available.', 0, '2026-09-08 09:01:00'),
(45, 4, 155, 'completed', 'Appointment Completed', 'Your appointment on 09 Sep 2026 has been completed. Your health record is now available.', 0, '2026-09-09 04:01:00'),
(46, 5, 156, 'cancelled', 'Appointment Cancelled', 'Your appointment on 10 Sep 2026 has been cancelled. Reason: Patient requested to reschedule.', 0, '2026-08-31 03:20:09'),
(47, 6, NULL, 'pending', 'Appointment Request Submitted', 'Your appointment request for 11 Sep 2026 at 11:00 AM is waiting for clinic approval.', 0, '2026-08-31 03:20:10'),
(48, 7, NULL, 'pending', 'Appointment Request Submitted', 'Your appointment request for 12 Sep 2026 at 2:00 PM is waiting for clinic approval.', 0, '2026-08-31 03:20:11'),
(49, 1, 146, 'approved', 'Appointment Approved', 'Your appointment with Dr. lisa on 31 Aug 2026 at 3:00 PM has been approved.', 1, '2026-08-31 09:31:03'),
(50, 1, 145, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 31 Aug 2026 at 3:00 PM has been approved.', 1, '2026-08-31 09:31:04'),
(51, 1, 160, 'rejected', 'Appointment Rejected', 'Your appointment with Dr. Haziq Bin Johar on 31 Aug 2026 at 3:00 PM was rejected. Reason: wertyuiop', 1, '2026-08-31 14:46:50'),
(52, 1, 159, 'approved', 'Appointment Approved', 'Your appointment with Dr. servian on 31 Aug 2026 at 3:00 PM has been approved.', 1, '2026-08-31 14:47:06'),
(53, 2, 147, 'approved', 'Appointment Approved', 'Your appointment with Dr. lisa on 01 Sep 2026 at 10:00 AM has been approved.', 0, '2026-08-31 14:47:07'),
(54, 1, 145, 'completed', 'Appointment Completed', 'Your appointment with Dr. Durkesh at Klinik Senyum has been completed. Appointment date: 31 Aug 2026 at 3:00 PM Your health record is now available.', 1, '2026-08-31 14:49:22'),
(55, 1, 162, 'approved', 'Appointment Approved', 'Your appointment with Dr. Haziq Bin Johar on 31 Aug 2026 at 3:00 PM has been approved.', 1, '2026-08-31 14:53:43'),
(56, 1, 161, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 31 Aug 2026 at 3:00 PM has been approved.', 1, '2026-08-31 14:53:59'),
(57, 1, 161, 'completed', 'Appointment Completed', 'Your appointment with Dr. Durkesh at Klinik Senyum has been completed. Appointment date: 24 Sep 2026 at 3:09 PM Your health record is now available.', 1, '2026-09-06 09:15:29'),
(58, 1, 163, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 08 Sep 2026 at 11:00 AM has been approved.', 1, '2026-09-07 00:22:05'),
(59, 1, 163, 'completed', 'Appointment Completed', 'Your appointment with Dr. Durkesh at Klinik Senyum has been completed. Appointment date: 08 Sep 2026 at 11:00 AM Your health record is now available.', 1, '2026-09-07 00:23:49'),
(60, 1, 167, 'approved', 'Appointment Approved', 'Your appointment with Dr. lisa on 10 Sep 2026 at 11:00 AM has been approved.', 0, '2026-09-10 06:38:38'),
(61, 1, 165, 'rejected', 'Appointment Rejected', 'Your appointment with Dr. Durkesh on 10 Sep 2026 at 3:00 PM was rejected. Reason: test', 0, '2026-09-10 06:51:35'),
(62, 2, 168, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 10 Sep 2026 at 11:00 AM has been approved.', 0, '2026-09-10 07:00:21'),
(63, 1, 169, 'approved', 'Appointment Approved', 'Your appointment with Dr. Durkesh on 18 Sep 2026 at 3:00 PM has been approved.', 0, '2026-09-10 07:12:06');

-- --------------------------------------------------------

--
-- Table structure for table `patients`
--

CREATE TABLE `patients` (
  `id` int(11) NOT NULL,
  `full_name` varchar(120) NOT NULL,
  `ic_number` varchar(20) DEFAULT NULL,
  `email` varchar(120) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `password_hash` varchar(255) NOT NULL,
  `is_active` tinyint(1) DEFAULT 1,
  `created_at` datetime DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL,
  `age` int(11) DEFAULT NULL,
  `address` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `patients`
--

INSERT INTO `patients` (`id`, `full_name`, `ic_number`, `email`, `phone`, `password_hash`, `is_active`, `created_at`, `last_login`, `age`, `address`) VALUES
(1, 'Haziq Bin Johar', '030613050105', 'haziq8haziq@gmail.com', '+60139263458', '$2y$10$dO8lBm6sZ/W9S1TjYnzz9uRLOTZqnIPQKv5d8P8ZHPfQay0Skd0ri', 1, '2026-05-03 09:49:42', '2026-09-18 10:39:50', 22, '3/9 TTJ,Seremban,N9'),
(2, 'Neymar Junior', '060104080407', 'neymar@gmail.com', '+60139263458', '$2y$10$6h0lvZ5doSsg71IOt9UN/.iweDxfh07qLlUMZuX39sg0soqk7t2CK', 1, '2026-05-11 17:22:12', '2026-09-10 15:00:30', NULL, NULL),
(3, 'rtr trtrt', '030613050105', 'haziq5haziq@gmail.com', '+60139263458', '$2y$10$d742EtdeuIzWLvX2Nrdi3.znVm6gA7bcIlnM/0EnOMfIk.4bcMFXq', 1, '2026-05-16 20:20:49', '2026-05-16 20:21:17', NULL, NULL),
(4, 'Riyad Mahrez', '0605010408081', 'riyadmahrez@gmail.com', '010401040104', '$2y$10$U5PhL2hfMYKy2nNOs5RCyeTMJ2lXpNcc2wVOdwYYo4AiXCvmXCuEW', 1, '2026-05-18 04:18:06', '2026-05-18 05:08:53', NULL, NULL),
(5, 'Haziq Johar', '030613050105', 'haziq8you@gmail.com', NULL, '$2y$10$tmyqYcqUuPRgy1pXkdHYne3NLE9My86zBT5VPxSgPziiBDGSMgY7W', 1, '2026-05-22 16:28:45', NULL, NULL, NULL),
(6, 'ahmad kasim kasim elias', '33333333333333333', 'kasimelias@gmail.com', '+60139263458', '$2y$10$9qpW6tWbwSrAbQrEnAwPdeBc.sP3XqP9fz711JB2pGxt1NlGzu56G', 1, '2026-08-15 08:37:15', '2026-08-15 08:37:29', NULL, NULL),
(7, 'Haziq Bin Johar', 'rgerge', 'haziq@gmail.com', '+60139263458', '$2y$10$1P6eZXTYNDYjPHvOqP2Krubw09O6utgGOGxK.cNfvyPIigO0ErKqm', 1, '2026-08-16 11:58:21', NULL, NULL, NULL);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `clinic_id` (`clinic_id`),
  ADD KEY `doctor_id` (`doctor_id`);

--
-- Indexes for table `appointment_services`
--
ALTER TABLE `appointment_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_appointment_service` (`appointment_id`,`clinic_service_id`),
  ADD KEY `fk_appointment_services_service` (`clinic_service_id`);

--
-- Indexes for table `clinics`
--
ALTER TABLE `clinics`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `idx_clinics_state` (`state`);

--
-- Indexes for table `clinic_images`
--
ALTER TABLE `clinic_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_clinic_images_clinic` (`clinic_id`,`sort_order`);

--
-- Indexes for table `clinic_notifications`
--
ALTER TABLE `clinic_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_clinic_notifications_clinic` (`clinic_id`),
  ADD KEY `idx_clinic_notifications_appointment` (`appointment_id`),
  ADD KEY `idx_clinic_notifications_read` (`clinic_id`,`is_read`);

--
-- Indexes for table `clinic_reviews`
--
ALTER TABLE `clinic_reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_clinic_reviews_clinic` (`clinic_id`),
  ADD KEY `idx_clinic_reviews_patient` (`patient_id`);

--
-- Indexes for table `clinic_services`
--
ALTER TABLE `clinic_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_clinic_service` (`clinic_id`,`service_name`);

--
-- Indexes for table `clinic_service_prices`
--
ALTER TABLE `clinic_service_prices`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_csp_service` (`clinic_service_id`,`sort_order`);

--
-- Indexes for table `doctors`
--
ALTER TABLE `doctors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `clinic_id` (`clinic_id`);

--
-- Indexes for table `doctor_leaves`
--
ALTER TABLE `doctor_leaves`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `doctor_notifications`
--
ALTER TABLE `doctor_notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_doctor_notifications_doctor` (`doctor_id`),
  ADD KEY `idx_doctor_notifications_appointment` (`appointment_id`),
  ADD KEY `idx_doctor_notifications_read` (`doctor_id`,`is_read`);

--
-- Indexes for table `doctor_schedules`
--
ALTER TABLE `doctor_schedules`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_schedule_doctor` (`doctor_id`),
  ADD KEY `fk_schedule_clinic` (`clinic_id`);

--
-- Indexes for table `doctor_services`
--
ALTER TABLE `doctor_services`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_doctor_service` (`doctor_id`,`service`),
  ADD KEY `fk_doctor_services_clinic_service` (`clinic_service_id`);

--
-- Indexes for table `favorite_clinics`
--
ALTER TABLE `favorite_clinics`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `clinic_id` (`clinic_id`);

--
-- Indexes for table `health_records`
--
ALTER TABLE `health_records`
  ADD PRIMARY KEY (`id`),
  ADD KEY `patient_id` (`patient_id`),
  ADD KEY `clinic_id` (`clinic_id`),
  ADD KEY `appointment_id` (`appointment_id`);

--
-- Indexes for table `login_logs`
--
ALTER TABLE `login_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_notifications_patient` (`patient_id`),
  ADD KEY `fk_notifications_appointment` (`appointment_id`);

--
-- Indexes for table `patients`
--
ALTER TABLE `patients`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=170;

--
-- AUTO_INCREMENT for table `appointment_services`
--
ALTER TABLE `appointment_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=199;

--
-- AUTO_INCREMENT for table `clinics`
--
ALTER TABLE `clinics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `clinic_images`
--
ALTER TABLE `clinic_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=43;

--
-- AUTO_INCREMENT for table `clinic_notifications`
--
ALTER TABLE `clinic_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=39;

--
-- AUTO_INCREMENT for table `clinic_reviews`
--
ALTER TABLE `clinic_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `clinic_services`
--
ALTER TABLE `clinic_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=368;

--
-- AUTO_INCREMENT for table `clinic_service_prices`
--
ALTER TABLE `clinic_service_prices`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=236;

--
-- AUTO_INCREMENT for table `doctors`
--
ALTER TABLE `doctors`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `doctor_leaves`
--
ALTER TABLE `doctor_leaves`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `doctor_notifications`
--
ALTER TABLE `doctor_notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=25;

--
-- AUTO_INCREMENT for table `doctor_schedules`
--
ALTER TABLE `doctor_schedules`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `doctor_services`
--
ALTER TABLE `doctor_services`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=84;

--
-- AUTO_INCREMENT for table `favorite_clinics`
--
ALTER TABLE `favorite_clinics`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=113;

--
-- AUTO_INCREMENT for table `health_records`
--
ALTER TABLE `health_records`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `login_logs`
--
ALTER TABLE `login_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `patients`
--
ALTER TABLE `patients`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`),
  ADD CONSTRAINT `appointments_ibfk_2` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`),
  ADD CONSTRAINT `appointments_ibfk_3` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`);

--
-- Constraints for table `appointment_services`
--
ALTER TABLE `appointment_services`
  ADD CONSTRAINT `fk_appointment_services_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_appointment_services_service` FOREIGN KEY (`clinic_service_id`) REFERENCES `clinic_services` (`id`);

--
-- Constraints for table `clinic_images`
--
ALTER TABLE `clinic_images`
  ADD CONSTRAINT `fk_clinic_images_clinic` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `clinic_notifications`
--
ALTER TABLE `clinic_notifications`
  ADD CONSTRAINT `fk_clinic_notifications_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_clinic_notifications_clinic` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `clinic_reviews`
--
ALTER TABLE `clinic_reviews`
  ADD CONSTRAINT `fk_clinic_reviews_clinic` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_clinic_reviews_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_clinic` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_reviews_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `clinic_services`
--
ALTER TABLE `clinic_services`
  ADD CONSTRAINT `fk_clinic_services_clinic` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `clinic_service_prices`
--
ALTER TABLE `clinic_service_prices`
  ADD CONSTRAINT `fk_csp_service` FOREIGN KEY (`clinic_service_id`) REFERENCES `clinic_services` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctors`
--
ALTER TABLE `doctors`
  ADD CONSTRAINT `doctors_ibfk_1` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_notifications`
--
ALTER TABLE `doctor_notifications`
  ADD CONSTRAINT `fk_doctor_notifications_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_doctor_notifications_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_schedules`
--
ALTER TABLE `doctor_schedules`
  ADD CONSTRAINT `fk_schedule_clinic` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_schedule_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `doctor_services`
--
ALTER TABLE `doctor_services`
  ADD CONSTRAINT `fk_doctor_services_clinic_service` FOREIGN KEY (`clinic_service_id`) REFERENCES `clinic_services` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_doctor_services_doctor` FOREIGN KEY (`doctor_id`) REFERENCES `doctors` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `favorite_clinics`
--
ALTER TABLE `favorite_clinics`
  ADD CONSTRAINT `favorite_clinics_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `favorite_clinics_ibfk_2` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `health_records`
--
ALTER TABLE `health_records`
  ADD CONSTRAINT `health_records_ibfk_1` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `health_records_ibfk_2` FOREIGN KEY (`clinic_id`) REFERENCES `clinics` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `health_records_ibfk_3` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_appointment` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_notifications_patient` FOREIGN KEY (`patient_id`) REFERENCES `patients` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
