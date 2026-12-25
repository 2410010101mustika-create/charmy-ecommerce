-- =====================================================================
-- 002_midtrans_vouchers.sql  (migrasi AMAN & idempoten bila dijalankan lewat tools/migrate.php)
-- Menambah dukungan Midtrans, voucher, dan banner promo.
-- TIDAK menghapus/mengubah nama tabel atau kolom lama, tidak menghapus data.
-- BACKUP database dulu:  mysqldump -u root charmy_db > backup_sebelum_002.sql
-- =====================================================================

-- 1) payments: data transaksi Midtrans
ALTER TABLE `payments` ADD COLUMN `midtrans_order_id` varchar(64) DEFAULT NULL AFTER `order_id`;
ALTER TABLE `payments` ADD COLUMN `snap_token` varchar(255) DEFAULT NULL;
ALTER TABLE `payments` ADD COLUMN `transaction_id` varchar(64) DEFAULT NULL;
ALTER TABLE `payments` ADD COLUMN `payment_type` varchar(40) DEFAULT NULL;
ALTER TABLE `payments` ADD COLUMN `gateway_status` varchar(30) DEFAULT NULL;
ALTER TABLE `payments` ADD COLUMN `fraud_status` varchar(20) DEFAULT NULL;
ALTER TABLE `payments` ADD UNIQUE KEY `uq_payments_midtrans_order` (`midtrans_order_id`);

-- 2) orders: kode voucher yang dipakai (nilai potongan memakai kolom `discount` yang sudah ada)
ALTER TABLE `orders` ADD COLUMN `voucher_code` varchar(40) DEFAULT NULL;

-- 3) Log notifikasi Midtrans (mencegah callback ganda diproses dua kali)
CREATE TABLE IF NOT EXISTS `midtrans_events` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `event_hash` char(64) NOT NULL,
  `midtrans_order_id` varchar(64) NOT NULL,
  `transaction_status` varchar(30) DEFAULT NULL,
  `status_code` varchar(10) DEFAULT NULL,
  `received_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_midtrans_event_hash` (`event_hash`),
  KEY `idx_midtrans_events_order` (`midtrans_order_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 4) Voucher
CREATE TABLE IF NOT EXISTS `vouchers` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `code` varchar(40) NOT NULL,
  `description` varchar(150) DEFAULT NULL,
  `type` enum('percent','fixed') NOT NULL DEFAULT 'percent',
  `value` decimal(12,2) NOT NULL,
  `min_purchase` decimal(12,2) NOT NULL DEFAULT 0.00,
  `max_discount` decimal(12,2) DEFAULT NULL,
  `quota` int UNSIGNED DEFAULT NULL,
  `used_count` int UNSIGNED NOT NULL DEFAULT 0,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  UNIQUE KEY `uq_vouchers_code` (`code`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- 5) Banner promo (dikelola admin)
CREATE TABLE IF NOT EXISTS `banners` (
  `id` int UNSIGNED NOT NULL AUTO_INCREMENT,
  `title` varchar(120) NOT NULL,
  `subtitle` varchar(200) DEFAULT NULL,
  `image` varchar(255) DEFAULT NULL,
  `link_url` varchar(255) DEFAULT NULL,
  `sort_order` int NOT NULL DEFAULT 0,
  `starts_at` datetime DEFAULT NULL,
  `ends_at` datetime DEFAULT NULL,
  `is_active` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
