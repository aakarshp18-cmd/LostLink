-- ============================================================================
-- LostLink - Campus Lost & Found Portal
-- Database Schema & Sample Data for XAMPP / phpMyAdmin (MySQL / MariaDB)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `lostlink`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `lostlink`;

-- Drop existing tables in reverse dependency order for clean re-import
DROP TABLE IF EXISTS `matches`;
DROP TABLE IF EXISTS `items`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `admin`;

-- ----------------------------------------------------------------------------
-- 1. Users Table (Students)
-- ----------------------------------------------------------------------------
CREATE TABLE `users` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `student_id` VARCHAR(50) NOT NULL,
  `phone` VARCHAR(25) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_users_email` (`email`),
  UNIQUE KEY `uq_users_student_id` (`student_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 2. Items Table (Lost & Found Reports)
-- ----------------------------------------------------------------------------
CREATE TABLE `items` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` INT UNSIGNED NOT NULL,
  `type` ENUM('lost', 'found') NOT NULL,
  `item_name` VARCHAR(150) NOT NULL,
  `category` ENUM('Electronics', 'Documents', 'Accessories', 'Books', 'Clothing', 'Others') NOT NULL,
  `description` TEXT NOT NULL,
  `location` VARCHAR(150) NOT NULL,
  `item_date` DATE NOT NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `contact_info` VARCHAR(150) NOT NULL,
  `status` ENUM('Active', 'Matched', 'Recovered') NOT NULL DEFAULT 'Active',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `idx_items_user` (`user_id`),
  KEY `idx_items_type_status` (`type`, `status`),
  KEY `idx_items_category` (`category`),
  KEY `idx_items_date` (`item_date`),
  CONSTRAINT `fk_items_user`
    FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 3. Matches Table (Suggested Matches between Lost and Found Items)
-- ----------------------------------------------------------------------------
CREATE TABLE `matches` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `lost_item_id` INT UNSIGNED NOT NULL,
  `found_item_id` INT UNSIGNED NOT NULL,
  `match_score` TINYINT UNSIGNED NOT NULL,
  `score_details` VARCHAR(255) DEFAULT NULL,
  `status` ENUM('Suggested', 'Confirmed', 'Dismissed') NOT NULL DEFAULT 'Suggested',
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_match_pair` (`lost_item_id`, `found_item_id`),
  KEY `idx_matches_score` (`match_score`),
  CONSTRAINT `fk_matches_lost_item`
    FOREIGN KEY (`lost_item_id`) REFERENCES `items` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE,
  CONSTRAINT `fk_matches_found_item`
    FOREIGN KEY (`found_item_id`) REFERENCES `items` (`id`)
    ON DELETE CASCADE
    ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ----------------------------------------------------------------------------
-- 4. Admin Table
-- ----------------------------------------------------------------------------
CREATE TABLE `admin` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `username` VARCHAR(50) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `full_name` VARCHAR(100) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_admin_username` (`username`),
  UNIQUE KEY `uq_admin_email` (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- ============================================================================
-- Sample Data
-- Demo Student Password: Student@123
-- Demo Admin Password:   Admin@123
-- ============================================================================

INSERT INTO `users` (`id`, `name`, `email`, `student_id`, `phone`, `password`) VALUES
(1, 'Aarav Sharma', 'aarav.sharma@campus.edu', 'STU2024001', '9876543210', '$2y$12$33vSbWPfawrv8zK7408qwe3H1ptkYzjpwQEv/2nFrTNVCJeWVOULi'),
(2, 'Priya Nair', 'priya.nair@campus.edu', 'STU2024014', '9876501234', '$2y$12$33vSbWPfawrv8zK7408qwe3H1ptkYzjpwQEv/2nFrTNVCJeWVOULi'),
(3, 'Rohan Mehta', 'rohan.mehta@campus.edu', 'STU2024029', '9812345678', '$2y$12$33vSbWPfawrv8zK7408qwe3H1ptkYzjpwQEv/2nFrTNVCJeWVOULi'),
(4, 'Sneha Verma', 'sneha.verma@campus.edu', 'STU2024042', '9898765432', '$2y$12$33vSbWPfawrv8zK7408qwe3H1ptkYzjpwQEv/2nFrTNVCJeWVOULi');

INSERT INTO `admin` (`id`, `username`, `email`, `full_name`, `password`) VALUES
(1, 'admin', 'admin@lostlink.edu', 'Campus Lost & Found Coordinator', '$2y$12$5rotSs8zfOb9G2moP9wEEePKx0DILa178rWIclmtxdBq3s.J8Ktjq');

INSERT INTO `items` (`id`, `user_id`, `type`, `item_name`, `category`, `description`, `location`, `item_date`, `image_path`, `contact_info`, `status`, `created_at`) VALUES
(1, 1, 'lost', 'Black Wallet', 'Accessories', 'Slim black leather bifold wallet containing college metro pass and a few cash bills. Has a small silver zipper inside.', 'College Library', '2026-12-15', NULL, 'aarav.sharma@campus.edu | 9876543210', 'Matched', '2026-12-15 14:20:00'),
(2, 2, 'found', 'Black Wallet', 'Accessories', 'Found a black leather wallet near the 2nd floor reading desks in the library. Handed safe keeping note at front desk.', 'Library', '2026-12-16', NULL, 'priya.nair@campus.edu | 9876501234', 'Matched', '2026-12-16 10:15:00'),
(3, 3, 'lost', 'Dell 65W USB-C Laptop Charger', 'Electronics', 'Black Dell USB-C power adapter with a Velcro cable tie attached near the plug.', 'CS Block Lab 3', '2026-12-14', NULL, 'rohan.mehta@campus.edu | 9812345678', 'Matched', '2026-12-14 16:40:00'),
(4, 4, 'found', 'Dell USB-C Laptop Charger', 'Electronics', 'Found a black Dell laptop charger plugged into the back row socket of Computer Science Lab 3.', 'CS Block', '2026-12-14', NULL, 'sneha.verma@campus.edu | 9898765432', 'Matched', '2026-12-14 18:05:00'),
(5, 2, 'lost', 'Engineering Mathematics Textbook', 'Books', 'Hardcover Higher Engineering Mathematics book by B.S. Grewal with blue sticky notes on chapter 4.', 'Main Auditorium', '2026-12-12', NULL, 'priya.nair@campus.edu | 9876501234', 'Active', '2026-12-12 11:30:00'),
(6, 1, 'found', 'Silver Stainless Steel Water Bottle', 'Others', '1-liter silver insulated flask with a small campus coding club sticker on the side.', 'Campus Cafeteria', '2026-12-16', NULL, 'aarav.sharma@campus.edu | 9876543210', 'Active', '2026-12-16 15:45:00'),
(7, 4, 'lost', 'Student ID Card - Sneha Verma', 'Documents', 'Official campus ID card with blue lanyard dropped while walking from the canteen.', 'Student Center', '2026-12-10', NULL, 'sneha.verma@campus.edu | 9898765432', 'Recovered', '2026-12-10 09:50:00'),
(8, 3, 'found', 'Student ID Card with Blue Lanyard', 'Documents', 'Found a student ID card near the Student Center notice board. Returned safely to the owner.', 'Student Center', '2026-12-10', NULL, 'rohan.mehta@campus.edu | 9812345678', 'Recovered', '2026-12-10 13:10:00'),
(9, 1, 'lost', 'Navy Blue Zip Hoodie', 'Clothing', 'Medium-sized navy blue cotton zip-up hoodie left on the bleachers after evening practice.', 'Sports Complex', '2026-12-13', NULL, 'aarav.sharma@campus.edu | 9876543210', 'Active', '2026-12-13 19:20:00'),
(10, 3, 'found', 'Wireless Earbuds Charging Case', 'Electronics', 'White earbuds charging case found on a bench outside the Physics Lecture Hall.', 'Science Block', '2026-12-17', NULL, 'rohan.mehta@campus.edu | 9812345678', 'Active', '2026-12-17 12:00:00');

INSERT INTO `matches` (`lost_item_id`, `found_item_id`, `match_score`, `score_details`, `status`) VALUES
(1, 2, 95, 'Same Category (30%) · Library Location Match (23%) · 1 Day Apart (17%) · Exact Name Match (25%)', 'Suggested'),
(3, 4, 96, 'Same Category (30%) · CS Block Match (22%) · Same Date (20%) · Strong Name Match (24%)', 'Suggested'),
(7, 8, 92, 'Same Category (30%) · Exact Location (25%) · Same Date (20%) · Similar Name (17%)', 'Confirmed');
