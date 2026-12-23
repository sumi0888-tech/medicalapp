# Anuj Nursing Home — simple PHP website and portal

No frontend compilation, Node.js, Python, Composer, or generated template is required for the web application.

- public/index.php, about.php, doctors.php, services.php, contact.php: website pages using the existing template CSS and images.
- public/patient/: normal PHP pages for registration, OTP, login, appointment booking, payment, history and profile.
- public/admin/: normal PHP pages for login, dashboard, doctors, patients, appointments, payment records, sync and configuration.
- private/views/: shared header, footer and sidebar. public/includes/common.php: page helpers.
- private/models/: readable prepared PDO SELECT queries; existing API write handlers reuse the same PDO connection and tables.
- private/config.php, config.local.example.php, payment-config.php: connection defaults and payment configuration.
- public/api/v1/: original portal API; public/data/sync-service/v1/: unchanged router contract.

## Setup
1. PHP 8.1+, PDO MySQL, cURL and OpenSSL, MySQL 8.
2. Apply ../db/web-mysql-schema/001-initial.sql to a new database. Existing databases apply only missing numbered updates.
3. Copy private/config.local.example.php to private/config.local.php, enter database username/password, DSN and random sync API key. Development mode enables synthetic registration OTP 123456 and test payment if no Razorpay key configured. Set production only after validation. Set APP_CONFIG_KEY to a securely generated 64-character hexadecimal key to enable encrypted admin payment configuration.
4. Run php -S 127.0.0.1:8080 -t public from web-app. The document root is public, never web-app itself.
5. Set ADMIN_PASSWORD and create the admin with php scripts/create-admin.php admin. Production requires TOTP and CAPTCHA keys. Configure SMS and Razorpay in protected configuration and validate with test providers.
6. In admin/razorpay.php, save test/live keys and webhook secret; encrypted values live in MySQL and environment overrides take precedence.
7. Seed clinics through the existing router and mock MySQL scripts. Real SQL Server mapping is still required.

No patient data, credentials or payment secrets should be committed. The site stays on the implementation-plan branch. Production deployment requires validation and the private folder next to public_html.

API request handlers now live in private/actions/ (one file per operation). The public API dispatcher checks the operation against an allowlist. Browser forms submit ordinary POST requests; payment checkout uses a short jQuery AJAX handler. JSON API consumers including the router continue to use the existing endpoints.

For XAMPP/Apache, set the virtual host document root directly to web-app/public. Do not expose the private directory as a subfolder of htdocs. For local debugging set APP_DEBUG to 1 only in development; error details go to the PHP error log, not a patient's browser.


## Clinic-side identifiers
For existing hosted installations, back up the database and execute
`db/web-mysql-schema/updates/004-clinic-identifiers.sql` once **before** deploying
the updated PHP. Fresh installs already contain the columns in the initial schema.
The migration leaves IDs nullable and does not infer local IDs from test/demo IDs.

Before switching provider or importing real clinic masters, verify the existing web
doctor records against the clinic master. Set the verified local ID on each existing
web record (example placeholders only; replace with actual verified values):
```sql
SELECT id, name, clinic_doctor_id FROM doctors;
UPDATE doctors SET clinic_doctor_id = 'VERIFIED_LOCAL_ID'
WHERE id = 'EXISTING_WEB_ID' AND clinic_doctor_id IS NULL;
```
Do not change the existing website primary IDs. Reconcile previous test mappings
before using a real clinic. The API will reject conflicting identifiers and will
not auto-link a doctor by name. Existing doctor fees, schedules, and visibility
remain website-managed. The router publishes the source IDs in its authenticated
master sync; appointment events include both website IDs and the clinic IDs, and
pull refreshes identifiers on outstanding events. Missing IDs stay null until
mapped; local SQL must resolve them safely or retry. Only one active router may
use this website's clinic queue.

### Numeric joins and clinic identity (005)
Apply db/web-mysql-schema/updates/005-numeric-join-keys.sql after 004 before
deploying this version onto an existing database. Preserve public booking IDs,
patient references, doctor visibility, fees and payment IDs. Numeric join
columns are internal_id, patient_internal_id, doctor_internal_id,
appointment_internal_id. Local clinic identity is independent; appointments
store clinic_patient_id, clinic_doctor_id, clinic_appointment_id and
clinic_provider. The old clinic_id is an alias retained for compatibility.
For historical records, provider and clinic patient/doctor identity may need
verification against the original local database. Do not guess or mass-change
those fields. Only one live clinic database/router should feed this hosted queue.


## Payment reconciliation (006)
Apply 006-payment-details.sql once before deploying this version. The admin
Payments page separates website gateway transactions and imported clinic bills.
Website payments record payment_mode=Online and the exact nullable
online_payment_mode from the verified gateway response. Clinic source modes
are retained. No raw gateway payloads, credentials, card or UPI account details
are stored. Enable signed payment.authorized, payment.failed, payment.captured
and refund.processed webhook events for transaction refresh. This does not
initiate refunds or change the existing appointment cancellation/refund policy.
Older transactions retain known booking/order IDs; unknown metadata remains NULL.
The SQL Server paymentHistory.sql query is optional and requires approval.


## Unified clinic appointment history and patient QR (009)
Apply 009-unified-appointments-qr.sql directly after 006, 007 or 008. Fresh schemas already include it. Do not create the old clinic_appointments table on new deployments. Existing legacy rows are copied into appointments and the legacy table can be removed after DBA verification.
Both clinic history and online bookings use appointments and explicit
clinic patient/doctor IDs and stable source identities; mapped web bookings
are not shown twice. Unmapped legacy records do not claim a completion or
payment status. Only uniquely recognized clinic doctor names are included.
The router acknowledges each patient's imported history before requesting QR
activation. QR codes are generated on the Windows router, not the website.
They contain a random 256-bit credential in a URL fragment; the web
patients.qr_key column stores only its SHA-256 digest. Scanning creates a
full patient login without OTP, redirecting to the existing appointments.php.
Apply migration 009 before deployment. A separate persistent browser credential
is stored as a digest; there is no application idle timeout for QR login. Its
365-day browser cookie is renewed on use and sign-out removes the session.
Regenerating a QR invalidates previous QR-authenticated browser sessions.
A copy of the QR grants full patient account access: protect printed
QRs and files, and revoke a lost QR by clearing qr_key and resetting the local
QR flag for that patient before regeneration. No plaintext token/phone or
registration is included in the URL query. Use HTTPS; never log QR content.


Clinic-originated rows have appointment_source=CLINIC, status=CLINIC_RECORDED, payment_status=UNKNOWN and amount_paise=NULL until trustworthy facts are available. They never enter the online payment, cancellation or outbox flow. Existing online bookings retain appointment_source=ONLINE and all payment and slot constraints.
