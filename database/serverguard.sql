-- phpMyAdmin SQL Dump
-- version 5.2.3
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 22, 2026 at 03:07 AM
-- Server version: 10.11.19-MariaDB
-- PHP Version: 8.3.37

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `serverguard`
--

-- --------------------------------------------------------

--
-- Table structure for table `access_logs`
--

CREATE TABLE `access_logs` (
  `id` int(11) NOT NULL,
  `person_name` varchar(150) NOT NULL,
  `action` enum('เข้า','ออก') NOT NULL,
  `purpose` varchar(255) DEFAULT '',
  `logged_at` datetime NOT NULL,
  `exit_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `username` varchar(60) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `display_name` varchar(100) NOT NULL DEFAULT '',
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `username`, `password_hash`, `display_name`, `role`, `is_active`, `created_at`) VALUES
(1, 'admin', '$2y$10$0e6n1FT3944QtvabG0uJruU0FmZxOUjLcZl29EmOajD.4U1Y8IJ6u', 'Admin', 'admin', 1, '2026-12-21 07:45:52');

-- --------------------------------------------------------

--
-- Table structure for table `alerts`
--

CREATE TABLE `alerts` (
  `id` int(11) NOT NULL,
  `type` varchar(60) NOT NULL,
  `message` varchar(255) NOT NULL,
  `status` enum('เปิด','ปิดแล้ว') NOT NULL DEFAULT 'เปิด',
  `created_at` datetime NOT NULL,
  `resolved_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `daily_checks`
--

CREATE TABLE `daily_checks` (
  `id` bigint(20) NOT NULL,
  `check_date` date NOT NULL,
  `item_key` varchar(60) NOT NULL,
  `item_label` varchar(150) NOT NULL,
  `result` enum('ผ่าน','ไม่ผ่าน','ไม่เกี่ยวข้อง') NOT NULL,
  `note` varchar(500) DEFAULT '',
  `checked_by` varchar(150) NOT NULL DEFAULT 'Administrator',
  `checked_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Table structure for table `extinguishers`
--

CREATE TABLE `extinguishers` (
  `id` int(11) NOT NULL,
  `code` varchar(50) NOT NULL,
  `location` varchar(150) NOT NULL,
  `condition_status` enum('พร้อมใช้งาน','ต้องตรวจสอบ','ไม่พร้อมใช้งาน') NOT NULL,
  `expiry_date` date DEFAULT NULL,
  `note` text DEFAULT NULL,
  `checked_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `extinguishers`
--

INSERT INTO `extinguishers` (`id`, `code`, `location`, `condition_status`, `expiry_date`, `note`, `checked_at`) VALUES
(1, 'FE-001', 'หน้าห้อง Server', 'พร้อมใช้งาน', '2027-12-21', 'ข้อมูลตัวอย่าง ต้องตรวจสอบกับถังจริง', '2026-12-21 14:45:52');

-- --------------------------------------------------------

--
-- Table structure for table `sensor_readings`
--

CREATE TABLE `sensor_readings` (
  `id` bigint(20) NOT NULL,
  `temperature` decimal(5,1) NOT NULL,
  `humidity` decimal(5,1) NOT NULL,
  `smoke` tinyint(1) NOT NULL DEFAULT 0,
  `water_leak` tinyint(1) NOT NULL DEFAULT 0,
  `door` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sensor_readings`
--

INSERT INTO `sensor_readings` (`id`, `temperature`, `humidity`, `smoke`, `water_leak`, `door`, `created_at`) VALUES
(1, 22.5, 45.0, 0, 0, 0, '2026-12-21 14:45:52');

-- --------------------------------------------------------

--
-- Table structure for table `sensor_state`
--

CREATE TABLE `sensor_state` (
  `id` tinyint(4) NOT NULL,
  `door` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `sensor_state`
--

INSERT INTO `sensor_state` (`id`, `door`) VALUES
(1, 0);

-- --------------------------------------------------------

--
-- Table structure for table `user_permissions`
--

CREATE TABLE `user_permissions` (
  `user_id` int(11) NOT NULL,
  `menu` varchar(30) NOT NULL,
  `can_view` tinyint(1) NOT NULL DEFAULT 0,
  `can_edit` tinyint(1) NOT NULL DEFAULT 0
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- --------------------------------------------------------

--
-- Stand-in structure for view `user_summary`
-- (See below for the actual view)
--
CREATE TABLE `user_summary` (
`username` varchar(60)
,`display_name` varchar(100)
,`role` enum('admin','user')
,`can_edit_menus` mediumtext
,`view_only_menus` mediumtext
);

--
-- Indexes for dumped tables
--

--
-- Indexes for table `access_logs`
--
ALTER TABLE `access_logs`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `alerts`
--
ALTER TABLE `alerts`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `daily_checks`
--
ALTER TABLE `daily_checks`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_daily_item` (`check_date`,`item_key`),
  ADD KEY `idx_daily_date` (`check_date`);

--
-- Indexes for table `extinguishers`
--
ALTER TABLE `extinguishers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `sensor_readings`
--
ALTER TABLE `sensor_readings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_sensor_created` (`created_at`);

--
-- Indexes for table `sensor_state`
--
ALTER TABLE `sensor_state`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD PRIMARY KEY (`user_id`,`menu`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `access_logs`
--
ALTER TABLE `access_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `alerts`
--
ALTER TABLE `alerts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `daily_checks`
--
ALTER TABLE `daily_checks`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `extinguishers`
--
ALTER TABLE `extinguishers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `sensor_readings`
--
ALTER TABLE `sensor_readings`
  MODIFY `id` bigint(20) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

-- --------------------------------------------------------

--
-- Structure for view `user_summary`
--
DROP TABLE IF EXISTS `user_summary`;

CREATE ALGORITHM=UNDEFINED DEFINER=`root`@`localhost` SQL SECURITY DEFINER VIEW `user_summary`  AS SELECT `a`.`username` AS `username`, `a`.`display_name` AS `display_name`, `a`.`role` AS `role`, if(`a`.`role` = 'admin','ทุกเมนู',group_concat(if(`p`.`can_edit` = 1,`p`.`menu`,NULL) separator ', ')) AS `can_edit_menus`, group_concat(if(`p`.`can_view` = 1 and `p`.`can_edit` = 0,`p`.`menu`,NULL) separator ', ') AS `view_only_menus` FROM (`admins` `a` left join `user_permissions` `p` on(`p`.`user_id` = `a`.`id`)) GROUP BY `a`.`id`, `a`.`username`, `a`.`display_name`, `a`.`role` ;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `user_permissions`
--
ALTER TABLE `user_permissions`
  ADD CONSTRAINT `user_permissions_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE;
-- --------------------------------------------------------

--
-- Table structure for table `password_requests` (คำขอเปลี่ยนรหัสผ่าน รอผู้ดูแลระบบอนุมัติ)
--

CREATE TABLE IF NOT EXISTS `password_requests` (
  `id` int(11) NOT NULL AUTO_INCREMENT,
  `user_id` int(11) NOT NULL,
  `new_hash` varchar(255) NOT NULL,
  `status` enum('รออนุมัติ','อนุมัติแล้ว','ปฏิเสธ','ยกเลิก') NOT NULL DEFAULT 'รออนุมัติ',
  `requested_at` datetime NOT NULL,
  `decided_at` datetime DEFAULT NULL,
  `decided_by` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `idx_pwreq_status` (`status`),
  KEY `idx_pwreq_user` (`user_id`),
  CONSTRAINT `fk_pwreq_user` FOREIGN KEY (`user_id`) REFERENCES `admins` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
