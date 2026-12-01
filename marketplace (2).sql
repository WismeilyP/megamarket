-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Servidor: 127.0.0.1
-- Tiempo de generación: 01-12-2026 a las 01:56:50
-- Versión del servidor: 10.4.32-MariaDB
-- Versión de PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Base de datos: `marketplace`
--

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `admin_messages`
--

CREATE TABLE `admin_messages` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(100) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `subject` varchar(200) NOT NULL,
  `message` text NOT NULL,
  `status` enum('leído','no leído') DEFAULT 'no leído',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `categories`
--

CREATE TABLE `categories` (
  `id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `slug` varchar(120) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `created_at`) VALUES
(1, 'Smartphones y Telefonía', 'smartphones-y-telefonia', '2026-09-16 00:03:15'),
(2, 'Audio y Sonido', 'audio-y-sonido', '2026-09-16 00:03:15'),
(3, 'Laptops y Computación', 'laptops-y-computacion', '2026-09-16 00:03:15');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `messages`
--

CREATE TABLE `messages` (
  `id` int(11) NOT NULL,
  `order_id` int(11) DEFAULT NULL,
  `sender_id` int(11) NOT NULL,
  `receiver_id` int(11) NOT NULL,
  `message` text NOT NULL,
  `is_read` tinyint(1) DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `notifications`
--

CREATE TABLE `notifications` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `message` varchar(255) NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `read_status` tinyint(1) DEFAULT 0,
  `link` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `message`, `created_at`, `read_status`, `link`) VALUES
(1, 35, 'Tu pago ha sido aprobado. Ya puedes descargar tu factura.', '2026-09-16 01:38:20', 0, NULL);

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `orders`
--

CREATE TABLE `orders` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `buyer_id` int(11) NOT NULL,
  `quantity` int(11) DEFAULT 1,
  `total_price` decimal(10,2) DEFAULT NULL,
  `payment_proof` varchar(255) DEFAULT NULL,
  `status` varchar(20) DEFAULT 'pendiente',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `invoice_pdf` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `orders`
--

INSERT INTO `orders` (`id`, `product_id`, `buyer_id`, `quantity`, `total_price`, `payment_proof`, `status`, `created_at`, `invoice_pdf`) VALUES
(1, 59, 35, 1, 899.99, '1789522637_32917452.png', 'pagado', '2026-09-16 01:37:17', 'inv_1_1789522700.png');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `products`
--

CREATE TABLE `products` (
  `id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `name` varchar(100) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(10,2) NOT NULL,
  `stock` int(11) NOT NULL DEFAULT 0,
  `category_id` int(11) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `products`
--

INSERT INTO `products` (`id`, `user_id`, `name`, `description`, `price`, `stock`, `category_id`, `image`, `created_at`) VALUES
(59, 101, 'iPhone 14 Pro Max 256GB', 'Rendimiento extremo para tareas y juegos favoritos.', 899.99, 9, 1, 'https://images.unsplash.com/photo-1695048133142-1a20484d2569?q=80&w=600', '2026-09-16 00:34:00'),
(60, 101, 'Samsung Galaxy S23 Ultra', 'Cámara de 200MP, S-Pen incluido.', 799.99, 8, 1, 'https://images.unsplash.com/photo-1610945415295-d9bbf067e59c?q=80&w=600', '2026-09-16 00:34:00'),
(61, 101, 'Xiaomi Redmi Note 13 Pro', 'Pantalla AMOLED 120Hz.', 299.99, 15, 1, 'https://images.unsplash.com/photo-1598327105666-5b89351aff97?q=80&w=600', '2026-09-16 00:34:00'),
(62, 101, 'Google Pixel 8 Pro', 'IA avanzada de Google.', 699.99, 6, 1, 'https://images.unsplash.com/photo-1592750475338-74b7b21085ab?q=80&w=600', '2026-09-16 00:34:00'),
(63, 102, 'Sony WH-1000XM5 Inalámbricos', 'Cancelación de ruido líder en la industria.', 349.99, 12, 2, 'https://images.unsplash.com/photo-1505740420928-5e560c06d30e?q=80&w=600', '2026-09-16 00:34:00'),
(64, 102, 'AirPods Pro (2da Generación)', 'Audio espacial personalizado.', 229.99, 20, 2, 'https://images.unsplash.com/photo-1600294037681-c80b4cb5b434?q=80&w=600', '2026-09-16 00:34:00'),
(65, 102, 'JBL Charge 5 Cornetas Bluetooth', 'Resistente al agua IP67 y graves potentes.', 149.99, 14, 2, 'https://images.unsplash.com/photo-1545454675-3531b543be5d?q=80&w=600', '2026-09-16 00:34:00'),
(66, 102, 'Bose QuietComfort Earbuds II', 'Cancelación de ruido a medida.', 279.99, 9, 2, 'https://images.unsplash.com/photo-1590658268037-6bf12165a8df?q=80&w=600', '2026-09-16 00:34:00'),
(67, 103, 'MacBook Air M2 13 pulgadas', 'Ligera, potente con chip M2.', 1099.99, 5, 3, 'https://images.unsplash.com/photo-1517336714731-489689fd1ca8?q=80&w=600', '2026-09-16 00:34:00'),
(68, 103, 'ASUS TUF Gaming F15', 'RTX 3050, Core i5, ideal gaming.', 749.99, 7, 3, 'https://images.unsplash.com/photo-1593642632823-8f785ba67e45?q=80&w=600', '2026-09-16 00:34:00'),
(69, 103, 'HP Pavilion 14 Ultrabook', 'Elegante, rápida, 16GB RAM.', 549.99, 9, 3, 'https://images.unsplash.com/photo-1588872657578-7efd1f1555ed?q=80&w=600', '2026-09-16 00:34:00'),
(70, 103, 'Lenovo IdeaPad Gaming 3', 'Pantalla 120Hz y gráfica dedicada.', 679.99, 6, 3, 'https://images.unsplash.com/photo-1603302576837-37561b2e2302?q=80&w=600', '2026-09-16 00:34:00');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_images`
--

CREATE TABLE `product_images` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `image_path` varchar(255) NOT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `product_reviews`
--

CREATE TABLE `product_reviews` (
  `id` int(11) NOT NULL,
  `product_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `seller_reviews`
--

CREATE TABLE `seller_reviews` (
  `id` int(11) NOT NULL,
  `seller_id` int(11) NOT NULL,
  `user_id` int(11) NOT NULL,
  `rating` tinyint(4) NOT NULL CHECK (`rating` between 1 and 5),
  `comment` text DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `settings`
--

CREATE TABLE `settings` (
  `setting_key` varchar(50) NOT NULL,
  `setting_value` varchar(255) NOT NULL,
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `settings`
--

INSERT INTO `settings` (`setting_key`, `setting_value`, `updated_at`) VALUES
('bcv_rate', '928.55', '2026-12-01 00:48:39');

-- --------------------------------------------------------

--
-- Estructura de tabla para la tabla `users`
--

CREATE TABLE `users` (
  `id` int(11) NOT NULL,
  `name` varchar(50) NOT NULL,
  `email` varchar(50) NOT NULL,
  `password` varchar(255) NOT NULL,
  `role` enum('cliente','vendedor','admin') NOT NULL DEFAULT 'cliente',
  `business_name` varchar(100) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `profile_image` varchar(255) DEFAULT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `address` varchar(255) DEFAULT NULL,
  `bio` text DEFAULT NULL,
  `profile_banner` varchar(255) DEFAULT NULL,
  `reset_token` int(6) DEFAULT NULL,
  `token_expires` datetime DEFAULT NULL,
  `cedula` varchar(30) DEFAULT NULL,
  `country` varchar(100) DEFAULT NULL,
  `city` varchar(100) DEFAULT NULL,
  `cover_image` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_general_ci;

--
-- Volcado de datos para la tabla `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password`, `role`, `business_name`, `created_at`, `profile_image`, `phone`, `address`, `bio`, `profile_banner`, `reset_token`, `token_expires`, `cedula`, `country`, `city`, `cover_image`) VALUES
(3, 'usuario normal', 'wis@gmail.com', '$2y$10$It3m42oW7sGjU6ZnNFP0bOixcHA0kGZvhUqQHjmJWwZneZM8sxoHS', 'cliente', '', '2025-11-11 02:02:47', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(4, 'Shop Online', 'shop@gmail.com', '$2y$10$t1AlwxSGmCnqj5fgR2tt/.Q2eIbnooXPooaGCJIrff7WMT9qBk.Hm', 'vendedor', 'Shop Online', '2025-11-11 02:28:04', 'av_1773748318_6a18cdcf.jpg', '+580412921440', 'La Samanera, El Mango', 'Información', 'bn_1773463966_c8758e90.png', NULL, NULL, NULL, NULL, NULL, NULL),
(5, 'Carolina', 'carolina@gmail.com', '$2y$10$oZX79qTQ1cSSi7eguQNl/uQgDDstg6WYB.t3UY/JaimwnTMD.aCbq', 'cliente', '', '2025-11-11 02:30:53', NULL, '04129214406', 'La Samanera, El Mango', NULL, NULL, NULL, NULL, 'La vic', '', '', NULL),
(6, 'Vendedor ', 'email@gmail.com', '$2y$10$YsecnL1Rb6DIBDrQtWZI.uUTW0UBS1s0AvPv5fcHqA45PtDJNSNcm', 'cliente', 'Vendedor local', '2025-11-18 13:47:26', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(7, 'Usuario normal', 'user@gmail.com', '$2y$10$MibO2HdbW/u0aVmEbav.IOTNvwu2WKz/fVdT5spDU5VsFJf5MQnrq', 'cliente', '', '2025-11-18 13:50:35', 'uploads/avatars/user_7_1773614399.avif', '+584129214406', 'La Samanera, El Mango', NULL, NULL, NULL, NULL, '31317015', 'Venezuela', 'La Victoria', NULL),
(9, 'ghgh', 'ff@gmail.com', '$2y$10$CfiQxoMnxiEPPWbJNnunYeXEZjQ7Qoa8yMLMBB/49xRks86RHv.AS', 'cliente', 'ff@gmail.com', '2025-11-23 15:15:38', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(10, 'User', 'u@gmail.com', '$2y$10$FRpLEBsXkSHK3Tqu2Wwj3uYk9HHB63ehTisNkMjk.mQH2IfyviI0m', 'cliente', 'u@gmail.com', '2025-11-23 15:49:07', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(19, 'Administrador', 'admin@marketplace.com', '$2y$10$etItSmgKaLm1WbIJoiO1qOWfzpcFLUZGP1EsMq9pWEQ1XWBjv.9JW', 'admin', NULL, '2025-11-23 16:49:05', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(22, 'Carolina', 'emailii@gmail.com', '$2y$10$SN/q3XrgNJe5ifgR8UhxluukdMJ0g543qPcy7UkETOUSGTe.CWky6', 'cliente', '', '2025-11-25 15:02:43', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(25, 'nuevo', 'n@gmail.com', '$2y$10$AnQuo6oJhp8Ar0wIbFIhae9cemx8evl5h6/v.Ze/sDonnZCK8fF06', 'cliente', '', '2025-11-30 16:53:57', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(26, 'NuevaTienda', 'NuevaTienda@gmail.com', '$2y$10$4abQKRrb1QoHPuibWfi6vejQ..c4pq1bTzFvEVZekewy/QQ2WYBYS', 'vendedor', 'NuevaTienda', '2025-11-30 17:33:38', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(27, 'NuevoUsuario', 'NuevoUsuario@gmail.com', '$2y$10$wdBcEgLcgUNJZGGwgwe4h.tLzL6UXHAKf2XJoJ3mHADlvdTOJJ.A.', 'cliente', '', '2025-11-30 17:37:59', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(29, 'Wismeily Palma', 'wismeily1@gmail.com', '$2y$10$4yyUGFyDdDIasp5./5lwpujSo265mBHZ6BHCcQJmnUQjeN4TSzKr2', 'cliente', '', '2026-02-08 00:10:39', NULL, NULL, NULL, NULL, NULL, 239494, '2026-03-16 05:47:22', NULL, NULL, NULL, NULL),
(30, 'Wismeily Palma', 'wismeilyppp1@gmail.com', '$2y$10$pETLfsE4P7JRqBJPV/2Mpe3e.VKx8jITIR3yXjbrUInuvMiJ69Poa', 'cliente', 'Sgtht', '2026-02-08 00:11:49', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(31, 'Wismeily Palma', 'wismeilypppp1@gmail.com', '$2y$10$Xko9Ojo/Kgwg5F/GUAyDtuZ4NXQANVEdChgVjfrre/1H36YxbWkdu', 'cliente', 'Sgtht', '2026-02-08 00:17:04', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(32, 'Wismeily Palma', 'wismeilyppppp1@gmail.com', '$2y$10$3rScyeJ9uoLBHy7H8jozneIDWNubvw/.ivB1HdEDtXRaXlscvifOS', 'cliente', 'Sgtht', '2026-02-08 02:42:37', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(33, 'Wismeily Palma', 'e@gmail.com', '$2y$10$fuGFjY3rWfatQ90NcsT2bOcbaAC263QipBdzPyFHqHgV0zumMthem', 'cliente', NULL, '2026-02-08 02:54:23', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(35, 'Wismeily Palma', 'wismeily@gmail.com', '$2y$10$XDDJ0UbICG2VODhSIlzrN.S9g4NF6Z9altPmCt.XkL3t73p08yU2q', 'cliente', NULL, '2026-02-09 20:12:06', 'uploads/avatars/user_35_1773615406.png', '+584129214406', NULL, NULL, NULL, NULL, NULL, '31317015', 'Venezuela', 'La Victoria', NULL),
(36, 'jeanniris', 'niirisalen@gmail.com', '$2y$10$HmlYQwcMxx0NaKKRM6WDD.7eOXR51iPwSP4/hO40EhxRKmWxj9qpS', 'cliente', NULL, '2026-02-10 14:32:53', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(37, 'Vic', 'victor@gmail.com', '$2y$10$aEaVDC0arbxMLdK7h7zfdOWQ3sJMFm3gQkVkdfCBIRpjOdqrEU9pS', 'cliente', NULL, '2026-02-10 14:38:57', 'uploads/avatars/u_37_1786080567.jpg', '04129214406', 'La Samanera, El Mango', NULL, NULL, NULL, NULL, '11111111111', '', '', 'uploads/covers/c_37_1786080567.jpg'),
(38, 'TiendasOnline', 'tienda@gmail.com', '$2y$10$NiG/dnk5DS1FZltxUrRb/Ot0SxTFWbP48ANc.WLJE5zk1pn/C5JMa', 'cliente', NULL, '2026-03-15 04:01:33', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(39, 'Wismeily Palma', 'correodeprueba@gmail.com', '$2y$10$.3/V95JhOnxpK8PkDdZtROQxTGwd.4zqtKLOUvcQ20nvcZxLDlXRq', 'cliente', NULL, '2026-03-17 00:08:29', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(40, 'Ye', 'y@gmail.com', '$2y$10$Eo6fCH7ueQAOQLPaI9oId.uUHYzGwgSadQKCDOBBusfMKQXWV.p6a', 'cliente', NULL, '2026-03-17 11:02:31', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(41, 'Wismeily Wismeily Palma', 'wismeildfdfy1@gmail.com', '$2y$10$9Bx1aG6BopV47c.EZdPRVO3TZw6Z0Q2Mc0ACdTRR4DwvTo11LyBxW', 'cliente', NULL, '2026-08-07 03:53:32', NULL, '+584129214406', 'La Samanera, El Mango', NULL, NULL, NULL, NULL, '31317015', 'Venezuela', 'La Victoria', NULL),
(101, 'Carlos Tech', 'carlos@megamarket.com', '$2y$10$/L278n9Ig072D05ZQRD5feIbskR1li18v6DI4bSLEQTACPYqsEsMW', 'vendedor', 'TechStore La Victoria', '2026-09-16 00:34:00', NULL, '+58 412-1111111', 'La Victoria, Aragua', 'Especialistas en la última tecnología móvil y gadgets.', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(102, 'Mariana Audio', 'mariana@megamarket.com', '$2y$10$/L278n9Ig072D05ZQRD5feIbskR1li18v6DI4bSLEQTACPYqsEsMW', 'vendedor', 'Sonido Pro Aragua', '2026-09-16 00:34:00', NULL, '+58 412-2222222', 'Maracay, Aragua', 'Audio de alta fidelidad, audífonos y cornetas.', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(103, 'ElectroPC Pro', 'electro@megamarket.com', '$2y$10$/L278n9Ig072D05ZQRD5feIbskR1li18v6DI4bSLEQTACPYqsEsMW', 'vendedor', 'ElectroPC Solutions', '2026-09-16 00:34:00', NULL, '+58 412-3333333', 'Cagua, Aragua', 'Laptops, partes y equipos de computación.', NULL, NULL, NULL, NULL, NULL, NULL, NULL),
(104, 'Wisme', 'wiss@gmail.com', '$2y$10$0PaWEYdCferyRJjgjVHHpOBISa47Dqo74J.F5Z1dIt5f0uOgUXONq', 'cliente', NULL, '2026-09-16 00:47:04', 'uploads/avatars/u_104_1789519712.jpg', '+584129214406', NULL, NULL, NULL, NULL, NULL, '31317015', 'Venezuela', 'La Victoria', NULL),
(105, 'de@gmail.com', 'de@gmail.com', '$2y$10$/L278n9Ig072D05ZQRD5feIbskR1li18v6DI4bSLEQTACPYqsEsMW', 'cliente', NULL, '2026-09-16 01:13:06', NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL, NULL);

--
-- Índices para tablas volcadas
--

--
-- Indices de la tabla `admin_messages`
--
ALTER TABLE `admin_messages`
  ADD PRIMARY KEY (`id`);

--
-- Indices de la tabla `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `slug` (`slug`);

--
-- Indices de la tabla `messages`
--
ALTER TABLE `messages`
  ADD PRIMARY KEY (`id`),
  ADD KEY `sender_id` (`sender_id`),
  ADD KEY `receiver_id` (`receiver_id`);

--
-- Indices de la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indices de la tabla `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD KEY `buyer_id` (`buyer_id`),
  ADD KEY `orders_ibfk_1` (`product_id`);

--
-- Indices de la tabla `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indices de la tabla `product_images`
--
ALTER TABLE `product_images`
  ADD PRIMARY KEY (`id`),
  ADD KEY `product_id` (`product_id`);

--
-- Indices de la tabla `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `product_id` (`product_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indices de la tabla `seller_reviews`
--
ALTER TABLE `seller_reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `seller_id` (`seller_id`,`user_id`),
  ADD KEY `user_id` (`user_id`);

--
-- Indices de la tabla `settings`
--
ALTER TABLE `settings`
  ADD PRIMARY KEY (`setting_key`);

--
-- Indices de la tabla `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `email` (`email`);

--
-- AUTO_INCREMENT de las tablas volcadas
--

--
-- AUTO_INCREMENT de la tabla `admin_messages`
--
ALTER TABLE `admin_messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT de la tabla `messages`
--
ALTER TABLE `messages`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=2;

--
-- AUTO_INCREMENT de la tabla `products`
--
ALTER TABLE `products`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=72;

--
-- AUTO_INCREMENT de la tabla `product_images`
--
ALTER TABLE `product_images`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `product_reviews`
--
ALTER TABLE `product_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `seller_reviews`
--
ALTER TABLE `seller_reviews`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT;

--
-- AUTO_INCREMENT de la tabla `users`
--
ALTER TABLE `users`
  MODIFY `id` int(11) NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=106;

--
-- Restricciones para tablas volcadas
--

--
-- Filtros para la tabla `messages`
--
ALTER TABLE `messages`
  ADD CONSTRAINT `messages_ibfk_1` FOREIGN KEY (`sender_id`) REFERENCES `users` (`id`),
  ADD CONSTRAINT `messages_ibfk_2` FOREIGN KEY (`receiver_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `notifications_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `orders_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `orders_ibfk_2` FOREIGN KEY (`buyer_id`) REFERENCES `users` (`id`);

--
-- Filtros para la tabla `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `products_ibfk_1` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `product_images`
--
ALTER TABLE `product_images`
  ADD CONSTRAINT `product_images_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `product_reviews`
--
ALTER TABLE `product_reviews`
  ADD CONSTRAINT `product_reviews_ibfk_1` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `product_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;

--
-- Filtros para la tabla `seller_reviews`
--
ALTER TABLE `seller_reviews`
  ADD CONSTRAINT `seller_reviews_ibfk_1` FOREIGN KEY (`seller_id`) REFERENCES `users` (`id`) ON DELETE CASCADE,
  ADD CONSTRAINT `seller_reviews_ibfk_2` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
