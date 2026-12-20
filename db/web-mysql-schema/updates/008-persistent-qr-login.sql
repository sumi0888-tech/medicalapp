-- Apply once after 007. Full patient QR browser authentication sessions.
CREATE TABLE patient_qr_sessions (
 session_digest CHAR(64) CHARACTER SET ascii COLLATE ascii_bin PRIMARY KEY,
 patient_internal_id BIGINT UNSIGNED NOT NULL,
 qr_key CHAR(64) CHARACTER SET ascii COLLATE ascii_bin NOT NULL,
 created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
 KEY ix_qr_session_patient (patient_internal_id),
 FOREIGN KEY (patient_internal_id) REFERENCES patients(internal_id) ON DELETE CASCADE
);
