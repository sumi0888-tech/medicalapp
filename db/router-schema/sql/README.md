# Microsoft SQL Server clinic adapter — integration contract

The actual clinic schema is not known. The router now provides a working stored-procedure client, **not** an invented clinic schema or a verified live integration. The SQL administrator must implement or map the seven procedures below in a disposable test database first. Procedure names in config.mssql.example.json are examples; change them to approved, schema-qualified names. Set schemaApproved=true only when the responsible DBA has verified the contracts. The adapter checks EXECUTE permission for every procedure.

## Procedures (one result set; columns named exactly as below)
All IDs exposed to the web are stable IDs. New patient/booking writes must preserve the web-generated reference (or maintain an explicit mapping to clinic-generated IDs). The admin must not expose unnecessary clinical details. JSON details are objects; fee and payment amounts are integer paise. Dates are DATE or YYYY-MM-DD.

| Procedure config key | Bound inputs | Required result columns |
|---|---|---|
| patients | none | id, clinic_patient_id, registration, mobile, name, details (JSON text) |
| doctors | none | id, clinic_doctor_id, name, fee_paise, active (0/1), details (JSON text with specialty and off dates) |
| register | web_patient_id, patient_name, mobile, details_json | id (web patient ID), registration (clinic-generated registration) |
| appointment | web_booking_id, patient_id, doctor_id, visit_date, amount_paise, payment_id (nullable); clinic_patient_id and clinic_doctor_id (nullable, in file mode or opted-in procedures) | id (web booking ID), clinic_id, token (positive integer) |
| cancel | web_booking_id | accepted (1 only after durable acceptance) |
| tokens | none | doctor_id, clinic_doctor_id (recommended), visit_date, token (running consultation token) |
| appointmentStatuses | none | id (web booking ID), status (COMPLETED or CANCELLED) |

Each write procedure must be transactional and idempotent. The appointment procedure must return exactly the same clinic_id/token for repeated web_booking_id calls; a unique constraint or equivalent durable mechanism is required. Never allocate a second token on retry. Allocate tokens according to the clinic's real policy (the MySQL test adapter uses a doctor/date counter). Patient creation must also be idempotent. Cancellation acceptance is not final cancellation; publish CANCELLED only when confirmed by the clinic. The running token is distinct from the allocated patient token, and changes when clinic staff progress consultations. Empty result sets are valid for the read procedures, but writes must return the confirmation row. The router retries the hosted outbox until token update and ACK succeed; SQL procedures therefore must commit before returning.

## Connection and testing
- Use a dedicated restricted database account with EXECUTE permission on only these approved procedures, encrypted connection and trusted server certificate.
- Configure database.host, port, database, user, password, options and procedures in the private Windows config.json. Keep SQL Server credentials on the clinic desktop.
- Run only one active router per clinic/API scope. Never run both providers against the same hosted queue.
- Verify procedure output shapes, patient and doctor mapping, two separate bookings for the same doctor/date, repeated booking ID, cancellation, and actual running-token change in the test database before use with real data.
- No SQL Server connection, real schema, or Windows service installation has been verified in this change. Actual query/stored procedure implementation is the remaining clinic-specific work.


## Windows installer query pack
The public installer includes generic placeholders. A private, DBA-approved SQL
pack may be supplied to the local build script via -ClinicSqlZip. The installer
copies them into ProgramData/AnujClinicRouter/sql-queries without overwriting
existing files. Run the approved database setup script manually on a test copy.
The connectivity check is independent of mapping approval.


## Clinic identifiers (v0.1.3)
- Return a stable web reference in `id` and the actual local primary identifier in `clinic_patient_id` / `clinic_doctor_id`. The SQL patient adapter falls back to the returned registration when the explicit patient column is omitted; the doctor adapter does not guess an ID.
- Editable appointment batches now receive both web and clinic IDs. Resolve the local records with the clinic IDs, validate the relationship to the web references, and use a verified existing local mapping if an ID is absent; otherwise reject and retry. Never create a new doctor from a booking. Do not interpolate IDs into SQL text.
- Existing stored procedures retain their signatures by default. After changing the appointment procedure to accept both additional nullable parameters, set `database.clinicIdentifiers=true` in the private config. Return explicit identifiers in the master result sets. Revalidate changed SQL files.
- Before importing doctors to an existing website, explicitly link each existing web doctor to its clinic primary ID using the website migration instructions. This preserves appointments, configured fees and schedules. Use the stored source ID to translate running-token doctor references.


## Optional clinic payment history (0.1.8)
File mode only: paymentHistory.sql is an optional read-only batch, accepting
after_year (four digits), after_bill_no (integer), page_size (max 250). Return
financial_year, clinic_bill_no, clinic_patient_id, amount_paid_paise,
payment_mode, bill_status, billed_at (local YYYY-MM-DD HH:mm:ss or NULL),
web_booking_id and payment_id (nullable explicit local mapping). Order by
financial_year then clinic_bill_no ascending. Each bill key must be unique.
The router retries the same page on failure. It does not invent web bookings,
map by name, or send gateway method guesses. Only a matching existing web
booking/payment/registration from the same provider is linked. Unmapped bills
remain independent clinic payment records. No payment history is read unless
the private query is installed and the changed file mappings revalidated.


## Optional clinic appointment history and QR (0.1.11)
Editable file mode. clinicAppointmentHistory accepts a comma-delimited list
of validated numeric registration IDs. qrPending and qrKeyPending accept
after_registration and return up to 100 ordered unique patient records.
qrMark accepts registration, mobile, qr_path and qr_key (SHA-256 digest).
qrKeyAck accepts registration and qr_key. Both return accepted=1 on commit.
qrProgress returns total, completed, key_total and key_synced.
Install all six queries and run setup-qr.sql on the clinic test copy before
validating mappings. The worker starts paused, with a configurable 1–100
test attempt limit. It generates at most 10 PNG images per turn, writes the
local DB flags and path, then syncs the key immediately. Failed key syncs
retry independently, including while image generation is paused.

## Build installer with clinic mappings

The versioned clinic-specific mapping source is in `clinic-query-pack/`.
Review README.txt and run the setup and validation scripts on an isolated test
database before enabling synchronization on production. Never commit live
patient data, credentials, configuration, generated QR images or QR keys.

From the repository root in PowerShell:

```powershell
Compress-Archive -Path .\db\router-schema\sql\clinic-query-pack\* -DestinationPath "$env:TEMP\Clinic_SQL_Queries.zip" -Force
Set-Location .\router\code
.\build-windows.ps1 -ClinicSqlZip "$env:TEMP\Clinic_SQL_Queries.zip"
```

The generic build remains available without clinic mappings; custom approved
query packs can still be supplied explicitly.

Web deployment: apply 009-unified-appointments-qr.sql before the updated web code. Historical appointments are stored in the existing appointments table (source CLINIC); the SQL Server queries and local QR fields are unchanged.

