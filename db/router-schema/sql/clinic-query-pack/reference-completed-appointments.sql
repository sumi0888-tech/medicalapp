-- Completed only when exactly one normal appointment can be linked to a
-- prescription for the same clinic patient, doctor and appointment date.
-- No cancellation or refund is inferred from missing prescriptions.
SET NOCOUNT ON;
SELECT m.WebBookingId AS id,'COMPLETED' AS status
FROM dbo.RouterBookingMap m
JOIN dbo.docmast d ON CONVERT(NVARCHAR(64),d.id)=m.DoctorId AND d.title='Doctor'
CROSS APPLY
(
 SELECT LTRIM(RTRIM(REPLACE(REPLACE(ISNULL(d.fname,'')+' '+ISNULL(d.mname,'')+' '+ISNULL(d.lname,''),'  ',' '),'  ',' '))) AS DoctorName
) doctor
JOIN dbo.apnt a ON a.refno=m.RegistrationNo AND a.surgeon=doctor.DoctorName
 AND a.aptno=m.AppointmentNo AND a.doap>=m.AppointmentDate
 AND a.doap<DATEADD(day,1,m.AppointmentDate) AND a.atype='N'
WHERE m.AppointmentDate<=CONVERT(DATE,GETDATE())
 AND (SELECT COUNT(*) FROM dbo.docmast x WHERE x.id=d.id AND x.title='Doctor')=1
 AND (SELECT COUNT(*) FROM dbo.apnt x
 WHERE x.refno=m.RegistrationNo AND x.surgeon=doctor.DoctorName
 AND x.doap>=m.AppointmentDate AND x.doap<DATEADD(day,1,m.AppointmentDate)
 AND x.atype='N')=1
 AND EXISTS
 (
 SELECT 1 FROM dbo.Prescription p
 WHERE p.RefNo=m.RegistrationNo AND p.DoctorName=doctor.DoctorName
 AND p.cDate>=m.AppointmentDate AND p.cDate<DATEADD(day,1,m.AppointmentDate)
 AND p.Time1 IS NOT NULL AND a.time1 IS NOT NULL
 AND p.Time1>=CONVERT(TIME(7),a.time1)
 );
