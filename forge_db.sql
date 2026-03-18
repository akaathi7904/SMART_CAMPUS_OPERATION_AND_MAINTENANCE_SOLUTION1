-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Mar 18, 2026 at 06:27 AM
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
-- Database: `forge_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `blueprints`
--

CREATE TABLE `blueprints` (
  `id` varchar(96) NOT NULL,
  `name` varchar(255) NOT NULL,
  `department` varchar(120) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `svg_markup` longtext NOT NULL,
  `source_format` varchar(16) NOT NULL DEFAULT 'svg',
  `trace_mode` varchar(24) NOT NULL DEFAULT 'direct',
  `uploaded_by` varchar(120) NOT NULL DEFAULT 'designer',
  `uploaded_at` datetime NOT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blueprints`
--

INSERT INTO `blueprints` (`id`, `name`, `department`, `file_path`, `svg_markup`, `source_format`, `trace_mode`, `uploaded_by`, `uploaded_at`, `is_active`) VALUES
('plan-20260312104835-356199a7', 'MEETING HALL', 'FORGE', '', '<svg width=\"800\" height=\"800\" viewBox=\"0 0 800 800\" xmlns=\"http://www.w3.org/2000/svg\">\r\n\r\n  <!-- Outer Border -->\r\n  <rect id=\"room-boundary\" x=\"20\" y=\"20\" width=\"760\" height=\"760\" fill=\"none\" stroke=\"black\" stroke-width=\"4\"/>\n\r\n  <!-- Top AC Units -->\r\n  <rect id=\"ac-top-1\" x=\"150\" y=\"60\" width=\"200\" height=\"50\" fill=\"none\" stroke=\"black\" stroke-width=\"2\"/>\n  <rect id=\"ac-top-2\" x=\"450\" y=\"60\" width=\"200\" height=\"50\" fill=\"none\" stroke=\"black\" stroke-width=\"2\"/>\n\r\n  <!-- Right Side Vertical AC Units -->\r\n  <rect id=\"ac-right-1\" x=\"700\" y=\"150\" width=\"50\" height=\"150\" fill=\"none\" stroke=\"black\" stroke-width=\"2\"/>\n  <rect id=\"ac-right-2\" x=\"700\" y=\"330\" width=\"50\" height=\"150\" fill=\"none\" stroke=\"black\" stroke-width=\"2\"/>\n  <rect id=\"ac-right-3\" x=\"700\" y=\"510\" width=\"50\" height=\"150\" fill=\"none\" stroke=\"black\" stroke-width=\"2\"/>\n\r\n  <!-- Bottom AC -->\r\n  <rect id=\"ac-bottom-1\" x=\"300\" y=\"700\" width=\"200\" height=\"60\" fill=\"none\" stroke=\"black\" stroke-width=\"2\"/>\n\r\n  <!-- Lights Row 1 -->\r\n  <rect id=\"light-r1-1\" x=\"150\" y=\"200\" width=\"150\" height=\"20\" fill=\"none\" stroke=\"black\"/>\n  <rect id=\"light-r1-2\" x=\"325\" y=\"200\" width=\"150\" height=\"20\" fill=\"none\" stroke=\"black\"/>\n  <rect id=\"light-r1-3\" x=\"500\" y=\"200\" width=\"150\" height=\"20\" fill=\"none\" stroke=\"black\"/>\n\r\n  <!-- Lights Row 2 -->\r\n  <rect id=\"light-r2-1\" x=\"150\" y=\"350\" width=\"150\" height=\"20\" fill=\"none\" stroke=\"black\"/>\n  <rect id=\"light-r2-2\" x=\"325\" y=\"350\" width=\"150\" height=\"20\" fill=\"none\" stroke=\"black\"/>\n  <rect id=\"light-r2-3\" x=\"500\" y=\"350\" width=\"150\" height=\"20\" fill=\"none\" stroke=\"black\"/>\n\r\n  <!-- Lights Row 3 -->\r\n  <rect id=\"light-r3-1\" x=\"150\" y=\"500\" width=\"150\" height=\"20\" fill=\"none\" stroke=\"black\"/>\n  <rect id=\"light-r3-2\" x=\"325\" y=\"500\" width=\"150\" height=\"20\" fill=\"none\" stroke=\"black\"/>\n  <rect id=\"light-r3-3\" x=\"500\" y=\"500\" width=\"150\" height=\"20\" fill=\"none\" stroke=\"black\"/>\n\r\n  <!-- Labels -->\r\n  <text x=\"380\" y=\"40\" font-size=\"16\" text-anchor=\"middle\" id=\"component-1\">AC</text>\r\n  <text x=\"380\" y=\"785\" font-size=\"16\" text-anchor=\"middle\" id=\"component-2\">AC</text>\r\n  <text x=\"760\" y=\"140\" font-size=\"16\" id=\"component-3\">AC</text>\r\n  <text x=\"760\" y=\"320\" font-size=\"16\" id=\"component-4\">AC</text>\r\n  <text x=\"760\" y=\"500\" font-size=\"16\" id=\"component-5\">AC</text>\r\n\r\n</svg>\n', 'svg', 'direct', 'Designer', '2026-03-12 10:48:35', 1);

-- --------------------------------------------------------

--
-- Table structure for table `blueprint_components`
--

CREATE TABLE `blueprint_components` (
  `plan_id` varchar(96) NOT NULL,
  `zone_id` varchar(190) NOT NULL,
  `name` varchar(255) NOT NULL,
  `type` varchar(120) NOT NULL,
  `description` text DEFAULT NULL,
  `component_id` varchar(190) NOT NULL DEFAULT '',
  `status` varchar(40) NOT NULL DEFAULT 'open',
  `main_point` text DEFAULT NULL,
  `updated_by` varchar(120) NOT NULL DEFAULT 'designer',
  `updated_at` datetime NOT NULL,
  `components_json` longtext DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `blueprint_components`
--

INSERT INTO `blueprint_components` (`plan_id`, `zone_id`, `name`, `type`, `description`, `component_id`, `status`, `main_point`, `updated_by`, `updated_at`, `components_json`) VALUES
('plan-20260312104835-356199a7', '', '', '', NULL, '', 'open', NULL, 'Designer', '2026-03-12 10:49:17', '{\n    \"room-boundary\": {\n        \"name\": \"Room Boundary\",\n        \"type\": \"Layout\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"ac-top-1\": {\n        \"name\": \"Top AC Unit 1\",\n        \"type\": \"AC\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"ac-top-2\": {\n        \"name\": \"Top AC Unit 2\",\n        \"type\": \"AC\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"ac-right-1\": {\n        \"name\": \"Right AC Unit 1\",\n        \"type\": \"AC\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"ac-right-2\": {\n        \"name\": \"Right AC Unit 2\",\n        \"type\": \"AC\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"ac-right-3\": {\n        \"name\": \"Right AC Unit 3\",\n        \"type\": \"AC\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"ac-bottom-1\": {\n        \"name\": \"Bottom AC Unit\",\n        \"type\": \"AC\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"light-r1-1\": {\n        \"name\": \"Light Row 1, Unit 1\",\n        \"type\": \"Lights\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"light-r1-2\": {\n        \"name\": \"Light Row 1, Unit 2\",\n        \"type\": \"Lights\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"light-r1-3\": {\n        \"name\": \"Light Row 1, Unit 3\",\n        \"type\": \"Lights\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"light-r2-1\": {\n        \"name\": \"Light Row 2, Unit 1\",\n        \"type\": \"Lights\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"light-r2-2\": {\n        \"name\": \"Light Row 2, Unit 2\",\n        \"type\": \"Lights\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"light-r2-3\": {\n        \"name\": \"Light Row 2, Unit 3\",\n        \"type\": \"Lights\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"light-r3-1\": {\n        \"name\": \"Light Row 3, Unit 1\",\n        \"type\": \"Lights\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"light-r3-2\": {\n        \"name\": \"Light Row 3, Unit 2\",\n        \"type\": \"Lights\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"light-r3-3\": {\n        \"name\": \"Light Row 3, Unit 3\",\n        \"type\": \"Lights\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"component-1\": {\n        \"name\": \"Component 1\",\n        \"type\": \"Layout\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"component-2\": {\n        \"name\": \"Component 2\",\n        \"type\": \"Label\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"component-3\": {\n        \"name\": \"Component 3\",\n        \"type\": \"Label\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"component-4\": {\n        \"name\": \"Component 4\",\n        \"type\": \"Label\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    },\n    \"component-5\": {\n        \"name\": \"Component 5\",\n        \"type\": \"Label\",\n        \"description\": \"\",\n        \"component_id\": \"\",\n        \"main_point\": \"\",\n        \"status\": \"open\"\n    }\n}');

-- --------------------------------------------------------

--
-- Table structure for table `tickets`
--

CREATE TABLE `tickets` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `student_id` int(11) DEFAULT NULL,
  `title` varchar(255) DEFAULT NULL,
  `description` text DEFAULT NULL,
  `assigned_to` int(11) DEFAULT NULL,
  `assigned_role` enum('technician','designer') DEFAULT NULL,
  `status` enum('open','in_progress','resolved','closed') DEFAULT 'open',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `tickets`
--

INSERT INTO `tickets` (`id`, `student_id`, `title`, `description`, `assigned_to`, `assigned_role`, `status`, `created_at`) VALUES
(13, 15, 'Fault Report: Top AC Unit 2', 'Plan ID: plan-20260312104835-356199a7\nComponent ID: ac-top-2\nComponent: Top AC Unit 2\nType: AC\nReported via classroom plan.\n\nFault Description:\n1dw\n\nTechnician Update (2026-03-15 17:52:56): Status changed to resolved.\n\nTechnician Update (2026-03-15 17:53:03): Status changed to in_progress.', 3, 'technician', 'in_progress', '2026-03-15 16:51:35');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `name` varchar(100) DEFAULT NULL,
  `email` varchar(150) DEFAULT NULL,
  `password` varchar(255) DEFAULT NULL,
  `role` enum('admin','technician','designer','student') DEFAULT 'student',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Admin', 'admin@gmail.com', '$2y$10$tOaZKzn4/y/.E6SQglm/deA9CQFR2t0wFWhE3HslV2wxy.GqbIZGa', 'admin', '2026-03-05 04:14:41'),
(2, 'Designer', 'designer@gmail.com', '$2y$10$IEyCld6ZN8.mLqrRm4goFeUustj24gOR09/BMfG5WbYeCSICs1m3S', 'designer', '2026-03-05 04:20:27'),
(3, 'Technician', 'technician@gmail.com', '$2y$10$4dbshsOKNOYvCQMZKpadeOqV9y/HA9C5B43IeQZCvmKo7QKymBZSS', 'technician', '2026-03-05 04:21:05'),
(14, 'ak', 'ak@gmail.com', '$2y$10$rqzeMDZ7xCWMURb17TX5g.8MZCllZ4lLFho7rM99YxBYP5TWuOpXi', 'student', '2026-03-12 09:56:45'),
(15, 'selva', 'selva007@gmail.com', '$2y$10$w6JibFs8Z.FmfCf5Uw8T7uqRGAZ8e7G.ZmkxpS28xph52jkiWtrHy', 'student', '2026-03-12 13:46:13');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `blueprints`
--
ALTER TABLE `blueprints`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `blueprint_components`
--
ALTER TABLE `blueprint_components`
  ADD PRIMARY KEY (`plan_id`,`zone_id`),
  ADD KEY `idx_blueprint_components_plan_id` (`plan_id`);

--
-- Indexes for table `tickets`
--
ALTER TABLE `tickets`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
