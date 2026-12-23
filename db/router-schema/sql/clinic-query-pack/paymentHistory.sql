-- Read-only SQL Server 2008 page of clinic OPD bill headers. No clinical notes.
SET NOCOUNT ON;
SELECT TOP (@page_size)
 LTRIM(RTRIM(CONVERT(NVARCHAR(4),b.fyear))) AS financial_year,
 b.BillNo AS clinic_bill_no,
 CONVERT(NVARCHAR(64),b.RegistrationNo) AS clinic_patient_id,
 CONVERT(BIGINT,ROUND(CONVERT(DECIMAL(19,2),b.Amount_paid)*100,0)) AS amount_paid_paise,
 NULLIF(LTRIM(RTRIM(b.Mode)),'') AS payment_mode,
 NULLIF(LTRIM(RTRIM(b.status)),'') AS bill_status,
 CONVERT(VARCHAR(19),b.billdate,120) AS billed_at,
 m.WebBookingId AS web_booking_id,m.PaymentId AS payment_id
FROM dbo.opdbill b
LEFT JOIN dbo.RouterBookingMap m ON m.BillNo=b.BillNo AND m.FinancialYear=b.fyear
WHERE LTRIM(RTRIM(CONVERT(NVARCHAR(4),b.fyear))) LIKE '[0-9][0-9][0-9][0-9]'
 AND b.BillNo>0
 AND (b.fyear>@after_year OR (b.fyear=@after_year AND b.BillNo>@after_bill_no))
ORDER BY b.fyear,b.BillNo;
