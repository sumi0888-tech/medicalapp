-- Apply once after 006; no existing booking identities are changed.
CREATE TABLE clinic_appointments (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 clinic_provider VARCHAR(16) NOT NULL,
 clinic_appointment_id VARCHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 patient_internal_id BIGINT UNSIGNED NOT NULL,
 doctor_internal_id BIGINT UNSIGNED NOT NULL,
 visit_date DATE NOT NULL,
 token INT UNSIGNED NOT NULL,
 appointment_internal_id BIGINT UNSIGNED NULL,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY ux_clinic_history (clinic_provider,clinic_appointment_id),
 KEY ix_history_patient (patient_internal_id,visit_date),
 FOREIGN KEY (patient_internal_id) REFERENCES patients(internal_id),
 FOREIGN KEY (doctor_internal_id) REFERENCES doctors(internal_id),
 FOREIGN KEY (appointment_internal_id) REFERENCES appointments(internal_id)
);
ALTER TABLE patients
 ADD COLUMN qr_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NULL UNIQUE,
 ADD COLUMN clinic_history_synced_at TIMESTAMP NULL;
-- qr_key stores only the SHA-256 digest of the random QR login credential.
