# Sensor data ingestion

## Issue and revoke a device token

Token management is CLI-only because this application has no administrator login. Run these commands from `C:\git\mi` on the server:

```powershell
php bin/device-token.php issue SH-000001
php bin/device-token.php revoke SH-000001
```

The `issue` command replaces any previous token and prints the new token once. Copy it to the device's protected configuration. The database stores only its SHA-256 hash. The dashboard device details show whether a token is active and when the latest data was received; they never show token material.

## Send a measurement

Send a JSON POST to `http://localhost/api/v1/measurements` with the device token in the `Authorization` header. Never put the token in the URL or measurement body.

```http
POST /api/v1/measurements HTTP/1.1
Host: localhost
Content-Type: application/json
Authorization: Bearer DEVICE_TOKEN

{
  "device_identifier": "SH-000001",
  "event_id": "esp32-000001-000123",
  "timestamp": "2026-12-20T16:30:00Z",
  "measurements": {
    "temperature": 23.6,
    "humidity": 48.2,
    "eco2": 612,
    "tvoc": 85
  }
}
```

`timestamp` is optional. When supplied, it must be ISO 8601 with `Z` or a numeric timezone offset; the server converts it to UTC before storing it in `DATETIME`. When omitted, the server's current UTC time is stored. `eco2` maps to the existing `co2` column; `co2` is also accepted as an alias, but the two names cannot appear together.

`event_id` is optional, but recommended for device retries. It is unique per device. Repeating an event with the same values returns HTTP 200 without adding another row; reusing the event ID with different data returns HTTP 409. If an event ID is omitted but a timestamp is supplied, SensorHub derives a stable key from the normalized timestamp and values. Requests without either an event ID or timestamp cannot be reliably deduplicated.

The endpoint accepts at most 8 KiB per JSON request. Only `temperature`, `humidity`, `eco2`/`co2`, and `tvoc` are accepted. At least one finite numeric value is required.
