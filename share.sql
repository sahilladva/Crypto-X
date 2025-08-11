-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 18, 2025 at 08:13 PM
-- Server version: 10.4.32-MariaDB
-- PHP Version: 8.0.30

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `secure_share`
--

-- --------------------------------------------------------

--
-- Table structure for table `shared_data`
--

CREATE TABLE `shared_data` (
  `id` int(11) NOT NULL,
  `sender_email` varchar(255) NOT NULL,
  `receiver_email` varchar(255) NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `superkey` varchar(255) NOT NULL,
  `max_accesses` int(11) NOT NULL,
  `accesses_used` int(11) DEFAULT 0,
  `message` text DEFAULT NULL,
  `created_at` datetime DEFAULT current_timestamp(),
  `expire_at` datetime NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `shared_data`
--

INSERT INTO `shared_data` (`id`, `sender_email`, `receiver_email`, `file_path`, `superkey`, `max_accesses`, `accesses_used`, `message`, `created_at`, `expire_at`) VALUES
(1, 'sahilladva010@gmail.com', 'let2coden@gmail.com', '6829c1c2604ec_encrypted_message - 2025-05-18T160753.373.json', '15e2b0d3c33891ebb0f1ef609ec419420c20e320ce94c65fbc8c3312448eb225', 3, 3, '5', '2025-05-18 16:47:22', '2025-05-18 16:57:22'),
(2, 'sahilladva010@gmail.com', 'let2coden@gmail.com', '6829c203a3a28_encrypted_message_0.json', 'f7bc63cb70c4fc384337d8fd7a664dabd6f51cc19ef145a8ecf718a4d41034b1', 3, 0, '65', '2025-05-18 16:48:27', '2025-05-18 16:58:27'),
(3, 'sahilladva010@gmail.com', 'let2coden@gmail.com', '6829e521ed122_encrypted_message - 2025-05-18T181424.364.json', '1234564789', 3, 3, 'Yes', '2025-05-18 19:18:17', '2025-05-18 19:28:17'),
(4, 'sahilladva010@gmail.com', 'sahilladva010@gmail.com', '6829f16e59cf3_encrypted_message - 2025-05-18T181424.364.json', 'asdfg', 3, 0, 'a', '2025-05-18 20:10:46', '2025-05-18 20:20:46');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `shared_data`
--
ALTER TABLE `shared_data`
  ADD PRIMARY KEY (`id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `shared_data`
--
ALTER TABLE `shared_data`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
