-- ZedcusX Tech schema
-- Create database and use it
CREATE DATABASE IF NOT EXISTS `zedcusxtech_db` CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE `zedcusxtech_db`;
CREATE TABLE IF NOT EXISTS `courses` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `youtube_link` VARCHAR(512),
  `category_id` INT UNSIGNED NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'published',
  `created_by_admin_id` BIGINT UNSIGNED NULL,
  `date_added` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

CREATE TABLE IF NOT EXISTS `resources` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `description` TEXT,
  `file_path` VARCHAR(1024),
  `category_id` INT UNSIGNED NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'published',
  `created_by_admin_id` BIGINT UNSIGNED NULL,
  `downloads` INT UNSIGNED DEFAULT 0,
  `date_uploaded` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Tools table removed from schema

CREATE TABLE IF NOT EXISTS `services` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `price` DECIMAL(10, 2) DEFAULT 0.00,
  `description` TEXT,
  `icon_class` VARCHAR(50) DEFAULT 'fas fa-cogs',
  `subservices` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Blog Posts Table
CREATE TABLE IF NOT EXISTS `posts` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `title` VARCHAR(255) NOT NULL,
  `content` TEXT NOT NULL,
  `category_id` INT UNSIGNED NULL,
  `image_path` VARCHAR(255) DEFAULT NULL,
  `status` VARCHAR(32) NOT NULL DEFAULT 'published',
  `created_by_admin_id` BIGINT UNSIGNED NULL,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Requests for services (captures contact info for later processing)
CREATE TABLE IF NOT EXISTS `service_requests` (
  `id` INT AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(255) NOT NULL,
  `email` VARCHAR(255) NOT NULL,
  `service_type` VARCHAR(100) NOT NULL,
  `whatsapp_number` VARCHAR(20) NOT NULL,
  `preferred_time` VARCHAR(100),
  `details` TEXT,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`created_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Categories table
CREATE TABLE IF NOT EXISTS `categories` (
  `id` INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `name` VARCHAR(150) NOT NULL UNIQUE,
  `type` VARCHAR(32) NOT NULL DEFAULT 'general', -- 'course' or 'resource' or 'general'
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- link categories to courses/resources
ALTER TABLE `courses`
  ADD COLUMN IF NOT EXISTS `category_id` INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS `date_added` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP;

ALTER TABLE `resources`
  ADD COLUMN IF NOT EXISTS `category_id` INT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS `date_uploaded` TIMESTAMP NULL DEFAULT CURRENT_TIMESTAMP,
  ADD COLUMN IF NOT EXISTS `downloads` INT UNSIGNED DEFAULT 0;

-- sample categories
INSERT IGNORE INTO categories (name, type) VALUES
  ('Linux','course'),
  ('Security','course'),
  ('Past Papers','resource'),
  ('Cheatsheets','resource');

CREATE TABLE IF NOT EXISTS `visitors` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `path` VARCHAR(1024) NOT NULL,
  `ip` VARCHAR(45),
  `user_agent` VARCHAR(1024),
  `referer` VARCHAR(1024),
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
  INDEX (`created_at`),
  INDEX (`path`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- Admins table
CREATE TABLE IF NOT EXISTS `admins` (
  `id` BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
  `username` VARCHAR(150) NOT NULL UNIQUE,
  `password_hash` VARCHAR(255) NOT NULL,
  `is_super` TINYINT(1) DEFAULT 0,
  `created_at` TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;

-- enhance courses/resources for admin ownership and status
ALTER TABLE `courses` 
  ADD COLUMN IF NOT EXISTS `status` VARCHAR(32) NOT NULL DEFAULT 'published',
  ADD COLUMN IF NOT EXISTS `created_by_admin_id` BIGINT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS `locked` TINYINT(1) DEFAULT 0;

ALTER TABLE `resources`
  ADD COLUMN IF NOT EXISTS `status` VARCHAR(32) NOT NULL DEFAULT 'published',
  ADD COLUMN IF NOT EXISTS `created_by_admin_id` BIGINT UNSIGNED NULL,
  ADD COLUMN IF NOT EXISTS `locked` TINYINT(1) DEFAULT 0;
