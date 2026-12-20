CREATE DATABASE IF NOT EXISTS sensorhub
    CHARACTER SET utf8mb4
    COLLATE utf8mb4_unicode_ci;

USE sensorhub;

CREATE TABLE IF NOT EXISTS locations (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    name VARCHAR(150) NOT NULL,
    description TEXT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_locations_name (name)
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS devices (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    location_id BIGINT UNSIGNED NULL,
    name VARCHAR(150) NOT NULL,
    device_type VARCHAR(100) NOT NULL,
    description TEXT NULL,
    status VARCHAR(32) NOT NULL DEFAULT 'active',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    PRIMARY KEY (id),
    KEY idx_devices_location_id (location_id),
    KEY idx_devices_status (status),
    CONSTRAINT fk_devices_location FOREIGN KEY (location_id)
        REFERENCES locations (id) ON UPDATE CASCADE ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

CREATE TABLE IF NOT EXISTS measurements (
    id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT,
    device_id BIGINT UNSIGNED NOT NULL,
    temperature DECIMAL(6,2) NULL,
    humidity DECIMAL(6,2) NULL,
    co2 INT UNSIGNED NULL,
    tvoc INT UNSIGNED NULL,
    measured_at DATETIME NOT NULL,
    PRIMARY KEY (id),
    KEY idx_measurements_device_measured (device_id, measured_at),
    KEY idx_measurements_measured_at (measured_at),
    CONSTRAINT fk_measurements_device FOREIGN KEY (device_id)
        REFERENCES devices (id) ON UPDATE CASCADE ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARACTER SET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
