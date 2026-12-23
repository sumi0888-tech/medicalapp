-- Read-only SQL Server 2008: exact doctor name + patient/day/token identity.
-- No prescription data; no inferred completion or payment status.
SET NOCOUNT ON;
SET LOCK_TIMEOUT 15000;
DECLARE @xml XML;
SET @xml=CONVERT(XML,'<r>'+REPLACE(SUBSTRING(@registrations,2,LEN(@registrations)-2),',','</r><r>')+'</r>');
;WITH RegistrationList AS (
 SELECT n.r.value('(text())[1]','INT') AS RegistrationNo FROM @xml.nodes('/r') n(r)
), DoctorNames AS (
 SELECT id,LTRIM(RTRIM(REPLACE(REPLACE(ISNULL(fname,'')+' '+ISNULL(mname,'')+' '+ISNULL(lname,''),'  ',' '),'  ',' '))) AS DoctorName
 FROM dbo.docmast WHERE title='Doctor'
), Doctors AS (
 SELECT MAX(id) AS DoctorId,DoctorName FROM DoctorNames
 WHERE DoctorName IN ('Dr. Deepak Gangwar','Deepak Gangwar','Dr. Poonam Gangwar','Poonam Gangwar')
 GROUP BY DoctorName HAVING COUNT(*)=1
)
SELECT DISTINCT CONVERT(VARCHAR(10),d.DoctorId)+'-'+CONVERT(CHAR(10),a.doap,23)+'-'+CONVERT(VARCHAR(10),a.aptno)+'-'+CONVERT(VARCHAR(10),a.refno) AS clinic_appointment_id,
 CONVERT(VARCHAR(10),a.refno) AS clinic_patient_id, CONVERT(VARCHAR(10),d.DoctorId) AS clinic_doctor_id,
 CONVERT(CHAR(10),a.doap,23) AS visit_date,a.aptno AS token,m.WebBookingId AS web_booking_id
FROM RegistrationList r JOIN dbo.apnt a ON a.refno=r.RegistrationNo
JOIN Doctors d ON d.DoctorName=a.surgeon
LEFT JOIN dbo.RouterBookingMap m ON m.RegistrationNo=a.refno AND m.DoctorId=CONVERT(VARCHAR(10),d.DoctorId)
 AND m.AppointmentDate=CONVERT(DATE,a.doap) AND m.AppointmentNo=a.aptno
WHERE a.atype='N' AND a.aptno>0 AND a.doap IS NOT NULL;
