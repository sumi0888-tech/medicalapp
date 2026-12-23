-- Verification required: five calendar days, including payment day. Refund reconciliation pending.
-- Reference only; website fee decisions currently use web appointment history.
SELECT MAX(b.billdate) AS LastPaymentDate, DATEADD(day,4,MAX(b.billdate)) AS ValidUpto
FROM dbo.opdbill b JOIN dbo.opdbilldetail d ON b.BillNo=d.BillNo AND b.fyear=d.fyear
WHERE b.RegistrationNo=@RegistrationNo AND d.doctor=@DoctorName
AND d.Discription='CONSULTATION NORMAL' AND b.status='OK' AND b.Balance=0
AND b.Amount_paid>=d.Amount AND d.Amount>0
AND b.billdate>=DATEADD(day,-4,@VisitDate) AND b.billdate<DATEADD(day,1,@VisitDate)
AND (SELECT COUNT(*) FROM dbo.opdbilldetail x WHERE x.BillNo=b.BillNo AND x.fyear=b.fyear)=1;
