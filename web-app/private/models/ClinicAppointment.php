<?php
function syncClinicAppointment(array $v): void {
    if(($v['appointment_source']??'CLINIC')!=='CLINIC'||($v['clinic_provider']??null)!=='mssql')throw new RuntimeException('Invalid history provider');
    $provider='mssql';
    $key=syncClinicIdentifier($v['clinic_appointment_id']??null);
    $cp=syncClinicIdentifier($v['clinic_patient_id']??null);
    $cd=syncClinicIdentifier($v['clinic_doctor_id']??null);
    $patient=one('SELECT id,internal_id FROM patients WHERE clinic_patient_id=?',[$cp]);
    $doctor=one('SELECT id,internal_id FROM doctors WHERE clinic_doctor_id=?',[$cd]);
    $date=$v['visit_date']??'';
    $token=filter_var($v['token']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
    if(!$key||!$patient||!$doctor||!$token||!is_string($date)||!preg_match('/^(\d{4})-(\d{2})-(\d{2})$/D',$date,$m)||!checkdate((int)$m[2],(int)$m[3],(int)$m[1]))throw new RuntimeException('Invalid clinic appointment history');
    if(!empty($v['web_booking_id'])){
        $booking=one('SELECT * FROM appointments WHERE id=? FOR UPDATE',[syncClinicIdentifier($v['web_booking_id'])]);
        if($booking){
            // Do not create a duplicate while an online booking is awaiting ACK.
            if($booking['appointment_source']!=='ONLINE'||$booking['patient_id']!==$patient['id']||$booking['doctor_id']!==$doctor['id']||$booking['visit_date']!==$date)throw new RuntimeException('Conflicting mapped booking');
            if($booking['token']!==null&&(int)$booking['token']!==$token)throw new RuntimeException('Conflicting mapped token');
            if($booking['clinic_provider']!==null&&$booking['clinic_provider']!==$provider)throw new RuntimeException('Conflicting mapped provider');
            return;
        }
        // A stale mapping after a web reset is imported as clinic history.
    }
    $old=one('SELECT * FROM appointments WHERE clinic_provider=? AND clinic_appointment_id=? FOR UPDATE',[$provider,$key]);
    if($old){
        if($old['patient_id']!==$patient['id']||$old['doctor_id']!==$doctor['id']||$old['visit_date']!==$date||(int)$old['token']!==$token)throw new RuntimeException('Conflicting history identity');
        return; // preserve any verified status, billing and online booking data
    }
    $id='clinic-'.substr(hash('sha256',$provider.':'.$key),0,57);
    q("INSERT INTO appointments(id,patient_id,doctor_id,visit_date,amount_paise,status,payment_status,clinic_id,token,patient_internal_id,doctor_internal_id,clinic_patient_id,clinic_doctor_id,clinic_appointment_id,clinic_provider,appointment_source)
      VALUES(?,?,?,?,NULL,'CLINIC_RECORDED','UNKNOWN',?,?,?,?,?,?,?,?,'CLINIC')",[$id,$patient['id'],$doctor['id'],$date,$key,$token,$patient['internal_id'],$doctor['internal_id'],$cp,$cd,$key,$provider]);
}
