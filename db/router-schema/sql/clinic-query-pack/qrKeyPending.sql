-- Pending web key acknowledgments.
SET NOCOUNT ON;
;WITH Pending AS (
 SELECT TOP 100 Registration FROM dbo.Hospital
 WHERE Registration>@after_registration
 GROUP BY Registration
 HAVING COUNT(*)=1 AND MAX(CONVERT(INT,ISNULL(isQRGenerated,0)))=1
 AND MAX(CASE WHEN QRKey IS NOT NULL AND isQRKeySynced=0 THEN 1 ELSE 0 END)=1
 AND MAX(CASE WHEN LEN(LTRIM(RTRIM(ISNULL(Phone_R,'')))) BETWEEN 1 AND 20
  AND LEN(LTRIM(RTRIM(ISNULL(Title,'')+' '+ISNULL(First_Name,'')+' '+ISNULL(Last_Name,'')))) BETWEEN 1 AND 150
 THEN 1 ELSE 0 END)=1
 ORDER BY Registration
)
SELECT COALESCE(m.WebPatientId,'clinic-'+CONVERT(VARCHAR(10),h.Registration)) AS id,
 CONVERT(VARCHAR(10),h.Registration) AS registration,
 CONVERT(VARCHAR(10),h.Registration) AS clinic_patient_id,
 LTRIM(RTRIM(h.Phone_R)) AS mobile,
 LTRIM(RTRIM(ISNULL(h.Title,'')+' '+ISNULL(h.First_Name,'')+' '+ISNULL(h.Last_Name,''))) AS name,
 '{}' AS details, h.QRKey AS qr_key
FROM Pending p JOIN dbo.Hospital h ON h.Registration=p.Registration
LEFT JOIN dbo.RouterPatientMap m ON m.RegistrationNo=h.Registration
ORDER BY h.Registration;
