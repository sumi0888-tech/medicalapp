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
