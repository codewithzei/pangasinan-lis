-- phpMyAdmin SQL Dump
-- version 5.2.2
-- https://www.phpmyadmin.net/
--
-- Host: localhost:3306
-- Generation Time: Dec 03, 2026 at 01:41 AM
-- Server version: 8.4.3
-- PHP Version: 8.3.16

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `pangasinan-lis`
--

-- --------------------------------------------------------

--
-- Table structure for table `administrative_cases`
--

CREATE TABLE `administrative_cases` (
  `case_id` int NOT NULL,
  `document_id` int NOT NULL,
  `docket_number` varchar(100) NOT NULL,
  `date_assigned` date NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `agendas`
--

CREATE TABLE `agendas` (
  `agenda_id` int NOT NULL,
  `document_id` int NOT NULL,
  `committee_id` int NOT NULL,
  `agenda_number` varchar(100) NOT NULL,
  `agenda_type` varchar(100) NOT NULL,
  `chairperson` varchar(150) NOT NULL,
  `agenda_date` date NOT NULL,
  `agenda_time` time NOT NULL,
  `venue` varchar(255) DEFAULT NULL,
  `notes` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `status` int DEFAULT NULL,
  `cycle` int NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `agendas`
--

INSERT INTO `agendas` (`agenda_id`, `document_id`, `committee_id`, `agenda_number`, `agenda_type`, `chairperson`, `agenda_date`, `agenda_time`, `venue`, `notes`, `created_at`, `status`, `cycle`) VALUES
(1, 1, 1, 'AG-2026-0001', 'Regular Session', 'Zyron Manangan', '2026-06-02', '00:18:00', 'Room 107', NULL, '2026-06-01 16:18:59', 2, 1),
(2, 1, 1, 'AG-2026-0002', 'Regular Session', 'Zyron Manangan', '2026-06-02', '00:26:00', 'Room 106', 'Attend the heaaring.', '2026-06-01 16:26:43', 2, 2),
(3, 7, 1, 'fsf', 'sffsdsd', 'fsdfsdfsd', '2026-09-04', '15:46:00', 'fsssfsd', 'sdfsdsd', '2026-09-04 07:46:26', 2, 1);

-- --------------------------------------------------------

--
-- Table structure for table `archived_attachments`
--

CREATE TABLE `archived_attachments` (
  `id` int NOT NULL,
  `archived_id` int NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_authors`
--

CREATE TABLE `archived_authors` (
  `id` int NOT NULL,
  `archive_id` int NOT NULL,
  `author_id` int NOT NULL,
  `is_co_author` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_committees`
--

CREATE TABLE `archived_committees` (
  `id` int NOT NULL,
  `archived_id` int NOT NULL,
  `committee_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `archived_documents`
--

CREATE TABLE `archived_documents` (
  `archived_id` int NOT NULL,
  `approved_no` varchar(100) NOT NULL,
  `date_approved` date NOT NULL,
  `subject_matter` varchar(255) NOT NULL,
  `document_type` varchar(100) NOT NULL,
  `description` text,
  `tags` text,
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `log_id` int NOT NULL,
  `user_id` int DEFAULT NULL,
  `log_type` varchar(20) DEFAULT NULL,
  `module` varchar(50) DEFAULT NULL,
  `action` varchar(50) DEFAULT NULL,
  `record_id` int DEFAULT NULL,
  `details` text,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `audit_logs`
--

INSERT INTO `audit_logs` (`log_id`, `user_id`, `log_type`, `module`, `action`, `record_id`, `details`, `ip_address`, `created_at`) VALUES
(1, 1, 'DATA_CHANGE', 'USER_MGMT', 'CREATE', 6, 'Created new user: plenary (Archie Sarmiento)', '::1', '2026-06-01 15:52:21'),
(2, 1, 'ROUTING', 'DCMT_RTNG', 'DRAFT', NULL, 'Saved document as draft.', '127.0.0.1', '2026-06-01 15:56:07'),
(3, 1, 'ROUTING', 'DCMT_RTNG', 'DRAFT', NULL, 'Saved document as draft.', '127.0.0.1', '2026-06-01 15:56:18'),
(4, 1, 'ROUTING', 'DCMT_RTNG', 'DRAFT', NULL, 'Saved document as draft.', '127.0.0.1', '2026-06-01 15:56:41'),
(5, 2, 'ROUTING', 'DCMT_RTNG', 'DRAFT', NULL, 'Saved document as draft.', '::1', '2026-06-01 15:57:24'),
(6, 2, 'ROUTING', 'DCMT_RTNG', 'CREATE', NULL, 'Routed existing draft document. Tracking No: 2026-00001', '::1', '2026-06-01 15:58:16'),
(7, 4, 'SUCCESS', 'DCMT_SPSEC_INBOX', 'RECEIVE', NULL, 'Received document (2026-00001) as SP Secretary.', '::1', '2026-06-01 15:58:48'),
(8, 4, 'SUCCESS', 'DCMT_PROC', 'ROUTE', NULL, 'Routed document (2026-00001)', '::1', '2026-06-01 16:00:39'),
(9, 6, 'SUCCESS', 'DCMT_PLENARY_INBOX', 'RECEIVE', NULL, 'Received document (2026-00001) as Plenary.', '::1', '2026-06-01 16:00:59'),
(10, 6, 'PROCESS', 'DCMT_PLENARY', 'INSERT', 1, 'Processed document (2026-00001). Proposed: PO-2026-0001. Committees assigned: 1. Authors: 16, Co-authors: 0.', '::1', '2026-06-01 16:01:29'),
(11, 6, 'UPDATE', 'PLENARY_WORKFLOW', 'REFER_COMMITTEE', 1, 'Document referred to committee. Tracking: 2026-00001. Committees: 1. Status changed to: Referred', '::1', '2026-06-01 16:17:49'),
(12, 5, 'SUCCESS', 'DCMT_COMMITTEE_INBOX', 'RECEIVE', NULL, 'Received document (2026-00001) as Committee.', '::1', '2026-06-01 16:18:03'),
(13, 5, 'SUCCESS', 'DCMT_ENDORSE', 'ENDORSE', NULL, 'Endorsed Document ID: 1 to 1 office(s).', '::1', '2026-06-01 16:18:10'),
(14, 5, 'SUCCESS', 'DCMT_OPINION', 'UPLOAD', NULL, 'Uploaded Favorable opinion for Endorsement ID: 1', '::1', '2026-06-01 16:18:20'),
(15, 5, 'SUCCESS', 'DCMT_STATUS', 'UPDATE', NULL, 'Document ID 1 set to For Calendar (all opinions favorable).', '::1', '2026-06-01 16:18:20'),
(16, 5, 'SUCCESS', 'DCMT_AGENDA', 'CREATE', NULL, 'Agenda created for Document ID 1.', '::1', '2026-06-01 16:18:59'),
(17, 5, 'SUCCESS', 'DCMT_HEARING', 'UPDATE', NULL, 'Hearing outcome for Document ID 1: Approved. Remarks: None', '::1', '2026-06-01 16:19:06'),
(18, 5, 'SUCCESS', 'DCMT_REPORT', 'RETURN_TO_PLENARY', NULL, 'Document ID 1 returned to Plenary via report ID 1.', '::1', '2026-06-01 16:24:48'),
(19, 6, 'PROCESS', 'DCMT_PLENARY_REPORT', 'SAVE_REPORT', 1, 'Document saved to Under Committee Report.', '::1', '2026-06-01 16:25:16'),
(20, 6, 'PROCESS', 'DCMT_COMMITTEE_REPORT', 'UPDATE', 1, 'Processed committee report document (2026-00001). Committees assigned: 1. Authors: 16, Co-authors: 0. Target First Reading: 2026-06-02. Status: Under Processing.', '::1', '2026-06-01 16:25:26'),
(21, 6, 'UPDATE', 'PLENARY_WORKFLOW', 'REFER_COMMITTEE', 1, 'Document referred to committee. Tracking: 2026-00001. Committees: 1. Status changed to: Referred', '::1', '2026-06-01 16:25:32'),
(22, 5, 'SUCCESS', 'DCMT_COMMITTEE_INBOX', 'RECEIVE', NULL, 'Received document (2026-00001) as Committee.', '::1', '2026-06-01 16:25:53'),
(23, 5, 'SUCCESS', 'DCMT_ENDORSE', 'ENDORSE', NULL, 'Endorsed Document ID: 1 to 1 office(s).', '::1', '2026-06-01 16:25:59'),
(24, 5, 'SUCCESS', 'DCMT_OPINION', 'UPLOAD', NULL, 'Uploaded Favorable opinion for Endorsement ID: 2', '::1', '2026-06-01 16:26:07'),
(25, 5, 'SUCCESS', 'DCMT_STATUS', 'UPDATE', NULL, 'Document ID 1 set to For Calendar (all opinions favorable).', '::1', '2026-06-01 16:26:07'),
(26, 5, 'SUCCESS', 'DCMT_AGENDA', 'CREATE', NULL, 'Agenda created for Document ID 1.', '::1', '2026-06-01 16:26:43'),
(27, 5, 'SUCCESS', 'DCMT_HEARING', 'UPDATE', NULL, 'Hearing outcome for Document ID 1: Approved. Remarks: None', '::1', '2026-06-01 16:26:53'),
(28, 5, 'SUCCESS', 'DCMT_REPORT', 'RETURN_TO_PLENARY', NULL, 'Document ID 1 returned to Plenary via report ID 2.', '::1', '2026-06-01 16:27:48'),
(29, 6, 'PROCESS', 'DCMT_PLENARY_REPORT', 'SAVE_REPORT', 1, 'Document saved to Under Committee Report.', '::1', '2026-06-01 16:28:09'),
(30, 6, 'PROCESS', 'DCMT_COMMITTEE_REPORT', 'UPDATE', 1, 'Processed committee report document (2026-00001). Committees assigned: 1. Authors: 16, Co-authors: 0. Target First Reading: 2026-06-02. Status: Under Processing.', '::1', '2026-06-01 16:28:16'),
(31, 1, 'DATA_CHANGE', 'DOC_STATUS_MGMT', 'CREATE', NULL, 'Created document status: For Second Reading', '::1', '2026-06-01 16:28:45'),
(32, 6, 'UPDATE', 'PLENARY_WORKFLOW', 'SUSPEND_RULES', 1, 'Suspend rules action taken. Document advanced to Second Reading. Tracking: 2026-00001. Status updated to: For Second Reading', '::1', '2026-06-01 16:28:58'),
(33, 6, 'UPDATE', 'PLENARY_WORKFLOW', 'APPROVE_SECOND_READING', 1, 'Document approved on Second Reading. Tracking: 2026-00001. Approved Number: APO-2026-00001. Date Finalized: 2026-06-02. Authors: 16, Co-Authors: 0. Status updated to: Approved', '::1', '2026-06-01 16:29:45'),
(34, 2, 'ROUTING', 'DCMT_RTNG', 'CREATE', NULL, 'Created new document. Tracking No: 2026-00005', '::1', '2026-06-05 06:13:45'),
(35, 6, 'SUCCESS', 'DCMT_PLENARY_INBOX', 'RECEIVE', NULL, 'Received document (2026-00005) as Plenary.', '::1', '2026-06-05 06:14:06'),
(36, 6, 'PROCESS', 'PETITION_MGMT', 'CREATE_CASE', 5, 'Created case from petition (2026-00005). Case: PETITION KO KAY KAGAWAD DOMDOM', '::1', '2026-06-05 12:13:37'),
(37, 2, 'ROUTING', 'DCMT_RTNG', 'CREATE', NULL, 'Routed existing draft document. Tracking No: 2026-00002', '::1', '2026-06-05 12:54:14'),
(38, 2, 'ROUTING', 'DCMT_RTNG', 'DRAFT', NULL, 'Saved document as draft.', '::1', '2026-06-05 13:02:44'),
(39, 2, 'SUCCESS', 'DCMT_PROC', 'ARCHIVE', NULL, 'Archived document ID: 6', '::1', '2026-06-05 15:43:30'),
(40, 1, 'DATA_CHANGE', 'DOC_STATUS_MGMT', 'CREATE', NULL, 'Created document status: Drafts', '::1', '2026-06-05 15:45:47'),
(41, 2, 'SUCCESS', 'DCMT_PROC', 'RESTORE', NULL, 'Restored document ID: 6 from archive to drafts', '::1', '2026-06-05 15:46:30'),
(42, 2, 'ROUTING', 'DCMT_RTNG', 'CREATE', NULL, 'Created new document. Tracking No: 2026-00006', '::1', '2026-09-02 13:03:42'),
(43, 4, 'SUCCESS', 'DCMT_SPSEC_INBOX', 'RECEIVE', NULL, 'Received document (2026-00006) as SP Secretary.', '::1', '2026-09-02 13:03:56'),
(44, 4, 'SUCCESS', 'DCMT_PROC', 'ROUTE', NULL, 'Routed document (2026-00006)', '::1', '2026-09-02 13:04:56'),
(45, 6, 'SUCCESS', 'DCMT_PLENARY_INBOX', 'RECEIVE', NULL, 'Received document (2026-00006) as Plenary.', '::1', '2026-09-02 13:05:11'),
(46, 6, 'PROCESS', 'DCMT_PLENARY', 'INSERT', 7, 'Processed document (2026-00006). Proposed: sad. Committees assigned: 1. Authors: 1, Co-authors: 1.', '::1', '2026-09-02 13:59:19'),
(47, 6, 'UPDATE', 'PLENARY_WORKFLOW', 'REFER_COMMITTEE', 7, 'Document referred to committee. Tracking: 2026-00006. Committees: 1, 2. Status changed to: Referred', '::1', '2026-09-04 06:51:06'),
(48, 5, 'SUCCESS', 'DCMT_COMMITTEE_INBOX', 'RECEIVE', NULL, 'Received document (2026-00006) as Committee.', '::1', '2026-09-04 07:32:20'),
(49, 5, 'SUCCESS', 'DCMT_ENDORSE', 'ENDORSE', NULL, 'Endorsed Document ID: 7 to 2 office(s).', '::1', '2026-09-04 07:35:17'),
(50, 5, 'SUCCESS', 'DCMT_OPINION', 'UPLOAD', NULL, 'Uploaded Unfavorable opinion for Endorsement ID: 3', '::1', '2026-09-04 07:37:44'),
(51, 5, 'SUCCESS', 'DCMT_COMPLIANCE', 'UPLOAD', NULL, 'Uploaded compliance for Endorsement ID: 3.', '::1', '2026-09-04 07:39:45'),
(52, 5, 'SUCCESS', 'DCMT_OPINION', 'UPLOAD', NULL, 'Uploaded Unfavorable opinion for Endorsement ID: 5', '::1', '2026-09-04 07:39:55'),
(53, 5, 'SUCCESS', 'DCMT_OPINION', 'UPLOAD', NULL, 'Uploaded Favorable opinion for Endorsement ID: 4', '::1', '2026-09-04 07:40:03'),
(54, 5, 'SUCCESS', 'DCMT_COMPLIANCE', 'UPLOAD', NULL, 'Uploaded compliance for Endorsement ID: 5.', '::1', '2026-09-04 07:40:11'),
(55, 5, 'SUCCESS', 'DCMT_RESOLVE', 'UPDATE', NULL, 'Resolve proceed: Document ID 7 → For Calendar.', '::1', '2026-09-04 07:42:50'),
(56, 5, 'SUCCESS', 'DCMT_AGENDA', 'CREATE', NULL, 'Agenda created for Document ID 7.', '::1', '2026-09-04 07:46:26'),
(57, 5, 'SUCCESS', 'DCMT_HEARING', 'UPDATE', NULL, 'Hearing outcome for Document ID 7: Approved. Remarks: None', '::1', '2026-09-04 07:48:00'),
(58, 2, 'ROUTING', 'DCMT_RTNG', 'CREATE', NULL, 'Created new document. Tracking No: 2026-00007', '::1', '2026-10-15 12:14:26'),
(59, 6, 'SUCCESS', 'DCMT_PLENARY_INBOX', 'RECEIVE', NULL, 'Received document (2026-00007) as Plenary.', '::1', '2026-10-15 12:14:43'),
(60, 6, 'PROCESS', 'DCMT_PLENARY', 'INSERT', 8, 'Processed document (2026-00007). Proposed: hghghg. Committees assigned: 3. Authors: 1, Co-authors: 1.', '::1', '2026-10-15 12:17:49'),
(61, 6, 'UPDATE', 'PLENARY_WORKFLOW', 'SUSPEND_RULES', 8, 'Suspend rules action taken. Document advanced to Second Reading. Tracking: 2026-00007. Status updated to: For Second Reading', '::1', '2026-10-15 12:21:00'),
(62, 6, 'UPDATE', 'PLENARY_WORKFLOW', 'APPROVE_SECOND_READING', 8, 'Document approved on Second Reading. Tracking: 2026-00007. Approved Number: bjkcvbnm,. Date Finalized: 2026-10-15. Authors: 1, Co-Authors: 1. Status updated to: Approved', '::1', '2026-10-15 12:23:55'),
(63, 2, 'ROUTING', 'DCMT_RTNG', 'CREATE', NULL, 'Created new document. Tracking No: 2026-00008', '::1', '2026-10-18 10:50:12'),
(64, 6, 'SUCCESS', 'DCMT_PLENARY_INBOX', 'RECEIVE', NULL, 'Received document (2026-00008) as Plenary.', '::1', '2026-10-18 10:50:34');

-- --------------------------------------------------------

--
-- Table structure for table `authors`
--

CREATE TABLE `authors` (
  `author_id` int NOT NULL,
  `first_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `middle_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `last_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `suffix` varchar(20) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `position_id` int DEFAULT NULL,
  `district_id` int DEFAULT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `authors`
--

INSERT INTO `authors` (`author_id`, `first_name`, `middle_name`, `last_name`, `suffix`, `position_id`, `district_id`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Apolonia', NULL, 'Bacay', NULL, 1, 1, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(2, 'Noel', NULL, 'Bince', NULL, 1, 6, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(3, 'Philip Theodore', NULL, 'Cruz', NULL, 1, 2, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(4, 'Marinor', NULL, 'De Guzman', NULL, 1, 4, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(5, 'Jerome Vic', NULL, 'Espino', NULL, 1, 1, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(6, 'Napoleon', NULL, 'Fontelera', 'Jr.', 1, 1, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(7, 'Mark Ronald', NULL, 'Lambino', NULL, 2, 4, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(8, 'Haidee', NULL, 'Pacheco', NULL, 1, 2, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(9, 'Rosary Gracia', NULL, 'Perez-Tababa', NULL, 1, 5, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(10, 'Salvador', NULL, 'Perez', NULL, 1, 6, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(11, 'Jerry Agerico', NULL, 'Rosario', NULL, 1, 4, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(12, 'Nichol Jan Louie', NULL, 'Sison', NULL, 1, 5, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(13, 'Carlyon', NULL, 'Sison', NULL, 1, 1, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(14, 'Vici', NULL, 'Ventanilla', NULL, 1, 3, 'active', 0, '2026-05-13 16:03:01', '2026-05-13 16:03:01', NULL, NULL),
(15, 'Sheila Marie', NULL, 'Baniqued', NULL, 1, 3, 'active', 0, '2026-05-13 16:03:01', '2026-05-16 11:47:25', NULL, NULL),
(16, 'Jeanne Jinky', '', 'Zaplan', NULL, 1, 1, 'active', 0, '2026-05-13 16:03:01', '2026-05-16 11:36:05', NULL, NULL),
(17, 'Archie', 'Pere', 'Sarmiento', NULL, 1, 1, 'active', 1, '2026-05-16 11:34:21', '2026-05-16 11:42:21', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `author_positions`
--

CREATE TABLE `author_positions` (
  `position_id` int NOT NULL,
  `position_name` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `author_positions`
--

INSERT INTO `author_positions` (`position_id`, `position_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Board Member', 'active', 0, '2025-05-03 02:08:17', '2025-05-03 02:08:17', NULL, NULL),
(2, 'Vice Governor', 'active', 0, '2025-05-03 02:24:41', '2025-05-03 02:24:41', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `committees`
--

CREATE TABLE `committees` (
  `committee_id` int NOT NULL,
  `committee_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `committees`
--

INSERT INTO `committees` (`committee_id`, `committee_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'COMMITTEE ON AGRICULTURE', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(2, 'COMMITTEE ON APPROPRIATIONS', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(3, 'COMMITTEE ON BARANGAY AND RURAL DEVELOPMENT, PUBLIC ORDER AND SAFETY', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(4, 'COMMITTEE ON CHILDREN, WOMEN, SENIOR CITIZENS, FAMILY AFFAIRS AND SOCIAL WELFARE', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(5, 'COMMITTEE ON COOPERATIVE, MICRO, SMALL AND MEDIUM BUSINESS AND ENTREPRENEURSHIP DEVELOPMENT', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(6, 'COMMITTEE ON ECONOMIC AFFAIRS AND WAYS AND MEANS', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(7, 'COMMITTEE ON EDUCATION, ARTS AND CULTURE', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(8, 'COMMITTEE ON ENVIRONMENT, NATURAL RESOURCES AND ENERGY', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(9, 'COMMITTEE ON GOOD GOVERNMENT AND ACCOUNTABILITY OF PUBLIC OFFICERS, JUSTICE AND HUMAN RIGHTS', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(10, 'COMMITTEE ON HEALTH', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(11, 'COMMITTEE ON HOUSING, LAND UTILIZATION AND AGRARIAN REFORM', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(12, 'COMMITTEE ON HUMAN RESOURCES AND DEVELOPMENT, LABOR AND EMPLOYMENT CONCERNS', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(13, 'COMMITTEE ON INFORMATION AND COMMUNICATION TECHNOLOGY AND GAMES AND AMUSEMENT', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(14, 'COMMITTEE ON INFRASTRUCTURE, PUBLIC SERVICES AND UTILITIES', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(15, 'COMMITTEE ON INTER-LOCAL GOVERNMENT AND PEOPLE’S AND NON-GOVERNMENTAL ORGANIZATIONS RELATIONS', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(16, 'COMMITTEE ON LAWS AND ORDINANCES', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(17, 'COMMITTEE ON RULES, PRIVILEGES AND ETHICS', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(18, 'COMMITTEE ON TOURISM, FOREIGN AFFAIRS AND MIGRANT WORKERS CONCERNS', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL),
(19, 'COMMITTEE ON YOUTH AND SPORTS', 'active', 0, '2026-05-10 21:52:09', '2026-05-10 21:52:09', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `committee_reports`
--

CREATE TABLE `committee_reports` (
  `committee_report_id` int NOT NULL,
  `report_title` varchar(255) NOT NULL,
  `report_type_id` int NOT NULL,
  `committee_report_number` varchar(100) NOT NULL,
  `joint_committee_report_number` varchar(100) DEFAULT NULL,
  `date_of_approval` date NOT NULL,
  `summary_of_findings` text NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `committee_reports`
--

INSERT INTO `committee_reports` (`committee_report_id`, `report_title`, `report_type_id`, `committee_report_number`, `joint_committee_report_number`, `date_of_approval`, `summary_of_findings`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Committee Report for Proposing an Ordinance Establishing a Digital Records Management System for Local Government Offices', 1, 'CR-2026-0001', NULL, '2026-06-01', 'SUMMARY OF FINDINGS\r\n\r\nThe Committee on Information and Communications Technology conducted a review of the proposed ordinance entitled \"An Ordinance Establishing a Digital Records Management System for Local Government Offices.\"\r\n\r\nThe Committee found that the current records management process relies heavily on physical documents, resulting in challenges related to document retrieval, storage limitations, duplication of records, and delays in inter-office transactions. The Committee further noted that the absence of a centralized digital repository increases the risk of document loss, misplacement, and inefficient record tracking.\r\n\r\nDuring the evaluation, the Committee determined that implementing a Digital Records Management System would improve operational efficiency, enhance document security, facilitate faster access to public records, and support transparency in government operations. The proposed system is also aligned with the government\'s digital transformation initiatives and modernization objectives.\r\n\r\nBased on the findings, the Committee concludes that the proposed measure is necessary and beneficial to the effective management of government records and recommends its approval, subject to compliance with applicable data privacy, cybersecurity, and records retention policies.', '2026-06-02 00:19:49', '2026-06-02 00:19:49', 5, NULL),
(2, '2nd Committee Report for Proposing an Ordinance Establishing a Digital Records Management System for Local Government Offices', 1, 'CR-2026-0002', NULL, '2026-06-01', 'SUMMARY OF FINDINGS\r\n\r\nThe Committee on Information and Communications Technology conducted a review of the proposed ordinance entitled \"An Ordinance Establishing a Digital Records Management System for Local Government Offices.\"\r\n\r\nThe Committee found that the current records management process relies heavily on physical documents, resulting in challenges related to document retrieval, storage limitations, duplication of records, and delays in inter-office transactions. The Committee further noted that the absence of a centralized digital repository increases the risk of document loss, misplacement, and inefficient record tracking.\r\n\r\nDuring the evaluation, the Committee determined that implementing a Digital Records Management System would improve operational efficiency, enhance document security, facilitate faster access to public records, and support transparency in government operations. The proposed system is also aligned with the government\'s digital transformation initiatives and modernization objectives.\r\n\r\nBased on the findings, the Committee concludes that the proposed measure is necessary and beneficial to the effective management of government records and recommends its approval, subject to compliance with applicable data privacy, cybersecurity, and records retention policies.', '2026-06-02 00:27:43', '2026-06-02 00:27:43', 5, NULL),
(3, 'asdsadasa', 1, 'dsaassad', NULL, '2026-09-04', 'adsdadad', '2026-09-04 15:53:24', '2026-09-04 15:53:24', 5, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `committee_report_committees`
--

CREATE TABLE `committee_report_committees` (
  `committee_report_id` int NOT NULL,
  `committee_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `committee_report_committees`
--

INSERT INTO `committee_report_committees` (`committee_report_id`, `committee_id`) VALUES
(1, 1),
(2, 1),
(3, 2);

-- --------------------------------------------------------

--
-- Table structure for table `committee_report_documents`
--

CREATE TABLE `committee_report_documents` (
  `committee_report_id` int NOT NULL,
  `document_id` int NOT NULL,
  `cycle` int NOT NULL DEFAULT '1'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `committee_report_documents`
--

INSERT INTO `committee_report_documents` (`committee_report_id`, `document_id`, `cycle`) VALUES
(1, 1, 1),
(2, 1, 2),
(3, 7, 1);

-- --------------------------------------------------------

--
-- Table structure for table `communication_categories`
--

CREATE TABLE `communication_categories` (
  `communication_category_id` int NOT NULL,
  `communication_category_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `communication_categories`
--

INSERT INTO `communication_categories` (`communication_category_id`, `communication_category_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'MIS', 'active', 0, '2026-04-03 18:26:15', '2026-04-20 22:14:38', NULL, 2),
(2, 'Personnel Services', 'active', 0, '2026-04-20 21:14:55', '2026-04-28 22:50:28', 2, 2),
(3, 'Posting', 'active', 0, '2026-04-23 21:04:22', '2026-04-28 22:50:38', 2, 2),
(4, 'Records Services', 'active', 0, '2026-04-28 22:50:49', '2026-04-28 22:50:49', 2, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `districts`
--

CREATE TABLE `districts` (
  `district_id` int NOT NULL,
  `district_name` varchar(150) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `status` enum('active','inactive') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `districts`
--

INSERT INTO `districts` (`district_id`, `district_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, '1st District', 'active', 0, '2025-05-03 00:14:37', '2025-05-03 00:14:37', NULL, NULL),
(2, '2nd District', 'active', 0, '2025-05-03 00:21:53', '2025-05-03 00:21:53', NULL, NULL),
(3, '3rd District', 'active', 0, '2025-05-03 00:35:09', '2025-05-03 00:35:09', NULL, NULL),
(4, '4th District', 'active', 0, '2025-05-03 01:02:44', '2025-05-03 01:02:44', NULL, NULL),
(5, '5th District', 'active', 0, '2025-05-03 01:18:22', '2025-05-03 01:18:22', NULL, NULL),
(6, '6th District', 'active', 0, '2025-05-03 01:47:05', '2025-05-03 01:47:05', NULL, NULL),
(7, '7th Districtt', 'active', 0, '2026-05-24 07:46:53', '2026-05-24 07:47:52', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `documents`
--

CREATE TABLE `documents` (
  `document_id` int NOT NULL,
  `tracking_number` varchar(20) DEFAULT NULL,
  `date_received` date DEFAULT NULL,
  `subject_matter` text,
  `document_type_id` int DEFAULT NULL,
  `source_type_id` int DEFAULT NULL,
  `source_name` varchar(255) DEFAULT NULL,
  `source_external_office_id` int DEFAULT NULL,
  `source_hospital_id` int DEFAULT NULL,
  `muni_city_id` int DEFAULT NULL,
  `current_routing_option_id` int DEFAULT NULL,
  `communication_category_id` int DEFAULT NULL,
  `current_owner_user_id` int DEFAULT NULL,
  `docket_number` varchar(100) DEFAULT NULL,
  `date_assigned` date DEFAULT NULL,
  `version` int DEFAULT '1',
  `cycle` int DEFAULT '1',
  `status` int NOT NULL,
  `is_finalized` tinyint(1) NOT NULL DEFAULT '0',
  `state` enum('On Going','Completed','Withdrawn','Draft','Archived') NOT NULL DEFAULT 'On Going',
  `is_draft` tinyint(1) DEFAULT '0',
  `created_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `documents`
--

INSERT INTO `documents` (`document_id`, `tracking_number`, `date_received`, `subject_matter`, `document_type_id`, `source_type_id`, `source_name`, `source_external_office_id`, `source_hospital_id`, `muni_city_id`, `current_routing_option_id`, `communication_category_id`, `current_owner_user_id`, `docket_number`, `date_assigned`, `version`, `cycle`, `status`, `is_finalized`, `state`, `is_draft`, `created_by`, `created_at`, `updated_at`) VALUES
(1, '2026-00001', '2026-06-01', 'Proposing an Ordinance Establishing a Digital Records Management System for Local Government Offices', 1, 1, 'Test Draft Source', NULL, NULL, NULL, 2, NULL, NULL, NULL, NULL, 1, 2, 15, 1, 'Completed', 0, 1, '2026-06-01 15:56:07', '2026-06-02 15:47:58'),
(2, '2026-00002', '2026-06-01', 'ersadfsadfsdfsdfsdfdfs', 1, 1, 'Test Draft Source', NULL, NULL, NULL, 1, NULL, NULL, NULL, NULL, 1, 1, 1, 0, 'On Going', 0, 1, '2026-06-01 15:56:18', '2026-06-05 14:56:24'),
(3, '2026-00003', '2026-06-01', '(No Subject)', 1, 1, 'Test Draft Source', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1, 0, 'Draft', 1, 1, '2026-06-01 15:56:41', '2026-06-01 15:56:41'),
(4, '2026-00004', '2026-06-01', '(No Subject)', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 1, 0, 'Draft', 1, 2, '2026-06-01 15:57:24', '2026-06-01 15:57:24'),
(5, '2026-00005', '2026-06-05', 'PETITION KO KAY KAGAWAD DOMDOM', 12, 5, 'ZYRON MANANGAN', NULL, NULL, 11, 2, NULL, NULL, NULL, NULL, 1, 1, 8, 0, 'On Going', 0, 2, '2026-06-05 06:13:45', '2026-06-05 12:13:37'),
(6, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, 1, 1, 17, 0, 'Draft', 1, 2, '2026-06-05 13:02:44', '2026-06-05 15:46:30'),
(7, '2026-00006', '2026-09-02', 'adsasdasdsad', 9, 4, 'adsa', NULL, NULL, NULL, 3, NULL, 5, NULL, NULL, 1, 1, 2, 0, 'On Going', 0, 2, '2026-09-02 13:03:42', '2026-09-04 07:48:00'),
(8, '2026-00007', '2026-10-15', 'adsdsdsaabcd', 8, 5, 'asdads', NULL, NULL, 13, 2, NULL, 6, NULL, NULL, 1, 1, 2, 1, 'Completed', 0, 2, '2026-10-15 12:14:26', '2026-10-15 12:23:55'),
(9, '2026-00008', '2026-10-18', 'asdasddaasdasd', 9, 5, 'dasasdasd', NULL, NULL, 14, 2, NULL, 6, NULL, NULL, 1, 1, 1, 0, 'On Going', 0, 2, '2026-10-18 10:50:12', '2026-10-18 10:50:34');

-- --------------------------------------------------------

--
-- Table structure for table `document_attachments`
--

CREATE TABLE `document_attachments` (
  `attachment_id` int NOT NULL,
  `document_id` int NOT NULL,
  `file_name` varchar(255) NOT NULL,
  `file_path` varchar(500) NOT NULL,
  `uploaded_by` int NOT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `document_attachments`
--

INSERT INTO `document_attachments` (`attachment_id`, `document_id`, `file_name`, `file_path`, `uploaded_by`, `created_at`) VALUES
(1, 1, 'Progress_Monitoring_Form_MySQL_GUI.pdf', 'assets/documents/1780329496_Progress_Monitoring_Form_MySQL_GUI.pdf', 2, '2026-06-01 15:58:16'),
(2, 1, 'Midterm Project.pdf', 'uploads/filed_documents/1780331557_Midterm_Project.pdf', 2, '2026-06-01 16:32:37');

-- --------------------------------------------------------

--
-- Table structure for table `document_endorsements`
--

CREATE TABLE `document_endorsements` (
  `endorsement_id` int NOT NULL,
  `document_id` int NOT NULL,
  `opinion_office_id` int NOT NULL,
  `endorsement_round` int DEFAULT '1',
  `cycle` int NOT NULL DEFAULT '1',
  `endorsement_remarks` text,
  `opinion_status_id` int DEFAULT '1',
  `opinion_remarks` text,
  `opinion_attachment` varchar(255) DEFAULT NULL,
  `compliance_description` text,
  `compliance_attachment` varchar(255) DEFAULT NULL,
  `is_skipped` tinyint(1) DEFAULT '0',
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `document_endorsements`
--

INSERT INTO `document_endorsements` (`endorsement_id`, `document_id`, `opinion_office_id`, `endorsement_round`, `cycle`, `endorsement_remarks`, `opinion_status_id`, `opinion_remarks`, `opinion_attachment`, `compliance_description`, `compliance_attachment`, `is_skipped`, `created_by`, `updated_by`, `created_at`, `updated_at`) VALUES
(1, 1, 6, 1, 1, NULL, 2, NULL, 'Midterm Project (17).pdf', NULL, NULL, 0, 5, 5, '2026-06-01 16:18:10', '2026-06-01 16:18:20'),
(2, 1, 6, 1, 2, NULL, 2, NULL, 'Midterm Project (18).pdf', NULL, NULL, 0, 5, 5, '2026-06-01 16:25:59', '2026-06-01 16:26:07'),
(3, 7, 6, 1, 1, NULL, 3, NULL, 'PLIS CHANGES.docx', 'jhhjjh', 'PLIS CHANGES.docx', 0, 5, 5, '2026-09-04 07:35:17', '2026-09-04 07:39:45'),
(4, 7, 15, 1, 1, NULL, 2, NULL, 'PLIS CHANGES (2).docx', NULL, NULL, 0, 5, 5, '2026-09-04 07:35:17', '2026-09-04 07:40:03'),
(5, 7, 6, 2, 1, NULL, 3, NULL, 'PLIS CHANGES (1).docx', 'Compliance requirements submitted. Attached file is ready for further evaluation.', 'PLIS CHANGES (1).docx', 1, 5, 5, '2026-09-04 07:39:45', '2026-09-04 07:42:50');

-- --------------------------------------------------------

--
-- Table structure for table `document_history`
--

CREATE TABLE `document_history` (
  `document_history_id` int NOT NULL,
  `document_id` int NOT NULL,
  `user_id` int NOT NULL,
  `action` varchar(255) NOT NULL,
  `remarks` text,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `document_history`
--

INSERT INTO `document_history` (`document_history_id`, `document_id`, `user_id`, `action`, `remarks`, `created_at`) VALUES
(1, 1, 1, 'DRAFT_CREATED', 'Document saved as draft.', '2026-06-01 15:56:07'),
(2, 2, 1, 'DRAFT_CREATED', 'Document saved as draft.', '2026-06-01 15:56:18'),
(3, 3, 1, 'DRAFT_CREATED', 'Document saved as draft.', '2026-06-01 15:56:41'),
(4, 4, 2, 'DRAFT_CREATED', 'Document saved as draft.', '2026-06-01 15:57:24'),
(5, 1, 2, 'DRAFT_ROUTED', 'Draft document officially routed with Tracking No: 2026-00001.', '2026-06-01 15:58:16'),
(6, 1, 4, 'RECEIVED', 'Document was claimed and officially received by SP Secretary.', '2026-06-01 15:58:48'),
(7, 1, 4, 'ROUTED', 'Document routed to the designated office for appropriate action.', '2026-06-01 16:00:39'),
(8, 1, 6, 'RECEIVED', 'Document was claimed and officially received by Plenary.', '2026-06-01 16:00:59'),
(9, 1, 6, 'PROCESSED', 'Document processed by Plenary', '2026-06-01 16:01:29'),
(10, 1, 6, 'ROUTED', 'Document referred to committee in First Reading.', '2026-06-01 16:17:49'),
(11, 1, 5, 'RECEIVED', 'Document was claimed and officially received by Committee.', '2026-06-01 16:18:03'),
(12, 1, 5, 'ENDORSED', 'Document endorsed to 1 office(s) for opinion.', '2026-06-01 16:18:10'),
(13, 1, 5, 'OPINION_UPLOADED', 'A Favorable opinion was uploaded.', '2026-06-01 16:18:20'),
(14, 1, 5, 'STATUS_UPDATE', 'All required opinions are favorable. Document marked For Calendar.', '2026-06-01 16:18:20'),
(15, 1, 5, 'STATUS_UPDATED', 'Document scheduled for agenda. Status updated to On Going.', '2026-06-01 16:18:59'),
(16, 1, 5, 'AGENDA_SCHEDULED', 'Agenda scheduled: AG-2026-0001 (Regular Session) on 2026-06-02 00:18 at Room 107.', '2026-06-01 16:18:59'),
(17, 1, 5, 'STATUS UPDATE', 'Hearing outcome: On Going → Approved.', '2026-06-01 16:19:06'),
(18, 1, 5, 'RETURNED_TO_PLENARY', 'Document returned to Plenary via committee report.', '2026-06-01 16:24:48'),
(19, 1, 6, 'SAVED_TO_UNDER_REPORT', 'Document saved to Under Committee Report.', '2026-06-01 16:25:16'),
(20, 1, 6, 'REPROCESSED', 'Document reprocessed from committee report', '2026-06-01 16:25:26'),
(21, 1, 6, 'ROUTED', 'Document referred to committee in First Reading.', '2026-06-01 16:25:32'),
(22, 1, 5, 'RECEIVED', 'Document was claimed and officially received by Committee.', '2026-06-01 16:25:53'),
(23, 1, 5, 'ENDORSED', 'Document endorsed to 1 office(s) for opinion.', '2026-06-01 16:25:59'),
(24, 1, 5, 'OPINION_UPLOADED', 'A Favorable opinion was uploaded.', '2026-06-01 16:26:07'),
(25, 1, 5, 'STATUS_UPDATE', 'All required opinions are favorable. Document marked For Calendar.', '2026-06-01 16:26:07'),
(26, 1, 5, 'STATUS_UPDATED', 'Document scheduled for agenda. Status updated to On Going.', '2026-06-01 16:26:43'),
(27, 1, 5, 'AGENDA_SCHEDULED', 'Agenda scheduled: AG-2026-0002 (Regular Session) on 2026-06-02 00:26 at Room 106.', '2026-06-01 16:26:43'),
(28, 1, 5, 'STATUS UPDATE', 'Hearing outcome: On Going → Approved.', '2026-06-01 16:26:53'),
(29, 1, 5, 'RETURNED_TO_PLENARY', 'Document returned to Plenary via committee report.', '2026-06-01 16:27:48'),
(30, 1, 6, 'SAVED_TO_UNDER_REPORT', 'Document saved to Under Committee Report.', '2026-06-01 16:28:09'),
(31, 1, 6, 'REPROCESSED', 'Document reprocessed from committee report', '2026-06-01 16:28:16'),
(32, 1, 6, 'SUSPEND_RULES', 'Rules suspended. Document advanced to Second Reading.', '2026-06-01 16:28:58'),
(33, 1, 6, 'APPROVED ON SECOND READING', 'Document approved on Second Reading. Approved Number: APO-2026-00001.', '2026-06-01 16:29:45'),
(34, 1, 2, 'Document Filed', 'Document archived with description: The Committee on Information and Communications Technology conducted a review of the proposed ordinance entitled \"An Ordinance Establishing a Digital Records Management System for Local Government Offices.\"\r\n\r\nThe Committee found that the current records management process relies heavily on physical documents, resulting in challenges related to document retrieval, storage limitations, duplication of records, and delays in inter-office transactions. The Committee further noted that the absence of a centralized digital repository increases the risk of document loss, misplacement, and inefficient record tracking.\r\n\r\nDuring the evaluation, the Committee determined that implementing a Digital Records Management System would improve operational efficiency, enhance document security, facilitate faster access to public records, and support transparency in government operations. The proposed system is also aligned with the government\'s digital transformation initiatives and modernization objectives.\r\n\r\nBased on the findings, the Committee concludes that the proposed measure is necessary and beneficial to the effective management of government records and recommends its approval, subject to compliance with applicable data privacy, cybersecurity, and records retention policies.', '2026-06-01 16:32:37'),
(35, 5, 2, 'CREATED', 'Document initially created and status set to Pending.', '2026-06-05 06:13:45'),
(36, 5, 6, 'RECEIVED', 'Document was claimed and officially received by Plenary.', '2026-06-05 06:14:06'),
(37, 5, 6, 'CASE_CREATED', 'Created case from petition. tracking: 2026-00005', '2026-06-05 12:13:37'),
(38, 2, 2, 'DRAFT_ROUTED', 'Draft document officially routed with Tracking No: 2026-00002.', '2026-06-05 12:54:14'),
(39, 6, 2, 'DRAFT_CREATED', 'Document saved as draft.', '2026-06-05 13:02:44'),
(40, 6, 2, 'STATUS_UPDATE', 'Document moved to archive.', '2026-06-05 15:43:30'),
(41, 6, 2, 'STATUS_UPDATE', 'Document restored from archive to drafts.', '2026-06-05 15:46:30'),
(42, 7, 2, 'CREATED', 'asdasdasda', '2026-09-02 13:03:42'),
(43, 7, 4, 'RECEIVED', 'Document was claimed and officially received by SP Secretary.', '2026-09-02 13:03:56'),
(44, 7, 4, 'ROUTED', 'dssadsada', '2026-09-02 13:04:56'),
(45, 7, 6, 'RECEIVED', 'Document was claimed and officially received by Plenary.', '2026-09-02 13:05:11'),
(46, 7, 6, 'PROCESSED', 'ads', '2026-09-02 13:59:19'),
(47, 7, 6, 'ROUTED', 'Document referred to committee in First Reading.', '2026-09-04 06:51:06'),
(48, 7, 5, 'RECEIVED', 'Document was claimed and officially received by Committee.', '2026-09-04 07:32:20'),
(49, 7, 5, 'ENDORSED', 'Document endorsed to 2 office(s) for opinion.', '2026-09-04 07:35:17'),
(50, 7, 5, 'OPINION_UPLOADED', 'A Unfavorable opinion was uploaded.', '2026-09-04 07:37:44'),
(51, 7, 5, 'COMPLIANCE_UPLOADED', 'Compliance submitted. Round 2 endorsement created.', '2026-09-04 07:39:45'),
(52, 7, 5, 'OPINION_UPLOADED', 'A Unfavorable opinion was uploaded.', '2026-09-04 07:39:55'),
(53, 7, 5, 'OPINION_UPLOADED', 'A Favorable opinion was uploaded.', '2026-09-04 07:40:03'),
(54, 7, 5, 'COMPLIANCE_UPLOADED', 'Final compliance submitted. Document marked as Final Unfavorable for this office.', '2026-09-04 07:40:11'),
(55, 7, 5, 'RESOLVE_PROCEED', 'Committee proceeded to calendar despite one or more unfavorable opinions (offices marked skipped).', '2026-09-04 07:42:50'),
(56, 7, 5, 'STATUS_UPDATED', 'Document scheduled for agenda. Status updated to On Going.', '2026-09-04 07:46:26'),
(57, 7, 5, 'AGENDA_SCHEDULED', 'Agenda scheduled: fsf (sffsdsd) on 2026-09-04 15:46 at fsssfsd.', '2026-09-04 07:46:26'),
(58, 7, 5, 'STATUS UPDATE', 'Hearing outcome: On Going → Approved.', '2026-09-04 07:48:00'),
(59, 8, 2, 'CREATED', 'xxxxxxz', '2026-10-15 12:14:26'),
(60, 8, 6, 'RECEIVED', 'Document was claimed and officially received by Plenary.', '2026-10-15 12:14:43'),
(61, 8, 6, 'PROCESSED', 'Document processed by Plenary', '2026-10-15 12:17:49'),
(62, 8, 6, 'SUSPEND_RULES', 'Rules suspended. Document advanced to Second Reading.', '2026-10-15 12:21:00'),
(63, 8, 6, 'APPROVED ON SECOND READING', 'Document approved on Second Reading. Approved Number: bjkcvbnm,.', '2026-10-15 12:23:55'),
(64, 9, 2, 'CREATED', 'asdasdsdsd', '2026-10-18 10:50:12'),
(65, 9, 6, 'RECEIVED', 'Document was claimed and officially received by Plenary.', '2026-10-18 10:50:34');

-- --------------------------------------------------------

--
-- Table structure for table `document_requirement`
--

CREATE TABLE `document_requirement` (
  `id` int NOT NULL,
  `document_type_id` int NOT NULL,
  `requirement_id` int NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `document_requirement`
--

INSERT INTO `document_requirement` (`id`, `document_type_id`, `requirement_id`) VALUES
(23, 6, 5),
(42, 9, 1),
(43, 8, 1),
(44, 6, 1),
(45, 7, 1),
(46, 4, 1),
(47, 3, 1),
(48, 5, 1),
(49, 6, 2),
(50, 5, 2),
(51, 6, 6),
(52, 5, 6),
(53, 6, 7),
(54, 7, 7),
(55, 8, 8),
(56, 6, 8),
(57, 7, 8),
(58, 6, 9),
(59, 6, 10),
(60, 6, 11),
(61, 6, 12),
(62, 6, 13),
(63, 6, 14),
(64, 6, 15),
(65, 6, 16),
(66, 8, 17),
(67, 3, 17),
(68, 8, 18),
(69, 3, 18),
(70, 8, 19),
(71, 8, 20),
(72, 8, 21),
(73, 7, 21),
(74, 8, 22),
(75, 7, 22),
(76, 9, 23),
(77, 8, 23),
(78, 7, 23),
(79, 4, 23),
(80, 9, 3),
(81, 4, 3),
(82, 9, 4),
(83, 4, 4),
(84, 9, 24),
(85, 4, 24),
(86, 9, 25),
(87, 4, 25),
(88, 9, 26),
(89, 9, 27),
(90, 1, 27),
(91, 9, 28),
(92, 9, 29),
(93, 4, 29),
(94, 9, 30),
(95, 4, 30),
(96, 9, 31),
(97, 4, 31),
(98, 4, 32),
(99, 9, 33),
(100, 4, 33),
(101, 3, 34),
(102, 10, 35),
(103, 3, 35),
(104, 10, 36),
(105, 10, 37),
(106, 10, 38),
(107, 2, 38),
(108, 5, 39),
(109, 2, 39),
(110, 1, 39),
(111, 10, 40),
(112, 2, 40),
(113, 5, 41),
(114, 1, 42),
(115, 2, 43),
(116, 2, 44),
(117, 5, 45),
(118, 11, 46);

-- --------------------------------------------------------

--
-- Table structure for table `document_routes`
--

CREATE TABLE `document_routes` (
  `route_id` int NOT NULL,
  `document_id` int DEFAULT NULL,
  `routed_by_user_id` int DEFAULT NULL,
  `routed_to_option_id` int DEFAULT NULL,
  `action_taken` varchar(50) DEFAULT NULL,
  `remarks` text,
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `document_routes`
--

INSERT INTO `document_routes` (`route_id`, `document_id`, `routed_by_user_id`, `routed_to_option_id`, `action_taken`, `remarks`, `created_at`) VALUES
(1, 1, 1, NULL, 'DRAFT', 'Testing draft save fix', '2026-06-01 15:56:07'),
(2, 2, 1, NULL, 'DRAFT', 'Testing draft save fix', '2026-06-01 15:56:18'),
(3, 3, 1, NULL, 'DRAFT', 'Testing draft save fix', '2026-06-01 15:56:41'),
(4, 1, 2, 1, 'CREATED', 'Testing draft save fix', '2026-06-01 15:58:16'),
(5, 1, 4, NULL, 'RECEIVED', 'Document officially received by SP Secretary.', '2026-06-01 15:58:48'),
(6, 1, 4, 2, 'ROUTED', 'Document routed to the designated office for appropriate action.', '2026-06-01 16:00:39'),
(7, 1, 6, NULL, 'RECEIVED', 'Document officially received by Plenary.', '2026-06-01 16:00:59'),
(8, 1, 6, NULL, 'PROCESSED', 'Document processed by Plenary', '2026-06-01 16:01:29'),
(9, 1, 6, 3, 'ROUTED', 'Document referred to committee in First Reading.', '2026-06-01 16:17:49'),
(10, 1, 5, NULL, 'RECEIVED', 'Document officially received by Committee.', '2026-06-01 16:18:03'),
(11, 1, 6, NULL, 'PROCESSED', 'Document saved to Under Committee Report.', '2026-06-01 16:25:16'),
(12, 1, 6, NULL, 'PROCESSED_COMMITTEE', 'Document processed from committee report', '2026-06-01 16:25:26'),
(13, 1, 6, 3, 'ROUTED', 'Document referred to committee in First Reading.', '2026-06-01 16:25:32'),
(14, 1, 5, NULL, 'RECEIVED', 'Document officially received by Committee.', '2026-06-01 16:25:53'),
(15, 1, 6, NULL, 'PROCESSED', 'Document saved to Under Committee Report.', '2026-06-01 16:28:09'),
(16, 1, 6, NULL, 'PROCESSED_COMMITTEE', 'Document processed from committee report', '2026-06-01 16:28:16'),
(17, 5, 2, 2, 'CREATED', 'Initial document submission', '2026-06-05 06:13:45'),
(18, 5, 6, NULL, 'RECEIVED', 'Document officially received by Plenary.', '2026-06-05 06:14:06'),
(19, 5, 6, NULL, 'PROCESSED', 'Petition processed: Created Case. Nature: Dishonesty. Complainant Details: Bayambang - Citizen. Respondents: Princess Jhoana, Archie. Referred to COMMITTEE ON APPROPRIATIONS.', '2026-06-05 12:13:37'),
(20, 2, 2, 1, 'CREATED', 'Testing draft save fix', '2026-06-05 12:54:14'),
(21, 7, 2, 1, 'CREATED', 'asdasdasda', '2026-09-02 13:03:42'),
(22, 7, 4, NULL, 'RECEIVED', 'Document officially received by SP Secretary.', '2026-09-02 13:03:56'),
(23, 7, 4, 2, 'ROUTED', 'dssadsada', '2026-09-02 13:04:56'),
(24, 7, 6, NULL, 'RECEIVED', 'Document officially received by Plenary.', '2026-09-02 13:05:11'),
(25, 7, 6, NULL, 'PROCESSED', 'ads', '2026-09-02 13:59:19'),
(26, 7, 6, 3, 'ROUTED', 'Document referred to committee in First Reading.', '2026-09-04 06:51:06'),
(27, 7, 5, NULL, 'RECEIVED', 'Document officially received by Committee.', '2026-09-04 07:32:20'),
(28, 8, 2, 2, 'CREATED', 'xxxxxxz', '2026-10-15 12:14:26'),
(29, 8, 6, NULL, 'RECEIVED', 'Document officially received by Plenary.', '2026-10-15 12:14:43'),
(30, 8, 6, NULL, 'PROCESSED', 'Document processed by Plenary', '2026-10-15 12:17:49'),
(31, 9, 2, 2, 'CREATED', 'asdasdsdsd', '2026-10-18 10:50:12'),
(32, 9, 6, NULL, 'RECEIVED', 'Document officially received by Plenary.', '2026-10-18 10:50:34');

-- --------------------------------------------------------

--
-- Table structure for table `document_statuses`
--

CREATE TABLE `document_statuses` (
  `document_status_id` int NOT NULL,
  `document_status_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `document_statuses`
--

INSERT INTO `document_statuses` (`document_status_id`, `document_status_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Pending', 'active', 0, '2026-04-03 12:47:18', '2026-04-20 22:16:14', NULL, 1),
(2, 'Approved', 'active', 0, '2026-04-08 00:16:07', '2026-04-28 22:55:19', NULL, 1),
(3, 'Withdrawn', 'active', 0, '2026-04-23 21:04:41', '2026-04-28 22:55:38', 1, 1),
(4, 'Deferred', 'active', 0, '2026-04-28 20:07:12', '2026-04-28 22:55:59', 1, 1),
(5, 'Noted', 'active', 0, '2026-04-28 20:12:20', '2026-04-28 22:56:11', 1, 1),
(6, 'Under Processing', 'active', 0, '2026-04-28 20:12:29', '2026-04-28 22:59:07', 1, 1),
(7, 'Lay on the Table', 'active', 0, '2026-04-28 20:12:37', '2026-04-28 22:57:03', 1, 1),
(8, 'Referred', 'active', 0, '2026-04-28 20:12:49', '2026-04-28 22:57:20', 1, 1),
(9, 'Remanded', 'active', 0, '2026-04-28 20:12:59', '2026-04-28 22:59:11', 1, 1),
(10, 'Returned to Plenary', 'active', 0, '2026-04-28 20:13:19', '2026-04-28 22:59:48', 1, 1),
(11, 'For Committee Report', 'active', 0, '2026-04-28 20:13:25', '2026-04-28 22:59:44', 1, 1),
(12, 'For Opinion', 'active', 0, '2026-05-01 22:13:49', '2026-05-01 22:13:49', 1, NULL),
(13, 'For Calendar', 'active', 0, '2026-05-12 14:16:00', '2026-05-12 14:16:00', 1, NULL),
(14, 'On Going', 'active', 0, '2026-05-13 18:09:33', '2026-05-13 18:09:33', 1, NULL),
(15, 'Archived', 'active', 0, '2026-06-01 01:09:30', '2026-06-01 01:09:30', NULL, NULL),
(16, 'For Second Reading', 'active', 0, '2026-06-02 00:28:45', '2026-06-05 23:46:19', 1, NULL),
(17, 'Draft', 'active', 0, '2026-06-05 23:45:47', '2026-06-05 23:46:25', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `document_subject_history`
--

CREATE TABLE `document_subject_history` (
  `history_id` int NOT NULL,
  `document_id` int NOT NULL,
  `old_subject_matter` text NOT NULL,
  `new_subject_matter` text NOT NULL,
  `changed_by` int NOT NULL,
  `changed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `document_subject_history`
--

INSERT INTO `document_subject_history` (`history_id`, `document_id`, `old_subject_matter`, `new_subject_matter`, `changed_by`, `changed_at`) VALUES
(1, 1, 'An Ordinance Establishing a Digital Records Management System for Local Government Offices', 'Proposing an Ordinance Establishing a Digital Records Management System for Local Government Offices', 6, '2026-06-01 16:01:29'),
(2, 5, 'PETITION KO KAY KAGAWAD', 'PETITION KO KAY KAGAWAD DOMDOM', 6, '2026-06-05 12:13:37'),
(3, 7, 'adsasdasd', 'adsasdasdsad', 6, '2026-09-02 13:59:19'),
(4, 8, 'adsdsdsa', 'adsdsdsaabcd', 6, '2026-10-15 12:23:55');

-- --------------------------------------------------------

--
-- Table structure for table `document_submitted_requirements`
--

CREATE TABLE `document_submitted_requirements` (
  `id` int NOT NULL,
  `document_id` int DEFAULT NULL,
  `requirement_id` int DEFAULT NULL,
  `is_checked` tinyint(1) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `document_submitted_requirements`
--

INSERT INTO `document_submitted_requirements` (`id`, `document_id`, `requirement_id`, `is_checked`, `created_at`) VALUES
(1, 7, 3, 1, '2026-09-02 13:03:42'),
(2, 8, 19, 1, '2026-10-15 12:14:26'),
(3, 8, 8, 1, '2026-10-15 12:14:26'),
(4, 8, 23, 1, '2026-10-15 12:14:26');

-- --------------------------------------------------------

--
-- Table structure for table `document_types`
--

CREATE TABLE `document_types` (
  `document_type_id` int NOT NULL,
  `document_type_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `document_types`
--

INSERT INTO `document_types` (`document_type_id`, `document_type_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Provincial Tax Ordinance', 'active', 0, '2026-04-02 23:45:23', '2026-05-16 03:20:43', NULL, 1),
(2, 'Provincial Resolution', 'active', 0, '2026-04-08 00:18:34', '2026-04-29 13:42:06', NULL, 1),
(3, 'Provincial Appropriation Ordinance for Supplemental Budget', 'active', 0, '2026-04-20 18:50:29', '2026-04-29 13:43:05', 1, 1),
(4, 'Provincial Appropriation Ordinance for Annual Budget', 'active', 0, '2026-04-23 21:04:33', '2026-04-29 13:44:02', 1, 1),
(5, 'Provincial Ordinance', 'active', 0, '2026-04-29 13:44:17', '2026-04-29 13:44:17', 1, NULL),
(6, 'Municipal/City Ordinance', 'active', 0, '2026-04-29 13:44:25', '2026-04-29 13:44:25', 1, NULL),
(7, 'Municipal/City Resolution', 'active', 0, '2026-04-29 13:44:36', '2026-04-29 13:44:36', 1, NULL),
(8, 'Municipal/City Appropriation Ordinance for Supplemental Budget', 'active', 0, '2026-04-29 13:44:46', '2026-04-29 13:44:46', 1, NULL),
(9, 'Municipal/City Appropriation Ordinance for Annual Budget', 'active', 0, '2026-04-29 13:44:56', '2026-04-29 13:44:56', 1, NULL),
(10, 'Communication', 'active', 0, '2026-04-29 13:45:06', '2026-05-16 03:22:14', 1, 1),
(11, 'Administrative Cases', 'active', 0, '2026-04-29 13:45:17', '2026-04-29 13:45:17', 1, NULL),
(12, 'Complaint', 'active', 0, '2026-04-29 13:45:25', '2026-04-29 13:45:25', 1, NULL),
(13, 'Others', 'active', 1, '2026-04-29 13:46:16', '2026-05-16 03:22:18', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `external_offices`
--

CREATE TABLE `external_offices` (
  `external_office_id` int NOT NULL,
  `external_office_name` varchar(255) NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `external_offices`
--

INSERT INTO `external_offices` (`external_office_id`, `external_office_name`, `photo_path`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Capitol Resort Hotel Operations Division', NULL, 'active', 0, '2026-04-03 16:09:52', '2026-05-16 03:23:32', NULL, 2),
(2, 'General Services Office', NULL, 'active', 0, '2026-04-23 21:04:01', '2026-04-29 13:52:24', 2, 2),
(3, 'Human Resource Management and Development Office', NULL, 'active', 0, '2026-04-29 13:48:18', '2026-04-29 13:52:26', 2, NULL),
(4, 'Internal Audit Division', NULL, 'active', 0, '2026-04-29 13:48:27', '2026-04-29 13:52:29', 2, NULL),
(5, 'Management Information Services Office', NULL, 'active', 0, '2026-04-29 13:48:35', '2026-04-29 13:52:33', 2, NULL),
(6, 'Pangasinan Polytechnic College', NULL, 'active', 0, '2026-04-29 13:48:42', '2026-04-29 13:52:36', 2, NULL),
(7, 'Pangasinan Provincial Environment and Natural Resources Office', NULL, 'active', 0, '2026-04-29 13:49:06', '2026-04-29 13:52:38', 2, NULL),
(8, 'Pangasinan Provincial Jail', NULL, 'active', 0, '2026-04-29 13:49:16', '2026-04-29 13:52:41', 2, NULL),
(9, 'Pangasinan Public Employment Services Office', NULL, 'active', 0, '2026-04-29 13:49:23', '2026-04-29 13:52:44', 2, NULL),
(10, 'Provincial Accounting Office', NULL, 'active', 0, '2026-04-29 13:49:30', '2026-04-29 13:52:46', 2, NULL),
(11, 'Provincial Agriculture Office', NULL, 'active', 0, '2026-04-29 13:49:37', '2026-04-29 13:52:49', 2, NULL),
(12, 'Provincial Archives and Records Center', NULL, 'active', 0, '2026-04-29 13:49:46', '2026-04-29 13:52:51', 2, NULL),
(13, 'Provincial Assessment Office', NULL, 'active', 0, '2026-04-29 13:49:56', '2026-04-29 13:52:53', 2, NULL),
(14, 'Provincial Board Secretary', NULL, 'active', 0, '2026-04-29 13:50:05', '2026-04-29 13:52:55', 2, NULL),
(15, 'Provincial Budget Office', NULL, 'active', 0, '2026-04-29 13:50:11', '2026-04-29 13:52:58', 2, NULL),
(16, 'Provincial Community Development and Training Office', NULL, 'active', 0, '2026-04-29 13:50:20', '2026-04-29 13:53:00', 2, NULL),
(17, 'Provincial Disaster Risk Reduction and Management Office', NULL, 'active', 0, '2026-04-29 13:50:26', '2026-04-29 13:53:03', 2, NULL),
(18, 'Provincial Economic Development and Investment Promotion Office', NULL, 'active', 0, '2026-04-29 13:54:03', '2026-04-29 13:54:03', 2, NULL),
(19, 'Provincial Engineering Office', NULL, 'active', 0, '2026-04-29 13:54:20', '2026-04-29 13:54:20', 2, NULL),
(20, 'Provincial Governor\'s Office', NULL, 'active', 0, '2026-04-29 13:54:33', '2026-04-29 13:54:33', 2, NULL),
(21, 'Provincial Health Office', NULL, 'active', 0, '2026-04-29 13:54:42', '2026-04-29 13:54:42', 2, NULL),
(22, 'Provincial Hospital Management Services Office', NULL, 'active', 0, '2026-04-29 13:54:51', '2026-04-29 13:54:51', 2, NULL),
(23, 'Provincial Human Settlements and Urban Development Authority', NULL, 'active', 0, '2026-04-29 13:55:02', '2026-04-29 13:55:02', 2, NULL),
(24, 'Provincial Information Office', NULL, 'active', 0, '2026-04-29 13:55:13', '2026-04-29 13:55:13', 2, NULL),
(25, 'Provincial Legal Office', NULL, 'active', 0, '2026-04-29 13:55:24', '2026-04-29 13:55:24', 2, NULL),
(26, 'Provincial Library Office', NULL, 'active', 0, '2026-04-29 13:55:33', '2026-04-29 13:55:33', 2, NULL),
(27, 'Provincial Planning and Development Office', NULL, 'active', 0, '2026-04-29 13:55:45', '2026-04-29 13:55:45', 2, NULL),
(28, 'Provincial Population Cooperative and Livelihood Development Office', NULL, 'active', 0, '2026-04-29 13:55:55', '2026-04-29 13:55:55', 2, NULL),
(29, 'Provincial Social Welfare and Development Office', NULL, 'active', 0, '2026-04-29 13:56:06', '2026-04-29 13:56:06', 2, NULL),
(30, 'Provincial Treasurer\'s Office', NULL, 'active', 0, '2026-04-29 13:56:22', '2026-04-29 13:56:22', 2, NULL),
(31, 'Provincial Tourism and Cultural Affairs Office', NULL, 'active', 0, '2026-04-29 13:56:31', '2026-04-29 13:56:31', 2, NULL),
(32, 'Provincial Vice Governor\'s Office', NULL, 'active', 0, '2026-04-29 13:56:42', '2026-04-29 13:56:42', 2, NULL),
(33, 'Provincial Veterinary Office', NULL, 'active', 0, '2026-04-29 13:56:53', '2026-04-29 13:56:53', 2, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `filed_documents`
--

CREATE TABLE `filed_documents` (
  `filed_id` int NOT NULL,
  `document_id` int NOT NULL,
  `description` text,
  `tags` text,
  `filed_by` int NOT NULL,
  `filed_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `filed_documents`
--

INSERT INTO `filed_documents` (`filed_id`, `document_id`, `description`, `tags`, `filed_by`, `filed_at`) VALUES
(1, 1, 'The Committee on Information and Communications Technology conducted a review of the proposed ordinance entitled \"An Ordinance Establishing a Digital Records Management System for Local Government Offices.\"\r\n\r\nThe Committee found that the current records management process relies heavily on physical documents, resulting in challenges related to document retrieval, storage limitations, duplication of records, and delays in inter-office transactions. The Committee further noted that the absence of a centralized digital repository increases the risk of document loss, misplacement, and inefficient record tracking.\r\n\r\nDuring the evaluation, the Committee determined that implementing a Digital Records Management System would improve operational efficiency, enhance document security, facilitate faster access to public records, and support transparency in government operations. The proposed system is also aligned with the government\'s digital transformation initiatives and modernization objectives.\r\n\r\nBased on the findings, the Committee concludes that the proposed measure is necessary and beneficial to the effective management of government records and recommends its approval, subject to compliance with applicable data privacy, cybersecurity, and records retention policies.', 'sample, test, 1st', 2, '2026-06-01 16:32:37');

-- --------------------------------------------------------

--
-- Table structure for table `hospitals`
--

CREATE TABLE `hospitals` (
  `hospital_id` int NOT NULL,
  `hospital_name` varchar(255) NOT NULL,
  `photo_path` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `hospitals`
--

INSERT INTO `hospitals` (`hospital_id`, `hospital_name`, `photo_path`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Asingan Community Hospital', NULL, 'active', 0, '2026-04-03 16:58:52', '2026-04-29 14:14:40', NULL, 2),
(2, 'Bayambang District Hospital', NULL, 'active', 0, '2026-04-21 20:45:08', '2026-04-29 14:15:10', 2, 2),
(3, 'Bolinao Community Hospital', NULL, 'active', 0, '2026-04-23 21:04:07', '2026-04-29 14:15:19', 2, 2),
(4, 'Dasol Community Hospital', NULL, 'active', 0, '2026-04-29 14:15:27', '2026-04-29 14:15:27', 2, NULL),
(5, 'Eastern Pangasinan District Hospital', NULL, 'active', 0, '2026-04-29 14:15:36', '2026-04-29 14:15:36', 2, NULL),
(6, 'Lingayen District Hospital', NULL, 'active', 0, '2026-04-29 14:17:44', '2026-04-29 14:17:44', 2, NULL),
(7, 'Manaoag Community Hospital', NULL, 'active', 0, '2026-04-29 14:17:52', '2026-04-29 14:17:52', 2, NULL),
(8, 'Mangatarem District Hospital', NULL, 'active', 0, '2026-04-29 14:18:01', '2026-04-29 14:18:01', 2, NULL),
(9, 'Mapandan Community Hospital', NULL, 'active', 0, '2026-04-29 14:18:24', '2026-04-29 14:18:24', 2, NULL),
(10, 'Pangasinan Provincial Hospital', NULL, 'active', 0, '2026-04-29 14:18:32', '2026-04-29 14:18:32', 2, NULL),
(11, 'Pozorrubio Community Hospital', NULL, 'active', 0, '2026-04-29 14:18:39', '2026-04-29 14:18:39', 2, NULL),
(12, 'Umingan Community Hospital', NULL, 'active', 0, '2026-04-29 14:18:46', '2026-04-29 14:18:46', 2, NULL),
(13, 'Urdaneta District Hospital', NULL, 'active', 0, '2026-04-29 14:18:55', '2026-04-29 14:18:55', 2, NULL),
(14, 'Western Pangasinan District Hospital', NULL, 'active', 0, '2026-04-29 14:19:02', '2026-04-29 14:19:02', 2, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `muni_cities`
--

CREATE TABLE `muni_cities` (
  `muni_city_id` int NOT NULL,
  `muni_city_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `muni_cities`
--

INSERT INTO `muni_cities` (`muni_city_id`, `muni_city_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Agno', 'active', 0, '2026-04-03 12:15:51', '2026-05-10 00:02:01', NULL, 1),
(2, 'Aguilar', 'active', 0, '2026-04-08 00:15:47', '2026-04-29 13:01:33', NULL, 1),
(3, 'Alaminos', 'active', 0, '2026-04-23 21:04:37', '2026-04-29 13:19:28', 1, 1),
(4, 'Alcala', 'active', 0, '2026-04-29 13:00:34', '2026-04-29 13:19:32', 1, 1),
(5, 'Anda', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(6, 'Asingan', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(7, 'Balungao', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(8, 'Bani', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(9, 'Basista', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(10, 'Bautista', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(11, 'Bayambang', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(12, 'Binalonan', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(13, 'Binmaley', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(14, 'Bolinao', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(15, 'Bugallon', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(16, 'Burgos', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(17, 'Calasiao', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(18, 'Dasol', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(19, 'Infanta', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(20, 'Labrador', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(21, 'Laoac', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(22, 'Lingayen', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(23, 'Mabini', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(24, 'Malasiqui', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(25, 'Manaoag', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(26, 'Mangaldan', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(27, 'Mangatarem', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(28, 'Mapandan', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(29, 'Natividad', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(30, 'Pozorrubio', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(31, 'Rosales', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(32, 'San Carlos', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(33, 'San Fabian', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(34, 'San Manuel', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(35, 'San Nicolas', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(36, 'San Quintin', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(37, 'Santa Barbara', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(38, 'Santa Maria', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(39, 'Santo Tomas', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(40, 'Sison', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(41, 'Sual', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(42, 'Tayug', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(43, 'Umingan', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(44, 'Urbiztondo', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(45, 'Urdaneta', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL),
(46, 'Villasis', 'active', 0, '2026-04-29 13:20:38', '2026-04-29 13:20:38', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `opinion_offices`
--

CREATE TABLE `opinion_offices` (
  `opinion_office_id` int NOT NULL,
  `opinion_office_code` varchar(10) NOT NULL,
  `opinion_office_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `opinion_offices`
--

INSERT INTO `opinion_offices` (`opinion_office_id`, `opinion_office_code`, `opinion_office_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'PLO', 'Provincial Legal Office', 'active', 0, '2026-05-08 22:43:20', '2026-05-11 01:07:39', 5, 5),
(2, 'LFC', 'Local Finance Committee', 'active', 0, '2026-05-08 22:49:29', '2026-05-08 22:49:29', 5, NULL),
(3, 'PPDO', 'Provincial Planning and Development Office', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(4, 'HRMDO', 'Human Resource Management and Development Office', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(5, 'PHO', 'Provincial Health Office', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(6, 'CSC', 'Civil Service Commission', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(7, 'OPAG', 'Office of the Provincial Agriculturist', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(8, 'PTO', 'Provincial Treasurer\'s Office', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(9, 'HOUSING', 'Provincial Human Settlements and Urban Development Authority', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(10, 'ENRO', 'Pangasinan Environment and Natural Resources Office', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(11, 'TOURISM', 'Provincial Tourism and Cultural Affairs Office', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(12, 'DILG', 'Department of the Interior and Local Government', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(13, 'PAO', 'Provincial Accounting Office', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(14, 'DAR', 'Department of Agrarian Reform', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(15, 'DHSUD', 'Department of Human Settlements and Urban Development', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(16, 'PSWDO', 'Provincial Social Welfare and Development Office', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL),
(17, 'NHIP', 'National Historical Institute of the Philippines', 'active', 0, '2026-05-08 22:53:20', '2026-05-08 22:53:20', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `opinion_statuses`
--

CREATE TABLE `opinion_statuses` (
  `opinion_status_id` int NOT NULL,
  `opinion_status_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `opinion_statuses`
--

INSERT INTO `opinion_statuses` (`opinion_status_id`, `opinion_status_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Pending', 'active', 0, '2026-05-09 00:28:31', '2026-05-09 00:30:58', 5, 5),
(2, 'Favorable', 'active', 0, '2026-05-09 00:30:38', '2026-05-09 00:30:38', 5, NULL),
(3, 'Unfavorable', 'active', 0, '2026-05-09 00:31:09', '2026-05-09 00:31:09', 5, NULL),
(4, 'For 2nd Endorsement', 'active', 0, '2026-05-09 00:31:22', '2026-05-09 00:31:41', 5, 5);

-- --------------------------------------------------------

--
-- Table structure for table `plenary_document_authors`
--

CREATE TABLE `plenary_document_authors` (
  `id` int NOT NULL,
  `plenary_id` int NOT NULL,
  `author_id` int NOT NULL,
  `author_type` enum('author','co_author') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL DEFAULT 'author',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `plenary_document_authors`
--

INSERT INTO `plenary_document_authors` (`id`, `plenary_id`, `author_id`, `author_type`, `created_at`) VALUES
(89, 36, 1, 'author', '2026-06-02 00:29:45'),
(90, 36, 15, 'author', '2026-06-02 00:29:45'),
(91, 36, 2, 'author', '2026-06-02 00:29:45'),
(92, 36, 3, 'author', '2026-06-02 00:29:45'),
(93, 36, 4, 'author', '2026-06-02 00:29:45'),
(94, 36, 5, 'author', '2026-06-02 00:29:45'),
(95, 36, 6, 'author', '2026-06-02 00:29:45'),
(96, 36, 7, 'author', '2026-06-02 00:29:45'),
(97, 36, 8, 'author', '2026-06-02 00:29:45'),
(98, 36, 10, 'author', '2026-06-02 00:29:45'),
(99, 36, 9, 'author', '2026-06-02 00:29:45'),
(100, 36, 11, 'author', '2026-06-02 00:29:45'),
(101, 36, 13, 'author', '2026-06-02 00:29:45'),
(102, 36, 12, 'author', '2026-06-02 00:29:45'),
(103, 36, 14, 'author', '2026-06-02 00:29:45'),
(104, 36, 16, 'author', '2026-06-02 00:29:45'),
(105, 38, 1, 'author', '2026-09-02 21:59:19'),
(106, 38, 2, 'co_author', '2026-09-02 21:59:19'),
(109, 39, 15, 'author', '2026-10-15 20:23:55'),
(110, 39, 3, 'co_author', '2026-10-15 20:23:55');

-- --------------------------------------------------------

--
-- Table structure for table `plenary_document_author_history`
--

CREATE TABLE `plenary_document_author_history` (
  `history_id` int NOT NULL,
  `plenary_id` int NOT NULL,
  `author_id` int NOT NULL,
  `author_type` enum('author','co_author') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `changed_by` int NOT NULL,
  `changed_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `plenary_document_author_history`
--

INSERT INTO `plenary_document_author_history` (`history_id`, `plenary_id`, `author_id`, `author_type`, `changed_by`, `changed_at`) VALUES
(13, 36, 1, 'author', 6, '2026-06-02 00:29:45'),
(14, 36, 15, 'author', 6, '2026-06-02 00:29:45'),
(15, 36, 2, 'author', 6, '2026-06-02 00:29:45'),
(16, 36, 3, 'author', 6, '2026-06-02 00:29:45'),
(17, 36, 4, 'author', 6, '2026-06-02 00:29:45'),
(18, 36, 5, 'author', 6, '2026-06-02 00:29:45'),
(19, 36, 6, 'author', 6, '2026-06-02 00:29:45'),
(20, 36, 7, 'author', 6, '2026-06-02 00:29:45'),
(21, 36, 8, 'author', 6, '2026-06-02 00:29:45'),
(22, 36, 10, 'author', 6, '2026-06-02 00:29:45'),
(23, 36, 9, 'author', 6, '2026-06-02 00:29:45'),
(24, 36, 11, 'author', 6, '2026-06-02 00:29:45'),
(25, 36, 13, 'author', 6, '2026-06-02 00:29:45'),
(26, 36, 12, 'author', 6, '2026-06-02 00:29:45'),
(27, 36, 14, 'author', 6, '2026-06-02 00:29:45'),
(28, 36, 16, 'author', 6, '2026-06-02 00:29:45'),
(29, 39, 3, 'co_author', 6, '2026-10-15 20:23:55'),
(30, 39, 15, 'author', 6, '2026-10-15 20:23:55');

-- --------------------------------------------------------

--
-- Table structure for table `plenary_document_committees`
--

CREATE TABLE `plenary_document_committees` (
  `id` int NOT NULL,
  `plenary_id` int NOT NULL,
  `committee_id` int NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `plenary_document_committees`
--

INSERT INTO `plenary_document_committees` (`id`, `plenary_id`, `committee_id`, `created_at`) VALUES
(51, 36, 1, '2026-06-02 00:25:32'),
(52, 37, 2, '2026-06-05 20:13:37'),
(54, 38, 1, '2026-09-04 14:51:06'),
(55, 38, 2, '2026-09-04 14:51:06'),
(56, 39, 3, '2026-10-15 20:17:49'),
(57, 39, 4, '2026-10-15 20:17:49'),
(58, 39, 7, '2026-10-15 20:17:49');

-- --------------------------------------------------------

--
-- Table structure for table `plenary_document_committee_history`
--

CREATE TABLE `plenary_document_committee_history` (
  `history_id` int NOT NULL,
  `plenary_id` int NOT NULL,
  `document_id` int NOT NULL,
  `committee_id` int NOT NULL,
  `changed_by` int NOT NULL,
  `changed_at` datetime DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `plenary_document_processing`
--

CREATE TABLE `plenary_document_processing` (
  `plenary_id` int NOT NULL,
  `document_id` int NOT NULL,
  `proposed_number` varchar(50) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `approved_number` varchar(100) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `date_finalized` date DEFAULT NULL,
  `target_first_reading` date DEFAULT NULL,
  `session_type` enum('Regular','Special','Online / Web Based') CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci DEFAULT NULL,
  `committee_report_id` int DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `plenary_document_processing`
--

INSERT INTO `plenary_document_processing` (`plenary_id`, `document_id`, `proposed_number`, `approved_number`, `date_finalized`, `target_first_reading`, `session_type`, `committee_report_id`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(36, 1, 'PO-2026-0001', 'APO-2026-00001', '2026-06-02', '2026-06-02', 'Regular', NULL, '2026-06-02 00:01:29', '2026-06-02 00:29:45', 6, 6),
(37, 5, NULL, NULL, NULL, '2026-06-05', 'Regular', NULL, '2026-06-05 20:13:37', '2026-06-05 20:13:37', 6, NULL),
(38, 7, 'sad', NULL, NULL, '2026-09-02', 'Regular', NULL, '2026-09-02 21:59:19', '2026-09-02 21:59:19', 6, NULL),
(39, 8, 'hghghg', 'bjkcvbnm,', '2026-10-15', '2026-10-15', 'Special', NULL, '2026-10-15 20:17:49', '2026-10-15 20:23:55', 6, 6);

-- --------------------------------------------------------

--
-- Table structure for table `plenary_petition_cases`
--

CREATE TABLE `plenary_petition_cases` (
  `case_id` int NOT NULL,
  `plenary_id` int NOT NULL,
  `nature_of_case` varchar(255) CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `complainant_details` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci,
  `respondents` text CHARACTER SET utf8mb4 COLLATE utf8mb4_general_ci NOT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `plenary_petition_cases`
--

INSERT INTO `plenary_petition_cases` (`case_id`, `plenary_id`, `nature_of_case`, `complainant_details`, `respondents`, `created_at`, `updated_at`) VALUES
(1, 37, 'Dishonesty', 'Bayambang - Citizen', 'Princess Jhoana, Archie', '2026-06-05 20:13:37', '2026-06-05 20:13:37');

-- --------------------------------------------------------

--
-- Table structure for table `report_types`
--

CREATE TABLE `report_types` (
  `report_type_id` int NOT NULL,
  `report_type_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `report_types`
--

INSERT INTO `report_types` (`report_type_id`, `report_type_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Committee Report', 'active', 0, '2026-05-14 23:29:14', '2026-05-14 23:29:14', NULL, NULL),
(2, 'Joint Committee Report', 'active', 0, '2026-05-14 23:29:14', '2026-05-14 23:29:14', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `requirements`
--

CREATE TABLE `requirements` (
  `requirement_id` int NOT NULL,
  `requirement_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `requirements`
--

INSERT INTO `requirements` (`requirement_id`, `requirement_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Transmmital Letter', 'active', 0, '2026-04-09 13:06:50', '2026-04-29 20:37:33', NULL, 1),
(2, 'Certificate Posting', 'active', 0, '2026-04-19 15:24:30', '2026-04-29 20:44:15', NULL, 1),
(3, 'Annual Budget for Calendar Year', 'active', 0, '2026-04-19 15:24:38', '2026-04-29 21:06:00', NULL, 1),
(4, 'Appropriation Number', 'active', 0, '2026-04-23 21:03:45', '2026-04-29 21:06:22', 2, 1),
(5, 'Municipal/City Ordinance', 'active', 0, '2026-04-29 14:20:03', '2026-04-29 16:36:03', 2, 1),
(6, 'Publication/Affidavit of Publication', 'active', 0, '2026-04-29 20:44:42', '2026-04-29 20:44:42', 1, NULL),
(7, 'Minutes of Public Hearing', 'active', 0, '2026-04-29 20:45:18', '2026-04-29 20:45:18', 1, NULL),
(8, 'Attendance Sheet', 'active', 0, '2026-04-29 20:46:29', '2026-04-29 20:46:29', 1, NULL),
(9, 'Copy of Old Ordinance', 'active', 0, '2026-04-29 20:46:48', '2026-04-29 20:46:48', 1, NULL),
(10, 'Certification from Local Finance Committee (LFC)', 'active', 0, '2026-04-29 20:47:01', '2026-04-29 20:47:01', 1, NULL),
(11, 'Endorsement from Department of Human Settlements and Urban Development (DHSUD)', 'active', 0, '2026-04-29 20:47:18', '2026-04-29 20:47:18', 1, NULL),
(12, 'Sangguniang Bayan (SB) Resolution', 'active', 0, '2026-04-29 20:47:34', '2026-04-29 20:47:34', 1, NULL),
(13, 'Department of Agriculture (DA) Certification for Land Use', 'active', 0, '2026-04-29 20:50:59', '2026-04-29 20:50:59', 1, NULL),
(14, 'Department of Agrarian Reform (DAR) Certification', 'active', 0, '2026-04-29 20:51:13', '2026-04-29 20:51:13', 1, NULL),
(15, 'Transfer Certificate of Title (TCT)', 'active', 0, '2026-04-29 20:51:26', '2026-04-29 20:51:26', 1, NULL),
(16, 'Declaration of Real Property', 'active', 0, '2026-04-29 20:51:39', '2026-04-29 20:51:39', 1, NULL),
(17, 'Appropriation Ordinance Number', 'active', 0, '2026-04-29 20:53:17', '2026-04-29 20:53:17', 1, NULL),
(18, 'Supplemental Budget Number', 'active', 0, '2026-04-29 20:56:00', '2026-04-29 20:56:00', 1, NULL),
(19, 'Appropriation Ordinance', 'active', 0, '2026-04-29 20:56:15', '2026-04-29 20:56:15', 1, NULL),
(20, 'Land Bank of the Philippines (LBP) Form/Source of Fund', 'active', 0, '2026-04-29 20:56:27', '2026-04-29 20:56:27', 1, NULL),
(21, 'Resolution Number', 'active', 0, '2026-04-29 20:56:43', '2026-04-29 20:56:43', 1, NULL),
(22, 'Supplemental Investment Program (SIP) Form', 'active', 0, '2026-04-29 20:57:05', '2026-04-29 20:57:05', 1, NULL),
(23, 'Municipal Development Council (MDC) Resolution', 'active', 0, '2026-04-29 20:57:47', '2026-04-29 20:57:47', 1, NULL),
(24, 'Table of Contents', 'active', 0, '2026-04-29 21:06:41', '2026-04-29 21:06:41', 1, NULL),
(25, 'Budget Message', 'active', 0, '2026-04-29 21:07:02', '2026-04-29 21:07:02', 1, NULL),
(26, 'Plantilla of Personnel', 'active', 0, '2026-04-29 21:07:24', '2026-04-29 21:07:24', 1, NULL),
(27, 'Budget Review Matrix', 'active', 0, '2026-04-29 21:07:40', '2026-04-29 21:07:40', 1, NULL),
(28, 'Local Expenditure Program', 'active', 0, '2026-04-29 21:07:53', '2026-04-29 21:07:53', 1, NULL),
(29, 'Annual Investment Plan (AIP)', 'active', 0, '2026-04-29 21:08:15', '2026-04-29 21:08:15', 1, NULL),
(30, 'Department of Interior and Local Government (DILG) approved GAD Plan', 'active', 0, '2026-04-29 21:08:29', '2026-04-29 21:08:29', 1, NULL),
(31, 'Office of City Defense (OCD) Certification', 'active', 0, '2026-04-29 21:11:58', '2026-04-29 21:11:58', 1, NULL),
(32, 'Peace and Order Plan', 'active', 0, '2026-04-29 21:12:12', '2026-04-29 21:12:12', 1, NULL),
(33, 'PPAs/Plans', 'active', 0, '2026-04-29 21:12:26', '2026-04-29 21:12:26', 1, NULL),
(34, 'Executive Committee Resolution', 'active', 0, '2026-04-29 21:12:37', '2026-04-29 21:12:37', 1, NULL),
(35, 'Attachments', 'active', 0, '2026-04-29 21:12:52', '2026-04-29 21:12:52', 1, NULL),
(36, 'Agency/Office', 'active', 0, '2026-04-29 21:13:02', '2026-04-29 21:13:02', 1, NULL),
(37, 'Subject Matter', 'active', 0, '2026-04-29 21:13:12', '2026-04-29 21:13:12', 1, NULL),
(38, 'Memorandum of Agreement (MOA)', 'active', 0, '2026-04-29 21:13:22', '2026-04-29 21:13:22', 1, NULL),
(39, 'Endorsement Letter', 'active', 0, '2026-04-29 21:13:39', '2026-04-29 21:13:39', 1, NULL),
(40, 'Opinion', 'active', 0, '2026-04-29 21:13:57', '2026-04-29 21:13:57', 1, NULL),
(41, 'Legal Opinion', 'active', 0, '2026-04-29 21:14:42', '2026-04-29 21:14:42', 1, NULL),
(42, 'Certification of Availability of Funds', 'active', 0, '2026-04-29 21:14:49', '2026-04-29 21:14:49', 1, NULL),
(43, 'Resolution', 'active', 0, '2026-04-29 21:14:59', '2026-04-29 21:14:59', 1, NULL),
(44, 'Draft Memorandum of Agreement (MOA)', 'active', 0, '2026-04-29 21:15:09', '2026-04-29 21:15:09', 1, NULL),
(45, 'Draft Ordinance', 'active', 0, '2026-04-29 21:15:26', '2026-04-29 21:15:26', 1, NULL),
(46, 'Details', 'active', 0, '2026-04-29 21:15:37', '2026-04-29 21:15:37', 1, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `routing_options`
--

CREATE TABLE `routing_options` (
  `routing_option_id` int NOT NULL,
  `routing_option_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `routing_options`
--

INSERT INTO `routing_options` (`routing_option_id`, `routing_option_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'SP Secretary', 'active', 0, '2026-04-03 18:17:47', '2026-04-19 21:22:49', NULL, NULL),
(2, 'Plenary', 'active', 0, '2026-04-19 21:23:34', '2026-05-01 21:36:53', NULL, 2),
(3, 'Committee', 'active', 0, '2026-04-19 21:23:59', '2026-04-28 22:47:31', NULL, 2),
(4, 'Noted', 'active', 0, '2026-04-29 22:49:47', '2026-04-29 22:49:47', 2, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `source_types`
--

CREATE TABLE `source_types` (
  `source_type_id` int NOT NULL,
  `source_type_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `source_types`
--

INSERT INTO `source_types` (`source_type_id`, `source_type_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'SP Member', 'active', 0, '2026-04-03 17:45:49', '2026-04-19 00:01:37', NULL, NULL),
(2, 'External Office', 'active', 0, '2026-04-19 00:01:58', '2026-04-19 00:01:58', NULL, NULL),
(3, 'Hospital', 'active', 0, '2026-04-19 00:02:03', '2026-04-19 00:02:03', NULL, NULL),
(4, 'Agency', 'active', 0, '2026-04-19 00:02:08', '2026-04-19 00:02:08', NULL, NULL),
(5, 'Client', 'active', 0, '2026-04-19 00:02:12', '2026-05-04 11:58:09', NULL, 2);

-- --------------------------------------------------------

--
-- Table structure for table `user_accounts`
--

CREATE TABLE `user_accounts` (
  `user_account_id` int NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `user_role_id` int NOT NULL,
  `account_status` enum('Active','Deactivated','Blocked') DEFAULT 'Active',
  `last_login` datetime DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL,
  `is_deleted` tinyint(1) DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user_accounts`
--

INSERT INTO `user_accounts` (`user_account_id`, `username`, `email`, `password_hash`, `user_role_id`, `account_status`, `last_login`, `created_at`, `updated_at`, `created_by`, `updated_by`, `is_deleted`) VALUES
(1, 'master', 'zyrnmanangan@gmail.com', '$2y$10$pF776SgnG0ofzvSTUV0jXOVes22EOL9HnvEPt6hbxkQmpVH5s81W.', 6, 'Active', '2026-06-06 00:04:05', '2026-04-03 11:46:43', '2026-06-06 00:04:05', NULL, NULL, 0),
(2, 'admin', 'zyr.manangan@gmail.com', '$2y$10$dMv6mhS8k8ueMqsZ9txdXeP8hTFX.Ybe6dgrVPByvFDiMpgKQ8WGS', 1, 'Active', '2026-11-05 20:56:39', '2026-04-03 11:47:31', '2026-11-05 20:56:39', NULL, 1, 0),
(3, 'client', 'client@gmail.com', '$2y$10$vEO3aTqAjDX0SqEppDFKQOR/o7DsDA/tquSuqYr1ttRuep.xD4xPi', 5, 'Active', '2026-05-02 21:32:21', '2026-04-23 21:06:18', '2026-05-02 21:32:21', 1, 1, 0),
(4, 'spsec', 'spsec@gmail.com', '$2y$10$pYorIFro90vz3RPMxVtHY.MCYEvxFKcATNEAnV02vsS7ISBv9IPlm', 5, 'Active', '2026-09-13 21:46:46', '2026-05-02 00:27:26', '2026-09-13 21:46:46', 1, NULL, 0),
(5, 'committee', 'committee@gmail.com', '$2y$10$LoTyAT.9wz2RERoKfXmJ/.6kS0B6mBozv4ZL/RS.KNY8rujZOt5km', 3, 'Active', '2026-11-01 20:02:41', '2026-05-05 22:13:05', '2026-11-01 20:02:41', 1, 1, 0),
(6, 'plenary', 'plenary@gmail.com', '$2y$10$ZfjchBH6vGFyzV.4rM7pFee/GlO/9Vs2mMXvKTKNkOpIugu.gSds6', 4, 'Active', '2026-11-05 23:18:20', '2026-06-01 23:52:21', '2026-11-05 23:18:20', 1, NULL, 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_info`
--

CREATE TABLE `user_info` (
  `user_info_id` int NOT NULL,
  `user_account_id` int NOT NULL,
  `first_name` varchar(100) NOT NULL,
  `last_name` varchar(100) NOT NULL,
  `middle_name` varchar(100) DEFAULT NULL,
  `suffix` varchar(20) DEFAULT NULL,
  `contact_number` varchar(20) DEFAULT NULL,
  `profile_picture` varchar(255) DEFAULT NULL,
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user_info`
--

INSERT INTO `user_info` (`user_info_id`, `user_account_id`, `first_name`, `last_name`, `middle_name`, `suffix`, `contact_number`, `profile_picture`, `created_at`, `updated_at`, `updated_by`) VALUES
(1, 1, 'Zei', 'Manangan', '', '', '', 'assets/profiles/profile_69cf3869d6f88.png', '2026-04-03 11:46:43', '2026-04-03 11:47:53', NULL),
(2, 2, 'Zyron', 'Manangan', '', '', '', NULL, '2026-04-03 11:47:31', '2026-04-23 20:46:01', 1),
(3, 3, 'Client', 'User', '', '', '', NULL, '2026-04-23 21:06:18', '2026-05-02 21:32:12', 1),
(4, 4, 'SP', 'User', NULL, NULL, NULL, NULL, '2026-05-02 00:27:26', '2026-05-02 00:27:26', NULL),
(5, 5, 'Committee', 'User', '', '', '', NULL, '2026-05-05 22:13:05', '2026-05-16 03:22:58', 1),
(6, 6, 'Archie', 'Sarmiento', NULL, NULL, NULL, NULL, '2026-06-01 23:52:21', '2026-06-01 23:52:21', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_roles`
--

CREATE TABLE `user_roles` (
  `user_role_id` int NOT NULL,
  `user_role_name` varchar(255) NOT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `is_deleted` tinyint(1) DEFAULT '0',
  `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  `created_by` int DEFAULT NULL,
  `updated_by` int DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `user_roles`
--

INSERT INTO `user_roles` (`user_role_id`, `user_role_name`, `status`, `is_deleted`, `created_at`, `updated_at`, `created_by`, `updated_by`) VALUES
(1, 'Admin', 'active', 0, '2026-04-03 11:44:20', '2026-04-20 22:16:01', NULL, 1),
(2, 'Client', 'active', 0, '2026-04-03 11:44:36', '2026-04-03 11:45:03', NULL, NULL),
(3, 'Committee', 'active', 0, '2026-04-03 11:45:27', '2026-04-28 23:00:30', NULL, 1),
(4, 'Plenary', 'active', 0, '2026-04-03 11:45:41', '2026-04-23 20:48:32', NULL, 1),
(5, 'SP Secretary', 'active', 0, '2026-04-03 11:45:54', '2026-04-23 20:48:37', NULL, 1),
(6, 'Super Admin', 'active', 0, '2026-04-03 11:46:05', '2026-04-23 20:48:42', NULL, 1);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `administrative_cases`
--
ALTER TABLE `administrative_cases`
  ADD PRIMARY KEY (`case_id`),
  ADD KEY `document_id` (`document_id`);

--
-- Indexes for table `agendas`
--
ALTER TABLE `agendas`
  ADD PRIMARY KEY (`agenda_id`),
  ADD KEY `document_id` (`document_id`),
  ADD KEY `committee_id` (`committee_id`),
  ADD KEY `fk_agendas_document_status` (`status`);

--
-- Indexes for table `archived_attachments`
--
ALTER TABLE `archived_attachments`
  ADD PRIMARY KEY (`id`),
  ADD KEY `archived_id` (`archived_id`);

--
-- Indexes for table `archived_authors`
--
ALTER TABLE `archived_authors`
  ADD PRIMARY KEY (`id`),
  ADD KEY `archive_id` (`archive_id`),
  ADD KEY `author_id` (`author_id`);

--
-- Indexes for table `archived_committees`
--
ALTER TABLE `archived_committees`
  ADD PRIMARY KEY (`id`),
  ADD KEY `archived_id` (`archived_id`),
  ADD KEY `committee_id` (`committee_id`);

--
-- Indexes for table `archived_documents`
--
ALTER TABLE `archived_documents`
  ADD PRIMARY KEY (`archived_id`),
  ADD UNIQUE KEY `approved_no` (`approved_no`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`log_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `authors`
--
ALTER TABLE `authors`
  ADD PRIMARY KEY (`author_id`),
  ADD KEY `fk_authors_position` (`position_id`),
  ADD KEY `fk_authors_district` (`district_id`),
  ADD KEY `fk_authors_created_by` (`created_by`),
  ADD KEY `fk_authors_updated_by` (`updated_by`);

--
-- Indexes for table `author_positions`
--
ALTER TABLE `author_positions`
  ADD PRIMARY KEY (`position_id`),
  ADD KEY `fk_author_positions_created_by` (`created_by`),
  ADD KEY `fk_author_positions_updated_by` (`updated_by`);

--
-- Indexes for table `committees`
--
ALTER TABLE `committees`
  ADD PRIMARY KEY (`committee_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `committee_reports`
--
ALTER TABLE `committee_reports`
  ADD PRIMARY KEY (`committee_report_id`),
  ADD KEY `report_type_id` (`report_type_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `committee_report_committees`
--
ALTER TABLE `committee_report_committees`
  ADD PRIMARY KEY (`committee_report_id`,`committee_id`),
  ADD KEY `committee_id` (`committee_id`);

--
-- Indexes for table `committee_report_documents`
--
ALTER TABLE `committee_report_documents`
  ADD PRIMARY KEY (`committee_report_id`,`document_id`),
  ADD KEY `document_id` (`document_id`);

--
-- Indexes for table `communication_categories`
--
ALTER TABLE `communication_categories`
  ADD PRIMARY KEY (`communication_category_id`),
  ADD UNIQUE KEY `communication_category_name` (`communication_category_name`);

--
-- Indexes for table `districts`
--
ALTER TABLE `districts`
  ADD PRIMARY KEY (`district_id`),
  ADD KEY `fk_districts_created_by` (`created_by`),
  ADD KEY `fk_districts_updated_by` (`updated_by`);

--
-- Indexes for table `documents`
--
ALTER TABLE `documents`
  ADD PRIMARY KEY (`document_id`),
  ADD UNIQUE KEY `unique_tracking_version` (`tracking_number`,`version`),
  ADD KEY `document_type_id` (`document_type_id`),
  ADD KEY `source_type_id` (`source_type_id`),
  ADD KEY `source_external_office_id` (`source_external_office_id`),
  ADD KEY `source_hospital_id` (`source_hospital_id`),
  ADD KEY `muni_city_id` (`muni_city_id`),
  ADD KEY `current_routing_option_id` (`current_routing_option_id`),
  ADD KEY `communication_category_id` (`communication_category_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `document_attachments`
--
ALTER TABLE `document_attachments`
  ADD PRIMARY KEY (`attachment_id`),
  ADD KEY `document_id` (`document_id`),
  ADD KEY `uploaded_by` (`uploaded_by`);

--
-- Indexes for table `document_endorsements`
--
ALTER TABLE `document_endorsements`
  ADD PRIMARY KEY (`endorsement_id`),
  ADD KEY `document_id` (`document_id`),
  ADD KEY `opinion_office_id` (`opinion_office_id`),
  ADD KEY `opinion_status_id` (`opinion_status_id`),
  ADD KEY `fk_endorse_cb` (`created_by`),
  ADD KEY `fk_endorse_ub` (`updated_by`);

--
-- Indexes for table `document_history`
--
ALTER TABLE `document_history`
  ADD PRIMARY KEY (`document_history_id`),
  ADD KEY `fk_history_document` (`document_id`),
  ADD KEY `fk_history_user` (`user_id`);

--
-- Indexes for table `document_requirement`
--
ALTER TABLE `document_requirement`
  ADD PRIMARY KEY (`id`),
  ADD KEY `fk_requirement` (`requirement_id`);

--
-- Indexes for table `document_routes`
--
ALTER TABLE `document_routes`
  ADD PRIMARY KEY (`route_id`),
  ADD KEY `document_id` (`document_id`),
  ADD KEY `routed_by_user_id` (`routed_by_user_id`),
  ADD KEY `routed_to_option_id` (`routed_to_option_id`);

--
-- Indexes for table `document_statuses`
--
ALTER TABLE `document_statuses`
  ADD PRIMARY KEY (`document_status_id`),
  ADD UNIQUE KEY `document_status_name` (`document_status_name`),
  ADD KEY `fk_requirements_created_by` (`created_by`),
  ADD KEY `fk_requirements_updated_by` (`updated_by`);

--
-- Indexes for table `document_subject_history`
--
ALTER TABLE `document_subject_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `document_id` (`document_id`),
  ADD KEY `changed_by` (`changed_by`);

--
-- Indexes for table `document_submitted_requirements`
--
ALTER TABLE `document_submitted_requirements`
  ADD PRIMARY KEY (`id`),
  ADD KEY `document_id` (`document_id`),
  ADD KEY `requirement_id` (`requirement_id`);

--
-- Indexes for table `document_types`
--
ALTER TABLE `document_types`
  ADD PRIMARY KEY (`document_type_id`),
  ADD UNIQUE KEY `document_type_name` (`document_type_name`),
  ADD KEY `fk_document_types_created_by` (`created_by`),
  ADD KEY `fk_document_types_updated_by` (`updated_by`);

--
-- Indexes for table `external_offices`
--
ALTER TABLE `external_offices`
  ADD PRIMARY KEY (`external_office_id`),
  ADD UNIQUE KEY `external_office_name` (`external_office_name`);

--
-- Indexes for table `filed_documents`
--
ALTER TABLE `filed_documents`
  ADD PRIMARY KEY (`filed_id`),
  ADD UNIQUE KEY `document_id` (`document_id`);

--
-- Indexes for table `hospitals`
--
ALTER TABLE `hospitals`
  ADD PRIMARY KEY (`hospital_id`),
  ADD UNIQUE KEY `hospital_name` (`hospital_name`),
  ADD KEY `fk_hospitals_created_by` (`created_by`),
  ADD KEY `fk_hospitals_updated_by` (`updated_by`);

--
-- Indexes for table `muni_cities`
--
ALTER TABLE `muni_cities`
  ADD PRIMARY KEY (`muni_city_id`),
  ADD UNIQUE KEY `muni_city_name` (`muni_city_name`);

--
-- Indexes for table `opinion_offices`
--
ALTER TABLE `opinion_offices`
  ADD PRIMARY KEY (`opinion_office_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `opinion_statuses`
--
ALTER TABLE `opinion_statuses`
  ADD PRIMARY KEY (`opinion_status_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `plenary_document_authors`
--
ALTER TABLE `plenary_document_authors`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_author_per_doc` (`plenary_id`,`author_id`),
  ADD KEY `fk_plenary_authors_author` (`author_id`);

--
-- Indexes for table `plenary_document_author_history`
--
ALTER TABLE `plenary_document_author_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `fk_author_history_plenary` (`plenary_id`),
  ADD KEY `fk_author_history_author` (`author_id`),
  ADD KEY `fk_author_history_changed` (`changed_by`);

--
-- Indexes for table `plenary_document_committees`
--
ALTER TABLE `plenary_document_committees`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_committee_per_plenary` (`plenary_id`,`committee_id`),
  ADD KEY `fk_plenary_committees_committee` (`committee_id`);

--
-- Indexes for table `plenary_document_committee_history`
--
ALTER TABLE `plenary_document_committee_history`
  ADD PRIMARY KEY (`history_id`),
  ADD KEY `fk_comm_history_plenary` (`plenary_id`),
  ADD KEY `fk_comm_history_document` (`document_id`),
  ADD KEY `fk_comm_history_committee` (`committee_id`),
  ADD KEY `fk_comm_history_changed` (`changed_by`);

--
-- Indexes for table `plenary_document_processing`
--
ALTER TABLE `plenary_document_processing`
  ADD PRIMARY KEY (`plenary_id`),
  ADD KEY `fk_plenary_proc_created_by` (`created_by`),
  ADD KEY `fk_plenary_proc_updated_by` (`updated_by`),
  ADD KEY `fk_plenary_proc_comm_report` (`committee_report_id`),
  ADD KEY `fk_plenary_proc_document` (`document_id`);

--
-- Indexes for table `plenary_petition_cases`
--
ALTER TABLE `plenary_petition_cases`
  ADD PRIMARY KEY (`case_id`),
  ADD KEY `plenary_id` (`plenary_id`);

--
-- Indexes for table `report_types`
--
ALTER TABLE `report_types`
  ADD PRIMARY KEY (`report_type_id`),
  ADD KEY `created_by` (`created_by`),
  ADD KEY `updated_by` (`updated_by`);

--
-- Indexes for table `requirements`
--
ALTER TABLE `requirements`
  ADD PRIMARY KEY (`requirement_id`);

--
-- Indexes for table `routing_options`
--
ALTER TABLE `routing_options`
  ADD PRIMARY KEY (`routing_option_id`),
  ADD UNIQUE KEY `routing_option_name` (`routing_option_name`),
  ADD KEY `fk_routing_options_created_by` (`created_by`),
  ADD KEY `fk_routing_options_updated_by` (`updated_by`);

--
-- Indexes for table `source_types`
--
ALTER TABLE `source_types`
  ADD PRIMARY KEY (`source_type_id`),
  ADD UNIQUE KEY `source_type_name` (`source_type_name`),
  ADD KEY `fk_source_types_created_by` (`created_by`),
  ADD KEY `fk_source_types_updated_by` (`updated_by`);

--
-- Indexes for table `user_accounts`
--
ALTER TABLE `user_accounts`
  ADD PRIMARY KEY (`user_account_id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`),
  ADD KEY `user_role_id` (`user_role_id`),
  ADD KEY `fk_users_created_by` (`created_by`),
  ADD KEY `fk_users_updated_by` (`updated_by`);

--
-- Indexes for table `user_info`
--
ALTER TABLE `user_info`
  ADD PRIMARY KEY (`user_info_id`),
  ADD UNIQUE KEY `user_account_id` (`user_account_id`),
  ADD KEY `fk_user_info_updated_by` (`updated_by`);

--
-- Indexes for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD PRIMARY KEY (`user_role_id`),
  ADD UNIQUE KEY `user_role_name` (`user_role_name`),
  ADD KEY `fk_user_roles_created_by` (`created_by`),
  ADD KEY `fk_user_roles_updated_by` (`updated_by`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `administrative_cases`
--
ALTER TABLE `administrative_cases`
  MODIFY `case_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `agendas`
--
ALTER TABLE `agendas`
  MODIFY `agenda_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `archived_attachments`
--
ALTER TABLE `archived_attachments`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `archived_authors`
--
ALTER TABLE `archived_authors`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `archived_committees`
--
ALTER TABLE `archived_committees`
  MODIFY `id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `archived_documents`
--
ALTER TABLE `archived_documents`
  MODIFY `archived_id` int NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `log_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=65;

--
-- AUTO_INCREMENT for table `authors`
--
ALTER TABLE `authors`
  MODIFY `author_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `author_positions`
--
ALTER TABLE `author_positions`
  MODIFY `position_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `committees`
--
ALTER TABLE `committees`
  MODIFY `committee_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=20;

--
-- AUTO_INCREMENT for table `committee_reports`
--
ALTER TABLE `committee_reports`
  MODIFY `committee_report_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `communication_categories`
--
ALTER TABLE `communication_categories`
  MODIFY `communication_category_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `districts`
--
ALTER TABLE `districts`
  MODIFY `district_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `documents`
--
ALTER TABLE `documents`
  MODIFY `document_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `document_attachments`
--
ALTER TABLE `document_attachments`
  MODIFY `attachment_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `document_endorsements`
--
ALTER TABLE `document_endorsements`
  MODIFY `endorsement_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `document_history`
--
ALTER TABLE `document_history`
  MODIFY `document_history_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=66;

--
-- AUTO_INCREMENT for table `document_requirement`
--
ALTER TABLE `document_requirement`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=119;

--
-- AUTO_INCREMENT for table `document_routes`
--
ALTER TABLE `document_routes`
  MODIFY `route_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=33;

--
-- AUTO_INCREMENT for table `document_statuses`
--
ALTER TABLE `document_statuses`
  MODIFY `document_status_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=19;

--
-- AUTO_INCREMENT for table `document_subject_history`
--
ALTER TABLE `document_subject_history`
  MODIFY `history_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `document_submitted_requirements`
--
ALTER TABLE `document_submitted_requirements`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `document_types`
--
ALTER TABLE `document_types`
  MODIFY `document_type_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=14;

--
-- AUTO_INCREMENT for table `external_offices`
--
ALTER TABLE `external_offices`
  MODIFY `external_office_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=34;

--
-- AUTO_INCREMENT for table `filed_documents`
--
ALTER TABLE `filed_documents`
  MODIFY `filed_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `hospitals`
--
ALTER TABLE `hospitals`
  MODIFY `hospital_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `muni_cities`
--
ALTER TABLE `muni_cities`
  MODIFY `muni_city_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `opinion_offices`
--
ALTER TABLE `opinion_offices`
  MODIFY `opinion_office_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=18;

--
-- AUTO_INCREMENT for table `opinion_statuses`
--
ALTER TABLE `opinion_statuses`
  MODIFY `opinion_status_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `plenary_document_authors`
--
ALTER TABLE `plenary_document_authors`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=111;

--
-- AUTO_INCREMENT for table `plenary_document_author_history`
--
ALTER TABLE `plenary_document_author_history`
  MODIFY `history_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=31;

--
-- AUTO_INCREMENT for table `plenary_document_committees`
--
ALTER TABLE `plenary_document_committees`
  MODIFY `id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=59;

--
-- AUTO_INCREMENT for table `plenary_document_committee_history`
--
ALTER TABLE `plenary_document_committee_history`
  MODIFY `history_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=16;

--
-- AUTO_INCREMENT for table `plenary_document_processing`
--
ALTER TABLE `plenary_document_processing`
  MODIFY `plenary_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=40;

--
-- AUTO_INCREMENT for table `plenary_petition_cases`
--
ALTER TABLE `plenary_petition_cases`
  MODIFY `case_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `report_types`
--
ALTER TABLE `report_types`
  MODIFY `report_type_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `requirements`
--
ALTER TABLE `requirements`
  MODIFY `requirement_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=47;

--
-- AUTO_INCREMENT for table `routing_options`
--
ALTER TABLE `routing_options`
  MODIFY `routing_option_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `source_types`
--
ALTER TABLE `source_types`
  MODIFY `source_type_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `user_accounts`
--
ALTER TABLE `user_accounts`
  MODIFY `user_account_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_info`
--
ALTER TABLE `user_info`
  MODIFY `user_info_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- AUTO_INCREMENT for table `user_roles`
--
ALTER TABLE `user_roles`
  MODIFY `user_role_id` int NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `administrative_cases`
--
ALTER TABLE `administrative_cases`
  ADD CONSTRAINT `administrative_cases_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE;

--
-- Constraints for table `agendas`
--
ALTER TABLE `agendas`
  ADD CONSTRAINT `fk_agenda_comm` FOREIGN KEY (`committee_id`) REFERENCES `committees` (`committee_id`),
  ADD CONSTRAINT `fk_agenda_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_agendas_document_status` FOREIGN KEY (`status`) REFERENCES `document_statuses` (`document_status_id`) ON DELETE SET NULL ON UPDATE CASCADE;

--
-- Constraints for table `archived_attachments`
--
ALTER TABLE `archived_attachments`
  ADD CONSTRAINT `archived_attachments_ibfk_1` FOREIGN KEY (`archived_id`) REFERENCES `archived_documents` (`archived_id`) ON DELETE CASCADE;

--
-- Constraints for table `archived_authors`
--
ALTER TABLE `archived_authors`
  ADD CONSTRAINT `archived_authors_ibfk_1` FOREIGN KEY (`archive_id`) REFERENCES `archived_documents` (`archived_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `archived_authors_ibfk_2` FOREIGN KEY (`author_id`) REFERENCES `authors` (`author_id`) ON DELETE CASCADE;

--
-- Constraints for table `archived_committees`
--
ALTER TABLE `archived_committees`
  ADD CONSTRAINT `archived_committees_ibfk_1` FOREIGN KEY (`archived_id`) REFERENCES `archived_documents` (`archived_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `archived_committees_ibfk_2` FOREIGN KEY (`committee_id`) REFERENCES `committees` (`committee_id`) ON DELETE CASCADE;

--
-- Constraints for table `archived_documents`
--
ALTER TABLE `archived_documents`
  ADD CONSTRAINT `archived_documents_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `archived_documents_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`) ON DELETE SET NULL;

--
-- Constraints for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD CONSTRAINT `audit_logs_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `authors`
--
ALTER TABLE `authors`
  ADD CONSTRAINT `fk_authors_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_authors_district` FOREIGN KEY (`district_id`) REFERENCES `districts` (`district_id`),
  ADD CONSTRAINT `fk_authors_position` FOREIGN KEY (`position_id`) REFERENCES `author_positions` (`position_id`),
  ADD CONSTRAINT `fk_authors_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `author_positions`
--
ALTER TABLE `author_positions`
  ADD CONSTRAINT `fk_author_positions_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_author_positions_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `committees`
--
ALTER TABLE `committees`
  ADD CONSTRAINT `committees_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `committees_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `committee_reports`
--
ALTER TABLE `committee_reports`
  ADD CONSTRAINT `committee_reports_ibfk_1` FOREIGN KEY (`report_type_id`) REFERENCES `report_types` (`report_type_id`),
  ADD CONSTRAINT `committee_reports_ibfk_2` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `committee_reports_ibfk_3` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `committee_report_committees`
--
ALTER TABLE `committee_report_committees`
  ADD CONSTRAINT `committee_report_committees_ibfk_1` FOREIGN KEY (`committee_report_id`) REFERENCES `committee_reports` (`committee_report_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `committee_report_committees_ibfk_2` FOREIGN KEY (`committee_id`) REFERENCES `committees` (`committee_id`) ON DELETE CASCADE;

--
-- Constraints for table `committee_report_documents`
--
ALTER TABLE `committee_report_documents`
  ADD CONSTRAINT `committee_report_documents_ibfk_1` FOREIGN KEY (`committee_report_id`) REFERENCES `committee_reports` (`committee_report_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `committee_report_documents_ibfk_2` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE;

--
-- Constraints for table `districts`
--
ALTER TABLE `districts`
  ADD CONSTRAINT `fk_districts_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_districts_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `documents`
--
ALTER TABLE `documents`
  ADD CONSTRAINT `documents_ibfk_1` FOREIGN KEY (`document_type_id`) REFERENCES `document_types` (`document_type_id`),
  ADD CONSTRAINT `documents_ibfk_2` FOREIGN KEY (`source_type_id`) REFERENCES `source_types` (`source_type_id`),
  ADD CONSTRAINT `documents_ibfk_3` FOREIGN KEY (`source_external_office_id`) REFERENCES `external_offices` (`external_office_id`),
  ADD CONSTRAINT `documents_ibfk_4` FOREIGN KEY (`source_hospital_id`) REFERENCES `hospitals` (`hospital_id`),
  ADD CONSTRAINT `documents_ibfk_5` FOREIGN KEY (`muni_city_id`) REFERENCES `muni_cities` (`muni_city_id`),
  ADD CONSTRAINT `documents_ibfk_6` FOREIGN KEY (`current_routing_option_id`) REFERENCES `routing_options` (`routing_option_id`),
  ADD CONSTRAINT `documents_ibfk_7` FOREIGN KEY (`communication_category_id`) REFERENCES `communication_categories` (`communication_category_id`),
  ADD CONSTRAINT `documents_ibfk_8` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `documents_ibfk_9` FOREIGN KEY (`status`) REFERENCES `document_statuses` (`document_status_id`);

--
-- Constraints for table `document_attachments`
--
ALTER TABLE `document_attachments`
  ADD CONSTRAINT `document_attachments_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `document_attachments_ibfk_2` FOREIGN KEY (`uploaded_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `document_endorsements`
--
ALTER TABLE `document_endorsements`
  ADD CONSTRAINT `fk_endorse_cb` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_endorse_doc` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_endorse_office` FOREIGN KEY (`opinion_office_id`) REFERENCES `opinion_offices` (`opinion_office_id`),
  ADD CONSTRAINT `fk_endorse_status` FOREIGN KEY (`opinion_status_id`) REFERENCES `opinion_statuses` (`opinion_status_id`),
  ADD CONSTRAINT `fk_endorse_ub` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `document_history`
--
ALTER TABLE `document_history`
  ADD CONSTRAINT `fk_history_document` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_history_user` FOREIGN KEY (`user_id`) REFERENCES `user_accounts` (`user_account_id`) ON DELETE CASCADE;

--
-- Constraints for table `document_requirement`
--
ALTER TABLE `document_requirement`
  ADD CONSTRAINT `fk_requirement` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`requirement_id`) ON DELETE CASCADE;

--
-- Constraints for table `document_routes`
--
ALTER TABLE `document_routes`
  ADD CONSTRAINT `document_routes_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `document_routes_ibfk_2` FOREIGN KEY (`routed_by_user_id`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `document_routes_ibfk_3` FOREIGN KEY (`routed_to_option_id`) REFERENCES `routing_options` (`routing_option_id`);

--
-- Constraints for table `document_statuses`
--
ALTER TABLE `document_statuses`
  ADD CONSTRAINT `fk_communication_categories_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_communication_categories_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_document_statuses_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_document_statuses_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_external_offices_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_external_offices_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_muni_cities_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_muni_cities_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_requirements_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_requirements_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `document_subject_history`
--
ALTER TABLE `document_subject_history`
  ADD CONSTRAINT `document_subject_history_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `document_subject_history_ibfk_2` FOREIGN KEY (`changed_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `document_submitted_requirements`
--
ALTER TABLE `document_submitted_requirements`
  ADD CONSTRAINT `document_submitted_requirements_ibfk_1` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `document_submitted_requirements_ibfk_2` FOREIGN KEY (`requirement_id`) REFERENCES `requirements` (`requirement_id`);

--
-- Constraints for table `document_types`
--
ALTER TABLE `document_types`
  ADD CONSTRAINT `fk_document_types_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_document_types_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `filed_documents`
--
ALTER TABLE `filed_documents`
  ADD CONSTRAINT `fk_filed_document_id` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE;

--
-- Constraints for table `hospitals`
--
ALTER TABLE `hospitals`
  ADD CONSTRAINT `fk_hospitals_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_hospitals_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `opinion_offices`
--
ALTER TABLE `opinion_offices`
  ADD CONSTRAINT `opinion_offices_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `opinion_offices_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `opinion_statuses`
--
ALTER TABLE `opinion_statuses`
  ADD CONSTRAINT `opinion_statuses_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `opinion_statuses_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `plenary_document_authors`
--
ALTER TABLE `plenary_document_authors`
  ADD CONSTRAINT `fk_plenary_authors_author` FOREIGN KEY (`author_id`) REFERENCES `authors` (`author_id`),
  ADD CONSTRAINT `fk_plenary_authors_plenary` FOREIGN KEY (`plenary_id`) REFERENCES `plenary_document_processing` (`plenary_id`) ON DELETE CASCADE;

--
-- Constraints for table `plenary_document_author_history`
--
ALTER TABLE `plenary_document_author_history`
  ADD CONSTRAINT `fk_author_history_author` FOREIGN KEY (`author_id`) REFERENCES `authors` (`author_id`),
  ADD CONSTRAINT `fk_author_history_changed` FOREIGN KEY (`changed_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_author_history_plenary` FOREIGN KEY (`plenary_id`) REFERENCES `plenary_document_processing` (`plenary_id`) ON DELETE CASCADE;

--
-- Constraints for table `plenary_document_committees`
--
ALTER TABLE `plenary_document_committees`
  ADD CONSTRAINT `fk_plenary_committees_committee` FOREIGN KEY (`committee_id`) REFERENCES `committees` (`committee_id`),
  ADD CONSTRAINT `fk_plenary_committees_plenary` FOREIGN KEY (`plenary_id`) REFERENCES `plenary_document_processing` (`plenary_id`) ON DELETE CASCADE;

--
-- Constraints for table `plenary_document_committee_history`
--
ALTER TABLE `plenary_document_committee_history`
  ADD CONSTRAINT `fk_comm_history_changed` FOREIGN KEY (`changed_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_comm_history_committee` FOREIGN KEY (`committee_id`) REFERENCES `committees` (`committee_id`),
  ADD CONSTRAINT `fk_comm_history_document` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_comm_history_plenary` FOREIGN KEY (`plenary_id`) REFERENCES `plenary_document_processing` (`plenary_id`) ON DELETE CASCADE;

--
-- Constraints for table `plenary_document_processing`
--
ALTER TABLE `plenary_document_processing`
  ADD CONSTRAINT `fk_plenary_proc_comm_report` FOREIGN KEY (`committee_report_id`) REFERENCES `committee_reports` (`committee_report_id`),
  ADD CONSTRAINT `fk_plenary_proc_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_plenary_proc_document` FOREIGN KEY (`document_id`) REFERENCES `documents` (`document_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_plenary_proc_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `plenary_petition_cases`
--
ALTER TABLE `plenary_petition_cases`
  ADD CONSTRAINT `fk_petition_case_plenary` FOREIGN KEY (`plenary_id`) REFERENCES `plenary_document_processing` (`plenary_id`) ON DELETE CASCADE;

--
-- Constraints for table `report_types`
--
ALTER TABLE `report_types`
  ADD CONSTRAINT `report_types_ibfk_1` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `report_types_ibfk_2` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `routing_options`
--
ALTER TABLE `routing_options`
  ADD CONSTRAINT `fk_routing_options_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_routing_options_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `source_types`
--
ALTER TABLE `source_types`
  ADD CONSTRAINT `fk_source_types_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_source_types_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);

--
-- Constraints for table `user_accounts`
--
ALTER TABLE `user_accounts`
  ADD CONSTRAINT `fk_users_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_users_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `user_accounts_ibfk_1` FOREIGN KEY (`user_role_id`) REFERENCES `user_roles` (`user_role_id`);

--
-- Constraints for table `user_info`
--
ALTER TABLE `user_info`
  ADD CONSTRAINT `fk_user_info_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `user_info_ibfk_1` FOREIGN KEY (`user_account_id`) REFERENCES `user_accounts` (`user_account_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_roles`
--
ALTER TABLE `user_roles`
  ADD CONSTRAINT `fk_user_roles_created_by` FOREIGN KEY (`created_by`) REFERENCES `user_accounts` (`user_account_id`),
  ADD CONSTRAINT `fk_user_roles_updated_by` FOREIGN KEY (`updated_by`) REFERENCES `user_accounts` (`user_account_id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
