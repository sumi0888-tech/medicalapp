-- Synthetic pre-005 test data; never run against production.
INSERT INTO patients(id,registration,clinic_patient_id,mobile,name,details) VALUES ('legacy-p','123','123','9000000000','Test Patient','{}');
INSERT INTO doctors(id,clinic_doctor_id,name,fee_paise,details) VALUES ('legacy-d','900','Test Doctor',50000,'{}');
INSERT INTO appointments(id,patient_id,doctor_id,visit_date,amount_paise,status,payment_status,clinic_id,token,payment_id) VALUES ('BOOK0001','legacy-p','legacy-d','2026-12-20',50000,'CONFIRMED','PAID','7',1,'test-payment');
INSERT INTO payment_orders(id,appointment_id,amount_paise) VALUES ('test-order','BOOK0001',50000);
INSERT INTO running_tokens(doctor_id,visit_date,token) VALUES ('legacy-d','2026-12-20',1);
INSERT INTO doctors(id,clinic_doctor_id,name,fee_paise,details) VALUES
 ('deepak',NULL,'Example Doctor A',50000,'{}'),('1','1','Example Doctor A',40000,'{}'),
 ('poonam',NULL,'Example Doctor B',60000,'{}'),('2','2','Example Doctor B',30000,'{}');
INSERT INTO appointments(id,patient_id,doctor_id,visit_date,amount_paise,status,payment_status,clinic_id,token,payment_id) VALUES ('BOOK0002','legacy-p','deepak','2026-12-20',50000,'CONFIRMED','PAID','8',1,'test-payment-2');
INSERT INTO running_tokens(doctor_id,visit_date,token) VALUES ('1','2026-12-20',1);
