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
