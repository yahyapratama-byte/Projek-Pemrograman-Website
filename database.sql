-- Database: padel_reservasi
CREATE DATABASE IF NOT EXISTS `padel_reservasi`
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

USE `padel_reservasi`;

-- Tabel Lapangan Padel
CREATE TABLE IF NOT EXISTS `courts` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `name` VARCHAR(100) NOT NULL,
  `type` ENUM('Indoor', 'Outdoor') NOT NULL DEFAULT 'Indoor',
  `surface` VARCHAR(80) NOT NULL DEFAULT 'Artificial Turf (WPT Standard)',
  `price_per_hour` INT UNSIGNED NOT NULL,
  `description` TEXT NULL,
  `is_active` TINYINT(1) NOT NULL DEFAULT 1,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Tabel Reservasi
CREATE TABLE IF NOT EXISTS `bookings` (
  `id` INT UNSIGNED NOT NULL AUTO_INCREMENT,
  `booking_code` VARCHAR(24) NOT NULL UNIQUE,
  `court_id` INT UNSIGNED NOT NULL,
  `customer_name` VARCHAR(120) NOT NULL,
  `customer_phone` VARCHAR(30) NOT NULL,
  `customer_email` VARCHAR(120) NULL,
  `booking_date` DATE NOT NULL,
  `start_time` TIME NOT NULL,
  `end_time` TIME NOT NULL,
  `duration_hours` TINYINT UNSIGNED NOT NULL DEFAULT 1,
  `total_price` INT UNSIGNED NOT NULL,
  `status` ENUM('confirmed', 'cancelled', 'completed') NOT NULL DEFAULT 'confirmed',
  `notes` VARCHAR(255) NULL,
  `created_at` TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`id`),
  INDEX `idx_court_date_status` (`court_id`, `booking_date`, `status`),
  CONSTRAINT `fk_bookings_court`
    FOREIGN KEY (`court_id`) REFERENCES `courts` (`id`)
    ON DELETE RESTRICT ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Data Awal Lapangan Padel
INSERT INTO `courts` (`name`, `type`, `surface`, `price_per_hour`, `description`) VALUES
('Court 1 - Panoramic Indoor', 'Indoor', 'Mondo Supercourt XN', 350000, 'Lapangan indoor ber-AC dengan kaca panoramik standar turnamen dan pencahayaan LED anti-silau.'),
('Court 2 - Pro Indoor', 'Indoor', 'Artificial Turf Blue', 300000, 'Lapangan indoor nyaman dengan sirkulasi udara baik, cocok untuk latihan maupun sparring.'),
('Court 3 - Sunset Outdoor', 'Outdoor', 'Artificial Turf Green', 250000, 'Lapangan outdoor terbuka dengan suasana segar, ideal untuk permainan pagi atau sore hari.');
