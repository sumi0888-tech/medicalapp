<?php
function syncClinicAppointment(array $v): void {
    if(($v['clinic_provider']??null)!=='mssql')throw new RuntimeException('Invalid history provider');
    $key=syncClinicIdentifier($v['clinic_appointment_id']??null);
    $patient=one('SELECT internal_id FROM patients WHERE clinic_patient_id=?',[syncClinicIdentifier($v['clinic_patient_id']??null)]);
    $doctor=one('SELECT internal_id FROM doctors WHERE clinic_doctor_id=?',[syncClinicIdentifier($v['clinic_doctor_id']??null)]);
    $date=$v['visit_date']??'';
    $token=filter_var($v['token']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$key||!$patient||!$doctor||!$token||!is_string($date)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1]))throw new RuntimeException('Invalid clinic appointment history');
    $booking=null;
    if(!empty($v['web_booking_id'])){
        $booking=one("SELECT internal_id FROM appointments WHERE id=? AND patient_internal_id=? AND doctor_internal_id=? AND visit_date=? AND token=? AND (clinic_provider='mssql' OR (clinic_provider IS NULL AND clinic_id=id))",[$v['web_booking_id'],$patient['internal_id'],$doctor['internal_id'],$date,$token]);
        // During the small window before the web ACK, avoid showing a duplicate.
        if(!$booking&&one('SELECT id FROM appointments WHERE id=?',[$v['web_booking_id']]))return;
    }
    $old=one("SELECT patient_internal_id,doctor_internal_id,appointment_internal_id FROM clinic_appointments WHERE clinic_provider='mssql' AND clinic_appointment_id=? FOR UPDATE",[$key]);
    if($old&&((string)$old['patient_internal_id']!==(string)$patient['internal_id']||(string)$old['doctor_internal_id']!==(string)$doctor['internal_id']||($booking&&$old['appointment_internal_id']!==null&&(string)$old['appointment_internal_id']!==(string)$booking['internal_id'])))throw new RuntimeException('Conflicting history identity');
    q("INSERT INTO clinic_appointments(clinic_provider,clinic_appointment_id,patient_internal_id,doctor_internal_id,visit_date,token,appointment_internal_id) VALUES('mssql',?,?,?,?,?,?) ON DUPLICATE KEY UPDATE appointment_internal_id=COALESCE(appointment_internal_id,VALUES(appointment_internal_id))",[$key,$patient['internal_id'],$doctor['internal_id'],$date,$token,$booking['internal_id']??null]);
}
function patientClinicAppointments(string $id):array {
    return q('SELECT h.visit_date,h.token,d.name AS doctor_name FROM clinic_appointments h JOIN patients p ON p.internal_id=h.patient_internal_id JOIN doctors d ON d.internal_id=h.doctor_internal_id WHERE p.id=? AND h.appointment_internal_id IS NULL ORDER BY h.visit_date DESC,h.token DESC LIMIT 500',[$id])->fetchAll();
}
