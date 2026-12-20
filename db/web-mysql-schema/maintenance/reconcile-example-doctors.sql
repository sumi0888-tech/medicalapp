-- Optional one-time repair for the two example doctors after migration 005.
-- Back up first, stop router and pause all website writes. Review the four IDs.
-- Retain the existing web references (and fee, details, bookings and payments).
START TRANSACTION;
SELECT id,internal_id,name,clinic_doctor_id,fee_paise FROM doctors
WHERE id IN ('deepak','poonam','1','2') FOR UPDATE;
SET @merge_ok = (
  (SELECT COUNT(*) FROM doctors canonical JOIN doctors dup
      ON ((canonical.id='deepak' AND dup.id='1') OR (canonical.id='poonam' AND dup.id='2'))
      AND canonical.name=dup.name
      AND (canonical.clinic_doctor_id IS NULL OR canonical.clinic_doctor_id=dup.id)
      AND (dup.clinic_doctor_id IS NULL OR dup.clinic_doctor_id=dup.id))=2
  AND NOT EXISTS(SELECT 1 FROM appointments a JOIN doctors d
    ON a.doctor_id=d.id OR a.doctor_internal_id=d.internal_id WHERE d.id IN ('1','2'))
  AND NOT EXISTS(SELECT 1 FROM doctors WHERE clinic_doctor_id='1' AND id NOT IN ('1','deepak'))
  AND NOT EXISTS(SELECT 1 FROM doctors WHERE clinic_doctor_id='2' AND id NOT IN ('2','poonam'))
);
-- Running token rows are a recomputable cache; refresh after service restart.
DELETE t FROM running_tokens t JOIN doctors d ON t.doctor_id=d.id OR t.doctor_internal_id=d.internal_id WHERE d.id IN ('deepak','poonam','1','2') AND @merge_ok=1;
DELETE FROM doctors WHERE id IN ('1','2') AND @merge_ok=1;
UPDATE doctors SET clinic_doctor_id=CASE id WHEN 'deepak' THEN '1' WHEN 'poonam' THEN '2' END
WHERE id IN ('deepak','poonam') AND @merge_ok=1;
COMMIT;
SELECT IF(@merge_ok=1,'MERGED','SKIPPED - verify names, IDs and existing bookings') AS RepairStatus;
SELECT id,internal_id,name,clinic_doctor_id,fee_paise FROM doctors
WHERE id IN ('deepak','poonam','1','2');
