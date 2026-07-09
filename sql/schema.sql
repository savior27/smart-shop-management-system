-- sql/schema.sql

CREATE DATABASE IF NOT EXISTS `ecommerce_db`
CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;

USE `ecommerce_db`;

CREATE TABLE IF NOT EXISTS `users` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `full_name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL UNIQUE,
    `google_id` VARCHAR(255) DEFAULT NULL,
    `password_hash` VARCHAR(255) DEFAULT NULL,
    `phone` VARCHAR(50) DEFAULT NULL,
    `is_admin` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `categories` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(100) NOT NULL,
    `icon` VARCHAR(100) NOT NULL,
    `slug` VARCHAR(100) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `products` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `name` VARCHAR(255) NOT NULL,
    `description` TEXT DEFAULT NULL,
    `price` DECIMAL(10,2) NOT NULL,
    `old_price` DECIMAL(10,2) DEFAULT NULL,
    `category_id` INT NOT NULL,
    `stock_qty` INT NOT NULL DEFAULT 0,
    `image` VARCHAR(255) DEFAULT NULL,
    `icon` VARCHAR(100) DEFAULT NULL,
    `rating_avg` DECIMAL(3,2) DEFAULT 0.00,
    `review_count` INT DEFAULT 0,
    `is_new` BOOLEAN DEFAULT FALSE,
    `is_sale` BOOLEAN DEFAULT FALSE,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`category_id`) REFERENCES `categories`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `cart_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `session_id` VARCHAR(255) DEFAULT NULL,
    `product_id` INT NOT NULL,
    `quantity` INT NOT NULL DEFAULT 1,
    `added_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `orders` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT DEFAULT NULL,
    `full_name` VARCHAR(255) NOT NULL,
    `email` VARCHAR(255) NOT NULL,
    `phone` VARCHAR(50) NOT NULL,
    `address` VARCHAR(255) NOT NULL,
    `city` VARCHAR(100) NOT NULL,
    `postal_code` VARCHAR(50) NOT NULL,
    `notes` TEXT DEFAULT NULL,
    `payment_method` VARCHAR(50) NOT NULL,
    `subtotal` DECIMAL(10,2) NOT NULL,
    `shipping` DECIMAL(10,2) NOT NULL,
    `tax` DECIMAL(10,2) NOT NULL,
    `total` DECIMAL(10,2) NOT NULL,
    `status` VARCHAR(50) NOT NULL DEFAULT 'pending',
    `payment_reference` VARCHAR(255) DEFAULT NULL,
    `payment_screenshot` VARCHAR(255) DEFAULT NULL,
    `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `order_items` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `order_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `product_name` VARCHAR(255) NOT NULL,
    `unit_price` DECIMAL(10,2) NOT NULL,
    `quantity` INT NOT NULL,
    `line_total` DECIMAL(10,2) NOT NULL,
    FOREIGN KEY (`order_id`) REFERENCES `orders`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE NO ACTION
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `wishlist` (
    `id` INT AUTO_INCREMENT PRIMARY KEY,
    `user_id` INT NOT NULL,
    `product_id` INT NOT NULL,
    `added_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (`user_id`) REFERENCES `users`(`id`) ON DELETE CASCADE,
    FOREIGN KEY (`product_id`) REFERENCES `products`(`id`) ON DELETE CASCADE,
    UNIQUE KEY `user_product` (`user_id`, `product_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Seed Data

-- Users
-- password is 'password123'
INSERT INTO `users` (`full_name`, `email`, `password_hash`, `phone`, `is_admin`) VALUES
('Admin User', 'admin@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '000-000-0000', TRUE),
('John Doe', 'john@example.com', '$2y$10$92IXUNpkjO0rOQ5byMi.Ye4oKoEa3Ro9llC/.og/at2.uheWG/igi', '123-456-7890', FALSE);

-- Categories
INSERT INTO `categories` (`id`, `name`, `icon`, `slug`) VALUES
(1, 'Electronics', 'fa-desktop', 'electronics'),
(2, 'Clothing', 'fa-shirt', 'clothing'),
(3, 'Shoes', 'fa-shoe-prints', 'shoes'),
(4, 'Watches', 'fa-clock', 'watches'),
(5, 'Home & Living', 'fa-couch', 'home-living'),
(6, 'Accessories', 'fa-bag-shopping', 'accessories'),
(7, 'Beauty', 'fa-pump-soap', 'beauty');

-- Products
INSERT INTO `products` (`name`, `description`, `price`, `old_price`, `category_id`, `stock_qty`, `icon`, `rating_avg`, `review_count`, `is_new`, `is_sale`) VALUES
('iPhone 14 Pro', 'Latest Apple iPhone 14 Pro with an incredible camera.', 999.99, NULL, 1, 50, 'fa-mobile-screen-button', 3.5, 128, TRUE, FALSE),
('Sony WH-1000XM5', 'Industry leading noise canceling wireless headphones.', 349.99, 399.99, 1, 30, 'fa-headphones', 4.5, 94, FALSE, TRUE),
('Nike Air Max 270', 'Comfortable and stylish sneakers.', 150.00, NULL, 3, 100, 'fa-shoe-prints', 4.0, 76, FALSE, FALSE),
('Apple Watch Series 9', 'The most advanced Apple Watch yet.', 399.00, NULL, 1, 40, 'fa-clock', 4.5, 58, FALSE, FALSE),
('Premium Hoodie', 'Warm and cozy hoodie for everyday wear.', 49.99, NULL, 2, 200, 'fa-shirt', 4.0, 43, TRUE, FALSE),
('Travel Backpack', 'Spacious and durable backpack for travelers.', 59.99, NULL, 6, 80, 'fa-briefcase', 3.5, 32, FALSE, FALSE);

CREATE TABLE IF NOT EXISTS `settings` (
  `id` INT PRIMARY KEY DEFAULT 1,
  `store_name` VARCHAR(255) NOT NULL DEFAULT 'E-Shop',
  `contact_email` VARCHAR(255) NOT NULL,
  `tax_rate` DECIMAL(5,2) NOT NULL DEFAULT 15.00,
  `shipping_flat_rate` DECIMAL(10,2) NOT NULL DEFAULT 9.99,
  `updated_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

INSERT IGNORE INTO `settings` (`id`, `store_name`, `contact_email`, `tax_rate`, `shipping_flat_rate`) VALUES
(1, 'E-Shop', 'support@e-shop.com', 15.00, 9.99);
