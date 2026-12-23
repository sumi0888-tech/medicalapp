-- Verification required: confirm docmast IDs against website IDs, active doctors and fees.
-- For SQL Server 2008, construct JSON in Node or return a verified constant.
-- These are the two consultation prices confirmed for the draft; verify before publishing.
WITH Doctors AS (
 SELECT CONVERT(NVARCHAR(64),id) AS id,
        LTRIM(RTRIM(REPLACE(REPLACE(ISNULL(fname,'')+' '+ISNULL(mname,'')+' '+ISNULL(lname,''),'  ',' '),'  ',' '))) AS name
 FROM dbo.docmast WHERE title='Doctor'
)
SELECT id,id AS clinic_doctor_id,name,
       CASE WHEN name IN ('Dr. Deepak Gangwar','Deepak Gangwar') THEN 40000
            WHEN name IN ('Dr. Poonam Gangwar','Poonam Gangwar') THEN 30000 END AS fee_paise,
       1 AS active, '{}' AS details
FROM Doctors
WHERE name IN ('Dr. Deepak Gangwar','Deepak Gangwar','Dr. Poonam Gangwar','Poonam Gangwar');
