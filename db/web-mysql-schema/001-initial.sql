CREATE TABLE patients(id VARCHAR(64) PRIMARY KEY, registration VARCHAR(64) UNIQUE, clinic_patient_id VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL UNIQUE, mobile VARCHAR(20) NOT NULL, name VARCHAR(150) NOT NULL, details JSON NOT NULL, updated_at TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6));
CREATE TABLE doctors(id VARCHAR(64) PRIMARY KEY,clinic_doctor_id VARCHAR(64) CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NULL UNIQUE,name VARCHAR(150) NOT NULL,fee_paise INT UNSIGNED NOT NULL,active BOOLEAN DEFAULT TRUE,details JSON NOT NULL);
CREATE TABLE appointments(id VARCHAR(64) PRIMARY KEY,patient_id VARCHAR(64) NOT NULL,doctor_id VARCHAR(64) NOT NULL,visit_date DATE NOT NULL,amount_paise INT UNSIGNED NOT NULL, status VARCHAR(40) NOT NULL,payment_status VARCHAR(40) NOT NULL,clinic_id VARCHAR(64),token INT UNSIGNED,followup_of VARCHAR(64),payment_id VARCHAR(100) UNIQUE,created_at TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6),active_slot TINYINT GENERATED ALWAYS AS (CASE WHEN status IN ('CANCELLED','COMPLETED') THEN NULL ELSE 1 END) STORED, UNIQUE(patient_id,doctor_id,visit_date,active_slot),FOREIGN KEY(patient_id) REFERENCES patients(id),FOREIGN KEY(doctor_id) REFERENCES doctors(id));
CREATE TABLE payment_orders(id VARCHAR(100) PRIMARY KEY,appointment_id VARCHAR(64) NOT NULL,amount_paise INT UNSIGNED NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,FOREIGN KEY(appointment_id) REFERENCES appointments(id));
CREATE TABLE outbox(id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,event_id VARCHAR(64) UNIQUE NOT NULL,kind VARCHAR(40) NOT NULL,payload JSON NOT NULL,acked_at TIMESTAMP NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE inbox(event_id VARCHAR(64) PRIMARY KEY,kind VARCHAR(40) NOT NULL,created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE running_tokens(doctor_id VARCHAR(64) NOT NULL,visit_date DATE NOT NULL,token INT UNSIGNED NOT NULL,updated_at TIMESTAMP(6) DEFAULT CURRENT_TIMESTAMP(6) ON UPDATE CURRENT_TIMESTAMP(6),PRIMARY KEY(doctor_id,visit_date));
CREATE TABLE router_health(device_id VARCHAR(64) PRIMARY KEY,last_seen TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP);
CREATE TABLE admins(username VARCHAR(64) PRIMARY KEY,password_hash VARCHAR(255) NOT NULL,role VARCHAR(40) NOT NULL DEFAULT 'admin',totp_secret VARCHAR(128),last_totp_step BIGINT DEFAULT -1);
CREATE TABLE otp_challenges(id VARCHAR(64) PRIMARY KEY,mobile VARCHAR(20) NOT NULL,code_hash VARCHAR(255) NOT NULL,expires_at DATETIME NOT NULL,attempts INT DEFAULT 0,used BOOLEAN DEFAULT FALSE);
CREATE TABLE auth_limits(bucket CHAR(64) PRIMARY KEY,attempts INT NOT NULL,window_start TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE audit_log(id BIGINT AUTO_INCREMENT PRIMARY KEY,actor VARCHAR(100),action VARCHAR(100),object_id VARCHAR(100),created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP);
CREATE TABLE IF NOT EXISTS portal_settings(setting_key VARCHAR(80) PRIMARY KEY,value JSON NOT NULL,updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP);


-- Numeric internal keys and explicit clinic identity (005).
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
-- Historical provider is unknown. Do not guess its clinic patient or doctor identifiers.
ALTER TABLE payment_orders ADD COLUMN appointment_internal_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_payment_appointment_internal FOREIGN KEY (appointment_internal_id) REFERENCES appointments(internal_id);
ALTER TABLE running_tokens ADD COLUMN doctor_internal_id BIGINT UNSIGNED NULL,
 ADD CONSTRAINT fk_token_doctor_internal FOREIGN KEY (doctor_internal_id) REFERENCES doctors(internal_id);
