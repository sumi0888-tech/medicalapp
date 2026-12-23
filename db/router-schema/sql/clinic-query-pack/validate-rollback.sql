:ON ERROR EXIT
IF DB_NAME() <> 'Anuj_RouterTest' BEGIN RAISERROR('Use the restored Anuj_RouterTest database only.',16,1); RETURN; END;
SET NOCOUNT ON; SET XACT_ABORT ON;
IF OBJECT_ID('dbo.RouterPatientMap','U') IS NULL OR OBJECT_ID('dbo.RouterBookingMap','U') IS NULL BEGIN RAISERROR('Run setup-mapping-tables.sql in the test database first.',16,1); RETURN; END;
BEGIN TRANSACTION;
CREATE TABLE #RouterTest (suffix NVARCHAR(36), visit DATE, doctor NVARCHAR(64));
INSERT #RouterTest SELECT CONVERT(NVARCHAR(36),NEWID()),CONVERT(DATE,GETDATE()),'1';
GO
IF DB_NAME() <> 'Anuj_RouterTest' BEGIN RAISERROR('Use the restored Anuj_RouterTest database only.',16,1); RETURN; END;
DECLARE @web_patient_id NVARCHAR(64),@patient_name NVARCHAR(150),@mobile NVARCHAR(20),
@details_json NVARCHAR(MAX),@patient_title NVARCHAR(50),@patient_gender NVARCHAR(50),
@patient_dob NVARCHAR(10),@patient_address NVARCHAR(200),@patient_city NVARCHAR(50),
@patient_state NVARCHAR(50),@patient_father NVARCHAR(50);
SELECT @web_patient_id='router-rollback-p1-'+suffix FROM #RouterTest;
SELECT @patient_name='RouterTest Patient1',@mobile='0000000000',@patient_gender='Male',@patient_dob='2000-01-01';
-- SQL Server 2008-compatible registration. Review and rollback-test before approval.
SET NOCOUNT ON;
SET XACT_ABORT ON;
DECLARE @RegistrationNo INT, @FirstName NVARCHAR(150), @LastName NVARCHAR(150),
        @Split INT, @BirthDate DATE, @Today DATE, @Years INT, @Months INT, @Days INT, @AgeBase DATE;
SET @Today=CONVERT(DATE,GETDATE());
SET @patient_name=LTRIM(RTRIM(@patient_name));
SET @Split=CHARINDEX(' ',@patient_name);
SET @FirstName=CASE WHEN @Split=0 THEN @patient_name ELSE LEFT(@patient_name,@Split-1) END;
SET @LastName=CASE WHEN @Split=0 THEN '' ELSE LTRIM(SUBSTRING(@patient_name,@Split+1,150)) END;
BEGIN TRY
 IF @web_patient_id IS NULL OR LEN(@web_patient_id)=0 OR LEN(@web_patient_id)>64
    OR @patient_name IS NULL OR LEN(@FirstName)=0 OR LEN(@FirstName)>50 OR LEN(@LastName)>50
    OR @mobile IS NULL OR LEN(@mobile)<>10 OR @mobile LIKE '%[^0-9]%'
    RAISERROR('Invalid registration inputs.',16,1);
 IF @patient_dob IS NOT NULL
 BEGIN
    SET @BirthDate=CONVERT(DATE,@patient_dob,23);
    IF @BirthDate>@Today RAISERROR('Birth date is in the future.',16,1);
    SET @Years=DATEDIFF(year,@BirthDate,@Today);
    IF DATEADD(year,@Years,@BirthDate)>@Today SET @Years=@Years-1;
    SET @AgeBase=DATEADD(year,@Years,@BirthDate);
    SET @Months=DATEDIFF(month,@AgeBase,@Today);
    IF DATEADD(month,@Months,@AgeBase)>@Today SET @Months=@Months-1;
    SET @Days=DATEDIFF(day,DATEADD(month,@Months,@AgeBase),@Today);
 END;
 BEGIN TRANSACTION;
 SELECT @RegistrationNo=RegistrationNo FROM dbo.RouterPatientMap WITH (UPDLOCK,HOLDLOCK)
 WHERE WebPatientId=@web_patient_id;
 IF @RegistrationNo IS NULL
 BEGIN
    SELECT @RegistrationNo=ISNULL(MAX(Registration),0)+1 FROM dbo.Hospital WITH (TABLOCKX,HOLDLOCK);
    INSERT INTO dbo.Hospital
    (Registration,Title,First_Name,Last_Name,Phone_R,Sex,Date_of_birth,ageyr,agemon,ageday,
    father_name,Street,City,State,company,cPhone_R,registration_date,registration_time)
    VALUES
    (@RegistrationNo,@patient_title,@FirstName,@LastName,@mobile,
    CASE LOWER(@patient_gender) WHEN 'male' THEN 'M' WHEN 'female' THEN 'F' ELSE @patient_gender END,
    CONVERT(NVARCHAR(10),@BirthDate,105),CONVERT(NVARCHAR(10),@Years),
    CONVERT(NVARCHAR(10),@Months),CONVERT(NVARCHAR(10),@Days),
    @patient_father,@patient_address,@patient_city,@patient_state,'General','Online',GETDATE(),GETDATE());
    INSERT INTO dbo.RouterPatientMap(WebPatientId,RegistrationNo) VALUES(@web_patient_id,@RegistrationNo);
 END
 ELSE IF (SELECT COUNT(*) FROM dbo.Hospital WHERE Registration=@RegistrationNo)<>1
    RAISERROR('Mapped registration missing or ambiguous.',16,1);
 COMMIT TRANSACTION;
 SELECT @web_patient_id AS id,CONVERT(NVARCHAR(32),@RegistrationNo) AS registration,
        CONVERT(NVARCHAR(32),@RegistrationNo) AS clinic_patient_id;
END TRY
BEGIN CATCH
 IF XACT_STATE()<>0 ROLLBACK TRANSACTION;
 DECLARE @RegistrationError NVARCHAR(2048);
 SET @RegistrationError=ERROR_MESSAGE();
 RAISERROR('%s',16,1,@RegistrationError);
END CATCH;

GO
IF DB_NAME() <> 'Anuj_RouterTest' BEGIN RAISERROR('Use the restored Anuj_RouterTest database only.',16,1); RETURN; END;
DECLARE @web_patient_id NVARCHAR(64),@patient_name NVARCHAR(150),@mobile NVARCHAR(20),
@details_json NVARCHAR(MAX),@patient_title NVARCHAR(50),@patient_gender NVARCHAR(50),
@patient_dob NVARCHAR(10),@patient_address NVARCHAR(200),@patient_city NVARCHAR(50),
@patient_state NVARCHAR(50),@patient_father NVARCHAR(50);
SELECT @web_patient_id='router-rollback-p1-'+suffix FROM #RouterTest;
SELECT @patient_name='RouterTest Patient1',@mobile='0000000000',@patient_gender='Male',@patient_dob='2000-01-01';
-- SQL Server 2008-compatible registration. Review and rollback-test before approval.
SET NOCOUNT ON;
SET XACT_ABORT ON;
DECLARE @RegistrationNo INT, @FirstName NVARCHAR(150), @LastName NVARCHAR(150),
        @Split INT, @BirthDate DATE, @Today DATE, @Years INT, @Months INT, @Days INT, @AgeBase DATE;
SET @Today=CONVERT(DATE,GETDATE());
SET @patient_name=LTRIM(RTRIM(@patient_name));
SET @Split=CHARINDEX(' ',@patient_name);
SET @FirstName=CASE WHEN @Split=0 THEN @patient_name ELSE LEFT(@patient_name,@Split-1) END;
SET @LastName=CASE WHEN @Split=0 THEN '' ELSE LTRIM(SUBSTRING(@patient_name,@Split+1,150)) END;
BEGIN TRY
 IF @web_patient_id IS NULL OR LEN(@web_patient_id)=0 OR LEN(@web_patient_id)>64
    OR @patient_name IS NULL OR LEN(@FirstName)=0 OR LEN(@FirstName)>50 OR LEN(@LastName)>50
    OR @mobile IS NULL OR LEN(@mobile)<>10 OR @mobile LIKE '%[^0-9]%'
    RAISERROR('Invalid registration inputs.',16,1);
 IF @patient_dob IS NOT NULL
 BEGIN
    SET @BirthDate=CONVERT(DATE,@patient_dob,23);
    IF @BirthDate>@Today RAISERROR('Birth date is in the future.',16,1);
    SET @Years=DATEDIFF(year,@BirthDate,@Today);
    IF DATEADD(year,@Years,@BirthDate)>@Today SET @Years=@Years-1;
    SET @AgeBase=DATEADD(year,@Years,@BirthDate);
    SET @Months=DATEDIFF(month,@AgeBase,@Today);
    IF DATEADD(month,@Months,@AgeBase)>@Today SET @Months=@Months-1;
    SET @Days=DATEDIFF(day,DATEADD(month,@Months,@AgeBase),@Today);
 END;
 BEGIN TRANSACTION;
 SELECT @RegistrationNo=RegistrationNo FROM dbo.RouterPatientMap WITH (UPDLOCK,HOLDLOCK)
 WHERE WebPatientId=@web_patient_id;
 IF @RegistrationNo IS NULL
 BEGIN
    SELECT @RegistrationNo=ISNULL(MAX(Registration),0)+1 FROM dbo.Hospital WITH (TABLOCKX,HOLDLOCK);
    INSERT INTO dbo.Hospital
    (Registration,Title,First_Name,Last_Name,Phone_R,Sex,Date_of_birth,ageyr,agemon,ageday,
    father_name,Street,City,State,company,cPhone_R,registration_date,registration_time)
    VALUES
    (@RegistrationNo,@patient_title,@FirstName,@LastName,@mobile,
    CASE LOWER(@patient_gender) WHEN 'male' THEN 'M' WHEN 'female' THEN 'F' ELSE @patient_gender END,
    CONVERT(NVARCHAR(10),@BirthDate,105),CONVERT(NVARCHAR(10),@Years),
    CONVERT(NVARCHAR(10),@Months),CONVERT(NVARCHAR(10),@Days),
    @patient_father,@patient_address,@patient_city,@patient_state,'General','Online',GETDATE(),GETDATE());
    INSERT INTO dbo.RouterPatientMap(WebPatientId,RegistrationNo) VALUES(@web_patient_id,@RegistrationNo);
 END
 ELSE IF (SELECT COUNT(*) FROM dbo.Hospital WHERE Registration=@RegistrationNo)<>1
    RAISERROR('Mapped registration missing or ambiguous.',16,1);
 COMMIT TRANSACTION;
 SELECT @web_patient_id AS id,CONVERT(NVARCHAR(32),@RegistrationNo) AS registration,
        CONVERT(NVARCHAR(32),@RegistrationNo) AS clinic_patient_id;
END TRY
BEGIN CATCH
 IF XACT_STATE()<>0 ROLLBACK TRANSACTION;
 DECLARE @RegistrationError NVARCHAR(2048);
 SET @RegistrationError=ERROR_MESSAGE();
 RAISERROR('%s',16,1,@RegistrationError);
END CATCH;

GO
IF DB_NAME() <> 'Anuj_RouterTest' BEGIN RAISERROR('Use the restored Anuj_RouterTest database only.',16,1); RETURN; END;
DECLARE @web_patient_id NVARCHAR(64),@patient_name NVARCHAR(150),@mobile NVARCHAR(20),
@details_json NVARCHAR(MAX),@patient_title NVARCHAR(50),@patient_gender NVARCHAR(50),
@patient_dob NVARCHAR(10),@patient_address NVARCHAR(200),@patient_city NVARCHAR(50),
@patient_state NVARCHAR(50),@patient_father NVARCHAR(50);
SELECT @web_patient_id='router-rollback-p2-'+suffix FROM #RouterTest;
SELECT @patient_name='RouterTest Patient2',@mobile='0000000000',@patient_gender='Male',@patient_dob='2000-01-01';
-- SQL Server 2008-compatible registration. Review and rollback-test before approval.
SET NOCOUNT ON;
SET XACT_ABORT ON;
DECLARE @RegistrationNo INT, @FirstName NVARCHAR(150), @LastName NVARCHAR(150),
        @Split INT, @BirthDate DATE, @Today DATE, @Years INT, @Months INT, @Days INT, @AgeBase DATE;
SET @Today=CONVERT(DATE,GETDATE());
SET @patient_name=LTRIM(RTRIM(@patient_name));
SET @Split=CHARINDEX(' ',@patient_name);
SET @FirstName=CASE WHEN @Split=0 THEN @patient_name ELSE LEFT(@patient_name,@Split-1) END;
SET @LastName=CASE WHEN @Split=0 THEN '' ELSE LTRIM(SUBSTRING(@patient_name,@Split+1,150)) END;
BEGIN TRY
 IF @web_patient_id IS NULL OR LEN(@web_patient_id)=0 OR LEN(@web_patient_id)>64
    OR @patient_name IS NULL OR LEN(@FirstName)=0 OR LEN(@FirstName)>50 OR LEN(@LastName)>50
    OR @mobile IS NULL OR LEN(@mobile)<>10 OR @mobile LIKE '%[^0-9]%'
    RAISERROR('Invalid registration inputs.',16,1);
 IF @patient_dob IS NOT NULL
 BEGIN
    SET @BirthDate=CONVERT(DATE,@patient_dob,23);
    IF @BirthDate>@Today RAISERROR('Birth date is in the future.',16,1);
    SET @Years=DATEDIFF(year,@BirthDate,@Today);
    IF DATEADD(year,@Years,@BirthDate)>@Today SET @Years=@Years-1;
    SET @AgeBase=DATEADD(year,@Years,@BirthDate);
    SET @Months=DATEDIFF(month,@AgeBase,@Today);
    IF DATEADD(month,@Months,@AgeBase)>@Today SET @Months=@Months-1;
    SET @Days=DATEDIFF(day,DATEADD(month,@Months,@AgeBase),@Today);
 END;
 BEGIN TRANSACTION;
 SELECT @RegistrationNo=RegistrationNo FROM dbo.RouterPatientMap WITH (UPDLOCK,HOLDLOCK)
 WHERE WebPatientId=@web_patient_id;
 IF @RegistrationNo IS NULL
 BEGIN
    SELECT @RegistrationNo=ISNULL(MAX(Registration),0)+1 FROM dbo.Hospital WITH (TABLOCKX,HOLDLOCK);
    INSERT INTO dbo.Hospital
    (Registration,Title,First_Name,Last_Name,Phone_R,Sex,Date_of_birth,ageyr,agemon,ageday,
    father_name,Street,City,State,company,cPhone_R,registration_date,registration_time)
    VALUES
    (@RegistrationNo,@patient_title,@FirstName,@LastName,@mobile,
    CASE LOWER(@patient_gender) WHEN 'male' THEN 'M' WHEN 'female' THEN 'F' ELSE @patient_gender END,
    CONVERT(NVARCHAR(10),@BirthDate,105),CONVERT(NVARCHAR(10),@Years),
    CONVERT(NVARCHAR(10),@Months),CONVERT(NVARCHAR(10),@Days),
    @patient_father,@patient_address,@patient_city,@patient_state,'General','Online',GETDATE(),GETDATE());
    INSERT INTO dbo.RouterPatientMap(WebPatientId,RegistrationNo) VALUES(@web_patient_id,@RegistrationNo);
 END
 ELSE IF (SELECT COUNT(*) FROM dbo.Hospital WHERE Registration=@RegistrationNo)<>1
    RAISERROR('Mapped registration missing or ambiguous.',16,1);
 COMMIT TRANSACTION;
 SELECT @web_patient_id AS id,CONVERT(NVARCHAR(32),@RegistrationNo) AS registration,
        CONVERT(NVARCHAR(32),@RegistrationNo) AS clinic_patient_id;
END TRY
BEGIN CATCH
 IF XACT_STATE()<>0 ROLLBACK TRANSACTION;
 DECLARE @RegistrationError NVARCHAR(2048);
 SET @RegistrationError=ERROR_MESSAGE();
 RAISERROR('%s',16,1,@RegistrationError);
END CATCH;

GO
IF DB_NAME() <> 'Anuj_RouterTest' BEGIN RAISERROR('Use the restored Anuj_RouterTest database only.',16,1); RETURN; END;
DECLARE @web_booking_id NVARCHAR(64),@patient_id NVARCHAR(64),@doctor_id NVARCHAR(64),
@clinic_patient_id NVARCHAR(64),@clinic_doctor_id NVARCHAR(64),@visit_date NVARCHAR(10),@amount_paise INT,
@payment_id NVARCHAR(100),@payment_method NVARCHAR(32),@payment_recorded_date NVARCHAR(10);
SELECT @web_booking_id='router-rollback-b1-'+suffix,@patient_id='router-rollback-p1-'+suffix,
@doctor_id='rollback-doctor',@clinic_doctor_id=doctor,@visit_date=CONVERT(NVARCHAR(10),DATEADD(day,0,visit),23),
@payment_recorded_date=CONVERT(NVARCHAR(10),visit,23),@payment_id='rollback-pay1-'+suffix,@payment_method='upi',@amount_paise=40000 FROM #RouterTest;
SELECT @clinic_patient_id=CONVERT(NVARCHAR(64),RegistrationNo) FROM dbo.RouterPatientMap WHERE WebPatientId=@patient_id;
-- SQL Server 2008, atomic appointment + bill + durable web mapping.
-- Verify the clinic's financial-year setting before approving this batch.
SET NOCOUNT ON;
SET XACT_ABORT ON;
DECLARE @FinancialYear NVARCHAR(4);
SET @FinancialYear='2026'; -- clinic-requested billing year; review when it changes.
DECLARE @RegistrationNo INT, @DoctorLocalId INT, @AppointmentNo INT, @BillNo INT,
        @MappedRegistration INT, @ExistingRegistration INT, @ExistingDoctor NVARCHAR(64),
        @ExistingDate DATE, @ExistingPayment NVARCHAR(100), @ExistingBill INT,
        @DoctorName NVARCHAR(200), @PatientName NVARCHAR(200), @Age NVARCHAR(255),
        @Sex NVARCHAR(255), @Mobile NVARCHAR(255), @VisitDate DATE,
        @PaymentDate DATETIME, @Amount INT, @PaymentMode NVARCHAR(50), @RouterUser NVARCHAR(50);
SET @RouterUser='ONLINE SYSTEM';
BEGIN TRY
 IF @web_booking_id IS NULL OR LEN(@web_booking_id)=0 OR LEN(@web_booking_id)>64
    OR @patient_id IS NULL OR @doctor_id IS NULL OR @amount_paise<0
    OR @amount_paise%100<>0 RAISERROR('Invalid booking or fractional rupee amount.',16,1);
 SET @VisitDate=CONVERT(DATE,@visit_date,23);
 IF @clinic_doctor_id IS NULL OR @clinic_doctor_id LIKE '%[^0-9]%'
    RAISERROR('Missing numeric clinic doctor ID.',16,1);
 SET @DoctorLocalId=CONVERT(INT,@clinic_doctor_id);
 IF @clinic_patient_id IS NOT NULL
 BEGIN
   IF @clinic_patient_id LIKE '%[^0-9]%' RAISERROR('Invalid clinic patient ID.',16,1);
   SET @RegistrationNo=CONVERT(INT,@clinic_patient_id);
 END;
 BEGIN TRANSACTION;
 SELECT @MappedRegistration=RegistrationNo FROM dbo.RouterPatientMap WITH (UPDLOCK,HOLDLOCK)
 WHERE WebPatientId=@patient_id;
 IF @RegistrationNo IS NULL SET @RegistrationNo=@MappedRegistration;
 IF @RegistrationNo IS NULL OR (@MappedRegistration IS NOT NULL AND @MappedRegistration<>@RegistrationNo)
    RAISERROR('Missing or conflicting clinic patient mapping.',16,1);
 IF EXISTS(SELECT 1 FROM dbo.RouterPatientMap WHERE RegistrationNo=@RegistrationNo AND WebPatientId<>@patient_id)
    RAISERROR('Clinic registration mapped to another web patient.',16,1);
 IF (SELECT COUNT(*) FROM dbo.Hospital WHERE Registration=@RegistrationNo)<>1
    RAISERROR('Clinic patient missing or ambiguous.',16,1);
 IF (SELECT COUNT(*) FROM dbo.docmast WHERE id=@DoctorLocalId AND title='Doctor')<>1
    RAISERROR('Clinic doctor missing or ambiguous.',16,1);
 SELECT @DoctorName=LTRIM(RTRIM(ISNULL(fname,'')+' '+ISNULL(mname,'')+' '+ISNULL(lname,'')))
 FROM dbo.docmast WHERE id=@DoctorLocalId AND title='Doctor';
 -- Match the existing appointment/billing name exactly, including legacy spacing.
 SELECT @DoctorName=LTRIM(RTRIM(REPLACE(REPLACE(@DoctorName,'  ',' '),'  ',' ')));
 IF LEN(@DoctorName)=0 OR LEN(@DoctorName)>50 RAISERROR('Invalid clinic doctor name.',16,1);
 SELECT @PatientName=LTRIM(RTRIM(ISNULL(Title,'')+' '+ISNULL(First_Name,'')+' '+ISNULL(Last_Name,''))),
 @Age=LTRIM(RTRIM(ISNULL(ageyr,'')+' Y/'+ISNULL(agemon,'')+' M/'+ISNULL(ageday,'')+' D')),
 @Sex=Sex,@Mobile=Phone_R FROM dbo.Hospital WHERE Registration=@RegistrationNo;
 IF LEN(@PatientName)=0 OR LEN(@PatientName)>100 RAISERROR('Invalid appointment patient name.',16,1);
 SELECT @AppointmentNo=AppointmentNo,@ExistingRegistration=RegistrationNo,@ExistingDoctor=DoctorId,
 @ExistingDate=AppointmentDate,@ExistingPayment=PaymentId,@ExistingBill=BillNo
 FROM dbo.RouterBookingMap WITH (UPDLOCK,HOLDLOCK) WHERE WebBookingId=@web_booking_id;
 IF @AppointmentNo IS NOT NULL
 BEGIN
   IF @ExistingRegistration<>@RegistrationNo OR @ExistingDoctor<>@clinic_doctor_id OR @ExistingDate<>@VisitDate
      OR ISNULL(@ExistingPayment,'')<>ISNULL(@payment_id,'')
      OR (SELECT COUNT(*) FROM dbo.apnt WHERE refno=@RegistrationNo AND surgeon=@DoctorName AND doap>=@VisitDate AND doap<DATEADD(day,1,@VisitDate) AND aptno=@AppointmentNo AND atype='N')<>1
      RAISERROR('Existing booking conflict or missing local appointment.',16,1);
   IF @amount_paise>0 AND NOT EXISTS(SELECT 1 FROM dbo.opdbill b JOIN dbo.RouterBookingMap m ON b.BillNo=m.BillNo AND b.fyear=m.FinancialYear WHERE m.WebBookingId=@web_booking_id AND b.Amount_paid=@amount_paise/100 AND b.status='OK')
      RAISERROR('Existing paid bill does not match booking.',16,1);
 END
 ELSE
 BEGIN
   IF @amount_paise>0
   BEGIN
     IF @payment_id IS NULL OR LEN(@payment_id)=0 OR LEN(@payment_id)>100 OR @payment_id LIKE 'test[_]%'
        RAISERROR('Verified live payment details required.',16,1);
     SET @PaymentDate=GETDATE();
     SET @PaymentMode='Online';
     IF @FinancialYear IS NULL OR LEN(@FinancialYear)<>4 RAISERROR('Clinic financial year required.',16,1);
     IF EXISTS(SELECT 1 FROM dbo.RouterBookingMap WHERE PaymentId=@payment_id)
       RAISERROR('Payment already linked to another booking.',16,1);
     SET @Amount=@amount_paise/100;
   END
   ELSE
   BEGIN
     IF @payment_id IS NOT NULL RAISERROR('Unexpected payment for free follow-up.',16,1);
     -- Require a fully paid single-consultation bill within the approved five-day window.
     IF NOT EXISTS(SELECT 1 FROM dbo.opdbill b JOIN dbo.opdbilldetail d ON b.BillNo=d.BillNo AND b.fyear=d.fyear
       WHERE b.RegistrationNo=@RegistrationNo AND d.doctor=@DoctorName AND d.Discription='CONSULTATION NORMAL'
       AND b.status='OK' AND b.Balance=0 AND b.Amount_paid>=d.Amount AND d.Amount>0
       AND b.billdate>=DATEADD(day,-4,@VisitDate) AND b.billdate<DATEADD(day,1,@VisitDate)
       AND (SELECT COUNT(*) FROM dbo.opdbilldetail x WHERE x.BillNo=b.BillNo AND x.fyear=b.fyear)=1)
       RAISERROR('No matching paid clinic consultation for free follow-up.',16,1);
   END;
   SELECT @AppointmentNo=ISNULL(MAX(aptno),0)+1 FROM dbo.apnt WITH (TABLOCKX,HOLDLOCK)
   WHERE surgeon=@DoctorName AND doap>=@VisitDate AND doap<DATEADD(day,1,@VisitDate) AND atype='N';
   INSERT INTO dbo.apnt(refno,aptno,name,doap,time1,surgeon,age,sex,mobile,atype)
   VALUES(@RegistrationNo,@AppointmentNo,@PatientName,@VisitDate,GETDATE(),@DoctorName,@Age,@Sex,@Mobile,'N');
   IF @amount_paise>0
   BEGIN
     SELECT @BillNo=ISNULL(MAX(BillNo),0)+1 FROM dbo.opdbill WITH (TABLOCKX,HOLDLOCK);
     SELECT @BillNo=CASE WHEN ISNULL(MAX(BillNo),0)>=@BillNo THEN MAX(BillNo)+1 ELSE @BillNo END
     FROM dbo.opdbilldetail WITH (TABLOCKX,HOLDLOCK);
     INSERT INTO dbo.opdbill(BillNo,billdate,SerialNo,Estimate_Amount,discount,Advance,Total_Due,
        Amount_paid,Balance,RegistrationNo,status,uname,fyear,Mode)
     VALUES(@BillNo,@PaymentDate,1,@Amount,0,0,@Amount,@Amount,0,@RegistrationNo,'OK',@RouterUser,@FinancialYear,@PaymentMode);
     INSERT INTO dbo.opdbilldetail(BillNo,SerialNo,Discription,Amount,QTY,RATE,head,date1,uname,fyear,doctor)
     VALUES(@BillNo,1,'CONSULTATION NORMAL',@Amount,1,1,'OPD',@PaymentDate,@RouterUser,@FinancialYear,@DoctorName);
   END;
   INSERT INTO dbo.RouterBookingMap(WebBookingId,RegistrationNo,DoctorId,AppointmentDate,AppointmentNo,PaymentId,BillNo,FinancialYear)
   VALUES(@web_booking_id,@RegistrationNo,@clinic_doctor_id,@VisitDate,@AppointmentNo,@payment_id,@BillNo,
          CASE WHEN @BillNo IS NOT NULL THEN @FinancialYear ELSE NULL END);
 END;
 COMMIT TRANSACTION;
 SELECT @web_booking_id AS id,@web_booking_id AS clinic_id,@AppointmentNo AS token;
END TRY
BEGIN CATCH
 IF XACT_STATE()<>0 ROLLBACK TRANSACTION;
 DECLARE @AppointmentError NVARCHAR(2048);
 SET @AppointmentError=ERROR_MESSAGE();
 RAISERROR('%s',16,1,@AppointmentError);
END CATCH;

GO
IF DB_NAME() <> 'Anuj_RouterTest' BEGIN RAISERROR('Use the restored Anuj_RouterTest database only.',16,1); RETURN; END;
DECLARE @web_booking_id NVARCHAR(64),@patient_id NVARCHAR(64),@doctor_id NVARCHAR(64),
@clinic_patient_id NVARCHAR(64),@clinic_doctor_id NVARCHAR(64),@visit_date NVARCHAR(10),@amount_paise INT,
@payment_id NVARCHAR(100),@payment_method NVARCHAR(32),@payment_recorded_date NVARCHAR(10);
SELECT @web_booking_id='router-rollback-b1-'+suffix,@patient_id='router-rollback-p1-'+suffix,
@doctor_id='rollback-doctor',@clinic_doctor_id=doctor,@visit_date=CONVERT(NVARCHAR(10),DATEADD(day,0,visit),23),
@payment_recorded_date=CONVERT(NVARCHAR(10),visit,23),@payment_id='rollback-pay1-'+suffix,@payment_method='upi',@amount_paise=40000 FROM #RouterTest;
SELECT @clinic_patient_id=CONVERT(NVARCHAR(64),RegistrationNo) FROM dbo.RouterPatientMap WHERE WebPatientId=@patient_id;
-- SQL Server 2008, atomic appointment + bill + durable web mapping.
-- Verify the clinic's financial-year setting before approving this batch.
SET NOCOUNT ON;
SET XACT_ABORT ON;
DECLARE @FinancialYear NVARCHAR(4);
SET @FinancialYear='2026'; -- clinic-requested billing year; review when it changes.
DECLARE @RegistrationNo INT, @DoctorLocalId INT, @AppointmentNo INT, @BillNo INT,
        @MappedRegistration INT, @ExistingRegistration INT, @ExistingDoctor NVARCHAR(64),
        @ExistingDate DATE, @ExistingPayment NVARCHAR(100), @ExistingBill INT,
        @DoctorName NVARCHAR(200), @PatientName NVARCHAR(200), @Age NVARCHAR(255),
        @Sex NVARCHAR(255), @Mobile NVARCHAR(255), @VisitDate DATE,
        @PaymentDate DATETIME, @Amount INT, @PaymentMode NVARCHAR(50), @RouterUser NVARCHAR(50);
SET @RouterUser='ONLINE SYSTEM';
BEGIN TRY
 IF @web_booking_id IS NULL OR LEN(@web_booking_id)=0 OR LEN(@web_booking_id)>64
    OR @patient_id IS NULL OR @doctor_id IS NULL OR @amount_paise<0
    OR @amount_paise%100<>0 RAISERROR('Invalid booking or fractional rupee amount.',16,1);
 SET @VisitDate=CONVERT(DATE,@visit_date,23);
 IF @clinic_doctor_id IS NULL OR @clinic_doctor_id LIKE '%[^0-9]%'
    RAISERROR('Missing numeric clinic doctor ID.',16,1);
 SET @DoctorLocalId=CONVERT(INT,@clinic_doctor_id);
 IF @clinic_patient_id IS NOT NULL
 BEGIN
   IF @clinic_patient_id LIKE '%[^0-9]%' RAISERROR('Invalid clinic patient ID.',16,1);
   SET @RegistrationNo=CONVERT(INT,@clinic_patient_id);
 END;
 BEGIN TRANSACTION;
 SELECT @MappedRegistration=RegistrationNo FROM dbo.RouterPatientMap WITH (UPDLOCK,HOLDLOCK)
 WHERE WebPatientId=@patient_id;
 IF @RegistrationNo IS NULL SET @RegistrationNo=@MappedRegistration;
 IF @RegistrationNo IS NULL OR (@MappedRegistration IS NOT NULL AND @MappedRegistration<>@RegistrationNo)
    RAISERROR('Missing or conflicting clinic patient mapping.',16,1);
 IF EXISTS(SELECT 1 FROM dbo.RouterPatientMap WHERE RegistrationNo=@RegistrationNo AND WebPatientId<>@patient_id)
    RAISERROR('Clinic registration mapped to another web patient.',16,1);
 IF (SELECT COUNT(*) FROM dbo.Hospital WHERE Registration=@RegistrationNo)<>1
    RAISERROR('Clinic patient missing or ambiguous.',16,1);
 IF (SELECT COUNT(*) FROM dbo.docmast WHERE id=@DoctorLocalId AND title='Doctor')<>1
    RAISERROR('Clinic doctor missing or ambiguous.',16,1);
 SELECT @DoctorName=LTRIM(RTRIM(ISNULL(fname,'')+' '+ISNULL(mname,'')+' '+ISNULL(lname,'')))
 FROM dbo.docmast WHERE id=@DoctorLocalId AND title='Doctor';
 -- Match the existing appointment/billing name exactly, including legacy spacing.
 SELECT @DoctorName=LTRIM(RTRIM(REPLACE(REPLACE(@DoctorName,'  ',' '),'  ',' ')));
 IF LEN(@DoctorName)=0 OR LEN(@DoctorName)>50 RAISERROR('Invalid clinic doctor name.',16,1);
 SELECT @PatientName=LTRIM(RTRIM(ISNULL(Title,'')+' '+ISNULL(First_Name,'')+' '+ISNULL(Last_Name,''))),
 @Age=LTRIM(RTRIM(ISNULL(ageyr,'')+' Y/'+ISNULL(agemon,'')+' M/'+ISNULL(ageday,'')+' D')),
 @Sex=Sex,@Mobile=Phone_R FROM dbo.Hospital WHERE Registration=@RegistrationNo;
 IF LEN(@PatientName)=0 OR LEN(@PatientName)>100 RAISERROR('Invalid appointment patient name.',16,1);
 SELECT @AppointmentNo=AppointmentNo,@ExistingRegistration=RegistrationNo,@ExistingDoctor=DoctorId,
 @ExistingDate=AppointmentDate,@ExistingPayment=PaymentId,@ExistingBill=BillNo
 FROM dbo.RouterBookingMap WITH (UPDLOCK,HOLDLOCK) WHERE WebBookingId=@web_booking_id;
 IF @AppointmentNo IS NOT NULL
 BEGIN
   IF @ExistingRegistration<>@RegistrationNo OR @ExistingDoctor<>@clinic_doctor_id OR @ExistingDate<>@VisitDate
      OR ISNULL(@ExistingPayment,'')<>ISNULL(@payment_id,'')
      OR (SELECT COUNT(*) FROM dbo.apnt WHERE refno=@RegistrationNo AND surgeon=@DoctorName AND doap>=@VisitDate AND doap<DATEADD(day,1,@VisitDate) AND aptno=@AppointmentNo AND atype='N')<>1
      RAISERROR('Existing booking conflict or missing local appointment.',16,1);
   IF @amount_paise>0 AND NOT EXISTS(SELECT 1 FROM dbo.opdbill b JOIN dbo.RouterBookingMap m ON b.BillNo=m.BillNo AND b.fyear=m.FinancialYear WHERE m.WebBookingId=@web_booking_id AND b.Amount_paid=@amount_paise/100 AND b.status='OK')
      RAISERROR('Existing paid bill does not match booking.',16,1);
 END
 ELSE
 BEGIN
   IF @amount_paise>0
   BEGIN
     IF @payment_id IS NULL OR LEN(@payment_id)=0 OR LEN(@payment_id)>100 OR @payment_id LIKE 'test[_]%'
        RAISERROR('Verified live payment details required.',16,1);
     SET @PaymentDate=GETDATE();
     SET @PaymentMode='Online';
     IF @FinancialYear IS NULL OR LEN(@FinancialYear)<>4 RAISERROR('Clinic financial year required.',16,1);
     IF EXISTS(SELECT 1 FROM dbo.RouterBookingMap WHERE PaymentId=@payment_id)
       RAISERROR('Payment already linked to another booking.',16,1);
     SET @Amount=@amount_paise/100;
   END
   ELSE
   BEGIN
     IF @payment_id IS NOT NULL RAISERROR('Unexpected payment for free follow-up.',16,1);
     -- Require a fully paid single-consultation bill within the approved five-day window.
     IF NOT EXISTS(SELECT 1 FROM dbo.opdbill b JOIN dbo.opdbilldetail d ON b.BillNo=d.BillNo AND b.fyear=d.fyear
       WHERE b.RegistrationNo=@RegistrationNo AND d.doctor=@DoctorName AND d.Discription='CONSULTATION NORMAL'
       AND b.status='OK' AND b.Balance=0 AND b.Amount_paid>=d.Amount AND d.Amount>0
       AND b.billdate>=DATEADD(day,-4,@VisitDate) AND b.billdate<DATEADD(day,1,@VisitDate)
       AND (SELECT COUNT(*) FROM dbo.opdbilldetail x WHERE x.BillNo=b.BillNo AND x.fyear=b.fyear)=1)
       RAISERROR('No matching paid clinic consultation for free follow-up.',16,1);
   END;
   SELECT @AppointmentNo=ISNULL(MAX(aptno),0)+1 FROM dbo.apnt WITH (TABLOCKX,HOLDLOCK)
   WHERE surgeon=@DoctorName AND doap>=@VisitDate AND doap<DATEADD(day,1,@VisitDate) AND atype='N';
   INSERT INTO dbo.apnt(refno,aptno,name,doap,time1,surgeon,age,sex,mobile,atype)
   VALUES(@RegistrationNo,@AppointmentNo,@PatientName,@VisitDate,GETDATE(),@DoctorName,@Age,@Sex,@Mobile,'N');
   IF @amount_paise>0
   BEGIN
     SELECT @BillNo=ISNULL(MAX(BillNo),0)+1 FROM dbo.opdbill WITH (TABLOCKX,HOLDLOCK);
     SELECT @BillNo=CASE WHEN ISNULL(MAX(BillNo),0)>=@BillNo THEN MAX(BillNo)+1 ELSE @BillNo END
     FROM dbo.opdbilldetail WITH (TABLOCKX,HOLDLOCK);
     INSERT INTO dbo.opdbill(BillNo,billdate,SerialNo,Estimate_Amount,discount,Advance,Total_Due,
        Amount_paid,Balance,RegistrationNo,status,uname,fyear,Mode)
     VALUES(@BillNo,@PaymentDate,1,@Amount,0,0,@Amount,@Amount,0,@RegistrationNo,'OK',@RouterUser,@FinancialYear,@PaymentMode);
     INSERT INTO dbo.opdbilldetail(BillNo,SerialNo,Discription,Amount,QTY,RATE,head,date1,uname,fyear,doctor)
     VALUES(@BillNo,1,'CONSULTATION NORMAL',@Amount,1,1,'OPD',@PaymentDate,@RouterUser,@FinancialYear,@DoctorName);
   END;
   INSERT INTO dbo.RouterBookingMap(WebBookingId,RegistrationNo,DoctorId,AppointmentDate,AppointmentNo,PaymentId,BillNo,FinancialYear)
   VALUES(@web_booking_id,@RegistrationNo,@clinic_doctor_id,@VisitDate,@AppointmentNo,@payment_id,@BillNo,
          CASE WHEN @BillNo IS NOT NULL THEN @FinancialYear ELSE NULL END);
 END;
 COMMIT TRANSACTION;
 SELECT @web_booking_id AS id,@web_booking_id AS clinic_id,@AppointmentNo AS token;
END TRY
BEGIN CATCH
 IF XACT_STATE()<>0 ROLLBACK TRANSACTION;
 DECLARE @AppointmentError NVARCHAR(2048);
 SET @AppointmentError=ERROR_MESSAGE();
 RAISERROR('%s',16,1,@AppointmentError);
END CATCH;

GO
IF DB_NAME() <> 'Anuj_RouterTest' BEGIN RAISERROR('Use the restored Anuj_RouterTest database only.',16,1); RETURN; END;
DECLARE @web_booking_id NVARCHAR(64),@patient_id NVARCHAR(64),@doctor_id NVARCHAR(64),
@clinic_patient_id NVARCHAR(64),@clinic_doctor_id NVARCHAR(64),@visit_date NVARCHAR(10),@amount_paise INT,
@payment_id NVARCHAR(100),@payment_method NVARCHAR(32),@payment_recorded_date NVARCHAR(10);
SELECT @web_booking_id='router-rollback-b2-'+suffix,@patient_id='router-rollback-p2-'+suffix,
@doctor_id='rollback-doctor',@clinic_doctor_id=doctor,@visit_date=CONVERT(NVARCHAR(10),DATEADD(day,0,visit),23),
@payment_recorded_date=CONVERT(NVARCHAR(10),visit,23),@payment_id='rollback-pay2-'+suffix,@payment_method='upi',@amount_paise=40000 FROM #RouterTest;
SELECT @clinic_patient_id=CONVERT(NVARCHAR(64),RegistrationNo) FROM dbo.RouterPatientMap WHERE WebPatientId=@patient_id;
-- SQL Server 2008, atomic appointment + bill + durable web mapping.
-- Verify the clinic's financial-year setting before approving this batch.
SET NOCOUNT ON;
SET XACT_ABORT ON;
DECLARE @FinancialYear NVARCHAR(4);
SET @FinancialYear='2026'; -- clinic-requested billing year; review when it changes.
DECLARE @RegistrationNo INT, @DoctorLocalId INT, @AppointmentNo INT, @BillNo INT,
        @MappedRegistration INT, @ExistingRegistration INT, @ExistingDoctor NVARCHAR(64),
        @ExistingDate DATE, @ExistingPayment NVARCHAR(100), @ExistingBill INT,
        @DoctorName NVARCHAR(200), @PatientName NVARCHAR(200), @Age NVARCHAR(255),
        @Sex NVARCHAR(255), @Mobile NVARCHAR(255), @VisitDate DATE,
        @PaymentDate DATETIME, @Amount INT, @PaymentMode NVARCHAR(50), @RouterUser NVARCHAR(50);
SET @RouterUser='ONLINE SYSTEM';
BEGIN TRY
 IF @web_booking_id IS NULL OR LEN(@web_booking_id)=0 OR LEN(@web_booking_id)>64
    OR @patient_id IS NULL OR @doctor_id IS NULL OR @amount_paise<0
    OR @amount_paise%100<>0 RAISERROR('Invalid booking or fractional rupee amount.',16,1);
 SET @VisitDate=CONVERT(DATE,@visit_date,23);
 IF @clinic_doctor_id IS NULL OR @clinic_doctor_id LIKE '%[^0-9]%'
    RAISERROR('Missing numeric clinic doctor ID.',16,1);
 SET @DoctorLocalId=CONVERT(INT,@clinic_doctor_id);
 IF @clinic_patient_id IS NOT NULL
 BEGIN
   IF @clinic_patient_id LIKE '%[^0-9]%' RAISERROR('Invalid clinic patient ID.',16,1);
   SET @RegistrationNo=CONVERT(INT,@clinic_patient_id);
 END;
 BEGIN TRANSACTION;
 SELECT @MappedRegistration=RegistrationNo FROM dbo.RouterPatientMap WITH (UPDLOCK,HOLDLOCK)
 WHERE WebPatientId=@patient_id;
 IF @RegistrationNo IS NULL SET @RegistrationNo=@MappedRegistration;
 IF @RegistrationNo IS NULL OR (@MappedRegistration IS NOT NULL AND @MappedRegistration<>@RegistrationNo)
    RAISERROR('Missing or conflicting clinic patient mapping.',16,1);
 IF EXISTS(SELECT 1 FROM dbo.RouterPatientMap WHERE RegistrationNo=@RegistrationNo AND WebPatientId<>@patient_id)
    RAISERROR('Clinic registration mapped to another web patient.',16,1);
 IF (SELECT COUNT(*) FROM dbo.Hospital WHERE Registration=@RegistrationNo)<>1
    RAISERROR('Clinic patient missing or ambiguous.',16,1);
 IF (SELECT COUNT(*) FROM dbo.docmast WHERE id=@DoctorLocalId AND title='Doctor')<>1
    RAISERROR('Clinic doctor missing or ambiguous.',16,1);
 SELECT @DoctorName=LTRIM(RTRIM(ISNULL(fname,'')+' '+ISNULL(mname,'')+' '+ISNULL(lname,'')))
 FROM dbo.docmast WHERE id=@DoctorLocalId AND title='Doctor';
 -- Match the existing appointment/billing name exactly, including legacy spacing.
 SELECT @DoctorName=LTRIM(RTRIM(REPLACE(REPLACE(@DoctorName,'  ',' '),'  ',' ')));
 IF LEN(@DoctorName)=0 OR LEN(@DoctorName)>50 RAISERROR('Invalid clinic doctor name.',16,1);
 SELECT @PatientName=LTRIM(RTRIM(ISNULL(Title,'')+' '+ISNULL(First_Name,'')+' '+ISNULL(Last_Name,''))),
 @Age=LTRIM(RTRIM(ISNULL(ageyr,'')+' Y/'+ISNULL(agemon,'')+' M/'+ISNULL(ageday,'')+' D')),
 @Sex=Sex,@Mobile=Phone_R FROM dbo.Hospital WHERE Registration=@RegistrationNo;
 IF LEN(@PatientName)=0 OR LEN(@PatientName)>100 RAISERROR('Invalid appointment patient name.',16,1);
 SELECT @AppointmentNo=AppointmentNo,@ExistingRegistration=RegistrationNo,@ExistingDoctor=DoctorId,
 @ExistingDate=AppointmentDate,@ExistingPayment=PaymentId,@ExistingBill=BillNo
 FROM dbo.RouterBookingMap WITH (UPDLOCK,HOLDLOCK) WHERE WebBookingId=@web_booking_id;
 IF @AppointmentNo IS NOT NULL
 BEGIN
   IF @ExistingRegistration<>@RegistrationNo OR @ExistingDoctor<>@clinic_doctor_id OR @ExistingDate<>@VisitDate
      OR ISNULL(@ExistingPayment,'')<>ISNULL(@payment_id,'')
      OR (SELECT COUNT(*) FROM dbo.apnt WHERE refno=@RegistrationNo AND surgeon=@DoctorName AND doap>=@VisitDate AND doap<DATEADD(day,1,@VisitDate) AND aptno=@AppointmentNo AND atype='N')<>1
      RAISERROR('Existing booking conflict or missing local appointment.',16,1);
   IF @amount_paise>0 AND NOT EXISTS(SELECT 1 FROM dbo.opdbill b JOIN dbo.RouterBookingMap m ON b.BillNo=m.BillNo AND b.fyear=m.FinancialYear WHERE m.WebBookingId=@web_booking_id AND b.Amount_paid=@amount_paise/100 AND b.status='OK')
      RAISERROR('Existing paid bill does not match booking.',16,1);
 END
 ELSE
 BEGIN
   IF @amount_paise>0
   BEGIN
     IF @payment_id IS NULL OR LEN(@payment_id)=0 OR LEN(@payment_id)>100 OR @payment_id LIKE 'test[_]%'
        RAISERROR('Verified live payment details required.',16,1);
     SET @PaymentDate=GETDATE();
     SET @PaymentMode='Online';
     IF @FinancialYear IS NULL OR LEN(@FinancialYear)<>4 RAISERROR('Clinic financial year required.',16,1);
     IF EXISTS(SELECT 1 FROM dbo.RouterBookingMap WHERE PaymentId=@payment_id)
       RAISERROR('Payment already linked to another booking.',16,1);
     SET @Amount=@amount_paise/100;
   END
   ELSE
   BEGIN
     IF @payment_id IS NOT NULL RAISERROR('Unexpected payment for free follow-up.',16,1);
     -- Require a fully paid single-consultation bill within the approved five-day window.
     IF NOT EXISTS(SELECT 1 FROM dbo.opdbill b JOIN dbo.opdbilldetail d ON b.BillNo=d.BillNo AND b.fyear=d.fyear
       WHERE b.RegistrationNo=@RegistrationNo AND d.doctor=@DoctorName AND d.Discription='CONSULTATION NORMAL'
       AND b.status='OK' AND b.Balance=0 AND b.Amount_paid>=d.Amount AND d.Amount>0
       AND b.billdate>=DATEADD(day,-4,@VisitDate) AND b.billdate<DATEADD(day,1,@VisitDate)
       AND (SELECT COUNT(*) FROM dbo.opdbilldetail x WHERE x.BillNo=b.BillNo AND x.fyear=b.fyear)=1)
       RAISERROR('No matching paid clinic consultation for free follow-up.',16,1);
   END;
   SELECT @AppointmentNo=ISNULL(MAX(aptno),0)+1 FROM dbo.apnt WITH (TABLOCKX,HOLDLOCK)
   WHERE surgeon=@DoctorName AND doap>=@VisitDate AND doap<DATEADD(day,1,@VisitDate) AND atype='N';
   INSERT INTO dbo.apnt(refno,aptno,name,doap,time1,surgeon,age,sex,mobile,atype)
   VALUES(@RegistrationNo,@AppointmentNo,@PatientName,@VisitDate,GETDATE(),@DoctorName,@Age,@Sex,@Mobile,'N');
   IF @amount_paise>0
   BEGIN
     SELECT @BillNo=ISNULL(MAX(BillNo),0)+1 FROM dbo.opdbill WITH (TABLOCKX,HOLDLOCK);
     SELECT @BillNo=CASE WHEN ISNULL(MAX(BillNo),0)>=@BillNo THEN MAX(BillNo)+1 ELSE @BillNo END
     FROM dbo.opdbilldetail WITH (TABLOCKX,HOLDLOCK);
     INSERT INTO dbo.opdbill(BillNo,billdate,SerialNo,Estimate_Amount,discount,Advance,Total_Due,
        Amount_paid,Balance,RegistrationNo,status,uname,fyear,Mode)
     VALUES(@BillNo,@PaymentDate,1,@Amount,0,0,@Amount,@Amount,0,@RegistrationNo,'OK',@RouterUser,@FinancialYear,@PaymentMode);
     INSERT INTO dbo.opdbilldetail(BillNo,SerialNo,Discription,Amount,QTY,RATE,head,date1,uname,fyear,doctor)
     VALUES(@BillNo,1,'CONSULTATION NORMAL',@Amount,1,1,'OPD',@PaymentDate,@RouterUser,@FinancialYear,@DoctorName);
   END;
   INSERT INTO dbo.RouterBookingMap(WebBookingId,RegistrationNo,DoctorId,AppointmentDate,AppointmentNo,PaymentId,BillNo,FinancialYear)
   VALUES(@web_booking_id,@RegistrationNo,@clinic_doctor_id,@VisitDate,@AppointmentNo,@payment_id,@BillNo,
          CASE WHEN @BillNo IS NOT NULL THEN @FinancialYear ELSE NULL END);
 END;
 COMMIT TRANSACTION;
 SELECT @web_booking_id AS id,@web_booking_id AS clinic_id,@AppointmentNo AS token;
END TRY
BEGIN CATCH
 IF XACT_STATE()<>0 ROLLBACK TRANSACTION;
 DECLARE @AppointmentError NVARCHAR(2048);
 SET @AppointmentError=ERROR_MESSAGE();
 RAISERROR('%s',16,1,@AppointmentError);
END CATCH;

GO
IF DB_NAME() <> 'Anuj_RouterTest' BEGIN RAISERROR('Use the restored Anuj_RouterTest database only.',16,1); RETURN; END;
DECLARE @web_booking_id NVARCHAR(64),@patient_id NVARCHAR(64),@doctor_id NVARCHAR(64),
@clinic_patient_id NVARCHAR(64),@clinic_doctor_id NVARCHAR(64),@visit_date NVARCHAR(10),@amount_paise INT,
@payment_id NVARCHAR(100),@payment_method NVARCHAR(32),@payment_recorded_date NVARCHAR(10);
SELECT @web_booking_id='router-rollback-b3-'+suffix,@patient_id='router-rollback-p1-'+suffix,
@doctor_id='rollback-doctor',@clinic_doctor_id=doctor,@visit_date=CONVERT(NVARCHAR(10),DATEADD(day,1,visit),23),
@payment_recorded_date=CONVERT(NVARCHAR(10),visit,23),@payment_id=NULL,@payment_method='upi',@amount_paise=0 FROM #RouterTest;
SELECT @clinic_patient_id=CONVERT(NVARCHAR(64),RegistrationNo) FROM dbo.RouterPatientMap WHERE WebPatientId=@patient_id;
-- SQL Server 2008, atomic appointment + bill + durable web mapping.
-- Verify the clinic's financial-year setting before approving this batch.
SET NOCOUNT ON;
SET XACT_ABORT ON;
DECLARE @FinancialYear NVARCHAR(4);
SET @FinancialYear='2026'; -- clinic-requested billing year; review when it changes.
DECLARE @RegistrationNo INT, @DoctorLocalId INT, @AppointmentNo INT, @BillNo INT,
        @MappedRegistration INT, @ExistingRegistration INT, @ExistingDoctor NVARCHAR(64),
        @ExistingDate DATE, @ExistingPayment NVARCHAR(100), @ExistingBill INT,
        @DoctorName NVARCHAR(200), @PatientName NVARCHAR(200), @Age NVARCHAR(255),
        @Sex NVARCHAR(255), @Mobile NVARCHAR(255), @VisitDate DATE,
        @PaymentDate DATETIME, @Amount INT, @PaymentMode NVARCHAR(50), @RouterUser NVARCHAR(50);
SET @RouterUser='ONLINE SYSTEM';
BEGIN TRY
 IF @web_booking_id IS NULL OR LEN(@web_booking_id)=0 OR LEN(@web_booking_id)>64
    OR @patient_id IS NULL OR @doctor_id IS NULL OR @amount_paise<0
    OR @amount_paise%100<>0 RAISERROR('Invalid booking or fractional rupee amount.',16,1);
 SET @VisitDate=CONVERT(DATE,@visit_date,23);
 IF @clinic_doctor_id IS NULL OR @clinic_doctor_id LIKE '%[^0-9]%'
    RAISERROR('Missing numeric clinic doctor ID.',16,1);
 SET @DoctorLocalId=CONVERT(INT,@clinic_doctor_id);
 IF @clinic_patient_id IS NOT NULL
 BEGIN
   IF @clinic_patient_id LIKE '%[^0-9]%' RAISERROR('Invalid clinic patient ID.',16,1);
   SET @RegistrationNo=CONVERT(INT,@clinic_patient_id);
 END;
 BEGIN TRANSACTION;
 SELECT @MappedRegistration=RegistrationNo FROM dbo.RouterPatientMap WITH (UPDLOCK,HOLDLOCK)
 WHERE WebPatientId=@patient_id;
 IF @RegistrationNo IS NULL SET @RegistrationNo=@MappedRegistration;
 IF @RegistrationNo IS NULL OR (@MappedRegistration IS NOT NULL AND @MappedRegistration<>@RegistrationNo)
    RAISERROR('Missing or conflicting clinic patient mapping.',16,1);
 IF EXISTS(SELECT 1 FROM dbo.RouterPatientMap WHERE RegistrationNo=@RegistrationNo AND WebPatientId<>@patient_id)
    RAISERROR('Clinic registration mapped to another web patient.',16,1);
 IF (SELECT COUNT(*) FROM dbo.Hospital WHERE Registration=@RegistrationNo)<>1
    RAISERROR('Clinic patient missing or ambiguous.',16,1);
 IF (SELECT COUNT(*) FROM dbo.docmast WHERE id=@DoctorLocalId AND title='Doctor')<>1
    RAISERROR('Clinic doctor missing or ambiguous.',16,1);
 SELECT @DoctorName=LTRIM(RTRIM(ISNULL(fname,'')+' '+ISNULL(mname,'')+' '+ISNULL(lname,'')))
 FROM dbo.docmast WHERE id=@DoctorLocalId AND title='Doctor';
 -- Match the existing appointment/billing name exactly, including legacy spacing.
 SELECT @DoctorName=LTRIM(RTRIM(REPLACE(REPLACE(@DoctorName,'  ',' '),'  ',' ')));
 IF LEN(@DoctorName)=0 OR LEN(@DoctorName)>50 RAISERROR('Invalid clinic doctor name.',16,1);
 SELECT @PatientName=LTRIM(RTRIM(ISNULL(Title,'')+' '+ISNULL(First_Name,'')+' '+ISNULL(Last_Name,''))),
 @Age=LTRIM(RTRIM(ISNULL(ageyr,'')+' Y/'+ISNULL(agemon,'')+' M/'+ISNULL(ageday,'')+' D')),
 @Sex=Sex,@Mobile=Phone_R FROM dbo.Hospital WHERE Registration=@RegistrationNo;
 IF LEN(@PatientName)=0 OR LEN(@PatientName)>100 RAISERROR('Invalid appointment patient name.',16,1);
 SELECT @AppointmentNo=AppointmentNo,@ExistingRegistration=RegistrationNo,@ExistingDoctor=DoctorId,
 @ExistingDate=AppointmentDate,@ExistingPayment=PaymentId,@ExistingBill=BillNo
 FROM dbo.RouterBookingMap WITH (UPDLOCK,HOLDLOCK) WHERE WebBookingId=@web_booking_id;
 IF @AppointmentNo IS NOT NULL
 BEGIN
   IF @ExistingRegistration<>@RegistrationNo OR @ExistingDoctor<>@clinic_doctor_id OR @ExistingDate<>@VisitDate
      OR ISNULL(@ExistingPayment,'')<>ISNULL(@payment_id,'')
      OR (SELECT COUNT(*) FROM dbo.apnt WHERE refno=@RegistrationNo AND surgeon=@DoctorName AND doap>=@VisitDate AND doap<DATEADD(day,1,@VisitDate) AND aptno=@AppointmentNo AND atype='N')<>1
      RAISERROR('Existing booking conflict or missing local appointment.',16,1);
   IF @amount_paise>0 AND NOT EXISTS(SELECT 1 FROM dbo.opdbill b JOIN dbo.RouterBookingMap m ON b.BillNo=m.BillNo AND b.fyear=m.FinancialYear WHERE m.WebBookingId=@web_booking_id AND b.Amount_paid=@amount_paise/100 AND b.status='OK')
      RAISERROR('Existing paid bill does not match booking.',16,1);
 END
 ELSE
 BEGIN
   IF @amount_paise>0
   BEGIN
     IF @payment_id IS NULL OR LEN(@payment_id)=0 OR LEN(@payment_id)>100 OR @payment_id LIKE 'test[_]%'
        RAISERROR('Verified live payment details required.',16,1);
     SET @PaymentDate=GETDATE();
     SET @PaymentMode='Online';
     IF @FinancialYear IS NULL OR LEN(@FinancialYear)<>4 RAISERROR('Clinic financial year required.',16,1);
     IF EXISTS(SELECT 1 FROM dbo.RouterBookingMap WHERE PaymentId=@payment_id)
       RAISERROR('Payment already linked to another booking.',16,1);
     SET @Amount=@amount_paise/100;
   END
   ELSE
   BEGIN
     IF @payment_id IS NOT NULL RAISERROR('Unexpected payment for free follow-up.',16,1);
     -- Require a fully paid single-consultation bill within the approved five-day window.
     IF NOT EXISTS(SELECT 1 FROM dbo.opdbill b JOIN dbo.opdbilldetail d ON b.BillNo=d.BillNo AND b.fyear=d.fyear
       WHERE b.RegistrationNo=@RegistrationNo AND d.doctor=@DoctorName AND d.Discription='CONSULTATION NORMAL'
       AND b.status='OK' AND b.Balance=0 AND b.Amount_paid>=d.Amount AND d.Amount>0
       AND b.billdate>=DATEADD(day,-4,@VisitDate) AND b.billdate<DATEADD(day,1,@VisitDate)
       AND (SELECT COUNT(*) FROM dbo.opdbilldetail x WHERE x.BillNo=b.BillNo AND x.fyear=b.fyear)=1)
       RAISERROR('No matching paid clinic consultation for free follow-up.',16,1);
   END;
   SELECT @AppointmentNo=ISNULL(MAX(aptno),0)+1 FROM dbo.apnt WITH (TABLOCKX,HOLDLOCK)
   WHERE surgeon=@DoctorName AND doap>=@VisitDate AND doap<DATEADD(day,1,@VisitDate) AND atype='N';
   INSERT INTO dbo.apnt(refno,aptno,name,doap,time1,surgeon,age,sex,mobile,atype)
   VALUES(@RegistrationNo,@AppointmentNo,@PatientName,@VisitDate,GETDATE(),@DoctorName,@Age,@Sex,@Mobile,'N');
   IF @amount_paise>0
   BEGIN
     SELECT @BillNo=ISNULL(MAX(BillNo),0)+1 FROM dbo.opdbill WITH (TABLOCKX,HOLDLOCK);
     SELECT @BillNo=CASE WHEN ISNULL(MAX(BillNo),0)>=@BillNo THEN MAX(BillNo)+1 ELSE @BillNo END
     FROM dbo.opdbilldetail WITH (TABLOCKX,HOLDLOCK);
     INSERT INTO dbo.opdbill(BillNo,billdate,SerialNo,Estimate_Amount,discount,Advance,Total_Due,
        Amount_paid,Balance,RegistrationNo,status,uname,fyear,Mode)
     VALUES(@BillNo,@PaymentDate,1,@Amount,0,0,@Amount,@Amount,0,@RegistrationNo,'OK',@RouterUser,@FinancialYear,@PaymentMode);
     INSERT INTO dbo.opdbilldetail(BillNo,SerialNo,Discription,Amount,QTY,RATE,head,date1,uname,fyear,doctor)
     VALUES(@BillNo,1,'CONSULTATION NORMAL',@Amount,1,1,'OPD',@PaymentDate,@RouterUser,@FinancialYear,@DoctorName);
   END;
   INSERT INTO dbo.RouterBookingMap(WebBookingId,RegistrationNo,DoctorId,AppointmentDate,AppointmentNo,PaymentId,BillNo,FinancialYear)
   VALUES(@web_booking_id,@RegistrationNo,@clinic_doctor_id,@VisitDate,@AppointmentNo,@payment_id,@BillNo,
          CASE WHEN @BillNo IS NOT NULL THEN @FinancialYear ELSE NULL END);
 END;
 COMMIT TRANSACTION;
 SELECT @web_booking_id AS id,@web_booking_id AS clinic_id,@AppointmentNo AS token;
END TRY
BEGIN CATCH
 IF XACT_STATE()<>0 ROLLBACK TRANSACTION;
 DECLARE @AppointmentError NVARCHAR(2048);
 SET @AppointmentError=ERROR_MESSAGE();
 RAISERROR('%s',16,1,@AppointmentError);
END CATCH;

GO
IF DB_NAME() <> 'Anuj_RouterTest' BEGIN RAISERROR('Use the restored Anuj_RouterTest database only.',16,1); RETURN; END;
DECLARE @Suffix NVARCHAR(36),@Token1 INT,@Token2 INT;
SELECT @Suffix=suffix FROM #RouterTest;
SELECT @Token1=AppointmentNo FROM dbo.RouterBookingMap WHERE WebBookingId='router-rollback-b1-'+@Suffix;
SELECT @Token2=AppointmentNo FROM dbo.RouterBookingMap WHERE WebBookingId='router-rollback-b2-'+@Suffix;
IF @Token1 IS NULL OR @Token2 IS NULL OR @Token2<>@Token1+1
 OR (SELECT COUNT(*) FROM dbo.RouterPatientMap WHERE WebPatientId IN ('router-rollback-p1-'+@Suffix,'router-rollback-p2-'+@Suffix))<>2
 OR (SELECT COUNT(*) FROM dbo.RouterBookingMap WHERE WebBookingId LIKE 'router-rollback-b%-'+@Suffix)<>3
 OR (SELECT COUNT(*) FROM dbo.RouterBookingMap m JOIN dbo.opdbill b ON m.BillNo=b.BillNo AND m.FinancialYear=b.fyear WHERE m.WebBookingId LIKE 'router-rollback-b%-'+@Suffix AND b.Amount_paid=400 AND b.Mode='Online' AND b.uname='ONLINE SYSTEM' AND b.fyear='2026' AND b.status='OK')<>2
 OR (SELECT COUNT(*) FROM dbo.RouterBookingMap m JOIN dbo.opdbilldetail d ON m.BillNo=d.BillNo AND m.FinancialYear=d.fyear WHERE m.WebBookingId LIKE 'router-rollback-b%-'+@Suffix AND d.Amount=400 AND d.Discription='CONSULTATION NORMAL')<>2
BEGIN
 IF XACT_STATE()<>0 ROLLBACK TRANSACTION;
 RAISERROR('Rollback test failed.',16,1); RETURN;
END;
ROLLBACK TRANSACTION;
SELECT 'PASS: registration, retry, sequential booking, paid bills and free follow-up; all rolled back' AS Result;
GO
