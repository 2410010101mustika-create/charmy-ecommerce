-- phpMyAdmin SQL Dump
-- version 5.2.1
-- https://www.phpmyadmin.net/
--
-- Host: 127.0.0.1
-- Waktu pembuatan: 19 Okt 2026 pada 03.01
-- Versi server: 10.4.32-MariaDB
-- Versi PHP: 8.2.12

SET SQL_MODE = "NO_AUTO_VALUE_ON_ZERO";
START TRANSACTION;
SET time_zone = "+00:00";


/*!40101 SET @OLD_CHARACTER_SET_CLIENT=@@CHARACTER_SET_CLIENT */;
/*!40101 SET @OLD_CHARACTER_SET_RESULTS=@@CHARACTER_SET_RESULTS */;
/*!40101 SET @OLD_COLLATION_CONNECTION=@@COLLATION_CONNECTION */;
/*!40101 SET NAMES utf8mb4 */;

--
-- Database: `charmy_db`
--

-- --------------------------------------------------------

--
-- Struktur dari tabel `addresses`
--

CREATE TABLE `addresses` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `label` varchar(50) NOT NULL DEFAULT 'Rumah',
  `recipient_name` varchar(100) NOT NULL,
  `phone` varchar(20) NOT NULL,
  `address_line` varchar(255) NOT NULL,
  `city` varchar(80) NOT NULL,
  `province` varchar(80) NOT NULL,
  `postal_code` varchar(10) DEFAULT NULL,
  `is_default` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `addresses`
--

INSERT INTO `addresses` (`id`, `user_id`, `label`, `recipient_name`, `phone`, `address_line`, `city`, `province`, `postal_code`, `is_default`, `created_at`) VALUES
(1, 2, 'Rumah', 'Ariana Putri', '081234567891', 'Jl. Ahmad Yani No. 25', 'Banjarmasin', 'Kalimantan Selatan', '70236', 1, '2026-10-19 01:00:09'),
(2, 3, 'Rumah', 'Nadia Safitri', '081234567892', 'Jl. Pramuka No. 18', 'Banjarmasin', 'Kalimantan Selatan', '70249', 1, '2026-10-19 01:00:09'),
(3, 4, 'Rumah', 'Dina Maharani', '081234567893', 'Jl. Sultan Adam No. 10', 'Banjarmasin', 'Kalimantan Selatan', '70122', 1, '2026-10-19 01:00:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `carts`
--

CREATE TABLE `carts` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `carts`
--

INSERT INTO `carts` (`id`, `user_id`, `created_at`, `updated_at`) VALUES
(1, 2, '2026-10-19 01:00:09', '2026-10-19 01:00:09'),
(2, 3, '2026-10-19 01:00:09', '2026-10-19 01:00:09'),
(3, 4, '2026-10-19 01:00:09', '2026-10-19 01:00:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `cart_items`
--

CREATE TABLE `cart_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `cart_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL DEFAULT 1,
  `added_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `cart_items`
--

INSERT INTO `cart_items` (`id`, `cart_id`, `product_id`, `quantity`, `added_at`) VALUES
(1, 1, 1, 1, '2026-10-19 01:00:09'),
(2, 1, 3, 2, '2026-10-19 01:00:09'),
(3, 2, 2, 1, '2026-10-19 01:00:09'),
(4, 3, 4, 1, '2026-10-19 01:00:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `categories`
--

CREATE TABLE `categories` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(80) NOT NULL,
  `slug` varchar(100) NOT NULL,
  `description` varchar(255) DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `categories`
--

INSERT INTO `categories` (`id`, `name`, `slug`, `description`) VALUES
(1, 'Keychain', 'keychain', 'Gantungan kunci lucu dan unik untuk tas maupun kunci.'),
(2, 'Bag Charm', 'bag-charm', 'Aksesoris untuk mempercantik tas.'),
(3, 'Phone Charm', 'phone-charm', 'Aksesoris manik-manik untuk handphone.');

-- --------------------------------------------------------

--
-- Struktur dari tabel `notifications`
--

CREATE TABLE `notifications` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `type` enum('pesanan','pembayaran','pengiriman','promosi') NOT NULL,
  `title` varchar(150) NOT NULL,
  `message` varchar(300) NOT NULL,
  `is_read` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `notifications`
--

INSERT INTO `notifications` (`id`, `user_id`, `order_id`, `type`, `title`, `message`, `is_read`, `created_at`) VALUES
(1, 2, 1, 'pesanan', 'Pesanan sedang diproses', 'Pesanan CHM-261019-001 sedang diproses oleh admin.', 0, '2026-10-18 11:00:00'),
(2, 3, 2, 'pengiriman', 'Pesanan telah dikirim', 'Pesanan CHM-261019-002 telah dikirim menggunakan J&T Express.', 0, '2026-10-18 09:10:00'),
(3, 4, 3, 'pembayaran', 'Pembayaran sedang diverifikasi', 'Bukti pembayaran pesanan CHM-261019-003 sedang diperiksa oleh admin.', 0, '2026-10-19 08:10:00'),
(4, 2, NULL, 'promosi', 'Promo CHARMY', 'Dapatkan promo menarik untuk pembelian produk CHARMY.', 1, '2026-10-17 12:00:00');

-- --------------------------------------------------------

--
-- Struktur dari tabel `orders`
--

CREATE TABLE `orders` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_code` varchar(30) NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `address_id` int(10) UNSIGNED DEFAULT NULL,
  `shipping_name` varchar(100) NOT NULL,
  `shipping_phone` varchar(20) NOT NULL,
  `shipping_address` varchar(400) NOT NULL,
  `subtotal` decimal(12,2) NOT NULL,
  `shipping_cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `discount` decimal(12,2) NOT NULL DEFAULT 0.00,
  `total_amount` decimal(12,2) GENERATED ALWAYS AS (`subtotal` + `shipping_cost` - `discount`) STORED,
  `payment_method` enum('transfer_bank','e_wallet','qris') NOT NULL,
  `payment_status` enum('menunggu_pembayaran','menunggu_verifikasi','lunas','ditolak','kedaluwarsa') NOT NULL DEFAULT 'menunggu_pembayaran',
  `order_status` enum('menunggu_pembayaran','menunggu_verifikasi','diproses','dikirim','selesai','dibatalkan') NOT NULL DEFAULT 'menunggu_pembayaran',
  `notes` varchar(255) DEFAULT NULL,
  `ordered_at` datetime NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `orders`
--

INSERT INTO `orders` (`id`, `order_code`, `user_id`, `address_id`, `shipping_name`, `shipping_phone`, `shipping_address`, `subtotal`, `shipping_cost`, `discount`, `payment_method`, `payment_status`, `order_status`, `notes`, `ordered_at`, `updated_at`) VALUES
(1, 'CHM-261019-001', 2, 1, 'Ariana Putri', '081234567891', 'Jl. Ahmad Yani No. 25, Banjarmasin, Kalimantan Selatan 70236', 64900.00, 10000.00, 0.00, 'qris', 'lunas', 'diproses', 'Tolong dikemas dengan aman.', '2026-10-18 10:15:00', '2026-10-19 01:00:09'),
(2, 'CHM-261019-002', 3, 2, 'Nadia Safitri', '081234567892', 'Jl. Pramuka No. 18, Banjarmasin, Kalimantan Selatan 70249', 35000.00, 10000.00, 5000.00, 'e_wallet', 'lunas', 'dikirim', 'Mohon segera diproses.', '2026-10-17 14:30:00', '2026-10-19 01:00:09'),
(3, 'CHM-261019-003', 4, 3, 'Dina Maharani', '081234567893', 'Jl. Sultan Adam No. 10, Banjarmasin, Kalimantan Selatan 70122', 30000.00, 10000.00, 0.00, 'transfer_bank', 'menunggu_verifikasi', 'menunggu_verifikasi', 'Bukti pembayaran sudah dikirim.', '2026-10-19 08:00:00', '2026-10-19 01:00:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `order_items`
--

CREATE TABLE `order_items` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `product_name` varchar(120) NOT NULL,
  `unit_price` decimal(12,2) NOT NULL,
  `quantity` int(10) UNSIGNED NOT NULL,
  `subtotal` decimal(12,2) GENERATED ALWAYS AS (`unit_price` * `quantity`) STORED
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `order_items`
--

INSERT INTO `order_items` (`id`, `order_id`, `product_id`, `product_name`, `unit_price`, `quantity`) VALUES
(1, 1, 1, 'Ganci Boneka Kucing', 14900.00, 1),
(2, 1, 3, 'Hiasan HP Manik-Manik Aesthetic', 15000.00, 2),
(3, 2, 2, 'Boneka Kucing & Anjing', 35000.00, 1),
(4, 3, 3, 'Hiasan HP Manik-Manik Aesthetic', 15000.00, 2);

-- --------------------------------------------------------

--
-- Struktur dari tabel `payments`
--

CREATE TABLE `payments` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `method` enum('transfer_bank','e_wallet','qris') NOT NULL,
  `amount` decimal(12,2) NOT NULL,
  `status` enum('menunggu_pembayaran','menunggu_verifikasi','lunas','ditolak','kedaluwarsa') NOT NULL DEFAULT 'menunggu_pembayaran',
  `proof_image` varchar(255) DEFAULT NULL,
  `payer_note` varchar(255) DEFAULT NULL,
  `paid_at` datetime DEFAULT NULL,
  `verified_by` int(10) UNSIGNED DEFAULT NULL,
  `verified_at` datetime DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `payments`
--

INSERT INTO `payments` (`id`, `order_id`, `method`, `amount`, `status`, `proof_image`, `payer_note`, `paid_at`, `verified_by`, `verified_at`, `created_at`) VALUES
(1, 1, 'qris', 74900.00, 'lunas', 'uploads/payments/payment-001.jpg', 'Pembayaran QRIS atas nama Ariana Putri', '2026-10-18 10:20:00', 1, '2026-10-18 10:35:00', '2026-10-19 01:00:09'),
(2, 2, 'e_wallet', 40000.00, 'lunas', 'uploads/payments/payment-002.jpg', 'Pembayaran e-wallet', '2026-10-17 14:35:00', 1, '2026-10-17 14:50:00', '2026-10-19 01:00:09'),
(3, 3, 'transfer_bank', 40000.00, 'menunggu_verifikasi', 'uploads/payments/payment-003.jpg', 'Transfer bank atas nama Dina Maharani', '2026-10-19 08:05:00', NULL, NULL, '2026-10-19 01:00:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `products`
--

CREATE TABLE `products` (
  `id` int(10) UNSIGNED NOT NULL,
  `category_id` int(10) UNSIGNED NOT NULL,
  `name` varchar(120) NOT NULL,
  `slug` varchar(140) NOT NULL,
  `description` text DEFAULT NULL,
  `price` decimal(12,2) NOT NULL,
  `stock` int(10) UNSIGNED NOT NULL DEFAULT 0,
  `low_stock_threshold` int(10) UNSIGNED NOT NULL DEFAULT 10,
  `image` varchar(255) DEFAULT NULL,
  `status` enum('aktif','nonaktif') NOT NULL DEFAULT 'aktif',
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `products`
--

INSERT INTO `products` (`id`, `category_id`, `name`, `slug`, `description`, `price`, `stock`, `low_stock_threshold`, `image`, `status`, `created_at`, `updated_at`) VALUES
(1, 1, 'Ganci Boneka Kucing', 'ganci-boneka-kucing', 'Gantungan kunci boneka kucing berbahan lembut dengan desain lucu dan cocok untuk tas.', 14900.00, 18, 5, 'images/products/ganci-boneka-kucing.jpg', 'aktif', '2026-10-19 01:00:09', '2026-10-19 01:00:09'),
(2, 1, 'Boneka Kucing & Anjing', 'boneka-kucing-dan-anjing', 'Gantungan boneka lucu dengan karakter kucing dan anjing yang cocok untuk koleksi maupun aksesoris tas.', 35000.00, 12, 5, 'images/products/boneka-kucing-anjing.jpg', 'aktif', '2026-10-19 01:00:09', '2026-10-19 01:00:09'),
(3, 2, 'Hiasan HP Manik-Manik Aesthetic', 'hiasan-hp-manik-manik-aesthetic', 'Aksesoris manik-manik dengan desain aesthetic untuk mempercantik handphone.', 15000.00, 25, 5, 'images/products/hiasan-hp-manik-manik.jpg', 'aktif', '2026-10-19 01:00:09', '2026-10-19 01:00:09'),
(4, 2, 'Gantungan Manik-Manik Aesthetic', 'gantungan-manik-manik-aesthetic', 'Gantungan manik-manik warna pastel yang cocok dipasang pada tas.', 18000.00, 20, 5, 'images/products/gantungan-manik-manik.jpg', 'aktif', '2026-10-19 01:00:09', '2026-10-19 01:00:09'),
(5, 3, 'Phone Charm Colorful', 'phone-charm-colorful', 'Phone charm dengan kombinasi manik-manik warna-warni yang cute dan aesthetic.', 12000.00, 30, 5, 'images/products/phone-charm-colorful.jpg', 'aktif', '2026-10-19 01:00:09', '2026-10-19 01:00:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `reviews`
--

CREATE TABLE `reviews` (
  `id` int(10) UNSIGNED NOT NULL,
  `user_id` int(10) UNSIGNED NOT NULL,
  `product_id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED DEFAULT NULL,
  `rating` tinyint(3) UNSIGNED NOT NULL,
  `comment` varchar(500) DEFAULT NULL,
  `is_visible` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` datetime NOT NULL DEFAULT current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `reviews`
--

INSERT INTO `reviews` (`id`, `user_id`, `product_id`, `order_id`, `rating`, `comment`, `is_visible`, `created_at`) VALUES
(1, 2, 1, 1, 5, 'Barangnya lucu banget dan sesuai dengan gambar.', 1, '2026-10-19 09:00:09'),
(2, 3, 2, 2, 5, 'Boneka sangat lucu, kualitasnya bagus dan packing aman.', 1, '2026-10-19 09:00:09'),
(3, 4, 3, NULL, 4, 'Manik-maniknya cantik dan cocok untuk HP.', 1, '2026-10-19 09:00:09');

-- --------------------------------------------------------

--
-- Struktur dari tabel `shipping`
--

CREATE TABLE `shipping` (
  `id` int(10) UNSIGNED NOT NULL,
  `order_id` int(10) UNSIGNED NOT NULL,
  `courier` varchar(50) DEFAULT NULL,
  `tracking_number` varchar(50) DEFAULT NULL,
  `cost` decimal(12,2) NOT NULL DEFAULT 0.00,
  `status` enum('belum_dikirim','dikemas','dikirim','diterima','dikembalikan') NOT NULL DEFAULT 'belum_dikirim',
  `shipped_at` datetime DEFAULT NULL,
  `estimated_arrival` date DEFAULT NULL,
  `delivered_at` datetime DEFAULT NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `shipping`
--

INSERT INTO `shipping` (`id`, `order_id`, `courier`, `tracking_number`, `cost`, `status`, `shipped_at`, `estimated_arrival`, `delivered_at`) VALUES
(1, 1, 'JNE', NULL, 10000.00, 'dikemas', NULL, '2026-10-21', NULL),
(2, 2, 'J&T Express', 'JP1234567890', 10000.00, 'dikirim', '2026-10-18 09:00:00', '2026-10-20', NULL),
(3, 3, NULL, NULL, 10000.00, 'belum_dikirim', NULL, NULL, NULL);

-- --------------------------------------------------------

--
-- Struktur dari tabel `users`
--

CREATE TABLE `users` (
  `id` int(10) UNSIGNED NOT NULL,
  `name` varchar(100) NOT NULL,
  `email` varchar(150) NOT NULL,
  `password_hash` varchar(255) NOT NULL,
  `phone` varchar(20) DEFAULT NULL,
  `role` enum('customer','admin') NOT NULL DEFAULT 'customer',
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  `updated_at` timestamp NOT NULL DEFAULT current_timestamp() ON UPDATE current_timestamp()
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

--
-- Dumping data untuk tabel `users`
--

INSERT INTO `users` (`id`, `name`, `email`, `password_hash`, `phone`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Admin CHARMY', 'admin@charmy.com', '$2y$12$n3iOaHlRo8/eJ1e4Rw.fneQIQtc.6mJ2XTwZf8wiCgtX7yCoTeTS6', '081234567890', 'admin', 1, '2026-10-19 01:00:09', '2026-10-19 01:00:09'),
(2, 'Ariana Putri', 'ariana@gmail.com', '$2y$12$s9maigKzqKvEL51LN5TrTek4Jigh4CoBY9riKPWm4dMqkvyHA0Qn6', '081234567891', 'customer', 1, '2026-10-19 01:00:09', '2026-10-19 01:00:09'),
(3, 'Nadia Safitri', 'nadia@gmail.com', '$2y$12$s9maigKzqKvEL51LN5TrTek4Jigh4CoBY9riKPWm4dMqkvyHA0Qn6', '081234567892', 'customer', 1, '2026-10-19 01:00:09', '2026-10-19 01:00:09'),
(4, 'Dina Maharani', 'dina@gmail.com', '$2y$12$s9maigKzqKvEL51LN5TrTek4Jigh4CoBY9riKPWm4dMqkvyHA0Qn6', '081234567893', 'customer', 1, '2026-10-19 01:00:09', '2026-10-19 01:00:09');

--
-- Indexes for dumped tables
--

--
-- Indeks untuk tabel `addresses`
--
ALTER TABLE `addresses`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_addresses_user` (`user_id`);

--
-- Indeks untuk tabel `carts`
--
ALTER TABLE `carts`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_carts_user` (`user_id`);

--
-- Indeks untuk tabel `cart_items`
--
ALTER TABLE `cart_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_cart_product` (`cart_id`,`product_id`),
  ADD KEY `idx_cart_items_product` (`product_id`);

--
-- Indeks untuk tabel `categories`
--
ALTER TABLE `categories`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_categories_name` (`name`),
  ADD UNIQUE KEY `uq_categories_slug` (`slug`);

--
-- Indeks untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD PRIMARY KEY (`id`),
  ADD KEY `idx_notifications_user_read` (`user_id`,`is_read`),
  ADD KEY `idx_notifications_order` (`order_id`);

--
-- Indeks untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_orders_code` (`order_code`),
  ADD KEY `idx_orders_user` (`user_id`),
  ADD KEY `idx_orders_address` (`address_id`),
  ADD KEY `idx_orders_status` (`order_status`),
  ADD KEY `idx_orders_payment_status` (`payment_status`),
  ADD KEY `idx_orders_ordered_at` (`ordered_at`);

--
-- Indeks untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_order_product` (`order_id`,`product_id`),
  ADD KEY `idx_order_items_product` (`product_id`);

--
-- Indeks untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_payments_order` (`order_id`),
  ADD KEY `idx_payments_status` (`status`),
  ADD KEY `idx_payments_verified_by` (`verified_by`);

--
-- Indeks untuk tabel `products`
--
ALTER TABLE `products`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_products_name` (`name`),
  ADD UNIQUE KEY `uq_products_slug` (`slug`),
  ADD KEY `idx_products_category` (`category_id`),
  ADD KEY `idx_products_status` (`status`);

--
-- Indeks untuk tabel `reviews`
--
ALTER TABLE `reviews`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_reviews_user_product` (`user_id`,`product_id`),
  ADD KEY `idx_reviews_product` (`product_id`),
  ADD KEY `idx_reviews_order` (`order_id`);

--
-- Indeks untuk tabel `shipping`
--
ALTER TABLE `shipping`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_shipping_order` (`order_id`),
  ADD UNIQUE KEY `uq_shipping_tracking` (`tracking_number`),
  ADD KEY `idx_shipping_status` (`status`);

--
-- Indeks untuk tabel `users`
--
ALTER TABLE `users`
  ADD PRIMARY KEY (`id`),
  ADD UNIQUE KEY `uq_users_email` (`email`),
  ADD KEY `idx_users_role` (`role`);

--
-- AUTO_INCREMENT untuk tabel yang dibuang
--

--
-- AUTO_INCREMENT untuk tabel `addresses`
--
ALTER TABLE `addresses`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `carts`
--
ALTER TABLE `carts`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `cart_items`
--
ALTER TABLE `cart_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `categories`
--
ALTER TABLE `categories`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `notifications`
--
ALTER TABLE `notifications`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `orders`
--
ALTER TABLE `orders`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `order_items`
--
ALTER TABLE `order_items`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- AUTO_INCREMENT untuk tabel `payments`
--
ALTER TABLE `payments`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `products`
--
ALTER TABLE `products`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=6;

--
-- AUTO_INCREMENT untuk tabel `reviews`
--
ALTER TABLE `reviews`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `shipping`
--
ALTER TABLE `shipping`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=4;

--
-- AUTO_INCREMENT untuk tabel `users`
--
ALTER TABLE `users`
  MODIFY `id` int(10) UNSIGNED NOT NULL AUTO_INCREMENT, AUTO_INCREMENT=5;

--
-- Ketidakleluasaan untuk tabel pelimpahan (Dumped Tables)
--

--
-- Ketidakleluasaan untuk tabel `addresses`
--
ALTER TABLE `addresses`
  ADD CONSTRAINT `fk_addresses_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `carts`
--
ALTER TABLE `carts`
  ADD CONSTRAINT `fk_carts_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `cart_items`
--
ALTER TABLE `cart_items`
  ADD CONSTRAINT `fk_cart_items_cart` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_cart_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `notifications`
--
ALTER TABLE `notifications`
  ADD CONSTRAINT `fk_notifications_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_notifications_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `orders`
--
ALTER TABLE `orders`
  ADD CONSTRAINT `fk_orders_address` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `order_items`
--
ALTER TABLE `order_items`
  ADD CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `payments`
--
ALTER TABLE `payments`
  ADD CONSTRAINT `fk_payments_admin` FOREIGN KEY (`verified_by`) REFERENCES `users` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_payments_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `products`
--
ALTER TABLE `products`
  ADD CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`) ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `reviews`
--
ALTER TABLE `reviews`
  ADD CONSTRAINT `fk_reviews_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE SET NULL ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_product` FOREIGN KEY (`product_id`) REFERENCES `products` (`id`) ON DELETE CASCADE ON UPDATE CASCADE,
  ADD CONSTRAINT `fk_reviews_user` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;

--
-- Ketidakleluasaan untuk tabel `shipping`
--
ALTER TABLE `shipping`
  ADD CONSTRAINT `fk_shipping_order` FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`) ON DELETE CASCADE ON UPDATE CASCADE;
COMMIT;

/*!40101 SET CHARACTER_SET_CLIENT=@OLD_CHARACTER_SET_CLIENT */;
/*!40101 SET CHARACTER_SET_RESULTS=@OLD_CHARACTER_SET_RESULTS */;
/*!40101 SET COLLATION_CONNECTION=@OLD_COLLATION_CONNECTION */;
