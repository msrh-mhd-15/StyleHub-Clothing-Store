-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Generation Time: Nov 25, 2026 at 07:14 PM
-- Server version: 8.0.46
-- PHP Version: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `stylehub_db`
--

-- --------------------------------------------------------

--
-- Table structure for table `addresses`
--

CREATE TABLE `addresses` (
  `address_id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address_line1` varchar(255) NOT NULL,
  `address_line2` varchar(255) DEFAULT NULL,
  `city` varchar(100) NOT NULL,
  `district` varchar(100) DEFAULT NULL,
  `postal_code` varchar(20) DEFAULT NULL,
  `country` varchar(100) NOT NULL DEFAULT 'Sri Lanka',
  `is_default` tinyint(1) NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

-- --------------------------------------------------------

--
-- Table structure for table `admins`
--

CREATE TABLE `admins` (
  `admin_id` tinyint UNSIGNED NOT NULL DEFAULT '1',
  `admin_slot` tinyint GENERATED ALWAYS AS (1) STORED,
  `admin_name` varchar(100) COLLATE utf8mb4_unicode_ci NOT NULL,
  `email` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `password_hash` varchar(255) COLLATE utf8mb4_unicode_ci NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data for table `admins`
--

INSERT INTO `admins` (`admin_id`, `admin_name`, `email`, `password_hash`, `created_at`, `updated_at`) VALUES
(1, 'StyleHub Administrator', 'admin@stylehub.local', '$2y$10$GQi5xrLBrPM4.BDA8Va0PO0NvEtjV5ChUYgUcyhXB9HvVisnl3ywS', '2026-11-22 11:47:03', '2026-11-22 14:14:12');

-- --------------------------------------------------------

--
-- Table structure for table `categories`
--

CREATE TABLE `categories` (
  `category_id` int UNSIGNED NOT NULL,
  `category_name` varchar(100) NOT NULL,
  `description` text,
  `image_path` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `categories`
--

INSERT INTO `categories` (`category_id`, `category_name`, `description`, `image_path`) VALUES
(1, 'Men', 'Fashion and clothing for men', NULL),
(2, 'Women', 'Fashion and clothing for women', NULL),
(3, 'Kids', 'Clothing for children', NULL),
(4, 'Accessories', 'Fashion accessories', NULL);

-- --------------------------------------------------------

--
-- Table structure for table `contact_messages`
--

CREATE TABLE `contact_messages` (
  `message_id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED DEFAULT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `status` enum('new','read','replied') NOT NULL DEFAULT 'new',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `contact_messages`
--

INSERT INTO `contact_messages` (`message_id`, `user_id`, `full_name`, `email`, `subject`, `message`, `status`, `created_at`) VALUES
(1, 1, 'User 1', 'user001@gmail.com', 'Good Service', 'I really thank for you service. No damages in the product and fast delivery.  Thank you so much StyleHub.', 'replied', '2026-11-21 07:33:51'),
(2, 2, 'Sarah Johnson', 'sarah@example.com', 'Order Delivery Update', 'Hello StyleHub, I placed an order a few days ago and would like to know when it will be delivered. Could you please provide an update? Thank you.', 'new', '2026-11-22 19:34:20'),
(3, 3, 'Emily Fernando', 'emily@example.com', 'Product Size Availability', 'Hi, I am interested in purchasing the women\'s cotton T-shirt. Could you please let me know whether size XL is available in white? Thank you for your help.', 'read', '2026-11-22 19:37:24');

-- --------------------------------------------------------

--
-- Table structure for table `orders`
--

CREATE TABLE `orders` (
  `order_id` int UNSIGNED NOT NULL,
  `user_id` int UNSIGNED NOT NULL,
  `address_id` int UNSIGNED DEFAULT NULL,
  `recipient_name` varchar(100) NOT NULL,
  `delivery_phone` varchar(20) NOT NULL,
  `delivery_address` text NOT NULL,
  `subtotal` decimal(10,2) NOT NULL,
  `shipping_fee` decimal(10,2) NOT NULL DEFAULT '0.00',
  `total_amount` decimal(10,2) NOT NULL,
  `payment_method` enum('COD','DEMO_CARD') NOT NULL,
  `payment_status` enum('pending','paid','failed') NOT NULL DEFAULT 'pending',
  `order_status` enum('pending','confirmed','shipped','delivered','cancelled') NOT NULL DEFAULT 'pending',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Dumping data for table `orders`
--

INSERT INTO `orders` (`order_id`, `user_id`, `address_id`, `recipient_name`, `delivery_phone`, `delivery_address`, `subtotal`, `shipping_fee`, `total_amount`, `payment_method`, `payment_status`, `order_status`, `created_at`) VALUES
(1, 1, NULL, 'User 1', '+94 77 123 4567', '123, abc Road, Colombo, Sri Lanka.', 9700.00, 0.00, 9700.00, 'DEMO_CARD', 'pending', 'confirmed', '2026-11-21 03:48:38'),
(2, 1, NULL, 'User 1', '+94 77 999 4343', '34, RRR Road, Ampara-10, Sri Lanka', 12600.00, 0.00, 12600.00, 'COD', 'pending', 'shipped', '2026-11-22 17:56:24'),
(3, 1, NULL, 'User 1', '+94 77 123 4567', 'YT 12, School Road, Jaffna, Sri Lanka', 11000.00, 0.00, 11000.00, 'COD', 'pending', 'delivered', '2026-11-22 19:03:32'),
(4, 1, NULL, 'User 1', '+94 77 123 4567', 'KKK 11, SS Road, Tokiyo, Japan', 13000.00, 0.00, 13000.00, 'DEMO_CARD', 'pending', 'cancelled', '2026-11-22 19:16:51'),
(5, 1, NULL, 'User 1', '+011 435 6789', '99, GOP Road, Chennai, India', 12600.00, 0.00, 12600.00, 'COD', 'pending', 'pending', '2026-11-22 19:18:56'),
(6, 2, NULL, 'Sarah Johnson', '+94 78 978 6486', 'Uv 42, EER Road, Jiddha, Saudi', 11400.00, 0.00, 11400.00, 'COD', 'pending', 'shipped', '2026-11-22 19:33:45'),
(7, 3, NULL, 'Emily Fernando', '+94 77 999 4343', 'SSS 09, Kal Road, Guraph, Mars', 16100.00, 0.00, 16100.00, 'DEMO_CARD', 'pending', 'confirmed', '2026-11-22 19:36:55');

-- --------------------------------------------------------

--
-- Table structure for table `order_items`
--

CREATE TABLE `order_items` (
  `order_item_id` int UNSIGNED NOT NULL,
  `order_id` int UNSIGNED NOT NULL,
  `variant_id` int UNSIGNED NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `size` varchar(20) NOT NULL,
  `colour` varchar(50) NOT NULL,
  `quantity` int UNSIGNED NOT NULL,
  `unit_price` decimal(10,2) NOT NULL,
  `line_total` decimal(10,2) NOT NULL
) ;

--
-- Dumping data for table `order_items`
--

INSERT INTO `order_items` (`order_item_id`, `order_id`, `variant_id`, `product_name`, `size`, `colour`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 3, 'Classic Cotton T-Shirt', 'L', 'White', 2, 2500.00, 5000.00),
(2, 1, 42, 'Casual Tunic Top', 'S', 'Cream', 1, 2900.00, 2900.00),
(3, 1, 130, 'Classic Fashion Belt', 'L', 'Brown', 1, 1800.00, 1800.00),
(4, 2, 65, 'Kids Party Dress', '4-6Y', 'Pink', 2, 4200.00, 8400.00),
(5, 2, 68, 'Canvas Everyday Backpack', 'One Size', 'Black', 1, 4200.00, 4200.00),
(6, 3, 69, 'Minimal Wristwatch', 'One Size', 'Silver', 2, 5500.00, 11000.00),
(7, 4, 7, 'Kids Casual T-Shirt', '6-8Y', 'Blue', 4, 1800.00, 7200.00),
(8, 4, 75, 'Fashion Hair Accessories Set', 'One Size', 'Brown', 1, 1600.00, 1600.00),
(9, 4, 140, 'Travel Organizer Pouch', 'One Size', 'Olive', 2, 2100.00, 4200.00),
(10, 5, 113, 'Straight Fit Womens Pants', '30', 'Beige', 3, 4200.00, 12600.00),
(11, 6, 139, 'Lightweight Fashion Scarf', 'One Size', 'Blue', 6, 1900.00, 11400.00),
(12, 7, 5, 'Floral Summer Dress', 'M', 'Pink', 1, 4200.00, 4200.00),
(13, 7, 19, 'Cotton Casual Shorts', 'M', 'Beige', 4, 2600.00, 10400.00),
(14, 7, 72, 'Classic Baseball Cap', 'One Size', 'Black', 1, 1500.00, 1500.00);

-- --------------------------------------------------------

--
-- Table structure for table `products`
--

CREATE TABLE `products` (
  `product_id` int UNSIGNED NOT NULL,
  `category_id` int UNSIGNED NOT NULL,
  `product_name` varchar(150) NOT NULL,
  `description` text,
  `base_price` decimal(10,2) NOT NULL,
  `is_featured` tinyint(1) NOT NULL DEFAULT '0',
  `is_active` tinyint(1) NOT NULL DEFAULT '1',
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP
) ;

--
-- Dumping data for table `products`
--

INSERT INTO `products` (`product_id`, `category_id`, `product_name`, `description`, `base_price`, `is_featured`, `is_active`, `created_at`) VALUES
(1, 1, 'Classic Cotton T-Shirt', 'Comfortable cotton T-shirt for everyday wear', 2500.00, 1, 1, '2026-11-04 23:50:14'),
(2, 1, 'Slim Fit Denim Jeans', 'Modern blue denim jeans with a slim fit', 5500.00, 1, 1, '2026-11-04 23:50:14'),
(3, 2, 'Floral Summer Dress', 'Lightweight floral dress for casual occasions', 4200.00, 1, 1, '2026-11-04 23:50:14'),
(4, 2, 'Elegant Ladies Fashion Outfit', 'Stylish blouse for casual and formal wear', 3200.00, 0, 1, '2026-11-04 23:50:14'),
(5, 3, 'Kids Casual T-Shirt', 'Soft and comfortable T-shirt for children', 1800.00, 1, 1, '2026-11-04 23:50:14'),
(6, 4, 'Fashion Handbag', 'Trendy everyday handbag', 3800.00, 0, 1, '2026-11-04 23:50:14'),
(7, 1, 'Oxford Casual Shirt', 'A smart casual Oxford shirt designed for everyday comfort and versatile styling.', 3500.00, 0, 1, '2026-11-16 17:38:31'),
(8, 1, 'Premium Polo T-Shirt', 'A comfortable polo T-shirt with a clean design suitable for casual occasions.', 2800.00, 0, 1, '2026-11-16 17:38:31'),
(9, 1, 'Regular Fit Chinos', 'Versatile regular-fit chinos suitable for casual and smart everyday outfits.', 4500.00, 0, 1, '2026-11-16 17:38:31'),
(10, 1, 'Classic Formal Shirt', 'A classic formal shirt suitable for office wear, meetings and special occasions.', 3900.00, 0, 1, '2026-11-16 17:38:31'),
(11, 1, 'Lightweight Hoodie', 'A lightweight hoodie designed for relaxed everyday wear and comfortable layering.', 5200.00, 0, 1, '2026-11-16 17:38:31'),
(12, 1, 'Casual Cargo Pants', 'Practical casual cargo pants with a relaxed look for everyday activities.', 4800.00, 0, 1, '2026-11-16 17:38:31'),
(13, 1, 'Striped Casual Shirt', 'A modern striped shirt that adds a smart casual touch to your wardrobe.', 3500.00, 0, 1, '2026-11-16 17:38:31'),
(14, 1, 'Slim Fit Trousers', 'Modern slim-fit trousers suitable for smart casual and formal styling.', 4900.00, 0, 1, '2026-11-16 17:38:31'),
(15, 1, 'Classic Denim Jacket', 'A timeless denim jacket designed for casual outfits and versatile layering.', 6500.00, 0, 1, '2026-11-16 17:38:31'),
(16, 1, 'Basic Crew Neck T-Shirt', 'A simple crew-neck T-shirt that works well with everyday casual outfits.', 2200.00, 0, 1, '2026-11-16 17:38:31'),
(17, 1, 'Cotton Casual Shorts', 'Comfortable cotton shorts suitable for relaxed days and warm weather.', 2600.00, 0, 1, '2026-11-16 17:38:31'),
(18, 1, 'Casual Sweatshirt', 'A comfortable sweatshirt with a relaxed fit for everyday casual styling.', 4700.00, 0, 1, '2026-11-16 17:38:31'),
(19, 1, 'Linen Blend Shirt', 'A lightweight linen-blend shirt designed for comfortable warm-weather outfits.', 3600.00, 0, 1, '2026-11-16 17:38:31'),
(22, 2, 'Cotton Everyday Blouse', 'A comfortable cotton blouse for everyday casual and smart outfits.', 3200.00, 0, 1, '2026-11-16 17:48:28'),
(23, 2, 'Printed Midi Dress', 'A stylish printed midi dress suitable for casual outings and special occasions.', 4800.00, 0, 1, '2026-11-16 17:48:28'),
(24, 2, 'High Waist Womens Jeans', 'Modern high-waist denim jeans designed for a comfortable and flattering fit.', 5200.00, 0, 1, '2026-11-16 17:48:28'),
(25, 2, 'Casual Tunic Top', 'A versatile tunic top for relaxed everyday styling.', 2900.00, 0, 1, '2026-11-16 17:48:28'),
(26, 2, 'Linen Wide Leg Trousers', 'Lightweight wide-leg trousers for a relaxed and elegant look.', 4500.00, 0, 1, '2026-11-16 17:48:28'),
(27, 2, 'Pleated Midi Skirt', 'A beautifully styled pleated skirt for casual and semi-formal outfits.', 3800.00, 0, 1, '2026-11-16 17:48:28'),
(28, 2, 'Soft Knit Cardigan', 'A soft and comfortable cardigan for stylish layering.', 4900.00, 0, 1, '2026-11-16 17:48:28'),
(29, 2, 'Everyday Kurti', 'A comfortable everyday kurti with a simple and elegant design.', 3500.00, 0, 1, '2026-11-16 17:48:28'),
(30, 2, 'Floral Maxi Dress', 'A flowing floral maxi dress for summer events and casual occasions.', 5900.00, 0, 1, '2026-11-16 17:48:28'),
(31, 2, 'Classic Button Shirt', 'A classic button-front shirt for professional and casual styling.', 3600.00, 0, 1, '2026-11-16 17:48:28'),
(32, 2, 'Casual Co-ord Set', 'A coordinated two-piece outfit designed for effortless everyday fashion.', 6500.00, 0, 1, '2026-11-16 17:48:28'),
(33, 2, 'Straight Fit Womens Pants', 'Comfortable straight-fit trousers for modern everyday outfits.', 4200.00, 0, 1, '2026-11-16 17:48:28'),
(34, 2, 'Sleeveless Summer Top', 'A lightweight sleeveless top suitable for warm-weather styling.', 2400.00, 0, 1, '2026-11-16 17:48:28'),
(35, 3, 'Boys Polo Shirt', 'A comfortable polo shirt designed for active everyday wear.', 2200.00, 0, 1, '2026-11-16 17:48:28'),
(36, 3, 'Girls Floral Dress', 'A colourful floral dress for parties, family outings and everyday occasions.', 3200.00, 0, 1, '2026-11-16 17:48:28'),
(37, 3, 'Kids Denim Shorts', 'Lightweight denim shorts for comfortable play and casual activities.', 2400.00, 0, 1, '2026-11-16 17:48:28'),
(38, 3, 'Kids Lightweight Hoodie', 'A soft hoodie for comfortable everyday wear and cooler weather.', 3500.00, 0, 1, '2026-11-16 17:48:28'),
(39, 3, 'Kids Cotton Leggings', 'Soft cotton leggings designed for easy movement and everyday comfort.', 1900.00, 0, 1, '2026-11-16 17:48:28'),
(40, 3, 'Kids Printed T-Shirt', 'A playful printed T-shirt for school holidays and casual activities.', 2000.00, 0, 1, '2026-11-16 17:48:28'),
(41, 3, 'Kids Casual Shirt', 'A smart casual shirt for family gatherings and special occasions.', 2700.00, 0, 1, '2026-11-16 17:48:28'),
(42, 3, 'Girls Casual Skirt', 'A comfortable skirt for casual outfits and everyday activities.', 2300.00, 0, 1, '2026-11-16 17:48:28'),
(43, 3, 'Kids Jogger Pants', 'Relaxed jogger pants designed for play, comfort and movement.', 2600.00, 0, 1, '2026-11-16 17:48:28'),
(44, 3, 'Kids Pajama Set', 'A soft two-piece sleepwear set designed for comfortable nights.', 2900.00, 0, 1, '2026-11-16 17:48:28'),
(45, 3, 'Kids Warm Sweater', 'A comfortable sweater for cooler days and casual layering.', 3400.00, 0, 1, '2026-11-16 17:48:28'),
(46, 3, 'Kids Denim Jacket', 'A casual denim jacket for stylish everyday outfits.', 3900.00, 0, 1, '2026-11-16 17:48:28'),
(47, 3, 'Kids Summer Shorts', 'Lightweight shorts for outdoor activities and warm weather.', 1800.00, 0, 1, '2026-11-16 17:48:28'),
(48, 3, 'Kids Party Dress', 'A stylish party dress for birthdays and family celebrations.', 4200.00, 0, 1, '2026-11-16 17:48:28'),
(49, 4, 'Classic Leather-look Wallet', 'A compact everyday wallet with a practical design and multiple compartments.', 2200.00, 0, 1, '2026-11-16 17:48:28'),
(50, 4, 'Classic Fashion Belt', 'A versatile belt designed to complement casual and smart outfits.', 1800.00, 0, 1, '2026-11-16 17:48:28'),
(51, 4, 'Canvas Everyday Backpack', 'A practical canvas backpack for everyday use, study and travel.', 4200.00, 0, 1, '2026-11-16 17:48:28'),
(52, 4, 'Minimal Wristwatch', 'A clean and minimal wristwatch suitable for everyday styling.', 5500.00, 0, 1, '2026-11-16 17:48:28'),
(53, 4, 'Classic Sunglasses', 'Modern sunglasses designed to complete casual outdoor outfits.', 2500.00, 0, 1, '2026-11-16 17:48:28'),
(54, 4, 'Everyday Tote Bag', 'A spacious tote bag for shopping, work and everyday essentials.', 3200.00, 0, 1, '2026-11-16 17:48:28'),
(55, 4, 'Classic Baseball Cap', 'A simple baseball cap for casual outfits and outdoor activities.', 1500.00, 0, 1, '2026-11-16 17:48:28'),
(56, 4, 'Crossbody Shoulder Bag', 'A compact shoulder bag for carrying everyday personal essentials.', 3900.00, 0, 1, '2026-11-16 17:48:28'),
(57, 4, 'Leather-look Card Holder', 'A slim card holder designed for convenient everyday storage.', 1400.00, 0, 1, '2026-11-16 17:48:28'),
(58, 4, 'Fashion Hair Accessories Set', 'A coordinated collection of simple accessories for everyday hairstyles.', 1600.00, 0, 1, '2026-11-16 17:48:28'),
(59, 4, 'Lightweight Fashion Scarf', 'A versatile lightweight scarf for casual and elegant styling.', 1900.00, 0, 1, '2026-11-16 17:48:28'),
(60, 4, 'Travel Organizer Pouch', 'A compact organizer pouch for keeping personal items together while travelling.', 2100.00, 0, 1, '2026-11-16 17:48:28'),
(61, 4, 'Fashion Earrings', 'A stylish accessory designed to complement everyday and occasion outfits.', 1700.00, 0, 1, '2026-11-16 17:48:28'),
(62, 4, 'Minimal Bracelet', 'A simple bracelet designed for subtle everyday styling.', 1800.00, 0, 1, '2026-11-16 17:48:28'),
(63, 2, 'Women\'s Classic Cotton T-Shirt', 'A comfortable and stylish cotton T-shirt designed for everyday wear. Features a classic crew neckline, soft breathable fabric and a versatile minimalist design. Easy to pair with jeans, skirts and casual outfits.', 3490.00, 1, 1, '2026-11-22 18:40:19');

-- --------------------------------------------------------

--
-- Table structure for table `product_images`
--

CREATE TABLE `product_images` (
  `image_id` int UNSIGNED NOT NULL,
  `product_id` int UNSIGNED NOT NULL,
  `image_path` varchar(255) NOT NULL,
  `alt_text` varchar(255) NOT NULL,
  `is_primary` tinyint(1) NOT NULL DEFAULT '0',
  `display_order` int UNSIGNED NOT NULL DEFAULT '0'
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `product_images`
--

INSERT INTO `product_images` (`image_id`, `product_id`, `image_path`, `alt_text`, `is_primary`, `display_order`) VALUES
(1, 1, 'https://www.wilson.com/cdn/shop/files/WN00016W001004_8_M_CLASSIC_GRAPHIC_TEE_M_BRIGHT_WHITE_BLUE_QUARTZ_brightWhiteBlueQuartz_02.png?v=1792429559&width=3840', 'Classic cotton T-shirt', 1, 1),
(2, 2, 'https://successmenswear.com/cdn/shop/files/A_fc440c2b-8175-43fb-b2a8-d13c880b77af.jpg?v=1787636668', 'Blue slim fit denim jeans', 1, 1),
(3, 3, 'https://www.trendarea.de/cdn/shop/files/531-6964-722-040706_2.png?v=1778574226&width=2048', 'Floral summer dress', 1, 1),
(4, 4, 'https://i.pinimg.com/originals/a8/71/63/a87163039c5828af94be48deb4bb81d5.jpg', 'Elegant ladies fashion outfit', 1, 1),
(5, 5, 'https://brownliving.in/cdn/shop/files/blue-cotton-shirt-for-boys-comfortable-casual-summer-wear-pb231-1-popsicles-clothing-1-2-years-3856953.jpg?v=1775918647&width=1078', 'Kids casual clothing', 1, 1),
(6, 6, 'https://hips.hearstapps.com/hmg-prod/images/estelle-chemouny-wears-a-dark-green-crocodile-embossed-news-photo-1769806495.pjpeg?crop=0.978xw:0.651xh;0.0190xw,0.0885xh&resize=1120:*', 'Fashion handbag', 1, 1),
(7, 7, 'https://reidandtaylor.in/cdn/shop/files/RT-433-BLUE_1_aa1fc5b6-6aa4-4ece-9300-be73c0587b33.jpg?v=1753261825&width=1080', 'Oxford Casual Shirt', 1, 1),
(8, 8, 'https://www.aristobrat.in/cdn/shop/files/LuxuryPolo_Caramel_Greekmeander1_1080x.jpg?v=1717830489', 'Premium Polo T-Shirt', 1, 1),
(9, 9, 'https://www.urbanofashion.com/cdn/shop/files/pluschinop-beige-1_0ce6952c-b183-41b4-b168-43e70d1d03f0.jpg?v=1776945546', 'Regular Fit Chinos', 1, 1),
(10, 10, 'https://cdn.shopaccino.com/qarot/products/dsc03461-364569329276980_l.jpg?v=739', 'Classic Formal Shirt', 1, 1),
(11, 11, 'https://cozyearth.com/cdn/shop/files/Lightweight_Performance_Hoodie_Heather_Eclipse_3.jpg?v=1773258315&width=2000', 'Lightweight Hoodie', 1, 1),
(12, 12, 'https://coofandy.com/cdn/shop/files/SYV007631_LGR-1_1080x.jpg?v=1736968044', 'Casual Cargo Pants', 1, 1),
(13, 13, 'https://assets.myntassets.com/w_412,q_50,,dpr_3,fl_progressive,f_webp/assets/images/2025/DECEMBER/6/v9fuiOjN_8212c10ef52d4749a3dd6033de46baff.jpg', 'Men striped casual shirt', 1, 1),
(14, 14, 'https://cdn.factori.com/Charcoal-Grey-Mens-Modern-Casual-Trouser-11330-2026-09-09-17-16-58-0-WjJ5c2bx.webp', 'Men casual trousers', 1, 1),
(15, 15, 'https://cdn.shopify.com/s/files/1/0419/1525/files/1024x1024-Mens-Jackets-SelvedgeDenimTrucker-Vintage-091423-1.jpg?v=1695056578', 'Classic Denim Jacket', 1, 1),
(16, 16, 'https://xcdn.next.co.uk/common/items/default/default/itemimages/3_4Ratio/product/lge/124922s.jpg?im=Resize,width=750', 'Men basic crew neck cotton T-shirt', 1, 1),
(17, 17, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcSubBziTlpoa98AZKQbT0j_DlEMoJTfQLh-gM9XLyW0j2SjseT9vJ0ufn3l&s=10', 'Cotton Casual Shorts', 1, 1),
(18, 18, 'https://encrypted-tbn0.gstatic.com/images?q=tbn:ANd9GcR0GGsxCLNeJyquqWQkz7klrzJstd6wjLGhzqpQsJNq__Z9ev0-XdSGYE0&s=10', 'Casual Sweatshirt', 1, 1),
(19, 19, 'https://nzanewzealand.com/_next/image?url=https%3A%2F%2Fnzanewzealand.com%2Fmedia%2Fcatalog%2Fproduct%2Fe%2F2%2Fe2cbddfd0eb456691560c62bdcb85df063994465_26AN544_1509_D.jpg&w=2048&q=75', 'Linen Blend Shirt', 1, 1),
(22, 22, 'https://salwarstudio.com/cdn/shop/articles/Untitled_1080_x_1600px_1080_x_1500px_b16e0c4e-1384-497e-b58b-fa2d128778ea.png?v=1701319230', 'Cotton Everyday Blouse', 1, 1),
(23, 23, 'https://chglamstore.lk/wp-content/uploads/2025/11/CH-GLAM-STORE7400045.jpg', 'Printed Midi Dress', 1, 1),
(24, 24, 'https://www.instyle.com/thmb/hiychURi7SDh8S94pBl_QSRQk6o=/1500x0/filters:no_upscale():max_bytes(150000):strip_icc()/GettyImages-2198695793-7a94292807ae42c780c613682866d794.jpg', 'High Waist Womens Jeans', 1, 1),
(25, 25, 'https://outfit.lk/cdn/shop/files/21637_dsc01628.jpg?v=1766441171&width=1000', 'Casual Tunic Top', 1, 1),
(26, 26, 'https://visibleartshop.com/cdn/shop/files/IMG_4135_2_2.jpg?v=1780245852&width=1445', 'Linen Wide Leg Trousers', 1, 1),
(27, 27, 'https://i.etsystatic.com/5801632/r/il/a09632/7713171525/il_1080xN.7713171525_ppz3.jpg', 'Pleated Midi Skirt', 1, 1),
(28, 28, 'https://bohemianloverunway.com.au/cdn/shop/files/CA0222_6_b176439c-f25f-4d56-bd36-7d97f534c383.webp?v=1776942036&width=1094', 'Soft Knit Cardigan', 1, 1),
(29, 29, 'https://g3fashion.com/cdn/shop/files/1783744227_AS3709586_1_01.jpg?v=1786026445', 'Everyday Kurti', 1, 1),
(30, 30, 'https://ohpretty.com/cdn/shop/files/Nina_19-26018_Blue_Floral_a-web.jpg?v=1784393151&width=1989', 'Floral Maxi Dress', 1, 1),
(31, 31, 'https://oldnavy.gap.com/webcontent/0055/931/998/cn55931998.jpg', 'Classic Button Shirt', 1, 1),
(32, 32, 'https://nolabels.in/cdn/shop/files/1_01e2c19a-78e4-4330-8b91-6bf3edacb829.jpg?v=1778837061&width=1080', 'Casual Co-ord Set', 1, 1),
(33, 33, 'https://www.globalrepublic.in/cdn/shop/files/ChatGPT_Image_Jun_15_2026_06_04_38_PM.png?v=1781526911&width=1024', 'Straight Fit Womens Pants', 1, 1),
(34, 34, 'https://static.cilory.com/880552-thickbox_default/floral-printed-sleeveless-summer-shirt.jpg', 'Sleeveless Summer Top', 1, 1),
(35, 35, 'https://media.vertbaudet.com/Pictures/vertbaudet/279719/striped-2-in-1-effect-polo-shirt-for-boys.jpg', 'Boys Polo Shirt', 1, 1),
(36, 36, 'https://vintage-vogue.shop/wp-content/uploads/2026/03/Rosa-Kinderkleid-Festliches-Maedchen-Blumenkleid-Rosy-Niedliches-Boho-Kinderkleid-festlich-Maedchen-Sommerkleid-im-Retro-Vintage-Stil-01-1156x1593.png', 'Girls Floral Dress', 1, 1),
(37, 37, 'https://www.jackjones.in/cdn/shop/files/901115901_g0.jpg?v=1745346688&width=2048', 'Kids Denim Shorts', 1, 1),
(38, 38, 'https://assets.mayoral.com/images/t_default/f_auto,w_1920/v1751899750/26-06424-457-XL-1/boy-hoodie-boston-kids-light-olive-XL-1.jpg', 'Kids Lightweight Hoodie', 1, 1),
(39, 39, 'https://contents.mediadecathlon.com/p2801638/k$fe332d7eec270fd895553611563916fc/girls-basic-cotton-leggings-domyos-black-domyos-8516618.jpg?f=1920x0&format=auto', 'Kids Cotton Leggings', 1, 1),
(40, 40, 'https://pteam.b-cdn.net/wp-content/uploads/2024/08/F1-3-scaled.jpg-1.png', 'Kids Printed T-Shirt', 1, 1),
(41, 41, 'https://www.gulahmedshop.com/cdn/shop/files/toddler_boys_multi_casual_shirt_224-317-010_8.jpg?v=1758454823&width=1000', 'Kids Casual Shirt', 1, 1),
(42, 42, 'https://i.pinimg.com/736x/cf/61/a4/cf61a4883c85e14dc8860145878bad29.jpg', 'Girls Casual Skirt', 1, 1),
(43, 43, 'https://media.vertbaudet.com/Pictures/vertbaudet/976381/easy-on-jogger-trousers-for-boys.jpg', 'Kids Jogger Pants', 1, 1),
(44, 44, 'https://fashionbug.lk/cdn/shop/files/0401300241-MINION.webp?v=1770447204', 'Kids Pajama Set', 1, 1),
(45, 45, 'https://littlesurprisebox.com/cdn/shop/files/LSB-CARDI-GRNMULTICLRFLWR_1_1.jpg?v=1766753478&width=1920', 'Kids Warm Sweater', 1, 1),
(46, 46, 'https://m.media-amazon.com/images/I/915m3RPyaCL.jpg', 'Kids Denim Jacket', 1, 1),
(47, 47, 'https://t2gshopping.com/cdn/shop/files/2_048ac975-08f8-48bc-b7da-aecf50507e26.png?v=1781250256&width=1150', 'Kids Summer Shorts', 1, 1),
(48, 48, 'https://www.foreverkidz.in/cdn/shop/files/F175E30C-EFD7-4A8A-8DE2-3A81D4422689.png?crop=center&height=1524&v=1789540741&width=1089', 'Kids Party Dress', 1, 1),
(49, 49, 'https://images.unsplash.com/photo-1627123424574-724758594e93?auto=format&fit=crop&w=900&q=85', 'Classic Leather-look Wallet', 1, 1),
(50, 50, 'https://images.unsplash.com/photo-1664286074176-5206ee5dc878?auto=format&fit=crop&w=900&q=85', 'Classic leather fashion belt', 1, 1),
(51, 51, 'https://images.unsplash.com/photo-1553062407-98eeb64c6a62?auto=format&fit=crop&w=900&q=85', 'Canvas Everyday Backpack', 1, 1),
(52, 52, 'https://laz-img-sg.alicdn.com/p/e3924b62457deea6949e3bf58114b9fc.jpg', 'Minimal Wristwatch', 1, 1),
(53, 53, 'https://www.fasforartssake.com/cdn/shop/files/SF036BK-Edith-Black-side.jpg?v=1746543654&width=2000', 'Classic Sunglasses', 1, 1),
(54, 54, 'https://cdn.shopify.com/s/files/1/0156/6146/files/I3A2G_BBBB_1.jpg?v=1778774079', 'Everyday Tote Bag', 1, 1),
(55, 55, 'https://images.unsplash.com/photo-1588850561407-ed78c282e89b?auto=format&fit=crop&w=900&q=85', 'Classic Baseball Cap', 1, 1),
(56, 56, 'https://media.mango.com/is/image/punto/37094096-CU-052?wid=2048', 'Crossbody Shoulder Bag', 1, 1),
(57, 57, 'https://www.asperaria.com/cdn/shop/files/Cognac_Leather_Card_Holder_2.webp?v=1791385970&width=1254', 'Leather-look Card Holder', 1, 1),
(58, 58, 'https://m.media-amazon.com/images/I/81dGw-6Z5HL.jpg', 'Fashion Hair Accessories Set', 1, 1),
(59, 59, 'https://i5.walmartimages.com/seo/Baqcunre-Clearance-Silk-Scarf-Scarfs-for-Women-Lightweight-Print-Floral-Pattern-Scarf-Shawl-Fashion-Scarves-Shawls-And-Wraps-for-Spring_6113cdec-29c5-4fe7-b410-abe251c32a18.bd675274c4583f41a26c94be8112b144.jpeg', 'Lightweight Fashion Scarf', 1, 1),
(60, 60, 'https://megadeals.lk/wp-content/uploads/2026/08/web-image-2026-08-06T102623.798.png', 'Travel Organizer Pouch', 1, 1),
(61, 61, 'https://www.fashioncrab.com/wp-content/uploads/2021/07/Julia-Statement-Earring.jpg', 'Fashion Earrings', 1, 1),
(62, 62, 'https://m.media-amazon.com/images/I/919zUptY5lL._AC_UY1000_.jpg', 'Minimal Bracelet', 1, 1),
(63, 63, 'https://tropicoflinen.com/wp-content/uploads/2025/09/women-ladies-cotton-classic-white-tropic-of-linen-wh0079-5-1.webp', 'Women\'s classic white cotton T-shirt', 1, 1);

-- --------------------------------------------------------

--
-- Table structure for table `product_variants`
--

CREATE TABLE `product_variants` (
  `variant_id` int UNSIGNED NOT NULL,
  `product_id` int UNSIGNED NOT NULL,
  `size` varchar(20) NOT NULL,
  `colour` varchar(50) NOT NULL,
  `sku` varchar(80) NOT NULL,
  `stock_quantity` int UNSIGNED NOT NULL DEFAULT '0',
  `price_override` decimal(10,2) DEFAULT NULL
) ;

--
-- Dumping data for table `product_variants`
--

INSERT INTO `product_variants` (`variant_id`, `product_id`, `size`, `colour`, `sku`, `stock_quantity`, `price_override`) VALUES
(1, 1, 'S', 'Black', 'TSH-BLK-S', 15, NULL),
(2, 1, 'M', 'Black', 'TSH-BLK-M', 17, NULL),
(3, 1, 'L', 'White', 'TSH-WHT-L', 8, NULL),
(4, 2, '32', 'Blue', 'JNS-BLU-32', 12, NULL),
(5, 3, 'M', 'Pink', 'DRS-PNK-M', 7, NULL),
(6, 4, 'M', 'White', 'BLS-WHT-M', 14, NULL),
(7, 5, '6-8Y', 'Blue', 'KTS-BLU-68', 6, NULL),
(8, 6, 'One Size', 'Brown', 'BAG-BRN-OS', 7, NULL),
(9, 7, 'M', 'White', 'MEN-OXF-M-WHT', 12, NULL),
(10, 8, 'M', 'Navy', 'MEN-POL-M-NVY', 15, NULL),
(11, 9, '32', 'Beige', 'MEN-CHI-32-BGE', 10, NULL),
(12, 10, 'M', 'White', 'MEN-FOR-M-WHT', 12, NULL),
(13, 11, 'M', 'Grey', 'MEN-HOO-M-GRY', 8, NULL),
(14, 12, '32', 'Olive', 'MEN-CAR-32-OLV', 9, NULL),
(15, 13, 'M', 'Blue', 'MEN-STR-M-BLU', 10, NULL),
(16, 14, '32', 'Black', 'MEN-TRS-32-BLK', 10, NULL),
(17, 15, 'M', 'Blue', 'MEN-DNJ-M-BLU', 8, NULL),
(18, 16, 'M', 'White', 'MEN-CRW-M-WHT', 15, NULL),
(19, 17, 'M', 'Beige', 'MEN-SHO-M-BGE', 6, NULL),
(20, 18, 'M', 'Grey', 'MEN-SWT-M-GRY', 9, NULL),
(21, 19, 'M', 'Beige', 'MEN-LIN-M-BGE', 10, NULL),
(24, 7, 'L', 'Blue', 'MEN-OXF-L-BLU', 10, NULL),
(25, 8, 'L', 'Black', 'MEN-POL-L-BLK', 12, NULL),
(26, 9, '34', 'Khaki', 'MEN-CHI-34-KHK', 10, NULL),
(27, 10, 'L', 'Blue', 'MEN-FOR-L-BLU', 10, NULL),
(28, 11, 'L', 'Black', 'MEN-HOO-L-BLK', 10, NULL),
(29, 12, '34', 'Black', 'MEN-CAR-34-BLK', 11, NULL),
(30, 13, 'L', 'White', 'MEN-STR-L-WHT', 12, NULL),
(31, 14, '34', 'Charcoal', 'MEN-TRS-34-CHR', 9, NULL),
(32, 15, 'L', 'Blue', 'MEN-DNJ-L-BLU', 10, NULL),
(33, 16, 'L', 'Black', 'MEN-CRW-L-BLK', 15, NULL),
(34, 17, 'L', 'Navy', 'MEN-SHO-L-NVY', 10, NULL),
(35, 18, 'L', 'Olive', 'MEN-SWT-L-OLV', 9, NULL),
(36, 19, 'L', 'White', 'MEN-LIN-L-WHT', 5, NULL),
(39, 22, 'S', 'White', 'WOM-BLO-S-WHT', 12, NULL),
(40, 23, 'S', 'Floral', 'WOM-MID-S-FLR', 8, NULL),
(41, 24, '28', 'Blue', 'WOM-JNS-28-BLU', 10, NULL),
(42, 25, 'S', 'Cream', 'WOM-TUN-S-CRM', 9, NULL),
(43, 26, '28', 'Beige', 'WOM-WLG-28-BGE', 9, NULL),
(44, 27, 'S', 'Black', 'WOM-SKT-S-BLK', 8, NULL),
(45, 28, 'S', 'Cream', 'WOM-CAR-S-CRM', 8, NULL),
(46, 29, 'S', 'Blue', 'WOM-KUR-S-BLU', 10, NULL),
(47, 30, 'S', 'Floral', 'WOM-MAX-S-FLR', 7, NULL),
(48, 31, 'S', 'White', 'WOM-SHT-S-WHT', 10, NULL),
(49, 32, 'S', 'Beige', 'WOM-COR-S-BGE', 7, NULL),
(50, 33, '28', 'Black', 'WOM-PNT-28-BLK', 10, NULL),
(51, 34, 'S', 'White', 'WOM-SUM-S-WHT', 12, NULL),
(52, 35, '4-6Y', 'Blue', 'KID-POL-46-BLU', 8, NULL),
(53, 36, '4-6Y', 'Pink', 'KID-DRS-46-PNK', 8, NULL),
(54, 37, '4-6Y', 'Blue', 'KID-SHO-46-BLU', 10, NULL),
(55, 38, '4-6Y', 'Navy', 'KID-HOO-46-NVY', 8, NULL),
(56, 39, '4-6Y', 'Black', 'KID-LEG-46-BLK', 12, NULL),
(57, 40, '4-6Y', 'White', 'KID-PRT-46-WHT', 10, NULL),
(58, 41, '4-6Y', 'White', 'KID-SHT-46-WHT', 8, NULL),
(59, 42, '4-6Y', 'Pink', 'KID-SKT-46-PNK', 8, NULL),
(60, 43, '4-6Y', 'Grey', 'KID-JOG-46-GRY', 10, NULL),
(61, 44, '4-6Y', 'Blue', 'KID-PJM-46-BLU', 8, NULL),
(62, 45, '4-6Y', 'Brown', 'KID-SWT-46-BRN', 7, NULL),
(63, 46, '4-6Y', 'Blue', 'KID-DNJ-46-BLU', 7, NULL),
(64, 47, '4-6Y', 'Green', 'KID-SUM-46-GRN', 10, NULL),
(65, 48, '4-6Y', 'Pink', 'KID-PTY-46-PNK', 4, NULL),
(66, 49, 'One Size', 'Black', 'ACC-WAL-OS-BLK', 12, NULL),
(67, 50, 'M', 'Black', 'ACC-BEL-M-BLK', 10, NULL),
(68, 51, 'One Size', 'Black', 'ACC-BAG-OS-BLK', 7, NULL),
(69, 52, 'One Size', 'Silver', 'ACC-WAT-OS-SLV', 0, NULL),
(70, 53, 'One Size', 'Black', 'ACC-SUN-OS-BLK', 12, NULL),
(71, 54, 'One Size', 'Beige', 'ACC-TOT-OS-BGE', 9, NULL),
(72, 55, 'One Size', 'Black', 'ACC-CAP-OS-BLK', 11, NULL),
(73, 56, 'One Size', 'Brown', 'ACC-CRO-OS-BRN', 8, NULL),
(74, 57, 'One Size', 'Black', 'ACC-CRD-OS-BLK', 12, NULL),
(75, 58, 'One Size', 'Brown', 'ACC-HAI-OS-BRN', 7, NULL),
(76, 59, 'One Size', 'Beige', 'ACC-SCA-OS-BGE', 8, NULL),
(77, 60, 'One Size', 'Black', 'ACC-POU-OS-BLK', 10, NULL),
(78, 61, 'One Size', 'Gold', 'ACC-EAR-OS-GLD', 9, NULL),
(79, 62, 'One Size', 'Gold', 'ACC-BRC-OS-GLD', 8, NULL),
(102, 22, 'M', 'Beige', 'WOM-BLO-M-BGE', 10, NULL),
(103, 23, 'M', 'Pink', 'WOM-MID-M-PNK', 10, NULL),
(104, 24, '30', 'Blue', 'WOM-JNS-30-BLU', 12, NULL),
(105, 25, 'M', 'Olive', 'WOM-TUN-M-OLV', 10, NULL),
(106, 26, '30', 'Black', 'WOM-WLG-30-BLK', 10, NULL),
(107, 27, 'M', 'Brown', 'WOM-SKT-M-BRN', 9, NULL),
(108, 28, 'M', 'Grey', 'WOM-CAR-M-GRY', 10, NULL),
(109, 29, 'M', 'Green', 'WOM-KUR-M-GRN', 10, NULL),
(110, 30, 'M', 'Pink', 'WOM-MAX-M-PNK', 8, NULL),
(111, 31, 'M', 'Blue', 'WOM-SHT-M-BLU', 10, NULL),
(112, 32, 'M', 'Black', 'WOM-COR-M-BLK', 8, NULL),
(113, 33, '30', 'Beige', 'WOM-PNT-30-BGE', 7, NULL),
(114, 34, 'M', 'Pink', 'WOM-SUM-M-PNK', 12, NULL),
(115, 35, '6-8Y', 'Navy', 'KID-POL-68-NVY', 10, NULL),
(116, 36, '6-8Y', 'Purple', 'KID-DRS-68-PUR', 8, NULL),
(117, 37, '6-8Y', 'Blue', 'KID-SHO-68-BLU', 10, NULL),
(118, 38, '6-8Y', 'Grey', 'KID-HOO-68-GRY', 8, NULL),
(119, 39, '6-8Y', 'Pink', 'KID-LEG-68-PNK', 10, NULL),
(120, 40, '6-8Y', 'Blue', 'KID-PRT-68-BLU', 10, NULL),
(121, 41, '6-8Y', 'Blue', 'KID-SHT-68-BLU', 8, NULL),
(122, 42, '6-8Y', 'Blue', 'KID-SKT-68-BLU', 8, NULL),
(123, 43, '6-8Y', 'Black', 'KID-JOG-68-BLK', 10, NULL),
(124, 44, '6-8Y', 'Pink', 'KID-PJM-68-PNK', 8, NULL),
(125, 45, '6-8Y', 'Cream', 'KID-SWT-68-CRM', 7, NULL),
(126, 46, '6-8Y', 'Blue', 'KID-DNJ-68-BLU', 8, NULL),
(127, 47, '6-8Y', 'Yellow', 'KID-SUM-68-YLW', 10, NULL),
(128, 48, '6-8Y', 'Red', 'KID-PTY-68-RED', 6, NULL),
(129, 49, 'One Size', 'Brown', 'ACC-WAL-OS-BRN', 7, NULL),
(130, 50, 'L', 'Brown', 'ACC-BEL-L-BRN', 5, NULL),
(131, 51, 'One Size', 'Beige', 'ACC-BAG-OS-BGE', 8, NULL),
(132, 52, 'One Size', 'Black', 'ACC-WAT-OS-BLK', 5, NULL),
(133, 53, 'One Size', 'Brown', 'ACC-SUN-OS-BRN', 10, NULL),
(134, 54, 'One Size', 'Black', 'ACC-TOT-OS-BLK', 9, NULL),
(135, 55, 'One Size', 'Navy', 'ACC-CAP-OS-NVY', 12, NULL),
(136, 56, 'One Size', 'Black', 'ACC-CRO-OS-BLK', 8, NULL),
(137, 57, 'One Size', 'Brown', 'ACC-CRD-OS-BRN', 10, NULL),
(138, 58, 'One Size', 'Black', 'ACC-HAI-OS-BLK', 10, NULL),
(139, 59, 'One Size', 'Blue', 'ACC-SCA-OS-BLU', 2, NULL),
(140, 60, 'One Size', 'Olive', 'ACC-POU-OS-OLV', 10, NULL),
(141, 61, 'One Size', 'Silver', 'ACC-EAR-OS-SLV', 10, NULL),
(142, 62, 'One Size', 'Silver', 'ACC-BRC-OS-SLV', 8, NULL),
(143, 63, 'M', 'White', 'SH-TEST-2026-WHT-M-001', 14, NULL),
(144, 18, 'S', 'Black', 'SH-TEST-2026-WHT-M-002', 19, 4500.00);

-- --------------------------------------------------------

--
-- Table structure for table `users`
--

CREATE TABLE `users` (
  `user_id` int UNSIGNED NOT NULL,
  `full_name` varchar(100) NOT NULL,
  `email` varchar(255) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `profile_image` varchar(255) DEFAULT NULL,
  `created_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP,
  `updated_at` datetime NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_0900_ai_ci;

--
-- Dumping data for table `users`
--

INSERT INTO `users` (`user_id`, `full_name`, `email`, `password_hash`, `phone`, `profile_image`, `created_at`, `updated_at`) VALUES
(1, 'User 1', 'user001@gmail.com', '$2y$10$Dcv2eYdbfUInqZ/4JrazjOiFooqhc/FFojYl84yHYVkkejV.PEi2u', '+94 77 123 4567', 'assets/images/profiles/1279d1ff5f75ece101628805eacf6e39.jpg', '2026-11-21 03:13:25', '2026-11-21 03:15:43'),
(2, 'Sarah Johnson', 'sarah@example.com', '$2y$10$Z2KYz9uyjyvt7kSbhSirWeo0lNcpdzi1sridIZjwJKD2.0WPg9GhC', '+94 78 978 6486', 'assets/images/profiles/60167247233421c2120ee38ef4e4172c.jpg', '2026-11-22 19:31:06', '2026-11-22 19:31:53'),
(3, 'Emily Fernando', 'emily@example.com', '$2y$10$mFajnF1t4hmht9r1e77RrujjJfxZ3FvIRcKdz9smaUaQ95Obpb1cC', '+94 78 978 6486', 'assets/images/profiles/17dfded2ced740d76b389b7d38e7bd62.jpg', '2026-11-22 19:35:14', '2026-11-22 19:37:49');

--
-- Indexes for dumped tables
--

--
-- Indexes for table `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`address_id`),
  ADD KEY `fk_address_user` (`user_id`);

--
-- Indexes for table `admins`
--
ALTER TABLE `admins`
  ADD PRIMARY KEY (`admin_id`),
  ADD UNIQUE KEY `uq_admins_email` (`email`),
  ADD UNIQUE KEY `uq_admins_single_account` (`admin_slot`);

--
-- Indexes for table `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`category_id`),
  ADD UNIQUE KEY `category_name` (`category_name`);

--
-- Indexes for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD PRIMARY KEY (`message_id`),
  ADD KEY `fk_message_user` (`user_id`);

--
-- Indexes for table `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`order_id`),
  ADD KEY `fk_order_user` (`user_id`),
  ADD KEY `fk_order_address` (`address_id`);

--
-- Indexes for table `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`order_item_id`),
  ADD KEY `fk_item_order` (`order_id`),
  ADD KEY `fk_item_variant` (`variant_id`);

--
-- Indexes for table `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`product_id`),
  ADD KEY `fk_product_category` (`category_id`);

--
-- Indexes for table `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`image_id`),
  ADD KEY `fk_image_product` (`product_id`);

--
-- Indexes for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD PRIMARY KEY (`variant_id`),
  ADD UNIQUE KEY `sku` (`sku`),
  ADD UNIQUE KEY `uq_product_variant` (`product_id`,`size`,`colour`);

--
-- Indexes for table `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`user_id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT for dumped tables
--

--
-- AUTO_INCREMENT for table `addresses`
--
ALTER TABLE `addresses`
  MODIFY `address_id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `categories`
--
ALTER TABLE `categories`
  MODIFY `category_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT for table `contact_messages`
--
ALTER TABLE `contact_messages`
  MODIFY `message_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT for table `orders`
--
ALTER TABLE `orders`
  MODIFY `order_id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `order_items`
--
ALTER TABLE `order_items`
  MODIFY `order_item_id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `products`
--
ALTER TABLE `products`
  MODIFY `product_id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `product_images`
--
ALTER TABLE `product_images`
  MODIFY `image_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=64;

--
-- AUTO_INCREMENT for table `product_variants`
--
ALTER TABLE `product_variants`
  MODIFY `variant_id` int UNSIGNED NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT for table `users`
--
ALTER TABLE `users`
  MODIFY `user_id` int UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- Constraints for dumped tables
--

--
-- Constraints for table `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `fk_address_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `contact_messages`
--
ALTER TABLE `contact_messages`
  ADD CONSTRAINT `fk_message_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE SET NULL;

--
-- Constraints for table `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_order_address` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`address_id`) ON DELETE SET NULL,
  ADD CONSTRAINT `fk_order_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE RESTRICT;

--
-- Constraints for table `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_item_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  ADD CONSTRAINT `fk_item_variant` FOREIGN KEY (`variant_id`) REFERENCES `product_variants` (`variant_id`) ON DELETE RESTRICT;

--
-- Constraints for table `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_product_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`category_id`) ON DELETE RESTRICT ON UPDATE CASCADE;

--
-- Constraints for table `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `fk_image_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Constraints for table `product_variants`
--
ALTER TABLE `product_variants`
  ADD CONSTRAINT `fk_variant_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
