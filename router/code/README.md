# Clinic Sync Router — MySQL and SQL Server

One shared router, two database adapters. Choose a provider in the private config file; do not run both simultaneously against one hosted queue.

## Local MySQL development
1. Create the mock database using db/router-schema/test-mysql scripts.
2. Copy config.example.json to C:/ProgramData/AnujClinicRouter/config.json (or use ROUTER_DATA_DIR); set the database credentials and HTTPS test API URL/key. Keep real credentials out of Git.
3. Run npm install, npm test, npm start. If modern mysql2 reports PUBLIC_KEY_RETRIEVAL_NOT_ALLOWED, prefer TLS or a trusted serverPublicKey. For an isolated loopback test database only, opt in to database.allowPublicKeyRetrieval=true with development=true. The router rejects this option for non-loopback hosts.
4. Open npm run desktop in a second terminal for monitoring. Source mode uses npm start / Ctrl+C; Windows service Start/Stop requires an installed service. The configuration file may also be edited manually. Stop the worker before changing settings.
5. The mock assigns sequential tokens per doctor/date, starting at 1. Retrying the same booking returns the same token; running consultation tokens are separate.

## Clinic SQL Server
Copy config.mssql.example.json instead (or retain a separately protected profile outside the repo). The SQL Server adapter uses approved, parameterized stored procedures, not guessed clinic queries. The DBA must supply the real mappings described in db/router-schema/sql/README.md. Configure those procedure names, grant restricted EXECUTE, and set schemaApproved=true only after review. Startup checks mapping/permissions and will fail closed otherwise. The same sync loop, outbox/ACK protocol, logging, patient/doctor sync and token update are shared with MySQL.

## Windows installation
Run the manually triggered Build Windows router workflow to bundle Node, both adapters, WinSW and Electron into the NSIS installer. Windows installation and service-account permissions still need actual Windows verification. Run elevated for protected ProgramData settings and service control. Passwords are stored in an ACL-protected file, not encrypted; production requires stronger secret storage.

## Reliability
The worker retries the hosted durable outbox after restart. MySQL uses a unique booking key, transaction and local token outbox; SQL Server procedures must enforce equivalent transaction/idempotency guarantees. Token updates precede ACK. Master and token snapshots are full; incremental change tracking remains pending. Real SQL Server procedures and live integration are not validated yet.

## Maintenance
Maintain both adapters in this repository and the same pull request. Provider-specific queries stay in their adapter or approved stored procedures; common protocol changes must be tested for both providers. Never commit a private config.json, passwords, API keys or actual clinic data.

### SQL Server: editable local SQL files (alternative to stored procedures)

Keep approved clinic-specific queries off Git. In the private Windows config,
set `database.queryMode` to `"files"`. Create the following UTF-8 files in
`C:\ProgramData\AnujClinicRouter\sql-queries\` (or `ROUTER_DATA_DIR/sql-queries`).
Use the same input parameters and result columns as the stored-procedure contract
in `db/router-schema/sql/README.md`. Each file is one complete SQL batch,
without SSMS `GO` separators; use bound `@parameters`, never string interpolation.

| File | Required |
|---|---|
| patients.sql | Yes |
| doctors.sql | Yes |
| register.sql | Yes |
| appointment.sql | Yes |
| tokens.sql | Optional until a reliable running-token source is approved |
| appointmentStatuses.sql | Optional until status mapping is approved |
| cancel.sql | Optional; cancellation events remain unacknowledged without it |

The registration/appointment write batches must commit business changes and
durable web-reference mappings atomically; the appointment batch also owns
approved captured-payment recording and must return the existing booking on retry.
Do not mark a booking as free or paid using an unverified payment query.
Keep `schemaApproved: false` until the mapped batches are approved in an isolated
test database. The connection check verifies connectivity and required file
presence, not SQL correctness, write permissions, or production readiness.
Keep the configuration directory and SQL files restricted to administrators
and the service identity; files execute with the router's database permissions.
Restart the worker after editing SQL files. Default stored-procedure mode and the
MySQL adapter are unchanged.

### Desktop service health
The Overview tab displays the installed Windows service and the four synchronization streams separately. Green means a recent successful sync, red means a stopped worker or failed sync, and amber means starting, stale or unknown. Failed individual queue events are reported as failures even when the poll itself succeeded. The Restart button stops the one Windows service, waits for it to stop, starts it and checks its state; it does not create a second worker. Service controls require sufficient Windows permissions. In source mode restart the terminal worker manually.
