# Incremental schema updates
Numbered forward migrations; include rollback or recovery plan and migration history.

004: Adds nullable, unique clinic identifiers to the existing patient and doctor
masters. Back up the database before running; apply once before deploying the PHP
change. Fresh schemas already include both columns. If a migration or deployment
fails, restore the backup or roll back application code first; do not drop the
columns after real identifiers have been linked without exporting the mapping.
See web-app/README.md for explicit doctor linking.

005: Adds auto-increment numeric internal IDs on patients, doctors and appointments,
plus indexed numeric foreign keys for joins to appointments, payment orders and
running tokens. Existing website IDs remain the public references and old FKs.
Adds nullable clinic patient/doctor/appointment identifiers and provider on
appointments. Existing clinic_id is copied into clinic_appointment_id without
inventing provider provenance. Clinic identifiers remain VARCHAR (opaque source
IDs; the MySQL adapter can have alphanumeric keys). Never run the test fixture
on production. Back up, pause website writes and stop the router, apply 005 once,
then deploy PHP and restart. Fresh schema includes 005. Data is non-destructively
backfilled; SQL DDL auto-commits, so restore backup on migration error.
For confirmed historical bookings, do not assume clinic identifiers from a new
database provider. A future matching provider/clinic appointment acknowledgement
can establish identity; SQL Server uses the stable RouterBookingMap key rather
than the daily token as the appointment ID. Existing cancellation mapping is
still optional on SQL Server.


006: Adds nullable payment modes to appointments plus gateway transactions and
independent clinic bill history. Back up, pause web writes and stop router, apply
006 once after 005, deploy PHP, then restart. Fresh installs already include 006.
Historical payment modes remain unknown except known web order/payment pairs;
no historical method or gateway reference is inferred. Restore backup if DDL fails.


007: Adds independent clinic appointment history and nullable patients.qr_key
(SHA-256 credential digest) / clinic_history_synced_at. Apply once after 006
with writes paused, deploy web PHP and assets, then upgrade the router.
No existing appointment or payment IDs are changed. Restore backup on DDL error.


008: Adds persistent QR browser sessions after 007. Apply before deploying the
full QR login PHP; no existing patient IDs or QR keys change. QR browser
credentials are stored as hashes; logout deletes the session and key rotation
revokes the old browser sessions. Regular login timeout is unchanged.

009: Unified history and QR. Run this single migration directly after 006,
007 or 008. Fresh initial schemas include 009; new deployments do not need
007 or 008 separately. Adds appointment_source default ONLINE. CLINIC history
uses existing appointments table, unknown amount/payment and no active online
slot, and is never sent to the clinic as a web booking. Explicitly mapped
legacy history is not duplicated. The unused legacy clinic_appointments table
is retained if present so the DBA can verify migration against a backup
before dropping it manually. Back up and pause all writes before applying.
