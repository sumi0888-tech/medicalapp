<?php
require __DIR__.'/../../../../private/bootstrap.php';
require_once __DIR__.'/../../../../private/models/ClinicPayment.php';
require_once __DIR__.'/../../../../private/models/ClinicAppointment.php';
require_once __DIR__.'/../../../../private/models/PatientQR.php';
device();$op=$_GET['op']??'';
if($op==='pull'){
    respond(array_map(function($r){
        $r['payload']=json_decode($r['payload'],true,512,JSON_THROW_ON_ERROR);
        if(in_array($r['kind'],['appointment','cancel'],true)){
            $a=one('SELECT patient_id,doctor_id,clinic_appointment_id,clinic_provider FROM appointments WHERE id=? AND appointment_source=\'ONLINE\'',[$r['payload']['id']]);
            if(!$a)throw new RuntimeException('Appointment missing');
            $r['payload']=array_merge($r['payload'],$a,appointmentClinicIdentifiers($a['patient_id'],$a['doctor_id']));
        }
        return $r;
    },q('SELECT event_id,kind,payload FROM outbox WHERE acked_at IS NULL ORDER BY id LIMIT 100')->fetchAll()));
}
requirePost();$v=body();
if($op==='issue-patient-qr'){respond(tx(fn()=>issuePatientQR($v)));}
if($op==='heartbeat'){
    // Authorized router diagnostics: no credentials, SQL text or patient data in the response.
    $stage='DB_CONNECT';
    try {
        db();
        $stage='HEARTBEAT_WRITE';
        q("INSERT INTO router_health(device_id) VALUES ('clinic') ON DUPLICATE KEY UPDATE last_seen=UTC_TIMESTAMP()");
    } catch (Throwable $e) {
        $state='UNKNOWN';
        $driver='UNKNOWN';
        if ($e instanceof PDOException) {
            $info=$e->errorInfo ?? [];
            $candidate=(string)($info[0] ?? $e->getCode());
            if (preg_match('/^[A-Z0-9]{5}$/D',$candidate)) $state=$candidate;
            $candidate=(string)($info[1] ?? '');
            if (preg_match('/^[0-9]{1,6}$/D',$candidate)) $driver=$candidate;
        }
        $kind=$e instanceof PDOException ? 'PDO' : ($e instanceof Error ? 'PHP_ERROR' : 'EXCEPTION');
        $diagnostic=$stage.' / '.$kind.' / SQLSTATE '.$state.' / driver '.$driver;
        error_log('Clinic heartbeat failed: '.$diagnostic);
        fail('Heartbeat failed: '.$diagnostic,500);
    }
    respond(true);
}
if($op==='ack'){q('UPDATE outbox SET acked_at=UTC_TIMESTAMP() WHERE event_id=?',[$v['event_id']??'']);respond(true);}
if($op==='update-token'){
    tx(function()use($v){
        $a=one('SELECT * FROM appointments WHERE id=? FOR UPDATE',[$v['id']??'']);
        if(!$a||$a['appointment_source']!=='ONLINE'||!in_array($a['status'],['AWAITING_SYNC','CONFIRMED','CANCELLATION_REQUESTED']))throw new RuntimeException('Invalid appointment');
        $token=filter_var($v['token']??null,FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
        $clinic=syncClinicIdentifier($v['clinic_appointment_id']??$v['clinic_id']??null);
        $legacy=syncClinicIdentifier($v['clinic_id']??$clinic);
        $provider=syncClinicProvider($v['clinic_provider']??null);
        if(!$token||$clinic===null||$clinic!==$legacy)throw new RuntimeException('Invalid token identity');
        if($a['clinic_id']!==null&&($a['clinic_id']!==$clinic||(int)$a['token']!==$token))throw new RuntimeException('Conflicting token');
        if($a['clinic_appointment_id']!==null&&$a['clinic_appointment_id']!==$clinic)throw new RuntimeException('Conflicting clinic appointment');
        if($provider!==null&&$a['clinic_provider']!==null&&$a['clinic_provider']!==$provider)throw new RuntimeException('Conflicting clinic provider');
        $ids=appointmentClinicIdentifiers($a['patient_id'],$a['doctor_id']);
        $patient=syncClinicIdentifier($v['clinic_patient_id']??$ids['clinic_patient_id']);
        $doctor=syncClinicIdentifier($v['clinic_doctor_id']??$ids['clinic_doctor_id']);
        if($patient!==null&&$ids['clinic_patient_id']!==null&&$patient!==$ids['clinic_patient_id'])throw new RuntimeException('Conflicting clinic patient');
        if($doctor!==null&&$ids['clinic_doctor_id']!==null&&$doctor!==$ids['clinic_doctor_id'])throw new RuntimeException('Conflicting clinic doctor');
        if($a['clinic_patient_id']!==null&&$patient!==null&&$a['clinic_patient_id']!==$patient)throw new RuntimeException('Conflicting appointment patient');
        if($a['clinic_doctor_id']!==null&&$doctor!==null&&$a['clinic_doctor_id']!==$doctor)throw new RuntimeException('Conflicting appointment doctor');
        // A legacy confirmed booking without provider provenance is not relabeled from a different master database.
        $verified=$provider!==null||$a['clinic_id']===null;
        q("UPDATE appointments SET clinic_id=?,clinic_appointment_id=?,clinic_provider=COALESCE(clinic_provider,?),patient_internal_id=?,doctor_internal_id=?,clinic_patient_id=COALESCE(clinic_patient_id,?),clinic_doctor_id=COALESCE(clinic_doctor_id,?),token=?,status=IF(status='CANCELLATION_REQUESTED',status,'CONFIRMED') WHERE id=?",[$clinic,$clinic,$provider,$ids['patient_internal_id'],$ids['doctor_internal_id'],$verified?$patient:null,$verified?$doctor:null,$token,$a['id']]);
    });
    respond(true);
}
// Clinic identifiers are accepted only from the authenticated router.
function syncClinicIdentifier($value): ?string {
    if($value===null)return null;
    if(!is_string($value)&&!is_int($value))throw new RuntimeException('Invalid clinic identifier');
    $value=(string)$value;
    if(!preg_match('/^[^\x00-\x20\x7f]{1,64}$/uD',$value))throw new RuntimeException('Invalid clinic identifier');
    return $value;
}
function syncClinicProvider($value): ?string {
    if($value===null)return null;
    if(!is_string($value)||!in_array($value,['mysql','mssql'],true))throw new RuntimeException('Invalid clinic provider');
    return $value;
}
function syncAppointmentStatus(array $a): void {
    if(!in_array($a['status']??'',['COMPLETED','CANCELLED'],true))return;
    $provider=syncClinicProvider($a['clinic_provider']??null);
    $clinic=syncClinicIdentifier($a['clinic_appointment_id']??null);
    $id=$a['id']??null;
    if($id!==null){
        $row=one('SELECT id,clinic_id,clinic_appointment_id,clinic_provider FROM appointments WHERE id=? FOR UPDATE',[$id]);
        if(!$row)return; // clinic-local appointments may not have a web booking
        if($clinic!==null&&$row['clinic_appointment_id']!==$clinic)throw new RuntimeException('Conflicting status appointment');
        if($provider!==null&&$row['clinic_provider']!==null&&$row['clinic_provider']!==$provider)throw new RuntimeException('Conflicting status provider');
        if($provider!==null&&$row['clinic_provider']===null){
            if($clinic===null||$row['clinic_id']!==$clinic)return;
            q('UPDATE appointments SET clinic_provider=? WHERE id=? AND clinic_provider IS NULL',[$provider,$row['id']]);
        }
    }else{
        if($provider===null||$clinic===null)throw new RuntimeException('Missing status identity');
        $row=one('SELECT id,clinic_id FROM appointments WHERE clinic_provider=? AND clinic_appointment_id=? FOR UPDATE',[$provider,$clinic]);
        if(!$row)return;
    }
    if($row['clinic_id']===null)return;
    q("UPDATE appointments SET status=?,payment_status=IF(?='CANCELLED' AND payment_status='PAID','REFUND_PENDING',payment_status) WHERE id=? AND status NOT IN ('CANCELLED','COMPLETED')",[$a['status'],$a['status'],$row['id']]);
}
function syncPatientMaster(array $p): void {
    $source=syncClinicIdentifier($p['clinic_patient_id']??null);
    $byId=one('SELECT id,clinic_patient_id,registration,details FROM patients WHERE id=? FOR UPDATE',[$p['id']]);
    $bySource=$source===null?null:one('SELECT id,clinic_patient_id,registration,details FROM patients WHERE clinic_patient_id=? FOR UPDATE',[$source]);
    $byRegistration=one('SELECT id,clinic_patient_id,registration,details FROM patients WHERE registration=? FOR UPDATE',[$p['registration']]);
    if($byRegistration&&!$byId&&!$bySource&&$source===null)throw new RuntimeException('Unlinked patient registration');
    $row=$byId??$bySource??$byRegistration;
    foreach([$bySource,$byRegistration] as $match){
        if($match&&$row&&$match['id']!==$row['id'])throw new RuntimeException('Conflicting patient mapping');
    }
    if($row){
        if($source!==null&&$row['clinic_patient_id']!==null&&$row['clinic_patient_id']!==$source)throw new RuntimeException('Conflicting clinic patient ID');
        // Registration is an independent unique key; never change it to another patient's registration.
        q('UPDATE patients SET registration=?,clinic_patient_id=COALESCE(clinic_patient_id,?),mobile=?,name=?,details=? WHERE id=?',[$p['registration'],$source,$p['mobile'],$p['name'],json_encode(array_replace(json_decode($row['details'],true)?:[],$p['details']),JSON_THROW_ON_ERROR),$row['id']]);
    }else{
        q('INSERT INTO patients(id,registration,clinic_patient_id,mobile,name,details) VALUES (?,?,?,?,?,?)',[$p['id'],$p['registration'],$source,$p['mobile'],$p['name'],json_encode($p['details'],JSON_THROW_ON_ERROR)]);
    }
}
function syncDoctorMaster(array $d): void {
    $source=syncClinicIdentifier($d['clinic_doctor_id']??null);
    $byId=one('SELECT id,clinic_doctor_id FROM doctors WHERE id=? FOR UPDATE',[$d['id']]);
    $bySource=$source===null?null:one('SELECT id,clinic_doctor_id FROM doctors WHERE clinic_doctor_id=? FOR UPDATE',[$source]);
    if($byId&&$bySource&&$byId['id']!==$bySource['id'])throw new RuntimeException('Conflicting doctor mapping');
    $row=$byId??$bySource;
    if($row){
        if($source!==null&&$row['clinic_doctor_id']!==null&&$row['clinic_doctor_id']!==$source)throw new RuntimeException('Conflicting clinic doctor ID');
        // Website fees, visibility, schedules and other admin settings remain authoritative.
        q('UPDATE doctors SET name=?,clinic_doctor_id=COALESCE(clinic_doctor_id,?) WHERE id=?',[$d['name'],$source,$row['id']]);
    }else{
        if($source!==null&&one('SELECT id FROM doctors WHERE name=? LIMIT 1 FOR UPDATE',[$d['name']]))throw new RuntimeException('Existing doctor must be explicitly linked');
        q('INSERT INTO doctors(id,clinic_doctor_id,name,fee_paise,active,details) VALUES (?,?,?,?,?,?)',[$d['id'],$source,$d['name'],$d['fee_paise'],$d['active'],json_encode($d['details'],JSON_THROW_ON_ERROR)]);
    }
}
if($op==='push'){
    tx(function()use($v){
        foreach($v['patients']??[] as $p)syncPatientMaster($p);
        foreach($v['doctors']??[] as $d)syncDoctorMaster($d);
        foreach($v['appointments']??[] as $a)syncAppointmentStatus($a);
        $history=$v['clinic_appointment_history']??$v['clinic_appointments']??[]; // support older routers
        if(!is_array($history)||count($history)>250)throw new RuntimeException('Invalid clinic appointment batch');
        foreach($history as $a)syncClinicAppointment($a);
        $checked=$v['history_synced_patient_ids']??[];
        if(!is_array($checked)||count($checked)>250)throw new RuntimeException('Invalid history checkpoint');
        foreach($checked as $id){if(q('UPDATE patients SET clinic_history_synced_at=UTC_TIMESTAMP() WHERE clinic_patient_id=?',[syncClinicIdentifier($id)])->rowCount()===0&&!one('SELECT internal_id FROM patients WHERE clinic_patient_id=?',[$id]))throw new RuntimeException('Unknown history checkpoint patient');}
        $bills=$v['clinic_payments']??[];
        if(!is_array($bills)||count($bills)>250)throw new RuntimeException('Invalid clinic bill batch');
        foreach($bills as $p)syncClinicPayment($p);
        foreach($v['tokens']??[] as $t){
            $source=syncClinicIdentifier($t['clinic_doctor_id']??null);
            $doctor=$source===null?one('SELECT id,internal_id FROM doctors WHERE id=?',[$t['doctor_id']]):one('SELECT id,internal_id FROM doctors WHERE clinic_doctor_id=?',[$source]);
            if(!$doctor)throw new RuntimeException('Unknown token doctor');
            $visit=$t['visit_date']??'';
            if(!is_string($visit)||!preg_match('/^([0-9]{4})-([0-9]{2})-([0-9]{2})$/D',$visit,$parts)||!checkdate((int)$parts[2],(int)$parts[3],(int)$parts[1])||!array_key_exists('token',$t))
                throw new RuntimeException('Invalid running token update');
            // An explicit null clears the display when there is no eligible next appointment.
            if($t['token']===null){
                q('DELETE FROM running_tokens WHERE doctor_id=? AND visit_date=?',[$doctor['id'],$visit]);
                continue;
            }
            $token=filter_var($t['token'],FILTER_VALIDATE_INT,['options'=>['min_range'=>1]]);
            if($token===false)throw new RuntimeException('Invalid running token');
            q('INSERT INTO running_tokens(doctor_id,visit_date,token,doctor_internal_id) VALUES (?,?,?,?) ON DUPLICATE KEY UPDATE token=VALUES(token),doctor_internal_id=VALUES(doctor_internal_id),updated_at=UTC_TIMESTAMP(6)',[$doctor['id'],$visit,$token,$doctor['internal_id']]);
        }
    });
    respond(true);
}
fail('Unknown sync operation',404);


