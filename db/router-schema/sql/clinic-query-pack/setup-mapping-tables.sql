-- Run once as DBA on the APPROVED TEST DATABASE. Does not alter clinic tables.
-- Verify database name before execution. Do not run on master or a live database.
SET XACT_ABORT ON;
BEGIN TRANSACTION;

IF OBJECT_ID('dbo.RouterPatientMap','U') IS NULL
BEGIN
 CREATE TABLE dbo.RouterPatientMap(
    WebPatientId NVARCHAR(64) NOT NULL PRIMARY KEY,
    RegistrationNo INT NOT NULL UNIQUE
 );
END;

IF OBJECT_ID('dbo.RouterBookingMap','U') IS NULL
BEGIN
 CREATE TABLE dbo.RouterBookingMap(
    WebBookingId NVARCHAR(64) NOT NULL PRIMARY KEY,
    RegistrationNo INT NOT NULL,
    DoctorId NVARCHAR(64) NOT NULL,
    AppointmentDate DATE NOT NULL,
    AppointmentNo INT NOT NULL,
    PaymentId NVARCHAR(100) NULL,
    BillNo INT NULL,
    FinancialYear NVARCHAR(4) NULL,
    UNIQUE(DoctorId,AppointmentDate,AppointmentNo)
 );
 CREATE UNIQUE INDEX UX_RouterBookingMap_PaymentId
 ON dbo.RouterBookingMap(PaymentId) WHERE PaymentId IS NOT NULL;
END;

COMMIT;
