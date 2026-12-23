-- 005: numeric join keys and explicit clinic appointment identity.
-- Backup first; stop router + pause web writes. Apply once after 004.
-- MySQL DDL commits implicitly. Restore the backup if any step fails.
ALTER TABLE patients ADD COLUMN internal_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE;
ALTER TABLE doctors ADD COLUMN internal_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE;
ALTER TABLE appointments
 ADD COLUMN internal_id BIGINT UNSIGNED NOT NULL AUTO_INCREMENT UNIQUE,
 ADD COLUMN patient_internal_id BIGINT UNSIGNED NULL,
 ADD COLUMN doctor_internal_id BIGINT UNSIGNED NULL,
 ADD COLUMN clinic_patient_id VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
 ADD COLUMN clinic_doctor_id VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
 ADD COLUMN clinic_appointment_id VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL,
 ADD COLUMN clinic_provider VARCHAR(16) CHARACTER SET ascii COLLATE ascii_bin NULL,
 ADD UNIQUE KEY ux_clinic_appointment (clinic_provider,clinic_appointment_id),
 ADD CONSTRAINT fk_appointment_patient_internal FOREIGN KEY (patient_internal_id) REFERENCES patients(internal_id),
 ADD CONSTRAINT fk_appointment_doctor_internal FOREIGN KEY (doctor_internal_id) REFERENCES doctors(internal_id);
UPDATE appointments a JOIN patients p ON p.id=a.patient_id JOIN doctors d ON d.id=a.doctor_id
 SET a.patient_internal_id=p.internal_id,a.doctor_internal_id=d.internal_id,
 a.clinic_appointment_id=a.clinic_id;
-- Historical provider is unknown. Do not guess its clinic patient or doctor identifiers.
ALTER TABLE payment_orders ADD COLUMN appointment_internal_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_payment_appointment_internal FOREIGN KEY (appointment_internal_id) REFERENCES appointments(internal_id);
UPDATE payment_orders o JOIN appointments a ON a.id=o.appointment_id SET o.appointment_internal_id=a.internal_id;
ALTER TABLE running_tokens ADD COLUMN doctor_internal_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_token_doctor_internal FOREIGN KEY (doctor_internal_id) REFERENCES doctors(internal_id);
UPDATE running_tokens t JOIN doctors d ON d.id=t.doctor_id SET t.doctor_internal_id=d.internal_id;
