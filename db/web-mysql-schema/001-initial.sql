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


-- Payment details (006).
-- Apply once after 005. Back up and pause web/router writes first.
ALTER TABLE appointments
 ADD COLUMN payment_mode VARCHAR(50) NULL,
 ADD COLUMN online_payment_mode VARCHAR(32) NULL;
CREATE TABLE payment_transactions (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 appointment_internal_id BIGINT UNSIGNED NOT NULL,
 razorpay_order_id VARCHAR(100) NOT NULL,
 razorpay_payment_id VARCHAR(100) NOT NULL UNIQUE,
 payment_mode VARCHAR(50) NOT NULL DEFAULT 'Online',
 online_payment_mode VARCHAR(32) NULL,
 amount_paise BIGINT UNSIGNED NOT NULL,
 currency CHAR(3) NOT NULL,
 gateway_fee_paise BIGINT UNSIGNED NULL,
 tax_paise BIGINT UNSIGNED NULL,
 bank_reference VARCHAR(100) NULL,
 payment_status VARCHAR(32) NOT NULL,
 failure_code VARCHAR(100) NULL,
 refund_amount_paise BIGINT UNSIGNED NULL,
 payment_at DATETIME NULL COMMENT 'UTC gateway creation time',
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 FOREIGN KEY (appointment_internal_id) REFERENCES appointments(internal_id),
 FOREIGN KEY (razorpay_order_id) REFERENCES payment_orders(id)
);
CREATE TABLE clinic_payment_records (
 id BIGINT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
 clinic_provider VARCHAR(16) NOT NULL,
 financial_year VARCHAR(4) NOT NULL,
 clinic_bill_no BIGINT UNSIGNED NOT NULL,
 clinic_patient_id VARCHAR(64) NULL,
 appointment_internal_id BIGINT UNSIGNED NULL,
 amount_paid_paise BIGINT NULL,
 payment_mode VARCHAR(50) NULL,
 online_payment_mode VARCHAR(32) NULL,
 bill_status VARCHAR(50) NULL,
 billed_at DATETIME NULL COMMENT 'Clinic local timestamp',
 updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
 UNIQUE KEY ux_clinic_bill (clinic_provider,financial_year,clinic_bill_no),
 FOREIGN KEY (appointment_internal_id) REFERENCES appointments(internal_id)
);
-- Only known web order/payment pairs are classified as Online.
UPDATE appointments a SET a.payment_mode='Online'
 WHERE a.payment_id IS NOT NULL AND EXISTS (SELECT 1 FROM payment_orders o WHERE o.appointment_id=a.id);
-- Do not infer method, gateway charges, currency, capture timestamp, or refund
-- state for historical transactions. Existing order/payment references are retained.


-- Clinic appointment history and QR references (007).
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


-- Persistent QR login (008).
-- Apply once after 007. Full patient QR browser authentication sessions.
CREATE TABLE patient_qr_sessions (
 session_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 patient_internal_id BIGINT UNSIGNED NOT NULL,
 qr_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_qr_session_patient (patient_internal_id),
 FOREIGN KEY (patient_internal_id) REFERENCES patients(internal_id) ON DELETE CASCADE
);
