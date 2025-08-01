-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Aug 01, 2025 at 04:42 AM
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
-- Database: `mrk`
--

-- --------------------------------------------------------

--
-- Table structure for table `chat_conversations`
--

CREATE TABLE `chat_conversations` (
  `conversation_id` int(11) NOT NULL,
  `user1_email` varchar(50) DEFAULT NULL,
  `user1_position` enum('PIC','Supervisor','Admin') DEFAULT NULL,
  `user2_email` varchar(50) DEFAULT NULL,
  `user2_position` enum('PIC','Supervisor','Admin') DEFAULT NULL,
  `last_message` text DEFAULT NULL,
  `last_message_time` datetime DEFAULT NULL,
  `unread_count` int(11) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `equipment`
--

CREATE TABLE `equipment` (
  `equipmentID` int(8) NOT NULL,
  `equipmentName` varchar(50) NOT NULL,
  `equipmentType` varchar(50) NOT NULL,
  `price` double NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `equipment`
--

INSERT INTO `equipment` (`equipmentID`, `equipmentName`, `equipmentType`, `price`) VALUES
(1, 'Water Flow Meter', 'Measurement Tool', 250),
(2, 'Pipe Wrench 24-inch', 'Plumbing Tool', 120.5),
(3, 'Safety Helmet', 'Personal Protective Equipment', 45),
(4, 'Reflective Safety Vest', 'Personal Protective Equipment', 35),
(5, 'PVC Pipe 4-inch', 'Plumbing Material', 25),
(6, 'Ductile Iron Pipe 6-inch', 'Plumbing Material', 340),
(7, 'Ball Valve 2-inch', 'Valve', 65),
(8, 'Gate Valve 6-inch', 'Valve', 280),
(9, 'Submersible Pump', 'Pump Equipment', 980),
(10, 'Pipe Leak Clamp 4-inch', 'Repair Kit', 150),
(11, 'Hydraulic Pipe Cutter', 'Plumbing Tool', 1200),
(12, 'Copper Pipe Fittings Set', 'Plumbing Material', 180),
(13, 'Rubber Gasket', 'Accessory', 12),
(14, 'Water Pressure Gauge', 'Measurement Tool', 80),
(15, 'Pipe Joint Compound', 'Plumbing Material', 25),
(16, 'Heavy Duty Gloves', 'Personal Protective Equipment', 20),
(17, 'High-Visibility Jacket', 'Personal Protective Equipment', 95),
(18, 'Torque Wrench', 'Plumbing Tool', 320),
(19, 'Service Saddle Clamp', 'Repair Kit', 110),
(20, 'Steel Pipe 3-inch', 'Plumbing Material', 150),
(21, 'Fitting', '', 3.8),
(22, 'Traffic Cone', 'Safety Equipment', 28),
(23, 'Warning Sign Board', 'Safety Equipment', 65),
(24, 'Backhoe Maintenance Kit', 'Machinery Kit', 1500),
(25, 'Hose Reel', 'Water Equipment', 220),
(26, 'Portable Generator', 'Power Equipment', 2500),
(27, 'Electric Drill', 'Power Tool', 450),
(28, 'Pipe Locator Device', 'Measurement Tool', 2100),
(29, 'Water Sampling Bottle', 'Testing Equipment', 15),
(30, 'Chlorine Test Kit', 'Testing Equipment', 90),
(31, 'Manhole Cover', 'Infrastructure', 430),
(32, 'Smart Flow Meter', 'Measurement Tool', 890),
(33, 'Mini Pipe Cutter', 'Plumbing Tool', 85),
(34, 'Thread Seal Tape Dispenser', 'Plumbing Tool', 25),
(35, 'Face Shield', 'Personal Protective Equipment', 40),
(36, 'Ear Protection Muff', 'Personal Protective Equipment', 30),
(37, 'HDPE Pipe 2-inch', 'Plumbing Material', 18),
(38, 'CPVC Elbow Fittings', 'Plumbing Material', 9.5),
(39, 'Check Valve 2-inch', 'Valve', 110),
(40, 'Butterfly Valve 8-inch', 'Valve', 420),
(41, 'Centrifugal Pump', 'Pump Equipment', 1350),
(42, 'Booster Pump', 'Pump Equipment', 2450),
(43, 'Emergency Pipe Repair Tape', 'Repair Kit', 45),
(44, 'Compression Coupling Kit', 'Repair Kit', 98),
(45, 'O-Ring Seal', 'Accessory', 3),
(46, 'Pipe Support Bracket', 'Accessory', 14),
(47, 'Concrete Chamber Ring', 'Infrastructure', 370),
(48, 'Valve Chamber Cover', 'Infrastructure', 290),
(49, 'LED Barricade Light', 'Safety Equipment', 55),
(50, 'Safety Harness', 'Safety Equipment', 210),
(51, 'Excavator Service Kit', 'Machinery Kit', 1680),
(52, 'Hydraulic Jack Maintenance Set', 'Machinery Kit', 1150),
(53, 'Water Hose Nozzle Gun', 'Water Equipment', 35),
(54, 'Water Purifier Cartridge', 'Water Equipment', 140),
(55, 'Solar Work Light', 'Power Equipment', 320),
(56, 'Portable Power Station', 'Power Equipment', 1980),
(57, 'Cordless Impact Wrench', 'Power Tool', 680),
(58, 'Angle Grinder 5-inch', 'Power Tool', 220),
(59, 'pH Meter', 'Testing Equipment', 75),
(60, 'Turbidity Tube', 'Testing Equipment', 60),
(61, 'Digital Water Level Sensor', 'Measurement Tool', 540);

-- --------------------------------------------------------

--
-- Table structure for table `login`
--

CREATE TABLE `login` (
  `email` varchar(30) NOT NULL,
  `password` varchar(10) NOT NULL,
  `position` enum('Supervisor','Admin','PIC','') NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `login`
--

INSERT INTO `login` (`email`, `password`, `position`) VALUES
('admin@mrk.com', 'admin123', 'Admin'),
('pic@mrk.com', 'pic123', 'PIC'),
('supervisor@mrk.com', 'super123', 'Supervisor');

-- --------------------------------------------------------

--
-- Table structure for table `order`
--

CREATE TABLE `order` (
  `orderID` int(8) NOT NULL,
  `equipmentID` int(8) NOT NULL,
  `quantity` int(11) NOT NULL,
  `totalPrice` double NOT NULL,
  `picName` varchar(50) NOT NULL,
  `orderDate` date NOT NULL,
  `orderReceive` date NOT NULL,
  `status` varchar(50) NOT NULL,
  `remark` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order`
--

INSERT INTO `order` (`orderID`, `equipmentID`, `quantity`, `totalPrice`, `picName`, `orderDate`, `orderReceive`, `status`, `remark`) VALUES
(0, 1, 1, 250, 'pic@mrk.com', '2025-07-31', '2025-08-07', '', 'in progress'),
(1, 3, 20, 2400, 'Ahmad Zulkarnain', '2025-07-01', '2025-07-05', 'Reject', 'Pending'),
(2, 14, 5, 400, 'Siti Noraini', '2025-07-10', '2025-07-12', 'Approved', 'received'),
(3, 8, 10, 2800, 'Ravi Kumar', '2025-07-20', '2025-07-25', 'Approved', 'in progress'),
(4, 23, 15, 975, 'Lim Wei Jin', '2025-07-28', '2025-08-01', 'received', 'received');

-- --------------------------------------------------------

--
-- Table structure for table `order_equipment`
--

CREATE TABLE `order_equipment` (
  `itemID` int(10) NOT NULL,
  `equipmentID` int(10) NOT NULL,
  `equipmentName` varchar(100) NOT NULL,
  `equipmentType` varchar(100) NOT NULL,
  `price` decimal(10,2) NOT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `remark` varchar(50) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_equipment`
--

INSERT INTO `order_equipment` (`itemID`, `equipmentID`, `equipmentName`, `equipmentType`, `price`, `quantity`, `remark`) VALUES
(2, 1, 'Water Flow Meter', 'Measurement Tool', 250.00, 1, ''),
(1, 6, 'Ductile Iron Pipe 6-inch', 'Plumbing Material', 340.00, 1, 'in progress');

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `userID` int(10) NOT NULL,
  `userName` varchar(50) NOT NULL,
  `noPhone` int(11) NOT NULL,
  `position` enum('Supervisor','Admin','PIC') NOT NULL,
  `address` varchar(200) NOT NULL,
  `email` varchar(50) NOT NULL,
  `password` varchar(10) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`userID`, `userName`, `noPhone`, `position`, `address`, `email`, `password`) VALUES
(1, 'admin01', 123456789, 'Admin', 'No. 1, Admin Street, Shah Alam', 'admin01@example.com', 'admin123'),
(2, 'sv01', 198765432, 'Supervisor', 'No. 2, Supervisor Lane, Klang', 'sv01@example.com', 'sv123'),
(3, 'pic_ali', 172233445, 'PIC', 'No. 3, Jalan PIC, Petaling Jaya', 'ali.pic@example.com', 'picali123'),
(4, 'pic_siti', 185566778, 'PIC', 'No. 4, Lorong PIC, Subang', 'siti.pic@example.com', 'picsiti123'),
(5, 'pic_raj', 116677889, 'PIC', 'No. 5, Taman PIC, Puchong', 'raj.pic@example.com', 'picraj123'),
(7, 'pic_ahmad', 148765432, 'PIC', 'No. 7, Taman Mesra, Kajang', 'ahmad.pic@example.com', 'picahmad12'),
(8, 'pic_danial', 129988776, 'PIC', 'No. 8, Lorong Maju, Gombak', 'danial.pic@example.com', 'picdanial1'),
(9, 'pic_shafiq', 112233445, 'PIC', 'No. 9, Jalan Cempaka, Klang', 'shafiq.pic@example.com', 'picshafiq1'),
(10, 'pic_faiz', 171122334, 'PIC', 'No. 10, Jalan Melur, Setia Alam', 'faiz.pic@example.com', 'picfaiz123');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  ADD PRIMARY KEY (`conversation_id`);

--
-- Indexes for table `equipment`
--
ALTER TABLE `equipment`
  ADD PRIMARY KEY (`equipmentID`) USING BTREE;

--
-- Indexes for table `login`
--
ALTER TABLE `login`
  ADD PRIMARY KEY (`email`);

--
-- Indexes for table `order`
--
ALTER TABLE `order`
  ADD PRIMARY KEY (`orderID`),
  ADD UNIQUE KEY `equipmentID` (`equipmentID`),
  ADD UNIQUE KEY `picName` (`picName`);

--
-- Indexes for table `order_equipment`
--
ALTER TABLE `order_equipment`
  ADD PRIMARY KEY (`equipmentID`),
  ADD UNIQUE KEY `itemID` (`itemID`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`userID`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `chat_conversations`
--
ALTER TABLE `chat_conversations`
  MODIFY `conversation_id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_equipment`
--
ALTER TABLE `order_equipment`
  MODIFY `itemID` int(10) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `order_equipment`
--
ALTER TABLE `order_equipment`
  ADD CONSTRAINT `order_equipment_ibfk_1` FOREIGN KEY (`equipmentID`) REFERENCES `equipment` (`equipmentID`),
  ADD CONSTRAINT `order_equipment_ibfk_equipment` FOREIGN KEY (`equipmentID`) REFERENCES `equipment` (`equipmentID`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
