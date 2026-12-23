DECLARE @after_registration INT=0,@page_size INT=5,@web_patient_id NVARCHAR(64)=NULL;
-- ROUTER_PAGED_PATIENTS_V1
-- ROUTER_REPLACES_SHA256: 67f3f46bd20df274d6f09395693aea0a73ffa0345b2a563096b03d340c24b414
-- Patient master keyset pages; registration lookup uses the same eligible mapping.
SET NOCOUNT ON;
SET LOCK_TIMEOUT 15000;
DECLARE @TargetRegistration INT;
IF @web_patient_id IS NOT NULL
 SELECT @TargetRegistration=RegistrationNo FROM dbo.RouterPatientMap WHERE WebPatientId=@web_patient_id;
;WITH PageRegistrations AS
(
 SELECT TOP (@page_size) h.Registration
 FROM dbo.Hospital h
 WHERE h.Registration>@after_registration
   AND (@web_patient_id IS NULL OR h.Registration=@TargetRegistration)
 GROUP BY h.Registration
 HAVING COUNT(*)=1
 AND MAX(CASE WHEN LEN(LTRIM(RTRIM(ISNULL(h.Phone_R,'')))) BETWEEN 1 AND 20
       AND LEN(LTRIM(RTRIM(ISNULL(h.Title,'')+' '+ISNULL(h.First_Name,'')+' '+ISNULL(h.Last_Name,'')))) BETWEEN 1 AND 150
       THEN 1 ELSE 0 END)=1
 ORDER BY h.Registration
)
SELECT COUNT(*) AS PageRows,MIN(Registration) AS FirstRegistration,
 MAX(Registration) AS LastRegistration
FROM PageRegistrations;
