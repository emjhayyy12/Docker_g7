-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: May 04, 2026 at 10:29 AM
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
-- Database: `gtlights_g7_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `appointments`
--

CREATE TABLE `appointments` (
  `id` int(11) NOT NULL,
  `appointment_code` varchar(40) NOT NULL,
  `user_id` int(11) NOT NULL,
  `service_type` varchar(100) NOT NULL,
  `customer_name` varchar(150) NOT NULL,
  `customer_email` varchar(150) DEFAULT NULL,
  `customer_phone` varchar(50) NOT NULL,
  `appointment_date` date NOT NULL,
  `appointment_time` time NOT NULL,
  `staff_name` varchar(100) NOT NULL DEFAULT 'Auto Assign',
  `notes` text DEFAULT NULL,
  `admin_notes` text DEFAULT NULL,
  `payment_required` tinyint(1) NOT NULL DEFAULT 0,
  `service_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `deposit_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_status` enum('Not Required','Unpaid','Partial','Paid','Refunded') NOT NULL DEFAULT 'Not Required',
  `payment_method` varchar(80) DEFAULT NULL,
  `online_option` varchar(50) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `payment_account_name` varchar(100) DEFAULT NULL,
  `payment_account_number` varchar(30) DEFAULT NULL,
  `payment_card_last4` varchar(4) DEFAULT NULL,
  `payment_reference` varchar(120) DEFAULT NULL,
  `invoice_no` varchar(60) DEFAULT NULL,
  `status` enum('Pending','Awaiting Payment','Paid','Confirmed','Approved','Completed','Cancelled','Rejected','Rescheduled') NOT NULL DEFAULT 'Pending',
  `rating` int(11) DEFAULT NULL,
  `feedback` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointments`
--

INSERT INTO `appointments` (`id`, `appointment_code`, `user_id`, `service_type`, `customer_name`, `customer_email`, `customer_phone`, `appointment_date`, `appointment_time`, `staff_name`, `notes`, `admin_notes`, `payment_required`, `service_fee`, `deposit_amount`, `payment_status`, `payment_method`, `online_option`, `bank_name`, `payment_account_name`, `payment_account_number`, `payment_card_last4`, `payment_reference`, `invoice_no`, `status`, `rating`, `feedback`, `created_at`, `updated_at`) VALUES
(1, 'APT-20260429-001', 2, 'Free Lighting Consultation', 'Sample User', 'user@gtlights.com', '09171111111', '2026-05-02', '14:00:00', 'GT Staff 1', 'Demo sample booking', NULL, 0, 0.00, 0.00, 'Not Required', 'Not Required', '', '', '', '', '', '', NULL, 'Pending', NULL, NULL, '2026-05-03 03:44:15', NULL),
(2, 'APT-20260429-002', 2, 'Installation Service', 'Sample User', 'user@gtlights.com', '09171111111', '2026-05-03', '10:00:00', 'GT Installation Team', 'Paid service demo', NULL, 1, 1500.00, 500.00, 'Unpaid', 'GCash', 'gcash', '', 'Sample User', '09171111111', '', '09171111111', NULL, 'Awaiting Payment', NULL, NULL, '2026-05-03 03:44:15', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `appointment_payments`
--

CREATE TABLE `appointment_payments` (
  `id` int(11) NOT NULL,
  `appointment_id` int(11) NOT NULL,
  `invoice_no` varchar(60) NOT NULL,
  `payment_type` enum('Full','Deposit') NOT NULL DEFAULT 'Deposit',
  `payment_method` varchar(80) NOT NULL DEFAULT 'GCash',
  `amount_due` decimal(10,2) NOT NULL DEFAULT 0.00,
  `amount_paid` decimal(10,2) NOT NULL DEFAULT 0.00,
  `payment_reference` varchar(120) DEFAULT NULL,
  `payment_status` enum('Pending','Paid','Failed','Refunded') NOT NULL DEFAULT 'Pending',
  `paid_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `appointment_payments`
--

INSERT INTO `appointment_payments` (`id`, `appointment_id`, `invoice_no`, `payment_type`, `payment_method`, `amount_due`, `amount_paid`, `payment_reference`, `payment_status`, `paid_at`, `created_at`) VALUES
(1, 2, 'INV-20260429-DEMO01', 'Deposit', 'GCash', 500.00, 0.00, '', 'Pending', NULL, '2026-05-03 03:44:15');

-- --------------------------------------------------------

--
-- Table structure for table `audit_logs`
--

CREATE TABLE `audit_logs` (
  `id` int(11) NOT NULL,
  `user_id` int(11) DEFAULT NULL,
  `role` varchar(30) NOT NULL DEFAULT 'guest',
  `action` varchar(120) NOT NULL,
  `target_type` varchar(80) DEFAULT NULL,
  `target_id` int(11) DEFAULT NULL,
  `details` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`id`, `name`) VALUES
(5, 'Accessories'),
(2, 'Exhaust'),
(4, 'Exterior'),
(1, 'Headlights'),
(3, 'Interior');

-- --------------------------------------------------------

--
-- Table structure for table `delivery_tracking`
--

CREATE TABLE `delivery_tracking` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `tracking_number` varchar(80) DEFAULT NULL,
  `courier` varchar(100) DEFAULT NULL,
  `current_location` varchar(180) DEFAULT NULL,
  `delivery_status` varchar(80) NOT NULL DEFAULT 'Preparing',
  `remarks` text DEFAULT NULL,
  `updated_by` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NULL DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `login_attempts`
--

CREATE TABLE `login_attempts` (
  `id` int(11) NOT NULL,
  `email` varchar(150) DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `attempt_time` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `title` varchar(150) NOT NULL,
  `message` text NOT NULL,
  `type` varchar(50) NOT NULL DEFAULT 'info',
  `link_url` varchar(255) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `order_id`, `title`, `message`, `type`, `link_url`, `is_read`, `created_at`) VALUES
(1, 1, 1, 'New order received', 'Sample User placed order GTZNA22-260429-DEMO01 with total PHP 3,978.00', 'order', NULL, 1, '2026-05-03 03:44:15'),
(2, 2, 1, 'Order placed', 'Your order GTZNA22-260429-DEMO01 was placed successfully.', 'order', NULL, 0, '2026-05-03 03:44:15'),
(3, 2, 1, 'Order status updated', 'Your order GTZNA22-260429-DEMO01 is now: Delivered', 'order', 'order_details.php?id=1', 0, '2026-05-03 03:45:36'),
(4, 1, 1, 'New refund request', 'Customer requested a refund for order GTZNA22-260429-DEMO01. Reason: Incomplete order', 'refund', 'admin/refunds.php?order_id=1', 1, '2026-05-03 03:46:19');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `order_code` varchar(40) NOT NULL,
  `user_id` int(11) NOT NULL,
  `subtotal_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `delivery_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `protection_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `online_fee` decimal(10,2) NOT NULL DEFAULT 0.00,
  `status` varchar(80) NOT NULL DEFAULT 'Order Placed',
  `cancellation_reason` text DEFAULT NULL,
  `cancellation_requested_at` datetime DEFAULT NULL,
  `cancelled_at` datetime DEFAULT NULL,
  `cancelled_by` enum('user','admin') DEFAULT NULL,
  `cancellation_status` enum('None','Requested','Approved') NOT NULL DEFAULT 'None',
  `refund_status` varchar(30) NOT NULL DEFAULT 'None',
  `archived_by_user` tinyint(1) NOT NULL DEFAULT 0,
  `archived_at` datetime DEFAULT NULL,
  `shipping_address` text NOT NULL,
  `full_name` varchar(150) DEFAULT NULL,
  `contact_number` varchar(50) DEFAULT NULL,
  `street_address` varchar(255) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `payment_method` enum('COD','Online Payment') DEFAULT 'COD',
  `online_option` varchar(50) DEFAULT NULL,
  `bank_name` varchar(100) DEFAULT NULL,
  `payment_reference` varchar(100) DEFAULT NULL,
  `tracking_number` varchar(80) DEFAULT NULL,
  `courier_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `user_id`, `subtotal_amount`, `total_amount`, `delivery_fee`, `protection_fee`, `online_fee`, `status`, `cancellation_reason`, `cancellation_requested_at`, `cancelled_at`, `cancelled_by`, `cancellation_status`, `refund_status`, `archived_by_user`, `archived_at`, `shipping_address`, `full_name`, `contact_number`, `street_address`, `city`, `province`, `zip_code`, `payment_method`, `online_option`, `bank_name`, `payment_reference`, `tracking_number`, `courier_name`, `created_at`) VALUES
(1, 'GTZNA22-260429-DEMO01', 2, 3900.00, 3978.00, 49.00, 29.00, 0.00, 'Delivered', NULL, NULL, NULL, NULL, 'None', 'Pending', 0, NULL, '25 Sample Street, Taguig City, Metro Manila 1630', 'Sample User', '09171111111', 'Sample Street', 'Taguig City', 'Metro Manila', '1630', 'COD', '', NULL, '', NULL, NULL, '2026-05-03 03:44:15');

-- --------------------------------------------------------

--
-- Table structure for table `order_cancellation_logs`
--

CREATE TABLE `order_cancellation_logs` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `cancelled_by` enum('user','admin') NOT NULL DEFAULT 'user',
  `reason` text NOT NULL,
  `old_status` varchar(80) DEFAULT NULL,
  `new_status` varchar(80) NOT NULL DEFAULT 'Cancelled',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_cancellation_logs`
--

INSERT INTO `order_cancellation_logs` (`id`, `order_id`, `user_id`, `cancelled_by`, `reason`, `old_status`, `new_status`, `created_at`) VALUES
(1, 1, 2, 'user', 'WRONG ADDRESS', 'Order Placed', 'Cancelled', '2026-04-29 20:04:33'),
(2, 1, 2, 'user', 'WRONG QUANTITY', 'Out for Delivery', 'Cancelled', '2026-04-29 20:30:39'),
(3, 3, 2, 'user', 'WRONG QUANTITY', 'Seller is Preparing to Ship Your Order', 'Cancelled', '2026-05-03 03:27:39');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `product_name_snapshot` varchar(150) DEFAULT NULL,
  `product_sku_snapshot` varchar(80) DEFAULT NULL,
  `quantity` int(11) NOT NULL DEFAULT 1,
  `unit_price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `line_total` decimal(10,2) NOT NULL DEFAULT 0.00
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name_snapshot`, `product_sku_snapshot`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 1, 'GT LED Headlight Set', 'GT-00001', 1, 3900.00, 3900.00);

-- --------------------------------------------------------

--
-- Table structure for table `order_messages`
--

CREATE TABLE `order_messages` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `sender_id` int(11) NOT NULL,
  `sender_role` enum('user','admin') NOT NULL DEFAULT 'user',
  `message` text NOT NULL,
  `attachment_path` varchar(255) DEFAULT NULL,
  `attachment_type` varchar(80) DEFAULT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `read_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `order_messages`
--

INSERT INTO `order_messages` (`id`, `order_id`, `sender_id`, `sender_role`, `message`, `attachment_path`, `attachment_type`, `is_read`, `read_at`, `created_at`) VALUES
(1, 1, 2, 'user', 'Hello admin, this is my order. Please send updates here.', NULL, NULL, 0, NULL, '2026-05-03 03:44:15'),
(2, 1, 1, 'admin', 'Hi Sample User, your order was received. We will update you once it is packed.', NULL, NULL, 1, NULL, '2026-05-03 03:44:15');

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `sku` varchar(80) DEFAULT NULL,
  `brand` varchar(120) DEFAULT NULL,
  `variant_name` varchar(120) DEFAULT NULL,
  `category_id` int(11) DEFAULT NULL,
  `name` varchar(150) NOT NULL,
  `description` text NOT NULL,
  `price` decimal(10,2) NOT NULL DEFAULT 0.00,
  `discount_price` decimal(10,2) DEFAULT NULL,
  `tax_rate` decimal(5,2) NOT NULL DEFAULT 0.00,
  `purchase_cost` decimal(10,2) NOT NULL DEFAULT 0.00,
  `stock_qty` int(11) NOT NULL DEFAULT 0,
  `min_stock_level` int(11) NOT NULL DEFAULT 0,
  `reorder_point` int(11) NOT NULL DEFAULT 0,
  `backorder_allowed` tinyint(1) NOT NULL DEFAULT 0,
  `estimated_delivery_days` int(11) NOT NULL DEFAULT 3,
  `image_url` varchar(500) DEFAULT 'uploads/default.png',
  `video_url` varchar(500) DEFAULT NULL,
  `status` enum('Active','Draft','Archived') NOT NULL DEFAULT 'Active',
  `supplier_name` varchar(150) DEFAULT NULL,
  `supplier_contact` varchar(150) DEFAULT NULL,
  `lead_time_days` int(11) NOT NULL DEFAULT 0,
  `warehouse_location` varchar(150) DEFAULT NULL,
  `batch_no` varchar(100) DEFAULT NULL,
  `damaged_qty` int(11) NOT NULL DEFAULT 0,
  `returned_qty` int(11) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`id`, `sku`, `brand`, `variant_name`, `category_id`, `name`, `description`, `price`, `discount_price`, `tax_rate`, `purchase_cost`, `stock_qty`, `min_stock_level`, `reorder_point`, `backorder_allowed`, `estimated_delivery_days`, `image_url`, `video_url`, `status`, `supplier_name`, `supplier_contact`, `lead_time_days`, `warehouse_location`, `batch_no`, `damaged_qty`, `returned_qty`, `created_at`, `updated_at`) VALUES
(1, 'GT-00001', 'GT Lights', 'Black Alcantara', 3, 'Alcantara Steering Wheel', 'A premium steering wheel wrapped in high-quality Alcantara material, offering a soft-touch feel and superior grip for better control. It enhances driving comfort by reducing hand fatigue during long drives while giving your interior a sporty and luxurious finish. Designed for both daily driving and performance use, it combines style, durability, and functionality.', 18500.00, 16999.00, 12.00, 12000.00, 499, 25, 50, 1, 3, 'uploads/products/product_1777809339_33fa376a.webp', '', 'Active', 'GT Performance Parts Co', '+63 917 123 4567', 6, 'Main Warehouse A', 'ASW-2026-001', 0, 0, '2026-05-03 03:44:15', '2026-05-03 03:55:39'),
(2, 'GT-00002', 'GM Performance', 'Carbon Fiber Finish', 3, 'Carbon Fiber Spoiler', 'This carbon fiber spoiler is engineered to improve vehicle aerodynamics by increasing downforce and stability, especially at higher speeds. Made from lightweight yet durable materials, it reduces overall weight without compromising strength. It also adds a bold, aggressive look that enhances the car’s exterior styling.', 25000.00, 22500.00, 12.00, 17000.00, 499, 25, 50, 1, 3, 'uploads/products/product_1777809562_f905e19e.webp', '', 'Active', 'AeroTech Components', '+63 918 234 5678', 7, 'Main Warehouse A', 'CFS-2026-002', 0, 0, '2026-05-03 03:44:15', '2026-05-03 03:59:22'),
(3, 'GT-00003', 'Brembo GT', 'Front Kit', 5, 'Ceramic Brake Kit', 'A high-performance ceramic brake kit designed to deliver exceptional stopping power and heat resistance under extreme conditions. It minimizes brake fade, ensures consistent braking performance, and improves overall safety. Ideal for both daily use and high-performance driving, it offers durability and reliability for demanding applications.', 120000.00, 110000.00, 12.00, 85000.00, 499, 25, 50, 1, 3, 'uploads/products/product_1777809670_575bff8a.jpg', '', 'Active', 'Brembo Philippines', '63 920 345 6789', 7, 'Performance Parts Storage', 'CBK-2026-003', 0, 0, '2026-05-03 03:44:15', '2026-05-03 04:01:10'),
(4, 'GT-00004', 'GT Lights', 'White LED', 1, 'GT LED Headlight Set 6', 'A modern LED headlight system that provides bright, clear, and energy-efficient illumination for improved night driving visibility. It enhances road safety by offering a wider and more focused beam pattern. Built for long-lasting performance, it also gives the vehicle a sleek and updated appearance.', 14500.00, 12999.00, 12.00, 9500.00, 499, 25, 50, 1, 3, 'uploads/products/product_1777809770_79636041.jpg', '', 'Active', 'GT Lighting Solutions', '+63 921 456 7890', 7, 'Lighting Warehouse', 'LED-2026-004', 0, 0, '2026-05-03 03:44:15', '2026-05-03 04:02:50'),
(5, 'GT-00005', 'Weissach Style', 'Side Decals', 5, 'GT3 RS Decals', 'A high-quality decal set designed to give your vehicle a sporty and race-inspired appearance. Made from durable exterior-grade materials, it is resistant to fading, weather, and wear. Easy to install and precisely cut, it ensures a clean and professional finish.', 3500.00, 2999.00, 12.00, 1800.00, 499, 25, 50, 1, 2, 'uploads/products/product_1777809877_6a27ef59.jpg', '', 'Active', 'AutoStyle Graphics', '+63 922 567 8901', 7, 'Accessories Section', 'DEC-2026-005', 0, 0, '2026-05-03 03:44:15', '2026-05-03 04:04:37'),
(6, 'GT-00006', 'Sparco', 'Carbon Racing |', 3, 'Racing Bucket Seats', 'Ergonomically designed racing seats that provide maximum support, safety, and comfort during driving. Built with lightweight yet strong materials, they help keep the driver stable during high-speed or aggressive driving. Perfect for performance vehicles, they enhance both interior design and driving experience.', 65000.00, 59999.00, 12.00, 45000.00, 499, 25, 50, 1, 3, 'uploads/products/product_1777809986_f254a50a.jpg', '', 'Active', 'Sparco Distributor PH', '+63 923 678 9012', 7, 'Performance Storage', 'RBS-2026-006', 0, 0, '2026-05-03 04:06:26', '2026-05-03 04:06:26'),
(7, 'GT-00007', 'Porsche Style Lighting', 'LED Matrix', 1, '911 LED Matrix Headlights', 'Advanced LED matrix headlights that deliver powerful and adaptive lighting for improved road visibility. They produce a wider and smoother beam pattern, enhancing safety during night and low-visibility driving conditions. Designed for both performance and style, they give the vehicle a modern and premium look.', 55000.00, 49999.00, 12.00, 38000.00, 499, 25, 50, 1, 3, 'uploads/products/product_1777810072_18ad29d1.jpg', '', 'Active', 'EuroLights Supply', '+63 924 789 0123', 7, 'Lighting Warehouse', 'HLT-2026-007', 0, 0, '2026-05-03 04:07:52', '2026-05-03 04:07:52'),
(8, 'GT-00008', 'Porsche OEM', 'Rear LED Strip', 5, 'Taycan Rear Light Strip', 'A sleek and modern LED rear light strip designed to enhance both visibility and vehicle aesthetics. It provides bright and consistent illumination, improving safety for vehicles behind you. With its clean and premium design, it adds a high-end OEM-style finish to the rear of the vehicle.', 28000.00, 25000.00, 12.00, 19000.00, 499, 25, 50, 1, 3, 'uploads/products/product_1777810156_69ee7534.webp', '', 'Active', 'Porsche Parts Supplier', '+63 925 890 1234', 7, 'OEM Parts Storage', 'TLS-2026-008', 0, 0, '2026-05-03 04:09:16', '2026-05-03 04:09:16'),
(9, 'GT-00009', 'Performance Exhausts', 'Titanium Finish', 5, 'Titanium Exhaust System', 'A high-performance exhaust system made from lightweight titanium, designed to improve airflow and engine efficiency. It reduces overall vehicle weight while delivering a deeper and more aggressive exhaust sound. Built for durability and heat resistance, it is ideal for performance enthusiasts seeking both power and style.', 95000.00, 88000.00, 12.00, 70000.00, 499, 25, 50, 1, 3, 'uploads/products/product_1777810269_7032cb1f.webp', '', 'Active', 'Exhaust Tech Industries', '+63 926 901 2345', 6, 'Exhaust Section', 'TEX-2026-009', 0, 0, '2026-05-03 04:11:09', '2026-05-03 04:11:09');

-- --------------------------------------------------------

--
-- Table structure for table `refunds`
--

CREATE TABLE `refunds` (
  `id` int(11) NOT NULL,
  `order_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `amount` decimal(10,2) NOT NULL DEFAULT 0.00,
  `reason` text DEFAULT NULL,
  `status` enum('Pending','Approved','Rejected','Refunded') NOT NULL DEFAULT 'Pending',
  `processed_by` int(11) DEFAULT NULL,
  `processed_at` datetime DEFAULT NULL,
  `refunded_to_wallet_at` datetime DEFAULT NULL,
  `wallet_transaction_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `refunds`
--

INSERT INTO `refunds` (`id`, `order_id`, `user_id`, `amount`, `reason`, `status`, `processed_by`, `processed_at`, `refunded_to_wallet_at`, `wallet_transaction_id`, `created_at`) VALUES
(1, 1, 2, 3978.00, 'Incomplete order', 'Pending', NULL, NULL, NULL, NULL, '2026-05-03 03:46:19');

-- --------------------------------------------------------

--
-- Table structure for table `reschedule_requests`
--

CREATE TABLE `reschedule_requests` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `user_name` varchar(150) DEFAULT NULL,
  `order_id` int(11) DEFAULT NULL,
  `appointment_id` int(11) DEFAULT NULL,
  `original_schedule` varchar(120) NOT NULL,
  `requested_schedule` varchar(120) NOT NULL,
  `reason` text NOT NULL,
  `status` enum('Pending','Approved','Rejected') NOT NULL DEFAULT 'Pending',
  `admin_remarks` text DEFAULT NULL,
  `date_requested` timestamp NOT NULL DEFAULT current_timestamp(),
  `reviewed_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `reviews`
--

CREATE TABLE `reviews` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` int(11) NOT NULL,
  `comment` text NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `reviews`
--

INSERT INTO `reviews` (`id`, `order_id`, `product_id`, `user_id`, `rating`, `comment`, `created_at`) VALUES
(1, NULL, 1, 2, 5, 'Very bright and clean output. Worth it.', '2026-05-03 03:44:15'),
(2, NULL, 2, 2, 4, 'Good quality and smooth installation.', '2026-05-03 03:44:15'),
(3, NULL, 3, 2, 5, 'Premium feel and comfortable to use.', '2026-05-03 03:44:15'),
(4, 1, 1, 2, 5, 'VERY GOOD', '2026-05-03 03:47:29');

-- --------------------------------------------------------

--
-- Table structure for table `review_media`
--

CREATE TABLE `review_media` (
  `id` int(11) NOT NULL,
  `review_id` int(11) NOT NULL,
  `media_type` enum('image','video') NOT NULL,
  `file_path` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `role_permissions`
--

CREATE TABLE `role_permissions` (
  `id` int(11) NOT NULL,
  `role` varchar(30) NOT NULL,
  `permission` varchar(100) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `system_logs`
--

CREATE TABLE `system_logs` (
  `id` int(11) NOT NULL,
  `level` varchar(30) NOT NULL DEFAULT 'info',
  `message` text NOT NULL,
  `context` text DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_id` int(11) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `full_name` varchar(150) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `role` enum('user','staff','admin') NOT NULL DEFAULT 'user',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `email_verified` tinyint(1) NOT NULL DEFAULT 1,
  `phone` varchar(50) DEFAULT NULL,
  `address` text DEFAULT NULL,
  `house_no` varchar(20) DEFAULT NULL,
  `street_barangay` varchar(200) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `province` varchar(100) DEFAULT NULL,
  `zip_code` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT 'uploads/default.png',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `last_login` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`id`, `full_name`, `email`, `password_hash`, `role`, `is_active`, `email_verified`, `phone`, `address`, `house_no`, `street_barangay`, `city`, `province`, `zip_code`, `profile_image`, `created_at`, `last_login`) VALUES
(1, 'Admin', 'admin@gtlights.com', '$2y$12$JtKrq/HXmvg5Gcc5Ti8pmeSKmK55eccqx8.WouK2Jvr2kL2YrJgEO', 'admin', 1, 1, '09170000000', NULL, '100', 'GT Main Office', 'Quezon City', 'Metro Manila', '1114', 'uploads/default.png', '2026-05-03 03:44:15', NULL),
(2, 'Sample User', 'user@gtlights.com', '$2y$12$JtKrq/HXmvg5Gcc5Ti8pmeSKmK55eccqx8.WouK2Jvr2kL2YrJgEO', 'user', 1, 1, '09171111111', NULL, '25', 'Sample Street', 'Taguig City', 'Metro Manila', '1630', 'uploads/default.png', '2026-05-03 03:44:15', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `user_wallets`
--

CREATE TABLE `user_wallets` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `balance` decimal(10,2) NOT NULL DEFAULT 0.00,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` datetime DEFAULT NULL ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Indexes for dumped tables
--

--
-- Indexes for table `appointments`
--
ALTER TABLE `appointments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `appointment_code` (`appointment_code`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `appointment_code_2` (`appointment_code`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `appointment_payments`
--
ALTER TABLE `appointment_payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `invoice_no` (`invoice_no`),
  ADD KEY `appointment_id` (`appointment_id`),
  ADD KEY `payment_status` (`payment_status`);

--
-- Indexes for table `audit_logs`
--
ALTER TABLE `audit_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `action` (`action`),
  ADD KEY `target_type` (`target_type`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `name` (`name`);

--
-- Indexes for table `delivery_tracking`
--
ALTER TABLE `delivery_tracking`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `login_attempts`
--
ALTER TABLE `login_attempts`
  ADD PRIMARY KEY (`id`),
  ADD KEY `email` (`email`),
  ADD KEY `ip_address` (`ip_address`);

--
-- Indexes for table `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `order_code` (`order_code`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_cancellation_logs`
--
ALTER TABLE `order_cancellation_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indexes for table `order_messages`
--
ALTER TABLE `order_messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `is_read` (`is_read`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD KEY `category_id` (`category_id`);

--
-- Indexes for table `refunds`
--
ALTER TABLE `refunds`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `wallet_transaction_id` (`wallet_transaction_id`);

--
-- Indexes for table `reschedule_requests`
--
ALTER TABLE `reschedule_requests`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `appointment_id` (`appointment_id`),
  ADD KEY `status` (`status`);

--
-- Indexes for table `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD KEY `order_id` (`order_id`),
  ADD KEY `product_id` (`product_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `review_media`
--
ALTER TABLE `review_media`
  ADD PRIMARY KEY (`id`),
  ADD KEY `review_id` (`review_id`);

--
-- Indexes for table `role_permissions`
--
ALTER TABLE `role_permissions`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `role_permission` (`role`,`permission`);

--
-- Indexes for table `system_logs`
--
ALTER TABLE `system_logs`
  ADD PRIMARY KEY (`id`),
  ADD KEY `level` (`level`),
  ADD KEY `user_id` (`user_id`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- Indexes for table `user_wallets`
--
ALTER TABLE `user_wallets`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `user_id` (`user_id`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `appointments`
--
ALTER TABLE `appointments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `appointment_payments`
--
ALTER TABLE `appointment_payments`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `audit_logs`
--
ALTER TABLE `audit_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `delivery_tracking`
--
ALTER TABLE `delivery_tracking`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `login_attempts`
--
ALTER TABLE `login_attempts`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_cancellation_logs`
--
ALTER TABLE `order_cancellation_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `order_messages`
--
ALTER TABLE `order_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=10;

--
-- AUTO_INCREMENT for table `refunds`
--
ALTER TABLE `refunds`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT for table `reschedule_requests`
--
ALTER TABLE `reschedule_requests`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT for table `review_media`
--
ALTER TABLE `review_media`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `role_permissions`
--
ALTER TABLE `role_permissions`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `system_logs`
--
ALTER TABLE `system_logs`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=3;

--
-- AUTO_INCREMENT for table `user_wallets`
--
ALTER TABLE `user_wallets`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `appointments`
--
ALTER TABLE `appointments`
  ADD CONSTRAINT `appointments_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `appointment_payments`
--
ALTER TABLE `appointment_payments`
  ADD CONSTRAINT `appointment_payments_ibfk_1` FOREIGN KEY (`appointment_id`) REFERENCES `appointments` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `delivery_tracking`
--
ALTER TABLE `delivery_tracking`
  ADD CONSTRAINT `delivery_tracking_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `notifications_ibfk_2` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `order_items_ibfk_1` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `order_items_ibfk_2` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
