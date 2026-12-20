-- Run read-only checks after setup-qr.sql on the restored clinic test database.
SELECT COUNT(*) AS TotalPatients,
 SUM(CASE WHEN isQRGenerated=1 AND LEN(ISNULL(QRPath,''))>0 THEN 1 ELSE 0 END) AS Completed
FROM dbo.Hospital;
SELECT COUNT(*) AS DuplicateRegistrationGroups FROM (
 SELECT Registration FROM dbo.Hospital GROUP BY Registration HAVING COUNT(*)>1
) d;
SELECT COUNT(*) AS MissingMobile FROM dbo.Hospital
WHERE LEN(LTRIM(RTRIM(ISNULL(Phone_R,'')))) NOT BETWEEN 1 AND 20;
-- Check QR path permissions in Windows and run qrPending/qrMark on the
-- restored copy before revalidating the production router.

SELECT COUNT(*) AS PendingKeySync FROM dbo.Hospital
WHERE isQRGenerated=1 AND QRKey IS NOT NULL AND isQRKeySynced=0;
