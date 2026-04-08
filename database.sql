CREATE TABLE `categories` (
  `id` int PRIMARY KEY AUTO_INCREMENT,
  `category_name` text
);

CREATE TABLE `product` (
  `id` int PRIMARY KEY AUTO_INCREMENT,
  `product_name` text,
  `price` decimal,
  `short_description` text,
  `description` text,
  `stock` int,
  `category_id` int
);

CREATE TABLE `product_images` (
  `id` int PRIMARY KEY AUTO_INCREMENT,
  `product_id` int,
  `filename` text
);

CREATE TABLE `users` (
  `id` int PRIMARY KEY AUTO_INCREMENT,
  `email` varchar(255),
  `phone` text,
  `first_name` text,
  `last_name` text,
  `address` text,
  `password` text,
  `role` varchar(255)
);

CREATE TABLE `orders` (
  `id` int PRIMARY KEY AUTO_INCREMENT,
  `code` varchar(255),
  `user_id` int,
  `address` text,
  `phone` text,
  `total_quantity` int,
  `note` text,
  `subtotal` decimal,
  `shipping_fee` decimal,
  `VAT` decimal,
  `total` decimal,
  `payment` varchar(255),
  `status` varchar(255),
  `created_at` datetime,
  `update_at` datetime
);

CREATE TABLE `order_details` (
  `id` int PRIMARY KEY AUTO_INCREMENT,
  `order_id` int,
  `product_id` int,
  `quantity` int,
  `price` decimal
);

ALTER TABLE `product` ADD FOREIGN KEY (`category_id`) REFERENCES `categories` (`id`);

ALTER TABLE `product_images` ADD FOREIGN KEY (`product_id`) REFERENCES `product` (`id`);

ALTER TABLE `orders` ADD FOREIGN KEY (`user_id`) REFERENCES `users` (`id`);

ALTER TABLE `order_details` ADD FOREIGN KEY (`order_id`) REFERENCES `orders` (`id`);

ALTER TABLE `order_details` ADD FOREIGN KEY (`product_id`) REFERENCES `product` (`id`);
