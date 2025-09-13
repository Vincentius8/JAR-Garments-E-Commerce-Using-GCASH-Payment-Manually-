-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 22, 2025 at 03:48 AM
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
-- Database: `jar`
--

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `id` int(11) NOT NULL,
  `email` varchar(255) NOT NULL,
  `username` varchar(100) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`id`, `email`, `username`, `password_hash`, `created_at`) VALUES
(1, 'Ranzellodor@trimexcolleges.edu.ph', 'zelceu', '$2y$10$.xQ9akmPNHnWg6goYdn1Ze4BtRo/s9qqVKv7X.i3OpO3PlQWtM05.', '2025-05-08 08:28:07'),
(2, 'jvpangilinan0@gmail.com', 'Vincent', '$2y$10$etGoPUcFQIxRR1EtKy7bE.7CeslTwreXSPns3AaLnn/E1tLEojBXS', '2025-05-15 01:21:16');

-- --------------------------------------------------------

--
-- Table structure for table `cart`
--

CREATE TABLE `cart` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `size` enum('S','M','L','XL','XXL') NOT NULL,
  `color` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `added_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `cart`
--

INSERT INTO `cart` (`id`, `customer_id`, `product_id`, `quantity`, `size`, `color`, `price`, `added_at`) VALUES
(27, 1, 4, 1, 'L', '#230075,#000000,#f1f500', 800.00, '2025-05-21 14:51:27'),
(28, 1, 2, 1, 'L', '#3b006b,#9b33f0,#bf78d9', 200.00, '2025-05-21 15:04:57');

-- --------------------------------------------------------

--
-- Table structure for table `customers`
--

CREATE TABLE `customers` (
  `id` int(11) NOT NULL,
  `name` varchar(255) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `contact_no` varchar(50) DEFAULT NULL,
  `gender` enum('male','female','other') DEFAULT 'other',
  `address` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `unit_price` decimal(10,2) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `customers`
--

INSERT INTO `customers` (`id`, `name`, `email`, `password_hash`, `contact_no`, `gender`, `address`, `created_at`, `unit_price`) VALUES
(1, 'Vincent Pangilinan', 'Jv@gmail.com', '$2y$10$ruEtE1/fvYonowl5Vce6ou2wEjoUUPEghthYUY0ibi321TYra0.de', '09197438674', 'male', 'omkiu', '2025-05-08 02:42:55', 0.00);

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `size` enum('S','M','L','XL','XXL') NOT NULL,
  `color` varchar(100) NOT NULL,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_method` enum('cash','gcash') NOT NULL,
  `source_id` varchar(255) DEFAULT NULL,
  `checkout_url` text DEFAULT NULL,
  `order_date` datetime DEFAULT current_timestamp(),
  `due_date` datetime DEFAULT NULL,
  `status` enum('pending','ongoing','completed','cancelled') NOT NULL DEFAULT 'pending',
  `pay_status` enum('pending','paid','failed') DEFAULT 'pending'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `customer_id`, `product_id`, `quantity`, `size`, `color`, `total_amount`, `payment_method`, `source_id`, `checkout_url`, `order_date`, `due_date`, `status`, `pay_status`) VALUES
(11, 1, 1, 100, 'XXL', '#f0dc00,#ffffff,#ffffff', 20000.00, 'cash', NULL, NULL, '2025-05-21 11:39:19', '2025-05-24 00:00:00', 'cancelled', 'failed'),
(12, 1, 2, 1000, 'L', '#6b0000,#f03333,#d97878', 200000.00, 'cash', NULL, NULL, '2025-05-21 11:58:13', '2025-05-24 00:00:00', 'cancelled', 'failed'),
(13, 1, 4, 1000, 'XXL', '#750000,#000000,#f50000', 800000.00, 'cash', NULL, NULL, '2025-05-21 12:01:53', '2025-05-24 00:00:00', 'cancelled', 'failed'),
(14, 1, 3, 100, 'XL', '#00b8f5,#ffffff,#8ceee2', 50000.00, 'cash', NULL, NULL, '2025-05-21 12:10:14', '2025-05-24 00:00:00', 'completed', 'paid'),
(15, 1, 4, 1000, 'XXL', '#750066,#000000,#f50000', 800000.00, 'cash', NULL, NULL, '2025-05-21 12:27:06', '2025-05-24 00:00:00', 'completed', 'paid'),
(16, 1, 2, 1, 'S', '#3b006b,#9b33f0,#bf78d9', 200.00, 'cash', NULL, NULL, '2025-05-21 12:50:30', '2025-05-24 00:00:00', 'cancelled', 'failed'),
(17, 1, 3, 1000, 'M', '#f50062,#ffffff,#ee8cb3', 500000.00, 'cash', NULL, NULL, '2025-05-21 13:12:41', '2025-05-26 00:00:00', 'completed', 'paid'),
(18, 1, 2, 1, 'S', '#3b006b,#9b33f0,#bf78d9', 200.00, 'cash', NULL, NULL, '2025-05-21 13:17:46', '2025-05-24 00:00:00', 'cancelled', 'failed'),
(19, 1, 1, 100, 'L', '#16075f,#ffffff,#ffffff', 20000.00, 'cash', NULL, NULL, '2025-05-21 14:28:23', '2025-05-30 00:00:00', 'cancelled', 'failed'),
(20, 1, 4, 1, 'L', '#230075,#000000,#f1f500', 800.00, 'cash', NULL, NULL, '2025-05-21 14:51:35', '2025-05-24 00:00:00', '', 'paid'),
(21, 1, 4, 1, 'L', '#230075,#000000,#f1f500', 1000.00, 'cash', NULL, NULL, '2025-05-21 15:05:02', '2025-05-24 00:00:00', '', 'paid'),
(22, 1, 2, 1, 'L', '#3b006b,#9b33f0,#bf78d9', 1000.00, 'cash', NULL, NULL, '2025-05-21 15:05:02', '2025-05-24 00:00:00', '', 'paid');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `product_name` varchar(255) NOT NULL,
  `size` enum('S','M','L','XL','XXL') NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `color` varchar(100) NOT NULL,
  `image_url` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`image_url`)),
  `status` enum('available','unavailable') DEFAULT 'available',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `product_name`, `size`, `price`, `color`, `image_url`, `status`, `created_at`) VALUES
(1, 'Tshirt1', 'S', 200.00, '#000000,#ffffff,#ffffff', '[\"uploads\\/1746672449_add_0.png\",\"uploads\\/1746672449_add_1.png\",\"\",\"\"]', 'available', '2025-05-08 02:47:29'),
(2, 'Tshirt2', 'S', 200.00, '#3b006b,#9b33f0,#bf78d9', '[\"uploads\\/1746672516_add_0.png\",\"uploads\\/1746672516_add_1.png\",\"\",\"\"]', 'available', '2025-05-08 02:48:36'),
(3, 'Tshirt3', 'S', 500.00, '#f50062,#ffffff,#ee8cb3', '[\"uploads\\/1746672649_add_0.png\",\"uploads\\/1746672649_add_1.jpg\",\"uploads\\/1746672649_add_2.png\",\"\"]', 'available', '2025-05-08 02:50:49'),
(4, 'Tshirt4', 'S', 800.00, '#230075,#000000,#f1f500', '[\"uploads\\/1746672695_add_0.png\",\"\",\"\",\"\"]', 'available', '2025-05-08 02:51:35');

-- --------------------------------------------------------

--
-- Table structure for table `transactions`
--

CREATE TABLE `transactions` (
  `id` int(11) NOT NULL,
  `customer_id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `transaction_amount` decimal(10,2) NOT NULL,
  `total_qty` int(11) NOT NULL DEFAULT 0,
  `transaction_date` datetime NOT NULL DEFAULT current_timestamp(),
  `payment_method` varchar(100) DEFAULT NULL,
  `status` enum('pending','completed','failed','refunded') DEFAULT 'pending',
  `source_id` varchar(255) DEFAULT NULL,
  `checkout_url` text DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `transactions`
--

INSERT INTO `transactions` (`id`, `customer_id`, `order_id`, `transaction_amount`, `total_qty`, `transaction_date`, `payment_method`, `status`, `source_id`, `checkout_url`, `updated_at`) VALUES
(4, 1, 14, 50000.00, 100, '2025-05-21 12:22:55', '0', 'completed', NULL, NULL, '2025-05-21 04:22:55'),
(5, 1, 15, 800000.00, 1000, '2025-05-21 12:27:18', '0', 'completed', NULL, NULL, '2025-05-21 04:27:18'),
(6, 1, 17, 500000.00, 1000, '2025-05-21 14:27:09', '0', 'completed', NULL, NULL, '2025-05-21 06:27:09');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`),
  ADD UNIQUE KEY `username` (`username`);

--
-- Indexes for table `cart`
--
ALTER TABLE `cart`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `customers`
--
ALTER TABLE `customers`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`);

--
-- Indexes for table `transactions`
--
ALTER TABLE `transactions`
  ADD PRIMARY KEY (`id`),
  ADD KEY `customer_id` (`customer_id`),
  ADD KEY `order_id` (`order_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `admins`
--
ALTER TABLE `admins`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `cart`
--
ALTER TABLE `cart`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=29;

--
-- AUTO_INCREMENT for table `customers`
--
ALTER TABLE `customers`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=23;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `transactions`
--
ALTER TABLE `transactions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=7;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `cart`
--
ALTER TABLE `cart`
  ADD CONSTRAINT `cart_ibfk_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `cart_ibfk_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `transactions`
--
ALTER TABLE `transactions`
  ADD CONSTRAINT `transactions_ibfk_customer` FOREIGN KEY (`customer_id`) REFERENCES `customers` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `transactions_ibfk_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
