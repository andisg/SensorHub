USE sensorhub;

INSERT INTO locations (id, name, description) VALUES
(1, 'Rīta laboratorija', 'Izdomāta testu telpa ar stabilu temperatūru.'),
(2, 'Ziemeļu siltumnīca', 'Paraugu atrašanās vieta augu vides uzraudzībai.'),
(3, 'Mazais birojs', 'Izdomāta kopstrādes telpa gaisa kvalitātes mērījumiem.')
ON DUPLICATE KEY UPDATE name = VALUES(name), description = VALUES(description);

INSERT INTO devices (id, location_id, name, device_type, description, status) VALUES
(1, 1, 'TH-01', 'ESP32 + BME280', 'Temperatūras un mitruma testa ierīce.', 'active'),
(2, 1, 'AIR-02', 'ESP32 + SGP30', 'Gaisa kvalitātes testa ierīce.', 'active'),
(3, 2, 'GREEN-01', 'ESP32 + BME280', 'Siltumnīcas vides testa ierīce.', 'active'),
(4, 2, 'AIR-03', 'ESP32 + CCS811', 'Otrā siltumnīcas gaisa testa ierīce.', 'inactive'),
(5, 3, 'OFFICE-01', 'ESP32 + multi-sensor', 'Biroja kombinēto mērījumu testa ierīce.', 'active')
ON DUPLICATE KEY UPDATE location_id = VALUES(location_id), name = VALUES(name),
    device_type = VALUES(device_type), description = VALUES(description), status = VALUES(status);

INSERT INTO measurements (id, device_id, temperature, humidity, co2, tvoc, measured_at) VALUES
(1, 1, 21.40, 42.10, NULL, NULL, '2026-01-10 08:00:00'),
(2, 1, 21.70, 41.80, NULL, NULL, '2026-01-10 09:00:00'),
(3, 1, 22.00, 41.20, NULL, NULL, '2026-01-10 10:00:00'),
(4, 2, NULL, NULL, 612, 84, '2026-01-10 08:00:00'),
(5, 2, NULL, NULL, 645, 91, '2026-01-10 09:00:00'),
(6, 2, NULL, NULL, 701, 105, '2026-01-10 10:00:00'),
(7, 3, 24.10, 67.50, NULL, NULL, '2026-01-10 08:00:00'),
(8, 3, 24.60, 66.80, NULL, NULL, '2026-01-10 09:00:00'),
(9, 3, 25.00, 65.90, NULL, NULL, '2026-01-10 10:00:00'),
(10, 4, NULL, NULL, 530, 76, '2026-01-10 08:00:00'),
(11, 4, NULL, NULL, 548, 81, '2026-01-10 09:00:00'),
(12, 4, NULL, NULL, 571, 88, '2026-01-10 10:00:00'),
(13, 5, 20.20, 38.40, 720, 110, '2026-01-10 08:00:00'),
(14, 5, 20.60, 39.00, 755, 118, '2026-01-10 09:00:00'),
(15, 5, 20.90, 39.70, 790, 126, '2026-01-10 10:00:00')
ON DUPLICATE KEY UPDATE device_id = VALUES(device_id), temperature = VALUES(temperature),
    humidity = VALUES(humidity), co2 = VALUES(co2), tvoc = VALUES(tvoc), measured_at = VALUES(measured_at);
