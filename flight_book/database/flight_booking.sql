CREATE DATABASE IF NOT EXISTS flight_booking_v2 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE flight_booking_v2;

SET FOREIGN_KEY_CHECKS = 0;
DROP TABLE IF EXISTS payments;
DROP TABLE IF EXISTS booking_passengers;
DROP TABLE IF EXISTS bookings;
DROP TABLE IF EXISTS flights;
DROP TABLE IF EXISTS airports;
DROP TABLE IF EXISTS airlines;
DROP TABLE IF EXISTS users;
SET FOREIGN_KEY_CHECKS = 1;

CREATE TABLE users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    full_name VARCHAR(120) NOT NULL,
    first_name VARCHAR(60) DEFAULT NULL,
    last_name VARCHAR(60) DEFAULT NULL,
    email VARCHAR(160) NOT NULL UNIQUE,
    phone VARCHAR(30) DEFAULT NULL,
    nationality VARCHAR(80) DEFAULT NULL,
    profile_image VARCHAR(255) DEFAULT NULL,
    password VARCHAR(255) NOT NULL,
    role ENUM('customer','admin') NOT NULL DEFAULT 'customer',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE airlines (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code VARCHAR(3) NOT NULL UNIQUE,
    name VARCHAR(120) NOT NULL,
    country VARCHAR(100) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE airports (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    code CHAR(3) NOT NULL UNIQUE,
    name VARCHAR(160) NOT NULL,
    city VARCHAR(100) NOT NULL,
    country VARCHAR(100) NOT NULL,
    image_path VARCHAR(255) DEFAULT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE flights (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    flight_number VARCHAR(12) NOT NULL UNIQUE,
    airline_id INT UNSIGNED NOT NULL,
    departure_airport_id INT UNSIGNED NOT NULL,
    arrival_airport_id INT UNSIGNED NOT NULL,
    departure_at DATETIME NOT NULL,
    arrival_at DATETIME NOT NULL,
    price DECIMAL(10,2) NOT NULL,
    total_seats INT UNSIGNED NOT NULL DEFAULT 100,
    seats_available INT UNSIGNED NOT NULL DEFAULT 100,
    status ENUM('Scheduled','Delayed','Cancelled') NOT NULL DEFAULT 'Scheduled',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_flight_airline FOREIGN KEY (airline_id) REFERENCES airlines(id),
    CONSTRAINT fk_flight_departure FOREIGN KEY (departure_airport_id) REFERENCES airports(id),
    CONSTRAINT fk_flight_arrival FOREIGN KEY (arrival_airport_id) REFERENCES airports(id),
    INDEX idx_flight_route_date (departure_airport_id, arrival_airport_id, departure_at),
    INDEX idx_flight_status (status)
) ENGINE=InnoDB;

CREATE TABLE bookings (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_reference VARCHAR(16) NOT NULL UNIQUE,
    user_id INT UNSIGNED NOT NULL,
    flight_id INT UNSIGNED NOT NULL,
    passenger_name VARCHAR(120) NOT NULL,
    passenger_email VARCHAR(160) NOT NULL,
    passenger_phone VARCHAR(30) DEFAULT NULL,
    passengers TINYINT UNSIGNED NOT NULL DEFAULT 1,
    total_price DECIMAL(10,2) NOT NULL,
    booking_status ENUM('Pending','Confirmed','Cancelled') NOT NULL DEFAULT 'Pending',
    payment_status ENUM('Pending','Completed','Failed') NOT NULL DEFAULT 'Pending',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_user FOREIGN KEY (user_id) REFERENCES users(id),
    CONSTRAINT fk_booking_flight FOREIGN KEY (flight_id) REFERENCES flights(id),
    INDEX idx_booking_user (user_id),
    INDEX idx_booking_reference (booking_reference)
) ENGINE=InnoDB;

CREATE TABLE booking_passengers (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    first_name VARCHAR(80) NOT NULL,
    last_name VARCHAR(80) NOT NULL,
    date_of_birth DATE DEFAULT NULL,
    nationality VARCHAR(80) DEFAULT NULL,
    passport_number VARCHAR(40) DEFAULT NULL,
    passenger_type ENUM('Adult','Child','Infant') NOT NULL DEFAULT 'Adult',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_booking_passenger_booking FOREIGN KEY (booking_id) REFERENCES bookings(id) ON DELETE CASCADE,
    INDEX idx_passengers_booking (booking_id)
) ENGINE=InnoDB;

CREATE TABLE payments (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    booking_id INT UNSIGNED NOT NULL,
    payment_method ENUM('Card','Bank Transfer','Wallet') NOT NULL,
    transaction_reference VARCHAR(40) NOT NULL UNIQUE,
    amount DECIMAL(10,2) NOT NULL,
    payment_status ENUM('Completed','Failed') NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_payment_booking FOREIGN KEY (booking_id) REFERENCES bookings(id),
    INDEX idx_payment_booking (booking_id)
) ENGINE=InnoDB;

-- Demo administrator: admin@flightbooking.com / Admin@123
INSERT INTO users (full_name, email, phone, password, role) VALUES
('SkyWay Administrator', 'admin@flightbooking.com', '+200000000000', '$2y$12$f/fZV/u3EHAyCTnlzznJp.NLDAT.jqAib2wZOWrq5zT2kBFI0eg7y', 'admin');

INSERT INTO airlines (id, code, name, country) VALUES
(1, 'MS', 'EgyptAir', 'Egypt'),
(2, 'EK', 'Emirates', 'United Arab Emirates'),
(3, 'QR', 'Qatar Airways', 'Qatar'),
(4, 'TK', 'Turkish Airlines', 'Türkiye'),
(5, 'AZ', 'ITA Airways', 'Italy'),
(6, 'BA', 'British Airways', 'United Kingdom'),
(7, 'LH', 'Lufthansa', 'Germany'),
(8, 'SV', 'Saudia', 'Saudi Arabia'),
(9, 'EY', 'Etihad Airways', 'United Arab Emirates');

INSERT INTO airports (id, code, name, city, country) VALUES
(1, 'CAI', 'Cairo International Airport', 'Cairo', 'Egypt'),
(2, 'HRG', 'Hurghada International Airport', 'Hurghada', 'Egypt'),
(3, 'SSH', 'Sharm El Sheikh International Airport', 'Sharm El Sheikh', 'Egypt'),
(4, 'DXB', 'Dubai International Airport', 'Dubai', 'United Arab Emirates'),
(5, 'DOH', 'Hamad International Airport', 'Doha', 'Qatar'),
(6, 'IST', 'Istanbul Airport', 'Istanbul', 'Türkiye'),
(7, 'FCO', 'Leonardo da Vinci–Fiumicino Airport', 'Rome', 'Italy'),
(8, 'LHR', 'Heathrow Airport', 'London', 'United Kingdom'),
(9, 'CDG', 'Charles de Gaulle Airport', 'Paris', 'France'),
(10, 'FRA', 'Frankfurt Airport', 'Frankfurt', 'Germany'),
(11, 'JED', 'King Abdulaziz International Airport', 'Jeddah', 'Saudi Arabia'),
(12, 'RUH', 'King Khalid International Airport', 'Riyadh', 'Saudi Arabia'),
(13, 'AMM', 'Queen Alia International Airport', 'Amman', 'Jordan'),
(14, 'ATH', 'Athens International Airport', 'Athens', 'Greece'),
(15, 'MIL', 'Milan Malpensa Airport', 'Milan', 'Italy'),
(16, 'AUH', 'Zayed International Airport', 'Abu Dhabi', 'United Arab Emirates');

-- Local destination images are stored in assets/images; only their relative paths are saved here.
UPDATE airports SET image_path = 'assets/images/paris.jpg' WHERE code = 'CDG';
UPDATE airports SET image_path = 'assets/images/dubai.jpg' WHERE code = 'DXB';
UPDATE airports SET image_path = 'assets/images/rome.jpg' WHERE code IN ('FCO', 'MIL');
UPDATE airports SET image_path = 'assets/images/istanbul.jpg' WHERE code = 'IST';
UPDATE airports SET image_path = 'assets/images/destination-default.jpg' WHERE image_path IS NULL;

INSERT INTO flights (id, flight_number, airline_id, departure_airport_id, arrival_airport_id, departure_at, arrival_at, price, total_seats, seats_available, status) VALUES
(1, 'MS901', 1, 1, 4, '2027-01-15 09:20:00', '2027-01-15 14:10:00', 12400.00, 180, 180, 'Scheduled'),
(2, 'MS902', 1, 4, 1, '2027-01-18 16:30:00', '2027-01-18 18:45:00', 11900.00, 180, 180, 'Scheduled'),
(3, 'EK926', 2, 1, 4, '2027-01-15 00:45:00', '2027-01-15 06:05:00', 15800.00, 220, 220, 'Scheduled'),
(4, 'QR1302', 3, 1, 5, '2027-01-15 19:15:00', '2027-01-15 22:35:00', 11200.00, 160, 160, 'Scheduled'),
(5, 'TK693', 4, 1, 6, '2027-01-15 05:35:00', '2027-01-15 08:05:00', 9700.00, 180, 180, 'Scheduled'),
(6, 'AZ897', 5, 1, 7, '2027-01-15 04:50:00', '2027-01-15 08:15:00', 13900.00, 160, 160, 'Scheduled'),
(7, 'BA401', 6, 1, 8, '2027-01-15 08:10:00', '2027-01-15 12:15:00', 16700.00, 190, 190, 'Scheduled'),
(8, 'LH581', 7, 1, 10, '2027-01-15 16:00:00', '2027-01-15 19:30:00', 14500.00, 180, 180, 'Scheduled'),
(9, 'MS45', 1, 1, 9, '2027-01-16 10:00:00', '2027-01-16 14:20:00', 13200.00, 180, 180, 'Scheduled'),
(10, 'SV302', 8, 1, 11, '2027-01-16 07:25:00', '2027-01-16 09:35:00', 7800.00, 170, 170, 'Scheduled'),
(11, 'MS631', 1, 1, 12, '2027-01-16 12:30:00', '2027-01-16 15:00:00', 8200.00, 170, 170, 'Scheduled'),
(12, 'MS739', 1, 1, 13, '2027-01-17 09:40:00', '2027-01-17 11:00:00', 6900.00, 150, 150, 'Scheduled'),
(13, 'MS747', 1, 1, 14, '2027-01-17 11:20:00', '2027-01-17 13:15:00', 9100.00, 150, 150, 'Scheduled'),
(14, 'MS705', 1, 1, 15, '2027-01-18 08:30:00', '2027-01-18 11:45:00', 12800.00, 160, 160, 'Scheduled'),
(15, 'MS42', 1, 2, 1, '2027-01-20 13:00:00', '2027-01-20 14:10:00', 3300.00, 150, 150, 'Scheduled'),
(16, 'MS25', 1, 3, 1, '2027-01-21 10:10:00', '2027-01-21 11:20:00', 3500.00, 150, 150, 'Scheduled'),
(17, 'TK694', 4, 6, 1, '2027-01-22 20:10:00', '2027-01-23 00:20:00', 9600.00, 180, 180, 'Scheduled'),
(18, 'EK927', 2, 4, 1, '2027-01-23 10:00:00', '2027-01-23 12:15:00', 15100.00, 220, 220, 'Scheduled'),
(19, 'MS910', 1, 1, 4, '2027-01-24 09:20:00', '2027-01-24 14:10:00', 12700.00, 180, 180, 'Scheduled'),
(20, 'QR1303', 3, 1, 5, '2027-01-25 19:15:00', '2027-01-25 22:35:00', 11400.00, 160, 160, 'Scheduled'),
(21, 'EY711', 9, 16, 7, '2026-12-25 09:15:00', '2026-12-25 13:50:00', 12800.00, 180, 180, 'Scheduled'),
(22, 'EY719', 9, 16, 7, '2026-12-25 16:20:00', '2026-12-25 20:55:00', 13500.00, 180, 180, 'Scheduled'),
(23, 'EY713', 9, 16, 7, '2026-12-26 11:30:00', '2026-12-26 16:05:00', 12600.00, 180, 180, 'Scheduled'),
(24, 'EY715', 9, 16, 15, '2026-12-27 08:50:00', '2026-12-27 13:20:00', 13100.00, 180, 180, 'Scheduled'),
(25, 'EK950', 2, 1, 4, '2026-12-25 10:10:00', '2026-12-25 15:20:00', 14200.00, 220, 220, 'Scheduled'),
(26, 'TK696', 4, 1, 6, '2026-12-25 14:10:00', '2026-12-25 16:40:00', 9300.00, 180, 180, 'Scheduled'),
(27, 'AZ700', 5, 1, 7, '2026-12-25 06:20:00', '2026-12-25 09:50:00', 11900.00, 160, 160, 'Scheduled'),
(28, 'MS912', 1, 1, 8, '2026-12-26 09:05:00', '2026-12-26 13:10:00', 15100.00, 180, 180, 'Scheduled');