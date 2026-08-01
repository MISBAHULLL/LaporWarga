CREATE DATABASE IF NOT EXISTS warga_lapor
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE warga_lapor;

CREATE TABLE IF NOT EXISTS users (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    phone VARCHAR(20) NULL,
    status ENUM('active', 'inactive') NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS citizens (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    identity_number VARCHAR(30) NULL UNIQUE,
    name VARCHAR(100) NOT NULL,
    gender ENUM('Laki-laki', 'Perempuan') NOT NULL,
    phone VARCHAR(20) NULL,
    hamlet VARCHAR(100) NULL,
    address TEXT NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
) ENGINE=InnoDB;

CREATE TABLE IF NOT EXISTS complaints (
    id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    complaint_code VARCHAR(30) NOT NULL UNIQUE,
    citizen_id INT UNSIGNED NOT NULL,
    title VARCHAR(150) NOT NULL,
    category VARCHAR(100) NOT NULL,
    location VARCHAR(200) NOT NULL,
    description TEXT NOT NULL,
    complaint_date DATE NOT NULL,
    photo VARCHAR(255) NULL,
    status ENUM('Diajukan', 'Diverifikasi', 'Diproses', 'Selesai', 'Ditolak') NOT NULL DEFAULT 'Diajukan',
    response TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_complaints_citizen
        FOREIGN KEY (citizen_id) REFERENCES citizens(id)
        ON UPDATE CASCADE
        ON DELETE RESTRICT,
    INDEX idx_complaints_status (status),
    INDEX idx_complaints_date (complaint_date)
) ENGINE=InnoDB;

