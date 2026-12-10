-- ============================================================================
-- E-Commerce Platform - Clean E-Commerce Schema (ecommerce-app-main architecture)
-- 7 Core Tables + site_settings (for Stripe keys)
-- ============================================================================

CREATE DATABASE IF NOT EXISTS `vaultmarket` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `vaultmarket`;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS `order_items`;
DROP TABLE IF EXISTS `orders`;
DROP TABLE IF EXISTS `cart_items`;
DROP TABLE IF EXISTS `promo_codes`;
DROP TABLE IF EXISTS `products`;
DROP TABLE IF EXISTS `categories`;
DROP TABLE IF EXISTS `users`;
DROP TABLE IF EXISTS `site_settings`;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE `users` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `firstName` VARCHAR(100) NOT NULL,
    `lastName` VARCHAR(100) NULL,
    `email` VARCHAR(255) NOT NULL,
    `password` VARCHAR(255) NOT NULL,
    `role` ENUM('user','admin') NOT NULL DEFAULT 'user',
    `addresses` JSON NOT NULL,
    `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_users_email` (`email`),
    INDEX `idx_users_role` (`role`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `categories` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `name` VARCHAR(150) NOT NULL,
    `thumbnail` TEXT NULL,
    `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_categories_name` (`name`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `products` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NOT NULL,
    `category_id` BIGINT UNSIGNED NULL,
    `price` DECIMAL(12,2) NOT NULL,
    `thumbnail` TEXT NOT NULL,
    `stock` INT NOT NULL DEFAULT 10,
    `rating` DECIMAL(3,2) NOT NULL DEFAULT 4.50,
    `images` JSON NOT NULL,
    `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_products_title` (`title`),
    INDEX `idx_products_category` (`category_id`),
    INDEX `idx_products_title` (`title`),
    CONSTRAINT `fk_products_category` FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `cart_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `quantity` INT NOT NULL DEFAULT 1,
    `product_id` BIGINT UNSIGNED NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_cart_user` (`user_id`),
    INDEX `idx_cart_product` (`product_id`),
    CONSTRAINT `fk_cart_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_cart_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `orders` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `totalAmount` DECIMAL(12,2) NOT NULL,
    `discount` DECIMAL(12,2) NOT NULL DEFAULT 0.00,
    `promoCode` VARCHAR(100) NULL DEFAULT NULL,
    `totalItems` INT NOT NULL,
    `user_id` BIGINT UNSIGNED NOT NULL,
    `selectedAddress` JSON NOT NULL,
    `orderStatus` ENUM('pending','confirmed','dispatched','delivered','cancelled') NOT NULL DEFAULT 'pending',
    `paymentMethod` ENUM('cash','card') NOT NULL DEFAULT 'card',
    `paymentStatus` ENUM('pending','received','cancelled') NOT NULL DEFAULT 'pending',
    `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX `idx_orders_user_created` (`user_id`, `createdAt`),
    INDEX `idx_orders_status` (`orderStatus`),
    CONSTRAINT `fk_orders_user` FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `order_items` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `order_id` BIGINT UNSIGNED NOT NULL,
    `product_id` BIGINT UNSIGNED NULL,
    `quantity` INT NOT NULL,
    `title` VARCHAR(255) NOT NULL,
    `description` TEXT NULL,
    `thumbnail` TEXT NULL,
    `price` DECIMAL(12,2) NOT NULL,
    `product_snapshot` JSON NULL,
    PRIMARY KEY (`id`),
    INDEX `idx_order_items_order` (`order_id`),
    INDEX `idx_order_items_product` (`product_id`),
    CONSTRAINT `fk_order_items_order` FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT `fk_order_items_product` FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE SET NULL ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `promo_codes` (
    `id` BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    `promocode` VARCHAR(100) NOT NULL,
    `discount_type` ENUM('percent','fixed') NOT NULL DEFAULT 'percent',
    `discount_value` DECIMAL(10,2) NOT NULL DEFAULT 10.00,
    `is_active` TINYINT(1) NOT NULL DEFAULT 1,
    `createdAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP,
    `updatedAt` DATETIME NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    UNIQUE KEY `uq_promo_codes_code` (`promocode`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE `site_settings` (
    `setting_key` VARCHAR(100) NOT NULL,
    `setting_value` TEXT NULL,
    PRIMARY KEY (`setting_key`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Seed Users (Default password for both via SQL seed is: password)
INSERT INTO `users` (`firstName`, `lastName`, `email`, `password`, `role`, `addresses`) VALUES
('Vault', 'Admin', 'admin@vaultmarket.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'admin', '[]'),
('Alex', 'Collector', 'user@vaultmarket.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', 'user', '[{"fullName":"Alex Collector","phone":"+91 98765 43210","street":"42 Heritage Lane","city":"Mumbai","state":"Maharashtra","postalCode":"400001","country":"India"}]');

-- Seed Categories (Collectibles Theme)
INSERT INTO `categories` (`name`, `thumbnail`) VALUES
('Vintage Watches', 'uploads/prod_01.webp'),
('Rare Coins', 'uploads/prod_02.webp'),
('Trading Cards', 'uploads/prod_03.webp'),
('Classic Cameras', 'uploads/prod_04.webp');

-- Seed Products (Collectibles Theme)
INSERT INTO `products` (`title`, `description`, `category_id`, `price`, `thumbnail`, `stock`, `rating`, `images`) VALUES
('1968 Omega Seamaster Chronometer', 'Authenticated vintage mechanical timepiece with original sunburst dial and stainless steel bracelet.', 1, 84500.00, 'uploads/prod_01.webp', 3, 4.90, '["uploads/prod_01.webp"]'),
('1921 Morgan Silver Dollar (MS-64)', 'Graded uncirculated silver dollar coin with sharp strike and original mint luster.', 2, 12500.00, 'uploads/prod_02.webp', 5, 4.80, '["uploads/prod_02.webp"]'),
('First Edition Holographic Dragon Card', 'Protective slabbed collectible trading card in near-mint condition with archival sleeve.', 3, 28900.00, 'uploads/prod_03.webp', 2, 4.95, '["uploads/prod_03.webp"]'),
('Leica M3 Rangefinder Body (1959)', 'Classic German rangefinder film camera, recently CLA serviced with smooth shutter speeds.', 4, 115000.00, 'uploads/prod_04.webp', 2, 4.90, '["uploads/prod_04.webp"]'),
('1974 Seiko Pogue Automatic Chronograph', 'Iconic yellow-dial automatic chronograph with rotating inner bezel and original caseback.', 1, 42000.00, 'uploads/prod_05.webp', 4, 4.70, '["uploads/prod_05.webp"]'),
('British India 1862 Gold Mohur Replica Set', 'Museum-grade archival numismatic collector set in velvet presentation case.', 2, 18500.00, 'uploads/prod_06.webp', 6, 4.65, '["uploads/prod_06.webp"]'),
('1999 Championship Foil Collector Pack', 'Factory-sealed vintage booster pack stored in climate-controlled vault.', 3, 19900.00, 'uploads/prod_07.jpg', 4, 4.85, '["uploads/prod_07.jpg"]'),
('Nikon F2 Photomic 35mm SLR + 50mm f/1.4', 'Legendary mechanical SLR camera with crisp prism finder and fast prime lens.', 4, 34500.00, 'uploads/prod_08.jpg', 5, 4.80, '["uploads/prod_08.jpg"]');

-- Seed Promo Codes
INSERT INTO `promo_codes` (`promocode`, `discount_type`, `discount_value`, `is_active`) VALUES
('VAULT10', 'percent', 10.00, 1),
('WELCOME250', 'fixed', 250.00, 1);

-- Seed Settings
INSERT INTO `site_settings` (`setting_key`, `setting_value`) VALUES
('site_name', 'E-Commerce Platform'),
('tagline', 'Curated Collectibles & Vintage Goods'),
('stripe_publishable_key', ''),
('stripe_secret_key', '');
