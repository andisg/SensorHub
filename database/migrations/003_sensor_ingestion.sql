USE sensorhub;

ALTER TABLE devices
    ADD COLUMN IF NOT EXISTS api_token_hash CHAR(64) NULL AFTER device_identifier,
    ADD COLUMN IF NOT EXISTS api_token_created_at DATETIME NULL AFTER api_token_hash,
    ADD COLUMN IF NOT EXISTS last_data_received_at DATETIME NULL AFTER api_token_created_at;

ALTER TABLE measurements
    ADD COLUMN IF NOT EXISTS event_id VARCHAR(128) NULL AFTER device_id,
    ADD UNIQUE INDEX IF NOT EXISTS uq_measurements_device_event (device_id, event_id);
