-- =============================================================
-- Peko Paw – Pet Care & Pet Hotel – MySQL schema + demo data
-- Matches the Laravel migrations in the pet-paradise project.
-- Import in phpMyAdmin (Import tab) or:  mysql -u root -p < pet_paradise.sql
-- Demo logins (password for all: Peko@2026)
--   customer@pekopaw.test (role user) · admin@pekopaw.test (role admin)
-- 29 tables (v4: payment_methods – KBZPay / WavePay / bank QR codes;
--            v2.2: realtime_events – live sync of the website and the admin panel;
--            v2.3: app_settings – admin settings such as Orders → Automation).
-- v2.3 pets: age is entered as years + months (stored in date_of_birth) and size is Small / Medium / Large.
-- v2.2 order delivery workflow: Pending → Confirmed → Processing → Ready for delivery
--      → Handed over to delivery (provider, tracking no., time, note) → Delivered → Completed.
-- No slot tables: spa / hotel availability is computed from the
-- intervals stored on bookings (spa_date + start/end, hotel check-in/check-out).
-- Dates are relative to the day you import, so slots are always upcoming.
-- =============================================================

SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

CREATE DATABASE IF NOT EXISTS `pet_paradise` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `pet_paradise`;

DROP TABLE IF EXISTS `app_settings`, `realtime_events`, `notifications`, `booking_pets`, `booking_items`, `booking_status_history`, `payments`, `payment_methods`, `bookings`, `hotel_slots`, `rooms`, `room_types`, `spa_slots`, `services`,
  `spa_packages`, `product_reviews`, `order_status_history`, `order_items`, `orders`, `cart_items`, `carts`,
  `inventories`, `products`, `product_categories`, `addresses`, `pets`, `animal_categories`, `sessions`,
  `password_reset_tokens`, `users`, `migrations`;

-- Laravel's migration log (so `php artisan migrate` knows these tables already exist)
CREATE TABLE `migrations` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `migration` VARCHAR(255) NOT NULL,
  `batch` INT NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `users` (
  `user_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `email` VARCHAR(150) NOT NULL,
  `password` VARCHAR(255) NOT NULL,
  `phone` VARCHAR(11) NULL,
  `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `remember_token` VARCHAR(100) NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`user_id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_phone_unique` (`phone`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `password_reset_tokens` (
  `email` VARCHAR(255) NOT NULL,
  `token` VARCHAR(255) NOT NULL,
  `created_at` TIMESTAMP NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `sessions` (
  `id` VARCHAR(255) NOT NULL,
  `user_id` BIGINT UNSIGNED NULL,
  `ip_address` VARCHAR(45) NULL,
  `user_agent` TEXT NULL,
  `payload` LONGTEXT NOT NULL,
  `last_activity` INT NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `animal_categories` (
  `animal_category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  PRIMARY KEY (`animal_category_id`),
  UNIQUE KEY `animal_categories_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `pets` (
  `pet_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `animal_category_id` INT UNSIGNED NOT NULL,
  `name` VARCHAR(100) NOT NULL,
  `breed` VARCHAR(100) NULL,
  `date_of_birth` DATE NULL,
  `gender` ENUM('male','female','unknown') NOT NULL DEFAULT 'unknown',
  `weight_kg` DECIMAL(6,2) NULL,
  `size` ENUM('small','medium','large') NULL,
  `medical_notes` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pet_id`),
  CONSTRAINT `pets_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `pets_animal_category_id_foreign` FOREIGN KEY (`animal_category_id`) REFERENCES `animal_categories` (`animal_category_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `addresses` (
  `address_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `recipient_name` VARCHAR(100) NOT NULL,
  `phone` VARCHAR(11) NOT NULL,
  `street_address` TEXT NOT NULL,
  `township` VARCHAR(100) NOT NULL,
  `city` VARCHAR(100) NOT NULL,
  `postal_code` VARCHAR(20) NULL,
  `is_default` TINYINT(1) NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`address_id`),
  CONSTRAINT `addresses_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_categories` (
  `product_category_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `slug` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`product_category_id`),
  UNIQUE KEY `product_categories_name_unique` (`name`),
  UNIQUE KEY `product_categories_slug_unique` (`slug`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
  `product_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_category_id` INT UNSIGNED NOT NULL,
  `animal_category_id` INT UNSIGNED NULL,
  `name` VARCHAR(150) NOT NULL,
  `sku` VARCHAR(80) NOT NULL,
  `description` TEXT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `image_url` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`product_id`),
  UNIQUE KEY `products_sku_unique` (`sku`),
  CONSTRAINT `products_product_category_id_foreign` FOREIGN KEY (`product_category_id`) REFERENCES `product_categories` (`product_category_id`),
  CONSTRAINT `products_animal_category_id_foreign` FOREIGN KEY (`animal_category_id`) REFERENCES `animal_categories` (`animal_category_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `inventories` (
  `inventory_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `stock_quantity` INT UNSIGNED NOT NULL DEFAULT 0,
  `reorder_level` INT UNSIGNED NOT NULL DEFAULT 5,
  `last_updated` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
  PRIMARY KEY (`inventory_id`),
  UNIQUE KEY `inventories_product_id_unique` (`product_id`),
  CONSTRAINT `inventories_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `carts` (
  `cart_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`cart_id`),
  UNIQUE KEY `carts_user_id_unique` (`user_id`),
  CONSTRAINT `carts_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cart_items` (
  `cart_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `cart_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `added_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cart_item_id`),
  UNIQUE KEY `cart_items_cart_id_product_id_unique` (`cart_id`, `product_id`),
  CONSTRAINT `cart_items_cart_id_foreign` FOREIGN KEY (`cart_id`) REFERENCES `carts` (`cart_id`) ON DELETE CASCADE,
  CONSTRAINT `cart_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
  `order_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `address_id` BIGINT UNSIGNED NULL,
  `recipient_name` VARCHAR(100) NOT NULL,
  `delivery_phone` VARCHAR(11) NOT NULL,
  `delivery_address` TEXT NOT NULL,
  `subtotal` DECIMAL(10,2) NOT NULL,
  `delivery_fee` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `discount` DECIMAL(10,2) NOT NULL DEFAULT 0,
  `total_amount` DECIMAL(10,2) NOT NULL,
  `payment_status` ENUM('unpaid','pending','paid','failed','refunded') NOT NULL DEFAULT 'unpaid',
  `order_status` ENUM('pending','confirmed','packed','shipped','delivered','cancelled','return_requested','returned','completed','processing','ready_for_delivery','handed_over') NOT NULL DEFAULT 'pending',
  `tracking_number` VARCHAR(100) NULL,
  `delivery_provider` VARCHAR(100) NULL,
  `handed_over_at` DATETIME NULL,
  `handed_over_by` BIGINT UNSIGNED NULL,
  `receipt_reminded_at` TIMESTAMP NULL,
  `delivery_note` VARCHAR(500) NULL,
  `customer_note` TEXT NULL,
  `delivered_at` DATETIME NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`order_id`),
  KEY `orders_order_status_created_at_index` (`order_status`, `created_at`),
  KEY `orders_user_id_created_at_index` (`user_id`, `created_at`),
  CONSTRAINT `orders_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `orders_address_id_foreign` FOREIGN KEY (`address_id`) REFERENCES `addresses` (`address_id`) ON DELETE SET NULL,
  CONSTRAINT `orders_handed_over_by_foreign` FOREIGN KEY (`handed_over_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
  `order_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `product_id` BIGINT UNSIGNED NULL,
  `product_name` VARCHAR(150) NOT NULL,
  `quantity` INT UNSIGNED NOT NULL,
  `unit_price` DECIMAL(10,2) NOT NULL,
  `line_total` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`order_item_id`),
  CONSTRAINT `order_items_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `order_items_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_status_history` (
  `order_status_history_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NOT NULL,
  `changed_by` BIGINT UNSIGNED NULL,
  `status` ENUM('pending','confirmed','packed','shipped','delivered','cancelled','return_requested','returned','completed','processing','ready_for_delivery','handed_over') NOT NULL,
  `note` VARCHAR(500) NULL,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`order_status_history_id`),
  CONSTRAINT `order_status_history_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`) ON DELETE CASCADE,
  CONSTRAINT `order_status_history_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `product_reviews` (
  `product_review_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `product_id` BIGINT UNSIGNED NOT NULL,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `order_item_id` BIGINT UNSIGNED NULL,
  `rating` TINYINT UNSIGNED NOT NULL,
  `comment` TEXT NULL,
  `is_visible` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`product_review_id`),
  UNIQUE KEY `product_reviews_product_id_user_id_unique` (`product_id`, `user_id`),
  CONSTRAINT `product_reviews_product_id_foreign` FOREIGN KEY (`product_id`) REFERENCES `products` (`product_id`) ON DELETE CASCADE,
  CONSTRAINT `product_reviews_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`) ON DELETE CASCADE,
  CONSTRAINT `product_reviews_order_item_id_foreign` FOREIGN KEY (`order_item_id`) REFERENCES `order_items` (`order_item_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `spa_packages` (
  `spa_package_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`spa_package_id`),
  UNIQUE KEY `spa_packages_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Stand-alone add-on services (no package link – chosen freely on top of any package)
CREATE TABLE `services` (
  `service_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(150) NOT NULL,
  `description` TEXT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL,
  `price` DECIMAL(10,2) NOT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`service_id`),
  UNIQUE KEY `services_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `room_types` (
  `room_type_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `description` TEXT NULL,
  `price_per_night` DECIMAL(10,2) NOT NULL,
  `max_pets` SMALLINT UNSIGNED NOT NULL DEFAULT 1,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  PRIMARY KEY (`room_type_id`),
  UNIQUE KEY `room_types_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `rooms` (
  `room_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `room_type_id` INT UNSIGNED NOT NULL,
  `room_number` VARCHAR(50) NOT NULL,
  `status` ENUM('available','occupied','cleaning','maintenance') NOT NULL DEFAULT 'available',
  `description` TEXT NULL,
  PRIMARY KEY (`room_id`),
  UNIQUE KEY `rooms_room_number_unique` (`room_number`),
  CONSTRAINT `rooms_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`room_type_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- One table for spa and hotel bookings.
--   spa   → spa_date + spa_start_time + spa_end_time (end = start + package + add-on minutes); hotel columns NULL
--   hotel → room_type_id + hotel_checkin_date + hotel_checkout_date (room_id at check-in); spa columns NULL
CREATE TABLE `bookings` (
  `booking_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `user_id` BIGINT UNSIGNED NOT NULL,
  `pet_id` BIGINT UNSIGNED NOT NULL,
  `booking_type` ENUM('spa','hotel') NOT NULL,
  `spa_date` DATE NULL,
  `spa_start_time` TIME NULL,
  `spa_end_time` TIME NULL,
  `room_type_id` INT UNSIGNED NULL,
  `room_id` INT UNSIGNED NULL,
  `hotel_checkin_date` DATE NULL,
  `hotel_checkout_date` DATE NULL,
  `handled_by` BIGINT UNSIGNED NULL,
  `token` VARCHAR(64) NOT NULL,
  `token_status` ENUM('active','used','expired','cancelled') NOT NULL DEFAULT 'active',
  `total_amount` DECIMAL(10,2) NOT NULL,
  `booking_status` ENUM('pending','confirmed','checked_in','service_finished','completed','cancelled') NOT NULL DEFAULT 'pending',
  `customer_note` TEXT NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`booking_id`),
  UNIQUE KEY `bookings_token_unique` (`token`),
  KEY `bookings_spa_overlap_index` (`booking_type`, `spa_date`, `booking_status`),
  KEY `bookings_hotel_overlap_index` (`room_type_id`, `hotel_checkin_date`, `hotel_checkout_date`),
  KEY `bookings_booking_status_created_at_index` (`booking_status`, `created_at`),
  CONSTRAINT `bookings_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`user_id`),
  CONSTRAINT `bookings_pet_id_foreign` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`pet_id`),
  CONSTRAINT `bookings_room_type_id_foreign` FOREIGN KEY (`room_type_id`) REFERENCES `room_types` (`room_type_id`),
  CONSTRAINT `bookings_room_id_foreign` FOREIGN KEY (`room_id`) REFERENCES `rooms` (`room_id`),
  CONSTRAINT `bookings_handled_by_foreign` FOREIGN KEY (`handled_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL,
  CONSTRAINT `bookings_interval_check` CHECK (
    (`booking_type` = 'spa' AND `spa_date` IS NOT NULL AND `spa_start_time` IS NOT NULL AND `spa_end_time` IS NOT NULL
      AND `spa_end_time` > `spa_start_time`
      AND `room_type_id` IS NULL AND `room_id` IS NULL AND `hotel_checkin_date` IS NULL AND `hotel_checkout_date` IS NULL)
    OR (`booking_type` = 'hotel' AND `room_type_id` IS NOT NULL AND `hotel_checkin_date` IS NOT NULL AND `hotel_checkout_date` IS NOT NULL
      AND `hotel_checkout_date` > `hotel_checkin_date`
      AND `spa_date` IS NULL AND `spa_start_time` IS NULL AND `spa_end_time` IS NULL)
  )
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v4: payment options managed in Admin → Payment methods. type 'manual' = customer scans the QR / transfers,
-- sends the transaction ID (+ screenshot) and an admin verifies; 'online' = card gateway, paid instantly.
-- qr_image is a path on Laravel's public disk (storage/app/public/payment-qr/...).
CREATE TABLE `payment_methods` (
  `payment_method_id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(50) NOT NULL,
  `type` ENUM('manual','online') NOT NULL DEFAULT 'manual',
  `account_name` VARCHAR(100) NULL,
  `account_number` VARCHAR(50) NULL,
  `instructions` TEXT NULL,
  `qr_image` VARCHAR(255) NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `sort_order` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`payment_method_id`),
  UNIQUE KEY `payment_methods_name_unique` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- payment_method keeps the method's name at the time of payment (history survives if the method is deleted);
-- payment_method_id links to the current method (NULL for Cash at the counter). submitted_at = customer sent proof.
CREATE TABLE `payments` (
  `payment_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `order_id` BIGINT UNSIGNED NULL,
  `booking_id` BIGINT UNSIGNED NULL,
  `payment_method` VARCHAR(50) NOT NULL,
  `payment_method_id` INT UNSIGNED NULL,
  `amount` DECIMAL(10,2) NOT NULL,
  `payment_status` ENUM('pending','paid','failed','refunded') NOT NULL DEFAULT 'pending',
  `transaction_reference` VARCHAR(150) NULL,
  `receipt_image` VARCHAR(255) NULL,
  `submitted_at` DATETIME NULL,
  `paid_at` DATETIME NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`payment_id`),
  KEY `payments_payment_status_index` (`payment_status`),
  CONSTRAINT `payments_order_id_foreign` FOREIGN KEY (`order_id`) REFERENCES `orders` (`order_id`),
  CONSTRAINT `payments_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`),
  CONSTRAINT `payments_payment_method_id_foreign` FOREIGN KEY (`payment_method_id`) REFERENCES `payment_methods` (`payment_method_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_status_history` (
  `booking_status_history_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `changed_by` BIGINT UNSIGNED NULL,
  `status` VARCHAR(30) NOT NULL,
  `note` VARCHAR(500) NULL,
  `changed_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`booking_status_history_id`),
  CONSTRAINT `booking_status_history_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  CONSTRAINT `booking_status_history_changed_by_foreign` FOREIGN KEY (`changed_by`) REFERENCES `users` (`user_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `notifications` (
  `id` CHAR(36) NOT NULL,
  `type` VARCHAR(255) NOT NULL,
  `notifiable_type` VARCHAR(255) NOT NULL,
  `notifiable_id` BIGINT UNSIGNED NOT NULL,
  `data` TEXT NOT NULL,
  `read_at` TIMESTAMP NULL,
  `created_at` TIMESTAMP NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`id`),
  KEY `notifications_notifiable_type_notifiable_id_index` (`notifiable_type`, `notifiable_id`),
  KEY `notifications_notifiable_id_read_at_index` (`notifiable_id`, `read_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v2.2 real-time sync: a short-lived event log ("admin" or "user.{id}" channel) read by /realtime/poll
-- and /realtime/stream so open pages update without a refresh. Rows older than 3 days are pruned automatically.
CREATE TABLE `realtime_events` (
  `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `channel` VARCHAR(40) NOT NULL,
  `type` VARCHAR(60) NOT NULL,
  `payload` TEXT NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  KEY `realtime_events_channel_id_index` (`channel`, `id`),
  KEY `realtime_events_created_at_index` (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- v2.3 admin settings (key / JSON value). Orders → Automation stores: auto_process_on_paid, handover_from_processing,
-- remind_receipt_days, auto_deliver_days, auto_complete_days. Missing keys use the defaults in App\Support\Settings.
CREATE TABLE `app_settings` (
  `key` VARCHAR(80) NOT NULL,
  `value` TEXT NULL,
  `updated_at` TIMESTAMP NULL,
  PRIMARY KEY (`key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_items` (
  `booking_item_id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `item_type` ENUM('package','service') NOT NULL,
  `spa_package_id` INT UNSIGNED NULL,
  `service_id` INT UNSIGNED NULL,
  `item_name` VARCHAR(150) NOT NULL,
  `duration_minutes` SMALLINT UNSIGNED NOT NULL DEFAULT 0,
  `price` DECIMAL(10,2) NOT NULL,
  PRIMARY KEY (`booking_item_id`),
  CONSTRAINT `booking_items_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  CONSTRAINT `booking_items_spa_package_id_foreign` FOREIGN KEY (`spa_package_id`) REFERENCES `spa_packages` (`spa_package_id`) ON DELETE SET NULL,
  CONSTRAINT `booking_items_service_id_foreign` FOREIGN KEY (`service_id`) REFERENCES `services` (`service_id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `booking_pets` (
  `booking_id` BIGINT UNSIGNED NOT NULL,
  `pet_id` BIGINT UNSIGNED NOT NULL,
  PRIMARY KEY (`booking_id`, `pet_id`),
  CONSTRAINT `booking_pets_booking_id_foreign` FOREIGN KEY (`booking_id`) REFERENCES `bookings` (`booking_id`) ON DELETE CASCADE,
  CONSTRAINT `booking_pets_pet_id_foreign` FOREIGN KEY (`pet_id`) REFERENCES `pets` (`pet_id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================
-- DEMO DATA – Peko Paw (password for every account: Peko@2026)
-- =============================================================

INSERT INTO `migrations` (`id`, `migration`, `batch`) VALUES
(1, '2026_02_01_000001_create_users_table', 1),
(2, '2026_02_01_000002_create_animal_categories_table', 1),
(3, '2026_02_01_000003_create_pets_table', 1),
(4, '2026_02_01_000004_create_addresses_table', 1),
(5, '2026_02_01_000005_create_product_categories_table', 1),
(6, '2026_02_01_000006_create_products_table', 1),
(7, '2026_02_01_000007_create_inventories_table', 1),
(8, '2026_02_01_000008_create_carts_table', 1),
(9, '2026_02_01_000009_create_orders_table', 1),
(10, '2026_02_01_000010_create_product_reviews_table', 1),
(11, '2026_02_01_000011_create_spa_packages_and_services_tables', 1),
(12, '2026_02_01_000012_create_room_types_and_rooms_tables', 1),
(13, '2026_02_01_000013_create_bookings_table', 1),
(14, '2026_02_01_000014_create_booking_items_and_pets_tables', 1),
(15, '2026_02_01_000015_create_payments_table', 1),
(16, '2026_02_01_000016_create_notifications_table', 1),
(17, '2026_02_02_000001_create_payment_methods_table', 1),
(18, '2026_02_04_000001_order_delivery_and_realtime', 1),
(19, '2026_02_05_000001_pet_size_and_settings', 1);

INSERT INTO `users` (`user_id`, `name`, `email`, `password`, `phone`, `role`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 'Admin', 'admin@pekopaw.test', '$2y$12$ftAqADczrdDRaL3DSm0F3uyhVL106YjFsjaps85VLf35CI866uqxu', '09111111111', 'admin', 1, TIMESTAMP(CURDATE() - INTERVAL 90 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 90 DAY, '10:00:00')),
(2, 'Saw Demo', 'customer@pekopaw.test', '$2y$12$ftAqADczrdDRaL3DSm0F3uyhVL106YjFsjaps85VLf35CI866uqxu', '09111222333', 'user', 1, TIMESTAMP(CURDATE() - INTERVAL 45 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 45 DAY, '10:00:00')),
(3, 'Ko Aung Min', 'aungmin@example.com', '$2y$12$ftAqADczrdDRaL3DSm0F3uyhVL106YjFsjaps85VLf35CI866uqxu', '09421555666', 'user', 1, TIMESTAMP(CURDATE() - INTERVAL 35 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 35 DAY, '10:00:00')),
(4, 'Daw Hnin Si', 'hninsi@example.com', '$2y$12$ftAqADczrdDRaL3DSm0F3uyhVL106YjFsjaps85VLf35CI866uqxu', '09795123456', 'user', 1, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '10:00:00')),
(5, 'Ko Zaw Lin', 'zawlin@example.com', '$2y$12$ftAqADczrdDRaL3DSm0F3uyhVL106YjFsjaps85VLf35CI866uqxu', '09450987654', 'user', 1, TIMESTAMP(CURDATE() - INTERVAL 25 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 25 DAY, '10:00:00')),
(6, 'Ma Ei Phyu', 'eiphyu@example.com', '$2y$12$ftAqADczrdDRaL3DSm0F3uyhVL106YjFsjaps85VLf35CI866uqxu', '09977112233', 'user', 1, TIMESTAMP(CURDATE() - INTERVAL 20 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 20 DAY, '10:00:00')),
(7, 'U Kyaw Soe', 'kyawsoe@example.com', '$2y$12$ftAqADczrdDRaL3DSm0F3uyhVL106YjFsjaps85VLf35CI866uqxu', '09261445566', 'user', 1, TIMESTAMP(CURDATE() - INTERVAL 15 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 15 DAY, '10:00:00'));

INSERT INTO `animal_categories` (`animal_category_id`, `name`, `description`) VALUES
(1, 'Dog', 'Dogs of all breeds and sizes'),
(2, 'Cat', 'Cats of all breeds');

INSERT INTO `pets` (`pet_id`, `user_id`, `animal_category_id`, `name`, `breed`, `date_of_birth`, `gender`, `weight_kg`, `medical_notes`, `created_at`) VALUES
(1, 2, 1, 'Max', 'Golden Retriever', '2023-03-14', 'male', 28.0, 'Vaccinated. Loves chicken treats.', TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '11:00:00')),
(2, 2, 2, 'Luna', 'Persian', '2024-05-02', 'female', 4.2, 'Vaccinated. Sensitive skin – use mild shampoo.', TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '11:00:00')),
(3, 2, 1, 'Coco', 'Shih Tzu', '2021-08-20', 'female', 6.5, 'Nervous with hair dryers.', TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '11:00:00')),
(4, 3, 1, 'Rocky', 'Labrador', '2020-01-20', 'male', 30.1, 'Allergic to chicken.', TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '11:00:00')),
(5, 3, 2, 'Kitty', 'Siamese', '2022-05-11', 'female', 3.6, NULL, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '11:00:00')),
(6, 4, 1, 'Bella', 'Shih Tzu', '2021-10-05', 'female', 6.4, NULL, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '11:00:00')),
(7, 5, 2, 'Milo', 'British Shorthair', '2020-06-18', 'male', 5.8, NULL, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '11:00:00')),
(8, 6, 1, 'Teddy', 'Poodle', '2018-04-22', 'male', 7.5, 'Needs medicine at 8 PM (owner provides).', TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '11:00:00')),
(9, 7, 2, 'Snow', 'Ragdoll', '2023-01-09', 'female', 4.0, NULL, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '11:00:00'));

INSERT INTO `addresses` (`address_id`, `user_id`, `recipient_name`, `phone`, `street_address`, `township`, `city`, `postal_code`, `is_default`, `created_at`) VALUES
(1, 2, 'Saw Demo', '09111222333', 'No. 45, Inya Road', 'Kamayut', 'Yangon', NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '12:00:00')),
(2, 2, 'Saw Demo (Office)', '09111222333', 'Level 5, Junction City', 'Pabedan', 'Yangon', NULL, 0, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '12:00:00')),
(3, 3, 'Ko Aung Min', '09421555666', 'No. 88, Baho Road', 'Sanchaung', 'Yangon', NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '12:00:00')),
(4, 4, 'Daw Hnin Si', '09795123456', 'No. 3, University Avenue', 'Bahan', 'Yangon', NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '12:00:00')),
(5, 5, 'Ko Zaw Lin', '09450987654', 'No. 21, Tamwe Main Road', 'Tamwe', 'Yangon', NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '12:00:00')),
(6, 6, 'Ma Ei Phyu', '09977112233', 'Block 7, Hlaing Housing', 'Hlaing', 'Yangon', NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '12:00:00')),
(7, 7, 'U Kyaw Soe', '09261445566', 'No. 45, Kaba Aye Pagoda Road', 'Yankin', 'Yangon', NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 40 DAY, '12:00:00'));

INSERT INTO `product_categories` (`product_category_id`, `name`, `slug`, `description`, `is_active`) VALUES
(1, 'Food & treats', 'food-treats', 'Food & treats for cats and dogs', 1),
(2, 'Toys', 'toys', 'Toys for cats and dogs', 1),
(3, 'Grooming supplies', 'grooming-supplies', 'Grooming supplies for cats and dogs', 1),
(4, 'Health care', 'health-care', 'Health care for cats and dogs', 1),
(5, 'Beds & accessories', 'beds-accessories', 'Beds & accessories for cats and dogs', 1);

INSERT INTO `products` (`product_id`, `product_category_id`, `animal_category_id`, `name`, `sku`, `description`, `price`, `image_url`, `is_active`, `created_at`, `updated_at`) VALUES
(1, 1, 1, 'Grain-free salmon dog food 6kg', 'PP-0001', 'Grain-free salmon dog food 6kg from Royal Paws. Carefully chosen by the Peko Paw team for healthy, happy pets.', 68000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 29 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 29 DAY, '09:00:00')),
(2, 1, 2, 'Indoor adult cat food 4kg', 'PP-0002', 'Indoor adult cat food 4kg from Purrfect. Carefully chosen by the Peko Paw team for healthy, happy pets.', 32000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 28 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 28 DAY, '09:00:00')),
(3, 1, 1, 'Chicken jerky dog treats 300g', 'PP-0003', 'Chicken jerky dog treats 300g from Wildbite. Carefully chosen by the Peko Paw team for healthy, happy pets.', 12500, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 27 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 27 DAY, '09:00:00')),
(4, 1, 2, 'Tuna wet food pouches (12 pack)', 'PP-0004', 'Tuna wet food pouches (12 pack) from Purrfect. Carefully chosen by the Peko Paw team for healthy, happy pets.', 21000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 26 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 26 DAY, '09:00:00')),
(5, 2, 1, 'Rope tug & fetch toy set', 'PP-0005', 'Rope tug & fetch toy set from Happy Tail. Carefully chosen by the Peko Paw team for healthy, happy pets.', 12000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 25 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 25 DAY, '09:00:00')),
(6, 2, 2, 'Cat scratching tower 120cm', 'PP-0006', 'Cat scratching tower 120cm from Happy Tail. Carefully chosen by the Peko Paw team for healthy, happy pets.', 45000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 24 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 24 DAY, '09:00:00')),
(7, 2, 2, 'Feather teaser wand', 'PP-0007', 'Feather teaser wand from Happy Tail. Carefully chosen by the Peko Paw team for healthy, happy pets.', 6000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 23 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 23 DAY, '09:00:00')),
(8, 3, NULL, 'Gentle oatmeal pet shampoo 500ml', 'PP-0008', 'Gentle oatmeal pet shampoo 500ml from Furluxe. Carefully chosen by the Peko Paw team for healthy, happy pets.', 14000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 22 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 22 DAY, '09:00:00')),
(9, 3, NULL, 'Soft slicker brush', 'PP-0009', 'Soft slicker brush from Furluxe. Carefully chosen by the Peko Paw team for healthy, happy pets.', 7500, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 21 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 21 DAY, '09:00:00')),
(10, 4, 1, 'Flea & tick spot-on (3 doses)', 'PP-0010', 'Flea & tick spot-on (3 doses) from Nutri Pet. Carefully chosen by the Peko Paw team for healthy, happy pets.', 26000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 20 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 20 DAY, '09:00:00')),
(11, 4, NULL, 'Joint care chews (60)', 'PP-0011', 'Joint care chews (60) from Nutri Pet. Carefully chosen by the Peko Paw team for healthy, happy pets.', 29000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 19 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 19 DAY, '09:00:00')),
(12, 5, NULL, 'Orthopedic memory foam bed', 'PP-0012', 'Orthopedic memory foam bed from Furluxe. Carefully chosen by the Peko Paw team for healthy, happy pets.', 55000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 18 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 18 DAY, '09:00:00')),
(13, 5, 1, 'Reflective dog leash (L)', 'PP-0013', 'Reflective dog leash (L) from Royal Paws. Carefully chosen by the Peko Paw team for healthy, happy pets.', 15000, NULL, 1, TIMESTAMP(CURDATE() - INTERVAL 17 DAY, '09:00:00'), TIMESTAMP(CURDATE() - INTERVAL 17 DAY, '09:00:00'));

INSERT INTO `inventories` (`inventory_id`, `product_id`, `stock_quantity`, `reorder_level`, `last_updated`) VALUES
(1, 1, 40, 5, NOW()),
(2, 2, 25, 5, NOW()),
(3, 3, 35, 5, NOW()),
(4, 4, 3, 5, NOW()),
(5, 5, 30, 5, NOW()),
(6, 6, 4, 5, NOW()),
(7, 7, 20, 5, NOW()),
(8, 8, 22, 5, NOW()),
(9, 9, 18, 5, NOW()),
(10, 10, 15, 5, NOW()),
(11, 11, 2, 5, NOW()),
(12, 12, 8, 5, NOW()),
(13, 13, 12, 5, NOW());

INSERT INTO `carts` (`cart_id`, `user_id`, `created_at`, `updated_at`) VALUES
(1, 2, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:00:00')),
(2, 3, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:00:00')),
(3, 4, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:00:00')),
(4, 5, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:00:00')),
(5, 6, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:00:00')),
(6, 7, TIMESTAMP(CURDATE() - INTERVAL 30 DAY, '10:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:00:00'));

INSERT INTO `cart_items` (`cart_item_id`, `cart_id`, `product_id`, `quantity`, `added_at`) VALUES
(1, 1, 1, 2, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '08:10:00')),
(2, 1, 5, 1, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '08:12:00')),
(3, 1, 8, 1, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '08:15:00'));

INSERT INTO `orders` (`order_id`, `user_id`, `address_id`, `recipient_name`, `delivery_phone`, `delivery_address`, `subtotal`, `delivery_fee`, `discount`, `total_amount`, `payment_status`, `order_status`, `tracking_number`, `customer_note`, `delivered_at`, `created_at`, `updated_at`, `delivery_provider`, `handed_over_at`, `handed_over_by`, `delivery_note`) VALUES
(1, 7, 7, 'U Kyaw Soe', '09261445566', 'No. 45, Kaba Aye Pagoda Road, Yankin, Yangon', 55000, 3000, 0, 58000, 'paid', 'completed', 'YGN-55001', NULL, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '16:00:00'), TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '09:11:00'), TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '09:11:00'), 'Ninja Van', TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '12:30:00'), 1, NULL),
(2, 3, 3, 'Ko Aung Min', '09421555666', 'No. 88, Baho Road, Sanchaung, Yangon', 80000, 3000, 0, 83000, 'paid', 'return_requested', 'YGN-55014', NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '16:00:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:12:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:12:00'), 'Peko Paw Rider', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '12:30:00'), 1, NULL),
(3, 2, 1, 'Saw Demo', '09111222333', 'No. 45, Inya Road, Kamayut, Yangon', 70000, 3000, 0, 73000, 'paid', 'completed', 'YGN-55017', NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '16:00:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:13:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:13:00'), 'Royal Express', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '12:30:00'), 1, NULL),
(4, 4, 4, 'Daw Hnin Si', '09795123456', 'No. 3, University Avenue, Bahan, Yangon', 42000, 3000, 0, 45000, 'refunded', 'returned', 'YGN-55031', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '16:00:00'), TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '09:14:00'), TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '09:14:00'), 'Ninja Van', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:30:00'), 1, NULL),
(5, 2, 1, 'Saw Demo', '09111222333', 'No. 45, Inya Road, Kamayut, Yangon', 32500, 3000, 0, 35500, 'paid', 'delivered', 'YGN-55036', NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '16:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:15:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:15:00'), 'Peko Paw Rider', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:30:00'), 1, NULL),
(6, 6, 6, 'Ma Ei Phyu', '09977112233', 'Block 7, Hlaing Housing, Hlaing, Yangon', 68000, 3000, 0, 71000, 'paid', 'handed_over', 'YGN-55046', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:16:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:16:00'), 'Royal Express', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:30:00'), 1, NULL),
(7, 2, 1, 'Saw Demo', '09111222333', 'No. 45, Inya Road, Kamayut, Yangon', 162000, 3000, 0, 165000, 'paid', 'ready_for_delivery', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:17:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:17:00'), NULL, NULL, NULL, NULL),
(8, 5, 5, 'Ko Zaw Lin', '09450987654', 'No. 21, Tamwe Main Road, Tamwe, Yangon', 60000, 3000, 0, 63000, 'paid', 'confirmed', NULL, NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:18:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:18:00'), NULL, NULL, NULL, NULL),
(9, 7, 7, 'U Kyaw Soe', '09261445566', 'No. 45, Kaba Aye Pagoda Road, Yankin, Yangon', 26000, 3000, 0, 29000, 'paid', 'processing', NULL, NULL, NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:19:00'), TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:19:00'), NULL, NULL, NULL, NULL),
(10, 3, 3, 'Ko Aung Min', '09421555666', 'No. 88, Baho Road, Sanchaung, Yangon', 42000, 3000, 0, 45000, 'unpaid', 'pending', NULL, NULL, NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:20:00'), TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:20:00'), NULL, NULL, NULL, NULL),
(11, 4, 4, 'Daw Hnin Si', '09795123456', 'No. 3, University Avenue, Bahan, Yangon', 61000, 3000, 0, 64000, 'pending', 'pending', NULL, NULL, NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:21:00'), TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:21:00'), NULL, NULL, NULL, NULL);

INSERT INTO `order_items` (`order_item_id`, `order_id`, `product_id`, `product_name`, `quantity`, `unit_price`, `line_total`) VALUES
(1, 1, 12, 'Orthopedic memory foam bed', 1, 55000, 55000),
(2, 2, 1, 'Grain-free salmon dog food 6kg', 1, 68000, 68000),
(3, 2, 5, 'Rope tug & fetch toy set', 1, 12000, 12000),
(4, 3, 2, 'Indoor adult cat food 4kg', 2, 32000, 64000),
(5, 3, 7, 'Feather teaser wand', 1, 6000, 6000),
(6, 4, 8, 'Gentle oatmeal pet shampoo 500ml', 3, 14000, 42000),
(7, 5, 3, 'Chicken jerky dog treats 300g', 2, 12500, 25000),
(8, 5, 9, 'Soft slicker brush', 1, 7500, 7500),
(9, 6, 1, 'Grain-free salmon dog food 6kg', 1, 68000, 68000),
(10, 7, 1, 'Grain-free salmon dog food 6kg', 2, 68000, 136000),
(11, 7, 5, 'Rope tug & fetch toy set', 1, 12000, 12000),
(12, 7, 8, 'Gentle oatmeal pet shampoo 500ml', 1, 14000, 14000),
(13, 8, 6, 'Cat scratching tower 120cm', 1, 45000, 45000),
(14, 8, 13, 'Reflective dog leash (L)', 1, 15000, 15000),
(15, 9, 10, 'Flea & tick spot-on (3 doses)', 1, 26000, 26000),
(16, 10, 4, 'Tuna wet food pouches (12 pack)', 2, 21000, 42000),
(17, 11, 2, 'Indoor adult cat food 4kg', 1, 32000, 32000),
(18, 11, 11, 'Joint care chews (60)', 1, 29000, 29000);

INSERT INTO `order_status_history` (`order_status_history_id`, `order_id`, `changed_by`, `status`, `note`, `changed_at`) VALUES
(1, 1, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '09:11:00')),
(2, 1, NULL, 'confirmed', 'Paid in full – ready to pack', TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '10:30:00')),
(3, 1, 1, 'ready_for_delivery', 'Packed – ready for delivery', TIMESTAMP(CURDATE() - INTERVAL 8 DAY, '11:30:00')),
(4, 1, 1, 'handed_over', 'Handed over to Ninja Van', TIMESTAMP(CURDATE() - INTERVAL 7 DAY, '12:30:00')),
(5, 1, 1, 'delivered', 'Delivered to customer', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '13:30:00')),
(6, 1, 1, 'completed', 'Order completed', TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '14:30:00')),
(7, 2, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:12:00')),
(8, 2, NULL, 'confirmed', 'Paid in full – ready to pack', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '10:30:00')),
(9, 2, 1, 'ready_for_delivery', 'Packed – ready for delivery', TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '11:30:00')),
(10, 2, 1, 'handed_over', 'Handed over to Peko Paw Rider', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '12:30:00')),
(11, 2, 1, 'delivered', 'Delivered to customer', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '13:30:00')),
(12, 2, 3, 'return_requested', 'Bag was torn when it arrived.', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '14:30:00')),
(13, 3, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:13:00')),
(14, 3, NULL, 'confirmed', 'Paid in full – ready to pack', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '10:30:00')),
(15, 3, 1, 'ready_for_delivery', 'Packed – ready for delivery', TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '11:30:00')),
(16, 3, 1, 'handed_over', 'Handed over to Royal Express', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '12:30:00')),
(17, 3, 1, 'delivered', 'Delivered to customer', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '13:30:00')),
(18, 3, 1, 'completed', 'Order completed', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '14:30:00')),
(19, 4, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '09:14:00')),
(20, 4, NULL, 'confirmed', 'Paid in full – ready to pack', TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '10:30:00')),
(21, 4, 1, 'ready_for_delivery', 'Packed – ready for delivery', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '11:30:00')),
(22, 4, 1, 'handed_over', 'Handed over to Ninja Van', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:30:00')),
(23, 4, 1, 'delivered', 'Delivered to customer', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '13:30:00')),
(24, 4, 4, 'return_requested', 'Bag was torn when it arrived.', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '14:30:00')),
(25, 4, 1, 'returned', 'Return approved, refund processed', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '15:30:00')),
(26, 5, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:15:00')),
(27, 5, NULL, 'confirmed', 'Paid in full – ready to pack', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '10:30:00')),
(28, 5, 1, 'ready_for_delivery', 'Packed – ready for delivery', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '11:30:00')),
(29, 5, 1, 'handed_over', 'Handed over to Peko Paw Rider', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:30:00')),
(30, 5, 1, 'delivered', 'Delivered to customer', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '13:30:00')),
(31, 6, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:16:00')),
(32, 6, NULL, 'confirmed', 'Paid in full – ready to pack', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '10:30:00')),
(33, 6, 1, 'ready_for_delivery', 'Packed – ready for delivery', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '11:30:00')),
(34, 6, 1, 'handed_over', 'Handed over to Royal Express', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:30:00')),
(35, 7, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:17:00')),
(36, 7, NULL, 'confirmed', 'Paid in full – ready to pack', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:30:00')),
(37, 7, 1, 'ready_for_delivery', 'Packed – ready for delivery', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '11:30:00')),
(38, 8, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:18:00')),
(39, 8, NULL, 'confirmed', 'Paid in full – ready to pack', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:30:00')),
(40, 9, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:19:00')),
(41, 9, NULL, 'confirmed', 'Paid in full – ready to pack', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '10:30:00')),
(44, 9, 1, 'processing', 'Picking & packing the items', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '11:05:00')),
(42, 10, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:20:00')),
(43, 11, NULL, 'pending', 'Order placed by customer', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:21:00'));

INSERT INTO `product_reviews` (`product_review_id`, `product_id`, `user_id`, `order_item_id`, `rating`, `comment`, `is_visible`, `created_at`, `updated_at`) VALUES
(1, 12, 7, 1, 5, 'So comfortable – our old dog sleeps on it all day.', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:01:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:01:00')),
(2, 2, 2, 4, 5, 'Mochi loves this food. Will buy again.', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:02:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:02:00')),
(3, 7, 2, 5, 5, 'Fast delivery and well packed.', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:03:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:03:00')),
(4, 3, 2, 7, 4, 'Great treats, bag could reseal better.', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:04:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:04:00')),
(5, 9, 2, 8, 5, 'Soft brush, gentle on Coco''s coat.', 1, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:05:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '20:05:00'));

INSERT INTO `spa_packages` (`spa_package_id`, `name`, `description`, `price`, `duration_minutes`, `is_active`) VALUES
(1, 'Fresh & Clean', 'Shampoo & conditioner
Blow-dry & brushing
Ear cleaning', 15000, 45, 1),
(2, 'Full Grooming', 'Bath & blow-dry
Haircut & styling
Nail trim & ear cleaning', 30000, 90, 1),
(3, 'Royal Pamper', 'Full grooming
Relax massage
Teeth cleaning
Paw balm', 48000, 150, 1);

INSERT INTO `services` (`service_id`, `name`, `description`, `duration_minutes`, `price`, `is_active`) VALUES
(1, 'Nail & Paw Care', 'Nail trim, filing and paw balm', 20, 8000, 1),
(2, 'Teeth Cleaning', 'Brushing and fresh-breath treatment', 20, 12000, 1),
(3, 'Flea & Tick Bath', 'Medicated bath with pet-safe products', 40, 16000, 1),
(4, 'De-shedding Treatment', 'Removes loose undercoat, reduces shedding', 40, 18000, 1),
(5, 'Relax Massage', 'Gentle full-body massage for anxious pets', 30, 20000, 1);

INSERT INTO `room_types` (`room_type_id`, `name`, `description`, `price_per_night`, `max_pets`, `is_active`) VALUES
(1, 'Cozy Room', 'A private room for one pet of any size.
2 × 2 m · 2 walks a day · Daily photos · Soft bedding', 25000, 1, 1),
(2, 'Garden Suite', 'A larger suite for up to two pets from the same home, with garden access.
3 × 3 m · Garden access · Group play · Daily video call', 35000, 2, 1),
(3, 'Royal Suite', 'Our best suite for up to three pets, with a personal caretaker.
4 × 3 m · Window view & TV · Personal caretaker · Free spa bath', 40000, 3, 1);

INSERT INTO `rooms` (`room_id`, `room_type_id`, `room_number`, `status`, `description`) VALUES
(1, 1, 'R-101', 'occupied', NULL),
(2, 1, 'R-102', 'available', NULL),
(3, 1, 'R-103', 'cleaning', NULL),
(4, 1, 'R-104', 'available', NULL),
(5, 2, 'R-201', 'available', NULL),
(6, 2, 'R-202', 'available', NULL),
(7, 2, 'R-203', 'available', NULL),
(8, 3, 'R-301', 'occupied', NULL),
(9, 3, 'R-302', 'available', NULL);

INSERT INTO `bookings` (`booking_id`, `user_id`, `pet_id`, `booking_type`, `spa_date`, `spa_start_time`, `spa_end_time`, `room_type_id`, `room_id`, `hotel_checkin_date`, `hotel_checkout_date`, `handled_by`, `token`, `token_status`, `total_amount`, `booking_status`, `customer_note`, `created_at`, `updated_at`) VALUES
(1, 2, 1, 'spa', CURDATE() + INTERVAL 4 DAY, '11:00:00', '12:50:00', NULL, NULL, NULL, NULL, NULL, 'PP-7K3Q9X', 'active', 38000, 'confirmed', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:01:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:01:00')),
(2, 2, 2, 'spa', CURDATE() + INTERVAL 0 DAY, '10:00:00', '10:45:00', NULL, NULL, NULL, NULL, 1, 'PP-G5LC2R', 'active', 15000, 'checked_in', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:02:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:02:00')),
(3, 4, 6, 'spa', CURDATE() + INTERVAL 0 DAY, '14:00:00', '16:10:00', NULL, NULL, NULL, NULL, NULL, 'PP-H3J6LZ', 'active', 48000, 'confirmed', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:03:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:03:00')),
(4, 3, 4, 'spa', CURDATE() + INTERVAL 0 DAY, '09:00:00', '10:05:00', NULL, NULL, NULL, NULL, 1, 'PP-Q9V2XK', 'active', 27000, 'service_finished', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:04:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:04:00')),
(5, 3, 5, 'spa', CURDATE() - INTERVAL 2 DAY, '10:00:00', '12:30:00', NULL, NULL, NULL, NULL, 1, 'PP-W5C7DN', 'used', 48000, 'completed', NULL, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '18:05:00'), TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '18:05:00')),
(6, 7, 9, 'spa', CURDATE() + INTERVAL 2 DAY, '15:00:00', '15:45:00', NULL, NULL, NULL, NULL, NULL, 'PP-E8R4GY', 'active', 15000, 'pending', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:06:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:06:00')),
(7, 5, 7, 'spa', CURDATE() + INTERVAL 3 DAY, '12:00:00', '13:30:00', NULL, NULL, NULL, NULL, NULL, 'PP-M2P6SH', 'active', 30000, 'pending', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:07:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:07:00')),
(8, 6, 8, 'spa', CURDATE() + INTERVAL 1 DAY, '09:00:00', '12:00:00', NULL, NULL, NULL, NULL, NULL, 'PP-Z7L3QJ', 'cancelled', 68000, 'cancelled', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:08:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:08:00')),
(9, 2, 1, 'hotel', NULL, NULL, NULL, 2, NULL, CURDATE() + INTERVAL 9 DAY, CURDATE() + INTERVAL 12 DAY, NULL, 'PP-T6Y9BN', 'active', 105000, 'confirmed', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:09:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:09:00')),
(10, 6, 8, 'hotel', NULL, NULL, NULL, 3, 8, CURDATE() - INTERVAL 2 DAY, CURDATE() + INTERVAL 2 DAY, 1, 'PP-F4K8RM', 'active', 160000, 'checked_in', NULL, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '18:10:00'), TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '18:10:00')),
(11, 5, 7, 'hotel', NULL, NULL, NULL, 1, 1, CURDATE() - INTERVAL 1 DAY, CURDATE() + INTERVAL 2 DAY, 1, 'PP-A9S2LX', 'active', 75000, 'checked_in', NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '18:11:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '18:11:00')),
(12, 3, 4, 'hotel', NULL, NULL, NULL, 2, NULL, CURDATE() + INTERVAL 5 DAY, CURDATE() + INTERVAL 7 DAY, NULL, 'PP-U3H7CP', 'active', 70000, 'pending', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:12:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '18:12:00')),
(13, 2, 2, 'hotel', NULL, NULL, NULL, 1, 2, CURDATE() - INTERVAL 6 DAY, CURDATE() - INTERVAL 4 DAY, 1, 'PP-N5D9WT', 'used', 50000, 'completed', NULL, TIMESTAMP(CURDATE() - INTERVAL 8 DAY, '18:13:00'), TIMESTAMP(CURDATE() - INTERVAL 8 DAY, '18:13:00'));

INSERT INTO `booking_items` (`booking_item_id`, `booking_id`, `item_type`, `spa_package_id`, `service_id`, `item_name`, `duration_minutes`, `price`) VALUES
(1, 1, 'package', 2, NULL, 'Full Grooming', 90, 30000),
(2, 1, 'service', NULL, 1, 'Nail & Paw Care', 20, 8000),
(3, 2, 'package', 1, NULL, 'Fresh & Clean', 45, 15000),
(4, 3, 'package', 2, NULL, 'Full Grooming', 90, 30000),
(5, 3, 'service', NULL, 4, 'De-shedding Treatment', 40, 18000),
(6, 4, 'package', 1, NULL, 'Fresh & Clean', 45, 15000),
(7, 4, 'service', NULL, 2, 'Teeth Cleaning', 20, 12000),
(8, 5, 'package', 3, NULL, 'Royal Pamper', 150, 48000),
(9, 6, 'package', 1, NULL, 'Fresh & Clean', 45, 15000),
(10, 7, 'package', 2, NULL, 'Full Grooming', 90, 30000),
(11, 8, 'package', 3, NULL, 'Royal Pamper', 150, 48000),
(12, 8, 'service', NULL, 5, 'Relax Massage', 30, 20000);

INSERT INTO `booking_pets` (`booking_id`, `pet_id`) VALUES
(1, 1),
(2, 2),
(3, 6),
(4, 4),
(5, 5),
(6, 9),
(7, 7),
(8, 8),
(9, 1),
(9, 3),
(10, 8),
(11, 7),
(12, 4),
(13, 2);

INSERT INTO `payment_methods` (`payment_method_id`, `name`, `type`, `account_name`, `account_number`, `instructions`, `qr_image`, `is_active`, `sort_order`, `created_at`, `updated_at`) VALUES
(1, 'KBZPay', 'manual', 'Peko Paw Pet Care', '09777123456', 'Open KBZPay → Scan → scan this QR.
Pay the exact amount and write your order / booking number in the note.', 'payment-qr/kbzpay.png', 1, 1, NOW(), NOW()),
(2, 'WavePay', 'manual', 'Peko Paw Pet Care', '09777123456', 'Open WavePay → Scan & Pay → scan this QR.
Pay the exact amount and keep the transaction ID.', 'payment-qr/wavepay.png', 1, 2, NOW(), NOW()),
(3, 'AYA Pay', 'manual', 'Peko Paw Pet Care', '09777123456', 'Open AYA Pay → Scan QR → scan this code.
Pay the exact amount and keep the transaction ID.', 'payment-qr/ayapay.png', 1, 3, NOW(), NOW()),
(4, 'Bank Transfer', 'manual', 'Peko Paw Co., Ltd. (KBZ Bank)', '0271 0010 2345 6789', 'Scan the QR in your bank app or transfer to the account above.
Use your order / booking number as the reference.', 'payment-qr/bank-transfer.png', 1, 4, NOW(), NOW()),
(5, 'Visa', 'online', NULL, NULL, 'Credit or debit card through the secure (mock) card gateway – paid instantly.', NULL, 1, 5, NOW(), NOW());

INSERT INTO `payments` (`payment_id`, `order_id`, `booking_id`, `payment_method`, `payment_method_id`, `amount`, `payment_status`, `transaction_reference`, `receipt_image`, `submitted_at`, `paid_at`, `created_at`) VALUES
(1, 1, NULL, 'Visa', 5, 58000, 'paid', 'TXN-ORD8820137', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '09:41:00'), TIMESTAMP(CURDATE() - INTERVAL 9 DAY, '09:31:00')),
(2, 2, NULL, 'KBZPay', 1, 83000, 'paid', 'TXN-ORD8820274', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:42:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:32:00')),
(3, 3, NULL, 'AYA Pay', 3, 73000, 'paid', 'TXN-ORD8820411', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:43:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:33:00')),
(4, 4, NULL, 'KBZPay', 1, 45000, 'refunded', 'TXN-ORD8820548', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '09:44:00'), TIMESTAMP(CURDATE() - INTERVAL 5 DAY, '09:34:00')),
(5, 5, NULL, 'KBZPay', 1, 35500, 'paid', 'TXN-ORD8820685', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:45:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:35:00')),
(6, 6, NULL, 'AYA Pay', 3, 71000, 'paid', 'TXN-ORD8820822', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:46:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:36:00')),
(7, 7, NULL, 'KBZPay', 1, 165000, 'paid', 'TXN-ORD8820959', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:47:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:37:00')),
(8, 8, NULL, 'Visa', 5, 63000, 'paid', 'TXN-ORD8821096', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:48:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:38:00')),
(9, 9, NULL, 'KBZPay', 1, 29000, 'paid', 'TXN-ORD8821233', NULL, NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:49:00'), TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:39:00')),
(10, 10, NULL, 'KBZPay', 1, 45000, 'failed', NULL, NULL, NULL, NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '10:05:00')),
(11, 11, NULL, 'WavePay', 2, 64000, 'pending', 'WP26111800407', NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '08:36:00'), NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '08:31:00')),
(12, NULL, 1, 'AYA Pay', 3, 11400, 'paid', 'TXN-BK7710211', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:01:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:01:00')),
(13, NULL, 2, 'Visa', 5, 4500, 'paid', 'TXN-BK7710422', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:02:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:02:00')),
(14, NULL, 3, 'KBZPay', 1, 14400, 'paid', 'TXN-BK7710633', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:03:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:03:00')),
(15, NULL, 4, 'AYA Pay', 3, 8100, 'paid', 'TXN-BK7710844', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:04:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:04:00')),
(16, NULL, 5, 'Visa', 5, 14400, 'paid', 'TXN-BK7711055', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '19:05:00'), TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '19:05:00')),
(17, NULL, 5, 'Cash', NULL, 33600, 'paid', 'CASH-0005', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '17:05:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '17:05:00')),
(18, NULL, 6, 'KBZPay', 1, 4500, 'paid', 'TXN-BK7711266', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:06:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:06:00')),
(19, NULL, 7, 'AYA Pay', 3, 9000, 'paid', 'TXN-BK7711477', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:07:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:07:00')),
(20, NULL, 8, 'Visa', 5, 20400, 'refunded', 'TXN-BK7711688', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:08:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:08:00')),
(21, NULL, 9, 'KBZPay', 1, 31500, 'paid', 'TXN-BK7711899', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:09:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:09:00')),
(22, NULL, 10, 'AYA Pay', 3, 48000, 'paid', 'TXN-BK7712110', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '19:10:00'), TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '19:10:00')),
(23, NULL, 11, 'Visa', 5, 22500, 'paid', 'TXN-BK7712321', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '19:11:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '19:11:00')),
(24, NULL, 12, 'KBZPay', 1, 21000, 'paid', 'TXN-BK7712532', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:12:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '19:12:00')),
(25, NULL, 13, 'AYA Pay', 3, 15000, 'paid', 'TXN-BK7712743', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '19:13:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '19:13:00')),
(26, NULL, 13, 'Cash', NULL, 35000, 'paid', 'CASH-0013', NULL, NULL, TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '17:13:00'), TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '17:13:00'));

INSERT INTO `booking_status_history` (`booking_status_history_id`, `booking_id`, `changed_by`, `status`, `note`, `changed_at`) VALUES
(1, 1, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:07:00')),
(2, 1, NULL, 'pending', '30% deposit 11,400 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:10:00')),
(3, 1, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '10:07:00')),
(4, 2, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:14:00')),
(5, 2, NULL, 'pending', '30% deposit 4,500 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:17:00')),
(6, 2, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:14:00')),
(7, 2, 1, 'checked_in', 'Pet arrived, spa service started', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '11:14:00')),
(8, 3, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:21:00')),
(9, 3, NULL, 'pending', '30% deposit 14,400 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:24:00')),
(10, 3, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:21:00')),
(11, 4, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:28:00')),
(12, 4, NULL, 'pending', '30% deposit 8,100 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '09:31:00')),
(13, 4, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '10:28:00')),
(14, 4, 1, 'checked_in', 'Pet arrived, spa service started', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '11:28:00')),
(15, 4, 1, 'service_finished', 'Service finished', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '12:28:00')),
(16, 5, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '09:35:00')),
(17, 5, NULL, 'pending', '30% deposit 14,400 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '09:38:00')),
(18, 5, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '10:35:00')),
(19, 5, 1, 'checked_in', 'Pet arrived, spa service started', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '11:35:00')),
(20, 5, 1, 'service_finished', 'Service finished', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:35:00')),
(21, 5, 1, 'completed', 'Remaining 70% paid', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '13:35:00')),
(22, 6, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:42:00')),
(23, 6, NULL, 'pending', '30% deposit 4,500 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:45:00')),
(24, 7, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:49:00')),
(25, 7, NULL, 'pending', '30% deposit 9,000 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:52:00')),
(26, 8, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:56:00')),
(27, 8, NULL, 'pending', '30% deposit 20,400 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '09:59:00')),
(28, 8, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '10:56:00')),
(29, 8, 6, 'cancelled', 'Cancelled by customer: Change of plans', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '11:56:00')),
(30, 9, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:03:00')),
(31, 9, NULL, 'pending', '30% deposit 31,500 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:06:00')),
(32, 9, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '10:03:00')),
(33, 10, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '09:10:00')),
(34, 10, NULL, 'pending', '30% deposit 48,000 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() - INTERVAL 4 DAY, '09:13:00')),
(35, 10, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '10:10:00')),
(36, 10, 1, 'checked_in', 'Pet arrived, room assigned', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '11:10:00')),
(37, 11, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:17:00')),
(38, 11, NULL, 'pending', '30% deposit 22,500 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '09:20:00')),
(39, 11, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '10:17:00')),
(40, 11, 1, 'checked_in', 'Pet arrived, room assigned', TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '11:17:00')),
(41, 12, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:24:00')),
(42, 12, NULL, 'pending', '30% deposit 21,000 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '09:27:00')),
(43, 13, NULL, 'pending', 'Booking created by customer', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:31:00')),
(44, 13, NULL, 'pending', '30% deposit 15,000 Ks paid – waiting for confirmation', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '09:34:00')),
(45, 13, 1, 'confirmed', 'Deposit checked, token issued', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '10:31:00')),
(46, 13, 1, 'checked_in', 'Pet arrived, room assigned', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '11:31:00')),
(47, 13, 1, 'service_finished', 'Service finished', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '12:31:00')),
(48, 13, 1, 'completed', 'Remaining 70% paid', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '13:31:00'));

INSERT INTO `notifications` (`id`, `type`, `notifiable_type`, `notifiable_id`, `data`, `read_at`, `created_at`, `updated_at`) VALUES
('a7d4e2c9-090e-5b88-a12f-77bb84b183b3', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 2, '{"title": "Booking #SPA00001 confirmed", "message": "Your spa booking for Max is confirmed. Show token PP-7K3Q9X when you arrive.", "url": "/bookings/1"}', NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '12:00:00'), TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '12:00:00')),
('5326c018-aa0e-5d73-b4d0-9f9ec24fff84', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 2, '{"title": "Booking #SPA00002 confirmed", "message": "Your spa booking for Luna is confirmed. Show token PP-G5LC2R when you arrive.", "url": "/bookings/2"}', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00')),
('9ef2e60f-c28b-5038-af8d-05d79c186dbb', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 4, '{"title": "Booking #SPA00003 confirmed", "message": "Your spa booking for Bella is confirmed. Show token PP-H3J6LZ when you arrive.", "url": "/bookings/3"}', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00')),
('80372390-743b-53f7-a85a-6c23292025d9', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 3, '{"title": "Booking #SPA00004 confirmed", "message": "Your spa booking for Rocky is confirmed. Show token PP-Q9V2XK when you arrive.", "url": "/bookings/4"}', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00')),
('6bfbcf9c-fdc5-5f0a-a8a2-06da23603947', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 3, '{"title": "Payment reminder for #SPA00004", "message": "Please pay the remaining balance of 18,900 Ks.", "url": "/bookings/4"}', NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '12:00:00'), TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '12:00:00')),
('5d31323a-053e-5548-b8d7-23a352afe145', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 3, '{"title": "Booking #SPA00005 confirmed", "message": "Your spa booking for Kitty is confirmed. Show token PP-W5C7DN when you arrive.", "url": "/bookings/5"}', TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:00:00')),
('af0b2f3d-c9c4-50cf-b794-c2ffa71a141b', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 2, '{"title": "Booking #HTL00009 confirmed", "message": "Your hotel booking for Max is confirmed. Show token PP-T6Y9BN when you arrive.", "url": "/bookings/9"}', NULL, TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '12:00:00'), TIMESTAMP(CURDATE() + INTERVAL 0 DAY, '12:00:00')),
('02e52086-4f7d-54af-b441-0789bb1094f4', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 6, '{"title": "Booking #HTL00010 confirmed", "message": "Your hotel booking for Teddy is confirmed. Show token PP-F4K8RM when you arrive.", "url": "/bookings/10"}', NULL, TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 3 DAY, '12:00:00')),
('7c47df09-2590-5d0d-8718-c6317717e9fd', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 5, '{"title": "Booking #HTL00011 confirmed", "message": "Your hotel booking for Milo is confirmed. Show token PP-A9S2LX when you arrive.", "url": "/bookings/11"}', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00')),
('ae9d5e78-bfa5-52ed-a584-2738196ceaa0', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 2, '{"title": "Booking #HTL00013 confirmed", "message": "Your hotel booking for Luna is confirmed. Show token PP-N5D9WT when you arrive.", "url": "/bookings/13"}', TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 6 DAY, '12:00:00')),
('026fcf8c-5424-580a-b1a1-98d625e416ca', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 7, '{"title": "Order #PP000001 shipped", "message": "Your order is on the way. Tracking number: YGN-55001.", "url": "/orders/1"}', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00')),
('ff06e0c2-9c66-5116-9ba4-10e37b0e9ac0', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 7, '{"title": "Order #PP000001 completed", "message": "Thank you for shopping with us! You can now review your products.", "url": "/orders/1"}', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00')),
('7df314a6-2de3-5a15-8870-c742b5a9091e', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 3, '{"title": "Order #PP000002 shipped", "message": "Your order is on the way. Tracking number: YGN-55014.", "url": "/orders/2"}', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00')),
('9dff9b83-d75d-506e-9fea-4aa39c2f88d9', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 2, '{"title": "Order #PP000003 shipped", "message": "Your order is on the way. Tracking number: YGN-55017.", "url": "/orders/3"}', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00')),
('5efd9fff-234e-5c71-874e-4bcc301919d6', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 2, '{"title": "Order #PP000003 completed", "message": "Thank you for shopping with us! You can now review your products.", "url": "/orders/3"}', NULL, TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 1 DAY, '12:00:00')),
('a07f5476-d601-5db6-b65a-a2aa30ef87f0', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 4, '{"title": "Order #PP000004 shipped", "message": "Your order is on the way. Tracking number: YGN-55031.", "url": "/orders/4"}', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00')),
('53a6d920-2ef3-5873-ba60-819539f0faf7', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 2, '{"title": "Order #PP000005 shipped", "message": "Your order is on the way. Tracking number: YGN-55036.", "url": "/orders/5"}', TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '20:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00')),
('f5526206-67db-57ef-92b9-e0af96fff00d', 'App\\Notifications\\CustomerNotice', 'App\\Models\\User', 6, '{"title": "Order #PP000006 shipped", "message": "Your order is on the way. Tracking number: YGN-55046.", "url": "/orders/6"}', NULL, TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00'), TIMESTAMP(CURDATE() - INTERVAL 2 DAY, '12:00:00'));

-- v2.3: every demo pet gets a size from its weight (under 10 kg Small, 10–25 kg Medium, over 25 kg Large)
UPDATE `pets` SET `size` = CASE WHEN `weight_kg` < 10 THEN 'small' WHEN `weight_kg` <= 25 THEN 'medium' ELSE 'large' END
WHERE `size` IS NULL AND `weight_kg` IS NOT NULL;

SET FOREIGN_KEY_CHECKS = 1;

-- Done. Sign in at /login – customer@pekopaw.test or admin@pekopaw.test, password: Peko@2026
