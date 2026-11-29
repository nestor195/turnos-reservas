-- Esquema MySQL - API de turnos y reservas
CREATE DATABASE IF NOT EXISTS turnos CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE turnos;

CREATE TABLE IF NOT EXISTS services (
    id               INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name             VARCHAR(100) NOT NULL,
    description      VARCHAR(255) NULL,
    duration_minutes SMALLINT UNSIGNED NOT NULL,
    price            DECIMAL(10,2) NOT NULL DEFAULT 0,
    active           TINYINT(1) NOT NULL DEFAULT 1
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS bookings (
    id             INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    service_id     INT UNSIGNED NOT NULL,
    customer_name  VARCHAR(100) NOT NULL,
    customer_email VARCHAR(150) NOT NULL,
    customer_phone VARCHAR(30)  NULL,
    booking_date   DATE NOT NULL,
    start_time     TIME NOT NULL,
    end_time       TIME NOT NULL,
    status         ENUM('confirmed','cancelled') NOT NULL DEFAULT 'confirmed',
    cancel_token   CHAR(32) NOT NULL,
    created_at     TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    CONSTRAINT fk_bookings_service FOREIGN KEY (service_id) REFERENCES services(id),
    UNIQUE KEY uq_cancel_token (cancel_token),
    KEY idx_bookings_date (booking_date),
    KEY idx_bookings_email (customer_email)
) ENGINE=InnoDB;
