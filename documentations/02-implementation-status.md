# Implementation status — development baseline
Implemented source: hosted PHP/PDO API, MySQL schemas, template build and server adapter, mock test payments/OTP, separate device API, local MySQL clinic repository, immediate token posting/ACK, independent Node worker, Electron monitor, WinSW/NSIS installer source and Windows build workflow.
Verified locally: Node syntax and three sync contract tests. PHP/MySQL and Windows runtime unavailable locally. GitHub Actions run 49026247125 passed PHP syntax checks and the synthetic end-to-end round trip on commit 1b6c107692c80523e318674e94b9cc75505471eb. Windows installer still requires build and clean-machine verification.
Pending: actual SMS provider setup and Razorpay credentialed sandbox validation/refunds, admin mutations/refunds/QR and roles/MFA, stronger authentication and production security review, incremental master streams, robust token freshness, production SQL Server mapping, installer build and clean Windows test, deployment configuration. Do not use real patient data or merge/deploy until these are completed. The implementation prompts remain pending rather than falsely archived.

Razorpay order creation, signature verification, captured amount/currency and order checks, and signed webhook handler added after the first successful CI run; not yet tested with gateway credentials.

Local mock router now also records token payload in a transactional outbox before posting; retry drains the local outbox on every appointment cycle.

Run 49026593608 passed mock integration after local outbox. The initial Windows build failed because NSIS does not know $PROGRAMDATA; corrected to all-users $APPDATA and added an install smoke check. Latest Windows build and final PHP tests pending. SMS relay and TOTP admin support are implemented but require provider/production validation. Portal CMS content, widgets and menu settings persist in MySQL. Other clinic-owned mutations remain gated.

Latest expanded integration CI run 49027065330 succeeded (commit 1e22aa8fa42e83469af4a99a1ac15e8ebd91cff7), including OTP registration, invalid login, duplicate booking, patient isolation and cancellation. See /completed-prompt/verified-mock-integration.md for the verified subset.

Web application simplified to native PHP Model–View pages on commit d42c20f944c11335bede28d0a8a80c6e722404d4. CI run 49030705841 passed direct PHP page and native-form login tests plus existing mock router round trip. No Python template generation or synchronous JavaScript state adapter is needed. Existing mockup remains unchanged. Provider keys, real SQL Server, QR verification, production security and installer verification remain pending.
