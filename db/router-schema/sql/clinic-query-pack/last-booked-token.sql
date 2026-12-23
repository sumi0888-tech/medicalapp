-- Tested read query; not the currently attending/running token.
SELECT ISNULL(MAX(aptno),0) AS LastBookedToken,ISNULL(MAX(aptno),0)+1 AS NextToken
FROM dbo.apnt
WHERE surgeon=@DoctorName AND doap>=@VisitDate AND doap<DATEADD(day,1,@VisitDate)
AND atype='N';
