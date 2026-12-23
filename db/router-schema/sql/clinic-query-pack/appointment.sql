-- ROUTER_REPLACES_SHA256: 0da1ce21cf09d413f2170b99b27d7929b7f2889b1480bf631f8eb588b272359a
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
