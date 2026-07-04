-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 06, 2025 at 02:22 AM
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
-- Table structure for table `bookings`
--

CREATE TABLE `bookings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `trainer_name` varchar(100) NOT NULL,
  `specialty` varchar(100) DEFAULT NULL,
  `user_name` varchar(100) NOT NULL,
  `user_email` varchar(100) NOT NULL,
  `booking_date` date NOT NULL,
  `booking_time` varchar(50) NOT NULL,
  `location` varchar(100) DEFAULT 'WorkOutGo Gym',
  `message` text DEFAULT NULL,
  `status` varchar(50) DEFAULT 'confirmed',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `bookings`
--

INSERT INTO `bookings` (`id`, `user_id`, `trainer_name`, `specialty`, `user_name`, `user_email`, `booking_date`, `booking_time`, `location`, `message`, `status`, `created_at`) VALUES
(9, 8, 'Coach Christian Dela Cruz', 'HIIT & Cardio', 'Mike Angelo P. Salamat', 'PaulGarcia@gmail.com', '2025-11-13', '6:00 AM', 'WorkOutGo Gym', '', 'confirmed', '2025-11-05 06:44:53');

-- --------------------------------------------------------

--
-- Table structure for table `classes`
--

CREATE TABLE `classes` (
  `class_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `trainer` varchar(100) NOT NULL,
  `schedule_time` varchar(50) DEFAULT NULL,
  `duration` varchar(50) DEFAULT NULL,
  `max_participants` int(11) DEFAULT 20,
  `category` varchar(50) DEFAULT NULL,
  `level` varchar(50) DEFAULT NULL,
  `location` varchar(100) DEFAULT 'WorkOutGo Gym',
  `description` text DEFAULT NULL,
  `schedule_days` varchar(100) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `classes`
--

INSERT INTO `classes` (`class_id`, `name`, `trainer`, `schedule_time`, `duration`, `max_participants`, `category`, `level`, `location`, `description`, `schedule_days`, `image`, `status`, `created_at`) VALUES
(1, 'Strength Training', 'Coach Mike Johnson', '09:00 AM - 10:00 AM', '1hr', 20, 'Strength', 'Beginner', 'Gym Floor 2', 'Build foundational strength with proper form and technique', 'Fri', 'uploads/classes/class_690b898d5f238.png', 'active', '2025-11-04 16:06:40'),
(3, 'HIIT Cardio', 'Coach Alex Rivera', '06:00 PM - 07:00 PM', '1hr', 20, 'Cardio', 'Intermediate', 'Gym Floor 1', 'High-intensity interval training for maximum fat burn', 'Wed', 'uploads/classes/class_690b893d48cb6.webp', 'active', '2025-11-04 16:06:40'),
(6, 'Powerlifting', 'Coach Mike Johnson', '10:00 AM - 11:00 AM', '1hr', 20, 'Strength', 'Advanced', 'Gym Floor 2', 'Advanced powerlifting techniques - squat, bench, deadlift', 'Sat', 'uploads/classes/class_690b8cc012012.jpg', 'active', '2025-11-04 16:06:40'),
(8, 'Core & Abs', 'Coach Ryan Park', '12:00 PM - 12:30 PM', '1hr', 20, 'Strength', 'Intermediate', 'Studio B', 'Strengthen your core with targeted exercises', 'Fri', 'uploads/classes/class_690b8d9cce1d0.jpeg', 'active', '2025-11-04 16:06:40'),
(22, 'HIIT - Beginner', 'Coach Mark De Leon', '2:00 PM - 3:00 PM', '45 mins', 25, 'HIIT', 'Beginner', 'Fitness Center D', 'Intro to HIIT with low-impact intervals and basic movements. Build endurance, burn calories, and get comfortable with timed circuits.', 'Mon', 'uploads/classes/class_690b853dc9321.jpg', 'active', '2025-11-05 13:30:29'),
(23, 'HIIT - Intermediate', 'Coach Mark De Leon', '4:00 PM - 5:00 PM', '45 mins', 25, 'HIIT', 'Intermediate', 'Fitness Center D', 'Amp up your workout with dynamic intervals, resistance training, and core work. Designed to boost metabolism and improve overall fitness.', 'Wed', 'uploads/classes/class_690b85624521c.jpg', 'active', '2025-11-05 13:30:29'),
(24, 'HIIT - Advanced', 'Coach Mark De Leon', '6:00 PM - 7:00 PM', '45 mins', 20, 'HIIT', 'Advanced', 'Fitness Center D', 'Intense, fast-paced circuits with minimal rest and maximum effort. Expect explosive movements, advanced drills, and serious sweat.', 'Fri', 'uploads/classes/class_690b85756629d.jpg', 'active', '2025-11-05 13:30:29'),
(52, 'Fundamentals', 'Coach Ryan Cruz', '8:00 AM - 9:00 AM', '1hr', 20, 'Boxing', 'Beginner', 'WorkOutGo Gym', 'Learn the fundamentals of boxing including stance, footwork, and basic punches. Perfect for newcomers looking to build confidence, coordination, and cardio fitness.', 'Mon, Thu', 'uploads/classes/class_690b87b506530.jpg', 'active', '2025-11-05 17:20:53'),
(53, 'Build Foundation', 'Coach Ryan Cruz', '10:00 AM - 11:00 AM', '1hr', 20, 'Boxing', 'Intermediate', 'WorkOutGo Gym', 'Build on your foundation with combinations, defensive techniques, and partner drills. This class increases intensity and introduces light sparring for skill development.', 'Tue, Fri', 'uploads/classes/class_690b87c49d3e2.jpg', 'active', '2025-11-05 17:20:53'),
(54, 'Advance Sparring Class', 'Coach Ryan Cruz', '12:00 PM - 1:00 PM', '1hr', 20, 'Boxing', 'Advanced', 'WorkOutGo Gym', 'Designed for experienced boxers, this class focuses on advanced sparring, conditioning, and tactical training. Push your limits and refine your competitive edge.', 'Wed, Sat', 'uploads/classes/class_690b87d4c19e4.jpg', 'active', '2025-11-05 17:20:53'),
(55, 'Basic Dance', 'Coach Mia Santos', '2:00 PM - 3:00 PM', '1hr', 25, 'Dancing', 'Beginner', 'WorkOutGo Gym', 'A fun and energetic class introducing basic dance steps, rhythm, and movement. Great for those new to dance or looking for a light cardio workout with music.', 'Mon, Fri', 'uploads/classes/class_690b885903a05.jpg', 'active', '2025-11-05 17:20:53'),
(56, 'Complex Choreography', 'Coach Mia Santos', '4:00 PM - 5:00 PM', '1hr', 25, 'Dancing', 'Intermediate', 'WorkOutGo Gym', 'Explore more complex choreography and styles like hip-hop, jazz, and Latin fusion. Improve coordination, musicality, and performance skills.', 'Tue, Sat', 'uploads/classes/class_690b887539e7d.jpg', 'active', '2025-11-05 17:20:53'),
(57, 'High Energy Choreography', 'Coach Mia Santos', '6:00 PM - 7:00 PM', '1hr', 25, 'Dancing', 'Advanced', 'WorkOutGo Gym', 'High-energy routines with intricate choreography and performance techniques. Ideal for dancers with experience who want to challenge themselves and master stage presence.', 'Wed, Thu', 'uploads/classes/class_690b88dd0f9f0.jpg', 'active', '2025-11-05 17:20:53'),
(58, 'Yoga Fundamentals', 'Coach Liza Ramos', '8:00 AM - 9:00 AM', '1hr', 20, 'Yoga', 'Beginner', 'WorkOutGo Gym', 'Gentle introduction to yoga postures, breathing techniques, and mindfulness. Ideal for stress relief, flexibility, and building a calm foundation.', 'Tue, Fri', 'uploads/classes/class_690b8af591be7.jpg', 'active', '2025-11-05 17:35:19'),
(59, 'Yoga Flow', 'Coach Liza Ramos', '10:00 AM - 11:00 AM', '1hr', 20, 'Yoga', 'Intermediate', 'WorkOutGo Gym', 'Deepen your practice with flow sequences, balance poses, and breath control. This class enhances strength, flexibility, and mental focus.', 'Wed, Sat', 'uploads/classes/class_690b8b0dc9066.jpg', 'active', '2025-11-05 17:35:19'),
(60, 'Yoga Mastery', 'Coach Liza Ramos', '12:00 PM - 1:00 PM', '1hr', 20, 'Yoga', 'Advanced', 'WorkOutGo Gym', 'A challenging class featuring advanced asanas, inversions, and meditative techniques. Perfect for seasoned yogis seeking growth in both body and spirit.', 'Mon, Thu', 'uploads/classes/class_690b8b1b6ec4b.jpg', 'active', '2025-11-05 17:35:19'),
(61, 'Cardio Blast', 'Coach Marcus Lee', '6:00 AM - 7:00 AM', '1hr', 25, 'Cardio', 'Beginner', 'WorkOutGo Gym', 'High-energy cardio workout designed to boost your heart rate and endurance. Perfect for beginners looking to improve cardiovascular fitness with fun, motivating music and simple movements.', 'Mon, Wed', 'uploads/classes/class_690b8e6d969cf.jpg', 'active', '2025-11-05 17:48:36'),
(62, 'Cardio Extreme', 'Coach Marcus Lee', '6:30 PM - 7:30 PM', '1hr', 25, 'Cardio', 'Advanced', 'WorkOutGo Gym', 'Intense cardio training combining running, jumping, and agility drills. This high-intensity class is perfect for experienced fitness enthusiasts ready to push their limits and maximize calorie burn.', 'Tue, Thu, Sat', 'uploads/classes/class_690b8e5b882dd.jpg', 'active', '2025-11-05 17:48:36');

-- --------------------------------------------------------

--
-- Table structure for table `inquiries`
--

CREATE TABLE `inquiries` (
  `inquiry_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `subject` varchar(200) DEFAULT NULL,
  `message` text NOT NULL,
  `status` enum('new','read','replied','archived') DEFAULT 'new',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `replied_at` timestamp NULL DEFAULT NULL,
  `admin_reply` text DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `inquiries`
--

INSERT INTO `inquiries` (`inquiry_id`, `name`, `email`, `subject`, `message`, `status`, `created_at`, `replied_at`, `admin_reply`) VALUES
(1, 'John Doe', 'john.doe@email.com', 'Membership Question', 'Hi, I would like to know more about your premium membership plans. What are the benefits?', 'read', '2025-11-05 19:02:05', NULL, NULL),
(2, 'Jane Smith', 'jane.smith@email.com', 'Class Schedule', 'Are there any yoga classes available on weekends?', 'read', '2025-11-05 17:02:05', NULL, NULL),
(3, 'Mike Johnson', 'mike.j@email.com', 'Personal Training', 'I am interested in booking a personal trainer. How does the process work?', 'read', '2025-11-04 19:02:05', NULL, NULL),
(9, 'Mike Angelo Salamat', 'PaulGarcia@gmail.com', 'OPEN', 'weqweqweqweqwewqewqe', 'replied', '2025-11-05 19:38:48', '2025-11-05 19:39:01', 'asdsadasd');

-- --------------------------------------------------------

--
-- Table structure for table `memberships`
--

CREATE TABLE `memberships` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `plan_type` enum('Basic','Advance','Premium') NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `billing_period` enum('Monthly','Annually') NOT NULL,
  `payment_date` date NOT NULL,
  `start_date` date NOT NULL,
  `end_date` date NOT NULL,
  `status` enum('pending','active','expired','cancelled') DEFAULT 'pending',
  `payment_status` enum('unpaid','paid') DEFAULT 'unpaid',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `memberships`
--

INSERT INTO `memberships` (`id`, `user_id`, `plan_type`, `price`, `billing_period`, `payment_date`, `start_date`, `end_date`, `status`, `payment_status`, `created_at`) VALUES
(7, 11, 'Premium', 13999.00, 'Annually', '2025-11-05', '2025-11-05', '2026-11-05', 'active', 'paid', '2025-11-05 07:06:53'),
(9, 1, 'Premium', 13999.00, 'Annually', '2025-11-07', '2025-11-05', '2026-11-05', 'active', 'paid', '2025-11-05 16:30:22');

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `notification_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `type` enum('membership_approved','membership_cancelled','membership_expired','membership_renewed','payment_confirmed') NOT NULL,
  `title` varchar(255) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`notification_id`, `user_id`, `type`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 1, 'membership_approved', 'Test Notification 🎉', 'This is a test! Your membership has been approved.', 0, '2025-11-05 20:12:01'),
(2, 8, 'membership_approved', 'Membership Approved! 🎉', 'Your membership has been approved and is now active. Welcome to WorkOutGo!', 1, '2025-11-05 20:15:35'),
(3, 8, 'membership_approved', 'Membership Approved! 🎉', 'Your Premium membership has been approved and is now active. Welcome to WorkOutGo!', 1, '2025-11-05 20:21:01'),
(4, 8, 'payment_confirmed', 'Payment Confirmed ✅', 'Your payment for Premium membership has been confirmed. Thank you!', 1, '2025-11-05 20:21:16'),
(5, 8, 'membership_approved', 'Membership Approved! 🎉', 'Your Premium membership has been approved and is now active. Welcome to WorkOutGo!', 1, '2025-11-05 20:24:46'),
(6, 8, 'payment_confirmed', 'Payment Confirmed ✅', 'Your payment for Premium membership has been confirmed. Thank you!', 1, '2025-11-05 20:24:58'),
(7, 8, 'membership_cancelled', 'Membership Removed 🚫', 'Your Premium membership has been removed from our system. If you believe this was done in error, please contact us at WorkOutGo@gmail.com or call 09457336588.', 1, '2025-11-05 20:25:07');

-- --------------------------------------------------------

--
-- Table structure for table `trainers`
--

CREATE TABLE `trainers` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `specialization` varchar(255) NOT NULL,
  `experience` varchar(100) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('active','inactive') DEFAULT 'active',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `trainers`
--

INSERT INTO `trainers` (`id`, `name`, `specialization`, `experience`, `bio`, `image`, `status`, `created_at`) VALUES
(2, 'Coach Mike Salamat', 'Strength & Conditioning', '10+ Years', 'Years of experience in bodybuilding and strength training. Specializes in muscle gain and powerlifting.', 'uploads/trainers/trainer_690a6aa852350.jpg', 'active', '2025-11-04 21:04:30'),
(3, 'Coach Lance Alcantara', 'Yoga & Flexibility', '8+ Years', 'Certified yoga instructor with focus on mindfulness and flexibility. Perfect for stress relief and mobility.', 'uploads/trainers/trainer_690a6ab3327bf.jpg', 'active', '2025-11-04 21:04:30'),
(4, 'Coach Christian Dela Cruz', 'HIIT & Cardio', '7+ Years', 'High-energy trainer specializing in fat loss and cardiovascular endurance. Get ready to sweat!', 'uploads/trainers/trainer_690a6aba17ed5.jpg', 'active', '2025-11-04 21:04:30'),
(5, 'Coach Paul Garcia', 'Nutrition & Weight Loss', '9+ Years', 'Certified nutritionist and personal trainer. Holistic approach to health and sustainable weight management.', 'uploads/trainers/trainer_690a6ac366ff1.jpg', 'active', '2025-11-04 21:04:30'),
(6, 'Coach Justin Esguerra', 'CrossFit & Functional', '6+ Years', 'CrossFit Level 2 certified. Focuses on functional movements and athletic performance enhancement.', 'uploads/trainers/trainer_690a6ad152fba.jpg', 'active', '2025-11-04 21:04:30'),
(7, 'Coach Apollo Padilla', 'Pilates & Core', '5+ Years', 'Pilates expert with emphasis on core strength, posture correction, and injury rehabilitation.', 'uploads/trainers/trainer_690a6ad966ac8.jpg', 'active', '2025-11-04 21:04:30');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `birth_date` date NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `email` varchar(100) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('user','admin') DEFAULT 'user',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_picture` varchar(255) DEFAULT NULL,
  `reset_token` varchar(64) DEFAULT NULL,
  `reset_token_expires` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `birth_date`, `phone`, `address`, `email`, `password`, `role`, `created_at`, `profile_picture`, `reset_token`, `reset_token_expires`) VALUES
(1, 'Mike Angelo Salamat', '2001-02-06', '09672081429', '', 'epicskinko@gmail.com', '$2y$10$7u7O8VwQDHEur/A9avexBeE/aYhXZxZrVAqZ2J6aXFaPYOs3lYBv6', 'user', '2025-10-28 12:26:04', 'uploads/profile_1_1762347598_c18aad5991011c87.jpg', 'f516fee221bbe7203358e98a9402474976dd1ea9b5ebb329f933d8fdad5519ed', '2025-11-06 14:10:03'),
(2, 'Nebor Kun', '2003-01-28', NULL, NULL, 'sdsd@gmail.com', '$2y$10$i5Dx.hZdb1IwWqqBmwKsSe.K/12zeFU4n8eiG9vXCqYQeK4f2cNJq', 'user', '2025-10-28 13:03:04', NULL, NULL, NULL),
(3, 'Paul Garcia', '1995-02-14', NULL, NULL, 'PaulGarcia@gmail.com', '$2y$10$dDdpTRoiaO6GsItzxStJ1OTHbkZ1oq2AI56mwlXGIRC9OIBD3V/vi', 'user', '2025-10-28 14:47:19', NULL, NULL, NULL),
(4, 'Morin', '2005-11-30', NULL, NULL, 'qprrgarcia@tip.edu.ph', '$2y$10$WKmXBJmAfrkITGD9abg.iuNf93OarZdIVSJSpuvRJrWXynEt/jOa.', 'user', '2025-10-30 03:52:40', NULL, NULL, NULL),
(5, 'Mike Angelo Salamat', '2010-01-04', NULL, NULL, 'money@tip.edu.ph', '$2y$10$XRuXWHBBbkbSYAkm9BhfCOBn.f/YNbSDfnTm/RFyZoPZrnjPfosYy', 'user', '2025-11-04 13:24:37', NULL, NULL, NULL),
(7, 'Yoshi KuK', '2008-12-29', '', '', 'yoshikun@gmail.com', '$2y$10$aN/bN.mkKy3yHsazwdJA8ukevir9Ghz3Tw0gvqEr//HZJJTw6/lUK', 'user', '2025-11-04 15:36:28', 'uploads/profile_7_1762270682_b6b68878656144cb.jpg', NULL, NULL),
(8, 'Apoll Pog', '2005-03-08', '09432434245', 'Sta. Cruz, Antipolo, Rizal', 'apollopogi@gmail.com', '$2y$10$M6MLBIHS78q50ZekJhwC/.2UN251BW6h4tO8spTvSIEz6awvB5v9u', 'user', '2025-11-04 18:27:25', 'uploads/profile_8_1762280974_f196f2627b9249a7.jpg', '8b4e03fbedfa0ffc89b495966487c4053ac955399fae7099f43a72094ccfc824', '2025-11-05 14:52:27'),
(9, 'Admin User', '1990-01-01', '09123456789', NULL, 'admin@workoutgo.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '2025-11-04 20:25:42', NULL, NULL, NULL),
(10, 'apdsgdgdf', '2000-02-23', '09667943042', 'Sta. Cruz, Antipolo, Rizal', 'apdsgdgdf@gmail.com', '$2y$10$euV3CWKxwM.9G5aIIG9CzO6YnFzGYdCUvLtXtCZbrbwyxoVQ1KBra', 'user', '2025-11-05 06:27:53', NULL, NULL, NULL),
(11, 'APOLLO PAD', '2004-04-14', '09672081429', 'BRGY. SFGM QC', 'apollo@gmail.com', '$2y$10$y3DK.CWZsB7kW.3ztVZGcOKK50gErVXarYvjNoS4mbZbPg9BWKHsm', 'user', '2025-11-05 07:05:14', 'uploads/profile_11_1762326365_92a63b98b70cec9c.png', NULL, NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_activities`
--

CREATE TABLE `user_activities` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `activity_type` varchar(50) NOT NULL,
  `activity_text` text NOT NULL,
  `icon` varchar(10) DEFAULT '?',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_activities`
--

INSERT INTO `user_activities` (`id`, `user_id`, `activity_type`, `activity_text`, `icon`, `created_at`) VALUES
(2, 7, 'completed', 'Completed Strength Training with Coach Mike', '✅', '2025-11-04 16:52:22'),
(5, 7, 'class_join', 'Joined Morning Yoga with Coach Sarah Chen', '📚', '2025-11-04 17:07:03'),
(6, 7, 'cancelled', 'Left Morning Yoga with Coach Sarah Chen', '❌', '2025-11-04 17:15:11'),
(7, 7, 'class_join', 'Joined HIIT Cardio with Coach Alex Rivera', '📚', '2025-11-04 17:20:12'),
(8, 7, 'class_join', 'Joined Morning Yoga with Coach Sarah Chen', '📚', '2025-11-04 17:20:18'),
(9, 7, 'class_join', 'Joined Powerlifting with Coach Mike Johnson', '📚', '2025-11-04 17:20:45'),
(10, 7, 'cancelled', 'Left HIIT Cardio with Coach Alex Rivera', '❌', '2025-11-04 17:21:04'),
(11, 7, 'booking', 'Booked Strength & Conditioning session with Coach Mike Salamat', '👨‍🏫', '2025-11-04 17:34:09'),
(12, 7, 'booking', 'Booked Yoga & Flexibility session with Coach Lance Alcantara', '👨‍🏫', '2025-11-04 17:34:31'),
(13, 7, 'cancelled', 'Cancelled Yoga & Flexibility with Coach Lance Alcantara', '❌', '2025-11-04 17:34:44'),
(14, 7, 'cancelled', 'Left Morning Yoga with Coach Sarah Chen', '❌', '2025-11-04 17:34:51'),
(15, 7, 'cancelled', 'Cancelled Strength & Conditioning with Coach Mike Salamat', '❌', '2025-11-04 17:34:55'),
(16, 7, 'cancelled', 'Left Powerlifting with Coach Mike Johnson', '❌', '2025-11-04 17:34:59'),
(17, 7, 'class_join', 'Joined Morning Yoga with Coach Sarah Chen', '📚', '2025-11-04 17:42:03'),
(18, 8, 'booking', 'Booked Strength & Conditioning session with Coach Mike Salamat', '👨‍🏫', '2025-11-04 18:28:17'),
(19, 8, 'cancelled', 'Cancelled Strength & Conditioning with Coach Mike Salamat', '❌', '2025-11-04 18:41:24'),
(20, 8, 'goal', 'Set new goal: BOYS', '🎯', '2025-11-04 18:41:42'),
(21, 8, 'class_join', 'Joined Morning Yoga with Coach Sarah Chen', '📚', '2025-11-04 18:42:01'),
(22, 8, 'booking', 'Booked Yoga & Flexibility session with Coach Lance Alcantara', '👨‍🏫', '2025-11-04 18:42:15'),
(23, 8, 'booking', 'Booked tikol, laro session with snickerdoodle', '👨‍🏫', '2025-11-04 20:55:56'),
(24, 8, 'class_join', 'Joined HIIT Cardio with Coach Alex Rivera', '📚', '2025-11-04 21:44:03'),
(25, 8, 'cancelled', 'Cancelled Yoga & Flexibility with Coach Lance Alcantara', '❌', '2025-11-04 21:44:11'),
(26, 8, 'booking', 'Booked Strength & Conditioning session with Coach Mike Salamat', '👨‍🏫', '2025-11-04 21:44:25'),
(27, 8, 'cancelled', 'Cancelled Strength & Conditioning with Coach Mike Salamat', '❌', '2025-11-05 06:31:24'),
(28, 8, 'goal', 'Set new goal: money', '🎯', '2025-11-05 06:33:56'),
(29, 8, 'class_join', 'Joined Strength Training with Coach Mike Johnson', '📚', '2025-11-05 06:34:30'),
(30, 8, 'cancelled', 'Left Strength Training with Coach Mike Johnson', '❌', '2025-11-05 06:34:38'),
(31, 8, 'cancelled', 'Left HIIT Cardio with Coach Alex Rivera', '❌', '2025-11-05 06:34:40'),
(32, 8, 'cancelled', 'Cancelled tikol, laro with snickerdoodle', '❌', '2025-11-05 06:34:43'),
(33, 8, 'cancelled', 'Left rterter with Coach Sarah Chen', '❌', '2025-11-05 06:34:45'),
(34, 8, 'booking', 'Booked CrossFit & Functional session with Coach Justin Esguerra', '👨‍🏫', '2025-11-05 06:44:06'),
(35, 8, 'booking', 'Booked HIIT & Cardio session with Coach Christian Dela Cruz', '👨‍🏫', '2025-11-05 06:44:53'),
(36, 1, 'class_join', 'Joined Boxing - Beginner with Coach Ryan Cruz', '📚', '2025-11-05 13:34:13'),
(37, 1, 'cancelled', 'Left Boxing - Beginner with Coach Ryan Cruz', '❌', '2025-11-05 13:34:18'),
(38, 1, 'class_join', 'Joined Boxing - Intermediate with Coach Ryan Cruz', '📚', '2025-11-05 13:35:27'),
(39, 1, 'class_join', 'Joined Boxing - Beginner with Coach Ryan Cruz', '📚', '2025-11-05 13:35:33'),
(40, 1, 'class_join', 'Joined Boxing - Advanced with Coach Ryan Cruz', '📚', '2025-11-05 13:46:53'),
(41, 1, 'class_join', 'Joined Dancing - Beginner with Coach Mia Santos', '📚', '2025-11-05 13:47:02'),
(42, 1, 'cancelled', 'Left Boxing - Intermediate with Coach Ryan Cruz', '❌', '2025-11-05 13:55:13'),
(43, 1, 'cancelled', 'Left Boxing - Advanced with Coach Ryan Cruz', '❌', '2025-11-05 13:55:16'),
(44, 1, 'cancelled', 'Left Dancing - Beginner with Coach Mia Santos', '❌', '2025-11-05 13:55:19'),
(45, 1, 'cancelled', 'Left Boxing - Beginner with Coach Ryan Cruz', '❌', '2025-11-05 13:55:24'),
(46, 1, 'goal', 'Set new goal: BOYS', '🎯', '2025-11-05 13:55:37'),
(47, 1, 'class_join', 'Joined Boxing - Beginner with Coach Ryan Cruz', '📚', '2025-11-05 13:56:03'),
(48, 1, 'class_join', 'Joined HIIT - Intermediate with Coach Mark De Leon', '📚', '2025-11-05 14:26:52'),
(49, 1, 'booking', 'Booked Strength & Conditioning session with Coach Mike Salamat', '👨‍🏫', '2025-11-05 14:27:10'),
(50, 1, 'cancelled', 'Left HIIT - Intermediate with Coach Mark De Leon', '❌', '2025-11-05 14:50:34'),
(51, 1, 'class_join', 'Joined Boxing - Beginner with Coach Ryan Cruz', '📚', '2025-11-05 14:50:43'),
(52, 1, 'class_join', 'Joined Powerlifting with Coach Mike Johnson', '📚', '2025-11-05 15:04:55'),
(53, 1, 'class_join', 'Joined HIIT - Beginner with Coach Mark De Leon', '📚', '2025-11-05 15:17:23'),
(54, 1, 'class_join', 'Joined HIIT - Intermediate with Coach Mark De Leon', '📚', '2025-11-05 15:51:35'),
(55, 1, 'class_join', 'Joined HIIT - Advanced with Coach Mark De Leon', '📚', '2025-11-05 15:51:51'),
(56, 1, 'class_join', 'Joined Strength Training with Coach Mike Johnson', '📚', '2025-11-05 16:00:12'),
(57, 1, 'class_join', 'Joined Evening Yoga with Coach Lisa Martinez', '📚', '2025-11-05 16:00:27'),
(58, 1, 'class_join', 'Joined HIIT Cardio with Coach Alex Rivera', '📚', '2025-11-05 16:00:36'),
(59, 1, 'cancelled', 'Left Strength Training with Coach Mike Johnson', '❌', '2025-11-05 16:00:54'),
(60, 1, 'cancelled', 'Left HIIT Cardio with Coach Alex Rivera', '❌', '2025-11-05 16:00:56'),
(61, 1, 'cancelled', 'Left Evening Yoga with Coach Lisa Martinez', '❌', '2025-11-05 16:00:59'),
(62, 1, 'cancelled', 'Cancelled Strength & Conditioning with Coach Mike Salamat', '❌', '2025-11-05 16:01:01'),
(63, 8, 'class_join', 'Joined HIIT - Beginner with Coach Mark De Leon', '📚', '2025-11-05 16:08:57'),
(64, 8, 'class_join', 'Joined HIIT - Intermediate with Coach Mark De Leon', '📚', '2025-11-05 16:10:04'),
(65, 8, 'cancelled', 'Cancelled CrossFit & Functional with Coach Justin Esguerra', '❌', '2025-11-05 16:10:23'),
(66, 8, 'class_join', 'Joined Pilates with Coach Emma Davis', '📚', '2025-11-05 16:23:59'),
(67, 8, 'class_join', 'Joined Cardio Extreme with Coach Marcus Lee', '📚', '2025-11-05 18:33:20'),
(68, 8, 'goal', 'Deleted goal: money', '🗑️', '2025-11-05 18:33:40'),
(69, 8, 'goal', 'Deleted goal: BOYS', '🗑️', '2025-11-05 18:33:47'),
(70, 8, 'goal', 'Set new goal: asd', '🎯', '2025-11-05 21:21:53');

-- --------------------------------------------------------

--
-- Table structure for table `user_classes`
--

CREATE TABLE `user_classes` (
  `enrollment_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `class_id` int(11) NOT NULL,
  `status` varchar(50) DEFAULT 'active',
  `enrolled_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_classes`
--

INSERT INTO `user_classes` (`enrollment_id`, `user_id`, `class_id`, `status`, `enrolled_at`) VALUES
(17, 1, 6, 'active', '2025-11-05 15:04:55'),
(18, 1, 22, 'active', '2025-11-05 15:17:23'),
(19, 1, 23, 'active', '2025-11-05 15:51:35'),
(20, 1, 24, 'active', '2025-11-05 15:51:51'),
(24, 8, 22, 'active', '2025-11-05 16:08:57'),
(25, 8, 23, 'active', '2025-11-05 16:10:04'),
(27, 8, 62, 'active', '2025-11-05 18:33:20');

-- --------------------------------------------------------

--
-- Table structure for table `user_goals`
--

CREATE TABLE `user_goals` (
  `goal_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `goal_name` varchar(100) NOT NULL,
  `current_progress` int(11) DEFAULT 0,
  `target` int(11) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `user_goals`
--

INSERT INTO `user_goals` (`goal_id`, `user_id`, `goal_name`, `current_progress`, `target`, `created_at`, `updated_at`) VALUES
(1, 7, 'asd', 20, 45, '2025-11-04 16:38:01', '2025-11-04 16:52:59'),
(4, 1, 'BOYS', 4, 5, '2025-11-05 13:55:37', '2025-11-05 13:55:37'),
(5, 8, 'asd', 8, 20, '2025-11-05 21:21:53', '2025-11-05 21:21:53');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `bookings`
--
ALTER TABLE `bookings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_bookings` (`user_id`,`booking_date`),
  ADD KEY `idx_booking_status` (`status`);

--
-- Indexes for table `classes`
--
ALTER TABLE `classes`
  ADD PRIMARY KEY (`class_id`);

--
-- Indexes for table `inquiries`
--
ALTER TABLE `inquiries`
  ADD PRIMARY KEY (`inquiry_id`),
  ADD KEY `idx_status` (`status`),
  ADD KEY `idx_created` (`created_at`);

--
-- Indexes for table `memberships`
--
ALTER TABLE `memberships`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_status` (`user_id`,`status`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`notification_id`),
  ADD KEY `idx_user_id` (`user_id`),
  ADD KEY `idx_is_read` (`is_read`);

--
-- Indexes for table `trainers`
--
ALTER TABLE `trainers`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_activities`
--
ALTER TABLE `user_activities`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_user_activities` (`user_id`,`created_at`),
  ADD KEY `idx_activity_type` (`activity_type`);

--
-- Indexes for table `user_classes`
--
ALTER TABLE `user_classes`
  ADD PRIMARY KEY (`enrollment_id`),
  ADD UNIQUE KEY `unique_user_class` (`user_id`,`class_id`),
  ADD KEY `class_id` (`class_id`),
  ADD KEY `idx_user_classes` (`user_id`,`class_id`);

--
-- Indexes for table `user_goals`
--
ALTER TABLE `user_goals`
  ADD PRIMARY KEY (`goal_id`),
  ADD KEY `idx_user_goals` (`user_id`,`created_at`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `bookings`
--
ALTER TABLE `bookings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- AUTO_INCREMENT for table `classes`
--
ALTER TABLE `classes`
  MODIFY `class_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `inquiries`
--
ALTER TABLE `inquiries`
  MODIFY `inquiry_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `memberships`
--
ALTER TABLE `memberships`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=15;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `notification_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=8;

--
-- AUTO_INCREMENT for table `trainers`
--
ALTER TABLE `trainers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=9;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `user_activities`
--
ALTER TABLE `user_activities`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=71;

--
-- AUTO_INCREMENT for table `user_classes`
--
ALTER TABLE `user_classes`
  MODIFY `enrollment_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=28;

--
-- AUTO_INCREMENT for table `user_goals`
--
ALTER TABLE `user_goals`
  MODIFY `goal_id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `bookings`
--
ALTER TABLE `bookings`
  ADD CONSTRAINT `bookings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `memberships`
--
ALTER TABLE `memberships`
  ADD CONSTRAINT `memberships_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_activities`
--
ALTER TABLE `user_activities`
  ADD CONSTRAINT `user_activities_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `user_classes`
--
ALTER TABLE `user_classes`
  ADD CONSTRAINT `user_classes_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `user_classes_ibfk_2` FOREIGN KEY (`class_id`) REFERENCES `classes` (`class_id`) ON DELETE CASCADE;

--
-- Constraints for table `user_goals`
--
ALTER TABLE `user_goals`
  ADD CONSTRAINT `user_goals_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
