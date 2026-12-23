-- Apply after 006 (also supports installations with 007 and/or 008).
-- Back up DB, stop router and pause website writes. DDL auto-commits.
SET @schema_name = DATABASE();

SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='patients' AND COLUMN_NAME='qr_key'),
 'SELECT 1', 'ALTER TABLE patients ADD COLUMN qr_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='patients' AND COLUMN_NAME='clinic_history_synced_at'),
 'SELECT 1', 'ALTER TABLE patients ADD COLUMN clinic_history_synced_at TIMESTAMP NULL');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

CREATE TABLE IF NOT EXISTS patient_qr_sessions (
 session_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 patient_internal_id BIGINT UNSIGNED NOT NULL,
 qr_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_qr_session_patient (patient_internal_id),
 FOREIGN KEY (patient_internal_id) REFERENCES patients(internal_id) ON DELETE CASCADE
);

SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.COLUMNS WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='appointments' AND COLUMN_NAME='appointment_source'),
 'SELECT 1', 'ALTER TABLE appointments ADD COLUMN appointment_source VARCHAR(10) NOT NULL DEFAULT ''ONLINE''');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;

-- Clinic history does not claim an active online booking slot or a known amount.
ALTER TABLE appointments
 MODIFY COLUMN amount_paise INT UNSIGNED NULL,
 MODIFY COLUMN active_slot TINYINT GENERATED ALWAYS AS
 (CASE WHEN appointment_source='CLINIC' OR status IN ('CANCELLED','COMPLETED') THEN NULL ELSE 1 END) STORED;

-- Only previously unmapped history rows are imported. Mapped rows already
-- refer to the original online booking; preserve its identity and payment.
-- If 007 was never installed, this is a no-op. Retain the old table as a
-- backup only, until the DBA verifies the migrated history; it is not used.
SET @sql = IF(EXISTS(SELECT 1 FROM information_schema.TABLES WHERE TABLE_SCHEMA=@schema_name AND TABLE_NAME='clinic_appointments'),
 'INSERT INTO appointments(id,patient_id,doctor_id,visit_date,amount_paise,status,payment_status,clinic_id,token,patient_internal_id,doctor_internal_id,clinic_patient_id,clinic_doctor_id,clinic_appointment_id,clinic_provider,appointment_source)
 SELECT CONCAT(''clinic-'',LEFT(SHA2(CONCAT(h.clinic_provider,'':'',h.clinic_appointment_id),256),57)),p.id,d.id,h.visit_date,NULL,''CLINIC_RECORDED'',''UNKNOWN'',h.clinic_appointment_id,h.token,p.internal_id,d.internal_id,p.clinic_patient_id,d.clinic_doctor_id,h.clinic_appointment_id,h.clinic_provider,''CLINIC''
 FROM clinic_appointments h JOIN patients p ON p.internal_id=h.patient_internal_id JOIN doctors d ON d.internal_id=h.doctor_internal_id
 LEFT JOIN appointments a ON a.clinic_provider=h.clinic_provider AND a.clinic_appointment_id=h.clinic_appointment_id
 WHERE h.appointment_internal_id IS NULL AND a.id IS NULL',
 'SELECT 1');
PREPARE stmt FROM @sql; EXECUTE stmt; DEALLOCATE PREPARE stmt;
