-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 04, 2025 at 02:02 PM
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
-- Database: `pillpal_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `medicines`
--

CREATE TABLE `medicines` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `medicine_name` varchar(100) NOT NULL,
  `dosage` varchar(50) NOT NULL,
  `frequency` varchar(50) NOT NULL,
  `time_of_intake` time NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date DEFAULT NULL,
  `notes` text DEFAULT NULL,
  `reminder_type` enum('alarm','vibration','popup') DEFAULT 'popup',
  `category` enum('tablet','capsule','syrup','injection','others') DEFAULT 'tablet',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medicines`
--

INSERT INTO `medicines` (`id`, `user_id`, `medicine_name`, `dosage`, `frequency`, `time_of_intake`, `start_date`, `end_date`, `notes`, `reminder_type`, `category`, `created_at`, `updated_at`) VALUES
(4, 4, 'paracetamol', '500mg', '2', '21:53:00', '2025-10-22', '2025-10-30', 'hahaha', NULL, 'tablet', '2025-10-22 12:54:00', '2025-10-22 12:54:00');

-- --------------------------------------------------------

--
-- Table structure for table `medicine_times`
--

CREATE TABLE `medicine_times` (
  `id` int(11) NOT NULL,
  `medicine_id` int(11) NOT NULL,
  `medicine_name` varchar(255) NOT NULL,
  `dosage` varchar(100) NOT NULL,
  `frequency` int(11) NOT NULL,
  `category` varchar(50) NOT NULL,
  `intake_time` time NOT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT current_timestamp() ON UPDATE current_timestamp(),
  `status` enum('Pending','Taken','Missed') DEFAULT 'Pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `medicine_times`
--

INSERT INTO `medicine_times` (`id`, `medicine_id`, `medicine_name`, `dosage`, `frequency`, `category`, `intake_time`, `created_at`, `updated_at`, `status`) VALUES
(11, 4, 'paracetamol', '500mg', 2, 'tablet', '23:03:00', '2025-10-22 21:03:40', '2025-10-30 20:30:35', 'Taken'),
(12, 4, 'paracetamol', '500mg', 2, 'tablet', '12:03:00', '2025-10-22 21:03:40', '2025-10-22 21:41:55', 'Missed'),
(13, 4, 'paracetamol', '500mg', 2, 'tablet', '20:48:00', '2025-11-04 20:44:43', '2025-11-04 20:46:36', 'Pending'),
(14, 4, 'paracetamol', '500mg', 2, 'tablet', '21:44:00', '2025-11-04 20:44:43', '2025-11-04 20:44:43', 'Pending');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `user_id` varchar(50) NOT NULL,
  `fullname` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('admin','user') NOT NULL DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `user_id`, `fullname`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'USR0001', 'Administrator', 'admin@gmail.com', '$2y$10$n9wDo7ujfOW/Q2/IP6n3ZOpp650OqeUryYiBrnSRKGuIWE2gwPctq', 'admin', '2025-09-29 12:24:08'),
(3, 'USR0002', 'mark angelo bulauan', 'bulauan.angelo02@gmail.com', '$2y$10$c4y2wdu0J6V2ZU52useAP.usgcybQeoDeFsb75tQFTD/uUJdu6Uyq', 'user', '2025-10-15 05:07:43'),
(4, 'USR0003', 'mark angelo bulauan', 'bulauan.angelo03@gmail.com', '$2y$10$1N3Bg0aMy74S4XPU0cwCxO2Wg2tiXShewECu4ekol1z2naTuMxn9K', 'user', '2025-10-22 12:42:42');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `medicines`
--
ALTER TABLE `medicines`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `medicine_times`
--
ALTER TABLE `medicine_times`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `unique_medicine_time` (`medicine_id`,`intake_time`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `medicines`
--
ALTER TABLE `medicines`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `medicine_times`
--
ALTER TABLE `medicine_times`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `medicines`
--
ALTER TABLE `medicines`
  ADD CONSTRAINT `medicines_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `medicine_times`
--
ALTER TABLE `medicine_times`
  ADD CONSTRAINT `medicine_times_ibfk_1` FOREIGN KEY (`medicine_id`) REFERENCES `medicines` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
