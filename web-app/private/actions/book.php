<?php
if($op==='book'){
 $pid=patient();
$doctor=$v['doctor']??'';
$date=$v['date']??'';
if(!in_array($date,[date('Y-m-d'),date('Y-m-d',strtotime('+1 day'))],true))fail('Invalid appointment date');

 $d=one('SELECT * FROM doctors WHERE id=? AND active=1',[$doctor]);
if(!$d)fail('Doctor unavailable');
foreach(json_decode($d['details'],true)['off']??[] as $off)if($off['date']===$date)fail('Doctor unavailable');

 $origin=one("SELECT id FROM appointments WHERE patient_id=? AND doctor_id=? AND appointment_source='ONLINE' AND payment_status='PAID' AND status IN ('CONFIRMED','COMPLETED') AND visit_date BETWEEN DATE_SUB(?, INTERVAL 4 DAY) AND ? ORDER BY visit_date DESC LIMIT 1",[$pid,$doctor,$date,$date]);
$amount=$origin?0:(int)$d['fee_paise'];
$aid=bookingId();

 if($amount>0&&envv('APP_ENV')!=='development'&&(!envv('RAZORPAY_KEY_ID')||!envv('RAZORPAY_KEY_SECRET')))fail('Live payment provider not configured; booking not charged',503);

 try{tx(function()use($aid,$pid,$doctor,$date,$amount,$origin){$pay=$amount?'PAYMENT_PENDING':'NOT_REQUIRED';
$status=$amount?'PAYMENT_PENDING':'AWAITING_SYNC';
$ids=appointmentClinicIdentifiers($pid,$doctor);
q('INSERT INTO appointments(id,patient_id,doctor_id,visit_date,amount_paise,status,payment_status,followup_of,patient_internal_id,doctor_internal_id,clinic_patient_id,clinic_doctor_id) VALUES (?,?,?,?,?,?,?,?,?,?,?,?)',[$aid,$pid,$doctor,$date,$amount,$status,$pay,$origin['id']??null,$ids['patient_internal_id'],$ids['doctor_internal_id'],$ids['clinic_patient_id'],$ids['clinic_doctor_id']]);
if(!$amount)enqueue('appointment',['id'=>$aid,'patient_id'=>$pid,'doctor_id'=>$doctor,'date'=>$date,'amount_paise'=>0,'payment_id'=>null]);
});
}catch(PDOException $e){if($e->getCode()==='23000')fail('An active appointment already exists',409);
throw $e;
}respond(cleanAppointment(one('SELECT * FROM appointments WHERE id=?',[$aid])),201);

}

