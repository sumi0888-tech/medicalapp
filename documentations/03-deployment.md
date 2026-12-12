# Deployment
The implementation branch replaces the old automatic repository-root FTP workflow with a manual packaging workflow. It creates a deployment artifact with public_html and private as sibling directories. The live website and main branch are unchanged. Do not merge until hosting layout is confirmed.

Hosting requirements: PHP 8.1+ with PDO MySQL and cURL; MySQL 8; HTTPS; private configuration via protected environment; public_html document root only. The application requires private/bootstrap.php adjacent to public_html. If hosting restricts FTP to the document root, configure private files through the host's secure control panel or adjust deployment layout after validation. Never put secrets or real patient data in Git.

Initialize the hosted MySQL schema separately, set protected runtime configuration (see web-app/.env.example), create admin with MFA secret, configure Razorpay test keys/webhook and approved SMS relay, validate sandbox. Install router on a staging Windows computer; configure test MySQL first. Actual clinic MSSQL requires schema mapping and approved writes. Test staging and backups before real patient data or production payments.
