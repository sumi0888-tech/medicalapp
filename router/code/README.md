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
