-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 01, 2025 at 02:24 AM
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
-- Database: `workoutgo_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `birth_date` date NOT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `birth_date`, `email`, `password`, `role`, `created_at`) VALUES
(1, 'Mike Angelo Salamat', '2001-02-06', 'epicskinko@gmail.com', '$2y$10$q/QcP/WgYYCESicSHR4Ay.xM4xxYxS2mxkw2E3/8hf6i0QnnSWLQi', 'user', '2025-10-28 12:26:04'),
(2, 'Nebor Kun', '2003-01-28', 'sdsd@gmail.com', '$2y$10$i5Dx.hZdb1IwWqqBmwKsSe.K/12zeFU4n8eiG9vXCqYQeK4f2cNJq', 'user', '2025-10-28 13:03:04'),
(3, 'Paul Garcia', '1995-02-14', 'PaulGarcia@gmail.com', '$2y$10$dDdpTRoiaO6GsItzxStJ1OTHbkZ1oq2AI56mwlXGIRC9OIBD3V/vi', 'user', '2025-10-28 14:47:19'),
(4, 'Morin', '2005-11-30', 'qprrgarcia@tip.edu.ph', '$2y$10$WKmXBJmAfrkITGD9abg.iuNf93OarZdIVSJSpuvRJrWXynEt/jOa.', 'user', '2025-10-30 03:52:40');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
