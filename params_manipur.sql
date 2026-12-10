-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Dec 04, 2026 at 01:39 PM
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
-- Database: `manipur`
--

-- --------------------------------------------------------

--
-- Table structure for table `params`
--

CREATE TABLE `params` (
  `name` varchar(100) NOT NULL,
  `value` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `params`
--

INSERT INTO `params` (`name`, `value`) VALUES
('From', 'MLSP'),
('GS_AUTH_URL', 'https://kerala.pmgatishakti.gov.in/PMGatishaktiApiService/authenticate'),
('GS_DISTANCE_URL', 'https://kerala.pmgatishakti.gov.in/PMGatishaktiApiService/dfpdapi/roaddistance'),
('GS_PASSWORD', 'W9Vtb8WKkt3'),
('GS_USERNAME', 'DFPD_C'),
('Quantity_Warehouse', '100'),
('state_name', 'Manipur'),
('To', 'FPS'),
('UNREACHABLE_KM', '50000'),
('commodity2', 'Rice'),
('FLASK_PORT', '6029'),
('From1', 'Buffer Warehouse'),
('To1', 'MLSP'),
('GS_TIMEOUT', '240'),
('GS_BATCH_SIZE', '1000'),
('MAX_DIST_KM', '2000'),
('GS_TOKEN_VALIDITY', '600'),
('GS_WORKERS', '8'),
('DB_TABLE', 'distance_cache_manipur'),
('COORD_DECIMALS', '4'),
('DB_LOOKUP_CHUNK', '500'),
('DB_SAVE_CHUNK', '5000'),
('WH_Used_Baseline', '170'),
('FPS_Used_Baseline', '17228'),
('Demand_Baseline', '1079950'),
('Total_QKM_Baseline', '15980040'),
('Average_Distance_Baseline', '14.8'),
('WH_Used_Inter_Baseline1', '121'),
('FPS_Used_Inter_Baseline1', '169'),
('Demand_Inter_Baseline1', '1079950'),
('Total_QKM_Inter_Baseline1', '134292852'),
('Average_Distance_Inter_Baseline1', '142.4'),
('DB_TABLE1', 'distance_cache_manipur_leg1'),
('COMMODITY_FRICE', 'FRice');
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
