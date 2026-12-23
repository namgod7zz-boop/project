-- phpMyAdmin SQL Dump
-- version 4.9.1
-- https://www.phpmyadmin.net/
--
-- Host: localhost
-- Generation Time: Dec 23, 2026 at 04:01 PM
-- Server version: 8.0.17
-- PHP Version: 7.3.10

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
SET AUTOCOMMIT = 0;
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `librarysystem`
--

-- --------------------------------------------------------

--
-- Table structure for table `books`
--

CREATE TABLE `books` (
  `id` int(11) NOT NULL,
  `title` varchar(200) NOT NULL,
  `author` varchar(150) DEFAULT NULL,
  `category` varchar(100) DEFAULT NULL,
  `description` text,
  `cover_image` varchar(255) DEFAULT NULL,
  `total_copies` int(11) DEFAULT '1',
  `available_copies` int(11) DEFAULT '1',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP,
  `image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `books`
--

INSERT INTO `books` (`id`, `title`, `author`, `category`, `description`, `cover_image`, `total_copies`, `available_copies`, `created_at`, `image`) VALUES
(1, 'Harry Potter', 'J.K. Rowling', NULL, NULL, NULL, 1, 1, '2026-12-23 15:35:28', 'https://covers.openlibrary.org/b/isbn/9780590353427-L.jpg'),
(2, 'The Little Prince', 'Antoine de Saint-Exupery', NULL, NULL, NULL, 1, 1, '2026-12-23 15:35:28', 'https://covers.openlibrary.org/b/isbn/9780156012195-L.jpg'),
(3, 'Atomic Habits', 'James Clear', NULL, NULL, NULL, 1, 1, '2026-12-23 15:35:28', 'https://covers.openlibrary.org/b/isbn/9780735211292-L.jpg'),
(4, 'The Hobbit', 'J.R.R. Tolkien', NULL, NULL, NULL, 1, 1, '2026-12-23 15:35:28', 'https://covers.openlibrary.org/b/isbn/9780547928227-L.jpg'),
(5, 'The Great Gatsby', 'F. Scott Fitzgerald', NULL, NULL, NULL, 1, 1, '2026-12-23 15:35:28', 'https://covers.openlibrary.org/b/isbn/9780743273565-L.jpg'),
(6, 'Harry Potter', 'J.K. Rowling', 'แฟนตาซี', NULL, 'https://covers.openlibrary.org/b/isbn/9780590353427-L.jpg', 1, 5, '2026-12-23 15:36:53', NULL),
(7, 'The Little Prince', 'Antoine de Saint-Exupery', 'วรรณกรรม', NULL, 'https://covers.openlibrary.org/b/isbn/9780156012195-L.jpg', 1, 5, '2026-12-23 15:36:53', NULL),
(8, 'Atomic Habits', 'James Clear', 'พัฒนาตนเอง', NULL, 'https://covers.openlibrary.org/b/isbn/9780735211292-L.jpg', 1, 5, '2026-12-23 15:36:53', NULL),
(9, 'The Hobbit', 'J.R.R. Tolkien', 'แฟนตาซี', NULL, 'https://covers.openlibrary.org/b/isbn/9780547928227-L.jpg', 1, 5, '2026-12-23 15:36:53', NULL),
(10, 'The Great Gatsby', 'F. Scott Fitzgerald', 'วรรณกรรม', NULL, 'https://covers.openlibrary.org/b/isbn/9780743273565-L.jpg', 1, 1, '2026-12-23 15:36:53', NULL),
(11, 'moodeng', 'mr taro', 'สารคดี', '', 'https://pixabay.com/th/photos/%E0%B8%AE%E0%B8%9B%E0%B9%82%E0%B8%9B-%E0%B8%AE%E0%B8%9B%E0%B9%82%E0%B8%9B%E0%B9%82%E0%B8%9B%E0%B9%80%E0%B8%95%E0%B8%A1%E0%B8%AA-%E0%B8%AA%E0%B8%95%E0%B8%A7-%E0%B8%94-%E0%B8%99%E0%B8%B2%E0%B8%AC%E0%B8%81%E0%B8%B2-515027/', 1, 1, '2026-12-23 15:50:54', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `borrowings`
--

CREATE TABLE `borrowings` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `book_id` int(11) NOT NULL,
  `borrow_date` date NOT NULL,
  `due_date` date NOT NULL,
  `return_date` date DEFAULT NULL,
  `status` enum('borrowed','returned') DEFAULT 'borrowed',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `borrowings`
--

INSERT INTO `borrowings` (`id`, `user_id`, `book_id`, `borrow_date`, `due_date`, `return_date`, `status`, `created_at`) VALUES
(1, 6, 10, '2026-12-23', '2026-12-30', '2026-12-23', 'returned', '2026-12-23 15:37:24'),
(2, 6, 6, '2026-12-23', '2026-12-30', '2026-12-23', 'returned', '2026-12-23 15:44:05'),
(3, 6, 1, '2026-12-23', '2026-12-30', '2026-12-23', 'returned', '2026-12-23 15:49:14');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `fullname` varchar(150) NOT NULL,
  `username` varchar(50) NOT NULL,
  `email` varchar(100) DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('member','admin') DEFAULT 'member',
  `created_at` timestamp NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `fullname`, `username`, `email`, `password`, `role`, `created_at`) VALUES
(6, 'Jerry', 'namgod1', 'namgodx9@gmail.com', '$2y$10$2xvsD6.sKxwAckuIi.UH5uPuJmZ013benOVI6HyBC9Az/AGqlkd6.', 'member', '2026-12-23 14:40:34'),
(8, 'Administrator', 'admin', 'admin@gmail.com', '$2y$10$qqpCO33jqvCoyTulXHIijeO7usEDe6s/R8YX3Xv.0ywdA6AAsxoLy', 'admin', '2026-12-23 14:58:51');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `books`
--
ALTER TABLE `books`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `book_id` (`book_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `username` (`username`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `books`
--
ALTER TABLE `books`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=12;

--
-- AUTO_INCREMENT for table `borrowings`
--
ALTER TABLE `borrowings`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=11;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `borrowings`
--
ALTER TABLE `borrowings`
  ADD CONSTRAINT `borrowings_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `borrowings_ibfk_2` FOREIGN KEY (`book_id`) REFERENCES `books` (`id`);
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
