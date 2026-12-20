-- Running token = next eligible booked appointment after the latest processed consultation.
-- Prescription is only a completion signal; no clinical content is synchronized.
SET NOCOUNT ON;
DECLARE @VisitDate DATE=CONVERT(DATE,'20260810',112);
;WITH DoctorNames AS
(
 SELECT CONVERT(NVARCHAR(64),id) AS clinic_doctor_id,
 LTRIM(RTRIM(REPLACE(REPLACE(ISNULL(fname,'')+' '+ISNULL(mname,'')+' '+ISNULL(lname,''),'  ',' '),'  ',' '))) AS DoctorName
 FROM dbo.docmast WHERE title='Doctor'
),
Doctors AS
(
 SELECT MAX(clinic_doctor_id) AS clinic_doctor_id,DoctorName
 FROM DoctorNames
 WHERE DoctorName IN ('Dr. Deepak Gangwar','Deepak Gangwar','Dr. Poonam Gangwar','Poonam Gangwar')
 GROUP BY DoctorName HAVING COUNT(*)=1
),
Appointments AS
(
 SELECT a.refno,a.surgeon,a.aptno,a.time1,
 COUNT(*) OVER(PARTITION BY a.refno,a.surgeon) AS MatchCount
 FROM dbo.apnt a
 WHERE a.doap>=@VisitDate AND a.doap<DATEADD(day,1,@VisitDate) AND a.atype='N' AND a.aptno>0 AND a.refno IS NOT NULL
),
Qualified AS
(
 SELECT DISTINCT d.clinic_doctor_id,a.refno,a.aptno,a.MatchCount,p.Time1 AS PrescriptionTime
 FROM Appointments a
 JOIN Doctors d ON d.DoctorName=a.surgeon
 JOIN dbo.Prescription p ON p.RefNo=a.refno AND p.DoctorName=a.surgeon
 WHERE p.cDate>=@VisitDate AND p.cDate<DATEADD(day,1,@VisitDate)
 AND p.Time1 IS NOT NULL AND a.aptno>0
 AND a.time1 IS NOT NULL AND CONVERT(TIME(7),a.time1)<=p.Time1
),
Ranked AS
(
 SELECT *,DENSE_RANK() OVER(PARTITION BY clinic_doctor_id ORDER BY PrescriptionTime DESC) AS LatestRank
 FROM Qualified
)
 ,Latest AS
(
 SELECT clinic_doctor_id,MAX(aptno) AS last_processed_token,
 COUNT(*) AS MatchRows,MAX(MatchCount) AS MaxMatchCount
 FROM Ranked WHERE LatestRank=1 GROUP BY clinic_doctor_id
),
NextToken AS
(
 SELECT d.clinic_doctor_id,d.DoctorName,
 l.last_processed_token,l.MatchRows,l.MaxMatchCount,
 MIN(a.aptno) AS next_booked_token
 FROM Doctors d
 LEFT JOIN Latest l ON l.clinic_doctor_id=d.clinic_doctor_id
 LEFT JOIN Appointments a ON a.surgeon=d.DoctorName
 AND (l.last_processed_token IS NULL OR a.aptno>l.last_processed_token)
 AND NOT EXISTS (SELECT 1 FROM Qualified q WHERE q.clinic_doctor_id=d.clinic_doctor_id
    AND q.refno=a.refno AND q.aptno=a.aptno AND q.MatchCount=1)
 GROUP BY d.clinic_doctor_id,d.DoctorName,l.last_processed_token,l.MatchRows,l.MaxMatchCount
)
SELECT n.clinic_doctor_id AS doctor_id,n.clinic_doctor_id,
 CONVERT(CHAR(10),@VisitDate,23) AS visit_date,n.last_processed_token,
 CASE
   -- Do not guess when the most recent prescription has multiple candidate appointments.
   WHEN n.MatchRows>1 OR n.MaxMatchCount>1 THEN NULL
   -- Do not display an ambiguous candidate token.
   WHEN (SELECT COUNT(*) FROM Appointments a WHERE a.surgeon=n.DoctorName AND a.aptno=n.next_booked_token)<>1 THEN NULL
   WHEN EXISTS(SELECT 1 FROM Qualified q WHERE q.clinic_doctor_id=n.clinic_doctor_id
          AND q.aptno=n.next_booked_token AND q.MatchCount>1) THEN NULL
   ELSE n.next_booked_token
 END AS token
FROM NextToken n;
