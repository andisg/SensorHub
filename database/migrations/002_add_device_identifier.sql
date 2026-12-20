USE sensorhub;

-- Preserve every existing device and measurement while adding a stable public identifier.
ALTER TABLE devices
    ADD COLUMN IF NOT EXISTS device_identifier VARCHAR(100) NULL AFTER id;

UPDATE devices
SET device_identifier = CONCAT('SH-', LPAD(id, 6, '0'))
WHERE device_identifier IS NULL OR TRIM(device_identifier) = '';

ALTER TABLE devices
    MODIFY COLUMN device_identifier VARCHAR(100) NOT NULL,
    ADD UNIQUE INDEX IF NOT EXISTS uq_devices_device_identifier (device_identifier);
