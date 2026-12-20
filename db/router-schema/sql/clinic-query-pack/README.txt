Clinic SQL Server 2008 query pack — Router 0.1.11.
Candidate mappings, NOT a production database test result.

1. Restore a copy of Anuj as Anuj_RouterTest. Run setup-mapping-tables.sql on that copy if needed.
2. Confirm the clinic-requested financial year 2026 and Online payment mode.
   New paid web bills use GETDATE() and ONLINE SYSTEM, without changing older
   bills. The year is intentionally configured in appointment.sql; review when
   clinic accounting year changes. Verify that both bill tables accept these values.
3. Run validate-rollback.sql in SSMS SQLCMD Mode, connected to Anuj_RouterTest,
   or with sqlcmd -S lpc:localhost -d Anuj_RouterTest -E -b -i validate-rollback.sql.
   It tests SQL registration, idempotent retries, two sequential paid appointments,
   paid bill/detail rows and free follow-up. It rolls back all synthetic records.
   The copy must be isolated from production and no other router may use it.
4. DBA must also verify doctor and patient master read results, date/age formatting,
   local reception allocation, refund eligibility/accounting and permissions.
5. After approved testing, deploy the PHP 0.1.11 changes, install router 0.1.11,
   stop the Windows service, back up its existing ProgramData sql-queries folder,
   and copy the approved active query files into it. Installer preserves existing files.
   Use the Connection settings checkbox and Validate approved mappings;
   the UI validates reads and configuration, not write transactions.
6. Never commit live database credentials, patient data, QR images, actual QR keys, or local runtime configuration.
7. Running token is the smallest eligible booked appointment number strictly
   after the last uniquely matched prescription by actual prescription time.
   Exclude already processed appointments. If none has been processed, use the
   first booked eligible token. If no eligible next token exists (or the latest
   match/candidate is ambiguous), send NULL to clear the current-token display.
   Sample 2026-08-10: Deepak's last completed is 67. If 67 is also his last booked
   token, the running token is NULL (no waiting token), NOT 68.
   Run validate-prescription.sql to check the exact query against that date.
   Prescription fields/contents and independent completion statuses are not sent.
   reference-completed-appointments.sql is inactive reference only. Do not copy
   it as appointmentStatuses.sql without explicit approval of status syncing.
   Cancellation mapping remains unconfirmed; eligibility filters normal bookings
   (atype='N') only. Refund/accounting validation remains required.
8. Before copying this pack, stop the router and back up ProgramData sql-queries.
   If a previously installed appointmentStatuses.sql was only the prescription
   completion draft from the prior pack, remove it from the active folder; do
   not remove any independently approved custom status mapping. Validate again.

9. Patient master paging: validation reads only five records. Sync sends ordered
   pages of 250 records, allowing token/booking work between pages. Registration
   lookups request one specific mapped web patient. Invalid/duplicate local
   registration numbers, blank/oversized names or mobile values over 20
   characters are excluded for reconciliation instead of truncating identities.
   The installer upgrades the exact prior bundled patient query by fingerprint,
   preserving custom queries. If a customized patient query remains, review the
   new paging contract and replace manually only after backup/approval.
   validate-patient-page.sql is a read-only aggregate timing/shape check.

10. Optional read-only paymentHistory.sql imports historical OPD bills by year
    and bill number, 250 at a time. Run validate-payment-history.sql first as the
    actual restricted service login on a test database. Do not import if bill
    identities are duplicated. Empty/unknown financial years and invalid bill
    numbers cannot be uniquely identified and are excluded. Online methods for
    historical records remain NULL unless an exact web payment mapping exists.
    Deploy web migration 006 and PHP before starting the updated router.

11. QR and clinic appointment history: apply web migration 009 (after 006).
    Run setup-qr.sql as DBA on a restored clinic test database first, then the
    approved clinic database. Verify restricted clinic_router permissions.
    QR generation starts paused. Use Run test with 5 (or a count from 1 to 100)
    or Start QR generation. Pause stops new images, not key synchronization.
    The router syncs patient and historical appointment data, creates the PNG,
    records QRPath, QRKey (SHA-256 digest), isQRGenerated=1 and then syncs
    the key to the web. isQRKeySynced=1 only after web acceptance.
    Failed web requests remain in the clinic retry queue. No new image is needed.
    Existing generated QR rows from 0.1.9 may have NULL local QRKey; these
    are not automatically regenerated. Their web keys remain valid.
    Scanning opens the existing appointments page with full patient access.
    The separate persistent browser login has no application idle timeout.
    Protect PNG files and printed cards: possession grants full patient access.
    To revoke a lost QR, stop generation and key sync (stop router), clear the
    specific web qr_key and reset that clinic patient's QR flags, path and key.
    Resume the router and generate a replacement. Never reset all patients.
    Grant the Windows service account write access to the selected QR folder.
    Back up images and SQL mappings. Installer upgrades exact bundled queries;
    customized versions require manual review. Validate changed mappings.

Web deployment: apply 009-unified-appointments-qr.sql before the updated web code. Historical appointments are stored in the existing appointments table (source CLINIC); the SQL Server queries and local QR fields are unchanged.

