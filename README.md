# SensorHub

SensorHub is a responsive web application foundation for tracking IoT devices,
locations, and sensor measurements. The initial structure uses PHP 8.2+, MySQL
8, PDO, and Composer. Bootstrap 5 is included as the responsive UI foundation,
and Chart.js is loaded in the page template for future measurement charts.

## Architecture

- `public/index.php` is the HTTP front controller and serves the web and API routes.
- `app/Views/` holds rendered templates outside the public document root.
- `routes/` keeps route declarations separate from controller code. The API starts
  at `/api/v1` to allow future versioning.
- `app/Controllers`, `Models`, `Services`, and `Middleware` are the MVC-adjacent
  application layers. `app/Database/Connection.php` centralizes PDO setup.
- `app/MCP/` reserves a boundary for a future MCP server. MCP protocol and
  transport code should call application services; implementation is not part
  of this initial foundation.
- `database/migrations/` and `database/seeds/` hold the initial schema and
  fictional sample data.

The relational model links a location to many devices and a device to many
measurements. A device can be unassigned (`location_id` is nullable), and
deleting a location preserves its devices as unassigned. Deleting a device
deletes its measurements. Measurement fields are nullable to support sensors
that report only a subset of metrics. The `(device_id, measured_at)` index
supports the common per-device time-series query.

## Setup

1. Copy `.env.example` to `.env` and set local database credentials. The
   application loads `.env` automatically for both Apache and CLI entry points.
2. Create/import the schema and sample data:

   ```sh
   mysql -u sensorhub_user -p < database/migrations/001_create_sensorhub_tables.sql
   mysql -u sensorhub_user -p < database/seeds/001_sample_data.sql
   ```

3. Install Composer dependencies and generate the autoloader:

   ```sh
   composer install
   ```

4. Start the development server from the project root:

   ```sh
   composer serve
   ```

Open `http://127.0.0.1:8000`; the API health route is
`http://127.0.0.1:8000/api/v1/health`.

Read-only API endpoints are `/api/v1/locations`, `/api/v1/devices`, and
`/api/v1/measurements`. Measurements accept `limit` (default 100, maximum
1000) and optional `device_id`; devices accept an optional `location_id`.

For deployment, point the web server document root at `public/`. Keep `.env`,
`app/`, `config/`, `database/`, and `storage/` outside the publicly served path.

## Database notes

All tables use InnoDB and `utf8mb4`. Sample inserts use fixed IDs and are
intended for a fresh local database. Re-running the seed file updates those
sample rows by ID, so the same fixtures are not duplicated. Use the seed only
in a development database because an ID collision updates the matching row.
