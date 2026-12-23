-- DBA: run on Anuj_RouterTest first, then approved clinic database.
IF COL_LENGTH('dbo.Hospital','isQRGenerated') IS NULL
 ALTER TABLE dbo.Hospital ADD isQRGenerated BIT NOT NULL CONSTRAINT DF_Hospital_RouterQR DEFAULT 0;
IF COL_LENGTH('dbo.Hospital','QRPath') IS NULL
 ALTER TABLE dbo.Hospital ADD QRPath NVARCHAR(500) NULL;
IF COL_LENGTH('dbo.Hospital','QRKey') IS NULL
 ALTER TABLE dbo.Hospital ADD QRKey CHAR(64) NULL;
IF COL_LENGTH('dbo.Hospital','isQRKeySynced') IS NULL
 ALTER TABLE dbo.Hospital ADD isQRKeySynced BIT NOT NULL CONSTRAINT DF_Hospital_RouterQRKey DEFAULT 0;
-- Grant only required permissions using the existing restricted router login.
GRANT SELECT ON OBJECT::dbo.Hospital (isQRGenerated,QRPath,QRKey,isQRKeySynced) TO clinic_router;
GRANT UPDATE ON OBJECT::dbo.Hospital (isQRGenerated,QRPath,QRKey,isQRKeySynced) TO clinic_router;
