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

## Windows installation — one command

From a current checkout on a Windows x64 build computer with Git and Node.js 22+
installed, run:

```powershell
cd C:\Code\medicalapp\router\code
powershell.exe -NoProfile -File .\build-windows.ps1
```

The script installs dependencies without blocked npm lifecycle scripts, runs the
unit tests, downloads Electron from its official release and verifies SHA256,
bundles local Node, WinSW and both database drivers, stages generic SQL placeholder files
and compiles NSIS. It attempts to install NSIS through Chocolatey/winget if
missing; administrator approval or manual installation may be required.
It never modifies clinic databases or installs the generated EXE automatically.

For a private clinic SQL query ZIP, use the same script with `-ClinicSqlZip PATH_TO_PRIVATE_ZIP`. Do not upload a private clinic-specific installer publicly.

The setup is written to `dist/AnujNursingHome-SyncRouter-Setup-0.1.2.exe`.
The GitHub Windows workflow invokes the same script and smoke-checks installation.
The installer is unsigned; trusted code signing remains a separate release step.
Install over the existing version to retain ProgramData/config.json and SQL files.
Open the desktop shortcut as administrator for configuration and service control.
Clinic PCs do not need a separate Node or Electron installation.

## Reliability
The worker retries the hosted durable outbox after restart. MySQL uses a unique booking key, transaction and local token outbox; SQL Server procedures must enforce equivalent transaction/idempotency guarantees. Token updates precede ACK. Master and token snapshots are full; incremental change tracking remains pending. Real SQL Server procedures and live integration are not validated yet.

## Maintenance
Maintain both adapters in this repository and the same pull request. Provider-specific queries stay in their adapter or approved stored procedures; common protocol changes must be tested for both providers. Never commit a private config.json, passwords, API keys or actual clinic data.

### SQL Server: editable local SQL files (alternative to stored procedures)

The installer seeds editable **draft** files without overwriting local files. The public build includes only generic placeholders; a private pack can be supplied when building locally.
New SQL Server connections default to file mode. Keep approved clinic-specific queries
that contain private deployment details off Git. Complete the following UTF-8 files in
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
Connection settings can be tested and saved before SQL mapping approval. Stop the
service, save the connection, complete the files (see sql-queries/README.txt), run
the approved private mapping table setup script in SSMS on an approved test database, and have the
DBA test the write paths. Then confirm review and click Validate approved mappings.
The validation checks required files and patient/doctor result shapes; it does not
execute registration, appointment or payment writes. Draft-tagged batches cannot
be activated. The worker remains blocked until approval. A changed approved
file fingerprint requires revalidation. The missing running-token query is surfaced
as an error, not an online sync. Do not infer it from the last booked token.
SQL Server 2008/TLS compatibility and actual clinic integration still need
Windows/SQL Server testing. Restrict the local certificate override to loopback
development; never trust an unverified remote server.
Keep the configuration directory and SQL files restricted to administrators
and the service identity; files execute with the router's database permissions.
Restart the worker after editing SQL files. Existing approved stored-procedure configurations remain supported; the MySQL adapter is unchanged.

### Desktop service health
The Overview tab displays the installed Windows service and the four synchronization streams separately. Green means a recent successful sync, red means a stopped worker or failed sync, and amber means starting, stale or unknown. Failed individual queue events are reported as failures even when the poll itself succeeded. The Restart button stops the one Windows service, waits for it to stop, starts it and checks its state; it does not create a second worker. Service controls require sufficient Windows permissions. In source mode restart the terminal worker manually.


## SQL Server Legacy (local Windows Shared Memory)
For a legacy SQL Server running on the **same Windows computer**, select
Microsoft SQL Server — Legacy (local Shared Memory). Use the local host name
or localhost, the database name and the restricted SQL authentication login.
The native .NET Framework SqlClient helper forces the default local instance
via LPC, never falls back to network TCP and does not change machine TLS policy.
Port and local test certificate override are not used. The website API remains HTTPS.
The one-step build compiles the helper using the x64 .NET Framework compiler
and bundles it with both the desktop and worker. The same mapping approval and
parameterized SQL query contracts apply as for the modern adapter. Legacy
server support is not a security guarantee; plan a supported server migration.

### 0.1.7 appointment identity contract
Both adapters emit clinic_appointment_id (same value as legacy clinic_id),
clinic_provider (mysql or mssql), clinic_patient_id and clinic_doctor_id on
token confirmation. MySQL stores actual local appointment PK; SQL Server
file mappings use the stable local RouterBookingMap key (not a daily token).
Older approved procedures can return their existing stable clinic ID.
The public web booking reference remains unchanged for retries. New cancellation
and booking events with a different known provider are retained rather than
written into the wrong clinic database. Apply hosted schema change 005 and
deploy PHP before updating the Windows router. Existing approved private SQL pack
v0.1.6 is compatible; no new local SQL schema or query changes are needed.

## 32-bit Windows 10 installer

Build on a Windows x64 development PC with Node 22+ and NSIS. To package x86,
run `./build-windows.ps1 -Architecture x86 -ClinicSqlZip PATH_TO_SQL_ZIP`.
This bundles official Node 22 x86, Electron ia32, WinSW x86 and the x86 .NET
Framework SQL helper. The default remains x64. The x86 setup filename ends in
`-x86.exe`; both variants share the same service and ProgramData settings, so
do not install or run both on one computer. Uninstall the other architecture
before switching, retaining backed-up settings. Windows 7/8/8.1 are not supported.
The target needs Windows 10 x86 and .NET Framework 4.8. Test on the actual 32-bit
clinic PC before production use; a Windows x64 CI smoke test uses WOW64 only.
