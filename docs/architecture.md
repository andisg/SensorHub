# Initial architecture decisions

## Request flow

`public/index.php` is the only application entry point. It dispatches the
versioned API and web routes to controllers. Controllers should validate and
translate HTTP input, then call services; services own use cases; models own
database queries. `app/Database/Connection.php` creates a PDO connection from
configuration, and prepared statements should be used for all user supplied
values.

## Domain boundaries

- Locations organize devices; deleting one leaves its devices without a
  location.
- Devices own measurements; deleting a device removes its measurements.
- Measurement values are nullable because a device may report only some of the
  supported metrics. `measured_at` remains required to make time-series order
  reliable.
- REST endpoints begin at `/api/v1`. Future authentication, validation, and
  rate limiting can be added as middleware without putting those concerns in
  controllers.
- Future MCP handlers belong in `app/MCP` and should invoke the same services
  used by REST controllers. This keeps MCP access consistent with the app's
  business rules.

## Extension points

The schema and services can later accommodate ingestion adapters for ESP32 and
MQTT. Those adapters should normalize incoming readings into the measurement
model rather than coupling transport formats to the web controllers. Chart.js
views can consume read-only measurement API endpoints once those endpoints are
implemented.
