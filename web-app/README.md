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
