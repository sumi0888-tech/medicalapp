-- Existing installations only. Back up first. Do not infer clinic IDs from web IDs.
ALTER TABLE patients ADD COLUMN clinic_patient_id VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL UNIQUE;
ALTER TABLE doctors ADD COLUMN clinic_doctor_id VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL UNIQUE;
